<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\User;
use App\Services\PrivateOffice\DocumentService;
use App\Support\PrivateOfficeSnapshot;
use App\Traits\DocumentHelperTrait;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManualContractPreviewService
{
    use DocumentHelperTrait;

    public static function isPendingManualContract(Contract $contract): bool
    {
        $transaction = $contract->transaction;

        return $transaction?->status === 'pending'
            && $transaction->isManual()
            && ! $contract->is_renewal
            && in_array($transaction->room_type, ['Virtual Office', 'Private Office'], true);
    }

    public function approvedInvoices(): Builder
    {
        return Invoice::pending()
            ->where('contract_preview->status', 'approved')
            ->whereHas('transaction', fn ($query) => $query->manual()->where('status', 'pending'))
            ->with(['transaction.contract', 'transaction.renewalAddendum', 'transaction.location.city', 'transaction.serviceCategory'])
            ->latest('id');
    }

    public function approvedSubject(Invoice $invoice): ?array
    {
        $subject = $this->subject($invoice);

        return $subject && $this->status($invoice, $subject) === 'approved' ? $subject : null;
    }

    public function subject(Invoice $invoice): ?array
    {
        if (! $invoice->isPending()) {
            return null;
        }

        $transaction = $invoice->transaction;
        if (! $transaction || $transaction->status !== 'pending' || ! $transaction->isManual()
            || ! in_array($transaction->room_type, ['Virtual Office', 'Private Office'], true)
            || $transaction->parent_id || in_array($transaction->modification_type, ['renewal', 'transfer'], true)) {
            return null;
        }

        $transaction->loadMissing(['renewalAddendum', 'contract', 'location.city', 'serviceCategory']);
        $contract = $transaction->contract;
        if ($transaction->renewalAddendum || ($contract && ($contract->status !== 'draft' || $contract->is_renewal))) {
            return null;
        }

        $fields = [
            'nama_lengkap', 'company_name', 'company_address', 'business_field', 'entity_type',
            'identity_type', 'nik', 'npwp', 'phone', 'email', 'user_id', 'room_id', 'location_id',
            'service_category_id', 'deposit',
        ];
        $data = $transaction->only($fields);
        $data['invoice_number'] = $invoice->invoice_number;
        $data['service'] = $transaction->room_type;
        $data['rent'] = $transaction->pureRentAmount();
        $data['location_address'] = $transaction->location?->address;
        $data['location_city'] = $transaction->location?->city?->name;
        $data['category'] = $transaction->serviceCategory?->name;

        $snapshot = null;
        if ($transaction->room_type === 'Private Office') {
            $snapshot = $contract?->po_snapshot;
            if (! config('private_office.enabled') || ($snapshot['kind'] ?? null) !== 'initial'
                || (int) $contract->invoice_id !== (int) $invoice->id
                || empty($snapshot['party']['nama_lengkap']) || empty($snapshot['contract_date'])
                || empty($snapshot['start_date']) || empty($snapshot['end_date'])) {
                return null;
            }
            $data['snapshot'] = $snapshot;
            $startDate = Carbon::parse($snapshot['start_date']);
            $endDate = Carbon::parse($snapshot['end_date']);
            $contractDate = Carbon::parse($snapshot['contract_date']);
        } else {
            if (filled($transaction->representative_position)) {
                $data['representative_position'] = $transaction->representative_position;
            }
            $contractDate = $contract?->contract_date ?? $transaction->contract_date;
            if (! $contractDate || blank($transaction->nama_lengkap)) {
                return null;
            }
            $startDate = $contract?->start_date ?? $contractDate;
            $endDate = $contract?->end_date ?? Carbon::parse($this->calculateEndDate($transaction, $startDate));
            if ($transaction->custom_end_date) {
                $data['custom_end_date'] = Carbon::parse($transaction->custom_end_date)->toDateString();
            }
        }

        $data['dates'] = [$contractDate->toDateString(), $startDate->toDateString(), $endDate->toDateString()];
        $data['duration'] = [$transaction->tahun, $transaction->bulan, $transaction->minggu, $transaction->hari];

        return [
            'fingerprint' => PrivateOfficeSnapshot::hash($data),
            'snapshot' => $snapshot,
            'contractDate' => $contractDate,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
    }

    public function status(Invoice $invoice, array $subject): string
    {
        $state = $invoice->contract_preview;
        if (! $state) {
            return 'new';
        }

        return $state['fingerprint'] === $subject['fingerprint'] ? $state['status'] : 'stale';
    }

    public function canRequestSettlement(Invoice $invoice): bool
    {
        $subject = $this->subject($invoice);

        return $subject && $this->status($invoice, $subject) === 'approved';
    }

    public function activeSettlementRequestId(Invoice $invoice): ?string
    {
        $state = $invoice->contract_preview;
        if (! isset($state['settlement_request_id'], $state['settlement_revision'])
            || $state['settlement_revision'] !== $state['revision']
            || $invoice->settlement_request_status !== 'pending'
            || ! $this->canRequestSettlement($invoice)) {
            return null;
        }

        return $state['settlement_request_id'];
    }

    public function permitsSettlementDecision(Invoice $invoice, ?string $requestId): bool
    {
        return ! $invoice->contract_preview
            || ($requestId !== null && $requestId === $this->activeSettlementRequestId($invoice));
    }

    public function change(Invoice $invoice, User $actor, string $action, ?string $revision = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($invoice, $actor, $action, $revision, $reason) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $role = $action === 'requested' ? 'admin' : 'finance';
            abort_unless($actor->role === $role, 403);
            if ($role === 'admin') {
                abort_unless($actor->location_id && (int) $actor->location_id === (int) $invoice->transaction?->location_id, 403);
            }
            $subject = $this->subject($invoice);
            if (! $subject) {
                throw ValidationException::withMessages(['contract_preview' => 'Invoice sudah diproses atau data dokumen belum lengkap.']);
            }

            $status = $this->status($invoice, $subject);
            if ($action === 'requested' && in_array($status, ['requested', 'approved'], true)) {
                return;
            }
            $activeRevision = $invoice->contract_preview['revision'] ?? null;
            if ($action !== 'requested' && ($status !== 'requested' || $revision !== $activeRevision)) {
                throw ValidationException::withMessages(['contract_preview' => 'Pengajuan sudah diproses atau isi dokumen berubah. Muat ulang invoice.']);
            }

            $activeRevision = $action === 'requested' ? Str::random(64) : $activeRevision;
            $history = $invoice->contract_preview['history'] ?? [];
            $history[] = [
                'action' => $action,
                'revision' => $activeRevision,
                'actor_id' => $actor->id,
                'at' => now()->toIso8601String(),
                'reason' => $reason,
            ];
            $invoice->forceFill(['contract_preview' => [
                'status' => $action, 'revision' => $activeRevision, 'fingerprint' => $subject['fingerprint'], 'history' => $history,
            ]]);
            if ($action === 'requested' && $invoice->settlement_request_status === 'pending') {
                $invoice->settlement_request_status = null;
            }
            $invoice->save();
        });
    }

    public function response(Invoice $invoice, array $subject, bool $watermark = true): Response
    {
        $transaction = $invoice->transaction;
        if ($subject['snapshot'] !== null) {
            return app(DocumentService::class)->pendingPreview($transaction->contract, $subject['snapshot'], $invoice->invoice_number, $watermark);
        }

        $rent = $transaction->pureRentAmount();
        $pdf = Pdf::loadView('layouts.admin.virtual-office-pdf', [
            'contract' => new Contract,
            'transaction' => $transaction,
            'invoice' => $invoice,
            'contractDate' => $subject['contractDate']->copy(),
            'startDate' => $subject['startDate']->copy(),
            'endDate' => $subject['endDate']->copy(),
            'durasiTeks' => $this->formatDurationText($subject['startDate'], $subject['endDate'], $transaction->bulan, $transaction->tahun),
            'contractNumber' => 'Referensi Invoice '.$invoice->invoice_number,
            'terbilang_amount' => $this->amountToWords($rent + (int) $transaction->deposit),
            'terbilang_deposit' => $this->amountToWords((int) $transaction->deposit),
            'sewa_amount' => $rent,
            'terbilang_sewa' => $this->amountToWords($rent),
            'isPreview' => $watermark,
            'isPendingInvoicePreview' => true,
        ])->setPaper('A4', 'portrait');

        $response = $pdf->stream('Draf-Kontrak-VO.pdf');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
