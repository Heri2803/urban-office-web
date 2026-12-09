@php
    $user = auth()->user();
    $profile = $user->notarisProfile;
    $initial = strtoupper(substr($user->name ?? 'N', 0, 1));
@endphp

<div x-data="{ openProfile: false }" class="flex items-center justify-between">
    
    {{-- Left: Page Title & Subtitle --}}
    <div class="flex items-center gap-3">
        <div class="hidden sm:flex w-9 h-9 rounded-xl bg-orange-50 text-orange-600 border border-orange-200/80 items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
        </div>
        <div>
            <h1 class="text-base sm:text-lg font-bold text-slate-900 font-heading tracking-tight leading-tight">
                @yield('page-title', 'Dashboard Notaris')
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                @yield('page-subtitle', 'Sistem Manajemen Layanan Legalitas Terpusat Urban Office')
            </p>
        </div>
    </div>

    {{-- Right: Status Pill & Profile Dropdown --}}
    <div class="flex items-center gap-2.5">
        
        {{-- Status Pill --}}
        @if($profile && $profile->isApproved())
            <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Rekanan Aktif</span>
            </div>
        @endif

        {{-- Profile Dropdown --}}
        <div class="relative" @click.away="openProfile = false">
            <button @click="openProfile = !openProfile"
                    type="button"
                    class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 transition border border-transparent hover:border-slate-200">
                
                {{-- Avatar --}}
                <div class="relative">
                    @if($user->profile_photo)
                        <img src="{{ asset('storage/' . $user->profile_photo) }}" alt="Profile" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shadow-2xs">
                    @else
                        <div class="w-8 h-8 rounded-lg bg-orange-500 flex items-center justify-center text-white font-bold text-xs shadow-2xs">
                            {{ $initial }}
                        </div>
                    @endif
                    <span class="absolute -bottom-0.5 -right-0.5 w-2 h-2 bg-emerald-500 border border-white rounded-full"></span>
                </div>

                {{-- User Info (Desktop) --}}
                <div class="hidden md:block text-left">
                    <p class="text-xs font-bold text-slate-800 leading-tight truncate max-w-[140px]">{{ $user->name }}</p>
                    <p class="text-[10px] text-slate-400 leading-tight truncate max-w-[140px]">{{ $profile->office_name ?? 'Kantor Notaris' }}</p>
                </div>

                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="{'rotate-180': openProfile}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            {{-- Dropdown Menu --}}
            <div x-show="openProfile"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                 class="absolute right-0 mt-2 w-56 rounded-2xl bg-white shadow-xl border border-slate-200/90 py-1.5 z-50 text-xs divide-y divide-slate-100">
                
                <div class="px-3.5 py-2.5 bg-slate-50/60">
                    <p class="font-bold text-slate-800 truncate">{{ $user->name }}</p>
                    <p class="text-slate-500 text-[11px] truncate">{{ $user->email }}</p>
                    <div class="mt-1.5 flex items-center gap-1.5 text-[10px] text-orange-600 font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                        SK: {{ $profile->sk_number ?? 'Belum diisi' }}
                    </div>
                </div>

                <div class="py-1">
                    <a href="{{ route('notarispanel.settings.index') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-orange-50/50 hover:text-orange-600 transition">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Pengaturan Profil & Rekening
                    </a>
                    <a href="{{ route('dashboard.home') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-orange-50/50 hover:text-orange-600 transition">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        Beralih ke Portal Pelanggan
                    </a>
                </div>

                <div class="py-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-rose-600 hover:bg-rose-50 transition">
                            <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
