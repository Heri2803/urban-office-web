<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Rekanan Notaris') - Urban Office Legal</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/LOGO_URBAN_OFFICE.png?v=1') }}">
    
    {{-- Fonts: Inter & Outfit --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    {{-- Alpine.js --}}
    <script src="//unpkg.com/alpinejs" defer></script>
    
    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        h1, h2, h3, h4, .font-heading {
            font-family: 'Outfit', sans-serif;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        /* Glassmorphism utilities */
        .glass-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
    </style>
    
    @stack('styles')
</head>
<body class="min-h-full antialiased bg-slate-50/60 text-slate-800 flex flex-col selection:bg-orange-500 selection:text-white">

    {{-- Alpine Data Store for Navigation & Global State --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('notarisApp', () => ({
                currentPage: '{{ optional(request()->route())->getName() ?? "dashboard" }}',
                mobileMenuOpen: false,
                isNotarisActive(route) {
                    return this.currentPage.startsWith(route);
                }
            }));
        });
    </script>

    <div x-data="notarisApp" class="min-h-screen flex flex-col">
        
        {{-- SIDEBAR COMPONENT --}}
        @include('layouts.notarispanel.components.sidebar')

        {{-- MAIN WRAPPER: margin-left for desktop (w-64 = 16rem) & strict min-h-screen --}}
        <div class="md:pl-64 flex flex-col flex-1 min-h-screen transition-all duration-300">
            
            {{-- HEADER PROFILE --}}
            <header class="sticky top-0 z-40 bg-white/80 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 py-3.5 shadow-xs">
                @include('layouts.notarispanel.components.header-profile')
            </header>

            {{-- FLASH ALERTS --}}
            <div class="px-4 sm:px-6 lg:px-8 pt-4">
                @include('layouts.notarispanel.components.alerts')
            </div>

            {{-- MAIN CONTENT AREA (Flex-1 expands to push footer to bottom) --}}
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6">
                @yield('content')
            </main>

            {{-- FOOTER (Always at bottom of window) --}}
            <footer class="mt-auto px-4 sm:px-6 lg:px-8 py-4 pb-20 md:pb-4 border-t border-slate-200/70 bg-white/60 text-xs text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-700 font-heading">URBAN OFFICE</span>
                    <span>•</span>
                    <span>Divisi Rekanan Notaris & Legalitas Terintegrasi</span>
                </div>
                <div>
                    Platform Perlindungan Hukum & Kemitraan Digital &copy; {{ date('Y') }} Urban Office.
                </div>
            </footer>
        </div>

    </div>

    @stack('scripts')
</body>
</html>
