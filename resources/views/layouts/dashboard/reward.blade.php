{{-- resources/views/layouts/dashboard/reward.blade.php --}}
@extends('layouts.app')

@section('content')
<div x-data="rewardApp()" x-init="init()" class="flex min-h-screen bg-gray-50">
    <div class="flex-1 w-full md:ml-52 lg:ml-64">
        <div class="px-4 sm:px-6 pt-4 sm:pt-6 pb-28 md:pb-8 max-w-6xl mx-auto space-y-6">

            {{-- ===== HERO: fokus reward ===== --}}
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl p-5 sm:p-6 text-white shadow-lg
                        flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-sm opacity-90"><span>🎁</span> Reward Saya</div>
                    <div class="text-2xl sm:text-3xl font-bold mt-1 leading-tight">
                        <span x-text="(bonusData?.total_hours ?? 0)"></span> Jam Bonus Meeting
                    </div>
                    <div class="text-sm opacity-90 mt-1">
                        <span x-text="(bonusData?.current_month?.remaining ?? 0)"></span> jam tersisa bulan ini
                        <span x-show="bonusData?.current_month?.month_name" x-text="'· ' + (bonusData?.current_month?.month_name ?? '')"></span>
                    </div>
                </div>
                <a href="/dashboard/bookingform"
                   class="inline-flex items-center justify-center gap-2 bg-white text-orange-600 font-semibold
                          rounded-lg px-4 py-2.5 text-sm hover:bg-orange-50 transition whitespace-nowrap shrink-0">
                    <span>📅</span> Pakai bonus — booking meeting room
                </a>
            </div>

            {{-- ===== Loading ===== --}}
            <template x-if="isLoading">
                <div class="text-center py-10 text-orange-600">
                    <svg class="animate-spin h-6 w-6 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <p class="mt-2 text-sm text-gray-500">Memuat data bonus...</p>
                </div>
            </template>

            {{-- ===== 4 kartu ringkasan (responsif) ===== --}}
            <template x-if="!isLoading && bonusData">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Total bonus</div>
                        <div class="text-2xl font-bold text-gray-800 mt-1" x-text="(bonusData.total_hours ?? 0) + ' jam'"></div>
                    </div>
                    <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Sisa total</div>
                        <div class="text-2xl font-bold text-gray-800 mt-1" x-text="(bonusData.total_remaining_hours ?? 0) + ' jam'"></div>
                    </div>
                    <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Bonus aktif</div>
                        <div class="text-2xl font-bold text-gray-800 mt-1" x-text="(bonusData.bonuses?.length ?? 0)"></div>
                    </div>
                    <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Segera berakhir</div>
                        <div class="text-2xl font-bold text-gray-800 mt-1" x-text="(monthlySummary.expiring_soon?.length ?? 0)"></div>
                    </div>
                </div>
            </template>

            {{-- ===== Bonus aktif ===== --}}
            <template x-if="!isLoading && bonusData?.bonuses?.length > 0">
                <div>
                    <h2 class="text-lg font-bold text-gray-800 mb-3 flex items-center gap-2">
                        <span>🎁</span> Bonus aktif
                        <span class="text-sm font-normal text-gray-400" x-text="'(' + bonusData.bonuses.length + ')'"></span>
                    </h2>
                    <div class="space-y-3">
                        <template x-for="bonus in pagedBonuses" :key="bonus.id">
                            <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-800 truncate"
                                       x-text="bonus.company_name && bonus.company_name !== '-' ? bonus.company_name : bonus.source"></p>
                                    <p class="text-sm text-gray-500 mt-0.5">
                                        <span x-text="bonus.package"></span>
                                        <span x-show="bonus.bonus_type === 'monthly'" x-text="' · sisa ' + bonus.remaining_this_month + ' jam bulan ini'"></span>
                                        <span x-show="bonus.bonus_type !== 'monthly'" x-text="' · sisa ' + bonus.remaining_hours + ' jam'"></span>
                                        <span x-text="' · berlaku ' + bonus.valid_until"></span>
                                    </p>
                                </div>
                                <a href="/dashboard/bookingform"
                                   class="inline-flex items-center gap-1 bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold
                                          rounded-lg px-4 py-2 shrink-0 transition">
                                    Gunakan <span>→</span>
                                </a>
                            </div>
                        </template>
                    </div>

                    {{-- Pagination bonus aktif (client-side) --}}
                    <div x-show="bonusLastPage > 1" class="flex items-center justify-between mt-3 text-sm">
                        <span class="text-gray-500" x-text="'Halaman ' + bonusPage + '/' + bonusLastPage"></span>
                        <div class="flex gap-1">
                            <button @click="bonusPage = Math.max(1, bonusPage - 1)" :disabled="bonusPage <= 1"
                                    :class="bonusPage <= 1 ? 'text-gray-300' : 'text-gray-700 hover:bg-gray-100'"
                                    class="px-3 py-1 rounded border border-gray-200">‹ Prev</button>
                            <button @click="bonusPage = Math.min(bonusLastPage, bonusPage + 1)" :disabled="bonusPage >= bonusLastPage"
                                    :class="bonusPage >= bonusLastPage ? 'text-gray-300' : 'text-gray-700 hover:bg-gray-100'"
                                    class="px-3 py-1 rounded border border-gray-200">Next ›</button>
                        </div>
                    </div>
                </div>
            </template>

            <template x-if="!isLoading && bonusData?.bonuses?.length === 0">
                <div class="bg-white rounded-xl border border-gray-100 p-8 text-center shadow-sm">
                    <div class="text-5xl mb-3">🎁</div>
                    <h3 class="text-lg font-bold text-gray-800 mb-1">Belum ada bonus aktif</h3>
                    <p class="text-gray-500 text-sm">Bonus meeting muncul otomatis setelah pembayaran Virtual Office.</p>
                </div>
            </template>

            {{-- ===== Sisa per bulan ===== --}}
            <template x-if="!isLoading && monthlyOverview.length > 0">
                <div>
                    <h2 class="text-lg font-bold text-gray-800 mb-3 flex items-center gap-2"><span>📅</span> Sisa per bulan</h2>
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2">
                        <template x-for="(month, index) in monthlyOverview" :key="index">
                            <div class="rounded-lg px-2 py-1.5 text-center text-xs sm:text-sm border leading-tight"
                                 :class="month.is_current ? 'bg-orange-50 border-orange-200 text-orange-700' : 'bg-white border-gray-100 text-gray-600'">
                                <div class="font-semibold" x-text="month.month_name"></div>
                                <div x-text="month.total_remaining + ' jam'"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- ===== Riwayat pemakaian bonus ===== --}}
            <div>
                <h2 class="text-lg font-bold text-gray-800 mb-3 flex items-center gap-2"><span>🧾</span> Riwayat pemakaian bonus</h2>

                <template x-if="isLoadingUsage">
                    <div class="text-center py-6 text-gray-400 text-sm">Memuat riwayat...</div>
                </template>

                <template x-if="!isLoadingUsage && usage.length > 0">
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                        <template x-for="(u, i) in usage" :key="u.id">
                            <div class="flex items-center justify-between gap-3 px-4 py-3"
                                 :class="i < usage.length - 1 ? 'border-b border-gray-100' : ''">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-gray-800 truncate"
                                       x-text="(u.room_name || '-') + ' · ' + (u.location_name || '-')"></p>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        <span x-text="u.date"></span> ·
                                        <span x-text="u.is_full ? (u.hours_used + ' jam') : (u.hours_used + ' dari ' + u.total_jam + ' jam')"></span>
                                    </p>
                                </div>
                                <span class="text-xs px-2.5 py-1 rounded-full shrink-0"
                                      :class="u.is_full ? 'bg-green-50 text-green-600' : 'bg-orange-50 text-orange-600'"
                                      x-text="u.is_full ? 'Penuh (bonus)' : 'Parsial'"></span>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="!isLoadingUsage && usage.length === 0">
                    <div class="bg-white rounded-xl border border-gray-100 p-8 text-center shadow-sm">
                        <div class="text-4xl mb-3">🧾</div>
                        <p class="text-gray-500 text-sm">Belum ada pemakaian bonus.</p>
                    </div>
                </template>

                {{-- Pagination --}}
                <div x-show="usageMeta.total > 0 && usageMeta.last_page > 1" class="flex items-center justify-between mt-3 text-sm">
                    <span class="text-gray-500" x-text="'Halaman ' + usageMeta.current_page + '/' + usageMeta.last_page"></span>
                    <div class="flex gap-1">
                        <button @click="loadUsage(usageMeta.current_page - 1)" :disabled="usageMeta.current_page <= 1"
                                :class="usageMeta.current_page <= 1 ? 'text-gray-300' : 'text-gray-700 hover:bg-gray-100'"
                                class="px-3 py-1 rounded border border-gray-200">‹ Prev</button>
                        <button @click="loadUsage(usageMeta.current_page + 1)" :disabled="usageMeta.current_page >= usageMeta.last_page"
                                :class="usageMeta.current_page >= usageMeta.last_page ? 'text-gray-300' : 'text-gray-700 hover:bg-gray-100'"
                                class="px-3 py-1 rounded border border-gray-200">Next ›</button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('rewardApp', () => ({
        isLoading: true,
        bonusData: null,

        bonusPage: 1,
        bonusPerPage: 5,
        get bonusLastPage() {
            const n = this.bonusData?.bonuses?.length ?? 0;
            return Math.max(1, Math.ceil(n / this.bonusPerPage));
        },
        get pagedBonuses() {
            const list = this.bonusData?.bonuses ?? [];
            const start = (this.bonusPage - 1) * this.bonusPerPage;
            return list.slice(start, start + this.bonusPerPage);
        },

        monthlyOverview: [],
        monthlySummary: { total_hours_remaining: 0, total_months_remaining: 0, expiring_soon: [] },

        usage: [],
        usageMeta: { current_page: 1, last_page: 1, per_page: 6, total: 0 },
        isLoadingUsage: true,

        init() {
            this.loadBonusData();
            this.loadMonthlyOverview();
            this.loadUsage(1);
        },

        async loadBonusData() {
            try {
                this.isLoading = true;
                const res = await fetch('/api/customer/bonus', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await res.json();
                if (result.success) this.bonusData = result.data;
            } catch (e) {
                console.error('Failed to load bonus data', e);
            } finally {
                this.isLoading = false;
            }
        },

        async loadMonthlyOverview() {
            try {
                const res = await fetch('/api/customer/bonus/monthly/overview', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await res.json();
                if (result.success) {
                    this.monthlyOverview = result.data.overview || [];
                    this.monthlySummary = result.data.summary || this.monthlySummary;
                }
            } catch (e) {
                console.error('Failed to load monthly overview', e);
            }
        },

        async loadUsage(page = 1) {
            if (page < 1) return;
            try {
                this.isLoadingUsage = true;
                const res = await fetch('/api/customer/bonus/usage-history/all?page=' + page, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await res.json();
                if (result.success) {
                    this.usage = result.data || [];
                    this.usageMeta = result.meta || this.usageMeta;
                }
            } catch (e) {
                console.error('Failed to load usage history', e);
            } finally {
                this.isLoadingUsage = false;
            }
        },
    }));
});
</script>
@endpush
