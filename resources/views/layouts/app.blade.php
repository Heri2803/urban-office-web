<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Laravel App') }}</title>

    {{-- Favicon --}}
    <link rel="icon" type="image/png" href="{{ asset('/assets/LOGO_URBAN_OFFICE.png?v=1') }}">

    {{-- Tailwind CSS & Vite --}}
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')

    {{-- CSRF Token --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- AlpineJS (jika belum diimpor via app.js) --}}
    <script src="//unpkg.com/alpinejs" defer></script>

     {{-- ✅ STYLE GLOBAL - UPDATE INI SAJA --}}
    <style>
        [x-cloak] {
            display: none !important;
        }

        html, body {
            overflow-x: hidden !important;
            width: 100% !important;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        /* Skala tampilan desktop dibuat 90% agar tidak terasa terlalu besar
           (setara zoom browser 90%). Mobile & tablet tidak terpengaruh. */
        @media (min-width: 1024px) {
            html {
                zoom: 0.9;
            }
        }

        #info-section .info-card {
            min-width: 0;
            flex-shrink: 0;
        }

        /* ✅ SOLUSI UTAMA: Override margin bottom untuk mobile */
        @media (max-width: 767px) {
            /* Target semua halaman content */
            .flex-1.ml-0 {
                margin-bottom: 2.5rem !important; /* 96px - cukup untuk bottom nav */
            }

            /* Pastikan konten tidak tertutup */
            .md\:ml-60, .lg\:ml-64, .xl\:ml-64 {
                margin-left: 0 !important;
            }
        }

        /* Pastikan bottom nav tetap di atas */
        .sidebar-wrapper > div.md\:hidden {
            z-index: 9999 !important;
        }
    </style>

    @yield('head')

    {{-- ✅ Inisialisasi Alpine Data (HARUS di atas elemen x-data yang memakainya) --}}
    <script>
        document.addEventListener('alpine:init', () => {
    Alpine.data('layout', () => ({
        // Variabel Global
        isSidebarHidden: false,

        // Variabel Sidebar (Default Beranda, otomatis disinkronkan di init() sesuai URL aktif)
        activeItem: 'Beranda',
        isSidebarOpen: true,

        @auth
        menuItems: [
            {
                name: 'Beranda',
                href: '/dashboard/home',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L3 9v12h6v-7h6v7h6V9z"/>
                    </svg>`
            },
            {
                name: 'Sewa',
                href: '/dashboard/bookingform',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M19 4h-2V2h-2v2H9V2H7v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zM5 20V8h14v12z"/>
                    </svg>`
            },
            {
                name: 'Mitra',
                href: '/dashboard/mitra',
                isAction: false,
                icon: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512" class="w-5 h-5" fill="currentColor">
                  <path d="M144 0a80 80 0 1 1 0 160A80 80 0 1 1 144 0zM512 0a80 80 0 1 1 0 160A80 80 0 1 1 512 0zM0 298.7C0 239.8 47.8 192 106.7 192h42.7c15.9 0 31 3.5 44.6 9.7c-1.3 7.2-1.9 14.7-1.9 22.3c0 38.2 16.8 72.5 43.3 96c-.2 0-.4 0-.7 0H21.3C9.6 320 0 310.4 0 298.7zM405.3 320c-.2 0-.4 0-.7 0c26.6-23.5 43.3-57.8 43.3-96c0-7.6-.7-15-1.9-22.3c13.6-6.3 28.7-9.7 44.6-9.7h42.7C592.2 192 640 239.8 640 298.7c0 11.8-9.6 21.3-21.3 21.3H405.3zM224 224a96 96 0 1 1 192 0 96 96 0 1 1 -192 0zM128 485.3C128 411.7 187.7 352 261.3 352H378.7C452.3 352 512 411.7 512 485.3c0 14.7-11.9 26.7-26.7 26.7H154.7c-14.7 0-26.7-11.9-26.7-26.7z"/>
                </svg>`
            },
            {
                name: 'Kontrak',
                href: '/customer/contracts',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                    </svg>`
            },
            {
                name: 'Cafe',
                href: '/dashboard/cafe',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M2 21v-2h18v2H2zm2-4V3h14a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3h-2v2a3 3 0 0 1-3 3H4zm12-7h2a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-2v5z"/>
                    </svg>`
            },
            {
                name: 'Akun',
                href: '/dashboard/profile',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>`
            },
            {
                name: 'Logout',
                isAction: true,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M16 9V7a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v10a5 5 0 0 0 5 5h4a5 5 0 0 0 5-5v-2h-2v2a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v2h2z"/>
                    </svg>`
            }
        ],
        @else
        menuItems: [
            {
                name: 'Beranda',
                href: '/',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L3 9v12h6v-7h6v7h6V9z"/>
                    </svg>`
            },
            {
                name: 'Sewa',
                href: '/dashboard/bookingform',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M19 4h-2V2h-2v2H9V2H7v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zM5 20V8h14v12z"/>
                    </svg>`
            },
            {
                name: 'Promo',
                href: '/deals',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58s1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41s-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/>
                    </svg>`
            },
            {
                name: 'Cafe',
                href: '/dashboard/cafe',
                isAction: false,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M2 21v-2h18v2H2zm2-4V3h14a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3h-2v2a3 3 0 0 1-3 3H4zm12-7h2a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-2v5z"/>
                    </svg>`
            },
            {
                name: 'Login',
                isAction: true,
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M10 17l5-5-5-5v3H3v4h7v3zm9-14H5c-1.11 0-2 .9-2 2v4h2V5h14v14H5v-4H3v4c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/>
                    </svg>`
            }
        ],
        @endauth

        showLegalitasMobileModal: false,

        showLegalitasMobileModal: false,

        init() {
            // Action Handler (Logout / Login Google Modal)
            this.menuItems = this.menuItems.map(item => {
                if (item.isAction && item.name === 'Logout') {
                    item.action = () => this.handleLogout();
                } else if (item.isAction && item.name === 'Login') {
                    item.action = () => this.handleLoginModal();
                }
                return item;
            });

            // Set Active Menu & auto-expand dropdown if on legalitas or notaris path
            const currentPath = window.location.pathname;
            const active = this.menuItems.find(item => {
                if (item.isDropdown && item.subItems) {
                    const match = item.subItems.find(sub => currentPath === sub.href || (sub.href !== '/' && currentPath.startsWith(sub.href)) || (sub.href === '/customer/legalitas' && currentPath.startsWith('/dashboard/legalitas')));
                    if (match) {
                        item.isOpen = true;
                        return true;
                    }
                }
                return item.href === currentPath;
            });
            if (active) this.activeItem = active.name;

            // Load Sidebar State
            const savedState = localStorage.getItem('sidebarOpen');
            if (savedState !== null) {
                this.isSidebarOpen = JSON.parse(savedState);
            }
        },

        toggleDropdown(item) {
            item.isOpen = !item.isOpen;
        },

        isSubItemActive(subHref) {
            const currentPath = window.location.pathname;
            return currentPath === subHref || 
                   (subHref !== '/' && currentPath.startsWith(subHref)) || 
                   (subHref === '/customer/legalitas' && currentPath.startsWith('/dashboard/legalitas'));
        },

        // ✅ TAMBAHKAN FUNGSI INI
        setActiveItem(itemName) {
            this.activeItem = itemName;
            localStorage.setItem('activeMenuItem', itemName);
        },

        toggleSidebar() {
            this.isSidebarOpen = !this.isSidebarOpen;
            localStorage.setItem('sidebarOpen', JSON.stringify(this.isSidebarOpen));
        },

        handleLogout() {
            this.setActiveItem('Logout');
            sessionStorage.removeItem('unreadToastShown');

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/logout';

            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;

            form.appendChild(csrfInput);
            document.body.appendChild(form);
            form.submit();
        },

        handleLoginModal() {
            window.dispatchEvent(new CustomEvent('open-google-modal'));
        },

        getDesktopButtonClass(name) {
            return this.activeItem === name
                ? 'bg-orange-100 text-orange-600'
                : 'text-gray-700 hover:bg-gray-50';
        },

        getIconClass(name) {
            return this.activeItem === name
                ? 'text-orange-600'
                : 'text-gray-400 group-hover:text-gray-500';
        },

        getTextClass(name) {
            return this.activeItem === name
                ? 'text-orange-600'
                : 'text-gray-900 group-hover:text-gray-700';
        },

        getMobileButtonClass(name) {
            return this.activeItem === name
                ? 'text-orange-600'
                : 'text-gray-500 hover:text-orange-500';
        },
    }));
});
    </script>
    @stack('styles')
</head>

<body class="antialiased bg-gray-50 text-gray-900" x-data="layout">

    {{-- Sidebar (ELEMEN x-data HARUS ADA SETELAH SCRIPT DEFINISINYA) --}}
    <div class="sidebar-wrapper">
        @include('layouts.components.sidebar')
    </div>

    {{-- Content --}}
    <div class="content-wrapper">
        @yield('content')
    </div>

    {{-- ✅ Footer & komponen tambahan --}}
    @yield('footer')
    @include('layouts.components.maintanance-modal')
    @include('layouts.components.commingsoon-modal')
    {{-- @include('layouts.components.promo-modal') --}}

    {{-- ✅ TAMBAHKAN INI UNTUK MENAMPILKAN TOAST NOTIFIKASI SURAT --}}
    @include('layouts.components.notification-manager')

    {{-- ✅ REUSABLE GLOBAL TOAST NOTIFICATION COMPONENT --}}
    <x-toast />

    {{-- Modal Login/Register Global untuk Tamu (di luar Booking Form yang sudah punya modal checkout JIT) --}}
    @if(!Auth::check() && !request()->routeIs('dashboard.booking'))
        @include('layouts.components.guest-auth-modal')
    @endif

    @stack('scripts')

</body>
</html>