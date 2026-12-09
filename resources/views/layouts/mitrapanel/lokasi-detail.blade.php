@extends('layouts.mitrapanel')

@section('title', 'Detail Lokasi - ' . ($selectedLocation['name'] ?? 'Mitra Panel'))
@section('page-title', 'Detail Lokasi')
@section('page-subtitle', 'Performa cabang, rincian transaksi omzet, kontrak tenant, dan ketersediaan ruangan')

@push('styles')
<style>
    [x-cloak] { display: none !important; }
    .badge-active { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .badge-expiring { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .badge-expired { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .badge-occupied { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .badge-available { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
</style>
@endpush

@section('content')
<div class="space-y-4 md:space-y-6" x-data="lokasiDetailData()" x-init="init()" x-cloak>

    {{-- TOP BAR: Location Selector, Period Filter & Actions --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 sm:gap-4">
            
            {{-- Location Dropdown & Status --}}
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-tr from-orange-500 to-amber-500 flex items-center justify-center text-white shadow-md shadow-orange-500/20 text-xl sm:text-2xl shrink-0">
                    🏢
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        {{-- Dropdown Pilih Cabang --}}
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" 
                                    type="button" 
                                    class="inline-flex items-center gap-1.5 text-base sm:text-lg md:text-xl font-bold text-slate-900 hover:text-orange-600 transition">
                                <span x-text="currentLocation.name"></span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" 
                                 @click.outside="open = false" 
                                 class="absolute left-0 mt-2 w-72 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 z-50">
                                <div class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100">
                                    Pilih Cabang Mitra
                                </div>
                                <template x-for="loc in availableLocations" :key="loc.id">
                                    <button type="button" 
                                            @click="changeLocation(loc); open = false"
                                            class="w-full text-left px-3.5 py-2.5 hover:bg-orange-50 transition flex items-center justify-between text-xs"
                                            :class="loc.id === currentLocation.id ? 'bg-orange-50 font-bold text-orange-600' : 'text-slate-700'">
                                        <span x-text="loc.name"></span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold" x-text="loc.transactionCount + ' trx'"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-emerald-100 text-emerald-800 shrink-0">
                            ● Cabang Aktif
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        Hak Bagi Hasil: <strong class="text-orange-600 font-semibold">VO 40% • Layanan Fisik 80%</strong>
                    </p>
                </div>
            </div>

            {{-- Period Filter & Export Actions --}}
            <div class="flex flex-wrap items-center gap-2 pt-2 md:pt-0 border-t md:border-t-0 border-slate-100 justify-between md:justify-end">
                
                {{-- Quick Period Selector + Custom Button --}}
                <div class="inline-flex bg-slate-100 p-1 rounded-xl border border-slate-200">
                    <button @click="changePeriod('daily')" 
                            type="button" 
                            class="px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-semibold rounded-lg transition"
                            :class="currentPeriod === 'daily' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                        Hari Ini
                    </button>
                    <button @click="changePeriod('monthly')" 
                            type="button" 
                            class="px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-semibold rounded-lg transition"
                            :class="currentPeriod === 'monthly' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                        Bulan Ini
                    </button>
                    <button @click="changePeriod('yearly')" 
                            type="button" 
                            class="px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-semibold rounded-lg transition"
                            :class="currentPeriod === 'yearly' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                        Tahun Ini
                    </button>
                    <button @click="showCustomDateModal = true" 
                            type="button" 
                            class="px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-semibold rounded-lg transition flex items-center gap-1"
                            :class="currentPeriod === 'custom' ? 'bg-orange-500 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900'">
                        <span>📅</span>
                        <span x-text="currentPeriod === 'custom' ? 'Kustom' : 'Filter'"></span>
                    </button>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center gap-1.5">
                    <button @click="exportExcel()" 
                            type="button" 
                            title="Export Excel" 
                            class="p-2 sm:px-3 sm:py-1.5 text-xs font-semibold rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 shadow-sm flex items-center gap-1">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="hidden sm:inline">Excel</span>
                    </button>
                    <button @click="exportPDF()" 
                            type="button" 
                            title="Export PDF" 
                            class="p-2 sm:px-3 sm:py-1.5 text-xs font-semibold rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 shadow-sm flex items-center gap-1">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span class="hidden sm:inline">PDF</span>
                    </button>
                </div>

            </div>

        </div>
    </div>

    {{-- 1. TOP METRIC CARDS (3 COLS) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4">
        
        <!-- Total Omzet Gross -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-500 truncate">Total Omzet Gross</span>
                <span class="text-sm sm:text-base">💰</span>
            </div>
            <div class="mt-2 sm:mt-3">
                <div class="text-base sm:text-xl md:text-2xl font-black text-slate-900 leading-tight" x-text="formatCurrency(summary.totalOmzet)"></div>
                <div class="flex items-center gap-1 mt-0.5 sm:mt-1 text-[10px] sm:text-xs text-emerald-600 font-bold">
                    <span>↑ <span x-text="summary.growth_pct || 12.5"></span>%</span>
                    <span class="text-slate-400 font-normal hidden sm:inline" x-text="currentPeriod === 'daily' ? 'Hari ini' : (currentPeriod === 'monthly' ? 'Bulan ini' : (currentPeriod === 'yearly' ? 'Tahun ini' : 'Periode Kustom'))"></span>
                </div>
            </div>
        </div>

        <!-- Bagi Hasil Mitra (VO 40% & Fisik 80%) -->
        <div class="bg-gradient-to-br from-orange-500 to-amber-600 rounded-2xl p-3.5 sm:p-5 text-white shadow-md shadow-orange-500/20 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-orange-100 truncate">
                    Bagi Hasil Mitra
                </span>
                <span class="text-sm sm:text-base">🤝</span>
            </div>
            <div class="mt-2 sm:mt-3">
                <div class="text-base sm:text-xl md:text-2xl font-black leading-tight" x-text="formatCurrency(summary.mitraShareAmount)"></div>
                <div class="text-[10px] sm:text-xs text-orange-100 font-medium truncate mt-0.5 sm:mt-1">
                    <span class="bg-white/20 px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] font-bold">VO 40% • Fisik 80%</span>
                </div>
            </div>
        </div>

        <!-- Total Transaksi -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-500 truncate">Aktivitas Booking</span>
                <span class="text-sm sm:text-base">📑</span>
            </div>
            <div class="mt-2 sm:mt-3">
                <div class="text-base sm:text-xl md:text-2xl font-black text-slate-900 leading-tight" x-text="(summary.totalTransactions || 0) + ' Transaksi'"></div>
                <p class="text-[10px] sm:text-xs text-blue-600 font-medium mt-0.5 sm:mt-1" x-text="contracts.length + ' Kontrak Terikat'"></p>
            </div>
        </div>

    </div>

    {{-- SECTION KHUSUS: PENJELASAN PRODUK BAGI HASIL (VO 40% VS FISIK 80%) --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-orange-100 flex items-center justify-center text-orange-600 text-base shrink-0">
                    💡
                </span>
                <div>
                    <h3 class="text-xs sm:text-sm font-black text-slate-900">Ketentuan Pembagian Hasil (Revenue Sharing) Berdasarkan Produk</h3>
                    <p class="text-[11px] text-slate-500">Sesuai klausul Pasal 2 Perjanjian Kerja Sama Kemitraan (PKS)</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200 self-start lg:self-auto">
                Skema Resmi PKS
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
            <!-- 40% Virtual Office -->
            <div class="bg-orange-50/60 rounded-xl p-3.5 border border-orange-200/80 flex items-start gap-3">
                <span class="text-2xl p-2 rounded-xl bg-white text-orange-600 shadow-sm border border-orange-100 shrink-0">💼</span>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h4 class="font-black text-xs sm:text-sm text-slate-900">Virtual Office</h4>
                        <span class="px-2 py-0.5 rounded-lg bg-orange-500 text-white font-extrabold text-[11px] shadow-sm">
                            40% Hak Mitra
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug">
                        Meliputi sewa alamat kantor bisnis resmi, legalitas domisili usaha (PKP/Non-PKP), resepsionis, serta penanganan surat & paket.
                    </p>
                </div>
            </div>

            <!-- 80% Layanan Fisik & Fasilitas Gedung -->
            <div class="bg-emerald-50/60 rounded-xl p-3.5 border border-emerald-200/80 flex items-start gap-3">
                <span class="text-2xl p-2 rounded-xl bg-white text-emerald-600 shadow-sm border border-emerald-100 shrink-0">🏢</span>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h4 class="font-black text-xs sm:text-sm text-slate-900">Layanan Fisik & Fasilitas Gedung</h4>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white font-extrabold text-[11px] shadow-sm">
                            80% Hak Mitra
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug">
                        Meliputi <strong>Private Office</strong> (ruang kantor dedicated), <strong>Meeting Room</strong> (small/big), <strong>Event Space</strong>, <strong>Coworking Space</strong>, <strong>Sharing Room</strong>, dan fasilitas operasional gedung.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. TABS NAVIGATION (HANYA 3 TAB UTAMA) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        
        {{-- Navigation Tabs Header --}}
        <div class="flex border-b border-slate-200 overflow-x-auto bg-slate-50/70 p-1.5 gap-1">
            <button @click="activeTab = 'breakdown'" 
                    class="flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold rounded-xl transition shrink-0"
                    :class="activeTab === 'breakdown' ? 'bg-white text-orange-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                <span>📊</span> Breakdown Omzet & Transaksi
            </button>
            <button @click="activeTab = 'contracts'" 
                    class="flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold rounded-xl transition shrink-0"
                    :class="activeTab === 'contracts' ? 'bg-white text-orange-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                <span>📑</span> Kontrak Tenant
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold"
                      :class="activeTab === 'contracts' ? 'bg-orange-100 text-orange-600' : 'bg-slate-200 text-slate-600'"
                      x-text="contracts.length"></span>
            </button>
            <button @click="activeTab = 'occupancy'" 
                    class="flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold rounded-xl transition shrink-0"
                    :class="activeTab === 'occupancy' ? 'bg-white text-orange-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                <span>🎛️</span> Occupancy Ruangan
            </button>
        </div>

        {{-- TAB 1: BREAKDOWN OMZET & DETAIL TRANSAKSI --}}
        <div x-show="activeTab === 'breakdown'" class="p-3.5 sm:p-6 space-y-4">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Rincian Penjualan & Transaksi Per Layanan</h3>
                    <p class="text-[11px] sm:text-xs text-slate-500">Klik "Lihat Transaksi" untuk melihat detail setiap pemesanan tenant</p>
                </div>
                <div class="text-xs font-semibold text-slate-600 bg-slate-100 px-3 py-1.5 rounded-xl">
                    Total: <strong class="text-slate-900" x-text="summary.totalTransactions + ' Transaksi'"></strong>
                </div>
            </div>

            <!-- Loading State -->
            <div x-show="loading" class="py-12 text-center text-slate-400 text-xs sm:text-sm">
                <svg class="animate-spin w-6 h-6 mx-auto text-orange-500 mb-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                Memuat rincian transaksi penjualan...
            </div>

            <!-- Empty State -->
            <div x-show="!loading && services.length === 0" class="py-12 text-center text-slate-400 text-xs sm:text-sm">
                Belum ada transaksi settlement pada periode ini.
            </div>

            <!-- Cards / Accordion per Kategori Layanan -->
            <div x-show="!loading && services.length > 0" class="space-y-3">
                <template x-for="item in services" :key="item.id">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" x-data="{ expanded: false }">
                        
                        <!-- Header Kategori Layanan -->
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60 hover:bg-slate-50 transition cursor-pointer"
                             @click="expanded = !expanded">
                            
                            <div class="flex items-center gap-3">
                                <span class="text-2xl p-2 rounded-xl bg-orange-100/70 border border-orange-200 shrink-0" x-text="item.icon"></span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="font-bold text-sm sm:text-base text-slate-900" x-text="item.name"></h4>
                                        <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full"
                                              :class="item.name === 'Virtual Office' ? 'bg-orange-100 text-orange-800' : 'bg-emerald-100 text-emerald-800'"
                                              x-text="'Porsi ' + (item.share_pct || 80) + '%'"></span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5" x-text="item.transactions + ' transaksi terverifikasi • ' + item.contribution + '% dari total omzet'"></p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4 border-t sm:border-t-0 pt-2 sm:pt-0 border-slate-200">
                                <div class="text-left sm:text-right">
                                    <div class="text-sm sm:text-base font-black text-slate-900" x-text="formatCurrency(item.total)"></div>
                                    <div class="text-xs font-bold text-emerald-700" x-text="'Hak Mitra: ' + formatCurrency(item.mitra_share)"></div>
                                </div>
                                <button type="button" 
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold flex items-center gap-1 transition"
                                        :class="expanded ? 'bg-orange-500 text-white' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'">
                                    <span x-text="expanded ? 'Tutup' : 'Lihat Transaksi'"></span>
                                    <span x-text="expanded ? '▲' : '▼'"></span>
                                </button>
                            </div>

                        </div>

                        <!-- TABEL DETAIL TRANSAKSI UNTUK KATEGORI INI -->
                        <div x-show="expanded" class="p-3.5 sm:p-5 border-t border-slate-200 bg-white space-y-3">
                            <div class="flex items-center justify-between">
                                <h5 class="font-bold text-xs sm:text-sm text-slate-800">Daftar Transaksi: <span class="text-orange-600" x-text="item.name"></span></h5>
                                <span class="text-[11px] text-slate-400 font-mono" x-text="(item.trx_list?.length || 0) + ' Data Transaksi'"></span>
                            </div>

                            <!-- Mobile Transaction Items -->
                            <div class="block sm:hidden space-y-2.5">
                                <template x-for="tx in item.trx_list" :key="tx.id">
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <strong class="text-slate-900 block" x-text="tx.customer_name"></strong>
                                                <span class="text-[10px] text-slate-400 font-mono" x-text="tx.order_id"></span>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800">LUNAS</span>
                                        </div>
                                        <div class="flex justify-between text-[11px] pt-1 border-t border-slate-200">
                                            <span class="text-slate-500">Tgl: <strong class="text-slate-800" x-text="tx.booking_date"></strong></span>
                                            <span class="font-black text-slate-900" x-text="formatCurrency(tx.gross_amount)"></span>
                                        </div>
                                        <div class="flex justify-between text-[11px]">
                                            <span class="text-slate-500">Hak Mitra (<span x-text="tx.share_pct + '%'"></span>):</span>
                                            <span class="font-black text-emerald-700" x-text="formatCurrency(tx.mitra_share)"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Desktop Transaction Table -->
                            <div class="hidden sm:block overflow-x-auto rounded-xl border border-slate-200">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase border-b border-slate-200 text-[10px]">
                                        <tr>
                                            <th class="py-2.5 px-3">No. Order / Transaksi</th>
                                            <th class="py-2.5 px-3">Nama Customer / Tenant</th>
                                            <th class="py-2.5 px-3 whitespace-nowrap">Tanggal Transaksi</th>
                                            <th class="py-2.5 px-3 text-right">Gross Omzet</th>
                                            <th class="py-2.5 px-3 text-center">Porsi (%)</th>
                                            <th class="py-2.5 px-3 text-right">Hak Mitra</th>
                                            <th class="py-2.5 px-3 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-slate-700">
                                        <template x-for="tx in item.trx_list" :key="tx.id">
                                            <tr class="hover:bg-slate-50/70 transition">
                                                <td class="py-2.5 px-3 font-mono font-bold text-slate-800" x-text="tx.order_id"></td>
                                                <td class="py-2.5 px-3 font-bold text-slate-900" x-text="tx.customer_name"></td>
                                                <td class="py-2.5 px-3 whitespace-nowrap" x-text="tx.booking_date"></td>
                                                <td class="py-2.5 px-3 text-right font-black text-slate-900" x-text="formatCurrency(tx.gross_amount)"></td>
                                                <td class="py-2.5 px-3 text-center font-bold text-orange-600" x-text="tx.share_pct + '%'"></td>
                                                <td class="py-2.5 px-3 text-right font-black text-emerald-700" x-text="formatCurrency(tx.mitra_share)"></td>
                                                <td class="py-2.5 px-3 text-center">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                        Lunas
                                                    </span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                        </div>

                    </div>
                </template>
            </div>

        </div>

        {{-- TAB 2: KONTRAK & TENANT AKTIF --}}
        <div x-show="activeTab === 'contracts'" class="p-3.5 sm:p-6 space-y-4">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Daftar Kontrak Sewa di Cabang Ini</h3>
                    <p class="text-[11px] sm:text-xs text-slate-500">Penyewa resmi yang terikat kontrak legal di gedung mitra</p>
                </div>
                <div>
                    <input type="text" 
                           x-model="contractSearch" 
                           placeholder="Cari tenant / No. kontrak..." 
                           class="w-full sm:w-64 px-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
            </div>

            <!-- Mobile View: Clean Contract Cards -->
            <div class="block md:hidden space-y-3">
                <template x-for="item in paginatedContracts" :key="item.id">
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm space-y-2">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="font-bold text-xs sm:text-sm text-slate-900" x-text="item.customer_name"></h4>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="item.status === 'active' ? 'badge-active' : (item.status === 'expiring_soon' ? 'badge-expiring' : 'badge-expired')"
                                          x-text="item.status.toUpperCase()">
                                    </span>
                                </div>
                                <span class="text-[10px] text-slate-400 font-mono" x-text="'No: ' + item.contract_number"></span>
                            </div>
                            <a :href="item.download_url" target="_blank" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span>PDF</span>
                            </a>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
                            <div>
                                <span class="text-slate-400 text-[10px] block">Tgl Transaksi</span>
                                <span class="font-semibold text-slate-800" x-text="item.transaction_date || '-'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Produk / Ruang</span>
                                <span class="font-semibold text-slate-800" x-text="item.room_type"></span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-slate-400 text-[10px] block">Masa Berlaku Sewa</span>
                                <span class="font-semibold text-slate-800" x-text="item.start_date + ' s/d ' + item.end_date"></span>
                                <span class="text-[9px] text-emerald-600 font-bold inline-block ml-1" x-text="'(Sisa ' + item.days_remaining + ' Hari)'"></span>
                            </div>
                        </div>
                        <div class="pt-2 border-t border-slate-100 flex justify-between items-center text-xs">
                            <span class="text-slate-400 text-[10px]">Nilai Kontrak</span>
                            <span class="font-black text-slate-900" x-text="formatCurrency(item.gross_amount)"></span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Desktop View: Contract Table -->
            <div class="hidden md:block overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-[11px] uppercase font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3">Nama Tenant / Klien</th>
                            <th class="py-3 px-3">No. Kontrak</th>
                            <th class="py-3 px-3 whitespace-nowrap">Tgl Transaksi</th>
                            <th class="py-3 px-3">Produk / Ruang</th>
                            <th class="py-3 px-3 whitespace-nowrap">Masa Berlaku Sewa</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Nilai Kontrak</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <template x-for="item in paginatedContracts" :key="item.id">
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-3 font-bold text-slate-900" x-text="item.customer_name"></td>
                                <td class="py-3.5 px-3 font-mono text-[11px] text-slate-500 max-w-[180px] truncate" :title="item.contract_number" x-text="item.contract_number"></td>
                                <td class="py-3.5 px-3 font-semibold text-slate-800 whitespace-nowrap" x-text="item.transaction_date || '-'"></td>
                                <td class="py-3.5 px-3 whitespace-nowrap" x-text="item.room_type"></td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800" x-text="item.start_date + ' s/d ' + item.end_date"></div>
                                    <div class="text-[10px] text-emerald-600 font-bold" x-text="'Sisa ' + item.days_remaining + ' hari'"></div>
                                </td>
                                <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                          :class="item.status === 'active' ? 'badge-active' : (item.status === 'expiring_soon' ? 'badge-expiring' : 'badge-expired')"
                                          x-text="item.status.toUpperCase()">
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 text-right font-black text-slate-900 whitespace-nowrap" x-text="formatCurrency(item.gross_amount)"></td>
                                <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                    <a :href="item.download_url" target="_blank" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        PDF
                                    </a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION CONTROLS FOR CONTRACTS -->
            <div x-show="totalPages > 1" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-200 text-xs text-slate-600">
                <div>
                    Menampilkan <span class="font-bold text-slate-900" x-text="((currentPage - 1) * perPage) + 1"></span> - 
                    <span class="font-bold text-slate-900" x-text="Math.min(currentPage * perPage, filteredContracts.length)"></span> 
                    dari <span class="font-bold text-slate-900" x-text="filteredContracts.length"></span> kontrak
                </div>
                <div class="flex items-center gap-1">
                    <button @click="if(currentPage > 1) currentPage--" 
                            :disabled="currentPage === 1"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold">
                        ← Sebelumnya
                    </button>
                    
                    <template x-for="p in totalPages" :key="p">
                        <button @click="currentPage = p" 
                                x-show="p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)"
                                class="w-8 h-8 rounded-lg font-bold transition flex items-center justify-center text-xs"
                                :class="currentPage === p ? 'bg-orange-500 text-white shadow-sm' : 'border border-slate-200 text-slate-700 hover:bg-slate-50'"
                                x-text="p">
                        </button>
                    </template>

                    <button @click="if(currentPage < totalPages) currentPage++" 
                            :disabled="currentPage === totalPages"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold">
                        Berikutnya →
                    </button>
                </div>
            </div>

        </div>

        {{-- TAB 3: OCCUPANCY & UTILISASI RUANGAN --}}
        <div x-show="activeTab === 'occupancy'" class="p-3.5 sm:p-6 space-y-4">
            
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Keterisian & Utilisasi Ruangan</h3>
                <p class="text-[11px] sm:text-xs text-slate-500">Status ketersediaan unit fisik dan kuota alamat cabang</p>
            </div>

            <!-- Key Utilization Rate Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                
                <!-- Private Office -->
                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="font-bold text-slate-700">🏢 Private Office</span>
                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full"
                              x-text="(occupancy.private_office?.rate || 0) + '% Terisi'"></span>
                    </div>
                    <div class="text-lg sm:text-xl font-black text-slate-900" 
                         x-text="(occupancy.private_office?.occupied || 0) + ' / ' + (occupancy.private_office?.total || 0) + ' Ruangan'"></div>
                    <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" :style="'width: ' + (occupancy.private_office?.rate || 0) + '%'"></div>
                    </div>
                    <p class="text-[10px] text-slate-500" x-text="(occupancy.private_office?.available || 0) + ' unit kosong siap dipasarkan.'"></p>
                </div>

                <!-- Meeting & Event -->
                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="font-bold text-slate-700">📊 Meeting & Event</span>
                        <span class="text-[10px] font-bold text-purple-700 bg-purple-100 px-2 py-0.5 rounded-full"
                              x-text="(occupancy.meeting_event?.utilization || 0) + '% Terpakai'"></span>
                    </div>
                    <div class="text-lg sm:text-xl font-black text-slate-900"
                         x-text="(occupancy.meeting_event?.booked_hours || 0) + ' / ' + (occupancy.meeting_event?.total_hours || 240) + ' Jam'"></div>
                    <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                        <div class="bg-purple-500 h-full rounded-full" :style="'width: ' + (occupancy.meeting_event?.utilization || 0) + '%'"></div>
                    </div>
                    <p class="text-[10px] text-slate-500">Estimasi jam kuota operasional bulanan.</p>
                </div>

                <!-- Virtual Office -->
                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="font-bold text-slate-700">💼 Virtual Office</span>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-full"
                              x-text="(occupancy.virtual_office?.active_clients || 0) + ' PT Aktif'"></span>
                    </div>
                    <div class="text-lg sm:text-xl font-black text-slate-900"
                         x-text="(occupancy.virtual_office?.active_clients || 0) + ' / ' + (occupancy.virtual_office?.quota_limit || 100) + ' Kuota Alamat'"></div>
                    <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                        <div class="bg-blue-500 h-full rounded-full" :style="'width: ' + (occupancy.virtual_office?.quota_pct || 0) + '%'"></div>
                    </div>
                    <p class="text-[10px] text-slate-500">Kapasitas izin domisili badan usaha cabang.</p>
                </div>

            </div>

            <!-- Room Inventory Grid View -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2.5">Status Unit Ruangan Fisik</h4>
                <div x-show="occupancy.rooms_inventory && occupancy.rooms_inventory.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                    <template x-for="(room, idx) in occupancy.rooms_inventory" :key="idx">
                        <div class="p-3 rounded-xl border"
                             :class="room.status === 'occupied' ? 'border-blue-200 bg-blue-50/40' : (room.status === 'expiring' ? 'border-amber-200 bg-amber-50/40' : 'border-emerald-200 bg-emerald-50/40 border-dashed')">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-xs font-bold text-slate-800" x-text="room.room_number"></span>
                                <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full"
                                      :class="room.status === 'occupied' ? 'badge-occupied' : (room.status === 'expiring' ? 'badge-expiring' : 'badge-available')"
                                      x-text="room.status === 'occupied' ? 'Terisi' : (room.status === 'expiring' ? 'Expiring' : 'Kosong')">
                                </span>
                            </div>
                            <p class="text-[11px] font-semibold truncate" 
                               :class="room.status === 'available' ? 'text-emerald-700' : 'text-slate-900'"
                               x-text="room.tenant_name"></p>
                            <p class="text-[10px] text-slate-400 mt-0.5" x-text="room.status === 'available' ? room.room_type : 's/d ' + room.end_date"></p>
                        </div>
                    </template>
                </div>
                <div x-show="!occupancy.rooms_inventory || occupancy.rooms_inventory.length === 0" class="p-6 text-center text-slate-400 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                    Belum ada unit ruangan fisik (Private Office) yang didaftarkan pada cabang ini.
                </div>
            </div>

        </div>

    </div>

    {{-- MODAL CUSTOM DATE RANGE (FLEXIBLE FILTER) --}}
    <div x-show="showCustomDateModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="showCustomDateModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                <h3 class="font-bold text-base text-slate-900 flex items-center gap-2">
                    <span>📅</span> Filter Rentang Tanggal Transaksi
                </h3>
                <button @click="showCustomDateModal = false" class="text-slate-400 hover:text-slate-700 text-lg">✕</button>
            </div>
            
            <p class="text-xs text-slate-500">
                Pilih rentang tanggal transaksi / pemesanan untuk melihat rincian omzet dan kontrak pada periode tertentu.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Tanggal Awal (Start Date)</label>
                    <input type="date" x-model="customStartDate" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 font-medium">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Tanggal Akhir (End Date)</label>
                    <input type="date" x-model="customEndDate" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 font-medium">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button @click="showCustomDateModal = false" type="button" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 transition">
                    Batal
                </button>
                <button @click="applyCustomDate()" type="button" class="px-6 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition shadow-md shadow-orange-500/20 flex items-center gap-1.5">
                    <span>✓</span> Terapkan Filter
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function lokasiDetailData() {
    return {
        activeTab: 'breakdown',
        loading: false,
        currentLocation: @json($selectedLocation),
        availableLocations: @json($locations),
        currentPeriod: '{{ $period ?? "monthly" }}',
        showCustomDateModal: false,
        customStartDate: '',
        customEndDate: '',

        contractSearch: '',
        currentPage: 1,
        perPage: 10,

        services: [],
        summary: {},
        contracts: [],
        occupancy: {},

        init() {
            this.fetchData();
        },

        changeLocation(loc) {
            this.currentLocation = loc;
            this.currentPage = 1;
            this.fetchData();
        },

        changePeriod(period) {
            this.currentPeriod = period;
            this.currentPage = 1;
            this.fetchData();
        },

        applyCustomDate() {
            if (!this.customStartDate || !this.customEndDate) {
                alert('Silakan pilih tanggal awal dan tanggal akhir.');
                return;
            }
            this.currentPeriod = 'custom';
            this.currentPage = 1;
            this.showCustomDateModal = false;
            this.fetchData();
        },

        async fetchData() {
            this.loading = true;
            try {
                let url = `/mitrapanel/lokasi/get-data?location_id=${this.currentLocation.id}&period=${this.currentPeriod}`;
                if (this.currentPeriod === 'custom') {
                    url += `&start_date=${this.customStartDate}&end_date=${this.customEndDate}`;
                }

                const response = await fetch(url);
                const result = await response.json();
                
                if (result.success) {
                    this.services = result.services || [];
                    this.summary = result.summary || {};
                    this.contracts = result.contracts || [];
                    this.occupancy = result.occupancy || {};
                }
            } catch (error) {
                console.error('Error fetching data:', error);
            } finally {
                this.loading = false;
            }
        },

        get filteredContracts() {
            if (!this.contractSearch) return this.contracts;
            return this.contracts.filter(c => 
                c.customer_name.toLowerCase().includes(this.contractSearch.toLowerCase()) ||
                c.contract_number.toLowerCase().includes(this.contractSearch.toLowerCase()) ||
                c.room_type.toLowerCase().includes(this.contractSearch.toLowerCase())
            );
        },

        get totalPages() {
            return Math.ceil(this.filteredContracts.length / this.perPage) || 1;
        },

        get paginatedContracts() {
            const start = (this.currentPage - 1) * this.perPage;
            return this.filteredContracts.slice(start, start + this.perPage);
        },

        formatCurrency(num) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num || 0);
        },

        exportExcel() {
            let url = `/mitrapanel/lokasi/export-excel?location_id=${this.currentLocation.id}&period=${this.currentPeriod}`;
            if (this.currentPeriod === 'custom') url += `&start_date=${this.customStartDate}&end_date=${this.customEndDate}`;
            window.location.href = url;
        },

        exportPDF() {
            let url = `/mitrapanel/lokasi/export-pdf?location_id=${this.currentLocation.id}&period=${this.currentPeriod}`;
            if (this.currentPeriod === 'custom') url += `&start_date=${this.customStartDate}&end_date=${this.customEndDate}`;
            window.location.href = url;
        }
    };
}
</script>
@endpush