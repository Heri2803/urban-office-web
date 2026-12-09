@extends('layouts.app')

@section('content')

@include('components.toast')

<script>
// ALPINE DATA DEFINITION
document.addEventListener('alpine:init', () => {
    Alpine.data('invoiceData', () => ({
        // ✅ TAMBAHKAN FLAG READY
        isReady: false,

        // Status State
        isFilterOpen: false, 
        // Inisialisasi data transaksi (invoice) dari Blade ke Alpine
        allTransactions: @json($transactions).map(t => ({
            ...t,
            isSyncing: false
        })), 
        filterDate: '',   
        filterRoomType: '',

        // ✅ Pagination State
        currentPage: 1,
        itemsPerPage: 6,

        // Pilihan Jenis Ruangan lengkap
        roomTypes: [
            'Private Office',
            'Virtual Office',
            'Meeting Room', 
            'Event Space', 
            'Coworking Space', 
            'Sharing Room'
        ],

        // Format Rupiah
        formatCurrency(value) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value || 0);
        },

        // Format Tanggal
        formatDate(dateStr) {
            if (!dateStr) return '-';
            return new Date(dateStr).toLocaleDateString('id-ID', {
                day: '2-digit', 
                month: 'short', 
                year: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit'
            });
        },

        // Computed property untuk hasil filter
        get filteredTransactions() {
            return this.allTransactions.filter(transaction => {
                const roomTypeMatch = this.filterRoomType === '' || transaction.room_type === this.filterRoomType;
                
                let dateMatch = true;
                if (this.filterDate) {
                    const invoiceDate = transaction.created_at ? new Date(transaction.created_at).toISOString().split('T')[0] : '';
                    dateMatch = invoiceDate === this.filterDate;
                }

                return roomTypeMatch && dateMatch;
            });
        },

        // ✅ Computed: Transaksi yang ditampilkan di halaman saat ini
        get paginatedTransactions() {
            const start = (this.currentPage - 1) * this.itemsPerPage;
            const end = start + this.itemsPerPage;
            return this.filteredTransactions.slice(start, end);
        },

        // ✅ Computed: Total halaman
        get totalPages() {
            return Math.ceil(this.filteredTransactions.length / this.itemsPerPage);
        },

        // ✅ Computed: Array nomor halaman untuk ditampilkan
        get pageNumbers() {
            const pages = [];
            const total = this.totalPages;
            const current = this.currentPage;

            if (total <= 7) {
                for (let i = 1; i <= total; i++) {
                    pages.push(i);
                }
            } else {
                if (current <= 3) {
                    for (let i = 1; i <= 4; i++) pages.push(i);
                    pages.push('...');
                    pages.push(total);
                } else if (current >= total - 2) {
                    pages.push(1);
                    pages.push('...');
                    for (let i = total - 3; i <= total; i++) pages.push(i);
                } else {
                    pages.push(1);
                    pages.push('...');
                    pages.push(current - 1);
                    pages.push(current);
                    pages.push(current + 1);
                    pages.push('...');
                    pages.push(total);
                }
            }
            return pages;
        },

        // ✅ Fungsi navigasi pagination
        goToPage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                this.scrollToTop();
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.scrollToTop();
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.scrollToTop();
            }
        },

        scrollToTop() {
            const wrapper = document.getElementById('invoice-content-wrapper');
            if (wrapper) {
                wrapper.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        },
        
        // Fungsi untuk reset filter
        resetFilter() {
            this.filterDate = '';
            this.filterRoomType = '';
            this.currentPage = 1;
        },

        // Sinkronisasi status transaksi secara manual via Midtrans API (solusi fail-safe tanpa webhook / ngrok)
        async syncPaymentStatus(transaction) {
            if (transaction.isSyncing) return;
            transaction.isSyncing = true;
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const response = await fetch(`/dashboard/invoice/${transaction.order_id}/sync`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    }
                });

                const data = await response.json();
                if (data.success) {
                    transaction.status = data.status;
                    if (data.status === 'settlement') {
                        if (typeof window.showToast === 'function') {
                            window.showToast('Pembayaran berhasil diverifikasi lunas!', 'success');
                        }
                    } else {
                        if (typeof window.showToast === 'function') {
                            window.showToast(data.message || 'Status transaksi: ' + data.status, 'info');
                        }
                    }
                } else {
                    if (typeof window.showToast === 'function') {
                        window.showToast(data.message || 'Gagal memeriksa status pembayaran.', 'error');
                    }
                }
            } catch (error) {
                console.error('syncPaymentStatus error:', error);
                if (typeof window.showToast === 'function') {
                    window.showToast('Gagal terhubung ke server untuk sinkronisasi.', 'error');
                }
            } finally {
                transaction.isSyncing = false;
            }
        },

        // Bayar kembali via Midtrans Snap jika masih pending
        paySnap(snapToken) {
            if (typeof snap !== 'undefined' && snapToken) {
                snap.pay(snapToken, {
                    onSuccess: () => {
                        window.location.reload();
                    },
                    onPending: () => {
                        window.location.reload();
                    },
                    onError: () => {
                        if (typeof window.showToast === 'function') {
                            window.showToast('Pembayaran belum berhasil diselesaikan.', 'error');
                        }
                    }
                });
            } else if (!snapToken) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Token pembayaran sudah tidak tersedia.', 'warning');
                }
            }
        },

        // Fungsi inisialisasi untuk memicu animasi masuk di wrapper utama
        init() {
            // ✅ Set ready flag immediately
            this.isReady = true;

            const mainContent = document.getElementById('invoice-content-wrapper');
            if (mainContent) {
                mainContent.classList.remove('opacity-0', 'translate-y-6');
                mainContent.classList.add('opacity-100', 'translate-y-0');
            }

            // Reset halaman saat filter berubah
            this.$watch('filterRoomType', () => { this.currentPage = 1; });
            this.$watch('filterDate', () => { this.currentPage = 1; });
        }
    }));
});
</script>

<div class="flex min-h-screen bg-gray-50 w-full max-w-full overflow-x-hidden">

    {{-- Main Content --}}
    <div class="flex-1 min-w-0 w-full max-w-full ml-0 md:ml-60 lg:ml-64 xl:ml-64 flex flex-col">

        {{-- Invoice Header Bar --}}
        <div class="w-full min-w-0 px-2 sm:px-4 md:px-6 pt-2 sm:pt-4">
            @include('layouts.components.invoice')
        </div>

        {{-- Invoice Content --}}
        <div x-data="invoiceData" id="invoice-content-wrapper" 
             class="flex-1 min-w-0 w-full max-w-full px-2 sm:px-4 md:px-6 py-2 sm:py-4 pb-28 md:pb-8 opacity-0 translate-y-6 transition-all duration-500 ease-out">
            
            {{-- Page Header with Back Button & Filter Icon --}}
            <div class="mb-4 sm:mb-6 flex items-center justify-between relative gap-2 min-w-0">
                <div class="flex items-center space-x-2 min-w-0">
                    <a href="{{ route('dashboard.home') }}" class="inline-flex items-center text-gray-700 hover:text-orange-500 transition-colors duration-200 group">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1.5 transform group-hover:-translate-x-1 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span class="font-bold text-xs sm:text-sm lg:text-base tracking-wide text-gray-800">INVOICE SAYA</span>
                    </a>
                </div>
                
                {{-- FILTER ICON BUTTON --}}
                <div class="relative shrink-0" @click.outside="isFilterOpen = false">
                    <button @click="isFilterOpen = !isFilterOpen" 
                            class="p-2 rounded-xl text-gray-600 hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-orange-500 transition-colors flex items-center gap-1.5 text-xs font-semibold"
                            :class="filterRoomType || filterDate ? 'bg-orange-100 text-orange-700' : 'bg-white shadow-xs border border-gray-200'">
                        {{-- Icon Filter --}}
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-1 1h-1a1 1 0 00-1 1v8a1 1 0 01-1 1H7a1 1 0 01-1-1v-8a1 1 0 00-1-1H4a1 1 0 01-1-1V4z"/>
                        </svg>
                        <span class="hidden sm:inline">Filter</span>
                    </button>

                    {{-- FILTER DROPDOWN --}}
                    <div x-show="isFilterOpen" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95" 
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-64 origin-top-right bg-white rounded-xl shadow-xl ring-1 ring-black/5 p-4 z-20 border border-gray-100"
                        style="display: none;">
                        
                        <div class="space-y-3">
                            <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Filter Dokumen</h4>
                            
                            {{-- Filter Jenis Ruangan --}}
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">Jenis Layanan</label>
                                <select x-model="filterRoomType" class="form-select block w-full px-2.5 py-1.5 text-xs border-gray-300 focus:ring-orange-500 focus:border-orange-500 rounded-lg shadow-xs">
                                    <option value="">Semua Layanan</option>
                                    <template x-for="room in roomTypes" :key="room">
                                        <option :value="room" x-text="room"></option>
                                    </template>
                                </select>
                            </div>
                            
                            {{-- Filter Tanggal --}}
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">Tanggal</label>
                                <input x-model="filterDate" type="date" placeholder="Filter Tanggal Invoice" class="form-input block w-full px-2.5 py-1.5 text-xs border-gray-300 focus:ring-orange-500 focus:border-orange-500 rounded-lg shadow-xs">
                            </div>
                            
                            {{-- Reset Button --}}
                            <button @click="resetFilter(); isFilterOpen = false" class="w-full px-3 py-1.5 text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors">
                                Reset Filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Documents Section --}}
            <div class="space-y-3 sm:space-y-4 w-full min-w-0 max-w-4xl">
                
                <template x-for="(transaction, index) in filteredTransactions" :key="transaction.order_id">
                    <div class="w-full min-w-0">
                        {{-- Category Header --}}
                        <div class="mb-1.5 sm:mb-2">
                            <h3 class="text-xs sm:text-sm font-semibold text-gray-600" x-text="'Invoice ' + transaction.room_type"></h3>
                        </div>

                        {{-- Document Card --}}
                        <div class="bg-white rounded-xl shadow-xs border border-gray-200/90 p-3.5 sm:p-5 transition-all duration-300 hover:shadow-md w-full min-w-0 overflow-hidden">
                            <div class="flex items-start gap-2.5 sm:gap-3.5 mb-3 min-w-0">
                                {{-- Icon PDF --}}
                                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-red-500/90 text-white rounded-lg flex items-center justify-center shrink-0 shadow-xs">
                                    <span class="font-extrabold text-[10px] sm:text-xs">PDF</span>
                                </div>

                                {{-- Body --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 mb-1 min-w-0">
                                        <h4 class="font-semibold text-gray-800 text-xs sm:text-sm md:text-base truncate min-w-0 flex-1"
                                            :title="transaction.order_id + '. Invoice ' + transaction.room_type + ' - ' + transaction.nama_lengkap"
                                            x-text="transaction.order_id + '. Invoice ' + transaction.room_type + ' - ' + transaction.nama_lengkap">
                                        </h4>
                                        
                                        {{-- Status Badge --}}
                                        <div class="shrink-0 flex items-center gap-1.5 self-start sm:self-auto">
                                            <template x-if="transaction.status === 'settlement'">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-green-100 text-green-800 border border-green-200">Lunas</span>
                                            </template>
                                            <template x-if="transaction.status === 'pending'">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">Pending</span>
                                            </template>
                                            <template x-if="transaction.status === 'expire' || transaction.status === 'expired'">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-red-100 text-red-800 border border-red-200">Kadaluarsa</span>
                                            </template>
                                            <template x-if="['cancel', 'canceled', 'cancelled'].includes(transaction.status)">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-gray-200 text-gray-700">Dibatalkan</span>
                                            </template>
                                            <template x-if="['deny', 'failure', 'failed'].includes(transaction.status)">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-red-100 text-red-800 border border-red-200">Gagal</span>
                                            </template>
                                            <template x-if="['cancel', 'canceled', 'cancelled'].includes(transaction.status)">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] md:text-xs font-medium bg-gray-200 text-gray-700">Dibatalkan</span>
                                            </template>
                                            <template x-if="['deny', 'failure', 'failed'].includes(transaction.status)">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] md:text-xs font-medium bg-red-100 text-red-800">Gagal</span>
                                            </template>
                                        </div>
                                    </div>
                                    
                                    {{-- Date & Amount --}}
                                    <p class="text-[11px] sm:text-xs text-gray-500 mb-1" x-text="formatDate(transaction.created_at)"></p>
                                    <p class="font-bold text-orange-600 text-sm sm:text-base" x-text="formatCurrency(transaction.total_amount || transaction.gross_amount)"></p>
                                </div>
                            </div>

                            {{-- Footer Action Buttons: Selalu di pojok kanan bawah di semua layar (desktop, tablet, mobile) --}}
                            <div class="flex items-center justify-end gap-2 pt-2.5 mt-2.5 border-t border-gray-100">
                                {{-- Right Actions (Khusus Pending: Cek Status & Bayar Sekarang) --}}
                                <template x-if="transaction.status === 'pending'">
                                    <div class="flex items-center gap-2">
                                        {{-- Tombol Cek Status Midtrans --}}
                                        <button type="button" 
                                                @click="syncPaymentStatus(transaction)" 
                                                :disabled="transaction.isSyncing"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition disabled:opacity-50"
                                                title="Cek & sinkronkan status dengan Midtrans">
                                            <svg class="w-3.5 h-3.5 shrink-0" :class="{'animate-spin text-orange-500': transaction.isSyncing}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                            <span x-text="transaction.isSyncing ? 'Mengecek...' : 'Cek Status'"></span>
                                        </button>

                                        {{-- Tombol Bayar Sekarang jika ada Snap Token --}}
                                        <template x-if="transaction.snap_token">
                                            <button type="button" 
                                                    @click="paySnap(transaction.snap_token)" 
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-xs transition">
                                                <span>Bayar Sekarang</span>
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                {{-- Download PDF: Selalu di pojok kanan bawah --}}
                                <a :href="'{{ url('invoice') }}/' + transaction.order_id"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold bg-orange-500 hover:bg-orange-600 text-white rounded-lg shadow-xs transition hover:shadow">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Download PDF</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Message Kosong --}}
                <template x-if="filteredTransactions.length === 0">
                    <div class="text-center py-12 bg-white rounded-xl border border-gray-200/80 shadow-xs">
                        <svg class="w-10 h-10 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-sm font-medium text-gray-500">Tidak ada invoice yang cocok dengan filter.</p>
                    </div>
                </template>
            </div>

            {{-- ✅ UNIVERSAL PAGINATION - Ditampilkan setelah ready --}}
            <div x-show="isReady && totalPages > 1"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-y-4"
                 x-transition:enter-end="opacity-100 transform translate-y-0"
                 class="mt-8 mb-6">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    {{-- Previous Button --}}
                    <button @click="prevPage()"
                            :disabled="currentPage === 1"
                            :class="currentPage === 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-100 active:bg-gray-200'"
                            class="flex items-center justify-center px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg transition-colors">
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <span class="ml-1 hidden sm:inline">Prev</span>
                    </button>

                    {{-- Page Numbers --}}
                    <div class="flex items-center gap-1">
                        <template x-for="(page, idx) in pageNumbers" :key="'page-' + idx">
                            <div>
                                <button x-show="page !== '...'"
                                        @click="goToPage(page)"
                                        :class="page === currentPage ? 'bg-orange-500 text-white border-orange-500' : 'bg-white text-gray-700 hover:bg-gray-100 border-gray-300'"
                                        class="px-3 py-2 text-sm font-medium border rounded-lg transition-colors"
                                        x-text="page">
                                </button>
                                <span x-show="page === '...'" class="px-2 text-gray-500 text-sm">...</span>
                            </div>
                        </template>
                    </div>

                    {{-- Next Button --}}
                    <button @click="nextPage()"
                            :disabled="currentPage === totalPages"
                            :class="currentPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-100 active:bg-gray-200'"
                            class="flex items-center justify-center px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg transition-colors">
                        <span class="mr-1 hidden sm:inline">Next</span>
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
@endpush

@endsection
