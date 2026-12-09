{{-- resources/views/components/sidebar.blade.php --}}
<div class="sidebar-wrapper">
    <!-- Desktop & Tablet Sidebar -->
    <div class="hidden md:flex md:flex-col md:fixed md:inset-y-0 md:left-0 lg:w-64 md:w-52 md:bg-white md:border-r md:border-gray-200 md:shadow-sm">
        <!-- Logo -->
        <a href="{{ auth()->check() ? route('dashboard.home') : route('home') }}" class="block">
            <div class="flex items-center justify-center p-4 border-b border-gray-200">
                <img
                    src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}"
                    alt="Urban Office Logo"
                    class="h-24 w-auto"
                    style="max-height: 96px; width: auto;"
                    onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjQiIGhlaWdodD0iNjQiIHZpZXdCb3g9IjAgMCA2NCA2NCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjY0IiBoZWlnaHQ9IjY0IiByeD0iOCIgZmlsbD0iI0Y5N0EzNCIvPgo8dGV4dCB4PSIzMiIgeT0iMzgiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIyNCIgZm9udC13ZWlnaHQ9ImJvbGQiIGZpbGw9IndoaXRlIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5VTzwvdGV4dD4KPHN2Zz4='"
                />
            </div>
        </a>

        <!-- Menu Items -->
        <nav class="flex-1 p-3 lg:p-4 space-y-2">
            <template x-for="(item, index) in menuItems" :key="item.name">
                <div>
                    <!-- Dropdown Parent Items (e.g. Legalitas) -->
                    <template x-if="item.isDropdown">
                        <div>
                            <button
                                @click="toggleDropdown(item)"
                                :class="getDesktopButtonClass(item.name)"
                                class="w-full flex items-center justify-between px-3 lg:px-4 py-2.5 lg:py-3 text-sm font-medium rounded-lg transition-all duration-200 hover:bg-gray-50 hover:scale-[1.01] group"
                            >
                                <div class="flex items-center gap-3">
                                    <span :class="getIconClass(item.name)" x-html="item.icon"></span>
                                    <span :class="getTextClass(item.name)" x-text="item.name"></span>
                                </div>
                                <svg 
                                    class="w-4 h-4 text-gray-400 transition-transform duration-200"
                                    :class="item.isOpen ? 'rotate-180 text-orange-600' : ''"
                                    fill="none" 
                                    stroke="currentColor" 
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <!-- Sub-Items Accordion -->
                            <div 
                                x-show="item.isOpen" 
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 -translate-y-1"
                                class="pl-2.5 pr-1 py-1 space-y-1 border-l-2 border-orange-200 ml-5 my-1"
                            >
                                <template x-for="sub in item.subItems" :key="sub.name">
                                    <a :href="sub.href" @click="setActiveItem(item.name)" class="block">
                                        <div
                                            :class="isSubItemActive(sub.href) ? 'bg-orange-50 text-orange-600 font-bold' : 'text-gray-600 hover:text-orange-600 hover:bg-gray-50'"
                                            class="flex items-center gap-2 px-2.5 py-1.5 text-xs rounded-lg transition-all duration-150"
                                        >
                                            <span x-html="sub.icon" :class="isSubItemActive(sub.href) ? 'text-orange-600' : 'text-gray-400'"></span>
                                            <span x-text="sub.name"></span>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Regular Link Items -->
                    <template x-if="!item.isDropdown && !item.isAction">
                        <a :href="item.href" @click="setActiveItem(item.name)">
                            <button
                                :class="getDesktopButtonClass(item.name)"
                                class="w-full flex items-center gap-3 px-3 lg:px-4 py-2.5 lg:py-3 text-sm font-medium rounded-lg transition-all duration-200 hover:bg-gray-50 hover:scale-105 hover:shadow-sm group"
                            >
                                <span :class="getIconClass(item.name)" x-html="item.icon"></span>
                                <span :class="getTextClass(item.name)" x-text="item.name"></span>
                            </button>
                        </a>
                    </template>

                    <!-- Action Items (like Logout) -->
                    <template x-if="!item.isDropdown && item.isAction">
                        <button
                            @click="setActiveItem(item.name); (item.action ? item.action() : handleLogout())"
                            :class="getDesktopButtonClass(item.name)"
                            class="w-full flex items-center gap-3 px-3 lg:px-4 py-2.5 lg:py-3 text-sm font-medium rounded-lg transition-all duration-200 hover:bg-gray-50 hover:scale-105 hover:shadow-sm group cursor-pointer"
                        >
                            <span :class="getIconClass(item.name)" x-html="item.icon"></span>
                            <span :class="getTextClass(item.name)" x-text="item.name"></span>
                        </button>
                    </template>
                </div>
            </template>
        </nav>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 shadow-lg z-50">
        <nav class="relative flex justify-between items-center px-4 py-2">
            @auth
            <!-- Grup kiri (2 item: Sewa, Riwayat) -->
            <div class="flex gap-12 flex-1 justify-start">
                <template x-for="(item, index) in menuItems.slice(1, 3)" :key="item.name">
                    <div>
                        <template x-if="!item.isAction">
                            <a :href="item.href" @click="setActiveItem(item.name)">
                                <button :class="getMobileButtonClass(item.name)" class="flex flex-col items-center gap-2 text-xs font-medium transition-all duration-200">
                                    <span x-html="item.icon"></span>
                                    <span x-text="item.name"></span>
                                </button>
                            </a>
                        </template>
                        <template x-if="item.isAction">
                            <button
                                @click="setActiveItem(item.name); (item.action ? item.action() : handleLogout())"
                                :class="getMobileButtonClass(item.name)"
                                class="flex flex-col items-center gap-2 text-xs font-medium transition-all duration-200"
                            >
                                <span x-html="item.icon"></span>
                                <span x-text="item.name"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <!-- Logo di tengah -->
            <div class="absolute left-1/2 -translate-x-1/2">
                <a href="{{ route('dashboard.home') }}">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center shadow-lg bg-white">
                        <img
                            src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}"
                            alt="Urban Office Logo"
                            class="w-12 h-12 object-contain"
                            onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCA0OCA0OCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjQ4IiBoZWlnaHQ9IjQ4IiByeD0iOCIgZmlsbD0iI0Y5N0EzNCIvPgo8dGV4dCB4PSIyNCIgeT0iMjgiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxOCIgZm9udC13ZWlnaHQ9ImJvbGQiIGZpbGw9IndoaXRlIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5VTzwvdGV4dD4KPHN2Zz4='"
                        />
                    </div>
                </a>
            </div>

            <!-- Grup kanan (2 item: Kontrak, Logout) -->
            <div class="flex gap-12 flex-1 justify-end">
                <template x-for="item in menuItems.filter(i => ['Kontrak', 'Logout'].includes(i.name))" :key="item.name">
                    <div>
                        <template x-if="!item.isAction">
                            <a :href="item.href" @click="setActiveItem(item.name)">
                                <button :class="getMobileButtonClass(item.name)" class="flex flex-col items-center gap-2 text-xs font-medium transition-all duration-200">
                                    <span x-html="item.icon"></span>
                                    <span x-text="item.name"></span>
                                </button>
                            </a>
                        </template>
                        <template x-if="item.isAction">
                            <button
                                @click="setActiveItem(item.name); handleLogout()"
                                :class="getMobileButtonClass(item.name)"
                                class="flex flex-col items-center gap-2 text-xs font-medium transition-all duration-200 text-red-500 hover:text-red-600"
                            >
                                <span x-html="item.icon"></span>
                                <span x-text="item.name"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
            @else
            <!-- Mode Tamu / Guest (Beranda, Sewa, Logo di Tengah, Promo, Login) -->
            <div class="w-full flex items-center justify-between px-1 py-0.5">
                <div class="flex flex-1 justify-around items-center">
                    <a href="{{ route('home') }}" @click="setActiveItem('Beranda')">
                        <button :class="getMobileButtonClass('Beranda')" class="flex flex-col items-center gap-1 text-xs font-medium transition-all duration-200">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2L3 9v12h6v-7h6v7h6V9z"/>
                            </svg>
                            <span>Beranda</span>
                        </button>
                    </a>
                    <a href="{{ route('dashboard.booking') }}" @click="setActiveItem('Sewa')">
                        <button :class="getMobileButtonClass('Sewa')" class="flex flex-col items-center gap-1 text-xs font-medium transition-all duration-200">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M19 4h-2V2h-2v2H9V2H7v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zM5 20V8h14v12z"/>
                            </svg>
                            <span>Sewa</span>
                        </button>
                    </a>
                </div>

                <!-- Sektor Tengah: Logo Urban Office -->
                <div class="flex-shrink-0 mx-1">
                    <a href="{{ route('home') }}">
                        <div class="w-11 h-11 rounded-full flex items-center justify-center shadow-lg bg-white border border-gray-100">
                            <img
                                src="{{ asset('assets/LOGO_URBAN_OFFICE.png') }}"
                                alt="Urban Office Logo"
                                class="w-9 h-9 object-contain"
                                onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCA0OCA0OCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjQ4IiBoZWlnaHQ9IjQ4IiByeD0iOCIgZmlsbD0iI0Y5N0EzNCIvPgo8dGV4dCB4PSIyNCIgeT0iMjgiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxOCIgZm9udC13ZWlnaHQ9ImJvbGQiIGZpbGw9IndoaXRlIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5VTzwvdGV4dD4KPHN2Zz4='"
                            />
                        </div>
                    </a>
                </div>

                <div class="flex flex-1 justify-around items-center">
                    <a href="{{ route('deals') }}" @click="setActiveItem('Promo')">
                        <button :class="getMobileButtonClass('Promo')" class="flex flex-col items-center gap-1 text-xs font-medium transition-all duration-200">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58s1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41s-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/>
                            </svg>
                            <span>Promo</span>
                        </button>
                    </a>
                    <button
                        @click="handleLoginModal()"
                        class="flex flex-col items-center gap-1 text-xs font-medium transition-all duration-200 text-gray-500 hover:text-orange-500 cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M10 17l5-5-5-5v3H3v4h7v3zm9-14H5c-1.11 0-2 .9-2 2v4h2V5h14v14H5v-4H3v4c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/>
                        </svg>
                        <span>Login</span>
                    </button>
                </div>
            </div>
            @endauth
        </nav>
    </div>
</div>