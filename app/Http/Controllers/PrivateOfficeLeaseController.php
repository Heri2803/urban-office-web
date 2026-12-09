<?php

namespace App\Http\Controllers;

use App\Models\Addendum;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ManualContractPreviewService;
use App\Services\PrivateOffice\DocumentService;
use App\Services\PrivateOffice\LeasePeriodService;
use App\Services\PrivateOffice\LeaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PrivateOfficeLeaseController extends Controller
{
    public function __construct(private LeaseService $leases) {}

    public function verify(string $token)
    {
        $this->leases->enabled();
        $contract = Contract::where('type', 'Private Office')->where('public_token', $token)->first();
        $addendum = $contract ? null : Addendum::where('public_token', $token)->whereHas('contract', fn ($q) => $q->where('type', 'Private Office'))->first();
        $document = $contract ?? $addendum;
        abort_unless($document && $document->isTokenValid(), 404);

        return response()->view('private-office.verify', ['number' => $contract ? $contract->contract_number : $addendum->addendum_number,
            'status' => $document->status, 'start' => $document->start_date?->format('d/m/Y'), 'end' => $document->end_date?->format('d/m/Y')])
            ->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function index(Request $request)
    {
        $this->leases->enabled();
        $query = Contract::with('transaction')->where('type', 'Private Office')->whereNotNull('po_snapshot')->latest();
        $actor = $request->user();
        if (! in_array($actor->role, ['finance', 'superadmin'], true)) {
            $query->whereHas('transaction', function ($q) use ($actor) {
                if ($actor->role === 'admin') {
                    $q->where('location_id', $actor->location_id ?? -1);
                } else {
                    $q->where('user_id', $actor->id);
                }
            });
        }
        if ($actor->role === 'customer') {
            $query->whereDoesntHave('transaction', fn ($q) => $q->manual()->where('status', 'pending'));
        }

        return view('private-office.index', ['contracts' => $query->paginate(15)]);
    }

    public function form(Request $request, ?Contract $contract = null)
    {
        $this->leases->enabled();
        $manage = in_array($request->user()->role, ['admin', 'finance', 'superadmin'], true);
        if (! $contract && $manage) {
            return redirect()->route('admin.invoices.index', [
                'open_manual' => 1,
                'service' => 'Private Office',
            ]);
        }
        abort_if($request->query('kind') === 'transfer' && ! $manage, 403);

        if ($contract) {
            $this->leases->authorize($contract, $request->user());
            if (! $manage) {
                abort_unless($contract->isSigned(), 422, 'Kontrak harus ditandatangani terlebih dahulu sebelum mengajukan perpanjangan.');
                $hasUnpaidInstallment = \Illuminate\Support\Facades\DB::table('po_lease_installments')
                    ->where('contract_id', $contract->id)
                    ->whereNull('paid_at')
                    ->exists();
                abort_if($hasUnpaidInstallment, 422, 'Perpanjangan kontrak hanya dapat diajukan setelah seluruh termin pembayaran masa sewa saat ini lunas.');
            }
        }
        $rooms = Room::with('location')->where(fn ($q) => $q->whereHas('roomType', fn ($type) => $type->where('name', 'Private Office'))
            ->orWhere(fn ($dual) => $dual->whereNull('room_type_id')->whereHas('servicePrices.roomType', fn ($type) => $type->where('name', 'Private Office'))))
            ->when($request->user()->role === 'admin', fn ($q) => $q->where('location_id', $request->user()->location_id ?? -1))->orderBy('location_id')->orderBy('room_number')->get();

        $customers = $manage && ! $contract
            ? User::where('role', 'customer')->whereNotNull('email_verified_at')->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $view = $manage ? 'private-office.admin-form' : 'private-office.form';

        return view($view, ['contract' => $contract, 'latest' => $contract ? $this->leases->latest($contract) : null,
            'rooms' => $rooms, 'customers' => $customers, 'manage' => $manage, 'kind' => $request->query('kind', 'renewal')]);
    }

    public function store(Request $request, ?Contract $contract = null)
    {
        abort_unless($request->user(), 401, 'Silakan login terlebih dahulu untuk pemesanan Private Office.');
        $isCustomerFlow = $request->boolean('is_customer_flow')
            || $request->input('source') === 'booking_form'
            || $request->routeIs('transactions.store')
            || $request->is('transactions*');
        $manual = ! $isCustomerFlow && in_array($request->user()->role, ['admin', 'finance', 'superadmin'], true);
        if (! $manual) {
            $request->merge([
                'contract_date' => now()->toDateString(),
                'user_id' => $request->user()->id,
            ]);
        }
        $periodMode = $request->input('period_mode') === 'custom_end_date' ? 'custom_end_date' : 'duration';
        if (! $manual && ($periodMode === 'custom_end_date' || $request->filled('custom_end_date'))) {
            abort(403, 'Mode custom tanggal berakhir hanya tersedia untuk pembuatan invoice manual internal.');
        }
        if (($contract !== null || $request->boolean('is_renewal')) && ($periodMode === 'custom_end_date' || $request->filled('custom_end_date'))) {
            throw ValidationException::withMessages([
                'custom_end_date' => 'Mode custom tanggal berakhir hanya berlaku untuk kontrak awal, bukan addendum.',
            ]);
        }
        $request->merge([
            'start_date' => $request->input('start_date', $request->input('booking_date')),
            'duration_type' => $request->input('duration_type', $request->input('paket', 'month')),
            'duration' => $periodMode === 'custom_end_date'
                ? 1
                : $request->input('duration', $request->input('tahun') ?: $request->input('bulan', 1)),
            'period_mode' => $periodMode,
            'rent_amount' => $request->input('rent_amount', max(0, (int) $request->input('gross_amount'))),
            'company_name' => $request->filled('company_name') ? $request->input('company_name') : $request->input('nama_lengkap'),
            'contract_date' => $request->filled('contract_date')
                ? $request->input('contract_date')
                : ($manual ? ($request->input('booking_date') ?: $request->input('start_date') ?: now()->toDateString()) : now()->toDateString()),
            'installment_count' => max(1, (int) ($request->input('installment_count') ?: 1)),
            'enable_bundling' => filter_var($request->input('enable_bundling', false), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'bundling_use_notaris_partner' => filter_var($request->input('bundling_use_notaris_partner', false), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        ]);
        $input = $request->validate([
            'room_id' => 'required|integer|exists:rooms,id', 'start_date' => 'required|date'.($manual ? '' : '|after_or_equal:today'),
            'duration_type' => 'required|in:month,year,monthly,yearly', 'duration' => 'required|integer|min:1|max:60',
            'period_mode' => 'nullable|in:duration,custom_end_date',
            'custom_end_date' => 'required_if:period_mode,custom_end_date|nullable|date|after_or_equal:start_date',
            'contract_date' => 'nullable|date'.($manual ? '' : '|date_equals:today'),
            'user_id' => 'nullable|integer|exists:users,id',
            'nama_lengkap' => 'required|string|max:255', 'company_name' => 'required|string|max:255',
            'email' => 'required|email|max:255', 'phone' => 'required|string|max:30',
            'entity_type' => 'nullable|string|max:50', 'business_field' => 'nullable|string|max:255',
            'company_address' => 'nullable|string|max:1000', 'representative_address' => 'nullable|string|max:1000',
            'representative_position' => 'nullable|string|max:100', 'nik' => 'nullable|string|max:50',
            'identity_type' => 'nullable|in:ktp,sim,passport', 'npwp' => 'nullable|string|max:50',
            'rent_amount' => ($manual ? 'required' : 'nullable').'|integer|min:0', 'deposit' => 'nullable|integer|min:0',
            'installment_count' => 'nullable|integer|min:1|max:60', 'installments' => 'nullable|array|max:60',
            'installments.*.amount' => 'required|integer|min:0', 'installments.*.due_date' => 'required|date',
            'service_price_id' => 'nullable|integer|exists:service_prices,id', 'service_category_id' => 'nullable|integer|exists:service_categories,id',
            'promo_code' => 'nullable|string|max:50', 'facilities' => 'nullable|string|max:10000', 'notes' => 'nullable|string|max:2000',
            'kind' => 'nullable|in:renewal,transfer',
            'enable_bundling' => 'nullable|boolean',
            'bundling_notaris_service_id' => 'required_if:enable_bundling,1|nullable|integer|exists:notaris_services,id',
            'bundling_amount' => 'required_if:enable_bundling,1|nullable|numeric|min:1',
            'bundling_use_notaris_partner' => 'nullable|boolean',
            'bundling_notaris_profile_id' => 'nullable|integer|exists:notaris_profiles,id',
        ]);
        $document = $this->leases->create($input, $request->user(), $manual, $contract, $input['kind'] ?? 'renewal');
        $root = $document instanceof Addendum ? $document->contract : $document;
        $transaction = $document->transaction;
        $invoiceNumber = $transaction->invoice?->invoice_number ?? $transaction->order_id;
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $manual ? 'Invoice manual Private Office berhasil dibuat. Nomor: '.$invoiceNumber : 'Pemesanan Private Office berhasil dibuat.',
                'order_id' => $transaction->order_id,
                'total_amount' => (int) $transaction->gross_amount,
                'snap_token' => $manual ? null : $this->leases->checkout($transaction),
                'redirect_url' => route('po.show', $root),
                'contract_id' => $root->id,
                'data' => $transaction->invoice?->load('transaction'),
            ]);
        }

        return redirect()->route('po.show', $root)->with('success', 'Invoice dan draft dokumen PO berhasil dibuat.');
    }

    public function issueLegacy(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        $legalInput = $request->validate([
            'contract_date' => 'nullable|date',
            'nama_lengkap' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'entity_type' => 'nullable|string|max:50',
            'business_field' => 'nullable|string|max:255',
            'company_address' => 'nullable|string|max:1000',
            'representative_position' => 'nullable|string|max:100',
            'nik' => 'nullable|string|max:50',
            'identity_type' => 'nullable|in:ktp,sim,passport',
            'npwp' => 'nullable|string|max:50',
            'return_to_list' => 'nullable|boolean',
        ]);

        if ($transaction->status !== 'settlement') {
            $this->authorizeTransactionBranch($request, $transaction);
            $txColumns = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('transactions'));
            $txUpdates = array_filter(array_intersect_key($legalInput, $txColumns), fn ($v) => $v !== null && $v !== '');
            if (! empty($txUpdates)) {
                $transaction->forceFill($txUpdates)->saveQuietly();
            }

            return redirect()->route('admin.contracts.index', ['service' => 'po', 'tab' => 'po'])
                ->with('success', 'Data legalitas transaksi (' . $transaction->order_id . ') berhasil disimpan. Kontrak dapat diterbitkan setelah pembayaran lunas.');
        }

        $contract = $this->leases->issueFromTransaction($transaction, $request->user(), $legalInput);

        $message = 'Kontrak Private Office berhasil diterbitkan / diperbarui (' . ($contract->contract_number ?: $transaction->order_id) . ').';
        if ($request->boolean('return_to_list') || ! $request->has('return_to_list')) {
            return redirect()->route('admin.contracts.index', ['service' => 'po', 'tab' => 'po'])
                ->with('success', $message);
        }

        return redirect()->route('admin.contracts.po.show', $contract)
            ->with('success', $message);
    }

    public function documentFromTransaction(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        [$contract, $addendum] = $this->resolveDocumentTargetFromTransaction($transaction, $request->user());

        return $this->document($request, $contract, $addendum);
    }

    public function stampFromTransaction(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        [$contract, $addendum] = $this->resolveDocumentTargetFromTransaction($transaction, $request->user());

        return $this->stamp($request, $contract, $addendum);
    }

    /**
     * Resolusi target Contract / Addendum dari sebuah transaksi PO agar transaksi
     * addendum atau termin lanjutan tidak memicu pembuatan kontrak duplikat.
     *
     * @return array{0: Contract, 1: ?Addendum}
     */
    private function resolveDocumentTargetFromTransaction(Transaction $transaction, User $actor): array
    {
        if ($addendum = $transaction->renewalAddendum) {
            return [$addendum->contract, $addendum];
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('po_lease_installments')) {
            $inst = DB::table('po_lease_installments')
                ->where('transaction_id', $transaction->id)
                ->first(['contract_id', 'addendum_id']);

            if (! $inst && \Illuminate\Support\Facades\Schema::hasTable('po_installment_payments')) {
                $inst = DB::table('po_installment_payments as pip')
                    ->join('po_lease_installments as pli', 'pli.id', '=', 'pip.installment_id')
                    ->where('pip.transaction_id', $transaction->id)
                    ->first(['pli.contract_id', 'pli.addendum_id']);
            }

            if ($inst) {
                $contract = Contract::findOrFail($inst->contract_id);
                $addendum = $inst->addendum_id ? Addendum::find($inst->addendum_id) : null;

                return [$contract, $addendum];
            }
        }

        return [$this->leases->issueFromTransaction($transaction, $actor), null];
    }

    public function terminateFromTransaction(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        $this->authorizeTransactionBranch($request, $transaction);
        $request->validate(['reason' => 'required|string|max:1000']);

        if ($transaction->status === 'settlement' || $transaction->contract) {
            $contract = $transaction->contract ?: $this->leases->issueFromTransaction($transaction, $request->user());

            return $this->terminate($request, $contract);
        }

        DB::transaction(function () use ($request, $transaction) {
            $transaction = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $transaction->forceFill(['status' => 'cancel', 'expired_at' => now()])->saveQuietly();
            $transaction->invoice?->forceFill(['status' => 'cancelled'])->save();
        });
        app(\App\Services\PrivateOffice\PaymentGateway::class)->cancel($transaction);

        return back()->with('success', 'Transaksi Private Office (' . $transaction->order_id . ') telah dibatalkan / dihentikan.');
    }

    public function expire(Request $request, Contract $contract)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user(), true);
        DB::transaction(function () use ($contract) {
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $contract->forceFill(['status' => 'expired', 'po_processing_status' => 'expired'])->save();
            DB::table('po_room_allocations')->where('contract_id', $contract->id)->whereNull('released_at')->update(['released_at' => now()]);
            $this->leases->audit($contract->id, null, $contract->transaction_id, 'expired');
        });

        return back()->with('success', 'Status kontrak Private Office berhasil ditandai sebagai Expired.');
    }

    public function expireFromTransaction(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        $contract = $transaction->contract ?: $this->leases->issueFromTransaction($transaction, $request->user());

        return $this->expire($request, $contract);
    }

    public function updateDuration(Request $request, Contract $contract)
    {
        $this->leases->enabled();
        abort_unless(in_array($request->user()->role, ['finance', 'superadmin'], true), 403);
        $this->leases->authorize($contract, $request->user(), true);
        $data = $request->validate([
            'end_date' => 'required|date',
            'duration_notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($contract, $data, $request) {
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $snapshot = is_array($contract->po_snapshot) ? $contract->po_snapshot : [];
            $startDate = (string) ($snapshot['start_date'] ?? $contract->start_date?->toDateString() ?? now()->toDateString());
            if ($data['end_date'] >= $startDate) {
                ['months' => $newMonths, 'days' => $newDays] = LeasePeriodService::decomposeInclusivePeriod($startDate, $data['end_date']);
                $snapshot['months'] = $newMonths;
                $snapshot['days'] = $newDays;
                $snapshot['duration_text'] = LeasePeriodService::formatDurationText($newMonths, $newDays);
            }
            $snapshot['end_date'] = $data['end_date'];
            if (! empty($data['duration_notes'])) {
                $snapshot['notes'] = trim(($snapshot['notes'] ?? '') . "\n" . $data['duration_notes']);
            }
            $contract->forceFill([
                'end_date' => $data['end_date'],
                'po_snapshot' => $snapshot,
            ])->save();

            DB::table('po_room_allocations')
                ->where('contract_id', $contract->id)
                ->whereNull('addendum_id')
                ->whereNull('released_at')
                ->update(['end_date' => $data['end_date'], 'updated_at' => now()]);

            $this->leases->createVersion($contract->id, null, $snapshot);
            $this->leases->audit($contract->id, null, $contract->transaction_id, 'duration_updated', $data, $request->user()->id);
        });

        return back()->with('success', 'Durasi kontrak Private Office berhasil diperbarui.');
    }

    public function updateDurationFromTransaction(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        $contract = $transaction->contract ?: $this->leases->issueFromTransaction($transaction, $request->user());

        return $this->updateDuration($request, $contract);
    }

    public function show(Request $request, Contract $contract)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user());
        abort_if($request->user()->role === 'customer' && \App\Services\ManualContractPreviewService::isPendingManualContract($contract), 403);
        abort_unless($contract->type === 'Private Office' && $contract->po_snapshot, 404);
        $contract->load('transaction.room.location', 'transaction.invoice', 'addendums.transaction.room.location', 'addendums.transaction.invoice');

        $installments = DB::table('po_lease_installments as i')
            ->leftJoin('transactions as t', 't.id', '=', 'i.transaction_id')
            ->leftJoin('invoices as inv', 'inv.transaction_id', '=', 'i.transaction_id')
            ->where('i.contract_id', $contract->id)
            ->select('i.*', 't.order_id', 't.status as payment_status', 't.payment_type', 'inv.invoice_number')
            ->orderBy('i.id')
            ->get();

        $installmentIds = $installments->pluck('id')->all();
        $attemptsByInstallment = empty($installmentIds)
            ? collect()
            : DB::table('po_installment_payments as p')
                ->leftJoin('transactions as t', 't.id', '=', 'p.transaction_id')
                ->whereIn('p.installment_id', $installmentIds)
                ->select('p.*', 't.order_id', 't.status as transaction_status')
                ->orderBy('p.id')
                ->get()
                ->groupBy('installment_id');

        $allocations = DB::table('po_room_allocations as a')
            ->leftJoin('rooms as r', 'r.id', '=', 'a.room_id')
            ->leftJoin('locations as l', 'l.id', '=', 'r.location_id')
            ->leftJoin('addendums as add', 'add.id', '=', 'a.addendum_id')
            ->where('a.contract_id', $contract->id)
            ->select('a.*', 'r.room_number', 'l.name as location_name', 'add.addendum_number', 'add.po_kind as addendum_kind')
            ->orderBy('a.start_date')
            ->orderBy('a.id')
            ->get();

        $versions = DB::table('po_document_versions')->where('contract_id', $contract->id)->orderByDesc('id')->get();
        $events = DB::table('po_lease_audit_events as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->where('e.contract_id', $contract->id)
            ->select('e.*', 'u.name as actor_name')
            ->latest('e.id')
            ->limit(50)
            ->get();

        $view = in_array($request->user()->role, ['admin', 'finance', 'superadmin'], true)
            ? 'private-office.admin-show'
            : 'private-office.show';

        return view($view, [
            'contract' => $contract,
            'latest' => $this->leases->latest($contract),
            'installments' => $installments,
            'attemptsByInstallment' => $attemptsByInstallment,
            'allocations' => $allocations,
            'versions' => $versions,
            'events' => $events,
        ]);
    }

    public function showAddendum(Request $request, Addendum $addendum)
    {
        $this->leases->enabled();
        $addendum->load('contract.transaction.room.location', 'contract.addendums.transaction.room.location', 'transaction.room.location', 'transaction.invoice', 'parentAddendum.transaction.room.location', 'creator');
        $contract = $addendum->contract;
        abort_unless($contract && $contract->type === 'Private Office' && $addendum->po_snapshot, 404);
        $this->leases->authorize($contract, $request->user());

        return redirect()->route('admin.contracts.index', [
            'service' => 'po',
            'tab' => 'po',
            'po_search' => $contract->contract_number ?: $contract->id,
        ]);

        $parentDocument = $addendum->parentAddendum ?? $contract;
        $parentSnapshot = $parentDocument->po_snapshot ?? [];
        $currentSnapshot = $addendum->po_snapshot ?? [];

        $installments = DB::table('po_lease_installments as i')
            ->leftJoin('transactions as t', 't.id', '=', 'i.transaction_id')
            ->leftJoin('invoices as inv', 'inv.transaction_id', '=', 'i.transaction_id')
            ->where('i.addendum_id', $addendum->id)
            ->select('i.*', 't.order_id', 't.status as payment_status', 't.payment_type', 'inv.invoice_number')
            ->orderBy('i.id')
            ->get();

        $installmentIds = $installments->pluck('id')->all();
        $attemptsByInstallment = empty($installmentIds)
            ? collect()
            : DB::table('po_installment_payments as p')
                ->leftJoin('transactions as t', 't.id', '=', 'p.transaction_id')
                ->whereIn('p.installment_id', $installmentIds)
                ->select('p.*', 't.order_id', 't.status as transaction_status')
                ->orderBy('p.id')
                ->get()
                ->groupBy('installment_id');

        $versions = DB::table('po_document_versions')->where('contract_id', $contract->id)->orderByDesc('id')->get();
        $addendumVersions = $versions->where('addendum_id', $addendum->id)->values();

        $allocations = DB::table('po_room_allocations as a')
            ->leftJoin('rooms as r', 'r.id', '=', 'a.room_id')
            ->leftJoin('locations as l', 'l.id', '=', 'r.location_id')
            ->where('a.contract_id', $contract->id)
            ->select('a.*', 'r.room_number', 'l.name as location_name')
            ->orderBy('a.start_date')
            ->orderBy('a.id')
            ->get();

        $events = DB::table('po_lease_audit_events as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->where('e.contract_id', $contract->id)
            ->where(function ($q) use ($addendum) {
                $q->where('e.addendum_id', $addendum->id)->orWhereNull('e.addendum_id');
            })
            ->select('e.*', 'u.name as actor_name')
            ->latest('e.id')
            ->limit(50)
            ->get();

        return view('layouts.admin.private-office-addendum-detail', [
            'addendum' => $addendum,
            'contract' => $contract,
            'latest' => $this->leases->latest($contract),
            'parentDocument' => $parentDocument,
            'parentSnapshot' => $parentSnapshot,
            'currentSnapshot' => $currentSnapshot,
            'installments' => $installments,
            'attemptsByInstallment' => $attemptsByInstallment,
            'versions' => $versions,
            'addendumVersions' => $addendumVersions,
            'allocations' => $allocations,
            'events' => $events,
        ]);
    }

    public function pay(Request $request, int $installment)
    {
        $this->leases->enabled();
        // Pembayaran di konteks customer portal selalu diproses online via Midtrans,
        // meskipun akun yang login memiliki role admin/finance/superadmin (semua role bisa menjadi customer).
        // Jalur manual hanya digunakan bila secara eksplisit diminta via parameter manual=true.
        $manual = $request->boolean('manual', false);
        $transaction = $this->leases->installment($installment, $request->user(), $manual);

        // Fail-safe Sync: Jika transaksi online sudah ada dan pending, cek dulu ke Midtrans apakah sebenarnya sudah lunas!
        if (!$manual && $transaction->status === 'pending') {
            if ($this->trySyncWithMidtrans($transaction)) {
                return response()->json([
                    'success' => true,
                    'settled' => true,
                    'message' => 'Pembayaran terverifikasi lunas di Midtrans!',
                ]);
            }
        }

        if ($manual) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success'  => true,
                    'manual'   => true,
                    'message'  => 'Invoice termin siap untuk approval Finance.',
                    'redirect' => route('admin.invoices.index'),
                ]);
            }
            return redirect()->route('admin.invoices.index')->with('success', 'Invoice termin siap untuk approval Finance.');
        }

        return response()->json(['success' => true, 'snap_token' => $this->leases->checkout($transaction)]);
    }

    public function sync(Request $request, int $installment)
    {
        $this->leases->enabled();
        $item = DB::table('po_lease_installments')->where('id', $installment)->first();
        abort_unless($item, 404, 'Termin tidak ditemukan.');

        $contract = Contract::findOrFail($item->contract_id);
        $this->leases->authorize($contract, $request->user());

        if ($item->paid_at) {
            return response()->json([
                'success' => true,
                'settled' => true,
                'message' => 'Termin ini sudah berstatus Lunas.',
            ]);
        }

        if (!$item->transaction_id) {
            return response()->json([
                'success' => false,
                'settled' => false,
                'message' => 'Belum ada transaksi pembayaran yang dibuat untuk termin ini.',
            ]);
        }

        $transaction = Transaction::withoutGlobalScopes()->find($item->transaction_id);
        if (!$transaction) {
            return response()->json([
                'success' => false,
                'settled' => false,
                'message' => 'Data transaksi pembayaran tidak ditemukan.',
            ]);
        }

        if ($this->trySyncWithMidtrans($transaction)) {
            return response()->json([
                'success' => true,
                'settled' => true,
                'message' => 'Pembayaran berhasil diverifikasi di Midtrans dan status termin telah Lunas!',
            ]);
        }

        return response()->json([
            'success' => true,
            'settled' => false,
            'status'  => $transaction->status,
            'message' => 'Status di Midtrans belum terbayar (status: ' . $transaction->status . '). Silakan selesaikan pembayaran.',
        ]);
    }

    private function trySyncWithMidtrans(Transaction $transaction): bool
    {
        $key = (string) config('midtrans.server_key');
        if (strlen($key) < 16 || empty($transaction->order_id)) {
            return false;
        }

        try {
            \Midtrans\Config::$serverKey = $key;
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');

            $status = \Midtrans\Transaction::status($transaction->order_id);
            $txStatus = is_object($status) ? ($status->transaction_status ?? null) : ($status['transaction_status'] ?? null);
            $fraudStatus = is_object($status) ? ($status->fraud_status ?? null) : ($status['fraud_status'] ?? null);
            $paymentType = is_object($status) ? ($status->payment_type ?? null) : ($status['payment_type'] ?? null);

            $isSettled = $txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept');

            if ($isSettled) {
                DB::transaction(function () use ($transaction, $paymentType) {
                    $transaction->forceFill([
                        'status' => 'settlement',
                        'payment_type' => $paymentType ?? $transaction->payment_type,
                    ])->saveQuietly();
                    $transaction->invoice?->update(['status' => 'settlement']);
                    app(\App\Services\PrivateOffice\LeaseService::class)->settle($transaction);
                });

                Log::info('[PrivateOffice] Transaksi berhasil disinkronkan ke settlement via Midtrans API status check', [
                    'order_id' => $transaction->order_id,
                ]);

                return true;
            }
        } catch (\Throwable $e) {
            Log::info('[PrivateOffice] Midtrans sync check skipped: ' . $e->getMessage(), [
                'order_id' => $transaction->order_id,
            ]);
        }

        return false;
    }

    public function confirm(Request $request, int $installment)
    {
        $this->leases->enabled();
        abort_unless($request->user()->role === 'finance', 403);
        $item = DB::table('po_lease_installments')->find($installment);
        $initialInvoiceId = $this->initialInvoiceId($item);
        if ($initialInvoiceId && Invoice::find($initialInvoiceId)?->contract_preview) {
            abort(422, 'Gunakan Persetujuan Settlement di Manajemen Invoice untuk kontrak yang memakai pratinjau.');
        }
        $transaction = $this->leases->installment($installment, $request->user(), true);

        return $this->confirmPayment($request, $transaction);
    }

    public function confirmPayment(Request $request, Transaction $transaction)
    {
        $this->leases->enabled();
        abort_unless($request->user()->role === 'finance' && $this->leases->handles($transaction), 403);
        abort_unless($transaction->payment_type === 'manual', 422, 'Pembayaran online harus dikonfirmasi provider.');
        DB::transaction(function () use ($transaction, $request) {
            $transaction = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $invoice = $transaction->invoice()->lockForUpdate()->firstOrFail();
            $initialInvoiceId = $this->initialInvoiceId($this->leases->paymentItem($transaction->id));
            if ($initialInvoiceId && (int) $initialInvoiceId !== (int) $invoice->id) {
                $initialInvoice = Invoice::lockForUpdate()->find($initialInvoiceId);
                abort_if($initialInvoice?->contract_preview, 422, 'Gunakan pengajuan settlement pada invoice awal yang memiliki pratinjau kontrak.');
            }
            abort_unless(app(ManualContractPreviewService::class)->permitsSettlementDecision(
                $invoice,
                $request->string('settlement_request_id')->toString(),
            ), 422, 'Buka pengajuan settlement baru yang terkait dengan pratinjau yang telah disetujui.');
            $invoice->forceFill(['status' => 'settlement', 'settlement_request_status' => 'approved', 'settlement_processed_by' => $request->user()->id])->save();
            $transaction->forceFill(['status' => 'settlement'])->saveQuietly();
            $this->leases->settle($transaction);
        });

        return back()->with('success', 'Settlement tercatat. Periksa status aktivasi dan alokasi unit.');
    }

    private function initialInvoiceId(?object $item): ?int
    {
        if (! $item || $item->addendum_id || (int) $item->position !== 1) {
            return null;
        }

        $invoiceId = Contract::whereKey($item->contract_id)->value('invoice_id');

        return $invoiceId === null ? null : (int) $invoiceId;
    }

    public function document(Request $request, Contract $contract, ?Addendum $addendum = null)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user());
        abort_if($addendum && $addendum->contract_id !== $contract->id, 404);

        $user = $request->user();
        $isAdmin = $user && in_array($user->role, ['admin', 'finance', 'superadmin'], true);

        // Watermark DRAFT hanya berlaku untuk preview customer yang belum bermaterai.
        // Halaman admin (admin cabang, finance, superadmin) selalu mendapatkan dokumen bersih tanpa watermark draft.
        $watermark = false;
        if (! $isAdmin) {
            $watermark = true;
        }

        return app(DocumentService::class)->response($contract, $addendum, $request->boolean('final'), $request->integer('version') ?: null, $watermark);
    }

    public function sign(Request $request, Contract $contract, ?Addendum $addendum = null)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user());
        $owner = $contract->transaction;
        abort_unless($owner->user_id && (int) $owner->user_id === (int) $request->user()->id, 403, 'Hanya akun penyewa yang terhubung dapat menandatangani.');
        abort_if($addendum && $addendum->contract_id !== $contract->id, 404);
        $request->validate(['signature' => 'required|string|max:3000000']);
        app(DocumentService::class)->sign($contract, $addendum, $request->input('signature'), $request->user(), $request->ip());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Tanda tangan tersimpan.',
            ]);
        }

        return back()->with('success', 'Tanda tangan tersimpan; upload PDF final sesuai versi terbaru.');
    }

    public function stamp(Request $request, Contract $contract, ?Addendum $addendum = null)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user(), true);
        abort_if($addendum && $addendum->contract_id !== $contract->id, 404);
        abort_if(! $addendum && \App\Services\ManualContractPreviewService::isPendingManualContract($contract), 403);

        if ($request->hasFile('ematerai_pdf') || $request->hasFile('ematerai_image')) {
            $adminController = app(\App\Http\Controllers\Backend\Admin\ContractController::class);

            return $addendum
                ? $adminController->uploadEmateraiAddendum($request, $addendum)
                : $adminController->uploadEmaterai($request, $contract);
        }

        $request->validate(['final_pdf' => 'required|file|mimes:pdf|max:'.(int) config('private_office.max_final_pdf_kb', 8192)]);
        app(DocumentService::class)->attach($contract, $addendum, $request->file('final_pdf'), $request->user());

        return back()->with('success', 'PDF final telah disimpan pada versi dokumen.');
    }

    public function updatePartyPosition(Request $request, Contract $contract, ?Addendum $addendum = null)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user(), true);
        abort_if($addendum && $addendum->contract_id !== $contract->id, 404);

        $validated = $request->validate([
            'representative_position' => 'nullable|string|max:100',
        ]);

        $this->leases->updatePartyPosition(
            $contract,
            $addendum,
            $validated['representative_position'] ?? null,
            $request->user()
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Jabatan penanggung jawab berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Jabatan penanggung jawab berhasil diperbarui.');
    }

    public function terminate(Request $request, Contract $contract)
    {
        $this->leases->enabled();
        $this->leases->authorize($contract, $request->user(), true);
        $request->validate(['reason' => 'required|string|max:1000']);
        $pendingTransactions = collect();
        DB::transaction(function () use ($request, $contract, &$pendingTransactions) {
            $rooms = DB::table('po_room_allocations')->where('contract_id', $contract->id)->pluck('room_id');
            Room::whereIn('id', $rooms)->orderBy('id')->lockForUpdate()->get();
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $transactionIds = DB::table('po_lease_installments as i')
                ->join('po_installment_payments as p', 'p.installment_id', '=', 'i.id')
                ->where('i.contract_id', $contract->id)->pluck('p.transaction_id');
            $pendingTransactions = Transaction::withoutGlobalScopes()->whereIn('id', $transactionIds)
                ->where('status', 'pending')->lockForUpdate()->get();
            foreach ($pendingTransactions as $pending) {
                $pending->forceFill(['status' => 'expire', 'expired_at' => now()])->saveQuietly();
                $pending->invoice?->forceFill(['status' => 'expired'])->save();
                DB::table('po_installment_payments')->where('transaction_id', $pending->id)
                    ->update(['outcome' => 'contract_terminated', 'updated_at' => now()]);
            }
            $contract->forceFill(['status' => 'terminated', 'terminated_at' => now(), 'termination_reason' => $request->reason])->save();
            $contract->addendums()->where('status', '!=', 'terminated')->update(['status' => 'terminated']);
            DB::table('po_room_allocations')->where('contract_id', $contract->id)->update(['released_at' => now()]);
            $this->leases->audit($contract->id, null, null, 'terminated', ['reason' => $request->reason]);
        });
        foreach ($pendingTransactions as $pending) {
            app(\App\Services\PrivateOffice\PaymentGateway::class)->cancel($pending);
        }

        return back()->with('success', 'Kontrak dan rantainya dihentikan; histori tetap tersedia.');
    }

    private function authorizeTransactionBranch(Request $request, Transaction $transaction): void
    {
        $actor = $request->user();
        abort_unless($actor && in_array($actor->role, ['admin', 'finance', 'superadmin'], true), 403);
        if ($actor->role === 'admin') {
            abort_unless($actor->location_id && (int) $actor->location_id === (int) $transaction->location_id, 403);
        }
    }
}
