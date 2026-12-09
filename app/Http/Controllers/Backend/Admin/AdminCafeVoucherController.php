<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Http\Controllers\Controller;
use App\Models\CafeVoucherClaim;
use App\Models\CafeVoucherRule;
use App\Models\Location;
use App\Models\LunchOption;
use App\Models\RoomType;
use App\Models\ServiceCategory;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserCafeVoucher;
use App\Services\CafeInventoryService;
use App\Services\CafeVoucherService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminCafeVoucherController extends Controller
{
    use ScopesByLocation;

    public function __construct(
        protected CafeVoucherService $voucherService,
        protected CafeInventoryService $inventoryService
    ) {}

    /**
     * Hanya Finance (dan Superadmin) yang boleh kelola paket voucher & tambah manual.
     */
    protected function canManageVoucherRules(): bool
    {
        $user = Auth::user();

        return $user && (in_array($user->role, ['finance', 'superadmin'], true) || $this->isSuperadminSubstitute());
    }

    protected function denyIfCannotManage()
    {
        if (!$this->canManageVoucherRules()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Finance yang dapat mengelola paket atau memberikan voucher manual.',
            ], 403);
        }

        return null;
    }

    /**
     * Scope query UserCafeVoucher ke cabang admin yang login.
     */
    protected function scopeVoucherByLocation($query)
    {
        if ($this->canBypassLocation()) {
            return $query;
        }

        $locId = optional(Auth::user())->location_id;
        if (!$locId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($outer) use ($locId) {
            $outer->whereHas('transaction', function ($tx) use ($locId) {
                $tx->withoutGlobalScopes()->where('location_id', $locId);
            })->orWhere(function ($manual) use ($locId) {
                $manual->whereNull('transaction_id')
                    ->whereHas('user', function ($u) use ($locId) {
                        $u->where('location_id', $locId)
                            ->orWhereHas('transactions', function ($utx) use ($locId) {
                                $utx->withoutGlobalScopes()->where('location_id', $locId);
                            });
                    });
            });
        });
    }

    protected function userBelongsToBranch(int $userId, int $locationId): bool
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        if ((int) $user->location_id === $locationId) {
            return true;
        }

        return Transaction::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->where('location_id', $locationId)
            ->exists();
    }

    /**
     * Apakah admin cabang ini merupakan cabang outlet klaim voucher (MERR).
     */
    protected function isClaimAdminBranch(): bool
    {
        $adminLocId = optional(Auth::user())->location_id;
        if (!$adminLocId) {
            return false;
        }

        $loc = Location::withoutGlobalScopes()->where('id', $adminLocId)->where('is_active', true)->first();
        if (!$loc) {
            return false;
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('locations', 'cafe_voucher_claim_enabled')) {
            return (bool) $loc->cafe_voucher_claim_enabled;
        }

        return stripos((string) $loc->name, 'merr') !== false;
    }

    protected function canProcessVoucherClaim(): bool
    {
        return $this->canBypassLocation() || $this->isClaimAdminBranch();
    }

    protected function authorizeVoucherAccess(UserCafeVoucher $voucher): void
    {
        if ($this->canProcessVoucherClaim()) {
            return;
        }

        $adminLoc = optional(Auth::user())->location_id;
        abort_if(!$adminLoc, 403, 'Akun admin tidak memiliki cabang.');

        if ($voucher->transaction_id) {
            $tx = $voucher->relationLoaded('transaction')
                ? $voucher->transaction
                : \App\Models\Transaction::withoutGlobalScopes()->find($voucher->transaction_id);

            abort_if(!$tx || (int) $tx->location_id !== (int) $adminLoc, 403, 'Voucher berada di luar cabang Anda.');
            return;
        }

        abort_if(!$this->userBelongsToBranch((int) $voucher->user_id, (int) $adminLoc), 403, 'Customer berada di luar cabang Anda.');
    }

    /**
     * GET /admin/cafe-vouchers
     * Halaman UI Manajemen Klaim Voucher Minuman Cafe.
     */
    public function page()
    {
        $isBypass = $this->canBypassLocation();
        $user = Auth::user();
        $claimLocation = $this->voucherService->voucherClaimLocation();

        $locations = $isBypass
            ? Location::withoutGlobalScopes()->where('is_active', true)->orderBy('name')->get()
            : ($user->location_id
                ? Location::withoutGlobalScopes()->where('id', $user->location_id)->where('is_active', true)->get()
                : collect());

        $claimLocations = $locations->filter(function (Location $loc) {
            return \Illuminate\Support\Facades\Schema::hasColumn('locations', 'cafe_voucher_claim_enabled')
                ? (bool) $loc->cafe_voucher_claim_enabled
                : (stripos((string) $loc->name, 'merr') !== false);
        })->values();

        if ($claimLocations->isEmpty() && $claimLocation) {
            $claimLocations = collect([$claimLocation]);
        }

        $serviceCategories = ServiceCategory::orderBy('name')->get(['id', 'name']);
        $drinkMenus = LunchOption::withoutGlobalScopes()
            ->whereRaw('LOWER(category) = ?', ['minuman'])
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'location_id']);

        $roomTypes = RoomType::whereIn('name', [
            'Virtual Office',
            'Private Office',
            'Coworking Space',
            'Sharing Room',
        ])->orderBy('name')->pluck('name');

        return view('layouts.admin.cafe-vouchers', [
            'canManage' => $this->canManageVoucherRules(),
            'canProcessClaim' => $this->canProcessVoucherClaim(),
            'isFinanceOrSuper' => $isBypass,
            'locations' => $locations,
            'claimLocations' => $claimLocations,
            'claimLocation' => $claimLocation,
            'monthlyPool' => $this->voucherService->monthlyPoolSummary($claimLocation),
            'serviceCategories' => $serviceCategories,
            'drinkMenus' => $drinkMenus,
            'roomTypes' => $roomTypes,
            'adminLocationId' => $user->location_id,
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/monthly-limit (Finance / Superadmin only)
     */
    public function updateMonthlyLimit(Request $request)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $validated = $request->validate([
            'location_id' => 'nullable|exists:locations,id',
            'cafe_voucher_claim_enabled' => 'sometimes|boolean',
            'cafe_monthly_voucher_cup_limit' => 'nullable|integer|min:0|max:100000',
            'cafe_monthly_voucher_amount_limit' => 'nullable|integer|min:0|max:1000000000',
        ]);

        $loc = !empty($validated['location_id'])
            ? Location::withoutGlobalScopes()->findOrFail($validated['location_id'])
            : ($this->voucherService->voucherClaimLocation()
                ?? Location::withoutGlobalScopes()->where('is_active', true)->orderBy('id')->firstOrFail());

        $loc->cafe_monthly_voucher_cup_limit = array_key_exists('cafe_monthly_voucher_cup_limit', $validated) && $validated['cafe_monthly_voucher_cup_limit'] !== null
            ? (int) $validated['cafe_monthly_voucher_cup_limit']
            : null;
        $loc->cafe_monthly_voucher_amount_limit = array_key_exists('cafe_monthly_voucher_amount_limit', $validated) && $validated['cafe_monthly_voucher_amount_limit'] !== null
            ? (int) $validated['cafe_monthly_voucher_amount_limit']
            : null;
        if (array_key_exists('cafe_voucher_claim_enabled', $validated)) {
            $loc->cafe_voucher_claim_enabled = (bool) $validated['cafe_voucher_claim_enabled'];
        }
        $loc->save();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan kuota terbuka bulanan berhasil diperbarui.',
            'monthly_pool' => $this->voucherService->monthlyPoolSummary($loc->fresh()),
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/sync-active-tenants (Finance / Superadmin only)
     */
    public function syncActiveTenants()
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $result = $this->voucherService->syncActiveTenants();

        return response()->json([
            'success' => true,
            'message' => "Sinkronisasi selesai: {$result['created_count']} voucher baru diterbitkan dari {$result['checked_count']} transaksi sewa aktif.",
            'data' => $result,
        ]);
    }

    /**
     * GET /admin/cafe-vouchers/rules
     */
    public function rulesIndex()
    {
        $rules = CafeVoucherRule::with(['creator:id,name', 'serviceCategory:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('room_type_trigger')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rules,
            'can_manage' => $this->canManageVoucherRules(),
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/rules (Finance / Superadmin only)
     */
    public function storeRule(Request $request)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $validated = $this->validateRuleRequest($request);
        $validated['created_by'] = Auth::id();
        $validated['min_gross_amount'] = $validated['min_gross_amount'] ?? 0;
        $validated['valid_days'] = $validated['valid_days'] ?? 30;
        $validated['quota_value'] = $validated['voucher_type'] === 'one_time'
            ? (int) ($validated['quota_value'] ?? 1)
            : (int) (($validated['monthly_quota_value'] ?? 1) * ($validated['duration_months'] ?? 12));

        $rule = CafeVoucherRule::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Paket voucher minuman berhasil ditambahkan.',
            'data' => $rule->load(['creator:id,name', 'serviceCategory:id,name']),
        ], 201);
    }

    /**
     * PUT /admin/cafe-vouchers/rules/{id} (Finance / Superadmin only)
     */
    public function updateRule(Request $request, $id)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $rule = CafeVoucherRule::findOrFail($id);
        $validated = $this->validateRuleRequest($request, true);

        if (($validated['voucher_type'] ?? $rule->voucher_type) === 'monthly') {
            $mq = (int) ($validated['monthly_quota_value'] ?? $rule->monthly_quota_value ?? 1);
            $dm = (int) ($validated['duration_months'] ?? $rule->duration_months ?? 12);
            $validated['quota_value'] = $mq * $dm;
        }

        $rule->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Paket voucher minuman berhasil diperbarui.',
            'data' => $rule->fresh(['creator:id,name', 'serviceCategory:id,name']),
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/rules/{id}/toggle (Finance / Superadmin only)
     */
    public function toggleRule($id)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $rule = CafeVoucherRule::findOrFail($id);
        $rule->is_active = !$rule->is_active;
        $rule->save();

        return response()->json([
            'success' => true,
            'message' => $rule->is_active ? 'Paket voucher diaktifkan.' : 'Paket voucher dinonaktifkan.',
            'data' => $rule,
        ]);
    }

    /**
     * DELETE /admin/cafe-vouchers/rules/{id} (Finance / Superadmin only)
     */
    public function destroyRule($id)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $rule = CafeVoucherRule::findOrFail($id);
        $rule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Paket voucher minuman berhasil dihapus.',
        ]);
    }

    protected function validateRuleRequest(Request $request, bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes|' : '';

        return $request->validate([
            'name' => $req . 'required|string|max:255',
            'room_type_trigger' => 'nullable|in:Virtual Office,Private Office,Coworking Space,Sharing Room',
            'paket_trigger' => 'nullable|in:monthly,yearly,monthly_or_yearly',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'min_gross_amount' => 'nullable|integer|min:0',
            'voucher_type' => $req . 'required|in:one_time,monthly',
            'quota_unit' => $req . 'required|in:cup,amount',
            'quota_value' => 'nullable|integer|min:1',
            'monthly_quota_value' => 'nullable|integer|min:1',
            'duration_months' => 'nullable|integer|min:1|max:60',
            'valid_days' => 'nullable|integer|min:1|max:1825',
            'follow_lease_expiry' => 'sometimes|boolean',
            'max_price_per_cup' => 'nullable|integer|min:1000',
            'allowed_menu_ids' => 'nullable|array',
            'allowed_menu_ids.*' => 'integer|exists:lunch_options,id',
            'is_active' => 'sometimes|boolean',
        ]);
    }

    /**
     * GET /admin/cafe-vouchers/search-customers (Finance / Superadmin only)
     */
    public function searchCustomers(Request $request)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $q = trim((string) $request->get('q', ''));
        $query = User::select('id', 'name', 'email', 'telephone', 'location_id')
            ->where(function ($sub) {
                $sub->where('role', 'customer')->orWhereNull('role');
            });

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('telephone', 'like', "%{$q}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->limit(25)->get(),
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/manual-add (Finance / Superadmin only)
     */
    public function manualAdd(Request $request)
    {
        if ($deny = $this->denyIfCannotManage()) {
            return $deny;
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'voucher_type' => 'required|in:one_time,monthly',
            'quota_unit' => 'required|in:cup,amount',
            'quota_amount' => 'required|integer|min:1',
            'duration_months' => 'required_if:voucher_type,monthly|nullable|integer|min:1|max:36',
            'valid_days' => 'required_if:voucher_type,one_time|nullable|integer|min:1|max:730',
            'max_price_per_cup' => 'nullable|integer|min:1000',
            'allowed_menu_ids' => 'nullable|array',
            'allowed_menu_ids.*' => 'integer|exists:lunch_options,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $isMonthly = $validated['voucher_type'] === 'monthly';
        $months = $isMonthly ? (int) ($validated['duration_months'] ?? 1) : 1;
        $monthlyQuota = $isMonthly ? (int) $validated['quota_amount'] : null;
        $quotaTotal = $isMonthly ? ($monthlyQuota * $months) : (int) $validated['quota_amount'];
        $validUntil = $isMonthly
            ? now()->addMonths($months)->endOfDay()
            : now()->addDays((int) ($validated['valid_days'] ?? 30))->endOfDay();

        $voucher = UserCafeVoucher::create([
            'user_id' => $validated['user_id'],
            'voucher_type' => $validated['voucher_type'],
            'quota_unit' => $validated['quota_unit'],
            'quota_total' => $quotaTotal,
            'quota_used' => 0,
            'monthly_quota' => $monthlyQuota,
            'max_price_per_cup' => $validated['quota_unit'] === 'cup' ? ($validated['max_price_per_cup'] ?? null) : null,
            'allowed_menu_ids' => !empty($validated['allowed_menu_ids']) ? array_values($validated['allowed_menu_ids']) : null,
            'valid_until' => $validUntil,
            'status' => 'active',
            'notes' => $validated['notes'] ?: 'Voucher manual dari Finance',
            'created_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Voucher minuman berhasil diberikan ke customer.',
            'data' => $voucher,
        ], 201);
    }

    /**
     * GET /admin/cafe-vouchers/customers-active
     * Daftar customer dengan voucher minuman aktif (scoped ke cabang admin).
     */
    public function customersWithActiveVoucher(Request $request)
    {
        if (!$this->canProcessVoucherClaim()) {
            return response()->json([
                'success' => false,
                'message' => 'Klaim voucher minuman hanya diproses oleh outlet MERR atau Finance.',
            ], 403);
        }

        $now = now();
        $search = trim((string) $request->get('q', ''));
        $claimLocation = $this->voucherService->voucherClaimLocation();

        $voucherQuery = UserCafeVoucher::with(['user:id,name,email,telephone', 'transaction.location:id,name'])
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->whereRaw('quota_total > quota_used');

        if ($search !== '') {
            $voucherQuery->whereHas('user', function ($u) use ($search) {
                $u->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        // Di outlet MERR (klaim terpusat), customer VO/PO dari semua cabang bisa dicari untuk klaim di MERR
        $vouchers = $voucherQuery->get();

        $customers = [];
        foreach ($vouchers as $voucher) {
            $remaining = $this->voucherService->voucherRemaining($voucher, $now);
            if (!$remaining['can_claim']) {
                continue;
            }

            $u = $voucher->user;
            if (!$u) {
                continue;
            }

            if (!isset($customers[$u->id])) {
                $customers[$u->id] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'telephone' => $u->telephone,
                    'company' => $voucher->transaction?->company_name ?: '-',
                    'origin_branch' => $voucher->transaction?->location?->name ?: 'Manual',
                    'vouchers_count' => 0,
                ];
            }
            $customers[$u->id]['vouchers_count']++;
        }

        return response()->json([
            'success' => true,
            'monthly_pool' => $this->voucherService->monthlyPoolSummary($claimLocation, $now),
            'data' => array_values($customers),
        ]);
    }

    /**
     * GET /admin/cafe-vouchers/customers/{userId}
     */
    public function customerVouchers(Request $request, $userId)
    {
        if (!$this->canProcessVoucherClaim()) {
            return response()->json([
                'success' => false,
                'message' => 'Klaim voucher minuman hanya diproses oleh outlet MERR atau Finance.',
            ], 403);
        }

        $now = now();
        $claimLocation = $this->voucherService->voucherClaimLocation(
            $request->filled('location_id') ? $request->integer('location_id') : null
        );

        $query = UserCafeVoucher::with(['rule:id,name', 'transaction.serviceCategory', 'transaction.location:id,name'])
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->whereRaw('quota_total > quota_used');

        $vouchers = $query
            ->orderBy('valid_until')
            ->get()
            ->map(function (UserCafeVoucher $v) use ($now, $claimLocation) {
                $info = $this->voucherService->effectiveAvailableQuota($v, $claimLocation, $now);

                return [
                    'id' => $v->id,
                    'source_label' => $v->rule?->name ?: ($v->notes ?: 'Voucher Minuman'),
                    'origin_branch' => $v->transaction?->location?->name ?: 'Manual',
                    'voucher_type' => $v->voucher_type,
                    'quota_unit' => $v->quota_unit,
                    'available_now' => $info['effective_available'],
                    'user_available' => $info['user_available'],
                    'pool_remaining' => $info['pool_remaining'],
                    'pool_blocked_reason' => $info['pool_blocked_reason'],
                    'quota' => $info['quota'],
                    'total_remaining' => $info['total_remaining'],
                    'can_claim' => $info['user_available'] > 0,
                    'can_claim_now' => $info['can_claim'],
                    'max_price_per_cup' => $v->max_price_per_cup,
                    'allowed_menu_ids' => $v->allowed_menu_ids,
                    'valid_until' => $v->valid_until ? $v->valid_until->format('d M Y') : '-',
                    'company_name' => $v->transaction?->company_name ?: '-',
                ];
            })
            ->filter(fn ($row) => $row['user_available'] > 0)
            ->values();

        return response()->json([
            'success' => true,
            'monthly_pool' => $this->voucherService->monthlyPoolSummary($claimLocation, $now),
            'data' => $vouchers,
        ]);
    }

    /**
     * GET /admin/cafe-vouchers/claim-options
     * Daftar minuman eligible beserta sisa porsi stok cabang + reservasi aktif hari ini.
     */
    public function claimOptions(Request $request)
    {
        abort_if(!$this->canProcessVoucherClaim(), 403, 'Klaim voucher minuman hanya diproses oleh outlet MERR atau Finance.');

        $request->validate([
            'user_cafe_voucher_id' => 'required|exists:user_cafe_vouchers,id',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        $voucher = UserCafeVoucher::with('transaction')->findOrFail($request->integer('user_cafe_voucher_id'));
        $this->authorizeVoucherAccess($voucher);

        $locationId = $this->canBypassLocation()
            ? ($request->integer('location_id') ?: $this->voucherService->voucherClaimLocation()?->id)
            : optional(Auth::user())->location_id;

        if (!$locationId) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih lokasi cabang cafe terlebih dahulu.',
            ], 422);
        }

        $menus = LunchOption::withoutGlobalScopes()
            ->byLocation($locationId)
            ->where('is_available', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (LunchOption $m) => $this->voucherService->isMenuEligibleForVoucher($m, $voucher))
            ->values();

        $this->inventoryService->enrichMenusForLocation($menus, $locationId, null, $this->canBypassLocation());

        $today = Carbon::today()->toDateString();
        $activeBookings = Transaction::withoutGlobalScopes()
            ->where('user_id', $voucher->user_id)
            ->where('location_id', $locationId)
            ->whereNull('parent_id')
            ->where('status', 'settlement')
            ->whereDate('booking_date', $today)
            ->with('room:id,room_number')
            ->get(['id', 'room_id', 'room_type', 'order_id'])
            ->map(fn ($b) => [
                'id' => $b->id,
                'label' => $b->room?->room_number
                    ? "{$b->room_type} - Ruang {$b->room->room_number} ({$b->order_id})"
                    : "{$b->room_type} ({$b->order_id})",
            ]);

        return response()->json([
            'success' => true,
            'menus' => $menus->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'price' => (int) round((float) $m->price),
                'category' => $m->category,
                'remaining_portions' => $m->remaining_portions,
                'is_sold_out' => (bool) $m->is_sold_out,
                'has_recipe' => (bool) $m->has_recipe,
            ]),
            'active_bookings' => $activeBookings,
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/claim
     */
    public function claim(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'user_cafe_voucher_id' => 'required|exists:user_cafe_vouchers,id',
            'location_id' => 'required|exists:locations,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:lunch_options,id',
            'items.*.qty' => 'required|integer|min:1|max:50',
            'delivery_type' => 'nullable|in:dine_in,room_delivery',
            'booking_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:500',
        ]);

        abort_if(!$this->canProcessVoucherClaim(), 403, 'Klaim voucher minuman hanya diproses oleh outlet MERR atau Finance.');

        if (!$this->canBypassLocation()) {
            $adminLoc = optional(Auth::user())->location_id;
            abort_if(!$adminLoc || (int) $validated['location_id'] !== (int) $adminLoc, 403, 'Anda hanya boleh memproses klaim di cabang Anda sendiri.');
        }

        $voucher = UserCafeVoucher::with('transaction')->findOrFail($validated['user_cafe_voucher_id']);
        abort_if((int) $voucher->user_id !== (int) $validated['user_id'], 403, 'Voucher tidak cocok dengan customer yang dipilih.');
        $this->authorizeVoucherAccess($voucher);

        try {
            $result = $this->voucherService->claimFromAdmin($validated, Auth::user());

            return response()->json([
                'success' => true,
                'message' => 'Voucher minuman berhasil diklaim (Rp 0) dan langsung masuk antrean barista.',
                'data' => $result,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * GET /admin/cafe-vouchers/monitoring
     */
    public function monitoring(Request $request)
    {
        $now = now();
        $voucherQuery = UserCafeVoucher::with(['user:id,name,email,telephone', 'rule:id,name', 'transaction.location:id,name']);
        $this->scopeVoucherByLocation($voucherQuery);

        if ($this->canBypassLocation() && $request->filled('location_id')) {
            $locId = (int) $request->input('location_id');
            $voucherQuery->whereHas('transaction', fn ($q) => $q->withoutGlobalScopes()->where('location_id', $locId));
        }

        if ($status = $request->get('status')) {
            $voucherQuery->where('status', $status);
        }

        if ($search = trim((string) $request->get('search', ''))) {
            $voucherQuery->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        $vouchers = $voucherQuery->orderByDesc('id')->paginate(12)->withQueryString();
        $vouchers->getCollection()->transform(function (UserCafeVoucher $v) use ($now) {
            $info = $this->voucherService->voucherRemaining($v, $now);

            return [
                'id' => $v->id,
                'user_name' => $v->user?->name ?? '-',
                'user_email' => $v->user?->email ?? '-',
                'user_phone' => $v->user?->telephone ?? '-',
                'source_label' => $v->rule?->name ?: ($v->notes ?: 'Voucher Manual'),
                'branch_name' => $v->transaction?->location?->name ?? 'Semua / Manual',
                'voucher_type' => $v->voucher_type,
                'quota_unit' => $v->quota_unit,
                'quota_total' => $v->quota_total,
                'quota_used' => $v->quota_used,
                'monthly_quota' => $v->monthly_quota,
                'available_now' => $info['available_now'],
                'total_remaining' => $info['total_remaining'],
                'valid_until' => $v->valid_until ? $v->valid_until->format('d M Y') : '-',
                'status' => $v->status,
            ];
        });

        $claimsQuery = CafeVoucherClaim::with([
            'userVoucher.user:id,name,email',
            'location:id,name',
            'admin:id,name',
            'cafeTransaction:id,order_id,cafe_kitchen_status,status',
        ]);

        if (!$this->canBypassLocation()) {
            $adminLoc = optional(Auth::user())->location_id;
            if ($adminLoc) {
                $claimsQuery->where('location_id', $adminLoc);
            } else {
                $claimsQuery->whereRaw('1 = 0');
            }
        } elseif ($request->filled('location_id')) {
            $claimsQuery->where('location_id', (int) $request->input('location_id'));
        }

        if ($search = trim((string) $request->get('search', ''))) {
            $claimsQuery->whereHas('userVoucher.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $claims = $claimsQuery->orderByDesc('id')->limit(30)->get()->map(fn (CafeVoucherClaim $c) => [
            'id' => $c->id,
            'customer_name' => $c->userVoucher?->user?->name ?? '-',
            'location_name' => $c->location?->name ?? '-',
            'claim_channel' => $c->claim_channel,
            'admin_name' => $c->admin?->name ?? '-',
            'quota_unit' => $c->quota_unit,
            'quota_used' => $c->quota_used,
            'discount_amount' => $c->discount_amount,
            'claim_date' => $c->claim_date ? $c->claim_date->format('d M Y') : '-',
            'status' => $c->status,
            'order_id' => $c->cafeTransaction?->order_id ?? '-',
            'kitchen_status' => $c->cafeTransaction?->cafe_kitchen_status ?? '-',
            'notes' => $c->notes ?: '-',
            'can_cancel' => $c->status !== 'canceled' && ($c->cafeTransaction?->cafe_kitchen_status !== 'completed'),
        ]);

        return response()->json([
            'success' => true,
            'monthly_pool' => $this->voucherService->monthlyPoolSummary(),
            'vouchers' => $vouchers->items(),
            'meta' => [
                'current_page' => $vouchers->currentPage(),
                'last_page' => $vouchers->lastPage(),
                'total' => $vouchers->total(),
            ],
            'claims' => $claims,
        ]);
    }

    /**
     * GET /admin/cafe-vouchers/vouchers/{id}/detail
     */
    public function voucherDetail($id)
    {
        $voucher = UserCafeVoucher::with(['transaction' => fn ($q) => $q->withoutGlobalScopes()])->findOrFail($id);
        $this->authorizeVoucherAccess($voucher);

        $now = now();
        $validUntil = $voucher->valid_until ? Carbon::parse($voucher->valid_until) : $now->copy();
        $months = [];

        if ($voucher->voucher_type === 'monthly') {
            $quota = (int) ($voucher->monthly_quota ?: 0);
            for ($i = 0; $i < 12; $i++) {
                $target = $now->copy()->addMonths($i);
                if ($validUntil->lt($target->copy()->startOfMonth())) {
                    break;
                }
                $used = (int) CafeVoucherClaim::where('user_cafe_voucher_id', $voucher->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->whereYear('claim_date', $target->year)
                    ->whereMonth('claim_date', $target->month)
                    ->sum('quota_used');

                $months[] = [
                    'month_name' => $target->format('F Y'),
                    'is_current' => $i === 0,
                    'quota' => $quota,
                    'used' => $used,
                    'remaining' => max(0, $quota - $used),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'voucher_type' => $voucher->voucher_type,
            'quota_unit' => $voucher->quota_unit,
            'data' => $months,
        ]);
    }

    /**
     * POST /admin/cafe-vouchers/claims/{id}/cancel
     */
    public function cancelClaim(Request $request, $id)
    {
        $claim = CafeVoucherClaim::with('userVoucher.transaction')->findOrFail($id);
        if (!$this->canBypassLocation()) {
            $adminLoc = optional(Auth::user())->location_id;
            abort_if(!$adminLoc || (int) $claim->location_id !== (int) $adminLoc, 403, 'Klaim berada di luar cabang Anda.');
        }

        try {
            $this->voucherService->cancelClaim((int) $id, Auth::user(), $request->input('reason'));

            return response()->json([
                'success' => true,
                'message' => 'Klaim voucher dibatalkan, kuota & stok bahan baku telah dikembalikan.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
