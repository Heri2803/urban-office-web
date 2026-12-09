@extends('layouts.admin')

@section('title', 'Voucher Minuman Cafe')

@section('content')
<div class="space-y-6 pb-20 md:pb-6" x-data="cafeVoucherManager()" x-init="init()">

    {{-- Header --}}
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $isFinanceOrSuper ? 'bg-purple-50 text-purple-700 border border-purple-200/80' : 'bg-orange-50 text-orange-700 border border-orange-200/80' }}">
                    <span class="w-2 h-2 rounded-full {{ $isFinanceOrSuper ? 'bg-purple-500' : 'bg-orange-500' }}"></span>
                    <span>{{ $isFinanceOrSuper ? 'Role: Finance (Kelola Penuh & Lintas Cabang)' : 'Role: Admin Cabang (Klaim & Monitoring Cabang)' }}</span>
                </span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Voucher Minuman Cafe</h1>
            <p class="text-xs sm:text-sm text-slate-500">Klaim voucher minuman gratis customer, pantau kuota &amp; riwayat, serta kelola paket promo otomatis.</p>
        </div>
        @if($canManage)
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" @click="askSyncActiveTenants()"
                        class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                    Sinkronkan Tenant Aktif
                </button>
                <button type="button" @click="openManualModal()"
                        class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                    + Beri Voucher Manual
                </button>
                <button type="button" @click="openRuleModal()"
                        class="px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    + Tambah Paket Voucher
                </button>
            </div>
        @endif
    </div>

    {{-- Panel Kuota Promo Terbuka Bulanan (Outlet MERR) --}}
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-extrabold text-slate-900">Kuota Terbuka Bulan <span x-text="monthlyPool.month_label"></span></span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-700 border border-orange-200"
                      x-text="'Outlet Klaim: ' + (monthlyPool.location_name || 'MERR')"></span>
                @if(!$canManage)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Kendali Penuh Finance • Admin Monitoring</span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <template x-if="monthlyPool.cup_limit !== null">
                    <span class="inline-flex items-center px-3 py-1 rounded-full font-bold border"
                          :class="monthlyPool.cup_remaining <= 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : (monthlyPool.cup_remaining <= 2 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200')"
                          x-text="'Kuota Cup Bulan Ini: Sisa ' + monthlyPool.cup_remaining + ' / ' + monthlyPool.cup_limit + ' Cup'"></span>
                </template>
                <template x-if="monthlyPool.cup_limit === null">
                    <span class="inline-flex items-center px-3 py-1 rounded-full font-bold bg-slate-100 text-slate-600 border border-slate-200">
                        Batas Cup/Bulan: Tidak Dibatasi (Kosong)
                    </span>
                </template>

                <template x-if="monthlyPool.amount_limit !== null">
                    <span class="inline-flex items-center px-3 py-1 rounded-full font-bold border"
                          :class="monthlyPool.amount_remaining <= 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-blue-50 text-blue-700 border-blue-200'"
                          x-text="'Kuota Nominal Bulan Ini: Sisa ' + formatRupiah(monthlyPool.amount_remaining) + ' / ' + formatRupiah(monthlyPool.amount_limit)"></span>
                </template>
                <template x-if="monthlyPool.amount_limit === null">
                    <span class="inline-flex items-center px-3 py-1 rounded-full font-bold bg-slate-100 text-slate-600 border border-slate-200">
                        Batas Nominal Rp/Bulan: Tidak Dibatasi (Kosong)
                    </span>
                </template>

                <template x-if="monthlyPool.cup_limit === null && monthlyPool.amount_limit === null">
                    <span class="inline-flex items-center px-3 py-1 rounded-full font-bold bg-purple-50 text-purple-700 border border-purple-200">
                        Tanpa Batas Kuota Terbuka (Semua Saldo Voucher Aktif Bisa Diklaim)
                    </span>
                </template>
            </div>
        </div>
        @if($canManage)
            <div class="shrink-0">
                <button type="button" @click="openLimitModal()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition cursor-pointer">
                    Atur Kuota Bulan Ini
                </button>
            </div>
        @endif
    </div>

    {{-- Tabs --}}
    <div class="bg-white rounded-2xl p-1.5 border border-slate-200/80 inline-flex flex-wrap gap-1">
        @if($canProcessClaim)
            <button type="button" @click="switchTab('claim')"
                    :class="tab === 'claim' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer">
                Klaim Voucher
            </button>
        @endif
        <button type="button" @click="switchTab('monitoring')"
                :class="tab === 'monitoring' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer">
            Monitoring &amp; Riwayat
        </button>
        <button type="button" @click="switchTab('rules')"
                :class="tab === 'rules' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer">
            Paket / Aturan Voucher
        </button>
    </div>

    {{-- ================= TAB 1: KLAIM VOUCHER ================= --}}
    @if($canProcessClaim)
    <div x-show="tab === 'claim'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Kiri: Customer & Voucher --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-slate-900">1. Cari &amp; Pilih Customer</h2>
                <div class="flex gap-2">
                    <input type="text" x-model="customerSearch" @input.debounce.300ms="loadActiveCustomers()"
                           placeholder="Cari nama, email, atau no. HP..."
                           class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                    <button type="button" @click="loadActiveCustomers()" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 cursor-pointer">Cari</button>
                </div>

                <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 border border-slate-100 rounded-xl">
                    <template x-for="cust in activeCustomers" :key="cust.id">
                        <button type="button" @click="selectCustomer(cust)"
                                :class="selectedCustomer && selectedCustomer.id === cust.id ? 'bg-orange-50 border-l-4 border-orange-500' : 'hover:bg-slate-50'"
                                class="w-full text-left px-3.5 py-2.5 transition cursor-pointer flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate" x-text="cust.name"></p>
                                <p class="text-xs text-slate-500 truncate" x-text="(cust.company && cust.company !== '-' ? cust.company + ' • ' : '') + (cust.origin_branch ? 'Asal: ' + cust.origin_branch + ' • ' : '') + (cust.telephone || cust.email)"></p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 shrink-0" x-text="cust.vouchers_count + ' aktif'"></span>
                        </button>
                    </template>
                    <div x-show="activeCustomers.length === 0" class="p-4 text-center text-xs text-slate-400">
                        Belum ada customer dengan voucher minuman aktif di cabang ini.
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4" x-show="selectedCustomer" x-cloak>
                <h2 class="text-sm font-extrabold text-slate-900">2. Pilih Voucher &amp; Cabang</h2>

                <div class="space-y-2">
                    <template x-for="v in customerVouchers" :key="v.id">
                        <button type="button" @click="selectVoucher(v)"
                                :class="selectedVoucher && selectedVoucher.id === v.id ? 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-500' : 'border-slate-200 hover:border-orange-300'"
                                class="w-full text-left p-3.5 rounded-xl border transition cursor-pointer space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-slate-900" x-text="v.source_label"></span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold"
                                      :class="v.available_now <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-orange-100 text-orange-700'"
                                      x-text="v.quota_unit === 'cup' ? ('Bisa Klaim ' + v.available_now + ' Cup') : ('Bisa Klaim ' + formatRupiah(v.available_now))"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span x-text="v.voucher_type === 'monthly' ? 'Kuota Bulanan' : 'Pool Masa Sewa'"></span>
                                <span>•</span>
                                <span x-text="'Asal: ' + (v.origin_branch || '-')"></span>
                                <span>•</span>
                                <span x-text="'s/d ' + v.valid_until"></span>
                                <template x-if="v.max_price_per_cup">
                                    <span class="text-amber-700 font-semibold" x-text="'• Maks ' + formatRupiah(v.max_price_per_cup) + '/cup'"></span>
                                </template>
                            </div>
                            <p x-show="v.user_available > v.available_now && v.available_now > 0"
                               class="text-xs font-semibold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg mt-1"
                               x-text="'Saldo voucher user: ' + (v.quota_unit === 'cup' ? v.user_available + ' cup' : formatRupiah(v.user_available)) + ', dibatasi sisa kuota terbuka bulan ini (' + (v.quota_unit === 'cup' ? v.available_now + ' cup' : formatRupiah(v.available_now)) + ').'"></p>
                            <p x-show="v.pool_blocked_reason"
                               class="text-xs font-semibold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-lg mt-1"
                               x-text="v.pool_blocked_reason"></p>
                        </button>
                    </template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100" x-show="selectedVoucher">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Outlet Klaim Cafe</label>
                        <select x-model="claimForm.location_id" @change="loadClaimOptions()"
                                {{ !$isFinanceOrSuper ? 'disabled' : '' }}
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 disabled:opacity-70">
                            @foreach($claimLocations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} {{ $loc->is_cafe_enabled ? '' : '(Cafe Tutup)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Penyerahan</label>
                        <select x-model="claimForm.delivery_type"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                            <option value="dine_in">Ambil di Barista</option>
                            <option value="room_delivery" :disabled="activeBookings.length === 0">Antar ke Ruangan</option>
                        </select>
                    </div>
                </div>

                <div x-show="claimForm.delivery_type === 'room_delivery' && activeBookings.length > 0">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reservasi Ruangan Hari Ini</label>
                    <select x-model="claimForm.booking_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                        <template x-for="b in activeBookings" :key="b.id">
                            <option :value="b.id" x-text="b.label"></option>
                        </template>
                    </select>
                </div>
            </div>
        </div>

        {{-- Kanan: Pilih Minuman & Submit --}}
        <div class="lg:col-span-7">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900">3. Pilih Minuman &amp; Konfirmasi Klaim</h2>
                    <span class="text-xs font-semibold text-slate-500" x-show="selectedVoucher"
                          x-text="selectedVoucher ? ('Kuota tersedia: ' + (selectedVoucher.quota_unit === 'cup' ? selectedVoucher.available_now + ' cup' : formatRupiah(selectedVoucher.available_now))) : ''"></span>
                </div>

                <div x-show="!selectedVoucher" class="py-12 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-2xl">
                    Pilih customer dan voucher di sebelah kiri untuk menampilkan menu minuman yang berlaku.
                </div>

                <div x-show="selectedVoucher" x-cloak class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-96 overflow-y-auto pr-1">
                        <template x-for="menu in claimMenus" :key="menu.id">
                            <div :class="menu.is_sold_out ? 'opacity-60 bg-slate-50' : 'bg-white hover:border-orange-300'"
                                 class="p-3.5 rounded-xl border border-slate-200 flex items-center justify-between gap-3 transition">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 truncate" x-text="menu.name"></p>
                                    <p class="text-xs font-bold text-orange-600 mt-0.5" x-text="formatRupiah(menu.price)"></p>
                                    <p class="text-xs mt-0.5"
                                       :class="menu.is_sold_out ? 'text-rose-600 font-bold' : 'text-slate-400'"
                                       x-text="menu.is_sold_out ? 'Stok Bahan Habis (0 porsi)' : (menu.has_recipe ? 'Sisa ' + menu.remaining_portions + ' porsi' : 'Stok manual siap')"></p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="updateClaimQty(menu, -1)" :disabled="(claimCart[menu.id] || 0) <= 0"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 disabled:opacity-40 text-xs font-bold cursor-pointer">-</button>
                                    <span class="w-6 text-center text-xs font-extrabold text-slate-800" x-text="claimCart[menu.id] || 0"></span>
                                    <button type="button" @click="updateClaimQty(menu, 1)" :disabled="menu.is_sold_out"
                                            class="w-7 h-7 rounded-lg bg-orange-500 hover:bg-orange-600 disabled:bg-slate-300 text-white text-xs font-bold cursor-pointer">+</button>
                                </div>
                            </div>
                        </template>
                        <div x-show="claimMenus.length === 0" class="sm:col-span-2 p-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                            Tidak ada menu minuman aktif yang cocok untuk voucher dan cabang ini.
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Barista (Opsional)</label>
                        <input type="text" x-model="claimForm.notes" placeholder="Contoh: Less ice, less sugar..."
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-800">
                    </div>

                    {{-- Ringkasan Klaim --}}
                    <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Total Item Dipilih</span>
                            <span class="font-bold text-slate-900" x-text="claimSummary.totalQty + ' cup (' + formatRupiah(claimSummary.totalRp) + ')'"></span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Pemakaian Kuota Voucher</span>
                            <span class="font-bold"
                                  :class="claimSummary.exceedsQuota ? 'text-rose-600' : 'text-emerald-700'"
                                  x-text="selectedVoucher && selectedVoucher.quota_unit === 'cup' ? (claimSummary.totalQty + ' / ' + selectedVoucher.available_now + ' cup') : (formatRupiah(claimSummary.totalRp) + ' / ' + formatRupiah(selectedVoucher ? selectedVoucher.available_now : 0))"></span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-slate-200 font-extrabold text-sm">
                            <span class="text-slate-900">Tagihan Customer</span>
                            <span class="text-emerald-600">Rp 0 (Ditanggung Voucher)</span>
                        </div>
                        <p x-show="claimSummary.exceedsQuota" class="text-xs font-bold text-rose-600 pt-1">
                            Jumlah pilihan melebihi sisa kuota voucher saat ini.
                        </p>
                    </div>

                    <button type="button" @click="submitAdminClaim()"
                            :disabled="isSubmitting || claimSummary.totalQty <= 0 || claimSummary.exceedsQuota || (selectedVoucher && selectedVoucher.available_now <= 0)"
                            class="w-full py-3 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white text-xs sm:text-sm font-extrabold transition cursor-pointer">
                        <span x-show="!isSubmitting">Proses Klaim Voucher &amp; Kirim ke Barista</span>
                        <span x-show="isSubmitting">Memproses Klaim...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @else
    <div x-show="tab === 'claim'" x-cloak class="bg-white rounded-2xl border border-slate-200/80 p-6 text-xs text-slate-600">
        Klaim voucher minuman hanya diproses di outlet <strong>{{ $claimLocation?->name ?? 'Urban Office - Merr' }}</strong>. Anda dapat memantau voucher cabang Anda pada tab <strong>Monitoring &amp; Riwayat</strong>.
    </div>
    @endif

    {{-- ================= TAB 2: MONITORING & RIWAYAT ================= --}}
    <div x-show="tab === 'monitoring'" x-cloak class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-extrabold text-slate-900">Saldo Voucher Customer</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" x-model="monitorFilter.search" @input.debounce.300ms="loadMonitoring(1)"
                           placeholder="Cari customer..."
                           class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                    <select x-model="monitorFilter.status" @change="loadMonitoring(1)" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="fully_used">Habis Terpakai</option>
                        <option value="expired">Kadaluarsa</option>
                    </select>
                    @if($isFinanceOrSuper)
                        <select x-model="monitorFilter.location_id" @change="loadMonitoring(1)" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                            <option value="">Semua Cabang</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold border-y border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Customer</th>
                            <th class="py-2.5 px-3">Sumber / Paket</th>
                            <th class="py-2.5 px-3">Cabang</th>
                            <th class="py-2.5 px-3">Kuota</th>
                            <th class="py-2.5 px-3">Sisa Sekarang</th>
                            <th class="py-2.5 px-3">Berlaku s/d</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="v in monitorVouchers" :key="v.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3">
                                    <p class="font-bold text-slate-900" x-text="v.user_name"></p>
                                    <p class="text-slate-500" x-text="v.user_phone || v.user_email"></p>
                                </td>
                                <td class="py-2.5 px-3">
                                    <p class="font-semibold text-slate-800" x-text="v.source_label"></p>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-xs font-bold"
                                          :class="v.voucher_type === 'monthly' ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700'"
                                          x-text="v.voucher_type === 'monthly' ? 'Reset Bulanan' : 'Pool Masa Sewa'"></span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="v.branch_name"></td>
                                <td class="py-2.5 px-3">
                                    <span x-text="v.voucher_type === 'monthly' ? (v.quota_unit === 'cup' ? v.monthly_quota + ' cup/bln' : formatRupiah(v.monthly_quota) + '/bln') : (v.quota_unit === 'cup' ? v.quota_total + ' cup' : formatRupiah(v.quota_total))"></span>
                                </td>
                                <td class="py-2.5 px-3 font-bold text-orange-600"
                                    x-text="v.quota_unit === 'cup' ? (v.available_now + ' cup (Total sisa ' + v.total_remaining + ')') : (formatRupiah(v.available_now) + ' (Total sisa ' + formatRupiah(v.total_remaining) + ')')"></td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="v.valid_until"></td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded-full font-bold"
                                          :class="v.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                          x-text="v.status === 'active' ? 'Aktif' : (v.status === 'fully_used' ? 'Habis' : v.status)"></span>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <button type="button" x-show="v.voucher_type === 'monthly'" @click="openDetailModal(v.id)"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">
                                        Rincian Bulan
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="monitorVouchers.length === 0">
                            <td colspan="8" class="py-6 text-center text-slate-400">Belum ada data voucher customer.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900">Riwayat Klaim Voucher Minuman Terbaru</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold border-y border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal &amp; Order</th>
                            <th class="py-2.5 px-3">Customer</th>
                            <th class="py-2.5 px-3">Cabang &amp; Channel</th>
                            <th class="py-2.5 px-3">Minuman &amp; Catatan</th>
                            <th class="py-2.5 px-3">Kuota / Potongan</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="c in monitorClaims" :key="c.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3">
                                    <p class="font-bold text-slate-900" x-text="c.claim_date"></p>
                                    <p class="text-slate-500 font-mono" x-text="c.order_id"></p>
                                </td>
                                <td class="py-2.5 px-3 font-semibold text-slate-800" x-text="c.customer_name"></td>
                                <td class="py-2.5 px-3">
                                    <p class="text-slate-700" x-text="c.location_name"></p>
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold" x-text="c.claim_channel === 'customer' ? 'Customer Checkout' : 'Admin (' + c.admin_name + ')'"></span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="c.notes"></td>
                                <td class="py-2.5 px-3">
                                    <p class="font-bold text-slate-900" x-text="c.quota_unit === 'cup' ? (c.quota_used + ' Cup') : formatRupiah(c.quota_used)"></p>
                                    <p class="text-emerald-600 font-semibold" x-text="'Potongan ' + formatRupiah(c.discount_amount)"></p>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="px-2 py-0.5 rounded-full font-bold"
                                              :class="c.status === 'confirmed' ? 'bg-emerald-50 text-emerald-700' : (c.status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700')"
                                              x-text="c.status === 'confirmed' ? 'Terkonfirmasi' : (c.status === 'pending' ? 'Menunggu Bayar' : 'Dibatalkan')"></span>
                                        <span x-show="c.kitchen_status && c.kitchen_status !== '-'"
                                              class="px-2 py-0.5 rounded-full font-bold"
                                              :class="c.kitchen_status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700'"
                                              x-text="c.kitchen_status === 'completed' ? 'Dapur: Selesai' : 'Dapur: Diproses'"></span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <button type="button" x-show="c.can_cancel" @click="askCancelClaim(c)"
                                            class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">
                                        Batalkan
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="monitorClaims.length === 0">
                            <td colspan="7" class="py-6 text-center text-slate-400">Belum ada riwayat klaim voucher.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ================= TAB 3: PAKET / ATURAN VOUCHER ================= --}}
    <div x-show="tab === 'rules'" x-cloak class="space-y-4">
        @if(!$canManage)
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                Mode Lihat Saja: Hanya role Finance yang dapat membuat, mengubah, atau menghapus paket aturan voucher minuman.
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold border-y border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Nama Paket</th>
                            <th class="py-2.5 px-3">Layanan Pemicu</th>
                            <th class="py-2.5 px-3">Periode &amp; Kuota</th>
                            <th class="py-2.5 px-3">Cakupan Menu</th>
                            <th class="py-2.5 px-3">Status</th>
                            @if($canManage)
                                <th class="py-2.5 px-3 text-right">Aksi Finance</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="r in rules" :key="r.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3">
                                    <p class="font-extrabold text-slate-900" x-text="r.name"></p>
                                    <p class="text-slate-500" x-text="'Min transaksi: ' + formatRupiah(r.min_gross_amount)"></p>
                                </td>
                                <td class="py-3 px-3">
                                    <p class="font-bold text-slate-800" x-text="r.room_type_trigger || 'Manual Saja'"></p>
                                    <p class="text-slate-500" x-text="formatTriggerSubtitle(r)"></p>
                                </td>
                                <td class="py-3 px-3">
                                    <p class="font-bold text-orange-600"
                                       x-text="r.voucher_type === 'monthly' ? (r.quota_unit === 'cup' ? r.monthly_quota_value + ' cup / bulan' : formatRupiah(r.monthly_quota_value) + ' / bulan') : (r.quota_unit === 'cup' ? r.quota_value + ' cup (Pool)' : formatRupiah(r.quota_value) + ' (Pool)')"></p>
                                    <p class="text-slate-500" x-text="r.voucher_type === 'monthly' ? ('Default ' + (r.duration_months || 12) + ' bulan') : (r.follow_lease_expiry !== false ? 'Expired sesuai masa sewa' : ('Aktif ' + (r.valid_days || 30) + ' hari'))"></p>
                                </td>
                                <td class="py-3 px-3">
                                    <span x-text="r.allowed_menu_ids && r.allowed_menu_ids.length ? (r.allowed_menu_ids.length + ' menu terpilih') : 'Semua Menu Minuman'"></span>
                                    <template x-if="r.quota_unit === 'cup' && r.max_price_per_cup">
                                        <p class="text-amber-700 font-semibold" x-text="'Maks ' + formatRupiah(r.max_price_per_cup) + '/cup'"></p>
                                    </template>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full font-bold"
                                          :class="r.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                                          x-text="r.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </td>
                                @if($canManage)
                                    <td class="py-3 px-3 text-right space-x-1.5">
                                        <button type="button" @click="toggleRule(r)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer" x-text="r.is_active ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                        <button type="button" @click="openRuleModal(r)" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold cursor-pointer">Edit</button>
                                        <button type="button" @click="askDeleteRule(r)" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                    </td>
                                @endif
                            </tr>
                        </template>
                        <tr x-show="rules.length === 0">
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="py-8 text-center text-slate-400">Belum ada paket aturan voucher minuman.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL: TAMBAH/EDIT RULE (Finance Only) --}}
    <div x-show="showRuleModal" x-cloak @click.self="showRuleModal = false"
         class="fixed inset-0 flex items-center justify-center p-4"
         style="position: fixed; inset: 0; margin: 0 !important; z-index: 10005; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);">
        <div class="bg-white rounded-3xl max-w-2xl w-full max-h-screen overflow-y-auto p-6 space-y-4 shadow-2xl border border-gray-200" style="max-height: 88vh;">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900" x-text="ruleForm.id ? 'Edit Paket Voucher Minuman' : 'Tambah Paket Voucher Minuman'"></h3>
                <button type="button" @click="showRuleModal = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Paket Voucher</label>
                    <input type="text" x-model="ruleForm.name" placeholder="Contoh: Free Kopi Tenant Private Office"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Layanan Pemicu (Settlement)</label>
                    <select x-model="ruleForm.room_type_trigger" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">Manual Saja (Tanpa Otomatis)</option>
                        @foreach($roomTypes as $rt)
                            <option value="{{ $rt }}">{{ $rt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Filter Durasi / Paket Sewa</label>
                    <select x-model="ruleForm.paket_trigger" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">Semua Durasi pada Layanan Ini</option>
                        <option value="monthly_or_yearly">Bulanan &amp; Tahunan (Cocok PO)</option>
                        <option value="monthly">Bulanan Saja (Cocok Coworking/PO)</option>
                        <option value="yearly">Tahunan Saja</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Paket Spesifik (Opsional)</label>
                    <select x-model="ruleForm.service_category_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">Semua Kategori</option>
                        @foreach($serviceCategories as $sc)
                            <option value="{{ $sc->id }}">{{ $sc->name }} {{ $sc->type ? "({$sc->type})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Minimum Nominal Transaksi (Rp)</label>
                    <input type="number" min="0" x-model="ruleForm.min_gross_amount" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Periode Voucher</label>
                    <select x-model="ruleForm.voucher_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="monthly">Bulanan (Reset tiap bulan)</option>
                        <option value="one_time">Sekali Pakai (One-Time)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Satuan Kuota (Cup / Harga Rp)</label>
                    <select x-model="ruleForm.quota_unit" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="cup">Jumlah Cup / Gelas</option>
                        <option value="amount">Nominal Harga (Rp)</option>
                    </select>
                </div>

                <div x-show="ruleForm.voucher_type === 'monthly'">
                    <label class="block font-bold text-slate-700 mb-1" x-text="ruleForm.quota_unit === 'cup' ? 'Kuota Cup per Bulan' : 'Nominal Voucher per Bulan (Rp)'"></label>
                    <input type="number" min="1" x-model="ruleForm.monthly_quota_value" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div x-show="ruleForm.voucher_type === 'monthly'">
                    <label class="block font-bold text-slate-700 mb-1">Default Durasi (Bulan)</label>
                    <input type="number" min="1" max="60" x-model="ruleForm.duration_months" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div x-show="ruleForm.voucher_type === 'one_time'">
                    <label class="block font-bold text-slate-700 mb-1" x-text="ruleForm.quota_unit === 'cup' ? 'Total Kuota Cup (per Periode / Tahun)' : 'Total Nominal Voucher (Rp)'"></label>
                    <input type="number" min="1" x-model="ruleForm.quota_value" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div x-show="ruleForm.voucher_type === 'one_time'">
                    <label class="block font-bold text-slate-700 mb-1">Masa Berlaku Voucher</label>
                    <select x-model="ruleForm.follow_lease_expiry" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="1">Ikuti Akhir Masa Sewa Transaksi</option>
                        <option value="0">Tentukan Jumlah Hari Manual</option>
                    </select>
                </div>

                <div x-show="ruleForm.voucher_type === 'one_time' && String(ruleForm.follow_lease_expiry) === '0'" class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Masa Aktif Manual (Hari)</label>
                    <input type="number" min="1" max="1825" x-model="ruleForm.valid_days" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div x-show="ruleForm.quota_unit === 'cup'" class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Batas Harga Maks per Cup (Rp, kosongkan jika bebas)</label>
                    <input type="number" min="1000" x-model="ruleForm.max_price_per_cup" placeholder="Opsional, misal 30000" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1.5">Menu Minuman Khusus (Kosongkan = berlaku untuk semua menu kategori Minuman)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-36 overflow-y-auto p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                        @foreach($drinkMenus as $dm)
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" value="{{ $dm->id }}" x-model="ruleForm.allowed_menu_ids" class="rounded border-slate-300 text-orange-600">
                                <span class="truncate">{{ $dm->name }} (Rp {{ number_format($dm->price, 0, ',', '.') }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="showRuleModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="button" @click="saveRule()" :disabled="isSubmitting" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold cursor-pointer">
                    Simpan Paket
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL: BERI VOUCHER MANUAL (Finance Only) --}}
    <div x-show="showManualModal" x-cloak @click.self="showManualModal = false"
         class="fixed inset-0 flex items-center justify-center p-4"
         style="position: fixed; inset: 0; margin: 0 !important; z-index: 10005; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Beri Voucher Minuman Manual</h3>
                <button type="button" @click="showManualModal = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Cari Customer</label>
                    <input type="text" x-model="manualCustomerSearch" @input.debounce.300ms="searchManualCustomers()"
                           placeholder="Ketik nama / email / telepon..."
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <select x-model="manualForm.user_id" class="w-full mt-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">-- Pilih Customer --</option>
                        <template x-for="u in manualCustomerResults" :key="u.id">
                            <option :value="u.id" x-text="u.name + ' (' + u.email + ')'"></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tipe</label>
                        <select x-model="manualForm.voucher_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            <option value="one_time">Sekali Pakai</option>
                            <option value="monthly">Bulanan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Satuan Kuota</label>
                        <select x-model="manualForm.quota_unit" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            <option value="cup">Cup / Gelas</option>
                            <option value="amount">Nominal Rp</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" x-text="manualForm.voucher_type === 'monthly' ? 'Kuota per Bulan' : 'Total Kuota'"></label>
                        <input type="number" min="1" x-model="manualForm.quota_amount" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    </div>
                    <div x-show="manualForm.voucher_type === 'one_time'">
                        <label class="block font-bold text-slate-700 mb-1">Masa Aktif (Hari)</label>
                        <input type="number" min="1" x-model="manualForm.valid_days" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    </div>
                    <div x-show="manualForm.voucher_type === 'monthly'">
                        <label class="block font-bold text-slate-700 mb-1">Durasi (Bulan)</label>
                        <input type="number" min="1" x-model="manualForm.duration_months" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan</label>
                    <input type="text" x-model="manualForm.notes" placeholder="Alasan pemberian voucher..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="showManualModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="button" @click="saveManualVoucher()" :disabled="isSubmitting" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                    Berikan Voucher
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL: DETAIL BULANAN --}}
    <div x-show="showDetailModal" x-cloak @click.self="showDetailModal = false"
         class="fixed inset-0 flex items-center justify-center p-4"
         style="position: fixed; inset: 0; margin: 0 !important; z-index: 10005; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Rincian Kuota Bulanan</h3>
                <button type="button" @click="showDetailModal = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>
            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
                <template x-for="m in detailMonths" :key="m.month_name">
                    <div class="py-2 flex items-center justify-between">
                        <span class="font-bold text-slate-800" x-text="m.month_name + (m.is_current ? ' (Bulan Ini)' : '')"></span>
                        <span class="text-slate-600" x-text="'Terpakai: ' + (detailQuotaUnit === 'cup' ? m.used + ' / ' + m.quota + ' cup' : formatRupiah(m.used) + ' / ' + formatRupiah(m.quota))"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- MODAL: ATUR KUOTA TERBUKA BULANAN (Finance Only) --}}
    <div x-show="showLimitModal" x-cloak @click.self="showLimitModal = false"
         class="fixed inset-0 flex items-center justify-center p-4"
         style="position: fixed; inset: 0; margin: 0 !important; z-index: 10005; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Atur Kuota Promo Terbuka Bulanan</h3>
                <button type="button" @click="showLimitModal = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>
            <p class="text-xs text-slate-500">
                Batas ini berlaku untuk seluruh klaim voucher di <strong x-text="monthlyPool.location_name"></strong> per bulan kalender (reset otomatis tanggal 1). Kosongkan salah satu atau keduanya jika tidak dibatasi.
            </p>
            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Batas Maks Cup / Bulan (Opsional)</label>
                    <input type="number" min="0" x-model="limitForm.cafe_monthly_voucher_cup_limit" placeholder="Kosongkan = tidak dibatasi"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Batas Maks Nominal Rp / Bulan (Opsional)</label>
                    <input type="number" min="0" x-model="limitForm.cafe_monthly_voucher_amount_limit" placeholder="Kosongkan = tidak dibatasi"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="showLimitModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="button" @click="saveMonthlyLimit()" :disabled="isSubmitting" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold cursor-pointer">
                    Simpan Batas
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL: KONFIRMASI AKSI --}}
    <div x-show="confirmModal.open" x-cloak @click.self="confirmModal.open = false"
         class="fixed inset-0 flex items-center justify-center p-4"
         style="position: fixed; inset: 0; margin: 0 !important; z-index: 10006; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);">
        <div class="bg-white rounded-2xl max-w-sm w-full p-5 space-y-4 shadow-2xl border border-gray-200">
            <h3 class="text-sm font-extrabold text-slate-900" x-text="confirmModal.title"></h3>
            <p class="text-xs text-slate-600" x-text="confirmModal.message"></p>
            <div class="flex justify-end gap-2">
                <button type="button" @click="confirmModal.open = false" class="px-3.5 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="button" @click="runConfirmAction()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>

</div>

<script>
function cafeVoucherManager() {
    return {
        tab: '{{ $canProcessClaim ? "claim" : "monitoring" }}',
        isSubmitting: false,
        monthlyPool: @json($monthlyPool),
        showLimitModal: false,
        limitForm: {
            location_id: '{{ $claimLocation->id ?? "" }}',
            cafe_monthly_voucher_cup_limit: '',
            cafe_monthly_voucher_amount_limit: '',
        },
        customerSearch: '',
        activeCustomers: [],
        selectedCustomer: null,
        customerVouchers: [],
        selectedVoucher: null,
        claimMenus: [],
        activeBookings: [],
        claimCart: {},
        claimForm: {
            location_id: '{{ $claimLocation->id ?? ($adminLocationId ?: ($locations->first()->id ?? "")) }}',
            delivery_type: 'dine_in',
            booking_id: '',
            notes: '',
        },
        monitorVouchers: [],
        monitorClaims: [],
        monitorFilter: { search: '', status: '', location_id: '' },
        rules: [],
        showRuleModal: false,
        ruleForm: {},
        showManualModal: false,
        manualCustomerSearch: '',
        manualCustomerResults: [],
        manualForm: { user_id: '', voucher_type: 'one_time', quota_unit: 'cup', quota_amount: 2, valid_days: 30, duration_months: 12, notes: '' },
        showDetailModal: false,
        detailMonths: [],
        detailQuotaUnit: 'cup',
        confirmModal: { open: false, title: '', message: '', onConfirm: null },

        init() {
            if (this.tab === 'claim') this.loadActiveCustomers();
            if (this.tab === 'monitoring') this.loadMonitoring(1);
            this.loadRules();
        },

        openLimitModal() {
            this.limitForm = {
                location_id: this.monthlyPool.location_id || '{{ $claimLocation->id ?? "" }}',
                cafe_monthly_voucher_cup_limit: this.monthlyPool.cup_limit !== null ? String(this.monthlyPool.cup_limit) : '',
                cafe_monthly_voucher_amount_limit: this.monthlyPool.amount_limit !== null ? String(this.monthlyPool.amount_limit) : '',
            };
            this.showLimitModal = true;
        },

        async saveMonthlyLimit() {
            if (this.isSubmitting) return;
            this.isSubmitting = true;
            try {
                const payload = {
                    location_id: this.limitForm.location_id ? Number(this.limitForm.location_id) : null,
                    cafe_monthly_voucher_cup_limit: this.limitForm.cafe_monthly_voucher_cup_limit !== '' ? Number(this.limitForm.cafe_monthly_voucher_cup_limit) : null,
                    cafe_monthly_voucher_amount_limit: this.limitForm.cafe_monthly_voucher_amount_limit !== '' ? Number(this.limitForm.cafe_monthly_voucher_amount_limit) : null,
                };
                const res = await fetch('{{ route("admin.cafe-vouchers.monthly-limit", [], false) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    this.toast(data.message || 'Gagal menyimpan kuota bulanan.', 'error');
                    return;
                }
                this.monthlyPool = data.monthly_pool || this.monthlyPool;
                this.toast(data.message, 'success');
                this.showLimitModal = false;
                if (this.selectedCustomer) await this.selectCustomer(this.selectedCustomer);
            } finally {
                this.isSubmitting = false;
            }
        },

        askSyncActiveTenants() {
            this.confirmModal = {
                open: true,
                title: 'Sinkronkan Voucher Tenant Aktif?',
                message: 'Sistem akan menerbitkan voucher ke tenant yang masa sewanya masih aktif hari ini sesuai paket aturan aktif (aman tanpa duplikat).',
                onConfirm: async () => {
                    const res = await fetch('{{ route("admin.cafe-vouchers.sync-active-tenants", [], false) }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    this.toast(data.message || 'Sinkronisasi selesai.', res.ok ? 'success' : 'error');
                    if (res.ok) {
                        if (this.tab === 'claim') await this.loadActiveCustomers();
                        if (this.tab === 'monitoring') await this.loadMonitoring(1);
                    }
                },
            };
        },

        toast(message, type = 'success') {
            if (typeof window.showToast === 'function') {
                window.showToast({ type, message });
            }
        },

        formatRupiah(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        },

        formatTriggerSubtitle(r) {
            const parts = [];
            if (r.paket_trigger === 'monthly_or_yearly') parts.push('Bulanan & Tahunan');
            else if (r.paket_trigger === 'monthly') parts.push('Bulanan');
            else if (r.paket_trigger === 'yearly') parts.push('Tahunan');
            if (r.service_category && r.service_category.name) parts.push(r.service_category.name);
            return parts.length ? parts.join(' • ') : 'Semua Paket';
        },

        switchTab(t) {
            this.tab = t;
            if (t === 'monitoring') this.loadMonitoring(1);
            if (t === 'rules') this.loadRules();
        },

        async loadActiveCustomers() {
            const params = new URLSearchParams({ q: this.customerSearch || '' });
            const res = await fetch('{{ route("admin.cafe-vouchers.customers-active", [], false) }}?' + params);
            const data = await res.json().catch(() => ({}));
            this.activeCustomers = data.data || [];
            if (data.monthly_pool) this.monthlyPool = data.monthly_pool;
        },

        async selectCustomer(cust) {
            this.selectedCustomer = cust;
            this.selectedVoucher = null;
            this.claimMenus = [];
            this.claimCart = {};
            const params = new URLSearchParams({ location_id: this.claimForm.location_id || '' });
            const res = await fetch('{{ url("/admin/cafe-vouchers/customers") }}/' + cust.id + '?' + params);
            const data = await res.json().catch(() => ({}));
            this.customerVouchers = data.data || [];
            if (data.monthly_pool) this.monthlyPool = data.monthly_pool;
            if (this.customerVouchers.length > 0) {
                this.selectVoucher(this.customerVouchers[0]);
            }
        },

        async selectVoucher(v) {
            this.selectedVoucher = v;
            this.claimCart = {};
            await this.loadClaimOptions();
        },

        async loadClaimOptions() {
            if (!this.selectedVoucher) return;
            const params = new URLSearchParams({
                user_cafe_voucher_id: this.selectedVoucher.id,
                location_id: this.claimForm.location_id || '',
            });
            const res = await fetch('{{ route("admin.cafe-vouchers.claim-options", [], false) }}?' + params);
            const data = await res.json().catch(() => ({}));
            this.claimMenus = data.menus || [];
            this.activeBookings = data.active_bookings || [];
            if (this.activeBookings.length > 0) {
                this.claimForm.booking_id = this.activeBookings[0].id;
            } else {
                this.claimForm.delivery_type = 'dine_in';
                this.claimForm.booking_id = '';
            }
        },

        updateClaimQty(menu, delta) {
            const cur = this.claimCart[menu.id] || 0;
            const next = cur + delta;
            if (next <= 0) {
                delete this.claimCart[menu.id];
            } else {
                if (menu.has_recipe && menu.remaining_portions !== null && next > menu.remaining_portions) {
                    this.toast('Jumlah melebihi sisa porsi stok bahan (' + menu.remaining_portions + ' porsi).', 'warning');
                    return;
                }
                this.claimCart[menu.id] = next;
            }
            this.claimCart = { ...this.claimCart };
        },

        get claimSummary() {
            let totalQty = 0;
            let totalRp = 0;
            for (const m of this.claimMenus) {
                const qty = this.claimCart[m.id] || 0;
                if (qty > 0) {
                    totalQty += qty;
                    totalRp += qty * Number(m.price || 0);
                }
            }
            let exceedsQuota = false;
            if (this.selectedVoucher) {
                if (this.selectedVoucher.quota_unit === 'cup') {
                    exceedsQuota = totalQty > Number(this.selectedVoucher.available_now || 0);
                } else {
                    exceedsQuota = totalRp > Number(this.selectedVoucher.available_now || 0);
                }
            }
            return { totalQty, totalRp, exceedsQuota };
        },

        async submitAdminClaim() {
            if (!this.selectedCustomer || !this.selectedVoucher || this.claimSummary.totalQty <= 0) return;
            const items = Object.entries(this.claimCart).map(([id, qty]) => ({ id: Number(id), qty: Number(qty) }));
            this.isSubmitting = true;
            try {
                const res = await fetch('{{ route("admin.cafe-vouchers.claim", [], false) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        user_id: this.selectedCustomer.id,
                        user_cafe_voucher_id: this.selectedVoucher.id,
                        location_id: Number(this.claimForm.location_id),
                        items,
                        delivery_type: this.claimForm.delivery_type,
                        booking_id: this.claimForm.delivery_type === 'room_delivery' ? this.claimForm.booking_id : null,
                        notes: this.claimForm.notes,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    this.toast(data.message || 'Gagal memproses klaim.', 'error');
                    return;
                }
                this.toast(data.message || 'Klaim berhasil!', 'success');
                this.claimCart = {};
                this.claimForm.notes = '';
                await this.loadActiveCustomers();
                await this.selectCustomer(this.selectedCustomer);
            } finally {
                this.isSubmitting = false;
            }
        },

        async loadMonitoring(page = 1) {
            const params = new URLSearchParams({ page, ...this.monitorFilter });
            const res = await fetch('{{ route("admin.cafe-vouchers.monitoring", [], false) }}?' + params);
            const data = await res.json().catch(() => ({}));
            this.monitorVouchers = data.vouchers || [];
            this.monitorClaims = data.claims || [];
            if (data.monthly_pool) this.monthlyPool = data.monthly_pool;
        },

        async openDetailModal(id) {
            const res = await fetch('{{ url("/admin/cafe-vouchers/vouchers") }}/' + id + '/detail');
            const data = await res.json().catch(() => ({}));
            this.detailMonths = data.data || [];
            this.detailQuotaUnit = data.quota_unit || 'cup';
            this.showDetailModal = true;
        },

        askCancelClaim(claim) {
            this.confirmModal = {
                open: true,
                title: 'Batalkan Klaim Voucher?',
                message: 'Kuota voucher customer & stok bahan baku cabang akan dikembalikan secara otomatis.',
                onConfirm: async () => {
                    const res = await fetch('{{ url("/admin/cafe-vouchers/claims") }}/' + claim.id + '/cancel', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    this.toast(data.message || 'Selesai', res.ok ? 'success' : 'error');
                    if (res.ok) {
                        this.loadMonitoring(1);
                        this.loadActiveCustomers();
                    }
                },
            };
        },

        async loadRules() {
            const res = await fetch('{{ route("admin.cafe-vouchers.rules.index", [], false) }}');
            const data = await res.json().catch(() => ({}));
            this.rules = data.data || [];
        },

        openRuleModal(rule = null) {
            if (rule) {
                this.ruleForm = {
                    id: rule.id,
                    name: rule.name,
                    room_type_trigger: rule.room_type_trigger || '',
                    paket_trigger: rule.paket_trigger || '',
                    service_category_id: rule.service_category_id || '',
                    min_gross_amount: rule.min_gross_amount || 0,
                    voucher_type: rule.voucher_type || 'monthly',
                    quota_unit: rule.quota_unit || 'cup',
                    quota_value: rule.quota_value || 2,
                    monthly_quota_value: rule.monthly_quota_value || 2,
                    duration_months: rule.duration_months || 12,
                    valid_days: rule.valid_days || 30,
                    follow_lease_expiry: rule.follow_lease_expiry === false ? '0' : '1',
                    max_price_per_cup: rule.max_price_per_cup || '',
                    allowed_menu_ids: (rule.allowed_menu_ids || []).map(String),
                };
            } else {
                this.ruleForm = {
                    id: null,
                    name: '',
                    room_type_trigger: 'Virtual Office',
                    paket_trigger: '',
                    service_category_id: '',
                    min_gross_amount: 0,
                    voucher_type: 'monthly',
                    quota_unit: 'cup',
                    quota_value: 2,
                    monthly_quota_value: 2,
                    duration_months: 12,
                    valid_days: 30,
                    follow_lease_expiry: '1',
                    max_price_per_cup: '',
                    allowed_menu_ids: [],
                };
            }
            this.showRuleModal = true;
        },

        async saveRule() {
            if (this.isSubmitting) return;
            this.isSubmitting = true;
            try {
                const isEdit = Boolean(this.ruleForm.id);
                const url = isEdit
                    ? '{{ url("/admin/cafe-vouchers/rules") }}/' + this.ruleForm.id
                    : '{{ route("admin.cafe-vouchers.rules.store", [], false) }}';

                const payload = {
                    ...this.ruleForm,
                    room_type_trigger: this.ruleForm.room_type_trigger || null,
                    paket_trigger: this.ruleForm.paket_trigger || null,
                    service_category_id: this.ruleForm.service_category_id ? Number(this.ruleForm.service_category_id) : null,
                    follow_lease_expiry: String(this.ruleForm.follow_lease_expiry) === '1',
                    max_price_per_cup: this.ruleForm.max_price_per_cup ? Number(this.ruleForm.max_price_per_cup) : null,
                    allowed_menu_ids: (this.ruleForm.allowed_menu_ids || []).map(Number),
                };

                const res = await fetch(url, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    this.toast(data.message || 'Gagal menyimpan paket voucher.', 'error');
                    return;
                }
                this.toast(data.message, 'success');
                this.showRuleModal = false;
                await this.loadRules();
            } finally {
                this.isSubmitting = false;
            }
        },

        async toggleRule(r) {
            const res = await fetch('{{ url("/admin/cafe-vouchers/rules") }}/' + r.id + '/toggle', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            });
            const data = await res.json().catch(() => ({}));
            this.toast(data.message || 'Updated', res.ok ? 'success' : 'error');
            if (res.ok) this.loadRules();
        },

        askDeleteRule(r) {
            this.confirmModal = {
                open: true,
                title: 'Hapus Paket Voucher?',
                message: 'Paket "' + r.name + '" akan dihapus (voucher yang sudah terbit ke customer tetap aktif).',
                onConfirm: async () => {
                    const res = await fetch('{{ url("/admin/cafe-vouchers/rules") }}/' + r.id, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    this.toast(data.message || 'Dihapus', res.ok ? 'success' : 'error');
                    if (res.ok) this.loadRules();
                },
            };
        },

        openManualModal() {
            this.manualForm = { user_id: '', voucher_type: 'one_time', quota_unit: 'cup', quota_amount: 2, valid_days: 30, duration_months: 12, notes: '' };
            this.searchManualCustomers();
            this.showManualModal = true;
        },

        async searchManualCustomers() {
            const params = new URLSearchParams({ q: this.manualCustomerSearch || '' });
            const res = await fetch('{{ route("admin.cafe-vouchers.search-customers", [], false) }}?' + params);
            const data = await res.json().catch(() => ({}));
            this.manualCustomerResults = data.data || [];
        },

        async saveManualVoucher() {
            if (!this.manualForm.user_id || this.isSubmitting) {
                this.toast('Pilih customer terlebih dahulu.', 'warning');
                return;
            }
            this.isSubmitting = true;
            try {
                const res = await fetch('{{ route("admin.cafe-vouchers.manual-add", [], false) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify(this.manualForm),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    this.toast(data.message || 'Gagal memberikan voucher.', 'error');
                    return;
                }
                this.toast(data.message, 'success');
                this.showManualModal = false;
                this.loadActiveCustomers();
                if (this.tab === 'monitoring') this.loadMonitoring(1);
            } finally {
                this.isSubmitting = false;
            }
        },

        async runConfirmAction() {
            const fn = this.confirmModal.onConfirm;
            this.confirmModal.open = false;
            if (typeof fn === 'function') await fn();
        },
    };
}
</script>
@endsection
