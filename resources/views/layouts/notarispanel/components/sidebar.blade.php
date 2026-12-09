{{-- Desktop Sidebar --}}
<aside class="hidden md:flex md:flex-col md:fixed md:inset-y-0 md:left-0 w-64 bg-white text-slate-700 z-50 shadow-xs border-r border-slate-200/80">
    
    {{-- Header / Brand --}}
    <div class="p-4 border-b border-slate-100">
        <a href="{{ route('notarispanel.dashboard') }}" class="flex items-center gap-2.5 group">
            <img src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}" alt="Logo" class="h-9 object-contain shrink-0">
            <div class="min-w-0">
                <span class="block font-bold text-slate-800 text-sm leading-tight tracking-tight group-hover:text-orange-600 transition truncate">Portal Notaris</span>
                <span class="block text-[10px] font-bold uppercase tracking-wider text-orange-600 leading-tight">Mitra Rekanan</span>
            </div>
        </a>
    </div>

    {{-- Partner badge snippet --}}
    @php
        $profile = auth()->user()->notarisProfile;
    @endphp
    @if($profile)
        <div class="p-2.5 mx-3 mt-3 rounded-xl bg-slate-50 border border-slate-200/70">
            <div class="flex items-start justify-between gap-1.5">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate" title="{{ $profile->office_name }}">{{ $profile->office_name }}</p>
                    <p class="text-[10px] text-slate-400 truncate">{{ $profile->city ?? 'Indonesia' }}</p>
                </div>
                <span class="shrink-0 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-100 text-orange-700 border border-orange-200">
                    {{ $profile->commission_rate }}%
                </span>
            </div>
        </div>
    @endif

    {{-- Navigation Menu --}}
    <nav class="p-3 flex-1 overflow-y-auto space-y-1">
        <p class="px-3 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Utama</p>

        {{-- 1. Dashboard --}}
        <a href="{{ route('notarispanel.dashboard') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('notarispanel.dashboard') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('notarispanel.dashboard') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="text-xs">Dashboard</span>
        </a>

        {{-- 2. Pesanan & Berkas --}}
        <a href="{{ route('notarispanel.orders.index') }}"
           class="group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('notarispanel.orders.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <div class="flex items-center gap-2.5 min-w-0">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('notarispanel.orders.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="text-xs truncate">Pesanan & Berkas</span>
            </div>
            @php
                $assignedCount = $profile ? \App\Models\NotarisServiceRequest::where('notaris_profile_id', $profile->id)->whereIn('status', ['assigned', 'in_progress'])->count() : 0;
            @endphp
            @if($assignedCount > 0)
                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-500 text-white shrink-0">
                    {{ $assignedCount }}
                </span>
            @endif
        </a>

        {{-- 3. Pencairan Komisi --}}
        <a href="{{ route('notarispanel.payouts.index') }}"
           class="group flex items-center justify-between px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('notarispanel.payouts.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <div class="flex items-center gap-2.5 min-w-0">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('notarispanel.payouts.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                <span class="text-xs truncate">Pencairan Komisi</span>
            </div>
        </a>

        <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengaturan</p>

        {{-- 4. Pengaturan Kantor --}}
        <a href="{{ route('notarispanel.settings.index') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl transition duration-150 {{ request()->routeIs('notarispanel.settings.*') ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200/80 shadow-xs' : 'text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('notarispanel.settings.*') ? 'text-orange-600' : 'text-slate-400 group-hover:text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span class="text-xs">Pengaturan Kantor</span>
        </a>

        {{-- 5. Portal Pelanggan --}}
        <a href="{{ route('dashboard.home') }}"
           class="group flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-orange-50/60 hover:text-orange-600 font-medium transition duration-150">
            <svg class="w-4 h-4 shrink-0 text-slate-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
            </svg>
            <span class="text-xs">Portal Pelanggan</span>
        </a>
    </nav>

    {{-- Footer / Logout --}}
    <div class="p-3 border-t border-slate-100 bg-slate-50/50">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg border border-slate-200 hover:border-rose-200 bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-600 text-xs font-semibold transition active:scale-95 shadow-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>

{{-- Mobile Bottom Slider Navigation (Modern Light Glassmorphic Chips) --}}
<div class="md:hidden fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-xl border-t border-slate-200 shadow-xl z-50 py-2 px-3">
    <div class="flex items-center gap-2 overflow-x-auto scrollbar-none pb-0.5 snap-x" style="-webkit-overflow-scrolling: touch;">
        
        {{-- Dashboard --}}
        <a href="{{ route('notarispanel.dashboard') }}"
           class="inline-flex items-center h-8 px-3 rounded-lg text-xs whitespace-nowrap shrink-0 snap-start border transition active:scale-95 shadow-xs {{ request()->routeIs('notarispanel.dashboard') ? 'bg-orange-500 text-white font-bold border-orange-500' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border-slate-200' }}">
            <svg class="w-3.5 h-3.5 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>Dashboard</span>
        </a>

        {{-- Pesanan & Berkas --}}
        <a href="{{ route('notarispanel.orders.index') }}"
           class="inline-flex items-center h-8 px-3 rounded-lg text-xs whitespace-nowrap shrink-0 snap-start border transition active:scale-95 shadow-xs {{ request()->routeIs('notarispanel.orders.*') ? 'bg-orange-500 text-white font-bold border-orange-500' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border-slate-200' }}">
            <svg class="w-3.5 h-3.5 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Pesanan & Berkas</span>
        </a>

        {{-- Payout --}}
        <a href="{{ route('notarispanel.payouts.index') }}"
           class="inline-flex items-center h-8 px-3 rounded-lg text-xs whitespace-nowrap shrink-0 snap-start border transition active:scale-95 shadow-xs {{ request()->routeIs('notarispanel.payouts.*') ? 'bg-orange-500 text-white font-bold border-orange-500' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border-slate-200' }}">
            <svg class="w-3.5 h-3.5 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
            </svg>
            <span>Pencairan Komisi</span>
        </a>

        {{-- Settings --}}
        <a href="{{ route('notarispanel.settings.index') }}"
           class="inline-flex items-center h-8 px-3 rounded-lg text-xs whitespace-nowrap shrink-0 snap-start border transition active:scale-95 shadow-xs {{ request()->routeIs('notarispanel.settings.*') ? 'bg-orange-500 text-white font-bold border-orange-500' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border-slate-200' }}">
            <svg class="w-3.5 h-3.5 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            </svg>
            <span>Pengaturan</span>
        </a>

    </div>
</div>
