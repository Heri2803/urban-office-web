@extends('layouts.app')

@section('title', 'Urban Cafe - Pemesanan Kopi & Makanan')

@section('content')
<div class="flex min-h-screen bg-slate-50/70 w-full overflow-x-hidden" x-data="foreCafeApp()" x-init="init()">
    
    {{-- Midtrans Snap SDK --}}
    <script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" 
            data-client-key="{{ config('midtrans.client_key') }}"></script>

    {{-- Main Content Area (With correct desktop sidebar offset & zero mobile overflow) --}}
    <div class="flex-1 min-w-0 w-full max-w-full ml-0 md:ml-60 lg:ml-64 xl:ml-64 p-3 sm:p-5 md:p-7 pb-36 md:pb-28 overflow-x-hidden transition-all duration-300">
        
        <div class="max-w-6xl mx-auto space-y-4 sm:space-y-6 w-full min-w-0">

            @if(isset($cafeDisabled) && $cafeDisabled)
                {{-- Status Cafe Tutup --}}
                <div class="max-w-md mx-auto py-20 px-4 text-center bg-white rounded-3xl border border-slate-200/80 shadow-xs">
                    <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Operasional Cafe Sedang Tutup</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Layanan cafe di cabang ini sedang tidak menerima pesanan.</p>
                    <a href="{{ route('dashboard.home') }}" class="inline-block mt-5 px-5 py-2.5 rounded-xl bg-orange-500 text-white font-bold text-xs shadow-md">
                        Kembali ke Dashboard
                    </a>
                </div>
            @else

                {{-- 1. FORE-STYLE TOP HEADER CARD --}}
                <div class="bg-white rounded-3xl p-3.5 sm:p-5 border border-slate-200/80 shadow-xs space-y-3.5 sm:space-y-4 w-full min-w-0">
                    
                    {{-- Baris Atas: Outlet / Store Selector & Jam Buka --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400">Pemesanan di Outlet:</span>
                                <form method="GET" action="{{ route('dashboard.cafe') }}" class="m-0 mt-0.5">
                                    <div class="relative inline-block max-w-full">
                                        <select name="location_id" 
                                                onchange="this.form.submit()" 
                                                class="font-black text-xs sm:text-sm text-slate-900 bg-transparent pr-7 py-0.5 appearance-none focus:outline-none cursor-pointer border-b border-dashed border-orange-400 hover:text-orange-600 transition truncate max-w-full">
                                            @foreach($availableLocations as $loc)
                                                <option value="{{ $loc->id }}" {{ $selectedLocation->id == $loc->id ? 'selected' : '' }}>
                                                    {{ $loc->name }} {{ $loc->is_cafe_enabled ? '' : '(Cafe Tutup)' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <svg class="w-3.5 h-3.5 text-orange-600 absolute right-1 top-1.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Status Buka & Estimasi (Fore Style Tag) --}}
                        <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
                            @if($isCafeOpen)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    Cafe Buka • Siap 10-15 mnt
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
                                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                    Cafe Sedang Tutup
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Baris Bawah: FORE-STYLE DELIVERY TYPE SEGMENTED CONTROL --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full min-w-0">
                        <div class="grid grid-cols-2 p-1 bg-slate-100 rounded-2xl w-full sm:w-auto sm:inline-grid">
                            {{-- Tab 1: Pick Up / Ambil Sendiri --}}
                            <button type="button"
                                    @click="deliveryType = 'dine_in'"
                                    :class="deliveryType === 'dine_in' ? 'bg-white text-slate-900 font-extrabold shadow-xs' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                                    class="px-2.5 sm:px-4 py-2 rounded-xl text-xs flex items-center justify-center gap-1.5 sm:gap-2 transition-all cursor-pointer">
                                <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                <span class="truncate">Pick Up (Ambil)</span>
                            </button>

                            {{-- Tab 2: Antar ke Ruangan --}}
                            <button type="button"
                                    @click="deliveryType = 'room_delivery'"
                                    :class="deliveryType === 'room_delivery' ? 'bg-white text-slate-900 font-extrabold shadow-xs' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                                    class="px-2.5 sm:px-4 py-2 rounded-xl text-xs flex items-center justify-center gap-1.5 sm:gap-2 transition-all cursor-pointer">
                                <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span class="truncate">Antar Ruangan</span>
                            </button>
                        </div>

                        {{-- Info Ruangan Terpilih jika mode Antar Ruangan --}}
                        <div x-show="deliveryType === 'room_delivery'" x-cloak class="text-xs text-slate-600 flex items-center gap-2">
                            @guest
                                <button type="button"
                                        @click="persistCart(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: '{{ route('dashboard.cafe', [], false) }}?location_id={{ $selectedLocation->id ?? 0 }}' } }))"
                                        class="text-[11px] font-semibold text-orange-700 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-xl border border-orange-200 transition cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                                    <span>Login dulu untuk cek &amp; pilih ruangan aktif Anda</span>
                                </button>
                            @else
                                @if($activeBookings->isNotEmpty())
                                    <span class="text-slate-400 font-semibold text-[11px] shrink-0">Tujuan Ruang:</span>
                                    <div class="relative inline-block">
                                        <select x-model="selectedBookingId" class="bg-white border border-orange-300 hover:border-orange-500 rounded-xl pl-3 pr-8 py-1.5 text-xs font-bold text-slate-800 shadow-2xs focus:outline-none focus:ring-1 focus:ring-orange-500 appearance-none cursor-pointer">
                                            @foreach($activeBookings as $b)
                                                <option value="{{ $b->id }}">
                                                    {{ $b->room_type }}{{ $b->room ? ' (Ruang ' . $b->room->room_number . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <svg class="w-3.5 h-3.5 text-orange-500 absolute right-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                @else
                                    <div class="bg-amber-50 border border-amber-200 rounded-2xl px-3 py-2 text-[11px] text-amber-900 flex flex-wrap items-center gap-2">
                                        <span class="font-semibold">
                                            Belum ada booking ruangan yang aktif pada jam ini di cabang ini.
                                        </span>
                                        <a href="{{ route('dashboard.booking') }}"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold transition">
                                            Pesan Ruangan Dulu
                                        </a>
                                        <button type="button" @click="deliveryType = 'dine_in'"
                                                class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white border border-amber-300 hover:bg-amber-100 text-amber-900 font-bold transition cursor-pointer">
                                            Ambil di Bar (Pick Up)
                                        </button>
                                    </div>
                                @endif
                            @endguest
                        </div>
                    </div>

                </div>

                {{-- Banner Pemberitahuan jika Cafe Cabang Tutup (Mode Read-Only) --}}
                @if(!$isCafeOpen)
                    <div class="bg-gradient-to-r from-amber-50 to-orange-50/80 border border-amber-200/90 rounded-3xl p-4 sm:p-5 flex items-start gap-3.5 shadow-2xs">
                        <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div class="text-xs space-y-1">
                            <h4 class="font-black text-slate-900 text-sm">Operasional Cafe Cabang Ini Sedang Nonaktif</h4>
                            <p class="text-slate-600 leading-relaxed">
                                Pemesanan makanan & minuman di cabang <strong>{{ $selectedLocation->name }}</strong> sedang ditutup sementara oleh pengelola. Anda tetap dapat menjelajahi seluruh katalog menu di bawah ini.
                            </p>
                        </div>
                    </div>
                @endif

                {{-- 2. FORE-STYLE SEARCH & STICKY CATEGORY NAV --}}
                <div class="space-y-3 sticky top-0 z-20 bg-slate-50/95 backdrop-blur-md pt-2 pb-1 w-full min-w-0">
                    {{-- Minimalist Search Input --}}
                    <div class="relative w-full">
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Cari menu kopi, minuman, toast, makanan..."
                               class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200/90 rounded-2xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-2xs transition">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <button x-show="searchQuery" @click="searchQuery = ''" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold p-0.5">✕</button>
                    </div>

                    {{-- Horizontal Category Pills (Fore Style) --}}
                    <div class="flex items-center gap-2 overflow-x-auto py-0.5 w-full min-w-0" style="scrollbar-width: none; -ms-overflow-style: none;">
                        <button @click="setCategory('all')"
                                :class="activeCategory === 'all' ? 'bg-slate-900 text-white font-bold shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-300 font-semibold'"
                                class="px-4 py-2 rounded-full text-xs shrink-0 transition-all cursor-pointer">
                            Semua (<span x-text="menuList.length"></span>)
                        </button>
                        <button @click="setCategory('minuman')"
                                :class="activeCategory === 'minuman' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-300 font-semibold'"
                                class="px-4 py-2 rounded-full text-xs shrink-0 transition-all cursor-pointer">
                            Kopi & Minuman
                        </button>
                        <button @click="setCategory('makanan')"
                                :class="activeCategory === 'makanan' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-300 font-semibold'"
                                class="px-4 py-2 rounded-full text-xs shrink-0 transition-all cursor-pointer">
                            Makanan Berat
                        </button>
                        <button @click="setCategory('snack')"
                                :class="activeCategory === 'snack' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-300 font-semibold'"
                                class="px-4 py-2 rounded-full text-xs shrink-0 transition-all cursor-pointer">
                            Snack & Toast
                        </button>
                        <button @click="setCategory('paket')"
                                :class="activeCategory === 'paket' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-300 font-semibold'"
                                class="px-4 py-2 rounded-full text-xs shrink-0 transition-all cursor-pointer">
                            Paket Bento
                        </button>
                    </div>
                </div>

                {{-- 3. FORE-STYLE PRODUCT LIST (Clean Horizontal / Compact 2-Col Grid) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4 pt-1 w-full min-w-0">
                    <template x-for="item in filteredMenuList" :key="item.id">
                        <div class="bg-white rounded-3xl p-3 sm:p-4 border border-slate-200/80 shadow-xs hover:shadow-md transition-all flex gap-3 sm:gap-3.5 items-center justify-between group w-full min-w-0"
                             :class="{ 'opacity-90 bg-slate-50/50': !canOrder(item) }">
                            
                            {{-- Info Menu (Kiri) --}}
                            <div class="flex-1 min-w-0 pr-1 flex flex-col justify-between self-stretch">
                                <div>
                                    <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md shrink-0"
                                              :class="{
                                                  'bg-amber-100 text-amber-800': item.category === 'minuman',
                                                  'bg-rose-100 text-rose-800': item.category === 'makanan',
                                                  'bg-yellow-100 text-yellow-800': item.category === 'snack',
                                                  'bg-orange-100 text-orange-800': item.category === 'paket' || !['minuman','makanan','snack'].includes(item.category)
                                              }"
                                              x-text="item.category">
                                        </span>

                                        {{-- Status Badge Habis / Sold Out jika stok kosong --}}
                                        <template x-if="isMenuSoldOut(item)">
                                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 shrink-0">
                                                Sold Out / Habis
                                            </span>
                                        </template>
                                    </div>
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-orange-600 transition leading-snug line-clamp-1" x-text="item.name"></h3>
                                    <p class="text-[11px] text-slate-500 line-clamp-2 mt-1 leading-relaxed" x-text="item.description || 'Racikan istimewa barista Urban Cafe.'"></p>
                                </div>

                                <div class="mt-2.5 sm:mt-3 flex items-center justify-between">
                                    <span class="text-xs sm:text-sm font-black text-slate-900" x-text="formatRupiah(item.price)"></span>
                                </div>
                            </div>

                            {{-- Foto & Stepper (Kanan) --}}
                            <div class="flex flex-col items-center gap-2 shrink-0">
                                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl overflow-hidden bg-slate-100 border border-slate-100 relative shrink-0">
                                    <img :src="item.image_url" :alt="item.name" x-on:error="$event.target.src='https://images.unsplash.com/photo-1541167760496-1628856ab772?w=400&auto=format&fit=crop&q=80'" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    
                                    {{-- Overlay jika tidak dapat dipesan --}}
                                    <template x-if="!canOrder(item)">
                                        <div class="absolute inset-0 bg-slate-950/40 backdrop-blur-[1px] flex items-center justify-center p-1 text-center">
                                            <span class="text-[9px] sm:text-[10px] font-bold text-white bg-slate-900/80 px-1.5 py-0.5 rounded-md shadow-xs"
                                                  x-text="isMenuSoldOut(item) ? 'Sold Out' : 'Tutup'">
                                            </span>
                                        </div>
                                    </template>
                                </div>

                                {{-- FORE-STYLE BUTTON / COUNTER --}}
                                <div class="w-full flex justify-center">
                                    {{-- Disabled state saat cafe tutup atau menu habis --}}
                                    <template x-if="!canOrder(item)">
                                        <button type="button"
                                                disabled
                                                class="px-2.5 py-1.5 sm:px-3 sm:py-1.5 rounded-full bg-slate-100 text-slate-400 border border-slate-200 text-[10px] sm:text-[11px] font-bold flex items-center gap-1 cursor-not-allowed select-none opacity-80"
                                                :title="!isCafeOpen ? 'Cafe cabang sedang ditutup' : 'Menu ini sedang habis'">
                                            <span>🔒</span>
                                            <span x-text="isMenuSoldOut(item) ? 'Sold Out' : 'Tutup'"></span>
                                        </button>
                                    </template>

                                    {{-- Interactive State (Hanya jika canOrder = true) --}}
                                    <template x-if="canOrder(item)">
                                        <div>
                                            {{-- Saat belum dipilih (Qty = 0): Tampil Tombol + Tambah --}}
                                            <template x-if="getCartQty(item.id) === 0">
                                                <button type="button"
                                                        @click="updateCart(item.id, 1)"
                                                        class="px-3 py-1.5 sm:px-3.5 sm:py-1.5 rounded-full bg-orange-50 hover:bg-orange-500 text-orange-600 hover:text-white border border-orange-200 hover:border-orange-500 text-[11px] font-bold transition-all shadow-2xs flex items-center gap-1 cursor-pointer whitespace-nowrap">
                                                    <span>+ Tambah</span>
                                                </button>
                                            </template>

                                            {{-- Saat sudah ada di keranjang: Stepper [-] [qty] [+] --}}
                                            <template x-if="getCartQty(item.id) > 0">
                                                <div class="flex items-center gap-1.5 bg-slate-900 text-white rounded-full px-1.5 py-1 shadow-xs">
                                                    <button type="button"
                                                            @click="updateCart(item.id, -1)"
                                                            class="w-5 h-5 rounded-full bg-slate-800 hover:bg-slate-700 text-white font-black text-xs flex items-center justify-center transition cursor-pointer">
                                                        -
                                                    </button>
                                                    <span class="text-xs font-black text-white w-4 text-center" x-text="getCartQty(item.id)"></span>
                                                    <button type="button"
                                                            @click="updateCart(item.id, 1)"
                                                            class="w-5 h-5 rounded-full bg-orange-500 hover:bg-orange-600 text-white font-black text-xs flex items-center justify-center transition cursor-pointer">
                                                        +
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        </div>
                    </template>

                    {{-- Empty State --}}
                    <div x-show="filteredMenuList.length === 0" class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200">
                        <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">Menu tidak ditemukan</h3>
                        <p class="text-xs text-slate-400 mt-1">Belum ada menu yang cocok dengan filter ini.</p>
                    </div>
                </div>

                {{-- 4. FORE-STYLE FLOATING BOTTOM CART BAR --}}
                <div class="fixed bottom-20 md:bottom-6 left-3 right-3 sm:left-4 sm:right-4 md:left-auto md:right-8 md:w-96 z-40 transition-all duration-300 max-w-md mx-auto"
                     x-show="cartTotalCount > 0"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-6"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-cloak>
                    
                    <div class="bg-slate-900/95 backdrop-blur-md text-white rounded-3xl p-3.5 shadow-2xl border border-slate-700/80 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-orange-500 text-white flex items-center justify-center relative shadow-md">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                <span class="absolute -top-1.5 -right-1.5 bg-rose-500 text-white text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center border-2 border-slate-900" x-text="cartTotalCount"></span>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400">Total (<span x-text="cartTotalCount + ' item'"></span>)</p>
                                <p class="text-sm font-black text-white" x-text="formatRupiah(cartTotalPrice)"></p>
                            </div>
                        </div>

                        <button type="button"
                                @click="isCheckoutOpen = true"
                                class="px-5 py-2.5 rounded-2xl bg-orange-500 hover:bg-orange-600 active:scale-95 text-white font-bold text-xs shadow-md shadow-orange-500/25 flex items-center gap-2 transition cursor-pointer">
                            <span>Checkout</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- 5. FORE-STYLE CHECKOUT DRAWER / MODAL --}}
                <template x-teleport="body">
                <div x-show="isCheckoutOpen"
                     x-cloak
                     style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; margin: 0; z-index: 10005; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px); -webkit-backdrop-filter: blur(2px);"
                     class="overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4">
                    
                    <div @click.away="isCheckoutOpen = false"
                         class="bg-white rounded-t-3xl sm:rounded-3xl max-w-lg w-full p-5 sm:p-7 shadow-2xl border border-slate-200/90 max-h-[90vh] overflow-y-auto space-y-4 animate-in slide-in-from-bottom duration-250">
                        
                        {{-- Modal Header --}}
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center font-bold text-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                </div>
                                <div>
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Rincian Pesanan Cafe</h3>
                                    <p class="text-[11px] text-slate-500">Cabang {{ $selectedLocation->name }}</p>
                                </div>
                            </div>
                            <button type="button" @click="isCheckoutOpen = false" class="text-gray-400 hover:text-gray-600 p-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        {{-- Mode Pengantaran Aktif --}}
                        <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/80 flex flex-col gap-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Metode Pengiriman:</span>
                                <span class="font-bold text-slate-900" x-text="deliveryType === 'room_delivery' ? 'Antar ke Ruangan' : 'Ambil di Cafe (Pick Up)'"></span>
                            </div>
                            <template x-if="deliveryType === 'room_delivery' && getSelectedRoomLabel()">
                                <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60 text-[11px]">
                                    <span class="text-slate-500 font-medium">Tujuan Antar:</span>
                                    <span class="font-black text-orange-600" x-text="getSelectedRoomLabel()"></span>
                                </div>
                            </template>
                            <template x-if="deliveryType === 'room_delivery' && !isAuthenticated">
                                <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60 text-[11px]">
                                    <span class="text-slate-500 font-medium">Tujuan Antar:</span>
                                    <span class="font-semibold text-orange-600">Login dulu untuk cek ruangan aktif Anda</span>
                                </div>
                            </template>
                            <template x-if="deliveryType === 'room_delivery' && isAuthenticated && !selectedBookingId">
                                <div class="mt-1 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 space-y-2">
                                    <p class="font-semibold leading-snug">
                                        Belum ada booking ruangan yang aktif pada jam ini di cabang ini. Silakan pesan ruangan dulu atau ganti menjadi Ambil di Bar.
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('dashboard.booking') }}"
                                           class="px-2.5 py-1 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold transition">
                                            Pesan Ruangan Dulu
                                        </a>
                                        <button type="button" @click="deliveryType = 'dine_in'"
                                                class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 hover:bg-amber-100 text-amber-900 font-bold transition cursor-pointer">
                                            Ganti ke Ambil di Bar
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- List Item di Keranjang --}}
                        <div class="space-y-2.5 max-h-48 overflow-y-auto no-scrollbar pr-1">
                            <template x-for="item in cartItemsList" :key="item.id">
                                <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 last:border-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-orange-600" x-text="item.qty + 'x'"></span>
                                        <span class="text-slate-800 font-semibold" x-text="item.name"></span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="font-bold text-slate-900" x-text="formatRupiah(item.qty * item.price)"></span>
                                        <div class="flex items-center gap-1">
                                            <button @click="updateCart(item.id, -1)" class="w-5 h-5 rounded bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 flex items-center justify-center">-</button>
                                            <button @click="updateCart(item.id, 1)" class="w-5 h-5 rounded bg-orange-500 hover:bg-orange-600 text-xs font-bold text-white flex items-center justify-center">+</button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Info Cabang Khusus Klaim Voucher Minuman --}}
                        <div x-show="isAuthenticated && eligibleVouchers.length > 0 && !canClaimVoucherHere" x-cloak
                             class="bg-amber-50 border border-amber-200 rounded-2xl p-3 text-xs text-amber-800 space-y-1">
                            <p class="font-bold">Klaim voucher minuman saat ini hanya tersedia di outlet {{ $voucherClaimOutletName ?? 'Urban Office - Merr' }}.</p>
                            @if(!empty($monthlyVoucherPool['location_id']))
                                <a href="{{ route('dashboard.cafe', ['location_id' => $monthlyVoucherPool['location_id']]) }}"
                                   class="inline-block font-extrabold text-orange-600 hover:underline">
                                    Pindah ke {{ $voucherClaimOutletName ?? 'Urban Office - Merr' }} &rarr;
                                </a>
                            @endif
                        </div>

                        {{-- Pilih Voucher Minuman Aktif (Customer) --}}
                        <div x-show="isAuthenticated && canClaimVoucherHere && eligibleVouchers.length > 0 && (usableVouchers.length > 0 || blockedVoucherInfo)" x-cloak
                             class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-xs font-extrabold text-emerald-900">Gunakan Voucher Minuman</label>
                                <span class="text-xs font-bold text-emerald-700" x-show="usableVouchers.length > 0" x-text="usableVouchers.length + ' tersedia'"></span>
                            </div>
                            <template x-if="usableVouchers.length > 0">
                                <div class="space-y-1.5">
                                    <select x-model="selectedVoucherId"
                                            class="w-full bg-white border border-emerald-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-emerald-500">
                                        <option value="">-- Tidak memakai voucher --</option>
                                        <template x-for="v in usableVouchers" :key="v.id">
                                            <option :value="v.id"
                                                    x-text="v.source_label + ' (' + v.available_label + ') • Hemat ' + formatRupiah(v.calcDiscount)"></option>
                                        </template>
                                    </select>
                                    <p x-show="selectedVoucherMeta && selectedVoucherMeta.user_available > selectedVoucherMeta.available_now"
                                       class="text-xs font-semibold text-amber-700"
                                       x-text="'Saldo voucher Anda ' + (selectedVoucherMeta.quota_unit === 'cup' ? selectedVoucherMeta.user_available + ' cup' : formatRupiah(selectedVoucherMeta.user_available)) + ', dibatasi sisa kuota promo bulan ini (' + selectedVoucherMeta.available_label + ').'"></p>
                                </div>
                            </template>
                            <p x-show="usableVouchers.length === 0 && blockedVoucherInfo" class="text-xs font-semibold text-rose-700" x-text="blockedVoucherInfo"></p>
                            <p x-show="voucherPreview.discount > 0" class="text-xs font-semibold text-emerald-700"
                               x-text="'Potongan otomatis diterapkan: - ' + formatRupiah(voucherPreview.discount)"></p>
                        </div>

                        {{-- Catatan Pesanan --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                            <input type="text"
                                   x-model="orderNotes"
                                   placeholder="Contoh: Less ice & sugar, pisah sambal, antar jam 11:30..."
                                   class="w-full bg-slate-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500">
                        </div>

                        {{-- Ringkasan Biaya --}}
                        <div class="border-t border-gray-200 pt-3 space-y-1.5 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal Menu</span>
                                <span class="font-bold text-slate-800" x-text="formatRupiah(cartTotalPrice)"></span>
                            </div>
                            <div class="flex justify-between text-emerald-700" x-show="voucherPreview.discount > 0" x-cloak>
                                <span>Potongan Voucher Minuman</span>
                                <span class="font-bold" x-text="'- ' + formatRupiah(voucherPreview.discount)"></span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Biaya Layanan Antar</span>
                                <span class="text-emerald-600 font-bold">GRATIS</span>
                            </div>
                            <div class="flex justify-between font-black text-slate-900 text-sm sm:text-base pt-1.5 border-t border-gray-100">
                                <span>Total Pembayaran</span>
                                <span :class="voucherPreview.payable === 0 && voucherPreview.discount > 0 ? 'text-emerald-600' : 'text-orange-600'"
                                      x-text="voucherPreview.payable === 0 && voucherPreview.discount > 0 ? 'Rp 0 (Voucher)' : formatRupiah(voucherPreview.payable)"></span>
                            </div>
                        </div>

                        {{-- Tombol Bayar via Midtrans / Klaim Rp 0 --}}
                        <button type="button"
                                @click="submitCheckout()"
                                :disabled="isSubmitting"
                                :class="voucherPreview.payable === 0 && voucherPreview.discount > 0 ? 'from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 shadow-emerald-500/25' : 'from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 shadow-orange-500/25'"
                                class="w-full bg-gradient-to-r disabled:opacity-50 active:scale-98 text-white font-black py-3 sm:py-3.5 rounded-2xl text-xs sm:text-sm shadow-lg flex items-center justify-center gap-2 transition cursor-pointer">
                            <span x-show="!isSubmitting"
                                  x-text="voucherPreview.payable === 0 && voucherPreview.discount > 0 ? 'Klaim Gratis dengan Voucher' : 'Bayar Sekarang'"></span>
                            <span x-show="isSubmitting" class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Memproses Pesanan...
                            </span>
                        </button>
                    </div>

                </div>
                </template>

            @endif

        </div>

    </div>

</div>

{{-- Alpine.js Fore-Style Cafe App Logic --}}
<script>
function foreCafeApp() {
    return {
        menuList: @json($menus ?? []),
        eligibleVouchers: @json($eligibleVouchers ?? []),
        canClaimVoucherHere: {{ !empty($canClaimVoucherHere) ? 'true' : 'false' }},
        selectedVoucherId: '',
        isCafeOpen: {{ $isCafeOpen ? 'true' : 'false' }},
        isAuthenticated: {{ auth()->check() ? 'true' : 'false' }},
        activeCategory: 'all',
        searchQuery: '',
        cart: {}, // { menuId: qty }
        isCheckoutOpen: false,
        deliveryType: '{{ !empty($activeBookings) && $activeBookings->isNotEmpty() ? "room_delivery" : "dine_in" }}',
        selectedBookingId: '{{ !empty($activeBookings) && $activeBookings->isNotEmpty() ? $activeBookings->first()->id : "" }}',
        activeBookingsMap: {
            @foreach($activeBookings as $b)
                '{{ $b->id }}': '{{ addslashes($b->room_type . ($b->room ? " (Ruang " . $b->room->room_number . ")" : "")) }}',
            @endforeach
        },
        orderNotes: '',
        isSubmitting: false,

        notify(message, type = 'error', title = null) {
            if (typeof window.showToast === 'function') {
                window.showToast({ type, message, title });
            }
        },

        getSelectedRoomLabel() {
            return this.activeBookingsMap[this.selectedBookingId] || '';
        },

        isMenuSoldOut(item) {
            return Boolean(!item || !item.is_available || item.is_sold_out);
        },

        canOrder(item) {
            return this.isCafeOpen && !this.isMenuSoldOut(item);
        },

        init() {
            try {
                const saved = sessionStorage.getItem('urban_cafe_cart_{{ $selectedLocation->id ?? 0 }}');
                if (saved) {
                    this.cart = JSON.parse(saved);
                }
            } catch (e) {}

            // Auto-pilih voucher bila datang dari link My Vouchers / Beranda (?voucher_id=...)
            const params = new URLSearchParams(window.location.search);
            if (params.get('voucher_id')) {
                this.selectedVoucherId = String(params.get('voucher_id'));
            }
            // Auto-buka ringkasan checkout setelah Guest selesai login JIT
            if (params.get('open_checkout') === '1' && this.isAuthenticated && this.cartTotalCount > 0) {
                this.isCheckoutOpen = true;
            }
        },

        get filteredMenuList() {
            return this.menuList.filter(item => {
                const matchCategory = (this.activeCategory === 'all') || (item.category === this.activeCategory);
                const query = this.searchQuery.toLowerCase().trim();
                const matchSearch = !query || 
                    (item.name && item.name.toLowerCase().includes(query)) ||
                    (item.description && item.description.toLowerCase().includes(query));
                return matchCategory && matchSearch;
            });
        },

        get cartTotalCount() {
            if (!this.isCafeOpen) return 0;
            return Object.values(this.cart).reduce((a, b) => a + b, 0);
        },

        get cartTotalPrice() {
            let total = 0;
            for (const [id, qty] of Object.entries(this.cart)) {
                if (qty > 0) {
                    const item = this.menuList.find(m => m.id == id);
                    if (item) {
                        total += qty * parseFloat(item.price);
                    }
                }
            }
            return total;
        },

        get cartItemsList() {
            const list = [];
            for (const [id, qty] of Object.entries(this.cart)) {
                if (qty > 0) {
                    const item = this.menuList.find(m => m.id == id);
                    if (item) {
                        list.push({
                            id: item.id,
                            name: item.name,
                            category: item.category,
                            price: parseFloat(item.price),
                            qty: qty
                        });
                    }
                }
            }
            return list;
        },

        setCategory(cat) {
            this.activeCategory = cat;
        },

        getCartQty(id) {
            return this.cart[id] || 0;
        },

        updateCart(id, delta) {
            const item = this.menuList.find(m => m.id == id);
            if (!item || !this.canOrder(item)) {
                return;
            }
            const current = this.cart[id] || 0;
            let updated = Math.max(0, current + delta);
            if (delta > 0 && item.has_recipe && item.remaining_portions !== null && updated > item.remaining_portions) {
                updated = item.remaining_portions;
                this.notify(`Stok porsi untuk ${item.name} saat ini tersisa ${item.remaining_portions} porsi.`, 'warning');
            }
            if (updated === 0) {
                delete this.cart[id];
            } else {
                this.cart[id] = updated;
            }
            this.persistCart();
        },

        persistCart() {
            try {
                sessionStorage.setItem('urban_cafe_cart_{{ $selectedLocation->id ?? 0 }}', JSON.stringify(this.cart));
            } catch (e) {}
        },

        formatRupiah(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },

        calcVoucherDiscount(v) {
            if (!v || !v.available_now || this.cartItemsList.length === 0) return 0;
            const allowedIds = Array.isArray(v.allowed_menu_ids) ? v.allowed_menu_ids.map(Number) : [];
            const prices = [];
            for (const item of this.cartItemsList) {
                const cat = String(item.category || '').trim().toLowerCase();
                const inScope = allowedIds.length > 0 ? allowedIds.includes(Number(item.id)) : cat === 'minuman';
                if (!inScope) continue;
                const price = Math.round(Number(item.price || 0));
                if (v.quota_unit === 'cup' && v.max_price_per_cup && price > Number(v.max_price_per_cup)) continue;
                for (let i = 0; i < item.qty; i++) prices.push(price);
            }
            if (prices.length === 0) return 0;
            if (v.quota_unit === 'cup') {
                prices.sort((a, b) => b - a);
                return prices.slice(0, Math.min(Number(v.available_now), prices.length)).reduce((s, p) => s + p, 0);
            }
            const eligibleSum = prices.reduce((s, p) => s + p, 0);
            return Math.min(Number(v.available_now), eligibleSum);
        },

        get usableVouchers() {
            if (!this.canClaimVoucherHere) return [];
            return (this.eligibleVouchers || [])
                .filter(v => Number(v.available_now || 0) > 0)
                .map(v => ({ ...v, calcDiscount: this.calcVoucherDiscount(v) }))
                .filter(v => v.calcDiscount > 0);
        },

        get blockedVoucherInfo() {
            const blocked = (this.eligibleVouchers || []).find(v => v.pool_blocked_reason);
            return blocked ? blocked.pool_blocked_reason : '';
        },

        get selectedVoucherMeta() {
            if (!this.selectedVoucherId) return null;
            return this.usableVouchers.find(v => String(v.id) === String(this.selectedVoucherId)) || null;
        },

        get voucherPreview() {
            const total = this.cartTotalPrice;
            if (!this.selectedVoucherId) return { discount: 0, payable: total };
            const found = this.usableVouchers.find(v => String(v.id) === String(this.selectedVoucherId));
            if (!found) return { discount: 0, payable: total };
            const discount = Math.min(total, Number(found.calcDiscount || 0));
            return { discount, payable: Math.max(0, total - discount) };
        },

        async submitCheckout() {
            if (!this.isCafeOpen) {
                this.notify('Operasional cafe di cabang ini sedang nonaktif.', 'warning');
                return;
            }
            if (this.isSubmitting) return;

            const itemsPayload = this.cartItemsList.map(item => ({
                id: item.id,
                qty: item.qty
            }));

            if (itemsPayload.length === 0) {
                this.notify('Keranjang belanja Anda masih kosong.', 'warning');
                return;
            }

            if (!this.isAuthenticated) {
                this.persistCart();
                this.isCheckoutOpen = false;
                this.notify('Silakan login terlebih dahulu untuk melanjutkan pembayaran pesanan cafe Anda.', 'info', 'Login Diperlukan');
                const redirectTo = '{{ route("dashboard.cafe", [], false) }}?location_id={{ $selectedLocation->id ?? 0 }}&open_checkout=1';
                window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo } }));
                return;
            }

            if (this.deliveryType === 'room_delivery' && !this.selectedBookingId) {
                this.notify('Belum ada booking ruangan yang aktif pada jam ini. Silakan pesan ruangan terlebih dahulu atau ganti opsi menjadi Ambil di Bar.', 'warning', 'Ruangan Belum Aktif');
                return;
            }

            this.isSubmitting = true;

            try {
                const response = await fetch('{{ route("dashboard.cafe.checkout", [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        location_id: {{ $selectedLocation->id ?? 0 }},
                        items: itemsPayload,
                        delivery_type: this.deliveryType,
                        booking_id: this.deliveryType === 'room_delivery' ? this.selectedBookingId : null,
                        user_cafe_voucher_id: (this.selectedVoucherId && this.voucherPreview.discount > 0) ? Number(this.selectedVoucherId) : null,
                        notes: this.orderNotes
                    })
                });

                if (response.status === 401) {
                    this.persistCart();
                    this.isCheckoutOpen = false;
                    this.notify('Sesi login Anda berakhir. Silakan login kembali untuk melanjutkan pembayaran.', 'info', 'Login Diperlukan');
                    const redirectTo = '{{ route("dashboard.cafe", [], false) }}?location_id={{ $selectedLocation->id ?? 0 }}&open_checkout=1';
                    window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo } }));
                    this.isSubmitting = false;
                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.success) {
                    this.notify(data.message || 'Terjadi kesalahan saat memproses pesanan.', 'error');
                    this.isSubmitting = false;
                    return;
                }

                // Voucher menutupi 100% tagihan (Rp 0): langsung selesai tanpa popup Midtrans
                if (data.zero_payment) {
                    this.cart = {};
                    this.persistCart();
                    this.notify(data.message || 'Klaim voucher minuman berhasil!', 'success');
                    window.location.href = '{{ route("dashboard.history") }}?status=all&cafe_success=1';
                    return;
                }

                // Berhasil: Panggil Midtrans Snap
                const self = this;
                if (window.snap && data.snap_token) {
                    window.snap.pay(data.snap_token, {
                        onSuccess: function(result) {
                            self.cart = {};
                            self.persistCart();
                            window.location.href = '{{ route("dashboard.history") }}?status=all&cafe_success=1';
                        },
                        onPending: function(result) {
                            self.cart = {};
                            self.persistCart();
                            window.location.href = '{{ route("dashboard.history") }}?status=all';
                        },
                        onError: function(result) {
                            self.notify('Pembayaran gagal atau dibatalkan.', 'error');
                            self.isSubmitting = false;
                        },
                        onClose: function() {
                            self.isSubmitting = false;
                            window.location.href = '{{ route("dashboard.history") }}?status=pending';
                        }
                    });
                } else {
                    this.notify('Gagal memuat gateway pembayaran Midtrans.', 'error');
                    this.isSubmitting = false;
                }

            } catch (err) {
                console.error(err);
                this.notify('Terjadi kesalahan jaringan server saat checkout.', 'error');
                this.isSubmitting = false;
            }
        }
    };
}
</script>
@endsection
