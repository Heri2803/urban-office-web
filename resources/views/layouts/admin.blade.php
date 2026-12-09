<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') - Urban Office</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/LOGO_URBAN_OFFICE.png?v=1') }}">

    {{-- Vite --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    {{-- Font Awesome Icons --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        body, input, textarea, select, button {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .font-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
            letter-spacing: normal !important;
        }
    </style>

    @stack('styles')
</head>

<body class="antialiased bg-gray-50 text-gray-900">

    <div class="min-h-screen flex bg-gray-50" x-data="{ sidebarOpen: false }">

        {{-- SIDEBAR (Admin Navigation) --}}
        @include('layouts.admin.components.sidebar')

        {{-- OVERLAY (mobile) --}}
        <div 
            class="fixed inset-0 bg-black bg-opacity-50 z-30 md:hidden"
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false">
        </div>

        {{-- MAIN WRAPPER --}}
        <div class="flex-1 min-w-0 flex flex-col md:ml-64">

            {{-- HEADER --}}
            <header class="sticky top-0 z-40 ">
                <div class="px-4 md:px-6 bg-white rounded-xl shadow-sm border border-gray-200">
                    @include('layouts.admin.components.header-profile')
                </div>
            </header>

            {{-- MAIN CONTENT --}}
            <main class="flex-1 p-4 md:p-6 lg:p-8 bg-gray-50">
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
