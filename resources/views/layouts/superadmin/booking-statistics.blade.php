@extends('layouts.superadmin')

@section('content')
<main x-data="bookingStatsMonitor()" x-init="init()" class="p-4 sm:p-6 lg:p-10 space-y-6 bg-gray-50 min-h-screen">

    {{-- 1. HEADER SECTION --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-800 flex items-center gap-2">
                📊 Booking Statistics & Analytics
            </h1>
            <p class="text-sm text-gray-500 mt-1">Analisis performa pemesanan ruangan, tren omset, dan distribusi transaksi lintas cabang</p>
        </div>
        
        {{-- Controls Filter --}}
        <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-xl shadow-sm border border-gray-200">
            <select x-model="selectedBranch" @change="recalculateStats()" class="text-xs font-semibold rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 py-1.5 px-2.5">
                <option value="">Semua Cabang (All Branches)</option>
                <template x-for="b in branches" :key="b.id">
                    <option :value="b.id" x-text="b.name"></option>
                </template>
            </select>
            <select x-model="selectedPeriod" @change="recalculateStats()" class="text-xs font-semibold rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 py-1.5 px-2.5">
                <option value="all">Semua Waktu (All Time)</option>
                <option value="this_month">Bulan Ini</option>
                <option value="last_30">30 Hari Terakhir</option>
                <option value="this_year">Tahun 2026</option>
            </select>
            <button @click="resetFilters()" class="p-1.5 text-gray-400 hover:text-indigo-600 rounded-lg hover:bg-gray-100" title="Reset Filter">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>
    </div>

    {{-- 2. SUMMARY KPI CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
        
        {{-- Card 1: Combined Total Bookings & Status Pembayaran --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 hover:shadow-md transition-all flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Bookings & Status</span>
                    <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm">📅</span>
                </div>
                <div class="flex items-baseline gap-2 mt-1.5">
                    <p class="text-xl sm:text-2xl font-extrabold text-gray-900" x-text="stats.totalBookings"></p>
                    <span class="text-xs text-gray-400 font-semibold">Total Transaksi</span>
                </div>
            </div>

            <div class="mt-2.5 border-t border-gray-100 pt-2.5">
                <div class="flex items-center justify-between text-xs font-bold">
                    <span class="text-emerald-600 flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #10b981;"></span>
                        <span x-text="stats.settlementCount + ' Lunas'"></span>
                    </span>
                    <span class="text-amber-600 flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #f59e0b;"></span>
                        <span x-text="stats.pendingCount + ' Pending'"></span>
                    </span>
                    <span class="text-rose-600 flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #ef4444;"></span>
                        <span x-text="stats.expiredCount + ' Expired'"></span>
                    </span>
                </div>
                <div class="w-full bg-gray-200 h-3 rounded-full mt-2 overflow-hidden flex gap-0.5 p-0.5 shadow-inner">
                    <div class="h-full rounded-l-full transition-all duration-500" :style="{ backgroundColor: '#10b981', width: (stats.settlementPct || 0) + '%' }" title="Settlement Lunas"></div>
                    <div class="h-full transition-all duration-500" :style="{ backgroundColor: '#f59e0b', width: (stats.pendingPct || 0) + '%' }" title="Pending"></div>
                    <div class="h-full rounded-r-full transition-all duration-500" :style="{ backgroundColor: '#ef4444', width: Math.max(stats.expiredPct || 0, 3) + '%' }" title="Expired"></div>
                </div>
            </div>
        </div>

        {{-- Card 2: Total Gross Revenue (Gabungan Lunas + Pending) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 hover:shadow-md transition-all flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Omset Keseluruhan</span>
                    <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">💰</span>
                </div>
                <p class="text-lg sm:text-xl font-extrabold text-indigo-600 mt-1.5" x-text="formatRupiah(stats.grossRevenue)"></p>
            </div>

            <div class="mt-2.5 border-t border-gray-100 pt-2.5 space-y-1 text-xs font-semibold">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500">Nominal Settlement (Lunas):</span>
                    <strong class="text-emerald-600 font-bold" x-text="formatRupiah(stats.totalRevenue)"></strong>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-gray-500">Nominal Pending (Potensi):</span>
                    <strong class="text-amber-600 font-bold" x-text="formatRupiah(stats.pendingRevenue)"></strong>
                </div>
            </div>
        </div>

        {{-- Card 3: Layanan Terpopuler --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 hover:shadow-md transition-all flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Layanan Terpopuler</span>
                    <span class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-sm">🏢</span>
                </div>
                <p class="text-base sm:text-lg font-extrabold text-purple-700 mt-1.5 truncate" x-text="stats.topService"></p>
            </div>

            <div class="mt-2.5 border-t border-gray-100 pt-2.5 flex items-center justify-between text-xs font-semibold">
                <span class="text-gray-400">Porsi Omset:</span>
                <strong class="text-purple-600 font-bold" x-text="stats.topServiceShare + '% dari total omset'"></strong>
            </div>
        </div>

    </div>

    {{-- 3. ANALYTICS & PROGRESS BREAKDOWNS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        {{-- Revenue & Volume per Branch --}}
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200 space-y-4">
            <div class="flex items-center justify-between border-b pb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                        <span>🏢</span> Performa Pendapatan per Cabang
                    </h3>
                    <p class="text-xs text-gray-400">Rincian transparan nominal Settlement (Lunas) & Pending per cabang</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100" x-text="branchStats.length + ' Cabang'"></span>
                    <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100">Lunas + Pending</span>
                </div>
            </div>

            <div class="space-y-3">
                <template x-for="b in branchStats" :key="b.name">
                    <div class="p-3 rounded-xl border border-gray-100 hover:border-indigo-100 hover:bg-indigo-50/20 transition-all space-y-2">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="font-bold text-sm text-gray-900" x-text="b.name"></span>
                                <div class="flex flex-wrap items-center gap-2 text-xs mt-1">
                                    <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100 font-semibold" x-text="'Lunas: ' + formatRupiah(b.settlementRevenue) + ' (' + b.settlementCount + ' tx)'"></span>
                                    <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-100 font-semibold" x-text="'Pending: ' + formatRupiah(b.pendingRevenue) + ' (' + b.pendingCount + ' tx)'"></span>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="font-extrabold text-sm text-indigo-600" x-text="formatRupiah(b.grossRevenue)"></span>
                                <p class="text-[10px] text-gray-400 font-medium">Total Gabungan</p>
                            </div>
                        </div>

                        <div class="w-full bg-gray-100 h-2.5 rounded-full overflow-hidden flex gap-0.5 p-0.5 shadow-inner">
                            <div class="h-full rounded-l-full transition-all duration-500" :style="{ backgroundColor: '#10b981', width: (b.settlementPct || 0) + '%' }" title="Lunas"></div>
                            <div class="h-full rounded-r-full transition-all duration-500" :style="{ backgroundColor: '#f59e0b', width: (b.pendingPct || 0) + '%' }" title="Pending"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Distribution by Service Type --}}
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200 space-y-4">
            <div class="flex items-center justify-between border-b pb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                        <span>🏷️</span> Rincian Tipe Layanan (Room Type)
                    </h3>
                    <p class="text-xs text-gray-400">Persentase kontribusi omset & rincian cabang penyumbang</p>
                </div>
                <span class="text-[11px] font-semibold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md border border-purple-100" x-text="serviceStats.length + ' Tipe Layanan'"></span>
            </div>

            <div class="space-y-3">
                <template x-for="s in serviceStats" :key="s.name">
                    <div class="p-3 rounded-xl border border-gray-100 hover:border-purple-100 hover:bg-purple-50/20 transition-all space-y-2">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="font-bold text-sm text-gray-900" x-text="s.name"></span>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="text-[10px] text-gray-400 font-semibold">Sumber Cabang:</span>
                                    <template x-for="c in s.branchList" :key="c.name">
                                        <span class="text-[11px] bg-purple-50/80 text-purple-700 px-2 py-0.5 rounded-md border border-purple-100 font-semibold" 
                                              x-text="c.name + ': ' + formatRupiah(c.revenue)">
                                        </span>
                                    </template>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="font-extrabold text-sm text-purple-700" x-text="formatRupiah(s.revenue)"></span>
                                <span class="text-xs font-bold text-purple-500 ml-1" x-text="s.pct + '%'"></span>
                            </div>
                        </div>

                        <div class="w-full bg-gray-100 h-2.5 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-purple-500 to-indigo-600 h-full rounded-full transition-all duration-500" :style="'width: ' + s.pct + '%'"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- 4. TOP CUSTOMERS — LEADERBOARD ⇄ DETAIL (satu section, dua tampilan; tanpa popup) --}}
    <div id="leaderboard-section" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        {{-- ============ TAMPILAN A: LEADERBOARD ============ --}}
        <div x-show="!detailCustomer">
            <div class="p-5 border-b flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                        <span>🏆</span> Top Customer Leaderboard
                    </h3>
                    <p class="text-xs text-gray-500">Daftar pelanggan dengan akumulasi transaksi & omset terbesar</p>
                </div>
                <span class="text-xs text-gray-400 font-semibold" x-text="'Total Customer Unik: ' + topCustomers.length"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-wider border-b">
                            <th class="py-3 px-4 text-center">Peringkat</th>
                            <th class="py-3 px-4">Nama Pelanggan</th>
                            <th class="py-3 px-4">Kontak Email</th>
                            <th class="py-3 px-4 text-center">Total Booking</th>
                            <th class="py-3 px-4 text-right">Settlement (Lunas)</th>
                            <th class="py-3 px-4 text-right">Pending (Potensi)</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <template x-for="(cust, index) in topCustomers.slice(0, 15)" :key="cust.email">
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="py-3.5 px-4 text-center font-bold">
                                    <span class="w-7 h-7 rounded-full inline-flex items-center justify-center text-xs shadow-2xs"
                                          :class="index === 0 ? 'bg-amber-100 text-amber-800 border border-amber-300 font-extrabold' : (index === 1 ? 'bg-gray-200 text-gray-800 font-bold' : (index === 2 ? 'bg-orange-100 text-orange-800 font-bold' : 'text-gray-500 bg-gray-50'))"
                                          x-text="'#' + (index + 1)">
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-gray-900" x-text="cust.name"></td>
                                <td class="py-3.5 px-4 text-gray-500 text-xs" x-text="cust.email"></td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="font-extrabold text-indigo-600 block text-xs" x-text="cust.totalBookings + ' Transaksi'"></span>
                                    <span class="text-[10px] text-gray-400 font-medium" x-text="cust.settlementCount + ' lunas • ' + cust.pendingCount + ' pending'"></span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-extrabold text-emerald-600" x-text="formatRupiah(cust.settlementRevenue)"></td>
                                <td class="py-3.5 px-4 text-right font-bold text-amber-600" x-text="formatRupiah(cust.pendingRevenue)"></td>
                                <td class="py-3.5 px-4 text-center">
                                    <button @click="openCustomerDetail(cust)"
                                            title="Lihat rincian transaksi pelanggan"
                                            class="px-3 py-1.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg border border-indigo-200 transition-all inline-flex items-center gap-1 cursor-pointer">
                                        <span>👁️</span> Detail
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ============ TAMPILAN B: DETAIL TRANSAKSI PELANGGAN ============ --}}
        <div x-show="detailCustomer" x-cloak>
            {{-- Header detail --}}
            <div class="p-5 border-b flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <button @click="detailCustomer = null"
                            class="mt-0.5 w-9 h-9 shrink-0 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-lg transition-all cursor-pointer"
                            title="Kembali ke leaderboard">
                        ←
                    </button>
                    <div>
                        <h3 class="text-base font-bold text-gray-800" x-text="detailCustomer?.name"></h3>
                        <p class="text-xs text-gray-500" x-text="detailCustomer?.email + (detailCustomer?.phone && detailCustomer?.phone !== '-' ? ' • ' + detailCustomer?.phone : '')"></p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100" x-text="(detailCustomer?.totalBookings || 0) + ' transaksi'"></span>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-100" x-text="'Lunas: ' + formatRupiah(detailCustomer?.settlementRevenue)"></span>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-100" x-text="'Pending: ' + formatRupiah(detailCustomer?.pendingRevenue)"></span>
                        </div>
                    </div>
                </div>
                <a :href="'{{ route('superadmin.booking.all') }}?search=' + encodeURIComponent(detailCustomer?.email || '')"
                   title="Buka di halaman All Bookings"
                   class="shrink-0 px-3 py-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg border border-emerald-200 transition-all inline-flex items-center gap-1">
                    <span>🔍</span> Buka di All Bookings
                </a>
            </div>

            {{-- Tabel transaksi pelanggan --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-wider border-b">
                            <th class="py-3 px-4">Order ID</th>
                            <th class="py-3 px-4">Tipe Layanan</th>
                            <th class="py-3 px-4">Lokasi Cabang</th>
                            <th class="py-3 px-4 text-right">Nominal</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <template x-for="tx in detailTxPaged()" :key="tx.orderId">
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="py-3.5 px-4 font-bold text-indigo-600 text-xs" x-text="tx.orderId"></td>
                                <td class="py-3.5 px-4 text-gray-700" x-text="tx.serviceType"></td>
                                <td class="py-3.5 px-4 text-gray-700" x-text="tx.branchName"></td>
                                <td class="py-3.5 px-4 text-right font-extrabold text-gray-900" x-text="formatRupiah(tx.amount)"></td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-md"
                                          :class="tx.status === 'settlement' ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : (tx.status === 'pending' ? 'bg-amber-50 text-amber-700 border border-amber-100' : 'bg-rose-50 text-rose-700 border border-rose-100')"
                                          x-text="tx.status === 'settlement' ? 'Lunas' : (tx.status === 'pending' ? 'Pending' : (tx.status || '-'))">
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <a :href="'{{ route('superadmin.booking.all') }}?search=' + encodeURIComponent(tx.orderId)"
                                       title="Buka & filter transaksi ini di All Bookings"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg border border-indigo-200 transition-all">
                                        <span>🔍</span> Lihat
                                    </a>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!(detailCustomer?.transactions || []).length">
                            <td colspan="6" class="py-8 text-center text-sm text-gray-400">Tidak ada transaksi.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Pagination tabel detail --}}
            <div x-show="detailTotalPages() > 1"
                 class="p-4 border-t flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                <span class="text-xs text-gray-500" x-text="detailRangeLabel()"></span>
                <div class="flex items-center gap-1">
                    <button @click="detailChangePage(detailPage - 1)" :disabled="detailPage <= 1"
                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-50">
                        Sebelumnya
                    </button>
                    <template x-for="p in detailPageNumbers()" :key="p">
                        <button @click="detailChangePage(p)"
                                class="px-3 py-1.5 rounded-lg border text-xs font-semibold"
                                :class="p === detailPage ? 'bg-indigo-600 text-white border-indigo-600' : 'hover:bg-gray-50'"
                                x-text="p">
                        </button>
                    </template>
                    <button @click="detailChangePage(detailPage + 1)" :disabled="detailPage >= detailTotalPages()"
                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-50">
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>

    </div>


</main>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('bookingStatsMonitor', () => ({
            selectedBranch: '',
            selectedPeriod: 'all',
            detailCustomer: null, // customer yang sedang dibuka di tampilan detail (null = leaderboard)
            detailPage: 1,
            detailPerPage: 10,
            
            rawBookings: @json($bookings ?? []),
            branches: @json($mitras ?? []).flatMap(m => m.branches || []),
            serviceTypes: @json($serviceTypes ?? []),

            stats: {
                totalBookings: 0,
                totalRevenue: 0,
                avgOrderValue: 0,
                settlementCount: 0,
                pendingCount: 0,
                expiredCount: 0,
                settlementPct: 0,
                pendingPct: 0,
                expiredPct: 0,
                topService: '-',
                topServiceShare: 0
            },

            branchStats: [],
            serviceStats: [],
            topCustomers: [],

            init() {
                this.recalculateStats();
            },

            openCustomerDetail(cust) {
                this.detailCustomer = cust;
                this.detailPage = 1;
                // gulir ke atas section leaderboard agar tabel detail langsung terlihat
                this.$nextTick(() => this.$el.querySelector('#leaderboard-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },

            // ---- Pagination tabel detail transaksi pelanggan ----
            detailTxAll() {
                return this.detailCustomer?.transactions || [];
            },
            detailTotalPages() {
                return Math.max(1, Math.ceil(this.detailTxAll().length / this.detailPerPage));
            },
            detailTxPaged() {
                const start = (this.detailPage - 1) * this.detailPerPage;
                return this.detailTxAll().slice(start, start + this.detailPerPage);
            },
            detailChangePage(p) {
                const tp = this.detailTotalPages();
                if (p >= 1 && p <= tp) this.detailPage = p;
            },
            detailRangeLabel() {
                const total = this.detailTxAll().length;
                if (total === 0) return '0 transaksi';
                const start = (this.detailPage - 1) * this.detailPerPage + 1;
                const end = Math.min(this.detailPage * this.detailPerPage, total);
                return 'Menampilkan ' + start + '–' + end + ' dari ' + total + ' transaksi';
            },
            detailPageNumbers() {
                const total = this.detailTotalPages();
                const cur = this.detailPage;
                let start = Math.max(1, cur - 2);
                let end = Math.min(total, cur + 2);
                if (cur <= 3) end = Math.min(total, 5);
                if (cur > total - 2) start = Math.max(1, total - 4);
                const pages = [];
                for (let i = start; i <= end; i++) pages.push(i);
                return pages;
            },

            resetFilters() {
                this.selectedBranch = '';
                this.selectedPeriod = 'all';
                this.recalculateStats();
            },

            formatRupiah(val) {
                return 'Rp ' + (val || 0).toLocaleString('id-ID');
            },

            recalculateStats() {
                // Filter berubah → kembali ke leaderboard (hindari menampilkan customer basi)
                this.detailCustomer = null;

                let filtered = this.rawBookings;

                // Branch filter
                if (this.selectedBranch) {
                    filtered = filtered.filter(b => b.branchId == this.selectedBranch);
                }

                // Period filter (data punya field `date` = Y-m-d)
                if (this.selectedPeriod && this.selectedPeriod !== 'all') {
                    const now = new Date();
                    let startMs = null;
                    if (this.selectedPeriod === 'this_month') {
                        startMs = new Date(now.getFullYear(), now.getMonth(), 1).getTime();
                    } else if (this.selectedPeriod === 'last_30') {
                        startMs = now.getTime() - 30 * 24 * 60 * 60 * 1000;
                    } else if (this.selectedPeriod === 'this_year') {
                        startMs = new Date(now.getFullYear(), 0, 1).getTime();
                    }
                    if (startMs !== null) {
                        filtered = filtered.filter(b => {
                            const d = new Date(b.date).getTime();
                            return !isNaN(d) && d >= startMs;
                        });
                    }
                }

                const settlementBookings = filtered.filter(b => (b.paymentStatus || '').toLowerCase() === 'settlement');
                const pendingBookings = filtered.filter(b => (b.paymentStatus || '').toLowerCase() === 'pending');
                const expiredBookings = filtered.filter(b => ['expired', 'expire', 'cancelled', 'failed'].includes((b.paymentStatus || '').toLowerCase()));

                // Stats calculations
                this.stats.totalBookings = filtered.length;
                this.stats.totalRevenue = settlementBookings.reduce((sum, b) => sum + (b.revenue || 0), 0);
                this.stats.pendingRevenue = pendingBookings.reduce((sum, b) => sum + (b.revenue || 0), 0);
                this.stats.grossRevenue = this.stats.totalRevenue + this.stats.pendingRevenue;
                this.stats.avgOrderValue = settlementBookings.length > 0 ? Math.round(this.stats.totalRevenue / settlementBookings.length) : 0;

                this.stats.settlementCount = settlementBookings.length;
                this.stats.pendingCount = pendingBookings.length;
                this.stats.expiredCount = expiredBookings.length;

                const total = this.stats.totalBookings || 1;
                this.stats.settlementPct = Math.round((this.stats.settlementCount / total) * 100);
                this.stats.pendingPct = Math.round((this.stats.pendingCount / total) * 100);
                this.stats.expiredPct = Math.round((this.stats.expiredCount / total) * 100);

                // Branch Breakdown (Exclude Pusat / Unassigned)
                const branchMap = {};
                filtered.forEach(b => {
                    let name = b.branchName;
                    if (!name || name === '-' || name.trim() === '' || name.includes('Pusat')) {
                        return; // Exclude Urban Office - Pusat
                    }
                    if (!branchMap[name]) {
                        branchMap[name] = { 
                            name, 
                            settlementRevenue: 0, 
                            pendingRevenue: 0, 
                            grossRevenue: 0,
                            settlementCount: 0,
                            pendingCount: 0,
                            totalCount: 0 
                        };
                    }
                    
                    const status = (b.paymentStatus || '').toLowerCase();
                    const amount = Number(b.revenue || 0);

                    if (status === 'settlement') {
                        branchMap[name].settlementRevenue += amount;
                        branchMap[name].settlementCount += 1;
                    } else if (status === 'pending') {
                        branchMap[name].pendingRevenue += amount;
                        branchMap[name].pendingCount += 1;
                    }

                    branchMap[name].grossRevenue += amount;
                    branchMap[name].totalCount += 1;
                });
                
                const totalGrossAll = this.stats.grossRevenue || 1;
                this.branchStats = Object.values(branchMap)
                    .map(b => {
                        const totalRev = b.grossRevenue || 1;
                        return {
                            ...b,
                            settlementPct: Math.round((b.settlementRevenue / totalRev) * 100),
                            pendingPct: Math.round((b.pendingRevenue / totalRev) * 100),
                            shareOfTotal: Math.round((b.grossRevenue / totalGrossAll) * 100)
                        };
                    })
                    .sort((a, b) => b.grossRevenue - a.grossRevenue);

                // Service Type Breakdown with Branch Attribution
                const serviceMap = {};
                filtered.forEach(b => {
                    let sName = b.serviceType;
                    if (!sName || ['203', '301', '302'].includes(String(sName).trim())) {
                        sName = 'Private Office';
                    }

                    let branchName = b.branchName;
                    if (!branchName || branchName === '-' || branchName.includes('Pusat')) {
                        branchName = 'Belum Ditetapkan'; // jujur: booking tanpa cabang, jangan diatribusikan ke cabang riil
                    }

                    if (!serviceMap[sName]) {
                        serviceMap[sName] = { 
                            name: sName, 
                            revenue: 0, 
                            count: 0, 
                            branches: {} 
                        };
                    }

                    const isSettlement = (b.paymentStatus || '').toLowerCase() === 'settlement';
                    const amount = Number(b.revenue || 0);

                    if (isSettlement) {
                        serviceMap[sName].revenue += amount;
                    }
                    serviceMap[sName].count += 1;

                    if (!serviceMap[sName].branches[branchName]) {
                        serviceMap[sName].branches[branchName] = { name: branchName, revenue: 0, count: 0 };
                    }
                    if (isSettlement) {
                        serviceMap[sName].branches[branchName].revenue += amount;
                    }
                    serviceMap[sName].branches[branchName].count += 1;
                });

                const totalRev = this.stats.totalRevenue || 1;
                this.serviceStats = Object.values(serviceMap)
                    .map(s => {
                        const branchList = Object.values(s.branches)
                            .filter(br => br.revenue > 0)
                            .sort((a, b) => b.revenue - a.revenue);

                        return {
                            ...s,
                            pct: Math.round((s.revenue / totalRev) * 100),
                            branchList: branchList
                        };
                    })
                    .filter(s => s.revenue > 0)
                    .sort((a, b) => b.revenue - a.revenue);

                if (this.serviceStats.length > 0) {
                    this.stats.topService = this.serviceStats[0].name;
                    this.stats.topServiceShare = this.serviceStats[0].pct;
                } else {
                    this.stats.topService = '-';
                    this.stats.topServiceShare = 0;
                }

                // Top Customers Leaderboard
                const custMap = {};
                filtered.forEach(b => {
                    const email = b.customerEmail || b.customerName || 'anon';
                    if (!custMap[email]) {
                        custMap[email] = { 
                            name: b.customerName || 'Pelanggan', 
                            email: email, 
                            phone: b.customerPhone || '-',
                            settlementRevenue: 0, 
                            pendingRevenue: 0, 
                            grossRevenue: 0,
                            settlementCount: 0, 
                            pendingCount: 0, 
                            expiredCount: 0,
                            totalBookings: 0,
                            roomTypes: {},
                            branches: {},
                            transactions: []
                        };
                    }

                    const status = (b.paymentStatus || '').toLowerCase();
                    const amount = Number(b.revenue || 0);

                    custMap[email].totalBookings += 1;

                    if (status === 'settlement') {
                        custMap[email].settlementRevenue += amount;
                        custMap[email].settlementCount += 1;
                    } else if (status === 'pending') {
                        custMap[email].pendingRevenue += amount;
                        custMap[email].pendingCount += 1;
                    } else if (['expired', 'expire', 'cancelled', 'failed'].includes(status)) {
                        custMap[email].expiredCount += 1;
                    }

                    custMap[email].grossRevenue += amount;

                    // Track Room Types
                    let rType = b.serviceType;
                    if (!rType || ['203', '301', '302'].includes(String(rType).trim())) rType = 'Private Office';
                    custMap[email].roomTypes[rType] = (custMap[email].roomTypes[rType] || 0) + 1;

                    // Track Branches
                    let bName = b.branchName;
                    if (!bName || bName === '-' || bName.includes('Pusat')) bName = 'Belum Ditetapkan';
                    custMap[email].branches[bName] = (custMap[email].branches[bName] || 0) + 1;

                    // Seluruh transaksi pelanggan (untuk tabel detail — bukan lagi dibatasi 5)
                    custMap[email].transactions.push({
                        orderId: b.id || b.transactionId || ('TRX-' + custMap[email].transactions.length),
                        serviceType: rType,
                        branchName: bName,
                        amount: amount,
                        status: status,
                        date: b.date || '-'
                    });
                });

                this.topCustomers = Object.values(custMap)
                    .map(c => {
                        const roomTypeList = Object.entries(c.roomTypes).map(([name, count]) => ({ name, count }));
                        const branchList = Object.entries(c.branches).map(([name, count]) => ({ name, count }));

                        return {
                            ...c,
                            roomTypeList,
                            branchList
                        };
                    })
                    .sort((a, b) => b.settlementRevenue - a.settlementRevenue);
            }
        }));
    });
</script>
@endsection
