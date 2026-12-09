<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Superadmin Panel') - Urban Office</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/LOGO_URBAN_OFFICE.png?v=1') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="antialiased bg-gray-50 text-gray-900">

    {{-- ========================================================== --}}
    {{-- WRAPPER UTAMA: Sidebar + Content --}}
    {{-- ========================================================== --}}
    <div class="flex min-h-screen bg-gray-50" x-data>

        {{-- === SIDEBAR === --}}
        <aside class="w-64 flex-shrink-0 hidden md:block">
            @include('layouts.superadmin.components.sidebar')
        </aside>

        {{-- === AREA KONTEN (HEADER + MAIN) === --}}
        <div class="flex-1 min-w-0 flex flex-col">

            {{-- === HEADER (Sticky) === --}}
            <header class="sticky top-0 z-40 bg-white border-b border-gray-200 shadow-sm">
                <div class="px-4 md:px-6 py-3 flex justify-between items-center gap-4">
                    <h1 class="text-lg font-semibold text-slate-800">@yield('page_title', 'Dashboard')</h1>
                    <div class="flex items-center gap-3">
                        {{-- Area user dropdown atau notifikasi --}}
                        @yield('header_right')

                        {{-- Superadmin Profile & Quick Logout --}}
                        <div class="flex items-center gap-3 pl-3 border-l border-slate-200">
                            <div class="text-right hidden sm:block">
                                <span class="block text-xs font-bold text-slate-800 leading-tight">{{ auth()->user()->name ?? 'Superadmin' }}</span>
                                <span class="block text-[10px] text-orange-600 font-bold uppercase tracking-wider">Super Administrator</span>
                            </div>
                            <form action="{{ route('superadmin.logout') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" title="Keluar / Logout" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 border border-rose-200/80 rounded-xl transition duration-150 cursor-pointer shadow-xs">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span class="hidden sm:inline">Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- === AREA UTAMA === --}}
            <main class="flex-1 bg-gray-50 p-4 md:p-6 lg:p-8 overflow-y-auto">
                @yield('content')
            </main>
        </div>
    </div>

    @include('components.toast')
    @include('layouts.components.maintanance-modal')

    @stack('modals')
    @stack('scripts')
</body>
</html>
