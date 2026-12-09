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

  {{-- DESKTOP / TABLET SIDEBAR --}}
  <div
    class="hidden md:flex md:flex-col fixed left-0 top-0 h-screen w-64 bg-white border-r border-slate-200/80 text-slate-700 shadow-xs no-scrollbar"
  >
    {{-- Header / Logo --}}
    <div class="p-4 border-b border-slate-100">
      <a href="{{ route('superadmin.dashboard') }}" class="flex items-center gap-2.5 group">
        <img src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}" alt="Logo" class="h-9 object-contain shrink-0">
        <div class="min-w-0">
          <span class="block font-bold text-slate-800 text-sm leading-tight tracking-tight group-hover:text-orange-600 transition truncate">Superadmin</span>
          <span class="block text-[10px] font-bold uppercase tracking-wider text-orange-600 leading-tight">Control Panel</span>
        </div>
      </a>
    </div>

    {{-- Nav --}}
    <nav class="p-3 flex-1 overflow-y-auto space-y-1 no-scrollbar">

      <p class="px-3 pt-1.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Utama</p>

      {{-- 📊 Dashboard --}}
      <div>
        <a href="{{ route('superadmin.dashboard') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.dashboard') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.dashboard') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
          </svg>
          <span class="text-xs">Dashboard</span>
        </a>
      </div>

      {{-- 🤝 Mitra Management --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.mitra.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.mitra.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.mitra.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <span class="text-xs truncate">Mitra Management</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.mitra.all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.mitra.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">All Mitra</a>
          <a href="{{ route('superadmin.mitra.payouts') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.mitra.payouts') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">
            <span>Pencairan Payout</span>
            @php
              $sidebarPendingMitraPayouts = \App\Models\MitraPayout::where('status', 'pending')->count();
            @endphp
            @if($sidebarPendingMitraPayouts > 0)
              <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-600 leading-none">{{ $sidebarPendingMitraPayouts }}</span>
            @endif
          </a>
          <a href="{{ route('superadmin.mitra.revenue-mitra') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.mitra.revenue-mitra') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Revenue Share Report</a>
        </div>
      </div>

      {{-- ⚖️ Rekanan Notaris & Legalitas --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.notaris.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.notaris.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.notaris.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
            </svg>
            <span class="text-xs truncate">Rekanan Notaris</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.notaris.all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.notaris.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Daftar Rekanan</a>
          <a href="{{ route('superadmin.notaris.services') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.notaris.services') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Katalog Layanan</a>
          <a href="{{ route('superadmin.notaris.requests') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.notaris.requests') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Pesanan Legalitas</a>
          <a href="{{ route('superadmin.notaris.payouts') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.notaris.payouts') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Pencairan Komisi</a>
        </div>
      </div>

      {{-- 🏢 Branch Management --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.branches.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.branches.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.branches.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span class="text-xs truncate">Branch Management</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.branches.all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.branches.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">All Branches (Grouped by Mitra)</a>
        </div>
      </div>

      {{-- 👥 User Management --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.user-management.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.user-management.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.user-management.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            <span class="text-xs truncate">User Management</span>
          </span>
          <div class="flex items-center gap-1.5 shrink-0">
            <span class="text-[9px] font-bold bg-orange-100 text-orange-700 border border-orange-200/80 px-1.5 py-0.5 rounded-md leading-none">Updated</span>
            <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
          </div>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.user-management.user-manage-all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.user-management.user-manage-all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">All Admins (Filter by Mitra/Branch)</a>
          <a href="{{ route('superadmin.user-management.user-activitylog-manage') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.user-management.user-activitylog-manage') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Activity Log</a>
        </div>
      </div>

      {{-- 📅 Booking --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.booking.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.booking.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.booking.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span class="text-xs truncate">Booking</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.booking.all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.booking.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">All Bookings (All Branches)</a>
          <a href="{{ route('superadmin.booking.statistics') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.booking.statistics') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Booking Statistics</a>
          <a href="{{ route('superadmin.booking.reports') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.booking.reports') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Export Reports</a>
        </div>
      </div>

      {{-- 🏢 Room Management --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.room-management.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.room-management.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.room-management.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span class="text-xs truncate">Room Management</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.room-management.all') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.room-management.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">All Rooms (All Branches)</a>
          <a href="{{ route('superadmin.room-management.statistics') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.room-management.statistics') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Room Statistics</a>
        </div>
      </div>

      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengaturan & Operasional</p>

      {{-- 🎨 Content Management --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.content-management.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.content-management.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.content-management.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span class="text-xs truncate">Content Management</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.content-management.photos') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.content-management.photos') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Service Photos (Global)</a>
          <a href="{{ route('superadmin.content-management.banner') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.content-management.banner') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Banner Promo (Global)</a>
          <a href="{{ route('superadmin.content-management.highlight') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.content-management.highlight') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Service Highlights (Global)</a>
        </div>
      </div>

      {{-- 💰 Pricing Management --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.pricing-management.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.pricing-management.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.pricing-management.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-xs truncate">Pricing Management</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.pricing-management.master') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.pricing-management.master') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Master Pricing</a>
          <a href="{{ route('superadmin.pricing-management.branch') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.pricing-management.branch') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Branch Pricing Override</a>
          <a href="{{ route('superadmin.pricing-management.approval') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.pricing-management.approval') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Approval Requests</a>
        </div>
      </div>

      {{-- 🎟️ Voucher & Promo --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.voucher-promo.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.voucher-promo.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.voucher-promo.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
            </svg>
            <span class="text-xs truncate">Voucher & Promo</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.voucher-promo.create') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.voucher-promo.create') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Create Voucher</a>
          <a href="{{ route('superadmin.voucher-promo.active') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.voucher-promo.active') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Active Vouchers</a>
          <a href="{{ route('superadmin.voucher-promo.usage') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.voucher-promo.usage') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Usage Reports</a>
        </div>
      </div>

      {{-- 📊 Reports & Analytics --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.reports.*') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.reports.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.reports.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            <span class="text-xs truncate">Reports & Analytics</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.reports.revenue') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.reports.revenue') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Revenue Reports</a>
          <a href="{{ route('superadmin.reports.occupancy') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.reports.occupancy') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Occupancy Reports</a>
        </div>
      </div>

      {{-- ✅ Approval Center --}}
      <div x-data="{ open: {{ (request()->routeIs('superadmin.approval.*') || request()->routeIs('superadmin.pricing-management.approval')) ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ (request()->routeIs('superadmin.approval.*') || request()->routeIs('superadmin.pricing-management.approval')) ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ (request()->routeIs('superadmin.approval.*') || request()->routeIs('superadmin.pricing-management.approval')) ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-xs truncate">Approval Center</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.pricing-management.approval') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.pricing-management.approval') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Pricing Approval</a>
          <a href="{{ route('superadmin.approval.pending') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.approval.pending') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Pending Approvals</a>
        </div>
      </div>

      {{-- ⚙️ System Settings --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.branches.settings') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.branches.settings') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.branches.settings') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span class="text-xs truncate">System Settings</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.branches.settings') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.branches.settings') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Branch Settings</a>
        </div>
      </div>

      {{-- 📜 Activity Log --}}
      <div x-data="{ open: {{ request()->routeIs('superadmin.user-management.user-activitylog-manage') ? 'true' : 'false' }} }">
        <button @click="open = !open"
          class="w-full group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.user-management.user-activitylog-manage') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.user-management.user-activitylog-manage') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
            <span class="text-xs truncate">Activity Log</span>
          </span>
          <svg width="14" height="14" :class="{ 'rotate-180 text-orange-600': open }" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200 text-slate-400 group-hover:text-orange-500" style="width:14px;height:14px;min-width:14px;max-width:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div x-show="open" x-cloak x-transition class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1 text-xs">
          <a href="{{ route('superadmin.user-management.user-activitylog-manage') }}" class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('superadmin.user-management.user-activitylog-manage') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' }}">Audit Trail / User Log</a>
        </div>
      </div>

      <div class="pt-2">
        {{-- MANUAL BOOK & GUIDE --}}
        <a href="{{ route('superadmin.guide') }}" class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('superadmin.guide') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('superadmin.guide') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
          </svg>
          <span class="text-xs truncate">Manual Book & Guide</span>
        </a>
      </div>

    </nav>

    {{-- Footer Logout Superadmin --}}
    <div class="p-3 border-t border-slate-100 mt-auto bg-slate-50/50">
      <form action="{{ route('superadmin.logout') }}" method="POST">
        @csrf
        <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded-xl text-xs font-bold transition duration-150 cursor-pointer border border-transparent hover:border-rose-100">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 text-rose-500" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
          </svg>
          <span>Keluar (Logout)</span>
        </button>
      </form>
    </div>
  </div>

  {{-- MOBILE BOTTOM BAR --}}
  <div class="md:hidden fixed left-0 right-0 bottom-0 z-50">
    <div class="bg-white/95 backdrop-blur-md border-t border-slate-200 flex items-center justify-between px-2 py-1.5 space-x-1 overflow-x-auto no-scrollbar shadow-lg">
      {{-- Buttons for main sections (order: Mitra, Notaris, Branch, User, Dashboard, Booking, More) --}}
      <button @click="toggleMobile('mitra')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'mitra' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>
        <div class="text-[10px] mt-0.5">Mitra</div>
      </button>

      <button @click="toggleMobile('notaris')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'notaris' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
        </svg>
        <div class="text-[10px] mt-0.5">Notaris</div>
      </button>

      <button @click="toggleMobile('branch')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'branch' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
        </svg>
        <div class="text-[10px] mt-0.5">Branch</div>
      </button>

      <button @click="toggleMobile('user')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'user' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <div class="text-[10px] mt-0.5">Users</div>
      </button>

      <button @click="toggleMobile('dashboard')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'dashboard' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <div class="text-[10px] mt-0.5">Dashboard</div>
      </button>

      <button @click="toggleMobile('booking')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'booking' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <div class="text-[10px] mt-0.5">Booking</div>
      </button>

      <button @click="toggleMobile('more')"
        class="flex-0 px-2.5 py-1.5 text-xs text-center rounded-xl transition"
        :class="mobileActive === 'more' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        <div class="text-[10px] mt-0.5">More</div>
      </button>
    </div>

    {{-- Mobile panel — muncul ketika mobileActive diset --}}
    <div x-show="mobileActive" x-cloak x-transition class="fixed left-0 right-0 bottom-14 bg-white/95 backdrop-blur-xl border-t border-slate-200 z-50 shadow-2xl max-h-[60vh] overflow-y-auto no-scrollbar rounded-t-2xl">
      <div class="p-3.5 flex items-center justify-between border-b border-slate-100 bg-slate-50/50">
        <strong class="text-xs font-bold text-slate-800 tracking-tight">
          <span x-text="mobileActive === 'mitra' ? 'Mitra Management' : (mobileActive === 'notaris' ? 'Rekanan Notaris' : (mobileActive === 'branch' ? 'Branch Management' : (mobileActive === 'user' ? 'User Management' : (mobileActive === 'dashboard' ? 'Dashboard' : (mobileActive === 'booking' ? 'Booking' : 'Menu Lainnya')))))"></span>
        </strong>
        <button @click="mobileActive = null" class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:text-slate-800 text-xs">&times;</button>
      </div>

      <div class="p-3">
        {{-- konten dinamis berdasarkan mobileActive --}}
        <template x-if="mobileActive === 'mitra'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('superadmin.mitra.all') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.mitra.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">All Mitra</a>
            <a href="#" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Add New Mitra</a>
            <a href="{{ route('superadmin.mitra.revenue-mitra') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.mitra.revenue-mitra') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Revenue Share Report</a>
          </div>
        </template>

        <template x-if="mobileActive === 'notaris'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('superadmin.notaris.all') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.notaris.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Daftar Rekanan</a>
            <a href="{{ route('superadmin.notaris.services') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.notaris.services') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Katalog Layanan</a>
            <a href="{{ route('superadmin.notaris.requests') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.notaris.requests') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Pesanan Legalitas</a>
            <a href="{{ route('superadmin.notaris.payouts') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.notaris.payouts') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Pencairan Komisi</a>
          </div>
        </template>

        <template x-if="mobileActive === 'branch'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('superadmin.branches.all') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.branches.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">All Branches (Grouped by Mitra)</a>
            <a href="#" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Add New Branch</a>
            <a href="{{ route('superadmin.branches.settings') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.branches.settings') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Branch Settings</a>
          </div>
        </template>

        <template x-if="mobileActive === 'user'">
          <div class="space-y-1.5 text-xs">
            <a href="#" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">All Admins (Filter by Mitra/Branch)</a>
            <a href="#" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Add Admin</a>
            <a href="{{ route('superadmin.user-management.user-activitylog-manage') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.user-management.user-activitylog-manage') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Activity Log</a>
          </div>
        </template>

        <template x-if="mobileActive === 'dashboard'">
          <div class="text-xs">
            <a href="{{ route('superadmin.dashboard') }}" class="block px-3 py-2 rounded-xl bg-orange-50 text-orange-600 font-bold">Dashboard</a>
          </div>
        </template>

        <template x-if="mobileActive === 'booking'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('superadmin.booking.all') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.booking.all') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">All Bookings</a>
            <a href="{{ route('superadmin.booking.statistics') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.booking.statistics') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Booking Statistics</a>
            <a href="{{ route('superadmin.booking.reports') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('superadmin.booking.reports') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Export Reports</a>
          </div>
        </template>

        <template x-if="mobileActive === 'more'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('superadmin.room-management.all') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Room Management</a>
            <a href="{{ route('superadmin.content-management.photos') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Content Management</a>
            <a href="{{ route('superadmin.pricing-management.approval') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Pricing Approval</a>
            <a href="{{ route('superadmin.voucher-promo.active') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Voucher & Promo</a>
            <a href="{{ route('superadmin.reports.revenue') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Revenue Report</a>
            <a href="{{ route('superadmin.reports.occupancy') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Occupancy Report</a>
            <a href="{{ route('superadmin.user-management.user-activitylog-manage') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-50 text-slate-700 font-medium">Activity Log</a>
            <a href="{{ route('superadmin.guide') }}" class="block px-3 py-2 rounded-xl bg-orange-50 font-bold text-orange-600">Manual Book & Guide</a>
            <div class="pt-2 border-t border-slate-100">
              <form action="{{ route('superadmin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-bold text-xs transition cursor-pointer">
                  <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                  </svg>
                  <span>Keluar (Logout)</span>
                </button>
              </form>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>

  {{-- utility CSS: hide scrollbar --}}
  <style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* small tweak: prevent page horizontal scrolling on mobile due to bottom bar */
    @media (max-width: 767px) {
      html, body { overflow-x: hidden !important; }
    }
  </style>
</aside>
