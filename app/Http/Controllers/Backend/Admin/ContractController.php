<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Services\ManualContractPreviewService;
use App\Traits\DocumentHelperTrait;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use App\Services\ContractPdfParserService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Smalot\PdfParser\Parser;

class ContractController extends Controller
{
    public function __construct()
    {
        $this->middleware(\App\Http\Middleware\ProtectPrivateOfficeDocuments::class);
    }

    use DocumentHelperTrait, ScopesByLocation;

    /**
     * Tentukan tab layanan aktif ('vo' vs 'po') agar pagination/filter PO tetap bertahan meski URL awal tanpa query service.
     */
    private function resolveServiceTab(Request $request): string
    {
        $requestedTab = $request->get('service', $request->get('tab'));
        if (in_array($requestedTab, ['vo', 'po'], true)) {
            return $requestedTab;
        }

        if ($request->hasAny([
            'po_page', 'po_legacy_page', 'po_search', 'po_kind', 'po_status',
            'po_payment_status', 'po_location_id', 'po_room', 'po_start_from',
            'po_end_to', 'po_due_only', 'po_conflict_only',
        ])) {
            return 'po';
        }

        return 'vo';
    }

    /**
     * Display the contract management page.
     * Section 1: Draft contracts (belum di-publish/generate PDF)
     * Section 2: Active/Expired/Terminated contracts
     */
    public function index(Request $request)
    {
        // =============================================
        // SECTION 1: Draft Contracts (Menunggu Konfirmasi Admin)
        // Ambil Transaction yang belum punya Contract berstatus active/expired/terminated
        // =============================================
        $draftQuery = Transaction::with(['user', 'location', 'invoice', 'contract.parentContract', 'parent.contract'])
            ->where('room_type', 'Virtual Office')
            ->where('status', 'settlement')
            ->whereHas('invoice')
            ->whereDoesntHave('contracts', function($q) {
                $q->whereIn('status', ['active', 'expired', 'terminated', 'renewed']);
            })
            ->orderBy('created_at', 'desc');

        // Scope lokasi: admin hanya melihat transaksi cabangnya; finance & ID 5 bypass.
        $this->applyLocationScope($draftQuery);

        if ($request->filled('search_draft')) {
            $search = $request->search_draft;
            $draftQuery->where(function ($q) use ($search) {
                $q->where('order_id',      'like', "%{$search}%")
                  ->orWhere('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhereHas('invoice', function ($qi) use ($search) {
                      $qi->where('invoice_number', 'like', "%{$search}%");
                  });
            });
        }

        $draftContracts = $draftQuery
            ->paginate(10, ['*'], 'draft_page')
            ->withQueryString()
            ->appends(['service' => 'vo', 'tab' => 'vo']);

        // Siapkan info status renewal & kontrak induk untuk setiap item draft
        $draftContracts->getCollection()->transform(function ($trx) {
            $isRenewal       = false;
            $parentContract  = null;
            $parentRefNumber = null;

            if ($trx->contract) {
                $isRenewal       = (bool) $trx->contract->is_renewal;
                $parentContract  = $trx->contract->parentContract;
                $parentRefNumber = $trx->contract->parent_contract_number_ref;
            } elseif ($trx->modification_type === 'renewal' || $trx->parent_id) {
                $isRenewal      = true;
                $parentContract = $trx->parent?->contract;
            }

            // Jika deposit Rp 0 dan belum ditandai renewal, cek histori kontrak pelanggan
            if (!$isRenewal && (float) ($trx->deposit ?? 0) == 0 && ($trx->nik || $trx->company_name)) {
                $prev = Contract::where(function ($q) use ($trx) {
                    if ($trx->nik) {
                        $q->whereHas('transaction', fn($tq) => $tq->where('nik', $trx->nik));
                    }
                    if ($trx->company_name) {
                        $q->orWhereHas('transaction', fn($tq) => $tq->where('company_name', $trx->company_name));
                    }
                })
                ->whereIn('status', ['active', 'renewed', 'expired', 'terminated'])
                ->latest('id')
                ->first();

                if ($prev) {
                    $isRenewal      = true;
                    $parentContract = $prev;
                }
            }

            // Deteksi apakah ada draf Kontrak Baru (Master) untuk pelanggan ini yang belum digenerate
            $pendingMaster = null;
            if ($isRenewal && !$parentContract && !$parentRefNumber) {
                $pendingMaster = Transaction::where('id', '!=', $trx->id)
                    ->where('room_type', 'Virtual Office')
                    ->where(function ($q) use ($trx) {
                        if ($trx->company_name) {
                            $q->where('company_name', $trx->company_name);
                        }
                        if ($trx->nik) {
                            $q->orWhere('nik', $trx->nik);
                        }
                    })
                    ->whereDoesntHave('contracts', function ($q) {
                        $q->whereIn('status', ['active', 'expired', 'terminated', 'renewed']);
                    })
                    ->orderBy('created_at', 'asc')
                    ->first();
            }

            $trx->resolved_is_renewal        = $isRenewal;
            $trx->resolved_parent_contract   = $parentContract;
            $trx->resolved_parent_ref        = $parentRefNumber ?? $parentContract?->contract_number;
            $trx->has_pending_master_draft   = (bool) $pendingMaster;
            $trx->pending_master_order_id    = $pendingMaster?->order_id;

            return $trx;
        });

        // =============================================
        // SECTION 2: Active Contracts (Kontrak Aktif/Arsip)
        // =============================================
        $activeQuery = Contract::with(['transaction', 'invoice', 'updatedBy', 'addendums'])
            ->virtualOffice()
            ->whereIn('status', ['active', 'expired', 'terminated', 'renewed'])
            ->orderBy('created_at', 'desc');

        // Scope lokasi via relasi transaction (Contract tidak punya kolom location_id sendiri).
        $this->applyLocationScopeVia($activeQuery, 'transaction');

        if ($request->filled('search_active')) {
            $search = $request->search_active;
            $activeQuery->where(function ($q) use ($search) {
                // Cari di kolom contract itu sendiri
                $q->where('contract_number', 'like', "%{$search}%")
                  // Cari di transaksi terkait
                  ->orWhereHas('transaction', function ($qt) use ($search) {
                      $qt->where('order_id',      'like', "%{$search}%")
                         ->orWhere('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  })
                  // Cari di invoice terkait
                  ->orWhereHas('invoice', function ($qi) use ($search) {
                      $qi->where('invoice_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status_active')) {
            $activeQuery->where('status', $request->status_active);
        }

        $activeContracts = $activeQuery
            ->paginate(10, ['*'], 'active_page')
            ->withQueryString()
            ->appends(['service' => 'vo', 'tab' => 'vo']);

        $activeContracts->getCollection()->transform(function ($contract) {
            $phone = preg_replace('/[^0-9]/', '', $contract->transaction->phone ?? '');
            if (str_starts_with($phone, '0')) {
                $phone = '62' . substr($phone, 1);
            }
            $namaPelanggan = $contract->transaction->nama_lengkap ?? 'Pelanggan';
            $nomorKontrak = $contract->contract_number ?? '-';
            
            $waMessage = "Halo {$namaPelanggan},\n\nKami menginformasikan bahwa masa sewa Virtual Office Anda dengan Nomor Kontrak: {$nomorKontrak} perlu diperpanjang. Silakan melakukan proses perpanjangan melalui portal kami, Anda dapat mengunjunginya di link berikut: https://my.urbanoffice.id/beforelogin\n\nTerima kasih,\nUrban Office";
            
            $contract->wa_link = $phone ? "https://wa.me/{$phone}?text=" . rawurlencode($waMessage) : '#';
            
            return $contract;
        });

        // Ringkasan metrik draf & kontrak untuk mini-stats bar di header
        $countDraftNew             = 0;
        $countDraftRenewalLinked   = 0;
        $countDraftRenewalUnlinked = 0;
        $hasPendingMasterWarning   = false;

        foreach ($draftContracts->getCollection() as $dTrx) {
            if ($dTrx->resolved_is_renewal) {
                if ($dTrx->resolved_parent_contract || $dTrx->resolved_parent_ref) {
                    $countDraftRenewalLinked++;
                } else {
                    $countDraftRenewalUnlinked++;
                    if ($dTrx->has_pending_master_draft) {
                        $hasPendingMasterWarning = true;
                    }
                }
            } else {
                $countDraftNew++;
            }
        }

        $contractStats = [
            'total_active'               => $activeContracts->total(),
            'total_draft'                => $draftContracts->total(),
            'draft_new'                  => $countDraftNew,
            'draft_renewal_linked'       => $countDraftRenewalLinked,
            'draft_renewal_unlinked'     => $countDraftRenewalUnlinked,
            'has_pending_master_warning' => $hasPendingMasterWarning,
        ];

        $activeTab = $this->resolveServiceTab($request);

        // Private Office ditampilkan langsung pada tab yang sama. Query ini tetap
        // aman untuk data legacy sebelum migration PO dijalankan; aksi workflow
        // modern baru diaktifkan ketika seluruh schema pendukung tersedia.
        $poSchemaReady = $this->privateOfficeSchemaReady();
        $poWorkflowEnabled = (bool) config('private_office.enabled') && $poSchemaReady;

        $poLocationsQuery = \App\Models\Location::query()->select('id', 'name')->orderBy('name');
        $this->applyLocationScope($poLocationsQuery, 'id');
        $poLocations = $poLocationsQuery->get();

        $poStatBase = Contract::query()->privateOffice();
        $this->applyLocationScopeVia($poStatBase, 'transaction');
        if (Schema::hasColumn('invoices', 'contract_preview')) {
            $poStatBase->whereDoesntHave('invoice', fn ($invoice) => $invoice->pending()
                ->whereNotNull('contract_preview')
                ->whereHas('transaction', fn ($transaction) => $transaction->manual()->where('status', 'pending')));
        }

        $poQuery = (clone $poStatBase)->with([
                'transaction.user',
                'transaction.location',
                'transaction.room',
                'transaction.invoice',
                'invoice',
                'addendums.transaction.room',
            ])
            ->orderByDesc('created_at');

        $poSearchTerm = $request->filled('po_search') ? trim((string) $request->po_search) : ($request->filled('search_active') && $activeTab === 'po' ? trim((string) $request->search_active) : null);
        $pendingContractPreviews = $this->pendingContractPreviews($request, $poSearchTerm);
        if ($poSearchTerm) {
            $search = $poSearchTerm;
            $poQuery->where(function ($query) use ($search) {
                $query->where('contract_number', 'like', "%{$search}%")
                    ->orWhereHas('transaction', function ($transaction) use ($search) {
                        $transaction->where('order_id', 'like', "%{$search}%")
                            ->orWhere('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhereHas('room', fn ($room) => $room->where('room_number', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"));
            });
        }
        if ($request->filled('po_status')) {
            if ($request->po_status === 'conflict' && $poSchemaReady) {
                $poQuery->where('po_processing_status', 'conflict');
            } else {
                $poQuery->where('status', $request->po_status);
            }
        }
        if ($request->filled('po_payment_status')) {
            $paymentStatus = (string) $request->po_payment_status;
            $poQuery->whereHas('transaction', fn ($t) => $t->where('status', $paymentStatus));
        }
        if ($request->filled('po_location_id')) {
            $locationId = (int) $request->po_location_id;
            $poQuery->whereHas('transaction', fn ($t) => $t->where('location_id', $locationId));
        }
        if ($request->filled('po_room')) {
            $roomFilter = trim((string) $request->po_room);
            $poQuery->whereHas('transaction.room', fn ($r) => $r->where('room_number', 'like', "%{$roomFilter}%"));
        }
        if ($request->filled('po_start_from')) {
            $poQuery->whereDate('start_date', '>=', $request->po_start_from);
        }
        if ($request->filled('po_end_to')) {
            $poQuery->whereDate('end_date', '<=', $request->po_end_to);
        }
        if ($poSchemaReady && $request->boolean('po_due_only')) {
            $poQuery->whereIn('id', function ($sub) {
                $sub->from('po_lease_installments')
                    ->select('contract_id')
                    ->whereNull('paid_at')
                    ->whereDate('due_date', '<=', now()->addDays(14)->toDateString());
            });
        }
        if ($poSchemaReady && $request->boolean('po_conflict_only')) {
            $poQuery->where('po_processing_status', 'conflict');
        }

        $poContracts = $poQuery->paginate(12, ['*'], 'po_page')->withQueryString()->appends(['service' => 'po', 'tab' => 'po']);

        if ($poSchemaReady && $poContracts->isNotEmpty()) {
            $poContractIds = $poContracts->getCollection()->pluck('id')->all();
            $installmentsByContract = DB::table('po_lease_installments')
                ->whereIn('contract_id', $poContractIds)
                ->orderBy('due_date')
                ->orderBy('id')
                ->get()
                ->groupBy('contract_id');

            $versionsByContract = DB::table('po_document_versions')
                ->whereIn('contract_id', $poContractIds)
                ->whereNull('addendum_id')
                ->orderByDesc('id')
                ->get()
                ->groupBy('contract_id');

            $docService = app(\App\Services\PrivateOffice\DocumentService::class);

            $poContracts->getCollection()->transform(function ($poContract) use ($installmentsByContract, $versionsByContract, $docService) {
                $contractInstallments = $installmentsByContract->get($poContract->id, collect());
                $nextUnpaid = $contractInstallments->first(fn ($item) => empty($item->paid_at));
                $contractVersions = $versionsByContract->get($poContract->id, collect());
                $latestVersion = $contractVersions->first();

                $snap = is_array($poContract->po_snapshot) ? $poContract->po_snapshot : [];
                $pricing = $snap['pricing'] ?? [];
                $rentAmount = (int) ($pricing['rent_amount'] ?? $snap['rent_amount'] ?? $poContract->transaction?->gross_amount ?? 0);
                $discountAmount = (int) ($pricing['discount'] ?? $snap['discount_amount'] ?? $poContract->transaction?->discount ?? 0);
                $depositAmount = (int) ($pricing['deposit'] ?? $snap['deposit'] ?? $poContract->transaction?->deposit ?? 0);
                $totalAmount = (int) ($pricing['total_amount'] ?? $snap['total_amount'] ?? ($rentAmount - $discountAmount + $depositAmount));

                $poContract->installment_total = $contractInstallments->count();
                $poContract->installment_paid = $contractInstallments->whereNotNull('paid_at')->count();
                $poContract->next_due_date = $nextUnpaid?->due_date;
                $poContract->next_installment_amount = $nextUnpaid ? (int) $nextUnpaid->amount : null;
                $poContract->version_count = $contractVersions->count();
                $poContract->latest_version_number = $latestVersion?->version;
                $poContract->document_ready = ($latestVersion ? $docService->ready($latestVersion) : false) || $poContract->hasEmaterai();
                $poContract->display_rent_amount = $rentAmount;
                $poContract->display_deposit_amount = $depositAmount;
                $poContract->display_total_amount = $totalAmount;

                return $poContract;
            });
        }

        // Transaksi PO historis dibuat sebelum workflow kontrak PO tersedia,
        // sehingga sebagian belum mempunyai row di tabel contracts. Tetap
        // tampilkan transaksi tersebut di tab PO tanpa membuat dokumen hukum
        // atau snapshot secara otomatis. Kecualikan transaksi yang sudah
        // menjadi Addendum atau sudah tertaut pada jadwal termin PO.
        $applyPoLegacyScope = function ($query): void {
            $query->where('room_type', 'Private Office')
                ->whereDoesntHave('contract')
                ->whereDoesntHave('renewalAddendum');

            if (Schema::hasTable('po_lease_installments')) {
                $query->whereNotIn(
                    'id',
                    DB::table('po_lease_installments')
                        ->whereNotNull('transaction_id')
                        ->select('transaction_id')
                );
            }

            if (Schema::hasTable('po_installment_payments')) {
                $query->whereNotIn(
                    'id',
                    DB::table('po_installment_payments')
                        ->whereNotNull('transaction_id')
                        ->select('transaction_id')
                );
            }
        };

        $poLegacyQuery = Transaction::withoutGlobalScope(\App\Models\Scopes\LocationScope::class)
            ->with(['user', 'location', 'room', 'invoice', 'renewalAddendum'])
            ->tap($applyPoLegacyScope)
            ->orderByDesc('created_at');
        $this->applyLocationScope($poLegacyQuery);

        if ($request->filled('po_search')) {
            $search = trim((string) $request->po_search);
            $poLegacyQuery->where(function ($query) use ($search) {
                $query->where('order_id', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('room', fn ($room) => $room->where('room_number', 'like', "%{$search}%"))
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"));
            });
        }
        if ($request->filled('po_status')) {
            $legacyStatuses = match ((string) $request->po_status) {
                'active' => ['settlement'],
                'draft' => ['pending'],
                'expired' => ['expire'],
                'terminated' => ['cancel', 'cancelled', 'deny'],
                'conflict' => ['__none__'],
                default => [(string) $request->po_status],
            };
            $poLegacyQuery->whereIn('status', $legacyStatuses);
        }
        if ($request->filled('po_payment_status')) {
            $poLegacyQuery->where('status', (string) $request->po_payment_status);
        }
        if ($request->filled('po_location_id')) {
            $poLegacyQuery->where('location_id', (int) $request->po_location_id);
        }
        if ($request->filled('po_room')) {
            $roomFilter = trim((string) $request->po_room);
            $poLegacyQuery->whereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$roomFilter}%"));
        }

        $poLegacyTransactions = $poLegacyQuery
            ->paginate(12, ['*'], 'po_legacy_page')
            ->withQueryString()
            ->appends(['service' => 'po', 'tab' => 'po']);

        $poLegacyStatBase = Transaction::withoutGlobalScope(\App\Models\Scopes\LocationScope::class)
            ->tap($applyPoLegacyScope);
        $this->applyLocationScope($poLegacyStatBase);
        $poStats = [
            'total' => (clone $poStatBase)->count() + (clone $poLegacyStatBase)->count(),
            'draft' => (clone $poStatBase)->where('status', 'draft')->count()
                + (clone $poLegacyStatBase)->where('status', 'pending')->count(),
            'pending_payment' => (clone $poStatBase)->whereHas('transaction', fn ($t) => $t->where('status', 'pending'))->count()
                + (clone $poLegacyStatBase)->where('status', 'pending')->count(),
            'active' => (clone $poStatBase)->where('status', 'active')->count()
                + (clone $poLegacyStatBase)->where('status', 'settlement')->count(),
            'expiring_soon' => (clone $poStatBase)->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
                ->count(),
            'conflict' => $poSchemaReady
                ? (clone $poStatBase)->where('po_processing_status', 'conflict')->count()
                : 0,
            'terminated' => (clone $poStatBase)->where('status', 'terminated')->count()
                + (clone $poLegacyStatBase)->whereIn('status', ['cancel', 'cancelled', 'deny'])->count(),
            'attention' => $poSchemaReady
                ? (clone $poStatBase)->whereIn('po_processing_status', ['pending', 'conflict'])->count()
                : 0,
        ];

        return view('layouts.admin.management-contract', compact(
            'draftContracts',
            'activeContracts',
            'contractStats',
            'activeTab',
            'poContracts',
            'poLegacyTransactions',
            'poStats',
            'poLocations',
            'poSchemaReady',
            'poWorkflowEnabled',
            'pendingContractPreviews',
        ));
    }

    private function pendingContractPreviews(Request $request, ?string $poSearch): Collection
    {
        $actor = $request->user();
        if (! in_array($actor->role, ['admin', 'finance', 'superadmin'], true)
            || ($actor->role === 'admin' && ! $actor->location_id)
            || ! Schema::hasColumn('invoices', 'contract_preview')) {
            return collect();
        }

        $previews = app(ManualContractPreviewService::class);
        $query = $previews->approvedInvoices();
        if ($actor->role === 'admin') {
            $query->whereHas('transaction', fn ($transaction) => $transaction->where('location_id', $actor->location_id));
        }

        $searchByService = [
            'Virtual Office' => Str::lower(trim($request->string('search_active')->toString())),
            'Private Office' => Str::lower($poSearch ?? ''),
        ];

        return $query->get()->filter(function (Invoice $invoice) use ($previews, $searchByService) {
            $transaction = $invoice->transaction;
            if (! $transaction) {
                return false;
            }
            $search = $searchByService[$transaction->room_type] ?? '';
            $matches = $search === '' || collect([
                $invoice->invoice_number, $transaction->order_id, $transaction->nama_lengkap, $transaction->company_name,
            ])->contains(fn ($value) => Str::contains(Str::lower((string) $value), $search));

            return $matches && $previews->approvedSubject($invoice) !== null;
        })->groupBy('transaction.room_type');
    }

    /**
     * Generate PDF untuk kontrak VO.
     * - Dipanggil saat admin klik "Generate PDF" dari draft contract
     * - Menyimpan file PDF ke storage
     * - Update status contract dari draft → active
     * - Set contract_date, contract_number, file_path
     */
    public function generateVirtualOfficeContract(Transaction $transaction, Request $request)
    {
        // Authorization: admin hanya boleh menerbitkan kontrak cabangnya; finance & ID 5 bypass.
        $this->authorizeLocationId($transaction->location_id);

        // Validasi hanya untuk VO
        if ($transaction->room_type !== 'Virtual Office') {
            return back()->with('error', 'Aksi ini hanya untuk transaksi Virtual Office.');
        }

        $request->validate([
            'contract_date' => 'required|date',
            'representative_position' => 'nullable|string|max:100',
        ]);

        // Load relasi yang dibutuhkan
        $transaction->load([
            'location.city',
            'user',
            'invoice',
        ]);

        $invoice = $transaction->invoice;

        if (!$invoice) {
            return back()->with('error', 'Invoice tidak ditemukan. Harap generate invoice terlebih dahulu.');
        }

        // Defense in depth: tombol UI bukan otorisasi. Kontrak hanya boleh
        // diterbitkan setelah transaksi dan invoice benar-benar settlement.
        if ($transaction->status !== 'settlement' || $invoice->status !== 'settlement') {
            return back()->with('error', 'Kontrak hanya dapat diterbitkan setelah pembayaran berstatus settlement.');
        }

        if ($invoice->isManual() && $invoice->settlement_request_status !== 'approved') {
            return back()->with('error', 'Invoice manual Virtual Office harus disetujui Finance sebelum kontrak diterbitkan.');
        }

        $contractDate = Carbon::parse($request->contract_date);

        // Update data legalitas transaksi jika diedit oleh admin
        $trxUpdates = [];
        if ($request->filled('nama_lengkap'))  $trxUpdates['nama_lengkap']  = trim($request->nama_lengkap);
        if ($request->filled('company_name'))  $trxUpdates['company_name']  = trim($request->company_name);
        if ($request->has('nik'))             $trxUpdates['nik']             = $request->filled('nik') ? trim($request->nik) : null;
        if ($request->filled('identity_type') && in_array($request->identity_type, ['ktp', 'sim', 'passport'])) {
            $trxUpdates['identity_type'] = $request->identity_type;
        }
        if ($request->has('npwp'))            $trxUpdates['npwp']            = $request->filled('npwp') ? trim($request->npwp) : null;
        if ($request->has('business_field'))  $trxUpdates['business_field']  = $request->filled('business_field') ? trim($request->business_field) : null;
        if ($request->has('entity_type'))     $trxUpdates['entity_type']     = $request->filled('entity_type') ? trim($request->entity_type) : null;
        if ($request->has('representative_position')) {
            $trxUpdates['representative_position'] = $request->filled('representative_position')
                ? trim((string) $request->representative_position)
                : null;
        }

        if (!empty($trxUpdates)) {
            $transaction->update($trxUpdates);
            $transaction->refresh();
        }

        // Cari kontrak yang sudah ada untuk transaksi ini (draft/active/expired/renewed),
        // atau buat baru bila belum ada. Ini membuat endkontrak idempotent:
        // admin bisa menerbitkan draft ATAU mengubah tanggal & menerbitkan ulang kontrak aktif.
        $contract = Contract::where('transaction_id', $transaction->id)
            ->orderByRaw("CASE status WHEN 'draft' THEN 1 WHEN 'active' THEN 2 WHEN 'renewed' THEN 3 WHEN 'expired' THEN 4 WHEN 'terminated' THEN 5 ELSE 6 END")
            ->first();

        if (!$contract) {
            $contract = Contract::create([
                'transaction_id' => $transaction->id,
                'invoice_id'     => $invoice->id,
                'created_by'     => auth()->id(),
                'type'           => 'Virtual Office',
                'status'         => 'active',
                'contract_date'  => $contractDate->toDateString(),
            ]);
        }

        // Simpan / update status renewal dan referensi kontrak induk jika dikirim dari form
        if ($request->has('is_renewal')) {
            $contract->is_renewal = filter_var($request->is_renewal, FILTER_VALIDATE_BOOLEAN);
        }
        if ($request->filled('parent_contract_id')) {
            $parent = Contract::find($request->parent_contract_id);
            if ($parent) {
                $contract->parent_contract_id         = $parent->id;
                $contract->parent_contract_number_ref = $parent->contract_number;
                $contract->is_renewal                 = true;
            }
        } elseif ($request->filled('parent_contract_number')) {
            $contract->parent_contract_id         = null;
            $contract->parent_contract_number_ref = trim($request->parent_contract_number);
            $contract->is_renewal                 = true;
        } elseif ($request->is_renewal === 'false' || $request->is_renewal === false) {
            $contract->parent_contract_id         = null;
            $contract->parent_contract_number_ref = null;
        }
        $contract->save();

        try {
            // =============================================
            // PERSIAPAN DATA UNTUK PDF
            // =============================================
            $contractDate = Carbon::parse($request->contract_date);

            $startDate  = $contract->start_date ?? $contractDate->copy();
            $bulan      = $transaction->bulan ?? 12;
            $tahun      = $transaction->tahun ?? null;

            $endDate    = $contract->end_date
                ? Carbon::parse($contract->end_date)
                : ($tahun
                    ? $startDate->copy()->addYears($tahun)->subDay()
                    : $startDate->copy()->addMonths($bulan)->subDay());

            $durasiTeks = $this->formatDurationText($startDate, $endDate, $bulan, $tahun);

            // =============================================
            // ✅ KALKULASI NOMINAL SEWA MURNI (gross - deposit - bundling)
            // =============================================
            $deposit     = (int) ($transaction->deposit ?? 0);
            $grossAmount = (int) $transaction->gross_amount;
            $sewaAmount  = $transaction->pureRentAmount();

            // Pastikan contract tersimpan sebelum generate contract number
            $contract->save();
            $sequence       = str_pad($contract->id, 3, '0', STR_PAD_LEFT);
            $contractNumber = $transaction->order_id . '/VO/' . $sequence . '/Urban Office/' . $this->romanize($contractDate->month) . '/' . $contractDate->year;

            // =============================================
            // GENERATE PUBLIC TOKEN & QR CODE
            // =============================================
            if (!$contract->hasPublicToken()) {
                $this->generatePublicToken($contract);
                $contract->refresh();
            }

            $qrCodeBase64 = $this->generateQrCodeBase64($contract->public_token);

            // =============================================
            // GENERATE PDF
            // =============================================
            @ini_set('memory_limit', '512M');
            @set_time_limit(120);

            $pdf = Pdf::loadView('layouts.admin.virtual-office-pdf', [
                'contract'          => $contract,
                'transaction'       => $transaction,
                'invoice'           => $invoice,
                'contractDate'      => $contractDate,
                'startDate'         => $startDate,
                'endDate'           => $endDate,
                'durasiTeks'        => $durasiTeks,
                'contractNumber'    => $contractNumber,
                'terbilang_amount'  => $this->amountToWords($grossAmount),
                'terbilang_deposit' => $this->amountToWords($deposit),
                // ✅ TAMBAHAN BARU
                'sewa_amount'       => $sewaAmount,
                'terbilang_sewa'    => $this->amountToWords($sewaAmount),
                'qrCodeBase64'      => $qrCodeBase64,
                'directorSignature' => $this->directorSignatureBase64(),
                'customerSignature' => $this->customerSignatureBase64($contract),
                'emateraiBase64'    => $this->emateraiBase64($contract),
                'isRenewal'         => $contract->isRenewal(),
                'parentContract'    => $contract->parentContract,
            ])->setPaper('A4', 'portrait');

            // =============================================
            // SIMPAN FILE PDF KE STORAGE
            // =============================================
            $filename = 'Kontrak-VO-' . preg_replace('/[^A-Za-z0-9\-]/', '-', $transaction->order_id) . '-' . $contractDate->format('Ymd') . '.pdf';
            $filePath = 'contracts/' . $filename;

            Storage::disk('public')->put($filePath, $pdf->output());

            // =============================================
            // UPDATE RECORD CONTRACT
            // =============================================
            $contract->update([
                'status'          => 'active',
                'contract_number' => $contractNumber,
                'contract_date'   => $contractDate->toDateString(),
                'start_date'      => $startDate->toDateString(),
                'end_date'        => $endDate->toDateString(),
                'file_path'       => $filePath,
                'created_by'      => auth()->id(),
            ]);

            Log::info('Contract PDF generated successfully.', [
                'contract_id'     => $contract->id,
                'contract_number' => $contractNumber,
                'file_path'       => $filePath,
                'public_token'    => $contract->public_token,
            ]);

            // Stream file langsung dari storage (hindari render ulang ganda yang memicu timeout)
            $fullPath = Storage::disk('public')->path($filePath);
            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate contract PDF.', [
                'contract_id' => $contract->id,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'Gagal generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * Download ulang PDF kontrak yang sudah pernah digenerate.
     * Mengambil file dari storage, tidak generate ulang dari scratch.
     * Data kontrak frozen sesuai saat pertama digenerate.
     */
        public function downloadContract(Contract $contract)
    {
        $this->authorizeLocationId(optional($contract->transaction)->location_id);
        abort_if(\App\Services\ManualContractPreviewService::isPendingManualContract($contract), 403);

        // Jika ada file PDF e-materai dari sistem eksternal, stream langsung file tersebut
        if ($contract->hasEmateraiPdf()) {
            $filename = basename($contract->ematerai_pdf_path);
            $fullPath = Storage::disk('public')->path($contract->ematerai_pdf_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        // Dokumen yang belum final selalu diregenerasi sebagai PDF operasional
        // tanpa watermark. Ini mencegah cache preview customer ber-watermark
        // ikut terunduh oleh finance/admin.
        if (!$contract->file_path
            || !Storage::disk('public')->exists($contract->file_path)
            || !$contract->hasPublicToken()
            || !$contract->isFinalDocumentReady()) {

            $contract->load(['transaction.location.city', 'transaction.user', 'invoice', 'parentContract']);
            $transaction = $contract->transaction;
            $invoice     = $contract->invoice;

            if (!$transaction || !$invoice) {
                return redirect()->route('admin.contracts.index')
                    ->with('error', 'Data kontrak tidak lengkap, tidak bisa generate PDF.');
            }

            try {
                @ini_set('memory_limit', '512M');
                @set_time_limit(120);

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

                // Kalkulasi nominal sewa murni (tanpa deposit & tanpa biaya bundling)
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

                $filename = basename($contract->file_path ?: 'Kontrak-VO-' . preg_replace('/[^A-Za-z0-9\-]/', '-', $transaction->order_id) . '-' . Carbon::parse($contractDate)->format('Ymd') . '.pdf');
                if (!$contract->file_path) {
                    $contract->file_path = 'contracts/' . $filename;
                    $contract->save();
                }

                Storage::disk('public')->put($contract->file_path, $pdf->output());

                Log::info('Contract PDF generated successfully on download.', [
                    'contract_id'  => $contract->id,
                    'file_path'    => $contract->file_path,
                    'public_token' => $contract->public_token,
                ]);

                // Stream file langsung dari storage (hindari render ulang ganda yang memicu timeout)
                $fullPath = Storage::disk('public')->path($contract->file_path);
                return response()->file($fullPath, [
                    'Content-Type'        => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $filename . '"',
                ]);

            } catch (\Exception $e) {
                Log::error('Failed to generate contract PDF on download.', [
                    'contract_id' => $contract->id,
                    'error'       => $e->getMessage(),
                    'trace'       => $e->getTraceAsString(),
                ]);

                return redirect()->route('admin.contracts.index')
                    ->with('error', 'Gagal generate PDF: ' . $e->getMessage());
            }
        }

        // File ada di storage, stream langsung ke browser
        $filename = basename($contract->file_path);
        $fullPath = Storage::disk('public')->path($contract->file_path);

        return response()->file($fullPath, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    // =============================================
    // PRIVATE HELPERS
    // =============================================

    public function updateStatus(Request $request, Contract $contract)
    {
        $this->authorizeLocationId(optional($contract->transaction)->location_id);

        $request->validate([
            'status' => 'required|in:active,expired,terminated,renewed',
            'reason' => 'required_if:status,terminated|nullable|string|max:255',
        ]);
        
        $oldStatus = $contract->status;
        $newStatus = $request->status;
        
        // Validasi transisi status
        $allowedTransitions = [
            'active'     => ['expired', 'terminated'],
            'expired'    => ['renewed'],
            'terminated' => [], // tidak bisa diubah lagi
            'renewed'    => ['active', 'expired'],
        ];
        
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [])) {
            return response()->json([
                'success' => false,
                'message' => "Tidak dapat mengubah status dari {$oldStatus} ke {$newStatus}."
            ], 422);
        }
        
        $contract->status     = $newStatus;
        $contract->updated_by = auth()->id(); // ← TAMBAHAN: simpan siapa yang ubah status

        // Tambahan data untuk status tertentu
        if ($newStatus === 'terminated') {
            $contract->terminated_at        = now();
            $contract->termination_reason   = $request->reason;
        }
        
        if ($newStatus === 'expired' && $oldStatus === 'active') {
            if ($contract->end_date && $contract->end_date->isFuture()) {
                $contract->end_date = now();
            }
        }
        
        $contract->save();
        
        Log::info('Contract status updated.', [
            'contract_id' => $contract->id,
            'old_status'  => $oldStatus,
            'new_status'  => $newStatus,
            'updated_by'  => auth()->id(), // sudah konsisten dengan DB
        ]);
        
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => "Status kontrak berhasil diubah menjadi " . ucfirst($this->statusLabel($newStatus)),
                'new_status'   => $newStatus,
                'status_badge' => $contract->status_badge,
            ]);
        }
        
        return redirect()->back()->with('success', 'Status kontrak berhasil diperbarui.');
    }

    /**
     * Update durasi kontrak Virtual Office (khusus role finance).
     */
    public function updateDuration(Request $request, Contract $contract)
    {
        if (auth()->user()->role !== 'finance') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya role finance yang diizinkan memperbarui durasi kontrak.'
            ], 403);
        }

        $request->validate([
            'end_date'       => 'required|date',
            'duration_notes' => 'nullable|string|max:500',
        ]);

        $startDate = Carbon::parse($contract->start_date ?? $contract->contract_date ?? now())->startOfDay();
        $newEndDate = Carbon::parse($request->end_date)->startOfDay();

        if ($newEndDate->lte($startDate)) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal berakhir baru harus setelah tanggal mulai kontrak (' . $startDate->format('d/m/Y') . ').'
            ], 422);
        }

        $oldEndDate = $contract->end_date ? $contract->end_date->format('Y-m-d') : null;

        DB::beginTransaction();
        try {
            // Hapus file PDF fisik lama dari storage agar auto-regenerate dengan durasi baru
            if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
                Storage::disk('public')->delete($contract->file_path);
            }

            // Jika status kontrak 'expired' tapi end_date baru di masa depan, kembalikan ke 'active'
            $newStatus = $contract->status;
            if ($contract->status === 'expired' && $newEndDate->isFuture()) {
                $newStatus = 'active';
            }

            $contract->update([
                'end_date'       => $newEndDate->toDateString(),
                'duration_notes' => $request->duration_notes,
                'updated_by'     => auth()->id(),
                'file_path'      => null, // Reset path agar regenerate saat diunduh
                'status'         => $newStatus,
            ]);

            DB::commit();

            Log::info('Contract duration updated by Finance', [
                'contract_id'    => $contract->id,
                'contract_no'    => $contract->contract_number,
                'old_end_date'   => $oldEndDate,
                'new_end_date'   => $newEndDate->toDateString(),
                'duration_notes' => $request->duration_notes,
                'finance_id'     => auth()->id(),
            ]);

            $durasiTeks = $this->formatDurationText($startDate, $newEndDate);

            return response()->json([
                'success'                  => true,
                'message'                  => 'Durasi kontrak berhasil diperbarui.',
                'new_end_date'             => $newEndDate->format('d/m/Y'),
                'new_end_date_raw'         => $newEndDate->toDateString(),
                'remaining_days'           => $contract->remaining_days,
                'duration_text'            => $durasiTeks,
                'duration_notes'           => $contract->duration_notes,
                'status'                   => $contract->status,
                'status_badge'             => $contract->status_badge,
                'formatted_contract_date'  => $contract->formatted_contract_date,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update contract duration: ' . $e->getMessage(), [
                'contract_id' => $contract->id,
                'trace'       => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui durasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper: Label status untuk response message
     */
    private function statusLabel(string $status): string
    {
        return [
            'active' => 'Aktif',
            'expired' => 'Expired',
            'terminated' => 'Terminated',
            'renewed' => 'Diperpanjang',
            'draft' => 'Draft',
        ][$status] ?? $status;
    }

    /**
     * Halaman Addendum Management (terpisah dari Kontrak)
     */
    public function addendumIndex(Request $request)
    {
        $activeTab = $this->resolveServiceTab($request);
        $query = \App\Models\Addendum::with([
                'contract.transaction.user',
                'transaction.user',
                'invoice',
            ])
            ->whereHas('contract', fn ($contract) => $contract->virtualOffice())
            ->orderBy('created_at', 'desc');

        // Scope lokasi via kontrak induk → transaction (finance & ID 5 bypass).
        $this->applyLocationScopeVia($query, 'contract.transaction');

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by search (addendum_number or customer name / order_id)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('addendum_number', 'like', "%{$search}%")
                  ->orWhereHas('contract.transaction', function ($q2) use ($search) {
                      $q2->where('order_id', 'like', "%{$search}%")
                         ->orWhere('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        $addendums  = $query->paginate(15)->withQueryString()->appends(['service' => 'vo', 'tab' => 'vo']);

        $addendums->getCollection()->transform(function ($addendum) {
            $transaction = $addendum->contract?->transaction ?? $addendum->transaction;
            $phone = preg_replace('/[^0-9]/', '', $transaction->phone ?? '');
            if (str_starts_with($phone, '0')) {
                $phone = '62' . substr($phone, 1);
            }
            $namaPelanggan = $transaction->nama_lengkap ?? 'Pelanggan';
            $nomorAddendum = $addendum->addendum_number ?? 'Draft Addendum';
            
            $waMessage = "Halo {$namaPelanggan},\n\nKami menginformasikan bahwa masa sewa Addendum Virtual Office Anda dengan Nomor Addendum: {$nomorAddendum} perlu diperpanjang. Silakan melakukan proses perpanjangan melalui portal kami, Anda dapat mengunjunginya di link berikut: https://my.urbanoffice.id/beforelogin\n\nTerima kasih,\nUrban Office";
            
            $addendum->wa_link = $phone ? "https://wa.me/{$phone}?text=" . rawurlencode($waMessage) : '#';
            
            return $addendum;
        });

        // Stats VO (ikut scope lokasi dan hanya kontrak Virtual Office)
        $statBase = fn() => $this->applyLocationScopeVia(
            \App\Models\Addendum::query()->whereHas('contract', fn ($c) => $c->virtualOffice()),
            'contract.transaction'
        );
        $stats = [
            'total'      => $statBase()->count(),
            'active'     => $statBase()->where('status', 'active')->count(),
            'draft'      => $statBase()->where('status', 'draft')->count(),
            'terminated' => $statBase()->where('status', 'terminated')->count(),
        ];

        $poSchemaReady = $this->privateOfficeSchemaReady();
        $poWorkflowEnabled = (bool) config('private_office.enabled') && $poSchemaReady;

        $poLocationsQuery = \App\Models\Location::query()->select('id', 'name')->orderBy('name');
        $this->applyLocationScope($poLocationsQuery, 'id');
        $poLocations = $poLocationsQuery->get();

        $poQuery = \App\Models\Addendum::with([
                'contract.transaction.user',
                'contract.transaction.location',
                'contract.transaction.room',
                'parentAddendum.transaction.room',
                'transaction.user',
                'transaction.location',
                'transaction.room',
                'transaction.invoice',
                'invoice',
            ])
            ->whereHas('contract', fn ($contract) => $contract->privateOffice())
            ->orderByDesc('created_at');
        $this->applyLocationScopeVia($poQuery, 'contract.transaction');

        if ($request->filled('po_search')) {
            $search = trim((string) $request->po_search);
            $poQuery->where(function ($query) use ($search) {
                $query->where('addendum_number', 'like', "%{$search}%")
                    ->orWhereHas('contract', fn ($contract) => $contract->where('contract_number', 'like', "%{$search}%"))
                    ->orWhereHas('transaction', function ($transaction) use ($search) {
                        $transaction->where('order_id', 'like', "%{$search}%")
                            ->orWhere('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%")
                            ->orWhereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"));
            });
        }
        if ($poSchemaReady && $request->filled('po_kind')) {
            $poQuery->where('po_kind', $request->po_kind);
        }
        if ($request->filled('po_status')) {
            if ($request->po_status === 'conflict' && $poSchemaReady) {
                $poQuery->where('po_processing_status', 'conflict');
            } else {
                $poQuery->where('status', $request->po_status);
            }
        }
        if ($request->filled('po_payment_status')) {
            $paymentStatus = (string) $request->po_payment_status;
            $poQuery->whereHas('transaction', fn ($t) => $t->where('status', $paymentStatus));
        }
        if ($request->filled('po_location_id')) {
            $locationId = (int) $request->po_location_id;
            $poQuery->whereHas('contract.transaction', fn ($t) => $t->where('location_id', $locationId));
        }
        if ($request->filled('po_room')) {
            $roomFilter = trim((string) $request->po_room);
            $poQuery->where(function ($q) use ($roomFilter) {
                $q->whereHas('transaction.room', fn ($r) => $r->where('room_number', 'like', "%{$roomFilter}%"))
                    ->orWhereHas('contract.transaction.room', fn ($r) => $r->where('room_number', 'like', "%{$roomFilter}%"));
            });
        }
        if ($request->filled('po_start_from')) {
            $poQuery->whereDate('start_date', '>=', $request->po_start_from);
        }
        if ($request->filled('po_end_to')) {
            $poQuery->whereDate('end_date', '<=', $request->po_end_to);
        }
        if ($poSchemaReady && $request->boolean('po_conflict_only')) {
            $poQuery->where('po_processing_status', 'conflict');
        }

        $poAddendums = $poQuery->paginate(12, ['*'], 'po_page')->withQueryString()->appends(['service' => 'po', 'tab' => 'po']);

        if ($poSchemaReady && $poAddendums->isNotEmpty()) {
            $addendumIds = $poAddendums->getCollection()->pluck('id')->all();
            $installmentsByAddendum = DB::table('po_lease_installments')
                ->whereIn('addendum_id', $addendumIds)
                ->orderBy('due_date')
                ->orderBy('id')
                ->get()
                ->groupBy('addendum_id');

            $versionsByAddendum = DB::table('po_document_versions')
                ->whereIn('addendum_id', $addendumIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('addendum_id');

            $docService = app(\App\Services\PrivateOffice\DocumentService::class);

            $poAddendums->getCollection()->transform(function ($addendum) use ($installmentsByAddendum, $versionsByAddendum, $docService) {
                $parentDoc = $addendum->parentAddendum ?? $addendum->contract;
                $parentSnap = $parentDoc?->po_snapshot ?? [];
                $currentSnap = $addendum->po_snapshot ?? [];

                $prevRoom = $parentSnap['room'] ?? [];
                $currRoom = $currentSnap['room'] ?? [];
                $pricing = $currentSnap['pricing'] ?? [];

                $addendumInstallments = $installmentsByAddendum->get($addendum->id, collect());
                $nextUnpaid = $addendumInstallments->first(fn ($item) => empty($item->paid_at));
                $addendumVersions = $versionsByAddendum->get($addendum->id, collect());
                $latestVersion = $addendumVersions->first();

                $addendum->previous_room_number = $prevRoom['number'] ?? $parentDoc?->transaction?->room?->room_number ?? '-';
                $addendum->current_room_number = $currRoom['number'] ?? $addendum->transaction?->room?->room_number ?? '-';
                $addendum->previous_location_name = $prevRoom['location'] ?? $parentDoc?->transaction?->location?->name ?? '-';
                $addendum->current_location_name = $currRoom['location'] ?? $addendum->transaction?->location?->name ?? $addendum->contract?->transaction?->location?->name ?? '-';
                $addendum->previous_period_label = ($parentDoc?->start_date?->format('d/m/Y') ?? '-') . ' – ' . ($parentDoc?->end_date?->format('d/m/Y') ?? '-');
                $addendum->current_period_label = ($addendum->start_date?->format('d/m/Y') ?? '-') . ' – ' . ($addendum->end_date?->format('d/m/Y') ?? '-');
                $addendum->installment_total = $addendumInstallments->count();
                $addendum->installment_paid = $addendumInstallments->whereNotNull('paid_at')->count();
                $addendum->next_due_date = $nextUnpaid?->due_date;
                $addendum->version_count = $addendumVersions->count();
                $addendum->latest_version_number = $latestVersion?->version;
                $addendum->document_ready = $latestVersion ? $docService->ready($latestVersion) : false;
                $addendum->display_total_amount = (int) ($pricing['total_amount'] ?? $addendum->gross_amount ?? 0);
                $addendum->display_deposit_amount = 0;

                $trx = $addendum->transaction ?? $addendum->contract?->transaction;
                $phone = preg_replace('/[^0-9]/', '', $trx?->phone ?? '');
                if (str_starts_with($phone, '0')) {
                    $phone = '62' . substr($phone, 1);
                }
                $namaPelanggan = $trx?->nama_lengkap ?? 'Pelanggan';
                $nomorAddendum = $addendum->addendum_number ?? 'Draft Addendum';
                $waMessage = "Halo {$namaPelanggan},\n\nKami menginformasikan terkait Addendum Sewa Private Office Anda dengan Nomor Addendum: {$nomorAddendum}. Anda dapat melihat status dan dokumen Anda di portal kami: https://my.urbanoffice.id/beforelogin\n\nTerima kasih,\nUrban Office";
                $addendum->wa_link = $phone ? "https://wa.me/{$phone}?text=" . rawurlencode($waMessage) : '#';

                return $addendum;
            });
        }

        $poStatBase = \App\Models\Addendum::query()
            ->whereHas('contract', fn ($contract) => $contract->privateOffice());
        $this->applyLocationScopeVia($poStatBase, 'contract.transaction');
        $hasAddendumFinalizationCols = Schema::hasColumn('addendums', 'signed_at') && Schema::hasColumn('addendums', 'file_path');
        $poStats = [
            'total' => (clone $poStatBase)->count(),
            'renewal' => $poSchemaReady ? (clone $poStatBase)->where('po_kind', 'renewal')->count() : 0,
            'transfer' => $poSchemaReady ? (clone $poStatBase)->where('po_kind', 'transfer')->count() : 0,
            'pending_settlement' => (clone $poStatBase)->where('status', 'draft')->count(),
            'active' => (clone $poStatBase)->where('status', 'active')->count(),
            'pending_finalization' => $hasAddendumFinalizationCols
                ? (clone $poStatBase)->where('status', 'active')
                    ->where(function ($q) {
                        $q->whereNull('signed_at')->orWhereNull('file_path');
                    })
                    ->count()
                : 0,
            'conflict' => $poSchemaReady ? (clone $poStatBase)->where('po_processing_status', 'conflict')->count() : 0,
            'terminated' => (clone $poStatBase)->where('status', 'terminated')->count(),
        ];

        return view('layouts.admin.management-addendum', compact(
            'addendums', 'stats', 'activeTab', 'poAddendums', 'poStats', 'poLocations', 'poSchemaReady', 'poWorkflowEnabled'
        ));
    }

    private function privateOfficeSchemaReady(): bool
    {
        return Schema::hasColumn('contracts', 'po_snapshot')
            && Schema::hasColumn('addendums', 'po_snapshot')
            && Schema::hasTable('po_lease_installments')
            && Schema::hasTable('po_room_allocations')
            && Schema::hasTable('po_document_versions');
    }

    /**
     * Download PDF Addendum.
     * Jika file fisik tidak ada di storage → regenerate otomatis dari data addendum.
     */
    public function downloadAddendum(\App\Models\Addendum $addendum)
    {
        $this->authorizeLocationId(
            optional(optional($addendum->contract)->transaction)->location_id
                ?? optional($addendum->transaction)->location_id
        );

        // Jika ada file PDF e-materai dari sistem eksternal, stream langsung file tersebut
        if ($addendum->hasEmateraiPdf()) {
            $filename = basename($addendum->ematerai_pdf_path);
            $fullPath = Storage::disk('public')->path($addendum->ematerai_pdf_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        // Load semua relasi yang dibutuhkan untuk generate PDF
        $addendum->load([
            'contract.transaction.location.city',
            'transaction.location.city',
            'parentAddendum',
            'invoice',
        ]);

        $transaction      = $addendum->transaction ?? $addendum->contract?->transaction;
        $originalContract = $addendum->contract;
        $parentAddendum   = $addendum->parentAddendum;

        if (!$transaction) {
            return redirect()->back()
                ->with('error', 'Data transaksi tidak ditemukan, tidak bisa memproses PDF Addendum.');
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
                'transaction'        => $transaction,
                'originalContract'   => $originalContract,
                'parentAddendum'     => $parentAddendum,
                'terbilang_baru'     => $terbilang_baru,
                'terbilang_original' => $terbilang_original,
                'terbilang_sebelum'  => $terbilang_sebelum,
                'qrCodeBase64'       => $qrCodeBase64,
                'directorSignature'  => $this->directorSignatureBase64(),
                'customerSignature'  => $this->customerSignatureBase64($addendum),
                'emateraiBase64'     => $this->emateraiBase64($addendum),
                'isPreview'          => false, // Admin download adalah dokumen bersih untuk dibubuhi e-materai eksternal
            ])->setPaper('A4', 'portrait');

            // Buat path file kalau belum ada
            if (!$addendum->file_path) {
                $addendumDate = $addendum->addendum_date ?? now();
                $filename     = 'Addendum-' . $addendum->roman_order
                              . '-' . preg_replace('/[^A-Za-z0-9\-]/', '-', $transaction->order_id ?? $addendum->id)
                              . '-' . \Carbon\Carbon::parse($addendumDate)->format('Ymd')
                              . '.pdf';
                $addendum->file_path = 'addendums/' . $filename;
                $addendum->save();
            }

            // Simpan / refresh file di storage agar selalu menggunakan template dan data terbaru
            Storage::disk('public')->put($addendum->file_path, $pdf->output());

            $filename = basename($addendum->file_path);
            $fullPath = Storage::disk('public')->path($addendum->file_path);

            return response()->file($fullPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Gagal memproses PDF Addendum: ' . $e->getMessage(), [
                'addendum_id' => $addendum->id,
            ]);

            return redirect()->back()
                ->with('error', 'Gagal memproses file PDF Addendum: ' . $e->getMessage());
        }

    }

    /**
     * Terminate Addendum khusus
     */
    public function terminateAddendum(Request $request, \App\Models\Addendum $addendum)
    {
        $this->authorizeLocationId(
            optional(optional($addendum->contract)->transaction)->location_id
                ?? optional($addendum->transaction)->location_id
        );

        $request->validate([
            'reason' => 'required|string|max:255',
        ]);
        
        if ($addendum->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Addendum berstatus aktif yang dapat dibatalkan.'
            ], 422);
        }
        
        $addendum->status = 'terminated';
        $addendum->save();
        
        Log::info('Addendum terminated by admin.', [
            'addendum_id' => $addendum->id,
            'contract_id' => $addendum->contract_id,
            'reason'      => $request->reason,
            'admin_id'    => auth()->id(),
        ]);
        
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => "Addendum berhasil dibatalkan.",
                'new_status'   => 'terminated',
                'status_badge' => $addendum->status_badge,
            ]);
        }
        
        return redirect()->back()->with('success', 'Addendum berhasil dibatalkan.');
    }

    /**
     * Memvalidasi apakah file PDF yang diunggah sesuai dengan target Dokumen (Kontrak / Addendum).
     * Memeriksa keberadaan Nomor Dokumen / Order ID / Token dalam teks digital PDF.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param array $expectedIdentifiers
     * @param string $documentLabel
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function validateUploadedPdfDocument(UploadedFile $file, array $expectedIdentifiers, string $documentLabel): void
    {
        $cleanExpected = [];
        foreach ($expectedIdentifiers as $id) {
            if (!empty($id) && is_string($id)) {
                $trimmed = trim($id);
                $norm = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $trimmed));
                if (strlen($norm) >= 3) {
                    $cleanExpected[] = [
                        'raw'  => $trimmed,
                        'norm' => $norm,
                    ];
                }
            }
        }

        if (empty($cleanExpected)) {
            return;
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($file->getRealPath());
            $pdfRawText = $pdf->getText();
        } catch (\Throwable $e) {
            Log::warning("Gagal mengekstrak teks PDF saat validasi e-materai: " . $e->getMessage());
            return;
        }

        $normPdfText = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $pdfRawText));

        // Jika teks yang diekstrak sangat pendek (< 40 karakter), kemungkinan dokumen scan fisik tanpa layer OCR.
        // Lewati agar tidak memblokir dokumen scan yang sah.
        if (strlen($normPdfText) < 40) {
            Log::info("PDF e-materai tidak memiliki layer teks digital yang cukup (kemungkinan hasil scan fisik). Validasi nomor dilewati.");
            return;
        }

        $matched = false;
        foreach ($cleanExpected as $expected) {
            if (str_contains($normPdfText, $expected['norm'])) {
                $matched = true;
                break;
            }
        }

        if (!$matched) {
            $expectedDisplay = $cleanExpected[0]['raw'] ?? $documentLabel;
            Log::warning("Validasi nomor dokumen PDF e-materai tidak cocok", [
                'document'      => $documentLabel,
                'expected'      => $expectedDisplay,
                'pdfTextLength' => strlen($normPdfText),
                'pdfTextSample' => substr($normPdfText, 0, 200),
            ]);
            throw ValidationException::withMessages([
                'ematerai_pdf' => "File PDF yang diunggah tidak sesuai dengan {$documentLabel}. Sistem tidak menemukan nomor atau identitas dokumen ({$expectedDisplay}) pada isi file PDF tersebut. Harap pastikan Anda mengunggah dokumen yang benar."
            ]);
        }
    }

    /**
     * Upload & Pasang E-Materai pada Kontrak.
     * Mendukung 2 metode:
     * 1. ematerai_pdf: File PDF utuh yang sudah dibubuhi e-materai dari sistem eksternal (Peruri/Privy/Mekari)
     * 2. ematerai_image: Gambar materai digital untuk ditempel otomatis via DomPDF
     */
    public function uploadEmaterai(Request $request, Contract $contract)
    {
        $this->authorizeLocationId(optional($contract->transaction)->location_id);
        abort_if(\App\Services\ManualContractPreviewService::isPendingManualContract($contract), 403);

        $request->validate([
            'ematerai_pdf'           => 'nullable|file|mimes:pdf|max:20480',
            'ematerai_image'         => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'ematerai_serial_number' => 'nullable|string|max:100',
        ], [
            'ematerai_pdf.mimes'   => 'File dokumen harus berformat PDF.',
            'ematerai_pdf.max'     => 'Ukuran file PDF maksimal 20MB.',
            'ematerai_image.image' => 'File harus berupa gambar.',
            'ematerai_image.mimes' => 'Format gambar harus PNG, JPG, atau JPEG.',
            'ematerai_image.max'   => 'Ukuran gambar maksimal 2MB.',
        ]);

        if (!$request->hasFile('ematerai_pdf') && !$request->hasFile('ematerai_image')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih file PDF bermaterai atau gambar e-materai terlebih dahulu.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Pilih file PDF bermaterai atau gambar e-materai terlebih dahulu.');
        }

        try {
            $updates = [
                'ematerai_uploaded_at' => now(),
                'ematerai_uploaded_by' => auth()->id(),
            ];

            if (Schema::hasColumn('contracts', 'ematerai_pdf_needs_refresh')) {
                $updates['ematerai_pdf_needs_refresh'] = false;
            }

            if ($request->filled('ematerai_serial_number')) {
                $updates['ematerai_serial_number'] = $request->ematerai_serial_number;
            }

            // Opsi 1: Upload PDF bermaterai dari sistem eksternal (Peruri / Mekari / Privy)
            if ($request->hasFile('ematerai_pdf')) {
                $file = $request->file('ematerai_pdf');

                // Validasi kesesuaian dokumen dengan kontrak
                $orderId = optional($contract->transaction)->order_id;
                $orderCode = null;
                if ($orderId && preg_match('/ORDER-([A-Z0-9]+)/i', $orderId, $matches)) {
                    $orderCode = $matches[1];
                }

                $expectedIdentifiers = array_filter([
                    $contract->contract_number,
                    $contract->public_token,
                    $orderId,
                    $orderCode,
                ]);
                $label = 'Kontrak ' . ($contract->contract_number ?? '#' . $contract->id);
                $this->validateUploadedPdfDocument($file, $expectedIdentifiers, $label);

                if ($contract->ematerai_pdf_path && Storage::disk('public')->exists($contract->ematerai_pdf_path)) {
                    Storage::disk('public')->delete($contract->ematerai_pdf_path);
                }

                if ($contract->ematerai_path && Storage::disk('public')->exists($contract->ematerai_path)) {
                    Storage::disk('public')->delete($contract->ematerai_path);
                    $updates['ematerai_path'] = null;
                }

                // Hapus PDF draf lama yang pernah di-generate sistem agar tidak menumpuk di storage
                if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
                    Storage::disk('public')->delete($contract->file_path);
                    $updates['file_path'] = null;
                }

                $filename = 'ematerai-pdf-' . Str::random(20) . '.pdf';
                $path     = $file->storeAs('contracts/ematerai', $filename, 'public');

                $updates['ematerai_pdf_path'] = $path;
            }

            // Opsi 2: Upload gambar e-materai untuk ditempel DomPDF
            if ($request->hasFile('ematerai_image')) {
                if ($contract->ematerai_pdf_path && Storage::disk('public')->exists($contract->ematerai_pdf_path)) {
                    Storage::disk('public')->delete($contract->ematerai_pdf_path);
                    $updates['ematerai_pdf_path'] = null;
                }

                if ($contract->ematerai_path && Storage::disk('public')->exists($contract->ematerai_path)) {
                    Storage::disk('public')->delete($contract->ematerai_path);
                }

                $file     = $request->file('ematerai_image');
                $filename = 'ematerai-' . Str::random(20) . '.' . $file->getClientOriginalExtension();
                $path     = $file->storeAs('contracts/ematerai', $filename, 'public');

                $updates['ematerai_path'] = $path;

                // Hapus cache file PDF lama agar saat diunduh langsung ter-generate ulang dengan e-materai tertempel
                if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
                    Storage::disk('public')->delete($contract->file_path);
                    $updates['file_path'] = null;
                }
            }

            $contract->update($updates);

            Log::info('E-Materai uploaded successfully', [
                'contract_id'   => $contract->id,
                'has_pdf'       => $request->hasFile('ematerai_pdf'),
                'has_image'     => $request->hasFile('ematerai_image'),
                'serial_number' => $contract->ematerai_serial_number,
                'admin_id'      => auth()->id(),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'       => true,
                    'message'       => 'E-Materai berhasil dipasang pada kontrak.',
                    'serial_number' => $contract->ematerai_serial_number,
                    'ematerai_url'  => $contract->ematerai_url,
                    'has_pdf'       => $contract->hasEmateraiPdf(),
                ]);
            }

            return redirect()->back()->with('success', 'E-Materai berhasil dipasang pada kontrak.');

        } catch (ValidationException $e) {
            $errorMessage = $e->validator->errors()->first('ematerai_pdf') ?: $e->getMessage();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'errors'  => $e->validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($e->validator)->withInput()->with('error', $errorMessage);

        } catch (\Exception $e) {
            Log::error('Gagal upload E-Materai: ' . $e->getMessage(), [
                'contract_id' => $contract->id,
                'trace'       => $e->getTraceAsString(),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengunggah E-Materai: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal mengunggah E-Materai: ' . $e->getMessage());
        }
    }

    /**
     * Hapus E-Materai dari Kontrak
     */
    public function removeEmaterai(Request $request, Contract $contract)
    {
        $this->authorizeLocationId(optional($contract->transaction)->location_id);
        abort_if(\App\Services\ManualContractPreviewService::isPendingManualContract($contract), 403);

        try {
            if ($contract->ematerai_path && Storage::disk('public')->exists($contract->ematerai_path)) {
                Storage::disk('public')->delete($contract->ematerai_path);
            }

            if ($contract->ematerai_pdf_path && Storage::disk('public')->exists($contract->ematerai_pdf_path)) {
                Storage::disk('public')->delete($contract->ematerai_pdf_path);
            }

            $contract->update([
                'ematerai_path'          => null,
                'ematerai_pdf_path'      => null,
                'ematerai_serial_number' => null,
                'ematerai_uploaded_at'   => null,
                'ematerai_uploaded_by'   => null,
                'ematerai_pdf_needs_refresh' => false,
            ]);

            // Hapus cache file PDF agar diregenerate ulang
            if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
                Storage::disk('public')->delete($contract->file_path);
                $contract->update(['file_path' => null]);
            }

            Log::info('E-Materai removed by admin', [
                'contract_id' => $contract->id,
                'admin_id'    => auth()->id(),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'E-Materai berhasil dihapus dari kontrak.',
                ]);
            }

            return redirect()->back()->with('success', 'E-Materai berhasil dihapus dari kontrak.');

        } catch (\Exception $e) {
            Log::error('Gagal hapus E-Materai: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus E-Materai: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal menghapus E-Materai.');
        }
    }

    /**
     * Upload E-Materai untuk Addendum (Perpanjangan Sewa).
     */
    public function uploadEmateraiAddendum(Request $request, \App\Models\Addendum $addendum)
    {
        $this->authorizeLocationId(
            optional(optional($addendum->contract)->transaction)->location_id
                ?? optional($addendum->transaction)->location_id
        );

        $request->validate([
            'ematerai_pdf'           => 'nullable|file|mimes:pdf|max:20480',
            'ematerai_image'         => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'ematerai_serial_number' => 'nullable|string|max:100',
        ], [
            'ematerai_pdf.mimes'   => 'File dokumen harus berformat PDF.',
            'ematerai_pdf.max'     => 'Ukuran file PDF maksimal 20MB.',
            'ematerai_image.image' => 'File harus berupa gambar.',
            'ematerai_image.mimes' => 'Format gambar harus PNG, JPG, atau JPEG.',
            'ematerai_image.max'   => 'Ukuran gambar maksimal 2MB.',
        ]);

        if (!$request->hasFile('ematerai_pdf') && !$request->hasFile('ematerai_image')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih file PDF bermaterai atau gambar e-materai terlebih dahulu.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Pilih file PDF bermaterai atau gambar e-materai terlebih dahulu.');
        }

        try {
            $updates = [
                'ematerai_uploaded_at' => now(),
                'ematerai_uploaded_by' => auth()->id(),
            ];

            if (Schema::hasColumn('addendums', 'ematerai_pdf_needs_refresh')) {
                $updates['ematerai_pdf_needs_refresh'] = false;
            }

            if ($request->filled('ematerai_serial_number')) {
                $updates['ematerai_serial_number'] = $request->ematerai_serial_number;
            }

            // Opsi 1: Upload PDF bermaterai dari sistem eksternal
            if ($request->hasFile('ematerai_pdf')) {
                $file = $request->file('ematerai_pdf');

                // Validasi kesesuaian dokumen dengan addendum
                $expectedIdentifiers = array_filter([
                    $addendum->addendum_number,
                    $addendum->public_token,
                    optional($addendum->transaction)->order_id,
                    optional($addendum->contract)->contract_number,
                ]);
                $label = 'Addendum ' . ($addendum->addendum_number ?? '#' . $addendum->id);
                $this->validateUploadedPdfDocument($file, $expectedIdentifiers, $label);

                if ($addendum->ematerai_pdf_path && Storage::disk('public')->exists($addendum->ematerai_pdf_path)) {
                    Storage::disk('public')->delete($addendum->ematerai_pdf_path);
                }

                if ($addendum->ematerai_path && Storage::disk('public')->exists($addendum->ematerai_path)) {
                    Storage::disk('public')->delete($addendum->ematerai_path);
                    $updates['ematerai_path'] = null;
                }

                // Hapus PDF addendum draf lama yang ada di disk agar storage bersih
                if ($addendum->file_path && Storage::disk('public')->exists($addendum->file_path)) {
                    Storage::disk('public')->delete($addendum->file_path);
                    $updates['file_path'] = null;
                }

                $filename = 'ematerai-addendum-pdf-' . Str::random(20) . '.pdf';
                $path     = $file->storeAs('addendums/ematerai', $filename, 'public');

                $updates['ematerai_pdf_path'] = $path;
            }

            // Opsi 2: Upload gambar e-materai
            if ($request->hasFile('ematerai_image')) {
                if ($addendum->ematerai_pdf_path && Storage::disk('public')->exists($addendum->ematerai_pdf_path)) {
                    Storage::disk('public')->delete($addendum->ematerai_pdf_path);
                    $updates['ematerai_pdf_path'] = null;
                }

                if ($addendum->ematerai_path && Storage::disk('public')->exists($addendum->ematerai_path)) {
                    Storage::disk('public')->delete($addendum->ematerai_path);
                }

                $file     = $request->file('ematerai_image');
                $filename = 'ematerai-addendum-' . Str::random(20) . '.' . $file->getClientOriginalExtension();
                $path     = $file->storeAs('addendums/ematerai', $filename, 'public');

                $updates['ematerai_path'] = $path;

                if ($addendum->file_path && Storage::disk('public')->exists($addendum->file_path)) {
                    Storage::disk('public')->delete($addendum->file_path);
                    $updates['file_path'] = null;
                }
            }

            $addendum->update($updates);

            Log::info('E-Materai Addendum uploaded successfully', [
                'addendum_id'   => $addendum->id,
                'has_pdf'       => $request->hasFile('ematerai_pdf'),
                'has_image'     => $request->hasFile('ematerai_image'),
                'serial_number' => $addendum->ematerai_serial_number,
                'admin_id'      => auth()->id(),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'       => true,
                    'message'       => 'E-Materai berhasil dipasang pada Addendum.',
                    'serial_number' => $addendum->ematerai_serial_number,
                    'ematerai_url'  => $addendum->ematerai_url,
                    'has_pdf'       => $addendum->hasEmateraiPdf(),
                ]);
            }

            return redirect()->back()->with('success', 'E-Materai berhasil dipasang pada Addendum.');

        } catch (ValidationException $e) {
            $errorMessage = $e->validator->errors()->first('ematerai_pdf') ?: $e->getMessage();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'errors'  => $e->validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($e->validator)->withInput()->with('error', $errorMessage);

        } catch (\Exception $e) {
            Log::error('Gagal upload E-Materai Addendum: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses file: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }
    }

    /**
     * Hapus E-Materai dari Addendum.
     */
    public function removeEmateraiAddendum(Request $request, \App\Models\Addendum $addendum)
    {
        $this->authorizeLocationId(
            optional(optional($addendum->contract)->transaction)->location_id
                ?? optional($addendum->transaction)->location_id
        );

        try {
            if ($addendum->ematerai_path && Storage::disk('public')->exists($addendum->ematerai_path)) {
                Storage::disk('public')->delete($addendum->ematerai_path);
            }
            if ($addendum->ematerai_pdf_path && Storage::disk('public')->exists($addendum->ematerai_pdf_path)) {
                Storage::disk('public')->delete($addendum->ematerai_pdf_path);
            }

            $updates = [
                'ematerai_path'          => null,
                'ematerai_pdf_path'      => null,
                'ematerai_serial_number' => null,
                'ematerai_uploaded_at'   => null,
                'ematerai_uploaded_by'   => null,
                'ematerai_pdf_needs_refresh' => false,
            ];

            // Hapus cache file PDF agar diregenerate ulang
            if ($addendum->file_path && Storage::disk('public')->exists($addendum->file_path)) {
                Storage::disk('public')->delete($addendum->file_path);
                $updates['file_path'] = null;
            }

            $addendum->update($updates);

            Log::info('E-Materai Addendum removed by admin', [
                'addendum_id' => $addendum->id,
                'admin_id'    => auth()->id(),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'E-Materai berhasil dihapus dari Addendum.',
                ]);
            }

            return redirect()->back()->with('success', 'E-Materai berhasil dihapus dari Addendum.');

        } catch (\Exception $e) {
            Log::error('Gagal hapus E-Materai Addendum: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus E-Materai: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal menghapus E-Materai Addendum.');
        }
    }

    /**
     * Parse uploaded contract PDF for autofill and auto-match parent contract.
     */
    public function parsePdf(Request $request, ContractPdfParserService $parser)
    {
        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:15360',
        ], [
            'pdf_file.required' => 'File PDF wajib diunggah.',
            'pdf_file.mimes'    => 'File harus berformat PDF.',
            'pdf_file.max'      => 'Ukuran file maksimal 15MB.',
        ]);

        try {
            $result = $parser->parseAndMatch($request->file('pdf_file'));

            return response()->json([
                'success'        => true,
                'message'        => 'PDF berhasil diekstrak.',
                'data'           => $result['data'],
                'matched_parent' => $result['matched_parent'],
                'match_status'   => $result['match_status'],
                'duplicate'      => $result['duplicate'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal mengekstrak PDF kontrak: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca isi file PDF: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Search parent contracts for linking renewals.
     */
    public function searchParentContract(Request $request, ContractPdfParserService $parser)
    {
        $query = $request->input('q') ?? $request->input('search');
        $type  = $request->input('type');

        if (!$query || strlen(trim($query)) < 2) {
            return response()->json([
                'success' => true,
                'data'    => [],
            ]);
        }

        $locationId = null;
        if (!$this->canBypassLocation()) {
            $locationId = $this->currentLocationId();
            abort_if(!$locationId, 403, 'Akun admin tidak terikat cabang.');
        }

        $results = $parser->searchCandidateParents(trim($query), 15, $type ? trim((string) $type) : null, $locationId);

        return response()->json([
            'success' => true,
            'data'    => $results,
        ]);
    }

    /**
     * Manually link a contract to its parent (master) contract.
     */
    public function linkParentContract(Request $request, Contract $contract)
    {
        $this->authorizeLocationId(optional($contract->transaction)->location_id);

        $request->validate([
            'parent_contract_id'         => 'nullable|exists:contracts,id',
            'parent_contract_number_ref' => 'required_without:parent_contract_id|nullable|string|max:150',
            'deposit'                    => 'nullable|numeric|min:0',
            'linking_notes'              => 'nullable|string|max:500',
        ], [
            'parent_contract_id.exists'                  => 'Kontrak induk di sistem tidak ditemukan.',
            'parent_contract_number_ref.required_without' => 'Pilih kontrak induk di sistem atau masukkan nomor kontrak fisik secara manual.',
        ]);

        if ($request->filled('parent_contract_id') && $request->parent_contract_id == $contract->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kontrak tidak dapat ditautkan ke dirinya sendiri.',
            ], 422);
        }

        $parent = null;
        if ($request->filled('parent_contract_id')) {
            $parent = Contract::with(['transaction' => fn ($q) => $q->withoutGlobalScopes()])->findOrFail($request->parent_contract_id);
            $this->authorizeLocationId(optional($parent->transaction)->location_id);
        }

        try {
            $parentId = null;
            $parentNumber = null;
            $companyName = $contract->transaction->company_name ?? '-';
            $contractDate = '-';

            if ($parent) {
                $parentId = $parent->id;
                $parentNumber = $parent->contract_number;
                $companyName = $parent->transaction->company_name ?? $companyName;
                $contractDate = $parent->contract_date?->format('d/m/Y') ?? '-';
            } else {
                $parentNumber = trim($request->parent_contract_number_ref);
            }

            $contract->update([
                'is_renewal'                 => true,
                'parent_contract_id'         => $parentId,
                'parent_contract_number_ref' => $parentNumber,
                'linking_notes'              => $request->linking_notes,
                'updated_by'                 => auth()->id(),
            ]);

            // Update deposit pada transaksi jika diberikan input manual dan transaksi belum punya deposit
            if ($request->filled('deposit') && $request->deposit > 0 && $contract->transaction) {
                $contract->transaction->update([
                    'deposit' => $request->deposit,
                ]);
            }

            // Hapus cache file PDF agar saat diunduh langsung ter-generate ulang dengan klausul perpanjangan yang benar
            if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
                Storage::disk('public')->delete($contract->file_path);
                $contract->update(['file_path' => null]);
            }

            Log::info('Contract linked to parent contract successfully', [
                'contract_id'                => $contract->id,
                'parent_contract_id'         => $parentId,
                'parent_contract_number_ref' => $parentNumber,
                'admin_id'                   => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Kontrak berhasil ditautkan ke kontrak induk ({$parentNumber}).",
                'parent'  => [
                    'id'              => $parentId,
                    'contract_number' => $parentNumber,
                    'company_name'    => $companyName,
                    'contract_date'   => $contractDate,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal menautkan kontrak induk: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menautkan kontrak induk: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unlink parent contract from a renewal contract.
     */
    public function unlinkParentContract(Request $request, Contract $contract)
    {
        $this->authorizeLocationId(optional($contract->transaction)->location_id);

        try {
            $contract->update([
                'parent_contract_id'         => null,
                'parent_contract_number_ref' => null,
                'linking_notes'              => null,
                'updated_by'                 => auth()->id(),
            ]);

            // Hapus cache file PDF agar saat diunduh langsung ter-generate ulang
            if ($contract->file_path && Storage::disk('public')->exists($contract->file_path)) {
                Storage::disk('public')->delete($contract->file_path);
                $contract->update(['file_path' => null]);
            }

            Log::info('Contract unlinked from parent contract successfully', [
                'contract_id' => $contract->id,
                'admin_id'    => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tautan kontrak induk berhasil dilepas.',
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal melepas tautan kontrak induk: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal melepas tautan kontrak induk: ' . $e->getMessage(),
            ], 500);
        }
    }
}
