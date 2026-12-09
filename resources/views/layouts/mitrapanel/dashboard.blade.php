@extends('layouts.mitrapanel')

@section('title', 'Dashboard')

@section('page-title', 'Dashboard')
@section('page-subtitle', 'Selamat datang di panel mitra')

@push('styles')
<style>
    /* Custom scrollbar untuk dropdown */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    /* Style untuk date input */
    input[type="date"]::-webkit-calendar-picker-indicator {
        cursor: pointer;
        opacity: 0.6;
        filter: invert(0.5);
    }

    input[type="date"]::-webkit-calendar-picker-indicator:hover {
        opacity: 1;
    }

    /* Modal backdrop blur */
    .modal-backdrop {
        backdrop-filter: blur(4px);
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="dashboardData()">

    {{-- Header Section --}}
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

        {{-- Filter Lokasi --}}
        <div class="relative" @click.away="openLocationFilter = false">
            <button @click="openLocationFilter = !openLocationFilter"
                    type="button"
                    class="flex items-center justify-between w-full sm:w-64 px-4 py-2.5 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 transition">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span class="text-sm font-medium text-gray-700" x-text="selectedLocation.name"></span>
                </div>
                <svg class="w-5 h-5 text-gray-400 transition-transform" :class="{'rotate-180': openLocationFilter}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            {{-- Dropdown --}}
            <div x-show="openLocationFilter"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="absolute right-0 mt-2 w-full sm:w-64 bg-white border border-gray-200 rounded-lg shadow-lg overflow-hidden z-50">
                <div class="max-h-64 overflow-y-auto custom-scrollbar">
                    <template x-for="location in locations" :key="location.id">
                        <button @click="selectLocation(location)"
                                type="button"
                                class="w-full text-left px-4 py-3 hover:bg-gray-50 transition flex items-center space-x-3"
                                :class="selectedLocation.id === location.id ? 'bg-blue-50' : ''">
                            <svg class="w-4 h-4" :class="selectedLocation.id === location.id ? 'text-blue-600' : 'text-gray-400'" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-sm font-medium" :class="selectedLocation.id === location.id ? 'text-blue-600' : 'text-gray-700'" x-text="location.name"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Custom Date Range Filter --}}
        <div class="flex items-center space-x-2">
            {{-- Period Quick Filters --}}
            <div class="flex items-center space-x-2 bg-gray-100 p-1 rounded-lg">
                <button @click="changePeriod('daily')"
                        type="button"
                        class="px-3 py-1.5 text-xs rounded-md font-medium transition whitespace-nowrap"
                        :class="currentPeriod === 'daily' ? 'bg-white text-gray-900 shadow' : 'text-gray-600 hover:text-gray-900'">
                    Hari Ini
                </button>
                <button @click="changePeriod('monthly')"
                        type="button"
                        class="px-3 py-1.5 text-xs rounded-md font-medium transition whitespace-nowrap"
                        :class="currentPeriod === 'monthly' ? 'bg-white text-gray-900 shadow' : 'text-gray-600 hover:text-gray-900'">
                    Bulan Ini
                </button>
                <button @click="changePeriod('yearly')"
                        type="button"
                        class="px-3 py-1.5 text-xs rounded-md font-medium transition whitespace-nowrap"
                        :class="currentPeriod === 'yearly' ? 'bg-white text-gray-900 shadow' : 'text-gray-600 hover:text-gray-900'">
                    Tahun Ini
                </button>
                <button @click="openCustomRange = true; currentPeriod = 'custom_range'"
                        type="button"
                        class="px-3 py-1.5 text-xs rounded-md font-medium transition whitespace-nowrap"
                        :class="currentPeriod === 'custom_range' ? 'bg-white text-blue-600 shadow' : 'text-gray-600 hover:text-gray-900'">
                    Custom Range
                </button>
            </div>

            {{-- TAMPILKAN DATE RANGE YANG DIPILIH --}}
            <div x-show="currentPeriod === 'custom_range' && selectedStartDate && selectedEndDate"
                 class="flex items-center space-x-1 bg-blue-50 px-3 py-1.5 rounded-lg">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span class="text-xs font-medium text-blue-700" x-text="formatDateRange(selectedStartDate, selectedEndDate)"></span>
            </div>
        </div>
    </header>

    {{-- Quick Stats Cards --}}
    <section class="grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-4 gap-3 md:gap-4 lg:gap-6">
        {{-- Total Transaksi --}}
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 p-4 rounded-xl shadow-sm text-white relative">
            {{-- Icon di pojok atas kanan --}}
            <div class="absolute top-3 right-3 bg-white/20 p-1.5 rounded-lg flex-shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 lg:w-7 lg:h-7" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>
                </svg>
            </div>
            <div class="pr-10"> {{-- Beri padding right untuk space icon --}}
                <p class="text-blue-100 text-xs font-medium">Total Transaksi</p>
                <p class="text-lg sm:text-xl lg:text-2xl font-bold mt-1" x-text="stats.totalTransactions"></p>
                <p class="text-blue-100 text-xs mt-0.5" x-text="getPeriodLabel()"></p>
            </div>
        </div>

        {{-- Total Revenue --}}
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 p-4 rounded-xl shadow-sm text-white relative">
            <div class="absolute top-3 right-3 bg-white/20 p-1.5 rounded-lg flex-shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 lg:w-7 lg:h-7" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"/>
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="pr-10">
                <p class="text-orange-100 text-xs font-medium">Bagi Hasil & Komisi</p>
                <p class="text-xl sm:text-2xl lg:text-3xl font-bold mt-1" x-text="formatCurrency(stats.totalRevenue)"></p>
                <p class="text-orange-100 text-xs mt-0.5" x-text="stats.grossRevenue ? `Bulan ini (Omzet: ${formatCurrency(stats.grossRevenue)})` : 'Bulan ini'"></p>
            </div>
        </div>

        {{-- Lokasi Aktif --}}
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 p-4 rounded-xl shadow-sm text-white relative">
            <div class="absolute top-3 right-3 bg-white/20 p-1.5 rounded-lg flex-shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 lg:w-7 lg:h-7" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="pr-10">
                <p class="text-purple-100 text-xs font-medium">Lokasi Aktif</p>
                <p class="text-lg sm:text-xl lg:text-2xl font-bold mt-1" x-text="stats.activeLocations"></p>
                <p class="text-purple-100 text-xs mt-0.5" x-text="getPeriodLabel()"></p>
            </div>
        </div>

        {{-- Booking Pending --}}
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 p-4 rounded-xl shadow-sm text-white relative">
            <div class="absolute top-3 right-3 bg-white/20 p-1.5 rounded-lg flex-shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 lg:w-7 lg:h-7" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="pr-10">
                <p class="text-orange-100 text-xs font-medium">Booking Pending</p>
                <p class="text-lg sm:text-xl lg:text-2xl font-bold mt-1" x-text="stats.pendingBookings"></p>
                <p class="text-orange-100 text-xs mt-0.5" x-text="getPeriodLabel()"></p>
            </div>
        </div>
    </section>

    {{-- Chart Section --}}
    <section class="bg-white p-6 rounded-2xl shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Grafik Transaksi</h3>
                <p class="text-sm text-gray-500 mt-1" x-text="getChartSubtitle()"></p> {{-- MODIFIKASI INI --}}
            </div>
        </div>

        {{-- Canvas untuk Chart --}}
        <div class="relative" style="height: 400px;">
            <canvas id="transactionChart"></canvas>
        </div>
    </section>

    {{-- Recent Transactions --}}
    <section class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Transaksi Terbaru</h3>
                <p class="text-sm text-gray-500 mt-1">5 transaksi terakhir</p>
            </div>
        </div>

        <div class="overflow-x-auto -mx-2 sm:mx-0">
            <div class="min-w-[500px] sm:min-w-0">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-2 py-2 sm:px-3 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider whitespace-nowrap">Tanggal</th>
                            <th class="px-2 py-2 sm:px-3 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Layanan</th>
                            <th class="px-2 py-2 sm:px-3 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">Customer</th>
                            <th class="px-2 py-2 sm:px-3 sm:py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider whitespace-nowrap">Nominal</th>
                            <th class="px-2 py-2 sm:px-3 sm:py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <template x-for="transaction in recentTransactions" :key="transaction.id">
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-2 py-3 sm:px-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-gray-600" x-text="transaction.date"></td>
                                <td class="px-2 py-3 sm:px-3 sm:py-4">
                                    <span class="text-xs sm:text-sm font-medium text-gray-900 break-words line-clamp-1" x-text="transaction.service"></span>
                                </td>
                                <td class="px-2 py-3 sm:px-3 sm:py-4 text-xs sm:text-sm text-gray-600 hidden sm:table-cell break-words" x-text="transaction.customer"></td>
                                <td class="px-2 py-3 sm:px-3 sm:py-4 whitespace-nowrap text-right text-xs sm:text-sm font-semibold text-gray-900" x-text="formatCurrency(transaction.amount)"></td>
                                <td class="px-2 py-3 sm:px-3 sm:py-4 whitespace-nowrap text-center">
                                    <span class="px-1.5 py-0.5 sm:px-2 sm:py-1 inline-flex text-xs leading-4 font-semibold rounded-full"
                                        :class="{
                                            'bg-green-100 text-green-800': transaction.status === 'success',
                                            'bg-yellow-100 text-yellow-800': transaction.status === 'pending',
                                            'bg-red-100 text-red-800': transaction.status === 'failed'
                                        }"
                                        x-text="transaction.status === 'success' ? 'Sukses' : transaction.status === 'pending' ? 'Pending' : 'Gagal'">
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Custom Date Range Modal --}}
    <div x-show="openCustomRange"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">

        <div @click.away="openCustomRange = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-md">

            {{-- Modal Header --}}
            <div class="flex items-center justify-between p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Pilih Rentang Tanggal</h3>
                <button @click="openCustomRange = false"
                        type="button"
                        class="text-gray-400 hover:text-gray-600 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6">
                <div class="space-y-4">
                    {{-- Start Date --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Tanggal Mulai
                        </label>
                        <input type="date"
                               x-model="selectedStartDate"
                               max="{{ date('Y-m-d') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    {{-- End Date --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Tanggal Akhir
                        </label>
                        <input type="date"
                               x-model="selectedEndDate"
                               max="{{ date('Y-m-d') }}"
                               :min="selectedStartDate"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    {{-- Info --}}
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <div class="flex items-start space-x-2">
                            <svg class="w-4 h-4 text-blue-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div class="text-xs text-blue-700">
                                <p class="font-medium">Maksimal rentang: 365 hari</p>
                                <p x-show="selectedStartDate && selectedEndDate" class="mt-1">
                                    Rentang: <span x-text="calculateDaysDifference(selectedStartDate, selectedEndDate)"></span> hari
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-end space-x-3 p-6 border-t">
                <button @click="openCustomRange = false"
                        type="button"
                        class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-900 transition">
                    Batal
                </button>
                <button @click="applyCustomRange()"
                        type="button"
                        :disabled="!selectedStartDate || !selectedEndDate"
                        class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Terapkan Filter
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
function dashboardData() {
    return {
        // State
        openLocationFilter: false,
        currentPeriod: 'monthly',
        chart: null,
        isLoading: false,
        openCustomRange: false,
        selectedStartDate: null,
        selectedEndDate: null,

        // State untuk menyimpan custom range data
        customRangeData: {
            start_date: null,
            end_date: null
        },
        
        // Data Lokasi (akan di-fetch dari API)
        locations: [],
        selectedLocation: { id: 0, name: 'Semua Lokasi', slug: 'all' },
        
        // Stats (akan di-fetch dari API)
        stats: {
            totalTransactions: 0,
            totalRevenue: 0,
            activeLocations: 0,
            pendingBookings: 0
        },
        
        // Recent Transactions (akan di-fetch dari API)
        recentTransactions: [],
        
        // Chart Data (akan di-fetch dari API)
        chartData: {
            daily: { labels: [], data: [] },
            monthly: { labels: [], data: [] },
            yearly: { labels: [], data: [] }
        },
        
        // Methods
        async init() {
            // Inisialisasi tanggal default
            const today = new Date().toISOString().split('T')[0];
            const thirtyDaysAgo = new Date();
            thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
            const defaultStartDate = thirtyDaysAgo.toISOString().split('T')[0];

            this.selectedStartDate = defaultStartDate;
            this.selectedEndDate = today;
            this.customRangeData.start_date = defaultStartDate;
            this.customRangeData.end_date = today;

            await this.fetchLocations();
            await this.fetchDashboardData();
            await this.fetchInitialRecentTransactions();
        },
        
        // ✅ GUNAKAN URL YANG SUDAH ADA
        async fetchLocations() {
            try {
                const response = await fetch('/mitrapanel/api/locations');
                const data = await response.json();
                
                console.log('📍 FULL Locations API Response:', data);
                console.log('📍 Locations array:', data.locations);
                console.log('📍 First location:', data.locations[0]);
                
                if (data.success) {
                    this.locations = [
                        { id: 0, name: 'Semua Lokasi', slug: 'all' },
                        ...data.locations.map(loc => ({
                            id: loc.id,
                            name: loc.name,
                            slug: loc.slug,
                            transactionCount: loc.transaction_count || 0
                        }))
                    ];

                    // Debug: Cek apakah ada location dengan id=0 di response
                    const hasZeroId = data.locations.some(loc => loc.id === 0);
                    console.log('📍 Has location with id=0 in API?', hasZeroId);
                }
            } catch (error) {
                console.error('Error fetching locations:', error);
            }
        },
        
        // ✅ GUNAKAN URL YANG SUDAH ADA
        async fetchDashboardData() {
            console.log('=== FETCH DASHBOARD DATA ===');
            console.log('Requested period:', this.currentPeriod);
            console.log('Selected location:', {
                id: this.selectedLocation.id,
                name: this.selectedLocation.name,
                isAllLocations: this.selectedLocation.id === 0
            });

            this.isLoading = true;
            try {
                // Tentukan location_id berdasarkan endpoint
                let apiLocationId = this.selectedLocation.id;

                // Untuk services endpoint, kita mungkin perlu ID yang berbeda
                if (this.currentPeriod === 'custom_range' && this.selectedLocation.id === 0) {
                    console.log('⚠️ Custom range + Semua Lokasi: Need special handling');

                    // Option 1: Gunakan first available location ID
                    if (this.locations.length > 1 && this.locations[1]) { // Skip "Semua Lokasi"
                        apiLocationId = this.locations[1].id;
                        console.log(`🔄 Using first available location ID: ${apiLocationId}`);
                    }

                    // Option 2: Fallback ke dashboard endpoint
                    await this.fetchCustomRangeForAllLocations();
                    return;
                }

                // Lanjutkan dengan API call biasa
                if (this.currentPeriod === 'custom_range') {
                    await this.fetchCustomRangeWithLocation(apiLocationId);
                } else {
                    await this.fetchRegularDashboardData(apiLocationId);
                }

                // Update chart
                setTimeout(() => {
                    this.updateChart();
                }, 100);

            } catch (error) {
                console.error('Error:', error);
                this.getDefaultData();
            } finally {
                this.isLoading = false;
            }
        },

        // Fetch custom range dengan location yang tepat
        async fetchCustomRangeWithLocation(locationId) {
            console.log(`📊 Fetching custom range for location_id: ${locationId}`);

            if (!this.selectedStartDate || !this.selectedEndDate) {
                console.warn('Dates missing');
                return;
            }

            try {
                const params = new URLSearchParams({
                    location_id: locationId,
                    filter_type: 'custom_range',
                    start_date: this.selectedStartDate,
                    end_date: this.selectedEndDate
                });

                const response = await fetch(`/mitrapanel/lokasi/get-data?${params}`);
                const data = await response.json();

                console.log('📊 Services endpoint response:', {
                    success: data.success,
                    pending_bookings: data.summary?.pending_bookings,
                    totalOmzet: data.summary?.totalOmzet,
                    summary: data.summary
                });

                if (data.success) {
                    // ⚠️ PERBAIKAN: Log pending bookings sebelum processing
                    console.log('📌 PENDING BOOKINGS from API:', data.summary?.pending_bookings);

                    // Gunakan function yang sudah didefinisikan
                    this.processCustomRangeData(data);

                    // ⚠️ DOUBLE CHECK: Setelah processing, log hasilnya
                    console.log('📌 PENDING BOOKINGS after processing:', this.stats.pendingBookings);
                } else {
                    console.error('Services endpoint failed:', data.message);
                    await this.fetchCustomRangeFallback(locationId);
                }
            } catch (error) {
                console.error('Services endpoint error:', error);
                await this.fetchCustomRangeFallback(locationId);
            }
        },

        // ⚠️ TAMBAHKAN: Function khusus untuk fetch initial recent transactions
        async fetchInitialRecentTransactions() {
            // Hanya fetch jika recentTransactions masih kosong
            if (this.recentTransactions.length === 0) {
                console.log('🔄 Fetching initial recent transactions...');

                try {
                    // Gunakan endpoint yang sama TAPI tanpa filter
                    const response = await fetch('/mitrapanel/api/dashboard-data?recent_only=true');
                    const data = await response.json();

                    if (data.success && data.recentTransactions) {
                        // Simpan 5 transaksi terbaru
                        this.recentTransactions = data.recentTransactions.slice(0, 5);
                        console.log(`✅ Loaded ${this.recentTransactions.length} recent transactions`);
                    }
                } catch (error) {
                    console.warn('Could not fetch recent transactions, using default:', error);
                    // Gunakan default dari getDefaultData()
                }
            }
        },
        
        // ✅ FUNCTION KHUSUS UNTUK NON-CUSTOM RANGE (daily, monthly, yearly)
        processRegularDashboardData(data) {
            console.log('📊 Processing regular dashboard data');

            // Update recent transactions jika masih kosong
            if (this.recentTransactions.length === 0 && data.recentTransactions) {
                this.recentTransactions = data.recentTransactions.slice(0, 5);
            }

            // Untuk non-custom range, hitung stats dari transactions
            const transactionsForCalculation = data.recentTransactions || [];
            this.calculateStatsFromTransactions(transactionsForCalculation, this.currentPeriod);

            // ⚠️ PERBAIKAN: Jika API tidak memberikan chartData yang benar,
            // GENERATE chart data dari transactions yang sudah di-filter
            const filteredTransactions = this.filterTransactionsByPeriod(transactionsForCalculation, this.currentPeriod);

            // Gunakan function yang sudah ada: generateCustomRangeChart() tapi adaptasi
            // Kita bisa reuse function ini dengan sedikit modifikasi
            this.generateChartForPeriod(filteredTransactions, this.currentPeriod);

            console.log('✅ Regular data processed with chart generation');
        },

        generateChartForPeriod(transactions, period) {
            if (!transactions || transactions.length === 0) {
                console.log(`No transactions for ${period} chart`);
                this.chartData[period] = { labels: [], data: [] };
                return;
            }

            console.log(`Generating chart from ${transactions.length} transactions for ${period}`);

            let labels = [];
            let data = [];
            const now = new Date();

            if (period === 'custom_range') {
                // Untuk custom range, gunakan logic yang sudah ada
                this.generateCustomRangeChart(transactions);
                return;
            }

            switch(period) {
                case 'daily':
                    // Group by jam (0-23)
                    const hourlyData = Array(24).fill(0);
                    const hourlyLabels = Array.from({length: 24}, (_, i) => `${i}:00`);

                    transactions.forEach(transaction => {
                        try {
                            const transDate = new Date(transaction.date);
                            const hour = transDate.getHours();
                            hourlyData[hour]++;
                        } catch (error) {
                            console.warn('Error parsing transaction date:', error);
                        }
                    });

                    labels = hourlyLabels;
                    data = hourlyData;
                    break;

                case 'monthly':
                    // Group by tanggal dalam bulan ini
                    const currentYear = now.getFullYear();
                    const currentMonth = now.getMonth();
                    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

                    const dailyData = Array(daysInMonth).fill(0);
                    const dailyLabels = Array.from({length: daysInMonth}, (_, i) => `${i + 1}`);

                    transactions.forEach(transaction => {
                        try {
                            const transDate = new Date(transaction.date);
                            if (transDate.getMonth() === currentMonth && transDate.getFullYear() === currentYear) {
                                const day = transDate.getDate() - 1;
                                if (day >= 0 && day < daysInMonth) {
                                    dailyData[day]++;
                                }
                            }
                        } catch (error) {
                            console.warn('Error parsing transaction date:', error);
                        }
                    });

                    labels = dailyLabels;
                    data = dailyData;
                    break;

                case 'yearly':
                    // Group by bulan (Jan-Des)
                    const monthlyData = Array(12).fill(0);
                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

                    transactions.forEach(transaction => {
                        try {
                            const transDate = new Date(transaction.date);
                            if (transDate.getFullYear() === now.getFullYear()) {
                                const month = transDate.getMonth();
                                monthlyData[month]++;
                            }
                        } catch (error) {
                            console.warn('Error parsing transaction date:', error);
                        }
                    });

                    labels = monthNames;
                    data = monthlyData;
                    break;
            }

            this.chartData[period] = {
                labels: labels,
                data: data
            };

            console.log(`✅ Generated ${period} chart:`, {
                labels: labels.slice(0, 5), // Log first 5 labels
                data: data.slice(0, 5),     // Log first 5 data points
                total: data.reduce((sum, val) => sum + val, 0)
            });
        },

        // Fallback menggunakan dashboard endpoint
        async fetchCustomRangeFallback(locationId) {
            console.log('🔄 Using dashboard endpoint fallback');

            const params = new URLSearchParams({
                location_id: locationId,
                filter_type: 'custom_range',
                start_date: this.selectedStartDate,
                end_date: this.selectedEndDate
            });

            const response = await fetch(`/mitrapanel/api/dashboard-data?${params}`);
            const data = await response.json();

            if (data.success) {
                this.generateCustomRangeChart(data.recentTransactions);
                this.recentTransactions = data.recentTransactions || [];
            } else {
                console.error('Fallback also failed');
                this.getDefaultData();
            }
        },

        // Handle custom range untuk "Semua Lokasi"
        async fetchCustomRangeForAllLocations() {
            console.log('🌍 Fetching custom range for ALL locations');

            // Karena services endpoint tidak support location_id=0,
            // kita aggregate data dari semua locations

            // 1. Dapatkan semua locations (selain "Semua Lokasi")
            const specificLocations = this.locations.filter(loc => loc.id !== 0);

            if (specificLocations.length === 0) {
                console.log('No specific locations found');
                this.getDefaultData();
                return;
            }

            console.log(`Found ${specificLocations.length} specific locations`);

            // 2. Fetch data untuk setiap location (bisa parallel)
            const promises = specificLocations.map(loc =>
                this.fetchLocationData(loc.id)
            );

            try {
                const results = await Promise.all(promises);

                // 3. Aggregate data
                this.aggregateCustomRangeData(results);

            } catch (error) {
                console.error('Error aggregating location data:', error);
                // Fallback ke first location
                await this.fetchCustomRangeWithLocation(specificLocations[0].id);
            }
        },

        // Fetch data untuk single location
        async fetchLocationData(locationId) {
            const params = new URLSearchParams({
                location_id: locationId,
                filter_type: 'custom_range',
                start_date: this.selectedStartDate,
                end_date: this.selectedEndDate
            });

            const response = await fetch(`/mitrapanel/lokasi/get-data?${params}`);
            return response.json();
        },

        // Aggregate data dari multiple locations
        aggregateCustomRangeData(results) {
            const successfulResults = results.filter(r => r.success);

            if (successfulResults.length === 0) {
                console.log('No successful location data');
                this.getDefaultData();
                return;
            }

            console.log(`Aggregating data from ${successfulResults.length} locations`);

            // Aggregate services
            const allServices = [];
            let totalOmzet = 0;

            successfulResults.forEach(result => {
                if (result.services) {
                    allServices.push(...result.services);
                }
                if (result.summary?.totalOmzet) {
                    totalOmzet += result.summary.totalOmzet;
                }
            });

            // Process aggregated data
            this.calculateStatsFromServices(allServices, { totalOmzet });
            this.generateChartFromServices(allServices);

            console.log('✅ Aggregated data for all locations:', {
                totalServices: allServices.length,
                totalOmzet: totalOmzet
            });
        },

        // Function untuk fetch regular dashboard data
        async fetchRegularDashboardData() {
            const params = new URLSearchParams({
                location_id: this.selectedLocation.id,
                filter_type: this.currentPeriod
            });

            const response = await fetch(`/mitrapanel/api/dashboard-data?${params}`);
            const data = await response.json();

            console.log('📊 API Response for:', this.currentPeriod);
            console.log('🔍 Has pending_bookings in response?', 'pending_bookings' in (data.summary || {}));

            if (data.success) {
                // ⚠️ PERIKSA: Jika API dashboard-data sudah ada pending_bookings
                if (data.summary?.pending_bookings !== undefined) {
                    console.log('📌 Using pending_bookings from API:', data.summary.pending_bookings);

                    // Kalau ada, gunakan seperti custom range
                    this.stats = {
                        totalTransactions: data.stats?.totalTransactions || 0,
                        totalRevenue: data.stats?.totalRevenue || 0,
                        activeLocations: data.stats?.activeLocations || 1,
                        pendingBookings: data.summary.pending_bookings // ⚠️ GUNAKAN INI
                    };

                    this.recentTransactions = data.recentTransactions || [];

                } else {
                    // Kalau tidak ada, hitung manual (seperti sebelumnya)
                    this.processRegularDashboardData(data);
                }

            } else {
                console.error('API error:', data);
                this.getDefaultData();
            }
        },

        // Hitung stats dari transactions
        calculateStatsFromTransactions(transactions, period) {
            if (!transactions || !Array.isArray(transactions)) {
                console.log(`No transactions for ${period}`);
                this.stats = {
                    totalTransactions: 0,
                    totalRevenue: 0,
                    activeLocations: this.stats.activeLocations || 1,
                    pendingBookings: 0  // ⚠️ SET KE 0 JIKA TIDAK ADA TRANSACTIONS
                };
                return;
            }

            console.log(`Calculating stats from ${transactions.length} transactions for ${period}`);

            // Filter transactions berdasarkan period
            const filteredTransactions = this.filterTransactionsByPeriod(transactions, period);

            const totalTransactions = filteredTransactions.length;
            const totalRevenue = filteredTransactions.reduce((sum, t) => sum + (t.amount || 0), 0);

            // ⚠️ CRITICAL FIX: Hitung pending bookings dari filtered transactions
            const pendingBookings = filteredTransactions.filter(t => {
                // Check berbagai kemungkinan status pending
                const status = (t.status || '').toLowerCase();
                return status === 'pending' ||
                       status === 'waiting' ||
                       status === 'menunggu' ||
                       status === 'process' ||
                       status === 'processing';
            }).length;

            // Simpan stats dengan pendingBookings yang dihitung
            this.stats = {
                totalTransactions: totalTransactions,
                totalRevenue: totalRevenue,
                activeLocations: this.stats.activeLocations || 1,
                pendingBookings: pendingBookings  // ⚠️ GUNAKAN YANG DIHITUNG
            };

            console.log(`📊 ${period} stats CALCULATED:`, {
                transactions: totalTransactions,
                revenue: totalRevenue,
                pending: pendingBookings,
                filteredTransactions: filteredTransactions.length
            });
        },

        // Filter transactions berdasarkan period (jika backend tidak filter dengan benar)
        filterTransactionsByPeriod(transactions, period) {
            if (!transactions || transactions.length === 0) return [];

            const now = new Date();
            const currentYear = now.getFullYear();
            const currentMonth = now.getMonth();
            const currentDate = now.getDate();

            return transactions.filter(transaction => {
                try {
                    const transactionDate = new Date(transaction.date);

                    switch(period) {
                        case 'daily':
                            // Hari ini
                            return transactionDate.getDate() === currentDate &&
                                   transactionDate.getMonth() === currentMonth &&
                                   transactionDate.getFullYear() === currentYear;

                        case 'monthly':
                            // Bulan ini
                            return transactionDate.getMonth() === currentMonth &&
                                   transactionDate.getFullYear() === currentYear;

                        case 'yearly':
                            // Tahun ini
                            return transactionDate.getFullYear() === currentYear;

                        default:
                            return true;
                    }
                } catch (error) {
                    console.warn('Error parsing transaction date:', transaction.date, error);
                    return false;
                }
            });
        },

        // Calculate stats dari services array
        calculateStatsFromServices(services, summary) {
            if (!services || !Array.isArray(services)) {
                console.log('No services data');
                this.stats = {
                    totalTransactions: 0,
                    totalRevenue: 0,
                    activeLocations: this.stats.activeLocations || 1,
                    pendingBookings: 0
                };
                return;
            }

            console.log('📊 Calculating stats from services with summary:', summary);

            // Hitung total transactions dari semua services
            const totalTransactions = services.reduce((sum, service) => {
                return sum + (service.transactions || 0);
            }, 0);

            // ⚠️ PERBAIKAN: Gunakan totalOmzet dari summary, bukan hitung ulang
            const totalRevenue = summary?.totalOmzet || 0;

            // ⚠️ PERBAIKAN: Ambil pending_bookings dari summary (sudah dihitung backend)
            const pendingBookings = summary?.pending_bookings || 0;

            // Update stats
            this.stats = {
                totalTransactions: totalTransactions,
                totalRevenue: totalRevenue,
                activeLocations: this.stats.activeLocations || 1,
                pendingBookings: pendingBookings // ⚠️ GUNAKAN DARI SUMMARY
            };

            console.log('✅ Stats calculated:', {
                totalTransactions: totalTransactions,
                totalRevenue: totalRevenue,
                pendingBookings: pendingBookings,
                source: 'backend summary'
            });
        },

        // Generate chart data dari services
        generateChartFromServices(services) {
            if (!services || services.length === 0) {
                console.log('No services for chart');
                this.chartData.custom_range = { labels: [], data: [] };
                return;
            }

            console.log(`Generating chart from ${services.length} services`);

            // Untuk chart, kita bisa menampilkan per service type
            const labels = services.map(service => service.name);
            const data = services.map(service => service.transactions || 0);

            this.chartData.custom_range = {
                labels: labels,
                data: data
            };

            console.log('📈 Chart data from services:', {
                labels: labels,
                data: data,
                totalTransactions: data.reduce((sum, val) => sum + val, 0)
            });
        },

        // Update recent transactions format dari services
        updateRecentTransactionsFromServices(services) {
            if (!services || services.length === 0) {
                this.recentTransactions = [];
                return;
            }

            // Convert services ke transaction format untuk kompatibilitas
            this.recentTransactions = services.map((service, index) => {
                // Generate date based on current date minus index (untuk variety)
                const date = new Date();
                date.setDate(date.getDate() - index);

                return {
                    id: service.id || index + 1,
                    date: this.formatDate(date),
                    service: service.name,
                    customer: 'Customer', // Placeholder, bisa diisi dari API lain
                    amount: service.total || 0,
                    status: 'success' // Default
                };
            });

            console.log(`Converted ${services.length} services to transactions`);
        },

        generateCustomRangeChart(transactions) {
            if (!transactions || transactions.length === 0) {
                console.log('No transactions for custom range');
                this.chartData.custom_range = { labels: [], data: [] };
                return;
            }

            console.log(`Generating chart from ${transactions.length} transactions`);

            // Group by date
            const dateMap = {};

            transactions.forEach(transaction => {
                // Parse date dari format "12 Jan 2026"
                const dateStr = transaction.date;
                if (!dateMap[dateStr]) {
                    dateMap[dateStr] = 0;
                }
                dateMap[dateStr]++;
            });

            // Sort dates
            const sortedDates = Object.keys(dateMap).sort((a, b) => {
                return new Date(a) - new Date(b);
            });

            // Prepare chart data
            const labels = sortedDates;
            const data = sortedDates.map(date => dateMap[date]);

            this.chartData.custom_range = {
                labels: labels,
                data: data
            };

            console.log('Generated custom range chart data:', {
                labels: labels,
                data: data,
                totalTransactions: data.reduce((sum, val) => sum + val, 0)
            });
        },

        // Handle location selection
        async selectLocation(location) {
            console.log('📍 Location selected:', {
                id: location.id,
                name: location.name,
                isAllLocations: location.id === 0
            });

            this.selectedLocation = location;
            this.openLocationFilter = false;

            // Simpan original location data
            this.currentLocation = {
                id: location.id,
                name: location.name,
                slug: location.slug
            };

            await this.fetchDashboardData();
        },
        
        // Handle period change
        async changePeriod(period) {
            this.currentPeriod = period;
            this.openCustomRange = false; // Tutup modal jika terbuka

            // Reset ke default dates jika bukan custom range
            if (period !== 'custom_range') {
                this.selectedStartDate = null;
                this.selectedEndDate = null;
            }

            await this.fetchDashboardData();
        },
        
        // Apply custom date range
        applyCustomRange() {
            if (!this.selectedStartDate || !this.selectedEndDate) {
                alert('Silakan pilih tanggal mulai dan tanggal akhir');
                return;
            }

            // Validasi: end date tidak boleh sebelum start date
            if (new Date(this.selectedEndDate) < new Date(this.selectedStartDate)) {
                alert('Tanggal akhir tidak boleh sebelum tanggal mulai');
                return;
            }

            // Validasi: maksimal 365 hari
            const daysDiff = this.calculateDaysDifference(this.selectedStartDate, this.selectedEndDate);
            if (daysDiff > 365) {
                alert('Maksimal rentang tanggal adalah 365 hari');
                return;
            }

            this.currentPeriod = 'custom_range';
            this.openCustomRange = false;

            // Fetch data dengan custom range
            this.fetchDashboardData();
        },

        // Generate chart data dari services array
        generateChartDataFromServices(services) {
            if (!services || !Array.isArray(services)) {
                return { labels: [], data: [] };
            }

            return {
                labels: services.map(service => service.name),
                data: services.map(service => service.transactions || 0)
            };
        },

        // Format date helper
        formatDate(date) {
            return date.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric'
            });
        },

        formatDateRange(startDate, endDate) {
            if (!startDate || !endDate) return '';

            const formatDate = (dateString) => {
                const date = new Date(dateString);
                return date.toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                });
            };

            return `${formatDate(startDate)} - ${formatDate(endDate)}`;
        },

        // Hitung selisih hari
        calculateDaysDifference(startDate, endDate) {
            if (!startDate || !endDate) return 0;

            const start = new Date(startDate);
            const end = new Date(endDate);
            const diffTime = Math.abs(end - start);
            return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        },

        // Get period label untuk stats cards
        getPeriodLabel() {
            switch(this.currentPeriod) {
                case 'daily':
                    return 'Hari ini';
                case 'monthly':
                    return 'Bulan ini';
                case 'yearly':
                    return 'Tahun ini';
                case 'custom_range':
                    if (this.customRangeData.days_count) {
                        return `${this.customRangeData.days_count} hari`;
                    } else if (this.selectedStartDate && this.selectedEndDate) {
                        const days = this.calculateDaysDifference(this.selectedStartDate, this.selectedEndDate);
                        return `${days} hari`;
                    }
                    return 'Rentang kustom';
                default:
                    return 'Bulan ini';
            }
        },

        // Get chart subtitle
        getChartSubtitle() {
            const now = new Date();

            switch(this.currentPeriod) {
                case 'daily':
                    const today = now.toLocaleDateString('id-ID', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                    return `Transaksi per jam pada ${today}`;

                case 'monthly':
                    const monthName = now.toLocaleDateString('id-ID', { month: 'long' });
                    const year = now.getFullYear();
                    return `Transaksi per tanggal di ${monthName} ${year}`;

                case 'yearly':
                    return `Transaksi per bulan di tahun ${now.getFullYear()}`;

                case 'custom_range':
                    if (this.customRangeData.start_date && this.customRangeData.end_date) {
                        const start = this.formatDateDisplay(this.customRangeData.start_date);
                        const end = this.formatDateDisplay(this.customRangeData.end_date);
                        return `Transaksi ${start} - ${end}`;
                    }
                    return 'Transaksi dalam rentang waktu yang dipilih';

                default:
                    return 'Visualisasi transaksi';
            }
        },

        // Helper untuk format date display
        formatDateDisplay(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'short'
            });
        },

        formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        },
        
        initChart() {
            const ctx = document.getElementById('transactionChart');
            if (!ctx) {
                console.warn('Chart canvas not found');
                return;
            }
            
            // Destroy existing chart
            if (this.chart) {
                this.chart.destroy();
            }
            
            // Get data based on period
            let chartData;
            if (this.currentPeriod === 'custom_range') {
                chartData = this.chartData.custom_range || { labels: [], data: [] };
            } else {
                chartData = this.chartData[this.currentPeriod] || this.chartData.monthly || { labels: [], data: [] };
            }

            // Check if we have data
            if (!chartData.labels || chartData.labels.length === 0 ||
                !chartData.data || chartData.data.length === 0) {
                console.warn('No chart data available, showing empty state');
                this.renderEmptyChart(ctx, this.currentPeriod);
                return;
            }
            
            // ⚠️ PERBAIKAN: Customize X-axis ticks berdasarkan period
            const xAxisConfig = this.getXAxisConfig();
            
            try {
                this.chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: this.getChartLabel(),
                            data: chartData.data,
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            pointBackgroundColor: 'rgb(59, 130, 246)',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    padding: 20,
                                    font: {
                                        size: 12,
                                        weight: '500'
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                padding: 12,
                                titleFont: {
                                    size: 13,
                                    weight: '600'
                                },
                                bodyFont: {
                                    size: 13
                                },
                                cornerRadius: 8,
                                displayColors: false,
                                callbacks: {
                                    label: (context) => {
                                        let label = `${context.parsed.y} transaksi`;

                                        // Custom tooltip label berdasarkan period
                                        if (this.currentPeriod === 'daily') {
                                            label = `${context.parsed.y} transaksi jam ${context.label}`;
                                        } else if (this.currentPeriod === 'monthly') {
                                            label = `${context.parsed.y} transaksi tanggal ${context.label}`;
                                        } else if (this.currentPeriod === 'yearly') {
                                            label = `${context.parsed.y} transaksi bulan ${context.label}`;
                                        }

                                        return label;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    font: {
                                        size: 11
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)'
                                },
                                title: {
                                    display: true,
                                    text: 'Jumlah Transaksi',
                                    font: {
                                        size: 12,
                                        weight: '600'
                                    }
                                }
                            },
                            x: {
                                ticks: xAxisConfig.ticks,
                                grid: {
                                    display: false
                                },
                                title: {
                                    display: true,
                                    text: xAxisConfig.title,
                                    font: {
                                        size: 12,
                                        weight: '600'
                                    }
                                }
                            }
                        },
                        animation: {
                            duration: 300,
                            easing: 'linear'
                        }
                    }
                });
                
                console.log('✅ Chart initialized for period:', this.currentPeriod);
            } catch (error) {
                console.error('Chart error:', error);
                this.renderErrorChart(ctx, error.message);
            }
        },
        
        // ⚠️ TAMBAHKAN: Helper untuk X-axis config
        getXAxisConfig() {
            const config = {
                ticks: {
                    maxRotation: 45,
                    minRotation: 45,
                    font: {
                        size: 11
                    }
                },
                title: 'Periode'
            };

            switch(this.currentPeriod) {
                case 'daily':
                    config.ticks.callback = function(value, index) {
                        // Tampilkan setiap 3 jam untuk menghindari overcrowding
                        return index % 3 === 0 ? value : '';
                    };
                    config.title = 'Jam (0-23)';
                    break;

                case 'monthly':
                    config.ticks.callback = function(value, index) {
                        // Tampilkan setiap 5 tanggal
                        return (index % 5 === 0 || index === 0) ? `Tgl ${value}` : '';
                    };
                    config.title = 'Tanggal';
                    break;

                case 'yearly':
                    config.ticks.maxRotation = 0;
                    config.ticks.minRotation = 0;
                    config.title = 'Bulan';
                    break;

                case 'custom_range':
                    config.ticks.callback = function(value, index) {
                        // Untuk custom range, tampilkan semua label
                        return value;
                    };
                    config.title = 'Tanggal';
                    break;
            }

            return config;
        },

        renderEmptyChart(ctx, period) {
            const ctx2d = ctx.getContext('2d');
            ctx2d.clearRect(0, 0, ctx.width, ctx.height);

            ctx2d.fillStyle = '#f9fafb';
            ctx2d.fillRect(0, 0, ctx.width, ctx.height);

            ctx2d.font = '16px system-ui';
            ctx2d.fillStyle = '#6b7280';
            ctx2d.textAlign = 'center';
            ctx2d.textBaseline = 'middle';

            let message = 'Tidak ada data transaksi';
            if (period === 'custom_range') {
                message = 'Tidak ada data transaksi untuk rentang tanggal yang dipilih';
            }

            ctx2d.fillText(message, ctx.width / 2, ctx.height / 2);

            // Add subtitle
            ctx2d.font = '14px system-ui';
            ctx2d.fillStyle = '#9ca3af';
            ctx2d.fillText('Pilih rentang tanggal lain atau coba filter berbeda',
                           ctx.width / 2, ctx.height / 2 + 30);
        },

        updateChart() {
            console.log('📊 updateChart called for period:', this.currentPeriod);

            if (!this.chart) {
                console.log('📊 No chart instance, initializing...');
                this.initChart();
                return;
            }
            
            // Dapatkan data berdasarkan period
            let data;
            if (this.currentPeriod === 'custom_range') {
                data = this.chartData.custom_range || { labels: [], data: [] };
            } else {
                data = this.chartData[this.currentPeriod] || this.chartData.monthly || { labels: [], data: [] };
            }
            
            console.log('📊 Data for update:', {
                period: this.currentPeriod,
                labels: data.labels?.length || 0,
                data: data.data?.length || 0,
                currentLabels: this.chart.data.labels?.length || 0,
                currentData: this.chart.data.datasets?.[0]?.data?.length || 0
            });
            
            // Cek apakah data kosong
            if (!data.labels?.length || !data.data?.length) {
                console.warn('⚠️ No data to update, destroying chart');
                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }
                // Render empty state langsung
                this.renderEmptyChartDirectly();
                return;
            }
            
            // Cek apakah data benar-benar berubah
            try {
                const labelsChanged = JSON.stringify(this.chart.data.labels) !== JSON.stringify(data.labels);
                const dataChanged = JSON.stringify(this.chart.data.datasets[0].data) !== JSON.stringify(data.data);

                if (!labelsChanged && !dataChanged) {
                    console.log('📊 No data changes, skipping chart update');
                    return;
                }
            } catch (error) {
                console.warn('⚠️ Error comparing data, forcing update:', error);
            }

            console.log('🔄 Updating chart with new data');
            
            try {
                // SIMPLE FIX: Destroy dan buat chart baru (lebih aman)
                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }
                
                // Tunggu sedikit lalu init chart baru
                setTimeout(() => {
                    this.initChart();
                }, 50);
                
            } catch (error) {
                console.error('❌ Chart update error:', error);

                // Hancurkan chart yang error
                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }

                // Render error state
                this.renderErrorState();
            }
        },

        // TAMBAHKAN helper functions
        renderEmptyChartDirectly() {
            const ctx = document.getElementById('transactionChart');
            if (!ctx) return;

            const ctx2d = ctx.getContext('2d');
            ctx2d.clearRect(0, 0, ctx.width, ctx.height);

            ctx2d.fillStyle = '#f9fafb';
            ctx2d.fillRect(0, 0, ctx.width, ctx.height);

            ctx2d.font = '16px system-ui';
            ctx2d.fillStyle = '#6b7280';
            ctx2d.textAlign = 'center';
            ctx2d.textBaseline = 'middle';

            let message = 'Tidak ada data transaksi';
            if (this.currentPeriod === 'custom_range') {
                message = 'Tidak ada data transaksi untuk rentang tanggal yang dipilih';
            }

            ctx2d.fillText(message, ctx.width / 2, ctx.height / 2);
        },

        renderErrorState() {
            const ctx = document.getElementById('transactionChart');
            if (!ctx) return;

            const ctx2d = ctx.getContext('2d');
            ctx2d.clearRect(0, 0, ctx.width, ctx.height);

            ctx2d.fillStyle = '#fef2f2';
            ctx2d.fillRect(0, 0, ctx.width, ctx.height);

            ctx2d.font = '16px system-ui';
            ctx2d.fillStyle = '#dc2626';
            ctx2d.textAlign = 'center';
            ctx2d.textBaseline = 'middle';
            ctx2d.fillText('Error loading chart', ctx.width / 2, ctx.height / 2 - 20);

            ctx2d.font = '14px system-ui';
            ctx2d.fillStyle = '#9ca3af';
            ctx2d.fillText('Silakan refresh halaman atau coba filter lain',
                           ctx.width / 2, ctx.height / 2 + 20);
        },

        //  PROCESS CUSTOM RANGE DATA DARI SERVICES ENDPOINT
        processCustomRangeData(data) {
            console.log('🔧 Processing custom range data from services');

            // ⚠️ PERBAIKAN PASTI: Ambil pending_bookings langsung dari API
            const pendingBookings = data.summary?.pending_bookings || 0;

            // Hitung total transactions dari services
            const totalTransactions = data.services?.reduce((sum, service) => {
                return sum + (service.transactions || 0);
            }, 0) || 0;

            // Ambil total revenue dari summary
            const totalRevenue = data.summary?.totalOmzet || 0;

            // ⚠️ SET STATS DENGAN BENAR
            this.stats = {
                totalTransactions: totalTransactions,
                totalRevenue: totalRevenue,
                activeLocations: this.stats.activeLocations || 1,
                pendingBookings: pendingBookings // ⚠️ INI YANG BENAR
            };

            console.log('✅ Stats set from API:', {
                pendingBookings: pendingBookings,
                source: 'summary.pending_bookings'
            });

            // Generate chart
            this.generateChartFromServices(data.services);

            // Update custom range info
            this.customRangeData = {
                start_date: this.selectedStartDate,
                end_date: this.selectedEndDate,
                days_count: data.date_range?.days_count || 0
            };
        },

        // Check if transaction is pending
        isTransactionPending(transaction) {
            const status = (transaction.status || '').toLowerCase();
            return status === 'pending' ||
                   status === 'waiting' ||
                   status === 'menunggu' ||
                   status === 'process' ||
                   status === 'processing' ||
                   status === 'review' ||
                   status === 'diproses';
        },


        getChartLabel() {
            switch(this.currentPeriod) {
                case 'daily':
                    return 'Transaksi Hari Ini';
                case 'monthly':
                    return 'Transaksi Bulan Ini';
                case 'yearly':
                    return 'Transaksi Tahun Ini';
                case 'custom_range':
                    return 'Transaksi Rentang Kustom';
                default:
                    return 'Jumlah Transaksi';
            }
        },
        
        // Fallback default data
        getDefaultLocations() {
            this.locations = [
                { id: 0, name: 'Semua Lokasi', slug: 'all' },
                { id: 1, name: 'Urban Office Jakarta Pusat', slug: 'jakarta-pusat' },
                { id: 2, name: 'Urban Office Surabaya', slug: 'surabaya' },
                { id: 3, name: 'Urban Office Bandung', slug: 'bandung' },
                { id: 4, name: 'Urban Office Yogyakarta', slug: 'yogyakarta' },
                { id: 5, name: 'Urban Office Bali', slug: 'bali' }
            ];
        },
        
        getDefaultData() {
            console.log(`🔄 Getting default data for period: ${this.currentPeriod}`);
            
            const now = new Date();
            const currentYear = now.getFullYear();
            const currentMonth = now.getMonth();
            const currentDate = now.getDate();
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            
            // Untuk period tertentu, berikan data default yang sesuai
            switch(this.currentPeriod) {
                case 'daily':
                    this.stats = {
                        totalTransactions: 0,
                        totalRevenue: 0,
                        activeLocations: this.stats.activeLocations || 1,
                        pendingBookings: 0
                    };
                    // Chart per jam
                    this.chartData.daily = {
                        labels: Array.from({length: 24}, (_, i) => `${i}:00`),
                        data: Array(24).fill(0)
                    };
                    break;

                case 'yearly':
                    this.stats = {
                        totalTransactions: 0,
                        totalRevenue: 0,
                        activeLocations: this.stats.activeLocations || 1,
                        pendingBookings: 0
                    };
                    // Chart per bulan
                    this.chartData.yearly = {
                        labels: monthNames,
                        data: Array(12).fill(0)
                    };
                    break;

                case 'custom_range':
                    // Untuk custom range, kita sudah handle di function lain
                    break;

                default: // monthly
                    this.stats = {
                        totalTransactions: 156,
                        totalRevenue: 45750000,
                        activeLocations: 5,
                        pendingBookings: 8
                    };

                    // ⚠️ PERBAIKAN: Chart per tanggal, bukan per bulan
                    this.chartData.monthly = {
                        labels: Array.from({length: daysInMonth}, (_, i) => `${i + 1}`),
                        data: Array(daysInMonth).fill(0)
                    };

                    // Tambahkan beberapa data dummy untuk demo
                    this.chartData.monthly.data[4] = 5;    // 5 transaksi di tanggal 5
                    this.chartData.monthly.data[15] = 8;   // 8 transaksi di tanggal 16
                    this.chartData.monthly.data[25] = 3;   // 3 transaksi di tanggal 26

                    break;
            }
        },
        
        getDefaultChartData() {
            return {
                daily: {
                    labels: ['1 Oct', '2 Oct', '3 Oct', '4 Oct', '5 Oct', '6 Oct', '7 Oct'],
                    data: [12, 15, 8, 18, 22, 16, 20]
                },
                monthly: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                    data: [65, 59, 80, 81, 56, 78, 95, 88, 92, 105, 0, 0]
                },
                yearly: {
                    labels: ['2020', '2021', '2022', '2023', '2024'],
                    data: [450, 620, 780, 890, 950]
                },
                custom_range: {
                    labels: [],
                    data: []
                }
            };
        }
    }
}
</script>
@endpush
