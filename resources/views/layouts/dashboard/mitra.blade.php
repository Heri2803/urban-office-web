@extends('layouts.app')

@section('content')
<div x-data="mitraPage()" x-init="setTimeout(() => isVisible = true, 100)" class="flex min-h-screen bg-slate-50/70 text-slate-800">

    {{-- Modal untuk Masuk sebagai Mitra --}}
    <div x-show="showMitraModal" 
         x-cloak
         @click.away="showMitraModal = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        
        <div x-show="showMitraModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-90"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-90"
             class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-5 border border-slate-100">
            
            {{-- Header Modal --}}
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center space-x-3">
                    <span class="text-2xl">🏢</span>
                    <h3 class="text-base font-bold text-slate-900">Portal Kemitraan Urban Office</h3>
                </div>
                <button @click="showMitraModal = false" class="text-slate-400 hover:text-slate-600 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Content berdasarkan status user --}}
            <template x-if="userStatus === 'mitra'">
                <div class="space-y-4">
                    <div class="bg-green-50 border border-green-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-green-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-green-800 font-bold text-sm">Akun Mitra Terverifikasi</span>
                        </div>
                        <p class="text-green-700 text-xs mt-1.5 leading-relaxed">Anda telah terdaftar sebagai mitra resmi Urban Office. Silakan akses panel mitra untuk mengelola properti, pemesanan, dan payout.</p>
                    </div>
                    
                    <div class="flex space-x-3 pt-2">
                        <button @click="showMitraModal = false" 
                                type="button"
                                class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                            Tutup
                        </button>
                        <a href="{{ route('mitrapanel.dashboard') }}" 
                           class="flex-1 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md transition text-center flex items-center justify-center gap-1.5">
                            <span>Buka Panel Mitra</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </template>

            <template x-if="userStatus === 'pending'">
                <div class="space-y-4">
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-amber-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-amber-800 font-bold text-sm">Pendaftaran Sedang Ditinjau</span>
                        </div>
                        <p class="text-amber-700 text-xs mt-1.5 leading-relaxed">Pendaftaran mitra Anda sedang dalam proses verifikasi oleh tim Urban Office. Kami akan menghubungi Anda segera.</p>
                    </div>
                    
                    <button @click="showMitraModal = false" 
                            type="button"
                            class="w-full px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md transition">
                        Mengerti
                    </button>
                </div>
            </template>

            <template x-if="userStatus === 'customer'">
                <div class="space-y-4">
                    <div class="bg-orange-50 border border-orange-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-orange-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-orange-900 font-bold text-sm">Gabung Jadi Mitra Urban Office</span>
                        </div>
                        <p class="text-orange-700 text-xs mt-1.5 leading-relaxed">Anda saat ini login sebagai customer. Daftarkan properti atau ruangan Anda sekarang dan mulailah menghasilkan pendapatan pasif bersama kami!</p>
                    </div>
                    
                    <div class="flex space-x-3 pt-2">
                        <button @click="showMitraModal = false" 
                                type="button"
                                class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                            Nanti Saja
                        </button>
                        <a href="{{ route('dashboard.prosesmitra') }}" 
                           class="flex-1 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md transition text-center flex items-center justify-center gap-1.5">
                            <span>Daftar Sekarang</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </template>

            <template x-if="userStatus === 'guest'">
                <div class="space-y-4">
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-slate-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-slate-900 font-bold text-sm">Login Diperlukan</span>
                        </div>
                        <p class="text-slate-600 text-xs mt-1.5 leading-relaxed">Silakan login terlebih dahulu ke akun Urban Office Anda untuk mengakses atau mendaftar panel mitra.</p>
                    </div>
                    
                    <div class="flex space-x-3 pt-2">
                        <button @click="showMitraModal = false" 
                                type="button"
                                class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                            Batal
                        </button>
                        <a href="{{ route('login') }}" 
                           class="flex-1 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md transition text-center flex items-center justify-center gap-1.5">
                            <span>Login Akun</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Main Wrapper --}}
    <div class="flex-1 ml-0 md:ml-52 lg:ml-64 xl:ml-64 mb-18 pb-14 md:pb-12">

        {{-- Top Navigation / Breadcrumb --}}
        <div class="p-4 md:p-6 lg:p-8 pb-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-1">
                        <a href="{{ route('dashboard.home') }}" class="hover:text-orange-600 transition">Beranda</a>
                        <span>/</span>
                        <a href="{{ route('notaris.catalog') }}" class="hover:text-orange-600 transition">Katalog Layanan</a>
                        <span>/</span>
                        <span class="text-orange-600 font-semibold">Program Sukses Bersama</span>
                    </div>
                    <h1 class="text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 font-heading">
                        Kemitraan Properti Urban Office
                    </h1>
                </div>

                <div>
                    <a href="{{ route('notaris.catalog') }}"
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:border-orange-300 hover:text-orange-600 font-semibold text-xs transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>Kembali ke Katalog Layanan</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Modern Hero Banner (Warm Sunset Orange & Amber) --}}
        <div class="px-4 md:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white p-6 sm:p-10 lg:p-12 shadow-xl shadow-orange-500/15">
                <div class="relative z-10 max-w-3xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-white border border-white/30 backdrop-blur-sm mb-4">
                        <svg class="w-3.5 h-3.5 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        Urban Office Partnership Ecosystem
                    </span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold font-heading text-white tracking-tight leading-tight">
                        Mulai Jadi Mitra Sekarang!
                    </h2>
                    <p class="text-xs sm:text-sm lg:text-base text-orange-50 mt-3 leading-relaxed max-w-2xl">
                        Bagi pemilik properti yang ingin menyewakan ruang kantor atau ruang usaha kosong dan mendapatkan penghasilan tambahan pasif bersama ekosistem cerdas Urban Office.
                    </p>

                    {{-- CTA Buttons in Hero --}}
                    <div class="flex flex-wrap items-center gap-3 mt-8">
                        <button @click="handleMitraAccess()"
                                type="button"
                                class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-orange-50 text-orange-600 font-bold text-xs sm:text-sm shadow-lg shadow-black/10 transition transform hover:scale-105 active:scale-95">
                            <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>Masuk sebagai Mitra</span>
                        </button>
                        <a href="{{ route('dashboard.prosesmitra') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white/20 hover:bg-white/30 border border-white/30 text-white font-bold text-xs sm:text-sm backdrop-blur-sm transition transform hover:scale-105 active:scale-95">
                            <svg class="w-4 h-4 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            <span>Daftar Jadi Mitra</span>
                        </a>
                    </div>
                </div>

                {{-- Decorative light circles --}}
                <div class="absolute -right-16 -top-16 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute right-1/4 -bottom-10 w-72 h-72 bg-amber-300/20 rounded-full blur-2xl pointer-events-none"></div>
            </div>
        </div>

        {{-- Main Content Section --}}
        <div class="p-4 md:p-6 lg:p-8 mt-4">

            {{-- Section Title --}}
            <div class="text-center max-w-2xl mx-auto mb-10 md:mb-14">
                <span class="text-[11px] font-bold uppercase tracking-wider text-orange-600 bg-orange-100/70 px-3 py-1 rounded-full">
                    Pilihan Terbaik Pemilik Properti
                </span>
                <h2 class="text-2xl md:text-3xl lg:text-4xl font-extrabold text-slate-900 mt-3 font-heading tracking-tight">
                    PROGRAM SUKSES BERSAMA
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed">
                    Tiga pilar strategis yang dirancang untuk mempercepat okupansi dan memaksimalkan pendapatan aset Anda.
                </p>
            </div>

            {{-- 3 Pilar Utama Cards (Modern Layout) --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
                {{-- Pilar 1 --}}
                <div class="group bg-white rounded-2xl border border-slate-200/80 hover:border-orange-300 p-6 md:p-8 shadow-sm hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2L3 7l9 5 9-5-9-5zM3 17l9 5 9-5M3 12l9 5 9-5" />
                            </svg>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full">Pilar 01</span>
                        <h3 class="text-lg font-bold text-slate-900 mt-3 mb-2 font-heading">
                            Mulai Jadi Mitra Sekarang!
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            Mulai langsung jalan dengan sistem operasional, reservasi, dan teknologi pengelolaan properti yang sudah terintegrasi secara digital.
                        </p>
                    </div>
                </div>

                {{-- Pilar 2 --}}
                <div class="group bg-white rounded-2xl border border-slate-200/80 hover:border-orange-300 p-6 md:p-8 shadow-sm hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" />
                            </svg>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full">Pilar 02</span>
                        <h3 class="text-lg font-bold text-slate-900 mt-3 mb-2 font-heading">
                            Dukungan Khusus Penuh
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            Dapatkan pendampingan khusus dari tim profesional untuk meningkatkan visibilitas dan penjualan okupansi properti Anda secara konsisten.
                        </p>
                    </div>
                </div>

                {{-- Pilar 3 --}}
                <div class="group bg-white rounded-2xl border border-slate-200/80 hover:border-orange-300 p-6 md:p-8 shadow-sm hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M16 6l2.29 2.29-4.88 4.88-4-4L2 16.59 3.41 18l6-6 4 4 6.3-6.29L22 12V6z" />
                            </svg>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full">Pilar 03</span>
                        <h3 class="text-lg font-bold text-slate-900 mt-3 mb-2 font-heading">
                            Jangkauan Luas
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            Perluas jangkauan Anda secara masif kepada ribuan calon penyewa potensial dan komunitas bisnis ekosistem Urban Office se-Indonesia.
                        </p>
                    </div>
                </div>
            </div>

            {{-- 2 Keunggulan Utama (Modern Ambient Cards) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-12">
                {{-- Keuntungan Maksimal --}}
                <div class="bg-gradient-to-br from-amber-50/70 via-white to-orange-50/40 rounded-2xl border border-amber-200/80 p-6 sm:p-8 shadow-sm flex items-start gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-lg shadow-amber-500/20">
                        <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-lg font-bold text-slate-900 font-heading">Keuntungan Maksimal</h4>
                        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
                            Dapatkan revenue sharing yang menguntungkan dari setiap transaksi booking yang berhasil dengan sistem pembayaran yang transparan dan pelaporan real-time langsung ke rekening Anda.
                        </p>
                    </div>
                </div>

                {{-- Proses Mudah --}}
                <div class="bg-gradient-to-br from-emerald-50/70 via-white to-green-50/40 rounded-2xl border border-emerald-200/80 p-6 sm:p-8 shadow-sm flex items-start gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-lg shadow-emerald-500/20">
                        <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-lg font-bold text-slate-900 font-heading">Proses Mudah</h4>
                        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
                            Registrasi simpel dan cepat, langsung bisa mulai menerima booking dari customer dengan dukungan teknologi terdepan dan tim representatif yang siap membantu Anda kapan saja.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Bottom CTA Box --}}
            <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-10 text-center max-w-3xl mx-auto shadow-sm">
                <h3 class="text-xl sm:text-2xl font-bold text-slate-900 font-heading">
                    Siap Mengubah Ruang Kosong Menjadi Sumber Pendapatan?
                </h3>
                <p class="text-xs sm:text-sm text-slate-500 mt-2 max-w-xl mx-auto leading-relaxed">
                    Bergabunglah sekarang dengan ratusan pemilik properti yang telah sukses bermitra dengan Urban Office.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 mt-6">
                    <button @click="handleMitraAccess()"
                            type="button"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-sm shadow-lg shadow-orange-500/25 transition transform hover:scale-105 active:scale-95">
                        Masuk sebagai Mitra
                    </button>
                    <a href="{{ route('dashboard.prosesmitra') }}"
                       class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-white border-2 border-orange-500 text-orange-600 hover:bg-orange-50 font-bold text-sm transition transform hover:scale-105 active:scale-95">
                        Daftar Jadi Mitra
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Alpine Script -->
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('mitraPage', () => ({
        isVisible: false,
        showMitraModal: false,
        userStatus: 'guest', // guest, mitra, pending, customer
        isChecking: false,
        
        init() {
            this.checkUserStatus();
            setTimeout(() => {
                this.isVisible = true;
            }, 100);
        },
        
        async checkUserStatus() {
            try {
                const response = await fetch('/check-mitra-status');
                const data = await response.json();
                
                if (!data.has_mitra_access) {
                    this.userStatus = 'customer';
                } else {
                    this.userStatus = 'mitra';
                }
            } catch (error) {
                console.error('Error checking user status:', error);
                this.userStatus = 'guest';
            }
        },
        
        handleMitraAccess() {
            this.showMitraModal = true;
        },
        
        proceedToRegistration() {
            this.showMitraModal = false;
            window.location.href = "{{ route('dashboard.prosesmitra') }}";
        },
        
        closeModal() {
            this.showMitraModal = false;
        },
        
        goToMitraPanel() {
            this.showMitraModal = false;
            window.location.href = "{{ route('mitrapanel.dashboard') }}";
        }
    }));
});
</script>
@endsection