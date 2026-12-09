{{-- resources/views/layouts/admin/components/sidebar.blade.php --}}
@php
    $sidebarUser = auth()->user();
    $sidebarBypass = $sidebarUser && ($sidebarUser->role === 'superadmin' || $sidebarUser->role === 'finance' || in_array((int) $sidebarUser->id, config('access.superadmin_user_ids', [5]), true));
    $sidebarLocId = optional($sidebarUser)->location_id;

    // VO Pending Count
    $voQuery = \App\Models\Transaction::where('room_type', 'Virtual Office')->where('status', 'pending');
    if (!$sidebarBypass) {
        $sidebarLocId ? $voQuery->where('location_id', $sidebarLocId) : $voQuery->whereRaw('1 = 0');
    }
    $voPendingCount = $voQuery->count();

    // Invoice Pending Count
    if ($sidebarUser && $sidebarUser->role === 'finance') {
        $invoiceBadgeCount = \App\Models\Invoice::visibleSettlementRequests()->where('settlement_request_status', 'pending')->count();
        $invoiceBadgeBg = 'bg-blue-100 text-blue-700';
    } else {
        $invPendingQuery = \App\Models\Invoice::pending();
        if (!$sidebarBypass) {
            $sidebarLocId ? $invPendingQuery->whereHas('transaction', fn($q) => $q->where('location_id', $sidebarLocId)) : $invPendingQuery->whereRaw('1 = 0');
        }
        $invoiceBadgeCount = $invPendingQuery->count();
        $invoiceBadgeBg = 'bg-orange-100 text-orange-700';
    }

    // Addendum Active Count
    $addendumQuery = \App\Models\Addendum::where('status', 'active');
    if (!$sidebarBypass) {
        $sidebarLocId ? $addendumQuery->whereHas('contract.transaction', fn($q) => $q->where('location_id', $sidebarLocId)) : $addendumQuery->whereRaw('1 = 0');
    }
    $addendumActiveCount = $addendumQuery->count();

    // Cafe Processing Orders & Low Stock Counts
    $cafeProcessingCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('transactions')) {
        $cafeOrdersBadgeQuery = \App\Models\Transaction::withoutGlobalScopes()
            ->where('room_type', 'Cafe Order')
            ->where('status', 'settlement');
        if (!$sidebarBypass) {
            $sidebarLocId ? $cafeOrdersBadgeQuery->where('location_id', $sidebarLocId) : $cafeOrdersBadgeQuery->whereRaw('1 = 0');
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'cafe_kitchen_status')) {
            $cafeOrdersBadgeQuery->where(function ($q) {
                $q->whereNull('cafe_kitchen_status')
                  ->orWhereIn('cafe_kitchen_status', ['unprocessed', 'processing']);
            });
        }
        $cafeProcessingCount = $cafeOrdersBadgeQuery->count();
    }

    $cafeLowStockCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('cafe_ingredients') && \Illuminate\Support\Facades\Schema::hasTable('cafe_ingredient_stocks')) {
        $cafeBadgeLocId = $sidebarBypass
            ? (\App\Models\Location::withoutGlobalScopes()->where('is_active', true)->whereRaw('LOWER(name) like ?', ['%merr%'])->value('id')
                ?: \App\Models\Location::withoutGlobalScopes()->where('is_active', true)->orderBy('name')->value('id'))
            : $sidebarLocId;

        if ($cafeBadgeLocId) {
            $cafeActiveIngs = \App\Models\CafeIngredient::where('is_active', true)->get(['id', 'low_stock_threshold']);
            if ($cafeActiveIngs->isNotEmpty()) {
                $cafeBadgeStocks = \App\Models\CafeIngredientStock::where('location_id', $cafeBadgeLocId)
                    ->get(['cafe_ingredient_id', 'current_stock', 'low_stock_threshold'])
                    ->keyBy('cafe_ingredient_id');
                foreach ($cafeActiveIngs as $cIng) {
                    $cSt = $cafeBadgeStocks->get($cIng->id);
                    $cQty = $cSt ? (float) $cSt->current_stock : 0.0;
                    $cThr = $cSt && $cSt->low_stock_threshold !== null ? (float) $cSt->low_stock_threshold : (float) $cIng->low_stock_threshold;
                    if ($cQty <= 0 || ($cThr > 0 && $cQty <= $cThr)) {
                        $cafeLowStockCount++;
                    }
                }
            }
        }
    }
    $cafeActiveVouchersCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('user_cafe_vouchers')) {
        $vBadgeQuery = \App\Models\UserCafeVoucher::where('status', 'active')
            ->whereDate('valid_until', '>=', now()->toDateString())
            ->whereRaw('quota_total > quota_used');
        if (!$sidebarBypass) {
            if ($sidebarLocId) {
                $vBadgeQuery->whereHas('transaction', fn ($q) => $q->withoutGlobalScopes()->where('location_id', $sidebarLocId));
            } else {
                $vBadgeQuery->whereRaw('1 = 0');
            }
        }
        $cafeActiveVouchersCount = $vBadgeQuery->count();
    }
@endphp

<style>[x-cloak] { display: none !important; }</style>

<aside
  x-data="{
    isMobile: window.innerWidth < 768,
    mobileActive: null,
    init() {
      window.addEventListener('resize', () => this.isMobile = window.innerWidth < 768);
    },
    toggleMobile(section) {
      this.mobileActive = this.mobileActive === section ? null : section;
    }
  }"
  x-init="init()"
  class="z-50"
>

  {{-- ===========================================
       DESKTOP & TABLET SIDEBAR (SUPERADMIN-STYLE)
  =========================================== --}}
  <div class="hidden md:flex md:flex-col fixed left-0 top-0 h-screen w-64 bg-white border-r border-slate-200/80 text-slate-700 shadow-xs no-scrollbar z-40">
    
    {{-- Header / Branding --}}
    <div class="p-4 border-b border-slate-100">
      <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
        <img src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}" alt="Logo" class="h-9 object-contain shrink-0">
        <div class="min-w-0">
          <span class="block font-bold text-slate-800 text-sm leading-tight tracking-tight group-hover:text-orange-600 transition truncate">
            {{ $sidebarUser && $sidebarUser->role === 'finance' ? 'Finance Panel' : 'Admin Panel' }}
          </span>
          <span class="block text-[10px] font-bold uppercase tracking-wider text-orange-600 leading-tight">
            {{ $sidebarUser && $sidebarUser->role === 'finance' ? 'Financial Control' : 'Workspace Operations' }}
          </span>
        </div>
      </a>
    </div>

    {{-- Navigation List --}}
    <nav class="p-3 flex-1 overflow-y-auto space-y-1 no-scrollbar text-slate-700">

      {{-- 1. NAVIGASI UTAMA --}}
      <p class="px-3 pt-1.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Utama</p>

      {{-- Dashboard --}}
      <div>
        <a href="{{ route('admin.dashboard') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.dashboard') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
          </svg>
          <span class="text-xs">Dashboard</span>
        </a>
      </div>

      {{-- Booking Dropdown --}}
      <div x-data="{ open: {{ request()->routeIs('admin.booking.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.booking.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.booking.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span class="text-xs truncate">Booking</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('admin.booking.all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.booking.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">All Bookings</a>
          <a href="{{ route('admin.booking.room-assignment') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.booking.room-assignment') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Room Assignment</a>
          <a href="{{ route('admin.booking.service-confirmation') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.booking.service-confirmation') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Service Confirmation</a>
        </div>
      </div>

      {{-- Room & Space --}}
      <div>
        <a href="{{ route('admin.room-management') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.room-management') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.room-management') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
          </svg>
          <span class="text-xs">Room & Space</span>
        </a>
      </div>

      {{-- Bonus Meeting --}}
      <div>
        <a href="{{ route('admin.bonus.page') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.bonus.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.bonus.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4m-4 8V8m0 0V4m0 4h4" />
          </svg>
          <span class="text-xs">Bonus Meeting</span>
        </a>
      </div>

      {{-- Cafe & F&B Dropdown --}}
      @php
        $isCafeRoute = request()->routeIs('admin.cafe-menu.*') || request()->routeIs('admin.cafe-vouchers.*');
        $cafeSubTab = request()->routeIs('admin.cafe-menu.*')
          ? request('tab', request()->has('orders_page') ? 'orders' : (request()->has('movements_page') ? 'purchasing' : 'menu'))
          : '';
          $cafeActiveVouchersCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('user_cafe_vouchers')) {
        $vBadgeQuery = \App\Models\UserCafeVoucher::where('status', 'active')
            ->whereDate('valid_until', '>=', now()->toDateString())
            ->whereRaw('quota_total > quota_used');
        if (!$sidebarBypass) {
            if ($sidebarLocId) {
                $vBadgeQuery->whereHas('transaction', fn ($q) => $q->withoutGlobalScopes()->where('location_id', $sidebarLocId));
            } else {
                $vBadgeQuery->whereRaw('1 = 0');
            }
        }
        $cafeActiveVouchersCount = $vBadgeQuery->count();
    }
@endphp
      <div x-data="{ open: {{ $isCafeRoute ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ $isCafeRoute ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ $isCafeRoute ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span class="text-xs truncate">Cafe &amp; F&amp;B Menu</span>
          </span>
          <div class="flex items-center gap-1.5 shrink-0">
            @if($cafeProcessingCount > 0)
              <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-orange-100 text-orange-700">
                {{ $cafeProcessingCount }}
              </span>
            @endif
            <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
          </div>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('admin.cafe-menu.index', ['tab' => 'menu']) }}" class="block px-2.5 py-1.5 rounded-lg transition {{ $isCafeRoute && $cafeSubTab === 'menu' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
            Katalog Menu &amp; Sakelar
          </a>
          <a href="{{ route('admin.cafe-menu.index', ['tab' => 'purchasing']) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ $isCafeRoute && $cafeSubTab === 'purchasing' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
            <span>Purchasing &amp; Stok</span>
            @if($cafeLowStockCount > 0)
              <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-amber-100 text-amber-800">{{ $cafeLowStockCount }}</span>
            @endif
          </a>
          <a href="{{ route('admin.cafe-menu.index', ['tab' => 'orders']) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.cafe-menu.*') && $cafeSubTab === 'orders' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
            <span>Pesanan Cafe Masuk</span>
            @if($cafeProcessingCount > 0)
              <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-blue-100 text-blue-700">{{ $cafeProcessingCount }}</span>
            @endif
          </a>
          <a href="{{ route('admin.cafe-vouchers.page') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.cafe-vouchers.*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
            <span>Voucher Minuman</span>
            @if($cafeActiveVouchersCount > 0)
              <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-purple-100 text-purple-700">{{ $cafeActiveVouchersCount }}</span>
            @endif
          </a>
        </div>
      </div>

      {{-- 2. LAYANAN & KEUANGAN --}}
      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Layanan & Keuangan</p>

      {{-- Virtual Office --}}
      <div>
        <a href="{{ route('admin.virtual-office.index') }}"
           class="group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.virtual-office.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.virtual-office.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            <span class="text-xs truncate">Virtual Office</span>
          </span>
          @if($voPendingCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-orange-100 text-orange-700">
              {{ $voPendingCount }}
            </span>
          @endif
        </a>
      </div>

      {{-- Invoice Management --}}
      <div x-data="{ open: {{ request()->routeIs('admin.invoices.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.invoices.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.invoices.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span class="text-xs truncate">Invoice</span>
          </span>
          <div class="flex items-center gap-1.5 shrink-0">
            @if($invoiceBadgeCount > 0)
              <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full {{ $invoiceBadgeBg }}">
                {{ $invoiceBadgeCount }}
              </span>
            @endif
            <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
          </div>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('admin.invoices.index') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.invoices.index') && request('tab') !== 'approvals' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Daftar Invoice</a>
          @if($sidebarUser && $sidebarUser->role === 'finance')
            <a href="{{ route('admin.invoices.index', ['tab' => 'approvals']) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ request('tab') === 'approvals' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              <span>Persetujuan Settlement</span>
              @if($invoiceBadgeCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-blue-100 text-blue-700">{{ $invoiceBadgeCount }}</span>
              @endif
            </a>
          @endif
          <a href="{{ route('admin.invoices.create') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.invoices.create') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Buat Invoice Baru</a>
        </div>
      </div>

      {{-- Monitoring Keuangan --}}
      <div>
        <a href="{{ route('admin.financial-monitoring.index') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.financial-monitoring.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.financial-monitoring.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
          </svg>
          <span class="text-xs">Monitoring Keuangan</span>
        </a>
      </div>

      {{-- Setup Harga Layanan (Khusus Role Finance) --}}
      @if($sidebarUser && $sidebarUser->role === 'finance')
        <div>
          <a href="{{ route('admin.finance.service-prices.index') }}"
             class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.finance.service-prices.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.finance.service-prices.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
            </svg>
            <span class="text-xs">Setup Harga Layanan</span>
          </a>
        </div>
      @endif



      {{-- ✅ AFFILIATE FINANCE (ATURAN & PAYOUT) --}}
      @if($sidebarUser && $sidebarUser->role === 'finance')
        <div x-data="{ open: {{ request()->routeIs('admin.finance.affiliate.*') ? 'true' : 'false' }} }">
          <button @click="open = !open"
            class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.finance.affiliate.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <span class="flex items-center gap-2.5 min-w-0">
              <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.finance.affiliate.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              <span class="text-xs truncate">Affiliate & Komisi</span>
            </span>
            <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
          </button>
          <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
            <a href="{{ route('admin.finance.affiliate.rules') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.finance.affiliate.rules*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              Aturan Komisi
            </a>
            <a href="{{ route('admin.finance.affiliate.payouts') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.finance.affiliate.payouts*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              Pencairan (Payout)
            </a>
          </div>
        </div>
      @endif

      {{-- ✅ NOTARIS & TARIF LEGALITAS (Khusus Finance & Superadmin) --}}
      @if($sidebarUser && in_array($sidebarUser->role, ['finance', 'superadmin'], true))
        <div x-data="{ open: {{ request()->routeIs('admin.notaris.*') ? 'true' : 'false' }} }">
          <button @click="open = !open"
            class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 cursor-pointer {{ request()->routeIs('admin.notaris.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <span class="flex items-center gap-2.5 min-w-0">
              <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.notaris.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
              <span class="text-xs truncate">Notaris & Legalitas</span>
            </span>
            <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
          </button>
          <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
            <a href="{{ route('admin.notaris.services') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.services*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              Tarif Layanan Legalitas
            </a>
            <a href="{{ route('admin.notaris.rekanan') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.rekanan') || request()->routeIs('admin.notaris.index') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              Rekanan & Komisi
            </a>
            <a href="{{ route('admin.notaris.orders') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.orders') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              Pesanan Legalitas
            </a>
            <a href="{{ route('admin.notaris.payouts') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.payouts') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
              Pencairan Komisi
            </a>
          </div>
        </div>
      @endif

      {{-- ✅ AFFILIATE MONITORING (Admin Cabang & Semua Admin) --}}
      <div>
        <a href="{{ route('admin.affiliates.monitoring') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.affiliates.monitoring') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.affiliates.monitoring') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
          </svg>
          <span class="text-xs">Monitoring Affiliate</span>
        </a>
      </div>

      {{-- 3. KONTRAK & SURAT --}}
      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Kontrak & Surat</p>

      {{-- Contract Management --}}
      <div>
        <a href="{{ route('admin.contracts.index') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.contracts.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.contracts.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
          </svg>
          <span class="text-xs">Kontrak Pelanggan</span>
        </a>
      </div>

      {{-- Addendum Management --}}
      <div>
        <a href="{{ route('admin.addendums.index') }}"
           class="group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.addendums.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.addendums.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <span class="text-xs truncate">Addendum</span>
          </span>
          @if($addendumActiveCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-orange-100 text-orange-700">
              {{ $addendumActiveCount }}
            </span>
          @endif
        </a>
      </div>

      {{-- Surat Masuk --}}
      <div>
        <a href="{{ route('admin.surats.index') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.surats.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.surats.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
          </svg>
          <span class="text-xs">Surat Masuk</span>
        </a>
      </div>

      {{-- Surat Domisili --}}
      <div>
        <a href="{{ route('admin.surat-domisili.index') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.surat-domisili.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.surat-domisili.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
          <span class="text-xs">Surat Domisili</span>
        </a>
      </div>

      {{-- 4. KONTEN & PROMOSI --}}
      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Konten & Promosi</p>

      {{-- Content Management --}}
      <div x-data="{ open: {{ request()->routeIs('admin.content.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.content.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.content.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="text-xs truncate">Content Media</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('admin.content.service-photos') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.content.service-photos') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Service Photos</a>
          <a href="{{ route('admin.content.highlights') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.content.highlights') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Service Highlights</a>
        </div>
      </div>

      {{-- Promo Management --}}
      <div x-data="{ open: {{ request()->routeIs('admin.banners.*') || request()->routeIs('admin.promo-usage.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.banners.*') || request()->routeIs('admin.promo-usage.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.banners.*') || request()->routeIs('admin.promo-usage.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            <span class="text-xs truncate">Promo & Banner</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('admin.banners.index') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.banners.*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Banner Promo</a>
          <a href="{{ route('admin.promo-usage.index') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.promo-usage.*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Promo Usage Report</a>
        </div>
      </div>

      {{-- Pricing Management --}}
      <div>
        <a href="{{ route('admin.pricing') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.pricing') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.pricing') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span class="text-xs">Pricing & Promo</span>
        </a>
      </div>

      {{-- 5. KOMUNIKASI & SISTEM --}}
      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Komunikasi & Sistem</p>

      {{-- Messages --}}
      <div>
        <a href="{{ route('admin.messages') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.messages') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.messages') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
          </svg>
          <span class="text-xs">Pesan & Pengumuman</span>
        </a>
      </div>

      {{-- Settings --}}
      <div>
        <a href="{{ route('admin.settings') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('admin.settings') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.settings') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
          <span class="text-xs">Pengaturan Admin</span>
        </a>
      </div>

    </nav>

    {{-- Footer Logout --}}
    <div class="p-3 border-t border-slate-100 mt-auto bg-slate-50/50">
      <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 rounded-xl hover:bg-rose-50 text-xs font-semibold transition cursor-pointer">
          <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
          </svg>
          <span>Keluar (Logout)</span>
        </button>
      </form>
    </div>

  </div>

  {{-- ===========================================
       MOBILE BOTTOM NAVIGATION BAR
  =========================================== --}}
  <div class="md:hidden fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-xl border-t border-slate-200 z-40">
    <div class="flex items-center justify-around px-2 py-1.5">

      {{-- Mobile Dashboard --}}
      <a href="{{ route('admin.dashboard') }}"
         class="flex-1 px-2 py-1 text-center rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600' }}">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Home</div>
      </a>

      {{-- Mobile Booking --}}
      <button @click="toggleMobile('booking')"
        class="flex-1 px-2 py-1 text-center rounded-xl transition"
        :class="mobileActive === 'booking' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Booking</div>
      </button>

      {{-- Mobile VO --}}
      <a href="{{ route('admin.virtual-office.index') }}"
         class="flex-1 px-2 py-1 text-center rounded-xl transition {{ request()->routeIs('admin.virtual-office.*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600' }}">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">VO</div>
      </a>

      {{-- Mobile Keuangan --}}
      <a href="{{ route('admin.financial-monitoring.index') }}"
         class="flex-1 px-2 py-1 text-center rounded-xl transition {{ request()->routeIs('admin.financial-monitoring.*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600' }}">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Keuangan</div>
      </a>

      {{-- Mobile More Menu --}}
      <button @click="toggleMobile('more')"
        class="flex-1 px-2 py-1 text-center rounded-xl transition"
        :class="mobileActive === 'more' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Lainnya</div>
      </button>
    </div>

    {{-- Mobile sliding up drawer --}}
    <div x-show="mobileActive" x-cloak x-transition class="fixed left-0 right-0 bottom-12 bg-white/95 backdrop-blur-xl border-t border-slate-200 z-50 shadow-2xl max-h-[60vh] overflow-y-auto no-scrollbar rounded-t-2xl">
      <div class="p-3.5 flex items-center justify-between border-b border-slate-100 bg-slate-50/60">
        <strong class="text-xs font-bold text-slate-800 tracking-tight">
          <span x-text="mobileActive === 'booking' ? 'Menu Booking' : 'Semua Menu'"></span>
        </strong>
        <button @click="mobileActive = null" class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:text-slate-800 text-xs font-bold">&times;</button>
      </div>

      <div class="p-3 text-xs space-y-1">
        <template x-if="mobileActive === 'booking'">
          <div class="space-y-1">
            <a href="{{ route('admin.booking.all') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">All Bookings</a>
            <a href="{{ route('admin.booking.room-assignment') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Room Assignment</a>
            <a href="{{ route('admin.booking.service-confirmation') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Service Confirmation</a>
          </div>
        </template>

        <template x-if="mobileActive === 'more'">
          <div class="space-y-1">
            <a href="{{ route('admin.cafe-menu.index', ['tab' => 'menu']) }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Cafe: Katalog Menu</a>
            <a href="{{ route('admin.cafe-menu.index', ['tab' => 'purchasing']) }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Cafe: Purchasing &amp; Stok</a>
            <a href="{{ route('admin.cafe-menu.index', ['tab' => 'orders']) }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Cafe: Pesanan Masuk</a>
            <a href="{{ route('admin.cafe-vouchers.page') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Cafe: Voucher Minuman</a>
            <a href="{{ route('admin.invoices.index') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Invoice Management</a>
            <a href="{{ route('admin.contracts.index') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Kontrak Pelanggan</a>
            <a href="{{ route('admin.addendums.index') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Addendum</a>
            <a href="{{ route('admin.surats.index') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Surat Masuk</a>
            <a href="{{ route('admin.surat-domisili.index') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Surat Domisili</a>
            <a href="{{ route('admin.pricing') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Pricing & Promo</a>
            <a href="{{ route('admin.messages') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Pesan</a>
            <a href="{{ route('admin.settings') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Pengaturan Admin</a>
          </div>
        </template>
      </div>
    </div>
  </div>

</aside>
