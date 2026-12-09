<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Constants\NotarisConstants;
use App\Models\City;
use App\Models\Contract;
use App\Models\LunchOption;
use App\Models\NotarisProfile;
use App\Models\NotarisService as NotarisServiceModel;
use App\Services\NotarisService as NotarisWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use App\Services\ContractPdfParserService;
use App\Services\ManualContractPreviewService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    use ScopesByLocation;

    private function getViewData(Request $request = null): array
    {
        // 🔄 Otomatis perbaiki invoice terdampak bug 660 saat halaman diakses di backend
        Invoice::autoRepairBuggedSequences();

        // --- $transactions untuk invoice-generate.blade.php ---
        // NOTE: Setelah Observer aktif + backfill dijalankan, list ini akan
        // kosong karena semua transaksi sudah punya invoice otomatis.
        // Tab ini tetap dipertahankan untuk edge case / transaksi gagal observer.
        $transactionQuery = Transaction::with(['user', 'location'])
            ->whereDoesntHave('invoice')
            ->latest();

        // ✅ Scope ke lokasi admin yang login (bypass ID 5 / finance = semua)
        $this->applyLocationScope($transactionQuery);

        if ($request && $request->filled('search_transaction')) {
            $search = $request->search_transaction;
            $transactionQuery->where(function ($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        $transactions = $transactionQuery
            ->paginate(10)
            ->withPath(route('admin.invoices.index'))
            ->withQueryString()
            ->appends(['tab' => 'generate']);

        // --- $invoices untuk invoice-list.blade.php ---
        // Invoice tidak punya location_id; scope lewat relasi transaction.
        $invoiceQuery = Invoice::with(['transaction', 'creator'])->latest();
        $this->applyLocationScopeVia($invoiceQuery, 'transaction');

        if ($request && $request->filled('status')) {
            $invoiceQuery->ofStatus($request->status);
        }
        if ($request && $request->filled('source')) {
            $invoiceQuery->source($request->source);
        }
        if ($request && $request->filled('room_type')) {
            $invoiceQuery->roomType($request->room_type);
        }
        if ($request && $request->filled('location_id') && $this->canBypassLocation()) {
            $invoiceQuery->whereHas('transaction', function ($q) use ($request) {
                $q->where('location_id', $request->location_id);
            });
        }
        if ($request && $request->filled('date_from') && $request->filled('date_to')) {
            $invoiceQuery->dateRange($request->date_from, $request->date_to);
        }
        if ($request && $request->filled('search')) {
            $invoiceQuery->search($request->search);
        }

        $invoices = $invoiceQuery->paginate(15)->withQueryString()->appends(['tab' => 'list']);

        // --- $stats untuk summary box di invoice-list.blade.php ---
        // ✅ ikut ter-scope ke lokasi admin (bypass ID 5 / finance = semua, atau filter lokasi yang dipilih)
        $statBase = function() use ($request) {
            $q = $this->applyLocationScopeVia(Invoice::query(), 'transaction');
            if ($request && $request->filled('location_id') && $this->canBypassLocation()) {
                $q->whereHas('transaction', fn($tq) => $tq->where('location_id', $request->location_id));
            }
            return $q;
        };
        $stats = [
            'total'      => $statBase()->count(),
            'pending'    => $statBase()->pending()->count(),
            'settlement' => $statBase()->settlement()->count(),
            'expired'    => $statBase()->expired()->count(),
            'pending_approvals' => $statBase()->visibleSettlementRequests()->where('settlement_request_status', 'pending')->count(),
        ];

        // --- Data untuk modal-invoice-manual.blade.php ---
        // Dropdown lokasi: admin hanya lokasinya; bypass ID 5 / finance = semua.
        $locations = $this->applyLocationScope(Location::query(), 'id')->get();
        
        $usersQuery = User::where('role', 'customer');
        if (!$this->canBypassLocation()) {
            $adminLoc = optional(auth()->user())->location_id;
            if ($adminLoc) {
                $cIds = Transaction::where('location_id', $adminLoc)->whereNotNull('user_id')->distinct()->pluck('user_id');
                $usersQuery->whereIn('id', $cIds);
            } else {
                $usersQuery->whereRaw('1 = 0');
            }
        }
        $users = $usersQuery->get();

        $roomsQuery = Room::with(['roomType:id,name'])
            ->select('id', 'location_id', 'room_type_id', 'room_number', 'floor', 'capacity', 'size_m2', 'status');
        $this->applyLocationScope($roomsQuery);
        $rooms = $roomsQuery->get()
            ->flatMap(function ($room) {
                $base = [
                    'id'          => $room->id,
                    'location_id' => $room->location_id,
                    'name'        => "Ruang {$room->room_number} - Lt.{$room->floor} ({$room->capacity} pax)",
                    'status'      => $room->status,
                    'capacity'    => $room->capacity,
                ];

                // Room multi-purpose (room_type_id = NULL)
                // munculkan untuk Private Office DAN Meeting Room sekaligus
                if ($room->room_type_id === null) {
                    return [
                        array_merge($base, ['type' => 'Private Office']),
                        array_merge($base, ['type' => 'Meeting Room']),
                    ];
                }

                // Room dengan tipe spesifik — 1 entry saja
                return [
                    array_merge($base, ['type' => $room->roomType->name ?? null])
                ];
            })
            ->filter(fn($room) => $room['type'] !== null)
            ->values();

        $serviceCategories = ServiceCategory::all()->map(function ($cat) {
            $nameLower = strtolower($cat->name ?? '');
            $type = null;
            if (in_array($cat->id, [10, 11, 12, 13]) || in_array($nameLower, ['office', 'executive', 'premiere', 'empire', 'starter', 'luxury', 'priority']) || str_contains($nameLower, 'virtual')) {
                $type = 'Virtual Office';
            } elseif (in_array($cat->id, [1, 2]) || str_contains($nameLower, 'meeting')) {
                $type = 'Meeting Room';
            } elseif (in_array($cat->id, [14, 15, 16]) || str_contains($nameLower, 'pass') || str_contains($nameLower, 'coworking')) {
                $type = 'Coworking Space';
            }
            $cat->setAttribute('type', $type);
            return $cat;
        });

        $cities       = City::all();
        $lunchOptions = LunchOption::all();

        $settlementApprovals = null;
        if (auth()->check() && auth()->user()->role === 'finance') {
            $settlementApprovals = Invoice::visibleSettlementRequests()
                ->with(['transaction', 'requestedBy', 'processedBy'])
                ->orderByRaw("FIELD(settlement_request_status, 'pending', 'approved', 'rejected')")
                ->latest('updated_at')
                ->paginate(15, ['*'], 'approvals_page')
                ->withQueryString()
                ->appends(['tab' => 'approvals']);
        }

        $contractPreviewRequests = collect();
        if (in_array($request?->user()?->role, ['finance', 'superadmin'], true) && Schema::hasColumn('invoices', 'contract_preview')) {
            $contractPreviewRequests = Invoice::pending()
                ->where('contract_preview->status', 'requested')
                ->whereHas('transaction', fn ($query) => $query->where('status', 'pending'))
                ->with('transaction')
                ->latest('updated_at')
                ->paginate(15, ['*'], 'contract_previews_page')
                ->withQueryString()
                ->appends(['tab' => 'contract-previews']);
        }

        // --- $settlementHistory untuk invoice-history.blade.php ---
        $settlementHistory = null;
        if (auth()->check() && auth()->user()->role === 'admin') {
            $historyQuery = Invoice::visibleSettlementRequests()
                ->with(['transaction', 'requestedBy', 'processedBy'])
                ->latest('updated_at');

            // ✅ Admin hanya melihat riwayat pada lokasinya (lewat relasi transaction)
            $this->applyLocationScopeVia($historyQuery, 'transaction');

            $settlementHistory = $historyQuery
                ->paginate(15, ['*'], 'history_page')
                ->withQueryString()
                ->appends(['tab' => 'history']);
        }

        $canBypassLocation = $this->canBypassLocation();
        $roomTypes = RoomType::orderBy('name')->pluck('name');

        $bundlingNotarisServices = \Illuminate\Support\Facades\Schema::hasTable('notaris_services')
            ? NotarisServiceModel::with('servicePrice:id,base_price')
                ->when(
                    \Illuminate\Support\Facades\Schema::hasColumn('notaris_services', 'show_in_manual_invoice'),
                    fn ($q) => $q->manualInvoiceAddons(),
                    fn ($q) => $q->active()->byCategory(NotarisConstants::CATEGORY_BUNDLING)
                )
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(function ($svc) {
                    if ($svc->category === NotarisConstants::CATEGORY_BUNDLING && (float) ($svc->notaris_fee ?? 0) > 0) {
                        $defaultPrice = (float) $svc->notaris_fee;
                    } elseif ($svc->category === NotarisConstants::CATEGORY_BUNDLING && $svc->servicePrice) {
                        $diff = (float) ($svc->base_price ?? 0) - (float) ($svc->servicePrice->base_price ?? 0);
                        $defaultPrice = $diff > 0 ? $diff : (float) ($svc->base_price ?? 0);
                    } else {
                        $defaultPrice = (float) ($svc->base_price ?? 0);
                    }

                    return [
                        'id'                     => $svc->id,
                        'code'                   => $svc->code,
                        'name'                   => $svc->name,
                        'category'               => $svc->category,
                        'description'            => $svc->description,
                        'base_price'             => (float) ($svc->base_price ?? 0),
                        'notaris_fee'            => (float) ($svc->notaris_fee ?? 0),
                        'default_bundling_price' => (int) round($defaultPrice),
                    ];
                })
                ->values()
            : collect();

        $approvedNotarisProfiles = \Illuminate\Support\Facades\Schema::hasTable('notaris_profiles')
            ? NotarisProfile::where('status', NotarisConstants::PROFILE_STATUS_APPROVED)
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'wilayah_kerja', 'fee_share'])
                ->map(fn ($profile) => [
                    'id'            => $profile->id,
                    'nama_lengkap'  => $profile->nama_lengkap,
                    'wilayah_kerja' => $profile->wilayah_kerja,
                    'fee_share'     => (float) ($profile->fee_share ?? 80),
                ])
                ->values()
            : collect();

        $servicePrices = \Illuminate\Support\Facades\Schema::hasTable('service_prices')
            ? \App\Models\ServicePrice::with('roomType:id,name')
                ->when(
                    \Illuminate\Support\Facades\Schema::hasColumn('service_prices', 'parent_id'),
                    fn ($q) => $q->whereNull('parent_id')
                )
                ->where(function ($q) {
                    $q->where('request_status', 'active')->orWhereNull('request_status');
                })
                ->when(! $canBypassLocation, function ($q) {
                    $adminLoc = optional(auth()->user())->location_id;
                    if ($adminLoc) {
                        $q->where(fn ($sub) => $sub->where('location_id', $adminLoc)->orWhereNull('location_id'));
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                })
                ->get(['id', 'location_id', 'room_id', 'room_type_id', 'service_category_id', 'duration_type', 'duration', 'base_price', 'deposit'])
                ->map(fn ($sp) => [
                    'location_id'         => $sp->location_id,
                    'room_id'             => $sp->room_id,
                    'room_type'           => $sp->roomType?->name,
                    'service_category_id' => $sp->service_category_id,
                    'duration_type'       => strtolower((string) $sp->duration_type),
                    'duration'            => (int) $sp->duration,
                    'base_price'          => (int) round((float) $sp->base_price),
                    'deposit'             => (int) round((float) ($sp->deposit ?? 0)),
                ])
                ->values()
            : collect();

        $poOccupiedRanges = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('po_room_allocations')) {
            $roomIdsInScope = $rooms->pluck('id')->unique()->values()->all();
            if (! empty($roomIdsInScope)) {
                $allocRanges = DB::table('po_room_allocations')
                    ->whereIn('room_id', $roomIdsInScope)
                    ->whereNull('released_at')
                    ->orderBy('start_date')
                    ->get(['room_id', 'contract_id', 'start_date', 'end_date'])
                    ->map(fn ($al) => [
                        'room_id'     => (int) $al->room_id,
                        'contract_id' => (int) $al->contract_id,
                        'start_date'  => (string) $al->start_date,
                        'end_date'    => (string) $al->end_date,
                        'reason'      => 'Terpakai Kontrak',
                    ]);

                $maintenanceQuery = Room::whereIn('id', $roomIdsInScope)
                    ->where(function ($q) {
                        $q->where('status', 'maintenance')
                            ->orWhere(fn ($sub) => $sub->whereNotNull('maintenance_start')->whereNotNull('maintenance_end'));
                    });
                $maintRanges = $maintenanceQuery->get(['id', 'maintenance_start', 'maintenance_end'])
                    ->map(fn ($rm) => [
                        'room_id'     => (int) $rm->id,
                        'contract_id' => null,
                        'start_date'  => $rm->maintenance_start ? substr((string) $rm->maintenance_start, 0, 10) : null,
                        'end_date'    => $rm->maintenance_end ? substr((string) $rm->maintenance_end, 0, 10) : null,
                        'reason'      => 'Maintenance',
                    ]);

                $poOccupiedRanges = $allocRanges->concat($maintRanges)->values();
            }
        }

        return compact(
            'transactions',
            'invoices',
            'stats',
            'locations',
            'users',
            'rooms',
            'serviceCategories',
            'cities',
            'lunchOptions',
            'settlementApprovals',
            'contractPreviewRequests',
            'settlementHistory',
            'canBypassLocation',
            'roomTypes',
            'bundlingNotarisServices',
            'approvedNotarisProfiles',
            'servicePrices',
            'poOccupiedRanges'
        );
    }

    /**
     * Generate manual order ID.
     * Format: MANUAL-ORDER-YYYYMMDD-XXX
     */
    private function generateManualOrderId(): string
    {
        $date   = date('Ymd');
        $prefix = 'MANUAL-ORDER';

        $lastOrder = Transaction::withoutGlobalScopes()
            ->where('order_id', 'like', $prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastOrder) {
            $parts = explode('-', $lastOrder->order_id);
            $lastSeq = (int)end($parts);
            $nextNumber = $lastSeq + 1;
        }

        return $prefix . '-' . $date . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Format nomor telepon untuk WhatsApp.
     */
    private function formatPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        if (!str_starts_with($phone, '62')) {
            $phone = '62' . $phone;
        }

        return $phone;
    }

    // =========================================================
    // MAIN VIEW METHODS
    // =========================================================

    public function index(Request $request)
    {
        $viewData = $this->getViewData($request);
        return view('layouts.admin.management-invoice', $viewData);
    }

    public function create(Request $request)
    {
        $viewData = $this->getViewData($request);
        return view('layouts.admin.management-invoice', $viewData);
    }

    public function show(Invoice $invoice, Request $request)
    {
        // ✅ Cegah akses invoice lokasi lain via tebak ID (IDOR)
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        $relations = [
            'transaction.user',
            'transaction.location',
            'transaction.lunches',
            'transaction.bundlingNotarisService',
            'transaction.contract',
            'transaction.renewalAddendum',
            'transaction.parentTransaction.invoice',
            'transaction.addonTransactions.invoice',
            'transaction.addonTransactions.bundlingNotarisService',
            'creator',
            'requestedBy',
            'processedBy',
        ];
        if (\Illuminate\Support\Facades\Schema::hasTable('notaris_service_requests')) {
            $relations[] = 'transaction.notarisServiceRequest';
        }
        $invoice->load($relations);

        if ($request->wantsJson() || $request->ajax()) {
            $invoiceData = $invoice->toArray();
            $user = $request->user();
            if ($user->role === 'admin' && (! $user->location_id || (int) $user->location_id !== (int) $invoice->transaction?->location_id)) {
                return response()->json(['success' => true, 'data' => $invoiceData]);
            }

            $previews = app(ManualContractPreviewService::class);
            $subject = $previews->subject($invoice);
            $status = $subject ? $previews->status($invoice, $subject) : null;
            $history = $invoice->contract_preview['history'] ?? [];
            $revision = $invoice->contract_preview['revision'] ?? null;
            $settlementRequestId = $previews->activeSettlementRequestId($invoice);
            $usesPreview = (bool) $invoice->contract_preview;
            $canRequestSettlement = $usesPreview
                ? $user->role === 'admin' && $status === 'approved' && $settlementRequestId === null
                : $user->role !== 'finance' && $invoice->isPending() && $invoice->isManual()
                    && ! in_array($invoice->settlement_request_status, ['pending', 'approved'], true);
            $canDecideSettlement = $user->role === 'finance' && $invoice->isPending()
                && (! $usesPreview || $settlementRequestId !== null);
            if ($invoice->isPending() && $usesPreview && $invoice->settlement_request_status === 'pending' && $settlementRequestId === null) {
                $invoiceData['settlement_request_status'] = null;
            }
            $canEditPosition = $invoice->isPending()
                && in_array($user->role, ['admin', 'finance'], true)
                && in_array($invoice->transaction?->room_type, ['Virtual Office', 'Private Office'], true);

            $tx = $invoice->transaction;
            $bundlingEligibility = $this->evaluatePendingBundlingEligibility($invoice, $user);
            $canManageAddon = in_array($user->role, ['admin', 'finance', 'superadmin'], true)
                && in_array($invoice->status, ['pending', 'settlement'], true)
                && $tx !== null
                && $tx->room_type !== 'Layanan Legalitas';

            $childAddons = ($tx?->addonTransactions ?? collect())
                ->map(fn ($childTx) => [
                    'id'             => $childTx->invoice?->id,
                    'invoice_number' => $childTx->invoice?->invoice_number,
                    'status'         => $childTx->invoice?->status ?? $childTx->status,
                    'service_name'   => $childTx->bundlingNotarisService?->name ?? 'Layanan Legalitas',
                    'gross_amount'   => (int) round((float) ($childTx->gross_amount ?? 0)),
                    'expired_at'     => $childTx->effectiveExpiredAt()?->format('d/m/Y H:i'),
                ])
                ->filter(fn ($row) => ! empty($row['id']))
                ->values();

            $notarisReq = \Illuminate\Support\Facades\Schema::hasTable('notaris_service_requests')
                ? $tx?->notarisServiceRequest
                : null;

            return response()->json([
                'success' => true,
                'data' => $invoiceData + [
                    'expiry_reminder' => $invoice->expiryReminderMeta(),
                    'can_request_settlement' => $canRequestSettlement,
                    'can_decide_settlement' => $canDecideSettlement,
                    'can_edit_representative_position' => $canEditPosition,
                    'representative_position_url' => $canEditPosition
                        ? route('admin.invoices.representative-position', $invoice)
                        : null,
                    'bundling_panel' => [
                        'can_manage'          => $bundlingEligibility['allowed'] || $canManageAddon,
                        'can_update_pending'  => $bundlingEligibility['allowed'],
                        'pending_block_reason'=> $bundlingEligibility['reason'],
                        'can_create_addon'    => $canManageAddon,
                        'update_url'          => route('admin.invoices.bundling.update', $invoice),
                        'addon_url'           => route('admin.invoices.addon.store', $invoice),
                        'parent_invoice'      => $tx?->parentTransaction?->invoice ? [
                            'id'             => $tx->parentTransaction->invoice->id,
                            'invoice_number' => $tx->parentTransaction->invoice->invoice_number,
                        ] : null,
                        'current'             => ((float) ($tx?->bundling_amount ?? 0) > 0 || $tx?->bundling_notaris_service_id) ? [
                            'service_id'          => $tx->bundling_notaris_service_id,
                            'service_name'        => $tx->bundlingNotarisService?->name ?? 'Layanan Legalitas',
                            'amount'              => (int) round((float) ($tx->bundling_amount ?? 0)),
                            'use_notaris_partner' => (bool) ($tx->bundling_use_notaris_partner ?? false),
                            'notaris_profile_id'  => $notarisReq?->notaris_profile_id,
                        ] : null,
                        'child_addons'        => $childAddons,
                    ],
                    'settlement_request_id' => $canDecideSettlement ? $settlementRequestId : null,
                    'preview_request' => [
                        'status' => $status,
                        'last_action' => $history ? $history[array_key_last($history)]['action'] : null,
                        'reason' => $status === 'rejected' && $history ? $history[array_key_last($history)]['reason'] : null,
                        'request_url' => $user->role === 'admin' && in_array($status, ['new', 'rejected', 'stale'], true)
                            ? route('admin.invoices.contract-preview.request', $invoice) : null,
                        'review_url' => (($user->role === 'finance' && in_array($status, ['requested', 'approved'], true))
                                || ($user->role === 'admin' && $status === 'approved'))
                            ? route('admin.invoices.contract-preview.show', [$invoice, 'revision' => $revision]) : null,
                        'decision_url' => $user->role === 'finance' && $status === 'requested'
                            ? route('admin.invoices.contract-preview.decision', $invoice) : null,
                        'revision' => $status === 'requested' && $user->role === 'finance' ? $revision : null,
                    ],
                ],
            ]);
        }

        if (!$request->filled('search') && !empty($invoice->invoice_number)) {
            $request->merge(['search' => $invoice->invoice_number]);
        }

        $viewData = $this->getViewData($request);

        return view('layouts.admin.management-invoice', array_merge(
            $viewData,
            compact('invoice')
        ));
    }

    public function requestContractPreview(Request $request, Invoice $invoice, ManualContractPreviewService $previews)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $this->authorizeLocationId($invoice->transaction?->location_id);
        $previews->change($invoice, $request->user(), 'requested');

        return back()->with('success', 'Pratinjau kontrak diajukan ke Finance.');
    }

    public function decideContractPreview(Request $request, Invoice $invoice, ManualContractPreviewService $previews)
    {
        abort_unless($request->user()->role === 'finance', 403);
        $input = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'revision' => 'required|string|size:64',
            'reason' => 'required_if:decision,rejected|nullable|string|max:500',
        ]);
        $previews->change($invoice, $request->user(), $input['decision'], $input['revision'], $input['reason'] ?? null);

        return back()->with('success', $input['decision'] === 'approved' ? 'Pratinjau kontrak disetujui.' : 'Pengajuan pratinjau kontrak ditolak.');
    }

    public function reviewContractPreview(Request $request, Invoice $invoice, ManualContractPreviewService $previews)
    {
        $actor = $request->user();
        abort_unless($actor->role === 'finance' || ($actor->role === 'admin' && $actor->location_id
            && (int) $actor->location_id === (int) $invoice->transaction?->location_id), 403);
        $allowedStates = $actor->role === 'finance' ? ['requested', 'approved'] : ['approved'];
        $subject = $previews->subject($invoice);
        abort_unless($subject && $request->query('revision') === ($invoice->contract_preview['revision'] ?? null)
            && in_array($previews->status($invoice, $subject), $allowedStates, true), 404);

        return $previews->response($invoice, $subject, watermark: false);
    }

    public function updateRepresentativePosition(Request $request, Invoice $invoice)
    {
        $actor = $request->user();
        abort_unless($actor && in_array($actor->role, ['admin', 'finance'], true), 403);
        $this->authorizeLocationId($invoice->transaction?->location_id);

        $validated = $request->validate([
            'representative_position' => 'nullable|string|max:100',
        ]);

        $position = filled($validated['representative_position'] ?? null)
            ? trim((string) $validated['representative_position'])
            : null;

        DB::transaction(function () use ($invoice, $actor, $position) {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->authorizeLocationId($lockedInvoice->transaction?->location_id);

            $transaction = $lockedInvoice->transaction;
            abort_unless(
                $lockedInvoice->isPending()
                && $transaction
                && $transaction->status === 'pending'
                && in_array($transaction->room_type, ['Virtual Office', 'Private Office'], true),
                422,
                'Jabatan hanya dapat diperbarui untuk invoice Virtual Office atau Private Office yang masih pending.'
            );

            $transaction->representative_position = $position;
            $transaction->saveQuietly();

            $contract = $transaction->contract;
            if ($contract && is_array($contract->po_snapshot)) {
                $snapshot = $contract->po_snapshot;
                $snapshot['party']['representative_position'] = $position;
                $contract->po_snapshot = $snapshot;
                $contract->save();
            }

            if ($transaction->room_type === 'Private Office' && config('private_office.enabled') && $contract) {
                app(\App\Services\PrivateOffice\LeaseService::class)->audit(
                    $contract->id,
                    null,
                    $transaction->id,
                    'party_position_updated',
                    ['representative_position' => $position],
                    $actor->id
                );
            }
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Jabatan penanggung jawab berhasil diperbarui.',
                'representative_position' => $position,
            ]);
        }

        return back()->with('success', 'Jabatan penanggung jawab berhasil diperbarui.');
    }

    /**
     * Perbarui (tambah / ubah / hapus) opsi bundling legalitas langsung pada invoice manual yang masih pending.
     */
    public function updatePendingBundling(Request $request, Invoice $invoice)
    {
        $actor = $request->user();
        abort_unless($actor && in_array($actor->role, ['admin', 'finance', 'superadmin'], true), 403);
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        $action = $request->input('action', 'save');
        abort_unless(in_array($action, ['save', 'remove'], true), 422, 'Aksi bundling tidak valid.');

        $validatedAddon = $action === 'save' ? $this->resolveValidatedAddonInput($request) : null;

        DB::transaction(function () use ($invoice, $actor, $action, $validatedAddon) {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $tx = Transaction::withoutGlobalScopes()->lockForUpdate()->findOrFail($lockedInvoice->transaction_id);
            $this->authorizeLocationId($tx->location_id);

            $eligibility = $this->evaluatePendingBundlingEligibility($lockedInvoice, $actor);
            abort_unless($eligibility['allowed'], 422, $eligibility['reason'] ?? 'Invoice ini tidak dapat diperbarui bundling-nya secara langsung.');

            $oldBundling = (int) round((float) ($tx->bundling_amount ?? 0));
            $baseGross   = max(0, (int) round((float) $tx->gross_amount) - $oldBundling);

            $newBundlingAmount = $action === 'save' ? $validatedAddon['amount'] : 0;
            $newGross          = $baseGross + $newBundlingAmount;
            $usePartner        = $action === 'save' ? $validatedAddon['use_partner'] : false;
            $service           = $action === 'save' ? $validatedAddon['service'] : null;
            $notarisProfile    = $action === 'save' ? $validatedAddon['notaris_profile'] : null;

            $tx->forceFill([
                'bundling_notaris_service_id'  => $service?->id,
                'bundling_amount'              => $newBundlingAmount,
                'bundling_use_notaris_partner' => $usePartner,
                'gross_amount'                 => $newGross,
            ])->saveQuietly();

            // Sinkronkan jadwal Termin 1 dan snapshot jika ini transaksi Private Office bertermin.
            $contract = $tx->contract;
            if ($tx->room_type === 'Private Office' && $contract && $eligibility['installment_id']) {
                DB::table('po_lease_installments')
                    ->where('id', $eligibility['installment_id'])
                    ->update([
                        'amount'     => $newGross,
                        'updated_at' => now(),
                    ]);

                if (is_array($contract->po_snapshot)) {
                    $snapshot = $contract->po_snapshot;
                    if (! empty($snapshot['schedule'][0])) {
                        $snapshot['schedule'][0]['amount'] = $newGross;
                    }
                    $snapshot['bundling_amount'] = $newBundlingAmount;
                    $snapshot['total_amount'] = max(
                        0,
                        (int) ($snapshot['rent_amount'] ?? 0)
                        - (int) ($snapshot['discount_amount'] ?? 0)
                        + (int) ($snapshot['deposit'] ?? 0)
                        + $newBundlingAmount
                    );
                    $snapshot['bundling'] = $service ? [
                        'service_id'          => $service->id,
                        'service_name'        => $service->name,
                        'amount'              => $newBundlingAmount,
                        'use_notaris_partner' => $usePartner,
                        'notaris_profile_id'  => $notarisProfile?->id,
                    ] : null;
                    $contract->forceFill(['po_snapshot' => $snapshot])->save();
                }

                if (config('private_office.enabled')) {
                    app(\App\Services\PrivateOffice\LeaseService::class)->audit(
                        $contract->id,
                        null,
                        $tx->id,
                        $action === 'save' ? 'bundling_updated' : 'bundling_removed',
                        ['bundling_service_id' => $service?->id, 'bundling_amount' => $newBundlingAmount],
                        $actor->id
                    );
                }
            }

            if ($action === 'save' && $usePartner && $service) {
                app(NotarisWorkflowService::class)->syncManualBundlingRequest(
                    $tx->fresh(),
                    $service,
                    $tx->pureRentAmount(),
                    $newBundlingAmount,
                    $notarisProfile,
                    $contract,
                    $tx->notes
                );
            } else {
                app(NotarisWorkflowService::class)->removeUnpaidManualBundlingRequest($tx);
            }
        });

        $message = $action === 'save'
            ? 'Opsi bundling legalitas berhasil diperbarui pada invoice ini.'
            : 'Opsi bundling legalitas berhasil dihapus dari invoice ini.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $invoice->fresh('transaction'),
        ]);
    }

    /**
     * Buat tagihan invoice manual terpisah untuk add-on legalitas dari invoice yang sudah ada
     * (misal invoice sudah settlement atau customer meminta layanan tambahan ke-2).
     */
    public function storeAddonInvoice(Request $request, Invoice $invoice)
    {
        $actor = $request->user();
        abort_unless($actor && in_array($actor->role, ['admin', 'finance', 'superadmin'], true), 403);
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        $addon = $this->resolveValidatedAddonInput($request);
        $notes = $request->validate(['notes' => 'nullable|string|max:500'])['notes'] ?? null;

        $addonInvoice = DB::transaction(function () use ($invoice, $actor, $addon, $notes) {
            $sourceInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $sourceTx = Transaction::withoutGlobalScopes()->lockForUpdate()->findOrFail($sourceInvoice->transaction_id);
            $this->authorizeLocationId($sourceTx->location_id);

            abort_unless(
                in_array($sourceInvoice->status, ['pending', 'settlement'], true),
                422,
                'Tagihan add-on hanya dapat dibuat dari invoice berstatus pending atau settlement.'
            );
            abort_if(
                $sourceTx->room_type === 'Layanan Legalitas',
                422,
                'Tagihan add-on harus dibuat dari invoice layanan utama.'
            );

            // Tautkan ke kontrak induk apabila transaksi sumber adalah kontrak awal, renewal, atau termin PO.
            $linkedContract = $sourceTx->contract
                ?? $sourceTx->renewalAddendum?->contract;

            if (! $linkedContract && \Illuminate\Support\Facades\Schema::hasTable('po_installment_payments') && \Illuminate\Support\Facades\Schema::hasTable('po_lease_installments')) {
                $instContractId = DB::table('po_installment_payments as pip')
                    ->join('po_lease_installments as pli', 'pli.id', '=', 'pip.installment_id')
                    ->where('pip.transaction_id', $sourceTx->id)
                    ->value('pli.contract_id');
                if ($instContractId) {
                    $linkedContract = Contract::find($instContractId);
                }
            }

            $service = $addon['service'];
            $amount  = $addon['amount'];
            $orderId = 'MANUAL-ORDER-' . date('Ymd') . '-' . (string) time() . '-' . strtoupper(Str::random(4));
            $customNote = filled($notes) ? trim((string) $notes) : null;
            $settlementNote = $customNote ?? ('Tagihan add-on legalitas: ' . $service->name);

            $addonTx = new Transaction();
            $addonTx->fill([
                'parent_id'                    => $sourceTx->id,
                'user_id'                      => $sourceTx->user_id,
                'city_id'                      => $sourceTx->city_id,
                'location_id'                  => $sourceTx->location_id,
                'room_id'                      => null,
                'room_type'                    => 'Layanan Legalitas',
                'booking_date'                 => now()->toDateString(),
                'contract_date'                => null,
                'start_time'                   => null,
                'jumlah_orang'                 => 1,
                'paket'                        => null,
                'status_pkp'                   => $sourceTx->status_pkp,
                'nama_lengkap'                 => $sourceTx->nama_lengkap,
                'representative_position'      => $sourceTx->representative_position,
                'company_name'                 => $sourceTx->company_name,
                'entity_type'                  => $sourceTx->entity_type,
                'business_field'               => $sourceTx->business_field,
                'company_address'              => $sourceTx->company_address,
                'phone'                        => $sourceTx->phone,
                'email'                        => $sourceTx->email,
                'nik'                          => $sourceTx->nik,
                'identity_type'                => $sourceTx->identity_type ?? 'ktp',
                'npwp'                         => $sourceTx->npwp,
                'order_id'                     => $orderId,
                'gross_amount'                 => $amount,
                'deposit'                      => 0,
                'bundling_notaris_service_id'  => $service->id,
                'bundling_amount'              => $amount,
                'bundling_use_notaris_partner' => $addon['use_partner'],
                'lunch_total'                  => 0,
                'discount_amount'              => 0,
                'status'                       => 'pending',
                'payment_type'                 => 'manual',
                'expired_at'                   => now()->addHours(Transaction::manualExpiryHours()),
                'notes'                        => $customNote,
                'created_by'                   => $actor->id,
            ]);
            $addonTx->saveQuietly();

            $createdInvoice = Invoice::create([
                'invoice_number'            => Invoice::generateNumber($addonTx),
                'transaction_id'            => $addonTx->id,
                'status'                    => 'pending',
                'settlement_request_status' => 'pending',
                'settlement_requested_by'   => $actor->id,
                'settlement_request_notes'  => $settlementNote,
                'created_by'                => $actor->id,
            ]);

            if ($addon['use_partner']) {
                app(NotarisWorkflowService::class)->createManualBundlingRequest(
                    $addonTx,
                    $service,
                    0,
                    $amount,
                    $addon['notaris_profile'],
                    $linkedContract,
                    $customNote
                );
            }

            return $createdInvoice->load('transaction');
        });

        return response()->json([
            'success' => true,
            'message' => 'Tagihan add-on legalitas terpisah berhasil dibuat: ' . $addonInvoice->invoice_number,
            'data'    => $addonInvoice,
        ], 201);
    }

    /**
     * Validasi input layanan bundling / add-on legalitas secara terpusat.
     *
     * @return array{service: NotarisServiceModel, amount: int, use_partner: bool, notaris_profile: ?NotarisProfile}
     */
    private function resolveValidatedAddonInput(Request $request): array
    {
        $request->validate([
            'bundling_notaris_service_id'  => 'required|integer|exists:notaris_services,id',
            'bundling_amount'              => 'required|numeric|min:1',
            'bundling_use_notaris_partner' => 'nullable|boolean',
            'bundling_notaris_profile_id'  => 'nullable|integer|exists:notaris_profiles,id',
        ]);

        $service = NotarisServiceModel::whereKey($request->integer('bundling_notaris_service_id'))
            ->where('is_active', true)
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('notaris_services', 'show_in_manual_invoice'),
                fn ($q) => $q->where('show_in_manual_invoice', true),
                fn ($q) => $q->where('category', NotarisConstants::CATEGORY_BUNDLING)
            )
            ->first();

        abort_unless($service, 422, 'Paket bundling / add-on legalitas tidak valid atau tidak aktif.');

        $amount = (int) round((float) $request->input('bundling_amount', 0));
        abort_if($amount <= 0, 422, 'Nominal biaya bundling / add-on harus lebih dari 0.');

        $usePartner = filter_var($request->input('bundling_use_notaris_partner', false), FILTER_VALIDATE_BOOLEAN);
        $notarisProfile = null;

        if ($usePartner && $request->filled('bundling_notaris_profile_id')) {
            $notarisProfile = NotarisProfile::whereKey($request->integer('bundling_notaris_profile_id'))
                ->where('status', NotarisConstants::PROFILE_STATUS_APPROVED)
                ->first();

            abort_unless($notarisProfile, 422, 'Akun rekanan notaris tidak valid atau belum berstatus approved.');
        }

        return [
            'service'         => $service,
            'amount'          => $amount,
            'use_partner'     => $usePartner,
            'notaris_profile' => $notarisProfile,
        ];
    }

    /**
     * Evaluasi apakah bundling pada invoice ini boleh langsung dimodifikasi tanpa membuat invoice baru.
     *
     * @return array{allowed: bool, reason: ?string, installment_id: ?int}
     */
    private function evaluatePendingBundlingEligibility(Invoice $invoice, ?User $actor): array
    {
        if (! $actor || ! in_array($actor->role, ['admin', 'finance', 'superadmin'], true)) {
            return ['allowed' => false, 'reason' => 'Anda tidak memiliki izin mengelola bundling.', 'installment_id' => null];
        }

        $tx = $invoice->transaction;
        if (! $invoice->isPending() || ! $tx || $tx->status !== 'pending') {
            return ['allowed' => false, 'reason' => 'Invoice sudah tidak berstatus pending; gunakan Buat Tagihan Add-on Terpisah.', 'installment_id' => null];
        }

        if (! $invoice->isManual() || ! $tx->isManualPayment() || ! empty($tx->snap_token)) {
            return ['allowed' => false, 'reason' => 'Transaksi pembayaran online tidak dapat diubah nominalnya langsung; gunakan Buat Tagihan Add-on Terpisah.', 'installment_id' => null];
        }

        if (! in_array($tx->room_type, ['Virtual Office', 'Private Office'], true)) {
            return ['allowed' => false, 'reason' => 'Bundling langsung hanya berlaku untuk invoice Virtual Office atau Private Office.', 'installment_id' => null];
        }

        $contract = $tx->contract;
        if ($tx->renewalAddendum()->exists() || $contract?->is_renewal) {
            return ['allowed' => false, 'reason' => 'Invoice perpanjangan tidak mendukung bundling langsung; gunakan Buat Tagihan Add-on Terpisah.', 'installment_id' => null];
        }

        $installmentId = null;
        if (
            $tx->room_type === 'Private Office'
            && \Illuminate\Support\Facades\Schema::hasTable('po_installment_payments')
            && \Illuminate\Support\Facades\Schema::hasTable('po_lease_installments')
        ) {
            $inst = DB::table('po_installment_payments as pip')
                ->join('po_lease_installments as pli', 'pli.id', '=', 'pip.installment_id')
                ->where('pip.transaction_id', $tx->id)
                ->select('pli.id', 'pli.position', 'pli.paid_at')
                ->first();

            if ($inst) {
                if ((int) $inst->position !== 1 || $inst->paid_at !== null) {
                    return ['allowed' => false, 'reason' => 'Bundling PO hanya dapat diubah pada Termin 1 yang belum dibayar; gunakan Buat Tagihan Add-on Terpisah.', 'installment_id' => null];
                }
                $installmentId = (int) $inst->id;
            }
        }

        return ['allowed' => true, 'reason' => null, 'installment_id' => $installmentId];
    }

    // =========================================================
    // STORE METHODS
    // =========================================================

    /**
     * Generate invoice dari transaksi yang dipilih di TAB 2 (manual fallback).
     * Digunakan untuk transaksi lama yang belum punya invoice
     * (sebelum Observer aktif atau backfill dijalankan).
     */
    public function store(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|exists:transactions,id',
        ]);

        $transaction = Transaction::findOrFail($request->transaction_id);

        // Otorisasi akses lokasi transaksi
        $this->authorizeLocationId($transaction->location_id);

        if ($transaction->hasInvoice()) {
            return back()->with('error', 'Transaksi ini sudah memiliki invoice.');
        }

        try {
            DB::beginTransaction();

            $invoiceNumber = Invoice::generateNumber($transaction);

            Invoice::create([
                'invoice_number' => $invoiceNumber,
                'transaction_id' => $transaction->id,
                'status'         => $transaction->status,
                'created_by'     => auth()->id(),
            ]);

            DB::commit();

            return redirect()
                ->route('admin.invoices.index')
                ->with('success', 'Invoice berhasil dibuat. Nomor: ' . $invoiceNumber);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat invoice: ' . $e->getMessage());
        }
    }

    /**
     * Simpan invoice manual (buat transaksi baru + invoice sekaligus).
     *
     * PENTING: Menggunakan $transaction->saveQuietly() untuk membuat transaksi
     * TANPA men-trigger TransactionObserver::created(). Ini mencegah double invoice
     * karena invoice dibuat manual di bawah setelah transaksi tersimpan.
     */
    public function storeManual(Request $request)
    {
        // Normalisasi field boolean sebelum validasi agar kompatibel dengan FormData ("true"/"false", "1"/"0")
        if ($request->has('is_renewal')) {
            $request->merge([
                'is_renewal' => filter_var($request->input('is_renewal'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ]);
        }
        if ($request->has('allow_duplicate')) {
            $request->merge([
                'allow_duplicate' => filter_var($request->input('allow_duplicate'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ]);
        }
        if ($request->has('enable_bundling')) {
            $request->merge([
                'enable_bundling' => filter_var($request->input('enable_bundling'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ]);
        }
        if ($request->has('bundling_use_notaris_partner')) {
            $request->merge([
                'bundling_use_notaris_partner' => filter_var($request->input('bundling_use_notaris_partner'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ]);
        }

        try {
            if ($request->input('room_type') === 'Private Office' && in_array($request->input('paket'), ['monthly', 'yearly'], true) && config('private_office.enabled')) {
                if (!$this->canBypassLocation() && $request->filled('location_id')) {
                    $this->authorizeLocationId((int) $request->input('location_id'));
                }
                if ($request->input('paket') !== 'yearly') {
                    $request->merge(['installment_count' => 1]);
                }
                $parent = $request->filled('parent_contract_id') ? Contract::findOrFail($request->integer('parent_contract_id')) : null;
                return app(\App\Http\Controllers\PrivateOfficeLeaseController::class)->store($request, $parent);
            }

            $validated = $request->validate([
                'user_id'             => 'nullable|exists:users,id',
                'nama_lengkap'        => 'required|string|max:255',
                'representative_position' => 'exclude_unless:room_type,Virtual Office|nullable|string|max:100',
                'company_name'        => 'nullable|string|max:255',
                'entity_type'         => 'nullable|string|max:50',
                'business_field'      => 'nullable|string|max:255',
                'phone'               => 'required|string|max:20',
                'email'               => 'required|email|max:255',
                'nik'                 => 'nullable|string|max:50',
                'identity_type'       => 'nullable|in:ktp,sim,passport',
                'npwp'                => 'nullable|string|max:50',
                'city_id'             => 'required|exists:citys,id',
                'location_id'         => 'required|exists:locations,id',
                'room_type'           => 'required|string',
                'room_id'             => 'nullable|exists:rooms,id',
                'booking_date'        => 'required|date',
                'contract_date'       => 'required_if:room_type,Virtual Office|nullable|date',
                'start_time'          => 'nullable',
                'jumlah_orang'        => 'nullable|integer|min:1',
                'paket'               => 'nullable|string',
                'jam'                 => 'nullable|integer|min:1',
                'hari'                => 'nullable|integer|min:1',
                'minggu'              => 'nullable|integer|min:1',
                'bulan'               => 'nullable|integer|min:1',
                'tahun'               => 'nullable|integer|min:1',
                'period_mode'         => 'nullable|in:duration,custom_end_date',
                'custom_end_date'     => 'required_if:period_mode,custom_end_date|nullable|date',
                'service_category_id' => 'nullable|exists:service_categories,id',
                'coffee_break'        => 'nullable|string',
                'status_pkp'          => 'nullable|in:PKP,Non PKP',
                'lunch_option_id'     => 'nullable|exists:lunch_options,id',
                'lunch_quantity'      => 'nullable|integer|min:1',
                'gross_amount'               => 'required|numeric|min:0',
                'deposit'                    => 'nullable|numeric|min:0',
                'status'                     => 'required|in:pending,settlement,expired',
                'notes'                      => 'nullable|string',
                'is_renewal'                 => 'nullable|boolean',
                'parent_contract_id'         => 'nullable|exists:contracts,id',
                'parent_contract_number_ref'   => 'nullable|string|max:100',
                'linking_notes'                => 'nullable|string|max:500',
                'allow_duplicate'              => 'nullable|boolean',
                'enable_bundling'              => 'nullable|boolean',
                'bundling_notaris_service_id'  => 'required_if:enable_bundling,1|nullable|integer|exists:notaris_services,id',
                'bundling_amount'              => 'required_if:enable_bundling,1|nullable|numeric|min:1',
                'bundling_use_notaris_partner' => 'nullable|boolean',
                'bundling_notaris_profile_id'  => 'nullable|integer|exists:notaris_profiles,id',
            ]);

            $enableBundling    = $request->boolean('enable_bundling');
            $useNotarisPartner = $enableBundling && $request->boolean('bundling_use_notaris_partner');
            $bundlingService   = null;
            $notarisProfile    = null;
            $bundlingAmountInput = 0;

            if ($enableBundling) {
                if ($request->room_type !== 'Virtual Office') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Bundling pendirian badan usaha hanya tersedia untuk layanan Virtual Office atau Private Office (kontrak awal bulanan/tahunan).',
                    ], 422);
                }

                if ($request->boolean('is_renewal')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Bundling pendirian badan usaha hanya berlaku untuk kontrak baru, bukan perpanjangan (renewal).',
                    ], 422);
                }

                $bundlingService = NotarisServiceModel::whereKey($request->integer('bundling_notaris_service_id'))
                    ->where('is_active', true)
                    ->when(
                        \Illuminate\Support\Facades\Schema::hasColumn('notaris_services', 'show_in_manual_invoice'),
                        fn ($q) => $q->where('show_in_manual_invoice', true),
                        fn ($q) => $q->where('category', NotarisConstants::CATEGORY_BUNDLING)
                    )
                    ->first();

                if (!$bundlingService) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Paket bundling pendirian badan usaha tidak valid atau tidak aktif.',
                    ], 422);
                }

                $bundlingAmountInput = (int) round((float) $request->input('bundling_amount', 0));
                if ($bundlingAmountInput <= 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nominal biaya bundling pendirian harus lebih dari 0.',
                    ], 422);
                }

                if ($useNotarisPartner && $request->filled('bundling_notaris_profile_id')) {
                    $notarisProfile = NotarisProfile::whereKey($request->integer('bundling_notaris_profile_id'))
                        ->where('status', NotarisConstants::PROFILE_STATUS_APPROVED)
                        ->first();

                    if (!$notarisProfile) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Akun rekanan notaris tidak valid atau belum berstatus approved.',
                        ], 422);
                    }
                }
            }

            // Guard: Pencegahan Duplikasi Kontrak / Invoice untuk Virtual Office (khusus kontrak baru)
            if ($request->room_type === 'Virtual Office' && !$request->boolean('is_renewal') && !$request->boolean('allow_duplicate')) {
                if (class_exists(ContractPdfParserService::class)) {
                    $parser = app(ContractPdfParserService::class);
                    $duplicate = $parser->detectDuplicateContract([
                        'contract_number' => $request->contract_number ?? null,
                        'nik'             => $request->nik,
                        'company_name'    => $request->company_name,
                        'start_date'      => $request->booking_date,
                        'contract_date'   => $request->contract_date ?? $request->booking_date,
                    ]);

                    if ($duplicate) {
                        $refDoc = ($duplicate['contract_number'] && $duplicate['contract_number'] !== '-')
                            ? $duplicate['contract_number']
                            : ($duplicate['invoice_number'] ?? 'ID #' . ($duplicate['contract_id'] ?? $duplicate['id'] ?? ''));

                        return response()->json([
                            'success'   => false,
                            'message'   => 'Peringatan Duplikat: ' . $duplicate['match_reason'] . ' (' . $refDoc . '). Centang persetujuan "Tetap buat invoice duplikat" jika Anda yakin ingin melanjutkan.',
                            'duplicate' => $duplicate,
                        ], 422);
                    }
                }
            }

            // Validasi otorisasi lokasi bagi admin cabang (superadmin & finance bypass)
            if (!$this->canBypassLocation()) {
                $this->authorizeLocationId($validated['location_id']);
                if (!empty($validated['room_id'])) {
                    $room = Room::find($validated['room_id']);
                    if ($room) {
                        $this->authorizeLocationId($room->location_id);
                    }
                }
            }

            $periodMode = $request->input('period_mode') === 'custom_end_date' ? 'custom_end_date' : 'duration';
            $voCustomEndDate = null;
            if ($periodMode === 'custom_end_date' || $request->filled('custom_end_date')) {
                if ($request->room_type !== 'Virtual Office' || !in_array($request->paket, ['monthly', 'yearly'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'custom_end_date' => 'Mode custom tanggal berakhir pada alur ini hanya berlaku untuk Virtual Office (Bulanan/Tahunan).',
                    ]);
                }
                $voStartBase = Carbon::parse($request->contract_date ?? $request->booking_date)->toDateString();
                [, $voCustomEndDate, $voCustomMonths] = app(\App\Services\PrivateOffice\LeasePeriodService::class)
                    ->resolveCustomEndDate($voStartBase, (string) $request->input('custom_end_date'), 'VO');
            }

            DB::beginTransaction();

            $orderId = $this->generateManualOrderId();

            // Guard: Khusus Virtual Office, status dipaksa pending (wajib approval finance untuk terbit kontrak)
            $status = $request->status;
            if ($request->room_type === 'Virtual Office' && $status === 'settlement') {
                $status = 'pending';
            }

            // Normalisasi email & soft-link user terverifikasi (case-insensitive + trim) untuk mencegah pre-hijacking
            $normalizedEmail = $request->filled('email') ? strtolower(trim((string) $request->email)) : null;
            $userId = $request->user_id;
            if (!$userId && $normalizedEmail) {
                $userId = User::whereNotNull('email_verified_at')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
                    ->value('id');
            }

            // gross_amount disimpan SUDAH termasuk deposit & biaya bundling (samakan dengan alur online).
            // Field "Total Sewa" di form = biaya sewa murni (belum termasuk deposit & bundling).
            $depositInput      = (int) round($request->deposit ?? 0);
            $totalSewaInput    = (int) round($request->gross_amount);
            $grossAmountStored = $totalSewaInput + $depositInput + $bundlingAmountInput;

            // =========================================================
            // Normalisasi durasi berdasarkan paket yang dipilih
            // Mencegah nilai durasi ganda yang bisa mengacaukan kalkulasi status ruangan
            // =========================================================
            $jam    = ($request->paket === 'hourly' && $request->filled('jam')) ? (int) $request->jam : null;
            $hari   = ($request->paket === 'daily' && $request->filled('hari')) ? (int) $request->hari : null;
            $minggu = ($request->paket === 'weekly' && $request->filled('minggu')) ? (int) $request->minggu : null;
            $bulan  = ($request->paket === 'monthly' && $request->filled('bulan')) ? (int) $request->bulan : null;
            $tahun  = ($request->paket === 'yearly' && $request->filled('tahun')) ? (int) $request->tahun : null;

            if ($voCustomEndDate !== null) {
                $jam = $hari = $minggu = $tahun = null;
                $bulan = isset($voCustomMonths) && $voCustomMonths > 0 ? (int) $voCustomMonths : null;
            } elseif (!$request->filled('paket')) {
                $jam    = $request->filled('jam') ? (int) $request->jam : null;
                $hari   = $request->filled('hari') ? (int) $request->hari : null;
                $minggu = $request->filled('minggu') ? (int) $request->minggu : null;
                $bulan  = $request->filled('bulan') ? (int) $request->bulan : null;
                $tahun  = $request->filled('tahun') ? (int) $request->tahun : null;
            }

            // =========================================================
            // FIX: Gunakan new + fill + saveQuietly() untuk BYPASS Observer
            // Transaction::create() akan trigger TransactionObserver::created()
            // yang akan auto-buat invoice — lalu kita buat invoice lagi di bawah
            // = DUPLIKAT. saveQuietly() mencegah semua event model dijalankan.
            // =========================================================
            $transaction = new Transaction();
            $transaction->fill([
                'user_id'             => $userId,
                'city_id'             => $request->city_id,
                'location_id'         => $request->location_id,
                'room_id'             => $request->room_id,
                'room_type'           => $request->room_type,
                'booking_date'        => $request->booking_date,
                'contract_date'       => $request->contract_date ?? ($request->room_type === 'Virtual Office' ? $request->booking_date : null),
                'start_time'          => $request->start_time,
                'jumlah_orang'        => $request->jumlah_orang ?? 1,
                'paket'               => $request->paket,
                'jam'                 => $jam,
                'hari'                => $hari,
                'minggu'              => $minggu,
                'bulan'               => $bulan,
                'tahun'               => $tahun,
                'service_category_id' => $request->service_category_id,
                'coffee_break'        => $request->coffee_break,
                'status_pkp'          => $request->status_pkp,
                'nama_lengkap'        => $request->nama_lengkap,
                'company_name'        => $request->company_name,
                'entity_type'         => $request->entity_type,
                'business_field'      => $request->business_field,
                'phone'               => $request->phone,
                'email'               => $normalizedEmail ?? $request->email,
                'nik'                 => $request->nik,
                'identity_type'       => $request->identity_type ?? 'ktp',
                'npwp'                => $request->npwp,
                'order_id'            => $orderId,
                'gross_amount'                 => $grossAmountStored,
                'deposit'                      => $depositInput,
                'bundling_notaris_service_id'  => $enableBundling ? $bundlingService->id : null,
                'bundling_amount'              => $bundlingAmountInput,
                'bundling_use_notaris_partner' => $useNotarisPartner,
                'lunch_total'                  => 0,
                'status'              => $status,
                'payment_type'        => 'manual',
                'expired_at'          => $status === 'pending' ? now()->addHours(Transaction::manualExpiryHours()) : null,
                'notes'               => $request->notes,
                'created_by'          => auth()->id(),
            ]);

            if ($voCustomEndDate !== null) {
                $transaction->custom_end_date = $voCustomEndDate;
            }

            if (filled($validated['representative_position'] ?? null)) {
                $transaction->representative_position = $validated['representative_position'];
            }

            // saveQuietly() = simpan tanpa trigger Observer (tidak ada auto-invoice)
            $transaction->saveQuietly();

            // Handle lunch option
            if ($request->filled('lunch_option_id') && $request->filled('lunch_quantity')) {
                $lunchOption = LunchOption::find($request->lunch_option_id);
                if ($lunchOption) {
                    $transaction->lunches()->create([
                        'lunch_option_id' => $lunchOption->id,
                        'quantity'        => $request->lunch_quantity,
                        'unit_price'      => $lunchOption->price,
                    ]);

                    $transaction->updateQuietly([
                        'lunch_total' => $lunchOption->price * $request->lunch_quantity,
                    ]);
                }
            }

            // Buat invoice manual (satu-satunya invoice untuk transaksi ini)
            $invoiceNumber = Invoice::generateNumber($transaction);

            $isPending = ($transaction->status === 'pending');

            $invoice = Invoice::create([
                'invoice_number'            => $invoiceNumber,
                'transaction_id'            => $transaction->id,
                'status'                    => $transaction->status,
                'settlement_request_status' => $isPending ? 'pending' : null,
                'settlement_requested_by'   => $isPending ? auth()->id() : null,
                'settlement_request_notes'  => $isPending ? ($request->notes ?: 'Invoice manual ' . $transaction->room_type . ' dibuat, menunggu approval finance') : null,
                'created_by'                => auth()->id(),
            ]);

            // Khusus Virtual Office: Inisialisasi entitas Contract (status draft)
            // agar data perpanjangan (is_renewal, parent_contract_id, ref) tersimpan dengan aman
            if ($transaction->room_type === 'Virtual Office') {
                $isRenewal    = filter_var($request->is_renewal, FILTER_VALIDATE_BOOLEAN);
                $contractDate = $transaction->contract_date ? Carbon::parse($transaction->contract_date) : now();
                $startDate    = $contractDate->copy();
                $bulan        = $transaction->bulan ?? 12;
                $tahun        = $transaction->tahun ?? null;
                $endDate      = $voCustomEndDate
                    ?? ($tahun
                        ? $startDate->copy()->addYears($tahun)->subDay()->toDateString()
                        : $startDate->copy()->addMonths($bulan)->subDay()->toDateString());

                $contractPayload = [
                    'transaction_id' => $transaction->id,
                    'invoice_id'     => $invoice->id,
                    'type'           => 'Virtual Office',
                    'status'         => 'draft',
                    'payment_scheme' => $transaction->paket === 'monthly' ? 'monthly' : 'full',
                    'contract_date'  => $contractDate->toDateString(),
                    'start_date'     => $startDate->toDateString(),
                    'end_date'       => $endDate,
                    'created_by'     => auth()->id(),
                ];

                if (\Illuminate\Support\Facades\Schema::hasColumn('contracts', 'is_renewal')) {
                    $contractPayload['is_renewal'] = $isRenewal;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('contracts', 'parent_contract_id')) {
                    $contractPayload['parent_contract_id'] = $isRenewal ? $request->parent_contract_id : null;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('contracts', 'parent_contract_number_ref')) {
                    $contractPayload['parent_contract_number_ref'] = $isRenewal ? $request->parent_contract_number_ref : null;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('contracts', 'linking_notes')) {
                    $contractPayload['linking_notes'] = $request->linking_notes;
                }

                $voContract = Contract::create($contractPayload);

                if ($enableBundling && $useNotarisPartner && $bundlingService) {
                    app(NotarisWorkflowService::class)->createManualBundlingRequest(
                        $transaction,
                        $bundlingService,
                        $totalSewaInput,
                        $bundlingAmountInput,
                        $notarisProfile,
                        $voContract,
                        $request->notes
                    );
                }
            }

            DB::commit();

            $invoice->load('transaction');

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Invoice manual berhasil dibuat. Nomor: ' . $invoiceNumber,
                    'data'    => $invoice,
                ], 200);
            }

            return redirect()
                ->route('admin.invoices.index')
                ->with('success', 'Invoice manual berhasil dibuat. Nomor: ' . $invoiceNumber);

        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors'  => $e->errors(),
                ], 422);
            }
            throw $e;

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();

            \Log::warning('Otorisasi gagal saat membuat invoice manual: ' . $e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Akses ditolak ke lokasi ini',
                ], $e->getStatusCode());
            }

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {
            DB::rollBack();

            \Log::error('Gagal membuat invoice manual.', [
                'exception' => $e::class,
                'code' => $e->getCode(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
            ]);

            $message = 'Invoice gagal dibuat. Coba lagi atau hubungi administrator jika masalah berlanjut.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', $message);
        }
    }

    // =========================================================
    // PDF & WHATSAPP
    // =========================================================

    /**
     * Download invoice sebagai PDF.
     * $invoice di-pass ke view agar pdf.blade.php bisa menampilkan
     * invoice_number langsung tanpa fallback ke order_id.
     */
    public function downloadPdf(Invoice $invoice)
    {
        $invoice->load([
            'transaction.location',
            'transaction.city',
            'transaction.serviceCategory',
            'transaction.room',
            'transaction.lunches.lunchOption',
            'transaction.renewalAddendum',
            'transaction.bundlingNotarisService',
            'transaction.parentTransaction.invoice',
        ]);

        // ✅ Cegah download invoice lokasi lain via tebak ID (IDOR)
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        $transaction = $invoice->transaction;

        // ========== BACKGROUND INVOICE ==========
        $backgroundPath = base_path('public/assets/Invoice Virtual Office Mentahan.png');

        if (!File::exists($backgroundPath)) {
            $backgroundPath = public_path('assets/Invoice Virtual Office Mentahan.png');
        }

        $backgroundImage = null;
        if (File::exists($backgroundPath)) {
            try {
                $imageData       = File::get($backgroundPath);
                $backgroundImage = 'data:image/png;base64,' . base64_encode($imageData);
            } catch (\Exception $e) {
                \Log::error('Failed to load invoice background: ' . $e->getMessage());
            }
        }

        // ========== TTD SIGNATURE ==========
        $ttdPath = base_path('public/assets/TTD PAK MEGA.jpeg');

        if (!File::exists($ttdPath)) {
            $ttdPath = base_path('public/assets/ttd_pak_mega.jpeg');
        }

        if (!File::exists($ttdPath)) {
            $ttdPath = public_path('assets/TTD PAK MEGA.jpeg');
        }

        if (!File::exists($ttdPath)) {
            $ttdPath = public_path('assets/ttd_pak_mega.jpeg');
        }

        $ttdImage = null;
        if (File::exists($ttdPath)) {
            try {
                $imageData = File::get($ttdPath);
                $ttdImage  = 'data:image/jpeg;base64,' . base64_encode($imageData);
            } catch (\Exception $e) {
                \Log::error('Failed to load TTD image: ' . $e->getMessage());
            }
        }

        // ========== GENERATE PDF ==========
        $pdf = Pdf::loadView('layouts.invoices.pdf', [
            'invoice'         => $invoice,        // ← invoice_number tersedia di sini
            'transaction'     => $transaction,
            'backgroundImage' => $backgroundImage,
            'hasBackground'   => !empty($backgroundImage),
            'ttdImage'        => $ttdImage,
            'hasTTD'          => !empty($ttdImage),
        ])->setPaper('A4', 'portrait');

        $filename = 'invoice-' . str_replace(['/', '\\', ' '], '-', $invoice->invoice_number) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Kirim invoice via WhatsApp.
     */
    public function sendWhatsApp(Invoice $invoice)
    {
        $invoice->load('transaction');

        // ✅ Cegah akses invoice lokasi lain via tebak ID (IDOR)
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        $phone = $invoice->transaction->phone ?? null;

        if (!$phone) {
            return back()->with('error', 'Nomor telepon tidak ditemukan.');
        }

        $phone  = $this->formatPhoneNumber($phone);
        $pdfUrl = route('admin.invoices.pdf', $invoice);

        $message  = "Halo {$invoice->transaction->nama_lengkap},\n\n";
        $message .= "Berikut adalah invoice untuk transaksi Anda:\n";
        $message .= "Nomor Invoice: {$invoice->invoice_number}\n";
        $message .= "Total: Rp " . number_format($invoice->transaction->gross_amount, 0, ',', '.') . "\n";
        $message .= "Status: " . strtoupper($invoice->status) . "\n\n";
        $message .= "Download invoice: {$pdfUrl}\n\n";
        $message .= "Terima kasih.";

        return redirect()->away("https://wa.me/{$phone}?text=" . urlencode($message));
    }

    // =========================================================
    // STATUS MANAGEMENT
    // =========================================================

    public function updateStatus(Request $request, Invoice $invoice)
    {
        // ✅ Cegah ubah status invoice lokasi lain via tebak ID (IDOR)
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        $request->validate([
            'status' => 'required|in:pending,settlement,expired',
        ]);

        // Kunci invoice non-MANUAL agar tidak bisa diubah manual
        if (!$invoice->isManual()) {
            return back()->with('error', 'Status invoice otomatis non-manual tidak dapat diubah secara manual.');
        }

        // Untuk invoice MANUAL, batasi perubahan status ke settlement untuk non-finance
        if ($request->status === 'settlement') {
            if (auth()->user()->role !== 'finance') {
                return back()->with('error', 'Perubahan status ke Settlement untuk invoice MANUAL harus melalui pengajuan approval ke finance.');
            }
        }

        DB::beginTransaction();
        try {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($request->status === 'settlement' && $invoice->contract_preview) {
                DB::rollBack();
                return back()->with('error', 'Gunakan Persetujuan Settlement untuk invoice yang memakai pratinjau kontrak.');
            }

            $invoice->update(['status' => $request->status]);

            if ($invoice->transaction) {
                $invoice->transaction->update(['status' => $request->status]);
            }

            DB::commit();
            return back()->with('success', 'Status invoice berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Gagal memperbarui status invoice: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat memperbarui status.');
        }
    }

    /**
     * Mengajukan perubahan status dari pending ke settlement (oleh Admin)
     */
    public function requestSettlement(Request $request, Invoice $invoice)
    {
        // ✅ Cegah pengajuan settlement invoice lokasi lain via tebak ID (IDOR)
        $this->authorizeLocationId(optional($invoice->transaction)->location_id);

        if ($invoice->status !== 'pending' || !$invoice->isManual()) {
            return back()->with('error', 'Hanya invoice MANUAL dengan status pending yang dapat diajukan settlement.');
        }

        $request->validate([
            'notes' => 'nullable|string|max:500',
            'payment_proof' => 'nullable|file|image|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        return DB::transaction(function () use ($request, $invoice) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->authorizeLocationId($invoice->transaction?->location_id);
            if (! $invoice->isPending() || ! $invoice->isManual()) {
                return back()->with('error', 'Hanya invoice MANUAL dengan status pending yang dapat diajukan settlement.');
            }

            $state = $invoice->contract_preview;
            if ($state) {
                $actor = $request->user();
                abort_unless($actor->role === 'admin' && $actor->location_id
                    && (int) $actor->location_id === (int) $invoice->transaction?->location_id, 403);
                $previews = app(ManualContractPreviewService::class);
                if (! $previews->canRequestSettlement($invoice)) {
                    return back()->with('error', 'Finance harus menyetujui pratinjau kontrak sebelum settlement dapat diajukan.');
                }
                if ($previews->activeSettlementRequestId($invoice) !== null) {
                    return back()->with('error', 'Pengajuan settlement ini sudah menunggu persetujuan Finance.');
                }
                $state['settlement_revision'] = $state['revision'];
                $state['settlement_request_id'] = Str::random(64);
                $invoice->contract_preview = $state;
            }

            $proofPath = $request->file('payment_proof')?->store('payment_proofs', 'public');
            $invoice->update([
                'settlement_request_status' => 'pending',
                'settlement_requested_by' => $request->user()->id,
                'settlement_request_notes' => $request->notes,
                'settlement_payment_proof' => $proofPath,
                'settlement_rejection_reason' => null,
                'settlement_processed_by' => null,
            ]);

            return back()->with('success', 'Pengajuan settlement berhasil dikirim ke finance.');
        });
    }

    /**
     * Index halaman approval (diarahkan ke tab approval pada index utama)
     */
    public function approvalIndex(Request $request)
    {
        if (auth()->user()->role !== 'finance') {
            abort(403, 'Forbidden. Finance role required.');
        }

        return redirect()->route('admin.invoices.index', ['tab' => 'approvals']);
    }

    /**
     * Menyetujui pengajuan settlement (oleh Finance)
     */
    public function approveSettlement(Request $request, Invoice $invoice)
    {
        if ($invoice->transaction && app(\App\Services\PrivateOffice\LeaseService::class)->handles($invoice->transaction)) {
            return app(\App\Http\Controllers\PrivateOfficeLeaseController::class)->confirmPayment($request, $invoice->transaction);
        }
        if (auth()->user()->role !== 'finance') {
            return back()->with('error', 'Hanya role finance yang dapat menyetujui pengajuan settlement.');
        }

        DB::beginTransaction();
        try {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status === 'settlement' || ! app(ManualContractPreviewService::class)
                ->permitsSettlementDecision($invoice, $request->string('settlement_request_id')->toString())) {
                DB::rollBack();
                return back()->with('error', $invoice->status === 'settlement'
                    ? 'Invoice ini sudah settlement.'
                    : 'Buka pengajuan settlement baru yang terkait dengan pratinjau yang telah disetujui.');
            }

            $invoice->update([
                'status'                    => 'settlement',
                'settlement_request_status' => 'approved',
                'settlement_processed_by'   => auth()->id(),
            ]);

            if ($invoice->transaction) {
                $txUpdate = ['status' => 'settlement'];
                if ($invoice->transaction->user_id === null && !empty($invoice->transaction->email)) {
                    $normalizedTxEmail = strtolower(trim((string) $invoice->transaction->email));
                    $matchedVerifiedUserId = User::whereNotNull('email_verified_at')
                        ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedTxEmail])
                        ->value('id');
                    if ($matchedVerifiedUserId) {
                        $txUpdate['user_id'] = $matchedVerifiedUserId;
                    }
                }
                $invoice->transaction->update($txUpdate);
                $freshTx = $invoice->transaction->fresh();
                app(NotarisWorkflowService::class)->activateManualBundlingForTransaction(
                    $freshTx,
                    $freshTx->contract,
                    auth()->id()
                );
            }

            DB::commit();

            // Jika transaksi Private Office bulanan/tahunan (legacy atau non-installment) disetujui settlement,
            // otomatis terbitkan kontrak PO & alokasi unit jika belum memiliki kontrak.
            if ($invoice->transaction
                && $invoice->transaction->room_type === 'Private Office'
                && in_array($invoice->transaction->paket, ['monthly', 'yearly'], true)
                && config('private_office.enabled')
                && !$invoice->transaction->contract()->exists()
            ) {
                try {
                    app(\App\Services\PrivateOffice\LeaseService::class)
                        ->issueFromTransaction($invoice->transaction->fresh(), auth()->user());
                } catch (\Throwable $poErr) {
                    \Log::warning('[InvoiceController@approveSettlement] Auto-issue PO contract gagal: ' . $poErr->getMessage());
                }
            }

            // Parity dengan online flow: Generate Invoice PDF & Kirim notifikasi WA
            if ($invoice->transaction) {
                try {
                    $transaction = $invoice->transaction->fresh()->loadMissing([
                        'location',
                        'city',
                        'serviceCategory',
                        'room',
                        'lunches.lunchOption',
                        'invoice',
                    ]);

                    $pdfService = app(\App\Services\InvoicePdfService::class);
                    $pdfUrl = $pdfService->generateAndStore($transaction);

                    if (!empty($transaction->phone)) {
                        app(\App\Services\BalesOtomatisService::class)->sendInvoice($transaction, $invoice, $pdfUrl);
                    }
                } catch (\Throwable $e) {
                    \Log::error('[InvoiceController@approveSettlement] Gagal generate PDF atau kirim WA: ' . $e->getMessage(), [
                        'invoice_id'     => $invoice->id,
                        'transaction_id' => $invoice->transaction_id,
                        'trace'          => $e->getTraceAsString(),
                    ]);
                }
            }

            return back()->with('success', 'Pengajuan settlement berhasil disetujui.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to approve settlement: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyetujui pengajuan.');
        }
    }

    /**
     * Menolak pengajuan settlement (oleh Finance)
     */
    public function rejectSettlement(Request $request, Invoice $invoice)
    {
        if (auth()->user()->role !== 'finance') {
            return back()->with('error', 'Hanya role finance yang dapat menolak pengajuan settlement.');
        }

        if ($invoice->settlement_request_status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->settlement_request_status !== 'pending' || ! app(ManualContractPreviewService::class)
                ->permitsSettlementDecision($invoice, $request->string('settlement_request_id')->toString())) {
                DB::rollBack();
                return back()->with('error', 'Pengajuan settlement sudah berubah. Muat ulang halaman.');
            }

            $invoice->update([
                'settlement_request_status' => 'rejected',
                'settlement_processed_by' => auth()->id(),
                'settlement_rejection_reason' => $request->rejection_reason,
            ]);

            DB::commit();
            return back()->with('success', 'Pengajuan settlement berhasil ditolak.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to reject settlement: ' . $e->getMessage());
            return back()->with('error', 'Gagal menolak pengajuan.');
        }
    }

    public function syncStatus(Invoice $invoice)
    {
        $invoice->load('transaction');

        if (!$invoice->transaction) {
            return back()->with('error', 'Transaksi tidak ditemukan.');
        }

        // ✅ Cegah sync invoice lokasi lain via tebak ID (IDOR)
        $this->authorizeLocationId($invoice->transaction->location_id);

        $transactionStatus = $invoice->transaction->status;

        if ($invoice->status === $transactionStatus) {
            return back()->with('info', 'Status invoice sudah sesuai dengan transaksi.');
        }

        $invoice->update(['status' => $transactionStatus]);

        return back()->with('success', 'Status invoice berhasil disinkronkan dengan transaksi.');
    }
}
