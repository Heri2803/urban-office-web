<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Services\ManualContractPreviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use App\Traits\DocumentHelperTrait;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ContractController extends Controller
{
    public function __construct()
    {
        $this->middleware(\App\Http\Middleware\ProtectPrivateOfficeDocuments::class)
            ->except(['poRenewForm', 'poRenewProcess']);
    }

    use DocumentHelperTrait;
    /**
     * List contract milik customer
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $normalizedUserEmail = strtolower(trim((string) ($user->email ?? '')));

        // Base query dengan filter user (klaim email legacy hanya untuk akun terverifikasi)
        $userFilter = function ($q) use ($user, $normalizedUserEmail) {
            $q->where(function ($query) use ($user) {
                $query->whereNotNull('user_id')
                    ->where('user_id', $user->id);
            });
            if ($user->email_verified_at !== null && $normalizedUserEmail !== '') {
                $q->orWhere(function ($query) use ($normalizedUserEmail) {
                    $query->whereNull('user_id')
                        ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedUserEmail]);
                });
            }
        };

        $needsEmailVerificationForContracts = $user->email_verified_at === null && $normalizedUserEmail !== '';

        $pendingPreviews = collect();
        if (Schema::hasColumn('invoices', 'contract_preview')) {
            $previews = app(ManualContractPreviewService::class);
            $pendingPreviews = $previews->approvedInvoices()
                ->whereHas('transaction', $userFilter)
                ->get()->map(function (Invoice $invoice) use ($previews, $user) {
                    $subject = $previews->approvedSubject($invoice);
                    if (! $subject || ! $this->ownsTransaction($invoice->transaction, $user)) {
                        return null;
                    }

                    return [
                        'id' => $invoice->id,
                        'contract_number' => $invoice->invoice_number,
                        'service' => $invoice->transaction->room_type === 'Private Office' ? 'po' : 'vo',
                        'status' => 'draft',
                        'is_pending_invoice_preview' => true,
                        'preview_url' => route('customer.contracts.invoice-preview', $invoice),
                        'start_date' => $subject['startDate']->format('d/m/Y'),
                        'end_date' => $subject['endDate']->format('d/m/Y'),
                    ];
                })->filter();
        }

        $pendingManualTransaction = fn ($query) => $query->manual()->where('status', 'pending');

        // Hitung total kontrak masing-masing layanan untuk tab badge
        $voCount = Contract::where(function ($q) {
                $q->where('type', '!=', 'Private Office')->orWhereNull('type')->orWhereNull('po_snapshot');
            })
            ->whereHas('transaction', $userFilter)
            ->whereDoesntHave('transaction', $pendingManualTransaction)
            ->whereIn('status', ['active', 'expired', 'terminated', 'renewed'])
            ->count() + $pendingPreviews->where('service', 'vo')->count();

        $poCount = Contract::where('type', 'Private Office')
            ->whereNotNull('po_snapshot')
            ->whereHas('transaction', $userFilter)
            ->whereDoesntHave('transaction', $pendingManualTransaction)
            ->whereIn('status', ['active', 'expired', 'terminated', 'renewed', 'draft'])
            ->count() + $pendingPreviews->where('service', 'po')->count();

        // Tentukan service aktif (vo atau po)
        $service = $request->query('service');
        if (!in_array($service, ['vo', 'po'], true)) {
            $service = ($voCount === 0 && $poCount > 0) ? 'po' : 'vo';
        }

        if ($service === 'po') {
            // Base query untuk Private Office
            $query = Contract::with(['transaction.room.location', 'addendums.transaction.room.location'])
                ->where('type', 'Private Office')
                ->whereNotNull('po_snapshot')
                ->whereHas('transaction', $userFilter)
                ->whereDoesntHave('transaction', $pendingManualTransaction)
                ->whereIn('status', ['active', 'expired', 'terminated', 'renewed', 'draft']);

            if ($request->filled('open_termin')) {
                $openId = (int) $request->open_termin;
                $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$openId]);
            }

            $query->latest('id');

            $allContracts = (clone $query)->get();
            $stats = [
                'total'    => $allContracts->count(),
                'active'   => $allContracts->where('status', 'active')->count(),
                'pending'  => $allContracts->whereIn('status', ['draft', 'pending'])->count(),
                'expired'  => $allContracts->whereIn('status', ['expired', 'terminated'])->count(),
                'renewed'  => $allContracts->where('status', 'renewed')->count(),
            ];

            if ($request->filled('status')) {
                if ($request->status === 'pending') {
                    $query->whereIn('status', ['draft', 'pending']);
                } else {
                    $query->where('status', $request->status);
                }
            }

            $contracts = $query->paginate(10)->withQueryString();

            $contractsData = $contracts->map(function ($c) {
                $snapshot = $c->po_snapshot ?? [];
                $room = $snapshot['room'] ?? [];
                $location = $snapshot['location'] ?? [];
                $party = $snapshot['party'] ?? [];

                $installments = DB::table('po_lease_installments')
                    ->where('contract_id', $c->id)
                    ->orderBy('position')
                    ->get();

                $paidCount = $installments->whereNotNull('paid_at')->count();
                $totalCount = $installments->count();

                $versions = DB::table('po_document_versions')
                    ->where('contract_id', $c->id)
                    ->orderByDesc('id')
                    ->get();
                $latestVersion = $versions->first();
                $isSigned = !empty($c->signed_at) || ($latestVersion && !empty($latestVersion->signed_at));
                $hasEmaterai = $c->hasEmaterai() || ($latestVersion && (!empty($latestVersion->stamp_path) || !empty($latestVersion->final_path)));
                $isFinalReady = ($isSigned && $hasEmaterai) || (bool) $c->document_ready || ($latestVersion && app(\App\Services\PrivateOffice\DocumentService::class)->ready($latestVersion));

                $displayStatus = $c->status;
                if ($c->status === 'draft') {
                    $displayStatus = 'Menunggu Termin Pertama';
                } elseif ($c->status === 'active') {
                    $displayStatus = $isSigned ? 'Aktif' : 'Menunggu TTD';
                }

                $roomNumber = $room['number'] ?? $c->transaction?->room?->room_number ?? '-';
                $locationName = $location['name'] ?? $c->transaction?->location?->name ?? '-';
                $unitLabel = 'Unit ' . $roomNumber . ' — ' . $locationName;

                return [
                    'id'                      => $c->id,
                    'contract_number'         => $c->contract_number ?: ('Draft — ' . ($c->transaction?->order_id ?? $c->id)),
                    'type'                    => 'Private Office',
                    'service_type'            => 'po',
                    'category'                => 'Private Office',
                    'unit_label'              => $unitLabel,
                    'room_number'             => $roomNumber,
                    'location_name'           => $locationName,
                    'floor'                   => $room['floor'] ?? null,
                    'capacity'                => $room['capacity'] ?? null,
                    'status'                  => $c->status,
                    'display_status'          => $displayStatus,
                    'start_date'              => $c->start_date ? $c->start_date->format('d/m/Y') : '-',
                    'end_date'                => $c->end_date ? $c->end_date->format('d/m/Y') : '-',
                    'remaining_days'          => $c->remaining_days,
                    'has_ematerai'            => $hasEmaterai,
                    'is_final_document_ready' => $isFinalReady,
                    'has_pdf'                 => true,
                    'termination_reason'      => $c->termination_reason ?? null,
                    'created_at'              => $c->created_at?->toDateString(),
                    'is_signed'               => $isSigned,
                    'sign_url'                => route('po.sign', $c->id),
                    'preview_url'             => route('po.document', $c->id) . '?preview=1&v=' . time(),
                    'download_url'            => route('po.document', $c->id) . '?final=1',
                    'renew_url'               => route('customer.contracts.po_renew.form', $c->id),
                    'gross_amount'            => (int) ($snapshot['total_amount'] ?? $c->transaction?->gross_amount ?? 0),
                    'rent_amount'             => (int) ($snapshot['rent_amount'] ?? 0),
                    'deposit'                 => (int) ($snapshot['deposit'] ?? 0),
                    'installment_paid'        => $paidCount,
                    'installment_total'       => $totalCount,
                    'installments'            => $installments->map(function ($inst) {
                        return [
                            'id'        => $inst->id,
                            'position'  => $inst->position,
                            'amount'    => (int) $inst->amount,
                            'due_date'  => $inst->due_date ? Carbon::parse($inst->due_date)->format('d/m/Y') : '-',
                            'is_paid'   => !empty($inst->paid_at),
                            'paid_at'   => $inst->paid_at ? Carbon::parse($inst->paid_at)->format('d/m/Y H:i') : null,
                            'order_id'  => $inst->order_id ?? null,
                        ];
                    })->values()->all(),
                    'addendums'               => $c->addendums->map(function ($a) use ($versions, $c) {
                        $addVer = $versions->where('addendum_id', $a->id)->first();
                        $isSigned = !empty($a->signed_at) || ($addVer && !empty($addVer->signed_at));
                        $hasEmaterai = $a->hasEmaterai() || ($addVer && (!empty($addVer->stamp_path) || !empty($addVer->final_path)));
                        $isFinalReady = ($isSigned && $hasEmaterai) || (bool) $a->document_ready || ($addVer && app(\App\Services\PrivateOffice\DocumentService::class)->ready($addVer));

                        $addSnapshot = $a->po_snapshot;
                        $contractSnapshot = $c->po_snapshot;

                        $addRoom = is_array($addSnapshot) ? ($addSnapshot['room'] ?? null) : null;
                        $contractRoom = is_array($contractSnapshot) ? ($contractSnapshot['room'] ?? null) : null;

                        $currentRoomNumber = (string) ($contractRoom['number'] ?? '');
                        $targetRoomNumber = (string) ($addRoom['number'] ?? $currentRoomNumber);
                        $currentRoomId = (int) ($contractRoom['id'] ?? 0);
                        $targetRoomId = (int) ($addRoom['id'] ?? $currentRoomId);

                        $isRoomChanged = false;
                        if ($targetRoomId && $currentRoomId && $targetRoomId !== $currentRoomId) {
                            $isRoomChanged = true;
                        } elseif ($targetRoomNumber !== '' && $currentRoomNumber !== '' && $targetRoomNumber !== $currentRoomNumber) {
                            $isRoomChanged = true;
                        } elseif (($addSnapshot['kind'] ?? '') === 'transfer') {
                            $isRoomChanged = true;
                        }

                        return [
                            'id'                      => $a->id,
                            'number'                  => $a->addendum_number ?: ('Addendum #' . $a->addendum_order),
                            'status'                  => $a->status,
                            'display_status'          => $a->status,
                            'start_date'              => $a->start_date ? $a->start_date->format('d/m/Y') : '-',
                            'end_date'                => $a->end_date ? $a->end_date->format('d/m/Y') : '-',
                            'remaining_days'          => $a->remaining_days,
                            'is_signed'               => $isSigned,
                            'has_ematerai'            => $hasEmaterai,
                            'is_final_document_ready' => $isFinalReady,
                            'preview_url'             => route('po.addendum.document', [$c->id, $a->id]) . '?preview=1&v=' . time(),
                            'download_url'            => route('po.addendum.document', [$c->id, $a->id]) . '?final=1',
                            'sign_url'                => route('po.addendum.sign', [$c->id, $a->id]),
                            'renew_url'               => route('customer.contracts.po_renew.form', $c->id),
                            'has_pdf'                 => true,
                            'is_room_changed'         => $isRoomChanged,
                            'target_room_number'      => $targetRoomNumber,
                            'target_room_floor'       => $addRoom['floor'] ?? null,
                            'target_room_size'        => $addRoom['size_m2'] ?? null,
                            'target_room_capacity'    => $addRoom['capacity'] ?? null,
                            'current_room_number'     => $currentRoomNumber,
                        ];
                    })->values()->all(),
                ];
            });
        } else {
            // Base query untuk Virtual Office
            $query = Contract::with(['transaction.serviceCategory', 'addendums'])
                ->where(function ($q) {
                    $q->where('type', '!=', 'Private Office')->orWhereNull('type')->orWhereNull('po_snapshot');
                })
                ->whereHas('transaction', $userFilter)
                ->whereDoesntHave('transaction', $pendingManualTransaction)
                ->whereIn('status', ['active', 'expired', 'terminated', 'renewed'])
                ->latest();

            // ✅ Stats dihitung dari SEMUA data user (sebelum filter status & paginate).
            // Clone diambil DULU agar filter status di bawah tidak ikut memengaruhi angka stats.
            $allContracts = (clone $query)->get();
            $stats = [
                'total'    => $allContracts->count(),
                'active'   => $allContracts->where('status', 'active')->count(),
                'expired'  => $allContracts->where('status', 'expired')->count(),
                'renewed'  => $allContracts->where('status', 'renewed')->count(),
            ];

            // ✅ Filter server-side by status (hanya memengaruhi daftar yang dipaginate, bukan stats)
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $contracts = $query->paginate(10)->withQueryString();

            $contractsData = $contracts->map(function ($c) {
                $hasEmaterai   = method_exists($c, 'hasEmaterai') ? $c->hasEmaterai() : (!empty($c->ematerai_path));
                $displayStatus = $c->status === 'renewed' && $c->remaining_days > 0 ? 'active_renewed' : $c->status;
                if ($c->status === 'active' && !$hasEmaterai) {
                    $displayStatus = 'on_process';
                }

                return [
                    'id'                      => $c->id,
                    'contract_number'         => $c->contract_number,
                    'type'                    => $c->type ?: 'Virtual Office',
                    'service_type'            => 'vo',
                    'category'                => $c->transaction?->serviceCategory?->name, // nama kategori dari service_categories (mis. Executive/Premiere)
                    'status'                  => $c->status,
                    'start_date'              => $c->formatted_start_date ?? '-',
                    'end_date'                => $c->formatted_end_date ?? '-',
                    'remaining_days'          => $c->remaining_days,
                    'display_status'          => $displayStatus,
                    'has_ematerai'            => $hasEmaterai,
                    'is_final_document_ready' => $c->isFinalDocumentReady(),
                    'has_pdf'                 => $c->hasPdf() || in_array($c->status, ['active', 'expired', 'renewed']),
                    'termination_reason'      => $c->termination_reason ?? null, // ✅ tambah ini
                    'created_at'              => $c->created_at?->toDateString(),
                    'is_signed'               => $c->isSigned(),
                    'sign_url'                => route('customer.contracts.sign', $c->id),
                    'preview_url'             => \Illuminate\Support\Facades\Route::has('customer.contracts.preview') ? route('customer.contracts.preview', $c->id) : null,
                    'download_url'            => route('customer.contracts.download', $c->id), // ✅ URL dari route
                    'renew_url'               => route('customer.contracts.renew.form', $c->id),    // ✅ URL dari route
                    'renewal_count'           => $c->addendums->filter(fn ($a) => in_array($a->status, ['active', 'renewed'])
                        || ($a->status === 'expired' && $a->transaction?->status === 'settlement'))->count(),
                    'addendums'               => $c->addendums->filter(function ($a) {
                        // Jangan tampilkan draft gagal/dibatalkan yang tidak pernah dibayar di riwayat perpanjangan resmi
                        if (in_array($a->status, ['expired', 'terminated']) && optional($a->transaction)->status !== 'settlement') {
                            return false;
                        }
                        return true;
                    })->values()->map(function ($a) {
                        $isLatest = \App\Models\Addendum::where('contract_id', $a->contract_id)
                            ->whereIn('status', ['active', 'renewed'])
                            ->max('addendum_order') == $a->addendum_order;

                        $hasEmaterai    = method_exists($a, 'hasEmaterai') ? $a->hasEmaterai() : (!empty($a->ematerai_path));
                        $hasEmateraiPdf = method_exists($a, 'hasEmateraiPdf') ? $a->hasEmateraiPdf() : false;

                        return [
                            'id'                      => $a->id,
                            'number'                  => $a->addendum_number,
                            'date'                    => $a->formatted_addendum_date,
                            'end_date'                => $a->formatted_end_date, // P2: tanggal berlaku addendum yang benar
                            'status'                  => $a->status,
                            'display_status'          => $a->status === 'active' && $a->start_date?->isAfter(today())
                                ? 'scheduled'
                                : ($a->status === 'renewed' && $a->remaining_days > 0 ? 'active_renewed' : $a->status),
                            'remaining_days'          => $a->remaining_days,
                            'remaining_lease_days'    => $a->end_date
                                ? max(0, (int) today()->diffInDays($a->end_date->copy()->startOfDay(), false))
                                : null,
                            'status_badge'            => $a->status_badge,
                            'is_signed'               => $a->isSigned(),
                            'has_ematerai'            => $hasEmaterai,
                            'has_ematerai_pdf'        => $hasEmateraiPdf,
                            'is_final_document_ready' => $a->isFinalDocumentReady(),
                            'sign_url'                => route('customer.addendums.sign', $a->id),
                            'preview_url'             => \Illuminate\Support\Facades\Route::has('customer.addendums.preview') ? route('customer.addendums.preview', $a->id) : null,
                            'download_url'            => route('customer.addendums.download', $a->id),
                            'renew_url'               => route('customer.addendums.renew.form', $a->id),
                            // Dokumen resmi tetap dapat diunduh setelah addendum lama
                            // berubah menjadi renewed. Upload PDF e-materai eksternal
                            // juga merupakan PDF yang valid walaupun file_path draf
                            // sengaja dikosongkan saat proses upload.
                            'has_pdf'                 => $a->hasPdf()
                                || $hasEmateraiPdf
                                || in_array($a->status, ['active', 'renewed', 'expired']),
                            'is_latest'               => $isLatest,
                            'snap_token'              => $a->transaction?->snap_token,
                        ];
                    }),
                ];
            });
        }

        $pendingPreviews = $pendingPreviews->where('service', $service)->values();
        $stats['total'] += $pendingPreviews->count();
        $stats['pending'] = ($stats['pending'] ?? 0) + $pendingPreviews->count();
        if ($request->filled('status') && $request->query('status') !== 'pending') {
            $pendingPreviews = collect();
        }

        return view('layouts.dashboard.contract', compact('contracts', 'contractsData', 'stats', 'service', 'voCount', 'poCount', 'pendingPreviews', 'needsEmailVerificationForContracts'));
    }

    public function invoicePreview(Request $request, Invoice $invoice, ManualContractPreviewService $previews)
    {
        abort_unless($this->ownsTransaction($invoice->transaction, $request->user()), 403);
        $subject = $previews->approvedSubject($invoice);
        abort_unless($subject, 404);

        return $previews->response($invoice, $subject);
    }

    /**
     * Download PDF kontrak
     */
    public function download(Contract $contract)
    {
        abort_if(ManualContractPreviewService::isPendingManualContract($contract), 403);
        $transaction = $contract->transaction;
        $user = auth()->user();

        $isOwner = $this->ownsTransaction($transaction, $user);

        abort_if(!$isOwner, 403, 'Unauthorized access');

        // Guard: Kontrak belum bisa diunduh jika e-materai belum dipasang
        if (!$contract->isFinalDocumentReady()) {
            return redirect()->route('customer.contracts.index')
                ->with('error', 'Dokumen final dapat diunduh setelah tanda tangan dan E-Materai lengkap. Silakan gunakan tombol Pratinjau.');
        }

        // Jika ada file PDF e-materai dari sistem eksternal, stream langsung file tersebut
        if ($contract->hasEmateraiPdf()) {
            $filename = basename($contract->ematerai_pdf_path);
            $fullPath = Storage::disk('public')->path($contract->ematerai_pdf_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        if (!$contract->file_path || !Storage::disk('public')->exists($contract->file_path)) {
            // Attempt to regenerate PDF if missing from disk
            $contract->load(['transaction.location.city', 'transaction.user', 'invoice', 'parentContract']);
            $transaction = $contract->transaction;
            $invoice     = $contract->invoice ?? $transaction?->invoice;

            if (!$transaction || !$invoice) {
                return back()->with('error', 'Data kontrak tidak lengkap, tidak bisa regenerate PDF.');
            }

            try {
                $contractDate = $contract->contract_date ?? now();
                $bulan        = $transaction->bulan ?? 12;
                $tahun        = $transaction->tahun ?? null;
                $startDate    = $contract->start_date ?? $contractDate;
                $endDate      = $contract->end_date
                    ? Carbon::parse($contract->end_date)
                    : ($tahun
                        ? Carbon::parse($startDate)->addYears($tahun)->subDay()
                        : Carbon::parse($startDate)->addMonths($bulan)->subDay());
                $durasiTeks   = $this->formatDurationText(Carbon::parse($startDate), $endDate, $bulan, $tahun);

                // Kalkulasi nominal sewa
                $deposit     = (int) ($transaction->deposit ?? 0);
                $grossAmount = (int) $transaction->gross_amount;
                $sewaAmount  = $transaction->pureRentAmount();

                if (!$contract->hasPublicToken()) {
                    $this->generatePublicToken($contract);
                    $contract->refresh();
                }

                $qrCodeBase64 = $this->generateQrCodeBase64($contract->public_token);

                $pdf = Pdf::loadView('layouts.admin.virtual-office-pdf', [
                    'contract'          => $contract,
                    'transaction'       => $transaction,
                    'invoice'           => $invoice,
                    'contractDate'      => Carbon::parse($contractDate),
                    'startDate'         => Carbon::parse($startDate),
                    'endDate'           => $endDate,
                    'durasiTeks'        => $durasiTeks,
                    'contractNumber'    => $contract->contract_number,
                    'terbilang_amount'  => $this->amountToWords($grossAmount),
                    'terbilang_deposit' => $this->amountToWords($deposit),
                    'sewa_amount'       => $sewaAmount,
                    'terbilang_sewa'    => $this->amountToWords($sewaAmount),
                    'qrCodeBase64'      => $qrCodeBase64,
                    'directorSignature' => $this->directorSignatureBase64(),
                    'customerSignature' => $this->customerSignatureBase64($contract),
                    'emateraiBase64'    => $this->emateraiBase64($contract),
                    'isRenewal'         => $contract->isRenewal(),
                    'parentContract'    => $contract->parentContract,
                    'isPreview'         => false,
                ])->setPaper('A4', 'portrait');

                $filename = basename($contract->file_path ?: 'Kontrak-' . $contract->id . '.pdf');
                if (!$contract->file_path) {
                    $contract->file_path = 'contracts/' . $filename;
                    $contract->save();
                }
                
                Storage::disk('public')->put($contract->file_path, $pdf->output());

                Log::info('Customer Contract PDF regenerated successfully.', [
                    'contract_id' => $contract->id,
                    'file_path'   => $contract->file_path,
                ]);

            } catch (\Exception $e) {
                Log::error('Failed to regenerate contract PDF for customer.', [
                    'contract_id' => $contract->id,
                    'error'       => $e->getMessage(),
                ]);
                return back()->with('error', 'Gagal generate PDF: ' . $e->getMessage());
            }
        }

        $filename = basename($contract->file_path);
        $fullPath = Storage::disk('public')->path($contract->file_path);

        return response()->file($fullPath, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Preview PDF kontrak (stream inline dengan watermark bila belum bermaterai)
     */
    public function preview(Contract $contract)
    {
        abort_if(ManualContractPreviewService::isPendingManualContract($contract), 403);
        $transaction = $contract->transaction;
        $user = auth()->user();

        $isOwner = $this->ownsTransaction($transaction, $user);

        abort_if(!$isOwner, 403, 'Unauthorized access');

        // 1. Jika ada file PDF e-materai dari sistem eksternal, stream langsung file tersebut
        $hasEmateraiPdf = method_exists($contract, 'hasEmateraiPdf') && $contract->hasEmateraiPdf();
        if ($hasEmateraiPdf) {
            $filename = basename($contract->ematerai_pdf_path);
            $fullPath = Storage::disk('public')->path($contract->ematerai_pdf_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        // File resmi hanya boleh dipakai untuk preview jika dokumen sudah final.
        // Sebelum final, preview harus dirender dinamis dengan watermark dan tidak
        // boleh memakai/menimpa cache PDF operasional milik finance/admin.
        if ($contract->isFinalDocumentReady()
            && !empty($contract->file_path)
            && Storage::disk('public')->exists($contract->file_path)) {
            $filename = basename($contract->file_path);
            $fullPath = Storage::disk('public')->path($contract->file_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        $contract->load(['transaction.location.city', 'transaction.user', 'invoice', 'parentContract']);
        $transaction = $contract->transaction;
        $invoice     = $contract->invoice ?? $transaction?->invoice;

        if (!$transaction) {
            abort(404, 'Data transaksi tidak ditemukan.');
        }

        try {
            $contractDate = $contract->contract_date ?? now();
            $bulan        = $transaction->bulan ?? 12;
            $tahun        = $transaction->tahun ?? null;
            $startDate    = $contract->start_date ?? $contractDate;
            $endDate      = $contract->end_date
                ? Carbon::parse($contract->end_date)
                : ($tahun
                    ? Carbon::parse($startDate)->addYears($tahun)->subDay()
                    : Carbon::parse($startDate)->addMonths($bulan)->subDay());
            $durasiTeks   = $this->formatDurationText(Carbon::parse($startDate), $endDate, $bulan, $tahun);

            $deposit     = (int) ($transaction->deposit ?? 0);
            $grossAmount = (int) $transaction->gross_amount;
            $sewaAmount  = $transaction->pureRentAmount();

            if (!$contract->hasPublicToken()) {
                $this->generatePublicToken($contract);
                $contract->refresh();
            }

            $qrCodeBase64 = $this->generateQrCodeBase64($contract->public_token);

            $hasEmaterai = method_exists($contract, 'hasEmaterai') ? $contract->hasEmaterai() : !empty($contract->ematerai_path);
            $isRenewal   = method_exists($contract, 'isRenewal') ? $contract->isRenewal() : (bool) $contract->is_renewal;

            $pdf = Pdf::loadView('layouts.admin.virtual-office-pdf', [
                'contract'          => $contract,
                'transaction'       => $transaction,
                'invoice'           => $invoice,
                'contractDate'      => Carbon::parse($contractDate),
                'startDate'         => Carbon::parse($startDate),
                'endDate'           => $endDate,
                'durasiTeks'        => $durasiTeks,
                'contractNumber'    => $contract->contract_number,
                'terbilang_amount'  => $this->amountToWords($grossAmount),
                'terbilang_deposit' => $this->amountToWords($deposit),
                'sewa_amount'       => $sewaAmount,
                'terbilang_sewa'    => $this->amountToWords($sewaAmount),
                'qrCodeBase64'      => $qrCodeBase64,
                'directorSignature' => $this->directorSignatureBase64(),
                'customerSignature' => $this->customerSignatureBase64($contract),
                'emateraiBase64'    => $this->emateraiBase64($contract),
                'isRenewal'         => $isRenewal,
                'parentContract'    => $contract->parentContract ?? null,
                'isPreview'         => !$hasEmaterai,
            ])->setPaper('A4', 'portrait');

            $safeFilename = 'Preview-Kontrak-' . preg_replace('/[^A-Za-z0-9\-]/', '-', $contract->contract_number ?: (string)$contract->id) . '.pdf';
            return $pdf->stream($safeFilename);

        } catch (\Throwable $e) {
            Log::error('Failed to preview contract PDF.', [
                'contract_id' => $contract->id,
                'error'       => $e->getMessage(),
            ]);

            abort(500, 'Gagal memuat pratinjau PDF: ' . $e->getMessage());
        }
    }

    /**
     * Tanda tangan kontrak oleh customer (Pihak Kedua).
     * Menyimpan gambar TTD dari canvas, mencatat jejak audit, lalu menghapus PDF lama
     * agar di-regenerate dengan TTD tertanam saat diunduh berikutnya.
     */
    public function signContract(Request $request, Contract $contract)
    {
        abort_if(ManualContractPreviewService::isPendingManualContract($contract), 403);
        $user        = auth()->user();
        $transaction = $contract->transaction;

        $isOwner = $this->ownsTransaction($transaction, $user);
        abort_if(!$isOwner, 403, 'Unauthorized access');

        if ($contract->status === 'terminated') {
            return $this->jsonOrRedirect($request, false, 'Kontrak yang dibatalkan tidak dapat ditandatangani.', 422);
        }

        $request->validate([
            'signature' => 'required|string',
        ]);

        $isUpdate = $contract->isSigned();

        // Jika sebelumnya sudah ada file gambar TTD, bersihkan dari storage
        if ($contract->signature_path && Storage::disk('public')->exists($contract->signature_path)) {
            Storage::disk('public')->delete($contract->signature_path);
        }

        try {
            $path = $this->storeSignatureImage($request->signature, 'contract-' . $contract->id);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonOrRedirect($request, false, $e->getMessage(), 422);
        }

        // Hapus PDF lama → download() & preview() akan regenerate dengan TTD tertanam terbaru.
        if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
            Storage::disk('public')->delete($contract->file_path);
        }

        $contract->update([
            'signature_path' => $path,
            'signed_at'      => now(),
            'signed_by_name' => $user->name ?? $transaction->nama_lengkap ?? null,
            'signed_ip'      => $request->ip(),
            'file_path'      => null,
            // PDF utuh dari provider eksternal tidak berisi TTD yang baru.
            // Admin tetap boleh memasang materai lebih dulu, tetapi perlu upload
            // ulang PDF final setelah customer menandatangani.
            'ematerai_pdf_needs_refresh' => !empty($contract->ematerai_pdf_path),
        ]);

        Log::info($isUpdate ? 'Contract signature updated by customer.' : 'Contract signed by customer.', [
            'contract_id' => $contract->id,
            'user_id'     => $user->id,
            'signed_ip'   => $request->ip(),
            'is_update'   => $isUpdate,
        ]);

        $message = $isUpdate
            ? 'Tanda tangan kontrak berhasil diperbarui.'
            : 'Kontrak berhasil ditandatangani.';

        return $this->jsonOrRedirect($request, true, $message);
    }

    /**
     * Tanda tangan Addendum oleh customer (Pihak Kedua).
     */
    public function signAddendum(Request $request, \App\Models\Addendum $addendum)
    {
        $user        = auth()->user();
        $transaction = $addendum->transaction ?? $addendum->contract?->transaction;

        $isOwner = $this->ownsTransaction($transaction, $user);
        abort_if(!$isOwner, 403, 'Unauthorized access');

        if ($addendum->status === 'terminated') {
            return $this->jsonOrRedirect($request, false, 'Addendum yang dibatalkan tidak dapat ditandatangani.', 422);
        }

        $request->validate([
            'signature' => 'required|string',
        ]);

        $isUpdate = $addendum->isSigned();

        // Jika sebelumnya sudah ada file gambar TTD addendum, bersihkan dari storage
        if ($addendum->signature_path && Storage::disk('public')->exists($addendum->signature_path)) {
            Storage::disk('public')->delete($addendum->signature_path);
        }

        try {
            $path = $this->storeSignatureImage($request->signature, 'addendum-' . $addendum->id);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonOrRedirect($request, false, $e->getMessage(), 422);
        }

        if ($addendum->file_path && Storage::disk('public')->exists($addendum->file_path)) {
            Storage::disk('public')->delete($addendum->file_path);
        }

        $addendum->update([
            'signature_path' => $path,
            'signed_at'      => now(),
            'signed_by_name' => $user->name ?? $transaction->nama_lengkap ?? null,
            'signed_ip'      => $request->ip(),
            'file_path'      => null,
            'ematerai_pdf_needs_refresh' => !empty($addendum->ematerai_pdf_path),
        ]);

        Log::info($isUpdate ? 'Addendum signature updated by customer.' : 'Addendum signed by customer.', [
            'addendum_id' => $addendum->id,
            'user_id'     => $user->id,
            'signed_ip'   => $request->ip(),
            'is_update'   => $isUpdate,
        ]);

        $message = $isUpdate
            ? 'Tanda tangan perpanjangan berhasil diperbarui.'
            : 'Addendum berhasil ditandatangani.';

        return $this->jsonOrRedirect($request, true, $message);
    }

    /**
     * Preview PDF Addendum (stream inline dengan watermark bila belum bermaterai)
     */
    public function previewAddendum(\App\Models\Addendum $addendum)
    {
        $transaction = $addendum->transaction;
        if (!$transaction) {
            $transaction = $addendum->contract?->transaction;
        }

        $user = auth()->user();

        $isOwner = $this->ownsTransaction($transaction, $user);

        abort_if(!$isOwner, 403, 'Unauthorized access');

        // 1. Jika ada file PDF e-materai dari sistem eksternal, stream langsung file tersebut
        $hasEmateraiPdf = method_exists($addendum, 'hasEmateraiPdf') && $addendum->hasEmateraiPdf();
        if ($hasEmateraiPdf) {
            $filename = basename($addendum->ematerai_pdf_path);
            $fullPath = Storage::disk('public')->path($addendum->ematerai_pdf_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        // Sama seperti kontrak: cache resmi hanya digunakan setelah dokumen final.
        // Preview addendum yang belum final selalu dirender dengan watermark dan
        // tidak disimpan ke file_path operasional.
        if ($addendum->isFinalDocumentReady()
            && !empty($addendum->file_path)
            && Storage::disk('public')->exists($addendum->file_path)) {
            $filename = basename($addendum->file_path);
            $fullPath = Storage::disk('public')->path($addendum->file_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        $addendum->load([
            'contract.transaction.location.city',
            'transaction.location.city',
            'parentAddendum',
            'invoice',
        ]);

        $txn              = $addendum->transaction ?? $addendum->contract?->transaction;
        $originalContract = $addendum->contract;
        $parentAddendum   = $addendum->parentAddendum;

        if (!$txn) {
            abort(404, 'Data transaksi tidak ditemukan untuk pratinjau PDF Addendum.');
        }

        try {
            if (!$addendum->public_token) {
                $this->generatePublicToken($addendum);
                $addendum->refresh();
            }
            $qrCodeBase64 = $this->generateQrCodeBase64($addendum->public_token, 'addendum.public.verify');

            $terbilang_baru     = $this->amountToWords((int) $addendum->gross_amount);
            $originalTx       = $originalContract?->transaction;
            $originalRentOnly = $originalTx
                ? max(0, (int) $originalTx->gross_amount - (int) ($originalTx->bundling_amount ?? 0))
                : 0;
            $terbilang_original = $this->amountToWords($originalRentOnly);
            $terbilang_sebelum  = $parentAddendum
                ? $this->amountToWords((int) $parentAddendum->gross_amount)
                : '';

            $pdf = Pdf::loadView('layouts.admin.virtual-office-addendum-pdf', [
                'addendum'           => $addendum,
                'transaction'        => $txn,
                'originalContract'   => $originalContract,
                'parentAddendum'     => $parentAddendum,
                'terbilang_baru'     => $terbilang_baru,
                'terbilang_original' => $terbilang_original,
                'terbilang_sebelum'  => $terbilang_sebelum,
                'qrCodeBase64'       => $qrCodeBase64,
                'directorSignature'  => $this->directorSignatureBase64(),
                'customerSignature'  => $this->customerSignatureBase64($addendum),
                'emateraiBase64'     => $this->emateraiBase64($addendum),
                'isPreview'          => method_exists($addendum, 'hasEmaterai') ? !$addendum->hasEmaterai() : true,
            ])->setPaper('A4', 'portrait');

            $safeFilename = 'Preview-Addendum-' . preg_replace('/[^A-Za-z0-9\-]/', '-', $addendum->addendum_number ?: (string)$addendum->id) . '.pdf';
            return $pdf->stream($safeFilename);

        } catch (\Throwable $e) {
            Log::error('Failed to preview Addendum PDF.', [
                'addendum_id' => $addendum->id,
                'error'       => $e->getMessage(),
            ]);
            abort(500, 'Gagal memuat pratinjau addendum: ' . $e->getMessage());
        }
    }

    /**
     * Download PDF Addendum
     */
    public function downloadAddendum(\App\Models\Addendum $addendum)
    {
        $transaction = $addendum->transaction;
        if (!$transaction) {
            $transaction = $addendum->contract?->transaction;
        }
        
        $user = auth()->user();

        $isOwner = $this->ownsTransaction($transaction, $user);

        abort_if(!$isOwner, 403, 'Unauthorized access');

        // Guard: Addendum belum bisa diunduh jika e-materai belum dipasang
        $hasEmaterai = method_exists($addendum, 'hasEmaterai') ? $addendum->hasEmaterai() : (!empty($addendum->ematerai_path));
        if (!$addendum->isFinalDocumentReady()) {
            return redirect()->route('customer.contracts.index')
                ->with('error', 'Dokumen final dapat diunduh setelah tanda tangan dan E-Materai lengkap. Silakan gunakan tombol Pratinjau.');
        }

        // Jika ada file PDF e-materai dari sistem eksternal, stream langsung file tersebut
        $hasEmateraiPdf = method_exists($addendum, 'hasEmateraiPdf') ? $addendum->hasEmateraiPdf() : (!empty($addendum->ematerai_pdf_path) && Storage::disk('public')->exists($addendum->ematerai_pdf_path));
        if ($hasEmateraiPdf) {
            $filename = basename($addendum->ematerai_pdf_path);
            $fullPath = Storage::disk('public')->path($addendum->ematerai_pdf_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        if (!$addendum->file_path || !Storage::disk('public')->exists($addendum->file_path)) {
            // Regenerate PDF dari data yang tersimpan
            $addendum->load([
                'contract.transaction.location.city',
                'transaction.location.city',
                'parentAddendum',
                'invoice',
            ]);

            $txn              = $addendum->transaction ?? $addendum->contract?->transaction;
            $originalContract = $addendum->contract;
            $parentAddendum   = $addendum->parentAddendum;

            if (!$txn) {
                return back()->with('error', 'Data transaksi tidak ditemukan untuk regenerate PDF.');
            }

            try {
                if (!$addendum->public_token) {
                    $this->generatePublicToken($addendum);
                    $addendum->refresh();
                }
                $qrCodeBase64 = $this->generateQrCodeBase64($addendum->public_token, 'addendum.public.verify');

                $terbilang_baru     = $this->amountToWords((int) $addendum->gross_amount);
                $originalTx       = $originalContract?->transaction;
                $originalRentOnly = $originalTx
                    ? max(0, (int) $originalTx->gross_amount - (int) ($originalTx->bundling_amount ?? 0))
                    : 0;
                $terbilang_original = $this->amountToWords($originalRentOnly);
                $terbilang_sebelum  = $parentAddendum
                    ? $this->amountToWords((int) $parentAddendum->gross_amount)
                    : '';

                $pdf = Pdf::loadView('layouts.admin.virtual-office-addendum-pdf', [
                    'addendum'           => $addendum,
                    'transaction'        => $txn,
                    'originalContract'   => $originalContract,
                    'parentAddendum'     => $parentAddendum,
                    'terbilang_baru'     => $terbilang_baru,
                    'terbilang_original' => $terbilang_original,
                    'terbilang_sebelum'  => $terbilang_sebelum,
                    'qrCodeBase64'       => $qrCodeBase64,
                    'directorSignature'  => $this->directorSignatureBase64(),
                    'customerSignature'  => $this->customerSignatureBase64($addendum),
                    'emateraiBase64'     => $this->emateraiBase64($addendum),
                    'isPreview'          => false,
                ])->setPaper('A4', 'portrait');

                if (!$addendum->file_path) {
                    $addendumDate        = $addendum->addendum_date ?? now();
                    $fname               = 'Addendum-' . $addendum->roman_order
                                         . '-' . preg_replace('/[^A-Za-z0-9\-]/', '-', $txn->order_id ?? $addendum->id)
                                         . '-' . Carbon::parse($addendumDate)->format('Ymd') . '.pdf';
                    $addendum->file_path = 'addendums/' . $fname;
                    $addendum->save();
                }

                Storage::disk('public')->put($addendum->file_path, $pdf->output());

                Log::info('Customer Addendum PDF regenerated.', [
                    'addendum_id' => $addendum->id,
                    'file_path'   => $addendum->file_path,
                ]);

                return $pdf->stream(basename($addendum->file_path));

            } catch (\Exception $e) {
                Log::error('Failed to regenerate customer Addendum PDF.', [
                    'addendum_id' => $addendum->id,
                    'error'       => $e->getMessage(),
                ]);
                return back()->with('error', 'Gagal generate PDF addendum: ' . $e->getMessage());
            }
        }

        $filename = basename($addendum->file_path);
        $fullPath = Storage::disk('public')->path($addendum->file_path);

        return response()->file($fullPath, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Halaman form perpanjangan kontrak
     */
    public function renewForm(Contract $contract)
    {
        $user = auth()->user();
        $transaction = $contract->transaction;
        
        $isOwner = $this->ownsTransaction($transaction, $user);
        
        abort_if(!$isOwner, 403, 'Unauthorized access');
        
        if (!in_array($contract->status, ['active', 'expired'])) {
            return redirect()->route('customer.contracts.index')
                ->with('error', 'Kontrak ini tidak dapat diperpanjang.');
        }
        
        $contract->load(['transaction.location', 'transaction.serviceCategory']);

        [$userVouchers, $publicPromos] = $this->customerVouchers($user);

        // Harga di-fetch view via API; voucher dikirim dari sini
        return view('layouts.dashboard.contract-renew', compact('contract', 'userVouchers', 'publicPromos'));
    }

    /**
     * Proses perpanjangan - buat transaksi & dapatkan Midtrans Snap Token
     */
    public function renewProcess(Request $request, $contractId)
    {
        $user = auth()->user();

        Log::info('renewProcess called with:', ['contractId' => $contractId]);

        $oldContract = Contract::find($contractId);

        if (!$oldContract) {
            return $this->jsonOrRedirect($request, false, 'Kontrak tidak ditemukan.', 404);
        }

        $oldTransaction = Transaction::find($oldContract->transaction_id);

        if (!$oldTransaction) {
            return $this->jsonOrRedirect($request, false, 'Data transaksi tidak ditemukan.', 404);
        }

        // Validasi kepemilikan
        $isOwner = $this->ownsTransaction($oldTransaction, $user);

        if (!$isOwner) {
            return $this->jsonOrRedirect($request, false, 'Unauthorized access', 403);
        }

        // Hanya active atau expired yang bisa diperpanjang
        if (!in_array($oldContract->status, ['active', 'expired'])) {
            return $this->jsonOrRedirect($request, false, 'Kontrak ini tidak dapat diperpanjang.', 422);
        }

        $request->validate([
            'duration_type'  => 'required|in:month,year',
            'duration_value' => 'required|integer|min:1|max:60',
            'addendum_date'  => 'required|date', // ← tambahan baru
            'package_id'     => 'nullable|integer|exists:service_prices,id',
            'promo_code'     => 'nullable|string|max:50',
        ]);

        try {
            $durationMonths = app(\App\Services\VirtualOfficePricingService::class)
                ->durationInMonths($request->duration_type, (int) $request->duration_value);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonOrRedirect($request, false, 'Durasi Virtual Office harus antara 1 sampai 5 tahun.', 422);
        }

        if ($oldContract->end_date && Carbon::parse($request->addendum_date)->lte($oldContract->end_date)) {
            return $this->jsonOrRedirect($request, false, 'Tanggal mulai perpanjangan harus setelah masa kontrak sebelumnya berakhir.', 422);
        }

        try {
            DB::beginTransaction();

            // Serialize proses renewal untuk kontrak yang sama. Dengan demikian,
            // dua klik/submit yang tiba hampir bersamaan tidak dapat sama-sama
            // melewati pemeriksaan draft pending lalu membuat dua order Midtrans.
            \App\Models\Contract::whereKey($oldContract->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 1. HARGA PER BULAN — ikut tier (package) yang dipilih; fallback ke tier kontrak lama
            [$pricePerMonth, $categoryId] = $this->resolveRenewalPrice($request->package_id, $oldTransaction);

            if ($pricePerMonth <= 0) {
                throw new \Exception('Harga per bulan tidak ditemukan.');
            }

            if ($request->duration_type === 'month') {
                $subtotal = $pricePerMonth * $request->duration_value;
                $bulan = $request->duration_value;
                $tahun = null;
            } else {
                $subtotal = $pricePerMonth * 12 * $request->duration_value;
                $bulan = null;
                $tahun = $request->duration_value;
            }
            $subtotal = app(\App\Services\VirtualOfficePricingService::class)
                ->calculateSubtotal((float) $pricePerMonth, $durationMonths);

            // 1b. VOUCHER — validasi ulang server-side (jangan percaya diskon dari client)
            [$promoCode, $discountAmount] = $this->resolveRenewalDiscount($request->promo_code, $oldTransaction, $user, $subtotal);
            $totalAmount = max(0, $subtotal - $discountAmount);

            // Parent yang diharapkan merupakan addendum sah terakhir. Identitas
            // parent menjadi bagian dari fingerprint renewal agar draft dari
            // rantai perpanjangan lain tidak pernah ikut terpakai.
            $parentAddendum = \App\Models\Addendum::where('contract_id', $oldContract->id)
                ->whereIn('status', ['active', 'renewed'])
                ->orderByDesc('addendum_order')
                ->first();

            // Idempotensi renewal: bila user menutup Snap lalu mengirim form yang
            // sama lagi, gunakan transaksi pending yang masih berlaku. Jangan
            // membuat order/invoice/addendum baru.
            $existingDraft = $this->findReusablePendingRenewal(
                $oldContract->id,
                $parentAddendum?->id,
                $request->addendum_date,
                $request->duration_type,
                (int) $request->duration_value,
                (int) $totalAmount,
                $categoryId,
                $promoCode,
            );

            if ($existingDraft) {
                $existingTransaction = $existingDraft->transaction;
                DB::commit();

                return response()->json([
                    'success'        => true,
                    'message'        => 'Melanjutkan transaksi perpanjangan yang masih pending.',
                    'order_id'       => $existingTransaction->order_id,
                    'total_amount'   => (int) $existingTransaction->gross_amount,
                    'snap_token'     => $existingTransaction->snap_token,
                    'addendum_id'    => $existingDraft->id,
                    'invoice_number' => $existingDraft->invoice?->invoice_number,
                    'reused'         => true,
                ]);
            }

            // 2. BUAT TRANSAKSI BARU
            $newTransaction = $oldTransaction->replicate();
            $newTransaction->order_id                      = $this->generateRenewalOrderId();
            $newTransaction->bulan                         = $bulan;
            $newTransaction->tahun                         = $tahun;
            $newTransaction->booking_date                  = $request->addendum_date;
            $newTransaction->start_time                    = null;
            $newTransaction->service_category_id           = $categoryId; // ikut tier dipilih
            $newTransaction->gross_amount                  = $totalAmount;
            $newTransaction->bundling_notaris_service_id   = null;
            $newTransaction->bundling_amount               = 0;
            $newTransaction->bundling_use_notaris_partner  = false;
            $newTransaction->promo_code          = $promoCode;
            $newTransaction->discount_amount     = $discountAmount;
            $newTransaction->status              = 'pending';
            $newTransaction->payment_type        = null;
            $newTransaction->snap_token          = null;
            $newTransaction->redirect_url        = null;
            $newTransaction->transaction_time    = now();
            $newTransaction->expired_at           = now()->addHours((int) config('midtrans.snap_expiry_hours', 24));
            $newTransaction->deposit              = 0;
            $newTransaction->is_read              = false;
            $newTransaction->created_at          = now();
            $newTransaction->updated_at          = now();
            $newTransaction->save();

            // Observer normalnya sudah membuat invoice. Gunakan record yang sama;
            // fallback hanya untuk environment yang menonaktifkan model event.
            $newInvoice = $this->resolveOrCreateRenewalInvoice($newTransaction, $user->id);
            $invoiceNumber = $newInvoice->invoice_number;

            // 4. BATALKAN DRAFT PERPANJANGAN LAMA YANG BELUM DIBAYAR (JIKA ADA)
            $staleDrafts = \App\Models\Addendum::where('contract_id', $oldContract->id)
                ->where('status', 'draft')
                ->get();
            foreach ($staleDrafts as $staleDraft) {
                $staleDraft->update(['status' => 'expired']);
                if ($staleDraft->transaction && $staleDraft->transaction->status === 'pending') {
                    $staleDraft->transaction->update(['status' => 'cancel']);
                }
            }

            // Cari original contract (selalu yang pertama)
            $originalContract = $oldContract;

            // Hitung addendum_order HANYA dari addendum yang sah (active / renewed)
            $existingValidAddendums = \App\Models\Addendum::where('contract_id', $originalContract->id)
                ->whereIn('status', ['active', 'renewed'])
                ->count();
            $addendumOrder = $existingValidAddendums + 2; // Mulai dari 2 karena kontrak = I

            // Hitung sequence global
            $sequenceNumber = \App\Models\Addendum::count() + 1;

            // Hitung end_date dari addendum_date + duration (H-1 / subDay)
            $addendumDate = \Carbon\Carbon::parse($request->addendum_date);
            $endDate      = $request->duration_type === 'year'
                ? $addendumDate->copy()->addYears($request->duration_value)->subDay()
                : $addendumDate->copy()->addMonths($request->duration_value)->subDay();

            // 5. SIMPAN DRAFT ADDENDUM (sebelum payment)
            $newAddendum = \App\Models\Addendum::create([
                'contract_id'        => $originalContract->id,
                'transaction_id'     => $newTransaction->id,
                'invoice_id'         => $newInvoice->id,
                'parent_addendum_id' => $parentAddendum?->id ?? null,
                'addendum_order'     => $addendumOrder,
                'sequence_number'    => $sequenceNumber,
                'addendum_date'      => $request->addendum_date,
                'start_date'         => $request->addendum_date, // sama dengan addendum_date
                'end_date'           => $endDate->toDateString(),
                'duration'           => $request->duration_value,
                'duration_type'      => $request->duration_type,
                'gross_amount'       => $totalAmount,
                'status'             => 'draft', // ← draft dulu, active setelah settlement
                'created_by'         => $user->id,
            ]);

            // 6. DAPATKAN MIDTRANS SNAP TOKEN — dipanggil SEBELUM commit. Bila Midtrans gagal,
            //    exception dilempar dan seluruh draft (transaksi/invoice/addendum) ter-rollback,
            //    sehingga tidak menyisakan data sampah.
            $snapToken = $this->getMidtransSnapToken($newTransaction, $user, $oldContract->type);

            // Simpan snap token ke transaksi agar bisa dilanjutkan di mails.blade.php
            $newTransaction->update(['snap_token' => $snapToken]);

            DB::commit();

            Log::info('Contract renewal (addendum) initiated', [
                'old_contract_id'    => $oldContract->id,
                'new_addendum_id'    => $newAddendum->id,
                'addendum_order'     => $addendumOrder,
                'sequence_number'    => $sequenceNumber,
                'new_transaction_id' => $newTransaction->id,
                'order_id'           => $newTransaction->order_id,
                'user_id'            => $user->id,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'        => true,
                    'message'        => 'Transaksi perpanjangan berhasil dibuat.',
                    'order_id'       => $newTransaction->order_id,
                    'total_amount'   => $totalAmount,
                    'snap_token'     => $snapToken,
                    'addendum_id'    => $newAddendum->id,
                    'invoice_number' => $invoiceNumber,
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Contract renewal failed', [
                'contract_id' => $contractId,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);

            return $this->jsonOrRedirect($request, false, 'Gagal memproses perpanjangan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Halaman form perpanjangan Addendum
     */
    public function renewAddendumForm(\App\Models\Addendum $addendum)
    {
        $user = auth()->user();
        
        $transaction = $addendum->transaction;
        if (!$transaction) {
            $transaction = $addendum->contract->transaction;
        }
        
        $isOwner = $this->ownsTransaction($transaction, $user);
        
        abort_if(!$isOwner, 403, 'Unauthorized access');
        
        if (!in_array($addendum->status, ['active', 'expired'])) {
            return redirect()->route('customer.contracts.index')
                ->with('error', 'Addendum ini tidak dapat diperpanjang.');
        }
        
        $addendum->load(['contract.transaction.location', 'contract.transaction.serviceCategory']);

        [$userVouchers, $publicPromos] = $this->customerVouchers($user);

        return view('layouts.dashboard.addendum-renew', compact('addendum', 'userVouchers', 'publicPromos'));
    }

    /**
     * Proses perpanjangan Addendum (Membuat transaksi baru & Addendum draft)
     */
    public function renewAddendumProcess(Request $request, $addendumId)
    {
        $user = auth()->user();

        Log::info('renewAddendumProcess called with:', ['addendumId' => $addendumId]);

        $oldAddendum = \App\Models\Addendum::find($addendumId);

        if (!$oldAddendum) {
            return $this->jsonOrRedirect($request, false, 'Addendum tidak ditemukan.', 404);
        }

        $oldTransaction = Transaction::find($oldAddendum->transaction_id ?? $oldAddendum->contract->transaction_id);

        if (!$oldTransaction) {
            return $this->jsonOrRedirect($request, false, 'Data transaksi asal tidak ditemukan.', 404);
        }

        $isOwner = $this->ownsTransaction($oldTransaction, $user);

        if (!$isOwner) {
            return $this->jsonOrRedirect($request, false, 'Unauthorized access', 403);
        }

        if (!in_array($oldAddendum->status, ['active', 'expired'])) {
            return $this->jsonOrRedirect($request, false, 'Addendum ini tidak dapat diperpanjang.', 422);
        }

        $request->validate([
            'duration_type'  => 'required|in:month,year',
            'duration_value' => 'required|integer|min:1|max:60',
            'addendum_date'  => 'required|date',
            'package_id'     => 'nullable|integer|exists:service_prices,id',
            'promo_code'     => 'nullable|string|max:50',
        ]);

        try {
            $durationMonths = app(\App\Services\VirtualOfficePricingService::class)
                ->durationInMonths($request->duration_type, (int) $request->duration_value);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonOrRedirect($request, false, 'Durasi Virtual Office harus antara 1 sampai 5 tahun.', 422);
        }

        if ($oldAddendum->end_date && Carbon::parse($request->addendum_date)->lte($oldAddendum->end_date)) {
            return $this->jsonOrRedirect($request, false, 'Tanggal mulai perpanjangan harus setelah masa addendum sebelumnya berakhir.', 422);
        }

        try {
            DB::beginTransaction();

            // Kunci addendum induk untuk menjamin idempotensi saat ada submit
            // perpanjangan yang datang bersamaan.
            \App\Models\Addendum::whereKey($oldAddendum->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Harga per bulan — ikut tier dipilih; fallback ke tier transaksi lama
            [$pricePerMonth, $categoryId] = $this->resolveRenewalPrice($request->package_id, $oldTransaction);

            if ($pricePerMonth <= 0) {
                throw new \Exception('Harga per bulan tidak ditemukan.');
            }

            if ($request->duration_type === 'month') {
                $subtotal = $pricePerMonth * $request->duration_value;
                $bulan = $request->duration_value;
                $tahun = null;
            } else {
                $subtotal = $pricePerMonth * 12 * $request->duration_value;
                $bulan = null;
                $tahun = $request->duration_value;
            }
            $subtotal = app(\App\Services\VirtualOfficePricingService::class)
                ->calculateSubtotal((float) $pricePerMonth, $durationMonths);

            // Voucher — validasi ulang server-side
            [$promoCode, $discountAmount] = $this->resolveRenewalDiscount($request->promo_code, $oldTransaction, $user, $subtotal);
            $totalAmount = max(0, $subtotal - $discountAmount);

            $existingDraft = $this->findReusablePendingRenewal(
                $oldAddendum->contract_id,
                $oldAddendum->id,
                $request->addendum_date,
                $request->duration_type,
                (int) $request->duration_value,
                (int) $totalAmount,
                $categoryId,
                $promoCode,
            );

            if ($existingDraft) {
                $existingTransaction = $existingDraft->transaction;
                DB::commit();

                return response()->json([
                    'success'        => true,
                    'message'        => 'Melanjutkan transaksi perpanjangan yang masih pending.',
                    'order_id'       => $existingTransaction->order_id,
                    'total_amount'   => (int) $existingTransaction->gross_amount,
                    'snap_token'     => $existingTransaction->snap_token,
                    'addendum_id'    => $existingDraft->id,
                    'invoice_number' => $existingDraft->invoice?->invoice_number,
                    'reused'         => true,
                ]);
            }

            // BUAT TRANSAKSI BARU
            $newTransaction = $oldTransaction->replicate();
            $newTransaction->order_id                      = $this->generateRenewalOrderId();
            $newTransaction->bulan                         = $bulan;
            $newTransaction->tahun                         = $tahun;
            $newTransaction->booking_date                  = $request->addendum_date;
            $newTransaction->start_time                    = null;
            $newTransaction->service_category_id           = $categoryId;
            $newTransaction->gross_amount                  = $totalAmount;
            $newTransaction->bundling_notaris_service_id   = null;
            $newTransaction->bundling_amount               = 0;
            $newTransaction->bundling_use_notaris_partner  = false;
            $newTransaction->promo_code          = $promoCode;
            $newTransaction->discount_amount     = $discountAmount;
            $newTransaction->status              = 'pending';
            $newTransaction->payment_type        = null;
            $newTransaction->snap_token          = null;
            $newTransaction->redirect_url        = null;
            $newTransaction->transaction_time    = now();
            $newTransaction->expired_at           = now()->addHours((int) config('midtrans.snap_expiry_hours', 24));
            $newTransaction->deposit              = 0;
            $newTransaction->is_read              = false;
            $newTransaction->created_at          = now();
            $newTransaction->updated_at          = now();
            $newTransaction->save();

            $newInvoice = $this->resolveOrCreateRenewalInvoice($newTransaction, $user->id);
            $invoiceNumber = $newInvoice->invoice_number;

            // Batalkan draft perpanjangan lama yang belum dibayar jika ada untuk kontrak ini
            $staleDrafts = \App\Models\Addendum::where('contract_id', $oldAddendum->contract_id)
                ->where('status', 'draft')
                ->get();
            foreach ($staleDrafts as $staleDraft) {
                $staleDraft->update(['status' => 'expired']);
                if ($staleDraft->transaction && $staleDraft->transaction->status === 'pending') {
                    $staleDraft->transaction->update(['status' => 'cancel']);
                }
            }

            // Hitung addendum_order HANYA dari addendum yang sah (active / renewed)
            $existingValidAddendums = \App\Models\Addendum::where('contract_id', $oldAddendum->contract_id)
                ->whereIn('status', ['active', 'renewed'])
                ->count();
            $addendumOrder = $existingValidAddendums + 2;

            $sequenceNumber = \App\Models\Addendum::count() + 1;

            $addendumDate = \Carbon\Carbon::parse($request->addendum_date);
            $endDate      = $request->duration_type === 'year'
                ? $addendumDate->copy()->addYears($request->duration_value)->subDay()
                : $addendumDate->copy()->addMonths($request->duration_value)->subDay();

            // SIMPAN DRAFT ADDENDUM BARU
            $newAddendum = \App\Models\Addendum::create([
                'contract_id'        => $oldAddendum->contract_id,
                'transaction_id'     => $newTransaction->id,
                'invoice_id'         => $newInvoice->id,
                'parent_addendum_id' => $oldAddendum->id,
                'addendum_order'     => $addendumOrder,
                'sequence_number'    => $sequenceNumber,
                'addendum_date'      => $request->addendum_date,
                'start_date'         => $request->addendum_date,
                'end_date'           => $endDate->toDateString(),
                'duration'           => $request->duration_value,
                'duration_type'      => $request->duration_type,
                'gross_amount'       => $totalAmount,
                'status'             => 'draft',
                'created_by'         => $user->id,
            ]);

            // Ambil Snap Token SEBELUM commit → bila Midtrans gagal, draft ikut ter-rollback (tanpa data sampah).
            $snapToken = $this->getMidtransSnapToken($newTransaction, $user, $oldAddendum->contract->type);
            $newTransaction->update(['snap_token' => $snapToken]);

            DB::commit();

            Log::info('Addendum renewal initiated', [
                'parent_addendum_id' => $oldAddendum->id,
                'new_addendum_id'    => $newAddendum->id,
                'new_transaction_id' => $newTransaction->id,
                'user_id'            => $user->id,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'        => true,
                    'message'        => 'Transaksi perpanjangan Addendum berhasil dibuat.',
                    'order_id'       => $newTransaction->order_id,
                    'total_amount'   => $totalAmount,
                    'snap_token'     => $snapToken,
                    'addendum_id'    => $newAddendum->id,
                    'invoice_number' => $invoiceNumber,
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Addendum renewal failed', [
                'parent_addendum_id' => $addendumId,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);

            return $this->jsonOrRedirect($request, false, 'Gagal memproses perpanjangan Addendum: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Tampilkan formulir perpanjangan sewa Private Office pada portal Customer
     */
    public function poRenewForm(Contract $contract)
    {
        $user = auth()->user();
        $transaction = $contract->transaction;

        $isOwner = ($transaction && $transaction->user_id && (int) $transaction->user_id === (int) $user->id)
            || ($transaction && !$transaction->user_id && $user->email_verified_at !== null && strcasecmp((string) $transaction->email, (string) $user->email) === 0)
            || in_array($user->role, ['finance', 'superadmin'], true)
            || ($user->role === 'admin' && $user->location_id && (int) $user->location_id === (int) $transaction?->location_id);

        abort_if(!$isOwner, 403, 'Unauthorized access');
        abort_unless($contract->type === 'Private Office', 422, 'Bukan kontrak Private Office.');

        if (!in_array($contract->status, ['active', 'expired', 'renewed'], true)) {
            return redirect()->route('customer.contracts.index', ['service' => 'po'])
                ->with('error', 'Kontrak ini tidak dapat diperpanjang.');
        }

        abort_unless($contract->isSigned(), 422, 'Kontrak harus ditandatangani terlebih dahulu sebelum mengajukan perpanjangan.');

        $leases = app(\App\Services\PrivateOffice\LeaseService::class);
        $latest = $leases->latest($contract);

        $hasUnpaidInstallment = DB::table('po_lease_installments')
            ->where('contract_id', $contract->id)
            ->when($latest instanceof \App\Models\Addendum, fn ($q) => $q->where('addendum_id', $latest->id), fn ($q) => $q->whereNull('addendum_id'))
            ->whereNull('paid_at')
            ->exists();
        abort_if($hasUnpaidInstallment, 422, 'Perpanjangan kontrak hanya dapat diajukan setelah seluruh termin pembayaran masa sewa saat ini lunas.');

        if ($latest instanceof \App\Models\Addendum && $latest->status === 'draft' && optional($latest->transaction)->status === 'pending') {
            return redirect()->route('customer.contracts.index', ['service' => 'po'])
                ->with('error', 'Pengajuan perpanjangan untuk kontrak ini sedang menunggu pembayaran. Silakan selesaikan invoice Anda.');
        }

        $contract->load(['transaction.location.city', 'transaction.serviceCategory']);
        $snapshot = $contract->po_snapshot ?? [];
        $roomId = $snapshot['room']['id'] ?? $transaction?->room_id;
        $room = \App\Models\Room::with('location.city')->findOrFail($roomId);

        $servicePrices = \App\Models\ServicePrice::withoutGlobalScopes()
            ->where('room_id', $room->id)
            ->where(fn ($q) => $q->where('location_id', $room->location_id)->orWhereNull('location_id'))
            ->where('request_status', 'active')
            ->whereHas('roomType', fn ($q) => $q->where('name', 'Private Office'))
            ->get();

        $monthlyPrice = (int) ($servicePrices->firstWhere('duration_type', 'month')?->base_price
            ?? ($servicePrices->firstWhere('duration_type', 'year')?->base_price ? round($servicePrices->firstWhere('duration_type', 'year')->base_price / 12) : 0));
        if ($monthlyPrice <= 0) {
            $monthlyPrice = (int) ($snapshot['rent_amount'] ? round($snapshot['rent_amount'] / max(1, $snapshot['months'] ?? 12)) : 5000000);
        }

        $yearlyPrice = (int) ($servicePrices->firstWhere('duration_type', 'year')?->base_price
            ?? ($monthlyPrice * 12));

        $defaultInstallmentCount = (int) (DB::table('po_lease_installments')
            ->where('contract_id', $contract->id)
            ->whereNull('addendum_id')
            ->count() ?: 4);
        if ($defaultInstallmentCount > 12) {
            $defaultInstallmentCount = 12;
        }

        $minimumRenewalDate = $latest->end_date
            ? Carbon::parse($latest->end_date)->addDay()->toDateString()
            : now()->toDateString();
        $estimatedEndDate = Carbon::parse($minimumRenewalDate)->addMonths(12)->toDateString();
        $locationId = (int) ($room->location_id ?? $transaction?->location_id ?? ($snapshot['location']['id'] ?? 0));

        // 1. Data ruangan saat ini (current room)
        $currentRoomData = [
            'id' => $room->id,
            'room_number' => $room->room_number,
            'floor' => $room->floor,
            'size_m2' => $room->size_m2,
            'capacity' => $room->capacity,
            'is_current' => true,
            'monthly_price' => $monthlyPrice,
            'yearly_price' => $yearlyPrice,
        ];

        // 2. Query unit alternatif yang valid dan tersedia di cabang yang SAMA secara ketat
        $alternativeRooms = \App\Models\Room::with(['servicePrices' => function ($q) use ($locationId) {
                $q->withoutGlobalScopes()
                    ->where(fn ($locQ) => $locQ->where('location_id', $locationId)->orWhereNull('location_id'))
                    ->where('request_status', 'active')
                    ->whereHas('roomType', fn ($sub) => $sub->where('name', 'Private Office'));
            }])
            ->where('location_id', $locationId)
            ->where('id', '!=', $room->id)
            ->where('status', 'available')
            ->where(function ($q) {
                $q->whereHas('roomType', fn ($type) => $type->where('name', 'Private Office'))
                    ->orWhereNull('room_type_id');
            })
            ->orderBy('room_number')
            ->get()
            ->filter(function ($r) use ($leases, $minimumRenewalDate, $estimatedEndDate) {
                // Wajib tersedia pada rentang tanggal perpanjangan
                return $leases->available($r->id, $minimumRenewalDate, $estimatedEndDate);
            })
            ->map(function ($r) {
                $monthPrice = (int) ($r->servicePrices->firstWhere('duration_type', 'month')?->base_price
                    ?? ($r->servicePrices->firstWhere('duration_type', 'year')?->base_price ? round($r->servicePrices->firstWhere('duration_type', 'year')->base_price / 12) : 0));
                $yearPrice = (int) ($r->servicePrices->firstWhere('duration_type', 'year')?->base_price
                    ?? ($monthPrice * 12));

                return [
                    'id' => $r->id,
                    'room_number' => $r->room_number,
                    'floor' => $r->floor,
                    'size_m2' => $r->size_m2,
                    'capacity' => $r->capacity,
                    'is_current' => false,
                    'monthly_price' => $monthPrice,
                    'yearly_price' => $yearPrice,
                ];
            })
            ->values();

        $branchRooms = collect([$currentRoomData])->merge($alternativeRooms);

        [$userVouchers, $publicPromos] = $this->customerVouchers($user);

        return view('layouts.dashboard.po-contract-renew', compact(
            'contract',
            'latest',
            'room',
            'branchRooms',
            'snapshot',
            'monthlyPrice',
            'yearlyPrice',
            'defaultInstallmentCount',
            'minimumRenewalDate',
            'userVouchers',
            'publicPromos'
        ));
    }

    /**
     * Proses pengajuan perpanjangan sewa Private Office oleh Customer
     */
    public function poRenewProcess(Request $request, $contractId)
    {
        $user = auth()->user();
        $contract = Contract::findOrFail($contractId);
        $transaction = $contract->transaction;

        $isOwner = ($transaction && $transaction->user_id && (int) $transaction->user_id === (int) $user->id)
            || ($transaction && !$transaction->user_id && $user->email_verified_at !== null && strcasecmp((string) $transaction->email, (string) $user->email) === 0)
            || in_array($user->role, ['finance', 'superadmin'], true)
            || ($user->role === 'admin' && $user->location_id && (int) $user->location_id === (int) $transaction?->location_id);

        abort_if(!$isOwner, 403, 'Unauthorized access');
        abort_unless($contract->type === 'Private Office', 422, 'Bukan kontrak Private Office.');
        abort_unless($contract->isSigned(), 422, 'Kontrak harus ditandatangani terlebih dahulu sebelum mengajukan perpanjangan.');

        $leases = app(\App\Services\PrivateOffice\LeaseService::class);
        $latest = $leases->latest($contract);

        $hasUnpaid = DB::table('po_lease_installments')
            ->where('contract_id', $contract->id)
            ->when($latest instanceof \App\Models\Addendum, fn ($q) => $q->where('addendum_id', $latest->id), fn ($q) => $q->whereNull('addendum_id'))
            ->whereNull('paid_at')
            ->exists();
        abort_if($hasUnpaid, 422, 'Perpanjangan kontrak hanya dapat diajukan setelah seluruh termin pembayaran masa sewa saat ini lunas.');

        $request->validate([
            'room_id'           => 'nullable|integer|exists:rooms,id',
            'duration'          => 'required|integer|min:1|max:60',
            'duration_type'     => 'required|in:month,year,monthly,yearly',
            'installment_count' => 'required|integer|min:1|max:12',
            'start_date'        => 'required|date',
            'promo_code'        => 'nullable|string|max:50',
            'notes'             => 'nullable|string|max:1000',
        ]);

        if ($latest->end_date && Carbon::parse($request->start_date)->lte($latest->end_date)) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal mulai perpanjangan harus setelah masa kontrak sebelumnya berakhir (minimal ' . Carbon::parse($latest->end_date)->addDay()->format('d/m/Y') . ').',
            ], 422);
        }

        $snapshot = $contract->po_snapshot ?? [];
        $currentRoomId = (int) ($snapshot['room']['id'] ?? $transaction?->room_id);
        $currentRoom = \App\Models\Room::findOrFail($currentRoomId);

        $targetRoomId = (int) ($request->input('room_id') ?: $currentRoomId);
        $targetRoom = \App\Models\Room::findOrFail($targetRoomId);

        abort_unless((int) $targetRoom->location_id === (int) $currentRoom->location_id, 422, 'Pindah unit saat perpanjangan harus dalam cabang yang sama.');
        if ($targetRoom->id !== $currentRoom->id) {
            abort_unless($targetRoom->status === 'available', 422, 'Unit ruangan tujuan tidak tersedia.');
        }

        $party = $snapshot['party'] ?? [];

        $leaseInput = [
            'room_id'           => $targetRoom->id,
            'start_date'        => $request->start_date,
            'contract_date'     => now()->toDateString(),
            'duration_type'     => in_array($request->duration_type, ['year', 'yearly'], true) ? 'year' : 'month',
            'duration'          => (int) $request->duration,
            'installment_count' => (int) $request->installment_count,
            'promo_code'        => $request->promo_code,
            'nama_lengkap'      => $party['nama_lengkap'] ?? $user->name,
            'company_name'      => $party['company_name'] ?? ($party['nama_lengkap'] ?? $user->name),
            'email'             => $party['email'] ?? $user->email,
            'phone'             => $party['phone'] ?? ($user->phone ?? '08123456789'),
            'entity_type'       => $party['entity_type'] ?? null,
            'business_field'    => $party['business_field'] ?? null,
            'company_address'   => $party['company_address'] ?? null,
            'representative_address' => $party['representative_address'] ?? null,
            'representative_position' => $party['representative_position'] ?? null,
            'nik'               => $party['nik'] ?? null,
            'identity_type'     => $party['identity_type'] ?? null,
            'npwp'              => $party['npwp'] ?? null,
            'facilities'        => $snapshot['facilities'] ?? null,
            'notes'             => $request->notes ?? null,
            'kind'              => 'renewal',
        ];

        try {
            $document = $leases->create($leaseInput, $user, false, $contract, 'renewal');
            $newTx = $document->transaction;
            $snapToken = $leases->checkout($newTx);

            return response()->json([
                'success'      => true,
                'message'      => 'Pengajuan perpanjangan Private Office berhasil diproses.',
                'order_id'     => $newTx->order_id,
                'gross_amount' => (int) $newTx->gross_amount,
                'snap_token'   => $snapToken,
                'addendum_id'  => $document->id,
                'redirect_url' => route('customer.contracts.index', ['service' => 'po']),
            ]);
        } catch (\Exception $e) {
            Log::error('PO renewal failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses perpanjangan: ' . $e->getMessage(),
            ], 422);
        }
    }


    /**
     * Helper: JSON atau redirect response
     */
    private function jsonOrRedirect(Request $request, bool $success, string $message, int $status = 200)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
            ], $status);
        }

        return $success
            ? redirect()->route('customer.contracts.index')->with('success', $message)
            : back()->with('error', $message);
    }

    /**
     * Ambil kupon customer (claimed & belum terpakai) + promo publik aktif,
     * untuk ditampilkan di modal "Kupon & Promo Saya" pada halaman perpanjangan.
     * Mengikuti filter yang sama dengan halaman booking.
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection}
     */
    private function customerVouchers($user): array
    {
        $userPromos = $user->activeClaimedPromos();

        $publicPromos = \App\Models\Promo::activePublicDiscountBanners()
            ->with('type')
            ->get();

        return [$userPromos, $publicPromos];
    }

    /**
     * Tentukan harga per bulan berdasarkan tier (package_id) yang dipilih.
     * Fallback ke tier transaksi lama bila package_id tidak ada / tidak valid.
     * @return array{0: float, 1: int|null} [pricePerMonth, service_category_id]
     */
    private function resolveRenewalPrice(?int $packageId, Transaction $oldTransaction): array
    {
        if ($packageId) {
            $sp = \App\Models\ServicePrice::where('id', $packageId)
                ->where('room_type_id', 5) // Virtual Office
                ->where('request_status', 'active')
                ->first();

            if ($sp && $sp->base_price > 0) {
                $months = max(1, (int) $sp->duration) * ($sp->duration_type === 'year' ? 12 : 1);
                return [(float) $sp->base_price / $months, $sp->service_category_id];
            }
        }

        return [
            $this->getPricePerMonthFromServicePrice($oldTransaction),
            $oldTransaction->service_category_id,
        ];
    }

    /**
     * Validasi voucher server-side & hitung diskon.
     * Melempar exception bila kode tidak valid (ditangkap oleh caller → rollback).
     * @return array{0: string|null, 1: int} [promoCode, discountAmount]
     */
    private function resolveRenewalDiscount(?string $promoCode, Transaction $oldTransaction, $user, int $subtotal): array
    {
        $promoCode = $promoCode ? trim($promoCode) : null;
        if (!$promoCode) {
            return [null, 0];
        }

        $result = app(\App\Services\PromoService::class)->validate(
            $promoCode,
            $user->id,
            (float) $subtotal,
            (string) ($oldTransaction->location_id ?? ''),
            (string) $oldTransaction->room_type,
        );

        if (!($result['valid'] ?? false)) {
            throw new \Exception($result['message'] ?? 'Kode voucher tidak valid.');
        }

        return [$promoCode, (int) round($result['discount_amount'] ?? 0)];
    }

    /**
     * Mendapatkan harga per bulan dari tabel service_prices
     */
    private function getPricePerMonthFromServicePrice($transaction): float
    {
        // Tentukan room_type_id berdasarkan room_type
        $roomTypeId = match ($transaction->room_type) {
            'Virtual Office' => 5,
            'Private Office' => 1,
            'Coworking Space' => 3,
            'Meeting Room' => 2,
            default => null,
        };
        
        if (!$roomTypeId) {
            return 0;
        }
        
        // Cari harga sewa (perhitungkan lokasi & satuan durasi)
        $servicePrice = \App\Models\ServicePrice::where('room_type_id', $roomTypeId)
            ->where('service_category_id', $transaction->service_category_id)
            ->when($transaction->location_id, fn($q, $loc) => $q->where('location_id', $loc))
            ->where('request_status', 'active')
            ->first();
        
        if ($servicePrice && $servicePrice->base_price > 0) {
            $months = max(1, (int) $servicePrice->duration) * ($servicePrice->duration_type === 'year' ? 12 : 1);
            return (float) $servicePrice->base_price / $months;
        }
        
        return 0;
    }

    /**
     * Generate order ID untuk renewal dengan format Midtrans
     */
    private function generateRenewalOrderId(): string
    {
        do {
            $random    = strtoupper(\Illuminate\Support\Str::random(10));
            $timestamp = time();
            $orderId   = "ORDER-{$random}-{$timestamp}";
        } while (Transaction::where('order_id', $orderId)->exists());

        return $orderId;
    }

    /**
     * Ambil invoice yang dibuat TransactionObserver, atau buat satu invoice bila
     * model event memang dinonaktifkan. transaction_id adalah kunci idempotensi.
     */
    private function resolveOrCreateRenewalInvoice(Transaction $transaction, int $createdBy): \App\Models\Invoice
    {
        $existing = \App\Models\Invoice::where('transaction_id', $transaction->id)->first();
        if ($existing) {
            return $existing;
        }

        return \App\Models\Invoice::firstOrCreate(
            ['transaction_id' => $transaction->id],
            [
                'invoice_number' => \App\Models\Invoice::generateNumber($transaction),
                'status'         => 'pending',
                'created_by'     => $createdBy,
            ]
        );
    }

    /**
     * Cari draft renewal identik yang transaksi Midtrans-nya masih pending.
     * Query dikunci agar dua submit bersamaan tidak membuat dua order.
     */
    private function findReusablePendingRenewal(
        int $contractId,
        ?int $parentAddendumId,
        string $startDate,
        string $durationType,
        int $durationValue,
        int $totalAmount,
        ?int $categoryId,
        ?string $promoCode,
    ): ?\App\Models\Addendum {
        $query = \App\Models\Addendum::query()
            ->where('contract_id', $contractId)
            ->where('status', 'draft')
            ->whereDate('start_date', Carbon::parse($startDate)->toDateString())
            ->where('duration_type', $durationType)
            ->where('duration', $durationValue)
            ->where('gross_amount', $totalAmount)
            ->whereHas('transaction', function ($transactionQuery) use ($categoryId, $promoCode) {
                $transactionQuery
                    ->where('status', 'pending')
                    ->whereNotNull('snap_token')
                    ->where(function ($expiryQuery) {
                        $expiryQuery->whereNull('expired_at')
                            ->orWhere('expired_at', '>', now());
                    });

                if ($categoryId === null) {
                    $transactionQuery->whereNull('service_category_id');
                } else {
                    $transactionQuery->where('service_category_id', $categoryId);
                }

                if ($promoCode === null) {
                    $transactionQuery->whereNull('promo_code');
                } else {
                    $transactionQuery->where('promo_code', $promoCode);
                }
            });

        if ($parentAddendumId !== null) {
            $query->where('parent_addendum_id', $parentAddendumId);
        } else {
            $query->whereNull('parent_addendum_id');
        }

        return $query
            ->with(['transaction', 'invoice'])
            ->latest('id')
            ->lockForUpdate()
            ->first();
    }

    /**
     * Dapatkan Midtrans Snap Token
     */
    private function getMidtransSnapToken(Transaction $transaction, $user, ?string $contractType = null): string
    {
        // Set Midtrans configuration
        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;
        
        $params = [
            'transaction_details' => [
                'order_id' => $transaction->order_id,
                'gross_amount' => (int) $transaction->gross_amount,
            ],
            'customer_details' => [
                'first_name' => $user->name ?? 'Customer',
                'email' => $user->email ?? $transaction->email,
                'phone' => $user->phone ?? $transaction->phone ?? '',
            ],
            'item_details' => [
                [
                    'id' => 'RENEWAL-' . $transaction->id,
                    'price' => (int) $transaction->gross_amount,
                    'quantity' => 1,
                    'name' => 'Perpanjangan Kontrak ' . ($contractType ?? $transaction->room_type ?? 'Layanan'),
                ]
            ],
            'callbacks' => [
                'finish' => route('customer.contracts.index'),
                'error' => route('customer.contracts.index'),
                'pending' => route('customer.contracts.index'),
            ]
        ];
        
        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);
            return $snapToken;
        } catch (\Exception $e) {
            Log::error('Midtrans Snap Token failed', [
                'order_id' => $transaction->order_id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Cek kepemilikan transaksi: via user_id atau email terverifikasi jika user_id masih null.
     */
    private function ownsTransaction($transaction, $user): bool
    {
        if (! $transaction || ! $user) {
            return false;
        }
        if ($transaction->user_id && (int) $transaction->user_id === (int) $user->id) {
            return true;
        }

        return ! $transaction->user_id
            && $user->email_verified_at !== null
            && ! empty($transaction->email)
            && strcasecmp(trim((string) $transaction->email), trim((string) $user->email)) === 0;
    }
}
