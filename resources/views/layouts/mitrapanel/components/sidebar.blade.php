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

  {{-- ============================================
       DESKTOP / TABLET SIDEBAR (W-64, FIXED)
  ============================================ --}}
  <div
    class="hidden md:flex md:flex-col fixed left-0 top-0 h-screen w-64 bg-white border-r border-slate-200/80 text-slate-700 shadow-xs no-scrollbar z-50"
  >
    {{-- Header / Logo --}}
    <div class="p-4 border-b border-slate-100">
      <a href="{{ route('mitrapanel.dashboard') }}" class="flex items-center gap-2.5 group">
        <img src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}" alt="Logo" class="h-9 object-contain shrink-0">
        <div class="min-w-0">
          <span class="block font-bold text-slate-800 text-sm leading-tight tracking-tight group-hover:text-orange-600 transition truncate">Mitra Panel</span>
          <span class="block text-[10px] font-bold uppercase tracking-wider text-orange-600 leading-tight">Partner Area</span>
        </div>
      </a>
    </div>

    {{-- Navigation Menu --}}
    <nav class="p-3 flex-1 overflow-y-auto space-y-1 no-scrollbar">

      <p class="px-3 pt-1.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Utama</p>

      {{-- 📊 Dashboard / Home --}}
      <div>
        <a href="{{ route('mitrapanel.dashboard') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('mitrapanel.dashboard') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('mitrapanel.dashboard') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
          </svg>
          <span class="text-xs">Dashboard</span>
        </a>
      </div>

      {{-- 📍 Lokasi Mitra --}}
      <div>
        <a href="{{ route('mitrapanel.lokasi.detail', ['slug' => 'default']) }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ (request()->routeIs('mitrapanel.lokasi.*') || request()->is('mitrapanel/lokasi*')) ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ (request()->routeIs('mitrapanel.lokasi.*') || request()->is('mitrapanel/lokasi*')) ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
          <span class="text-xs">Lokasi Mitra</span>
        </a>
      </div>

      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Keuangan & Pajak</p>

      {{-- 💳 Payout & Bagi Hasil --}}
      <div>
        <a href="{{ route('mitrapanel.payouts') }}"
           class="group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('mitrapanel.payouts*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <span class="flex items-center gap-2.5 min-w-0">
            <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('mitrapanel.payouts*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
            </svg>
            <span class="text-xs truncate">Payout & Bagi Hasil</span>
          </span>
          @php
            $pendingPayoutsCount = 0;
            try {
              $pendingPayoutsCount = \App\Models\MitraPayout::where('status', 'pending')
                ->when(auth()->user() && auth()->user()->mitra_id, fn($q) => $q->where('mitra_id', auth()->user()->mitra_id))
                ->count();
            } catch (\Exception $e) {}
          @endphp
          @if($pendingPayoutsCount > 0)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-600 leading-none shrink-0">{{ $pendingPayoutsCount }}</span>
          @endif
        </a>
      </div>

      {{-- 🧾 Faktur Pajak --}}
      <div>
        <a href="{{ route('mitrapanel.faktur-pajak') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('mitrapanel.faktur-pajak*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('mitrapanel.faktur-pajak*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
          <span class="text-xs">Faktur Pajak</span>
        </a>
      </div>

      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Dokumen & Promosi</p>

      {{-- 📑 PKS & Dokumen Legal --}}
      <div>
        <a href="{{ route('mitrapanel.pks') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('mitrapanel.pks*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('mitrapanel.pks*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
          </svg>
          <span class="text-xs">PKS & Dokumen Legal</span>
        </a>
      </div>

      {{-- 🏷️ History Promo --}}
      <div>
        <a href="{{ route('mitrapanel.history-promo') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('mitrapanel.history-promo*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('mitrapanel.history-promo*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
          </svg>
          <span class="text-xs">History Promo</span>
        </a>
      </div>

      <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengaturan</p>

      {{-- ⚙️ Settings --}}
      <div>
        <a href="{{ route('mitrapanel.settings') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('mitrapanel.settings*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
          <svg width="18" height="18" class="w-4 h-4 shrink-0 {{ request()->routeIs('mitrapanel.settings*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" style="width:18px;height:18px;min-width:18px;max-width:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
          <span class="text-xs">Pengaturan Akun</span>
        </a>
      </div>

    </nav>

    {{-- Footer Logout Mitra --}}
    <div class="p-3 border-t border-slate-100 mt-auto bg-slate-50/50">
      <form action="{{ route('logout') }}" method="POST">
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

  {{-- ============================================
       MOBILE BOTTOM NAVIGATION BAR
  ============================================ --}}
  <div class="md:hidden fixed left-0 right-0 bottom-0 z-50">
    <div class="bg-white/95 backdrop-blur-md border-t border-slate-200 flex items-center justify-around px-2 py-1.5 space-x-1 overflow-x-auto no-scrollbar shadow-lg">
      
      {{-- Mobile Dashboard --}}
      <a href="{{ route('mitrapanel.dashboard') }}"
        class="flex-1 px-2 py-1 text-center rounded-xl transition {{ request()->routeIs('mitrapanel.dashboard') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Home</div>
      </a>

      {{-- Mobile Lokasi --}}
      <a href="{{ route('mitrapanel.lokasi.detail', ['slug' => 'default']) }}"
        class="flex-1 px-2 py-1 text-center rounded-xl transition {{ (request()->routeIs('mitrapanel.lokasi.*') || request()->is('mitrapanel/lokasi*')) ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Lokasi</div>
      </a>

      {{-- Mobile Payout --}}
      <a href="{{ route('mitrapanel.payouts') }}"
        class="flex-1 px-2 py-1 text-center rounded-xl transition {{ request()->routeIs('mitrapanel.payouts*') ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Payout</div>
      </a>

      {{-- Mobile Dokumen Drawer --}}
      <button @click="toggleMobile('dokumen')"
        class="flex-1 px-2 py-1 text-center rounded-xl transition"
        :class="mobileActive === 'dokumen' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">Dokumen</div>
      </button>

      {{-- Mobile More Drawer --}}
      <button @click="toggleMobile('more')"
        class="flex-1 px-2 py-1 text-center rounded-xl transition"
        :class="mobileActive === 'more' ? 'bg-orange-50 text-orange-600 font-bold' : 'text-slate-600 hover:bg-slate-50'">
        <svg width="16" height="16" class="w-4 h-4 mx-auto" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        <div class="text-[9px] mt-0.5 font-medium">More</div>
      </button>

    </div>

    {{-- Mobile Panel Pop-up Drawer --}}
    <div x-show="mobileActive" x-cloak x-transition class="fixed left-0 right-0 bottom-14 bg-white/95 backdrop-blur-xl border-t border-slate-200 z-50 shadow-2xl max-h-[60vh] overflow-y-auto no-scrollbar rounded-t-2xl">
      <div class="p-3.5 flex items-center justify-between border-b border-slate-100 bg-slate-50/50">
        <strong class="text-xs font-bold text-slate-800 tracking-tight">
          <span x-text="mobileActive === 'dokumen' ? 'Dokumen & Faktur' : 'Menu Lainnya'"></span>
        </strong>
        <button @click="mobileActive = null" class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:text-slate-800 text-xs">&times;</button>
      </div>

      <div class="p-3">
        <template x-if="mobileActive === 'dokumen'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('mitrapanel.faktur-pajak') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('mitrapanel.faktur-pajak*') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Faktur Pajak</a>
            <a href="{{ route('mitrapanel.pks') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('mitrapanel.pks*') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">PKS & Dokumen Legal</a>
          </div>
        </template>

        <template x-if="mobileActive === 'more'">
          <div class="space-y-1.5 text-xs">
            <a href="{{ route('mitrapanel.history-promo') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('mitrapanel.history-promo*') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">History Promo</a>
            <a href="{{ route('mitrapanel.settings') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('mitrapanel.settings*') ? 'bg-orange-50 text-orange-600 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium' }}">Pengaturan Akun</a>
            <div class="pt-2 border-t border-slate-100">
              <form action="{{ route('logout') }}" method="POST">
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

  {{-- Utility CSS --}}
  <style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    @media (max-width: 767px) {
      html, body { overflow-x: hidden !important; }
    }
  </style>

</aside>