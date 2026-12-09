@extends('layouts.app')

@section('title', 'Perpanjang Addendum')

@section('content')
<div class="md:ml-60 lg:ml-64 min-h-screen bg-gray-50">
<div class="max-w-5xl mx-auto py-8 px-4" x-data="renewForm()">

    {{-- Breadcrumb --}}
    <nav class="flex mb-4 text-sm text-gray-500">
        <a href="{{ route('customer.contracts.index') }}" class="hover:text-orange-500">Kontrak Saya</a>
        <span class="mx-2">/</span>
        <span class="text-gray-700">Perpanjang</span>
    </nav>

    <h1 class="text-2xl font-bold text-gray-800">Perpanjang Sewa Virtual Office</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">Lanjutkan masa sewa Anda. Pilih durasi, lalu selesaikan pembayaran.</p>

    @php
        $renewalCount = $addendum->contract->addendums
            ->filter(fn ($a) => in_array($a->status, ['active', 'renewed'])
                || ($a->status === 'expired' && $a->transaction?->status === 'settlement'))->count();
        $isScheduled = $addendum->status === 'active' && $addendum->start_date?->isAfter(today());
        $remainingLeaseDays = $addendum->end_date
            ? max(0, (int) today()->diffInDays($addendum->end_date->copy()->startOfDay(), false))
            : null;
    @endphp

    {{-- Detail Perpanjangan Saat Ini --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-6 mb-6 shadow-sm">
        <h2 class="font-semibold text-gray-700 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Detail Perpanjangan Saat Ini
        </h2>

        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">No. Perpanjangan</dt>
                <dd class="font-medium text-gray-800">{{ $addendum->addendum_number ?? 'Perpanjangan #' . $addendum->id }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">Kontrak Induk</dt>
                <dd class="font-medium text-gray-800">{{ $addendum->contract->contract_number ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">Kategori Paket</dt>
                <dd class="font-medium text-gray-800">{{ $addendum->contract?->transaction?->serviceCategory?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">Lokasi</dt>
                <dd class="font-medium text-gray-800">{{ $addendum->contract->transaction->location->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">Status</dt>
                <dd>
                    @if($isScheduled)
                        <span class="inline-flex rounded-full bg-blue-50 px-2 py-1 text-xs text-blue-700">Perpanjangan terjadwal</span>
                    @else
                        {!! $addendum->status_badge !!}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">Tanggal Mulai</dt>
                <dd class="font-medium text-gray-800">{{ $addendum->formatted_start_date ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs uppercase tracking-wider">Tanggal Berakhir</dt>
                <dd class="font-medium {{ $addendum->status === 'expired' ? 'text-red-600' : 'text-gray-800' }}">
                    {{ $addendum->formatted_end_date ?? '-' }}
                </dd>
            </div>
        </dl>
        <div class="mt-5 rounded-xl bg-blue-50 p-4 text-sm text-blue-900">
            <p class="font-semibold">Sudah diperpanjang {{ $renewalCount }} kali</p>
            <p class="mt-1">Periode perpanjangan terakhir: {{ $addendum->formatted_start_date }}–{{ $addendum->formatted_end_date }}.</p>
            <p>Masa sewa terjamin hingga <strong>{{ $addendum->formatted_end_date }}</strong>
                @if($remainingLeaseDays !== null)
                    — sisa {{ $remainingLeaseDays }} hari dari hari ini.
                @endif
            </p>
            <p class="mt-1">Perpanjangan berikutnya mulai paling awal:
                <strong>{{ $addendum->end_date?->copy()->addDay()->locale('id')->translatedFormat('j F Y') ?? '-' }}</strong>.
            </p>
        </div>
    </div>

    {{-- Loading State --}}
    <div x-show="isLoading" class="bg-white rounded-2xl border border-gray-200 p-10 text-center shadow-sm">
        <svg class="w-8 h-8 mx-auto animate-spin text-orange-500" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        <p class="mt-3 text-gray-500">Memuat data harga...</p>
    </div>

    {{-- Error State --}}
    <div x-show="hasError" class="bg-red-50 text-red-600 p-4 rounded-xl text-center">
        <p x-text="errorMessage"></p>
        <button @click="fetchPackages" class="mt-2 text-sm underline">Coba Lagi</button>
    </div>

    {{-- Form dua kolom: kiri pilihan, kanan ringkasan --}}
    <form @submit.prevent="submitForm" x-show="!isLoading && !hasError" class="grid lg:grid-cols-3 gap-6 items-start">
        @csrf

        {{-- KIRI --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Pilih durasi --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 flex-wrap mb-4">
                    <h2 class="font-semibold text-gray-800">Pilih durasi</h2>
                    <span class="text-xs text-gray-500">Harga/bulan: <span class="font-semibold text-gray-700" x-text="formatRupiah(pricePerMonth)"></span></span>
                </div>

                {{-- Segmented tabs --}}
                <div class="inline-flex bg-gray-100 rounded-xl p-1 mb-5">
                    <button type="button"
                            @click="mode='paket'; if(!selectedPackageId && availablePackages.length){ selectPackage(availablePackages[0]) }"
                            :class="mode==='paket' ? 'bg-white shadow-sm text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                            class="px-4 py-1.5 rounded-lg text-sm font-medium transition">Paket</button>
                    <button type="button"
                            @click="mode='custom'; useCustomDuration()"
                            :class="mode==='custom' ? 'bg-white shadow-sm text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                            class="px-4 py-1.5 rounded-lg text-sm font-medium transition">Durasi khusus</button>
                </div>

                {{-- Paket --}}
                <div x-show="mode==='paket'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <template x-for="pkg in availablePackages" :key="pkg.id">
                        <div class="relative flex cursor-pointer rounded-xl border p-4 transition-all"
                             :class="selectedPackageId === pkg.id ? 'border-orange-500 bg-orange-50 ring-1 ring-orange-500' : 'border-gray-200 hover:border-gray-300'"
                             @click="selectPackage(pkg)">
                            <div class="flex items-center mr-3">
                                <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center"
                                     :class="selectedPackageId === pkg.id ? 'border-orange-500' : 'border-gray-300'">
                                    <div class="w-2.5 h-2.5 rounded-full bg-orange-500" x-show="selectedPackageId === pkg.id"></div>
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-semibold text-gray-900" x-text="pkg.name"></span>
                                <span class="mt-0.5 text-xs text-gray-500">1 Tahun</span>
                                <span class="mt-2 text-base font-bold text-gray-900" x-text="formatRupiah(packageYearly(pkg))"></span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Durasi khusus --}}
                <div x-show="mode==='custom'">
                    <div class="flex gap-4 items-end">
                        <div class="flex-1">
                            <label class="block text-xs text-gray-500 mb-1">Jumlah</label>
                            <input type="number" x-model.number="customDurationValue" min="1" max="5"
                                   class="w-full border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
                                   @input="mode='custom'; useCustomDuration()">
                        </div>
                        <div class="w-32">
                            <label class="block text-xs text-gray-500 mb-1">Satuan</label>
                            <select x-model="customDurationType"
                                    class="w-full border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
                                    @change="mode='custom'; useCustomDuration()">
                                <option value="year">Tahun</option>
                            </select>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Minimal 1 tahun, maksimal 5 tahun</p>
                </div>
            </div>

            {{-- Tanggal mulai --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Tanggal Mulai Perpanjangan <span class="text-red-500">*</span>
                </label>
                <p class="text-xs text-gray-500 mb-3">
                    Masa sewa baru harus dimulai setelah addendum saat ini berakhir.
                    Tanggal paling awal: <strong x-text="formatDate(minimumRenewalDate)"></strong>.
                </p>
                <input type="date" x-model="addendumDate"
                       :min="minimumRenewalDate"
                       @change="validateAddendumDate()"
                       class="w-full border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500 p-2.5"
                       :class="addendumDateError ? 'border-red-500 focus:ring-red-500 focus:border-red-500' : ''">
                <p x-show="addendumDateError" x-text="addendumDateError" class="mt-1 text-xs text-red-500"></p>
            </div>
        </div>

        {{-- KANAN: ringkasan sticky --}}
        <aside class="lg:sticky lg:top-6">
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <h3 class="font-semibold text-gray-800 mb-3">Ringkasan</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Durasi</span>
                        <span class="font-medium text-gray-800 text-right" x-text="selectedDurationText"></span>
                    </div>
                    <div class="flex justify-between gap-3" x-show="addendumDate">
                        <span class="text-gray-500">Mulai</span>
                        <span class="font-medium text-gray-800 text-right" x-text="formatDate(addendumDate)"></span>
                    </div>
                    <div class="flex justify-between gap-3" x-show="addendumDate">
                        <span class="text-gray-500">Berakhir</span>
                        <span class="font-medium text-gray-800 text-right" x-text="estimatedEndDate"></span>
                    </div>
                </div>

                {{-- Rincian & voucher --}}
                <div class="mt-4 pt-4 border-t border-gray-100 space-y-2.5">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Subtotal</span>
                        <span class="font-medium text-gray-800" x-text="formatRupiah(estimatedTotal)"></span>
                    </div>

                    {{-- Input voucher --}}
                    <template x-if="!appliedPromo">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs text-gray-500">Punya kupon/voucher?</span>
                                <button type="button" @click="showPromoModal = true" class="text-xs font-medium text-orange-600 hover:underline">Lihat kupon saya</button>
                            </div>
                            <div class="flex gap-2">
                                <input type="text" x-model="promoInput" placeholder="Kode voucher"
                                       @keydown.enter.prevent="applyPromo()"
                                       class="flex-1 min-w-0 border-gray-300 rounded-lg text-sm px-3 py-2 focus:ring-orange-500 focus:border-orange-500 uppercase placeholder:normal-case">
                                <button type="button" @click="applyPromo()" :disabled="promoLoading"
                                        class="px-3 py-2 text-sm font-medium rounded-lg bg-gray-800 text-white hover:bg-gray-900 disabled:opacity-50 whitespace-nowrap">
                                    <span x-show="!promoLoading">Gunakan</span>
                                    <span x-show="promoLoading">...</span>
                                </button>
                            </div>
                            <p x-show="promoError" x-text="promoError" class="mt-1 text-xs text-red-500"></p>
                        </div>
                    </template>

                    {{-- Voucher terpasang --}}
                    <template x-if="appliedPromo">
                        <div class="flex justify-between items-center text-sm bg-green-50 border border-green-100 rounded-lg px-3 py-2">
                            <span class="text-green-700 font-medium truncate">Voucher <span x-text="appliedPromo.code"></span></span>
                            <span class="flex items-center gap-2 shrink-0">
                                <span class="text-green-700 font-semibold" x-text="'- ' + formatRupiah(discountAmount)"></span>
                                <button type="button" @click="removePromo()" class="text-gray-400 hover:text-red-500 text-base leading-none" title="Hapus voucher">&times;</button>
                            </span>
                        </div>
                    </template>
                </div>

                {{-- Total --}}
                <div class="mt-3 pt-3 border-t border-gray-100">
                    <p class="text-xs text-gray-500">Total Pembayaran</p>
                    <p class="text-3xl font-bold text-orange-600 leading-tight mt-1" x-text="formatRupiah(grandTotal)"></p>
                    <p class="text-xs text-gray-400 mt-1" x-text="calculationDetail"></p>
                </div>

                <div x-show="submitError" class="mt-4 bg-red-50 text-red-600 p-3 rounded-lg text-sm" x-text="submitError"></div>

                <div x-show="isSubmitting" class="mt-4 flex items-center gap-2 text-orange-600">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span class="text-sm">Memproses...</span>
                </div>

                <button type="submit"
                        :disabled="isSubmitting || estimatedTotal <= 0 || !addendumDate"
                        class="w-full mt-4 px-6 py-3 bg-orange-500 text-white text-sm font-semibold rounded-xl hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed transition">
                    Lanjut ke Pembayaran
                </button>
                <a href="{{ route('customer.contracts.index') }}"
                   class="block text-center mt-3 text-sm text-gray-500 hover:text-gray-700">Batal</a>
            </div>
        </aside>
    </form>

    {{-- Modal Kupon & Promo Saya --}}
    <style>[x-cloak]{display:none!important}</style>
    <div x-show="showPromoModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" @click="showPromoModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[85vh] overflow-y-auto p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-gray-900">Kupon &amp; Promo Saya</h3>
                <button type="button" @click="showPromoModal = false" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
            </div>

            <template x-if="userVouchers.length === 0 && publicPromos.length === 0">
                <div class="text-center py-10 border-2 border-dashed border-gray-200 rounded-xl">
                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                    <p class="text-gray-500 text-sm">Anda belum memiliki kupon tersimpan.</p>
                    <a href="{{ route('deals') }}" class="text-orange-600 hover:underline text-sm mt-1 inline-block">Cari Kupon Disini</a>
                </div>
            </template>

            <div class="space-y-3">
                <template x-for="(v, idx) in userVouchers.concat(publicPromos)" :key="idx">
                    <div class="border border-gray-200 rounded-xl p-4 flex flex-col sm:flex-row gap-3 sm:items-center justify-between hover:border-orange-300 hover:bg-orange-50 transition">
                        <div class="flex-1 min-w-0">
                            <span class="inline-block text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-orange-100 text-orange-700" x-text="v.code"></span>
                            <p class="font-semibold text-gray-900 mt-1" x-text="v.name"></p>
                            <p class="text-xs text-gray-500 line-clamp-2" x-text="v.description"></p>
                            <p class="text-[11px] text-gray-400 mt-1">
                                Min. transaksi Rp <span x-text="formatPrice(v.min_transaction)"></span>
                                <template x-if="v.end_date"><span> &middot; s/d <span x-text="formatExpiry(v.end_date)"></span></span></template>
                            </p>
                        </div>
                        <div class="shrink-0 flex flex-col items-stretch sm:items-end gap-1">
                            <p x-show="estimatedTotal < (Number(v.min_transaction) || 0)" class="text-[11px] text-red-500 sm:text-right">Belum memenuhi minimum</p>
                            <button type="button"
                                    @click="promoInput = v.code; showPromoModal = false; applyPromo()"
                                    :disabled="estimatedTotal < (Number(v.min_transaction) || 0)"
                                    class="text-white text-sm font-semibold py-1.5 px-4 rounded-lg transition"
                                    :class="estimatedTotal < (Number(v.min_transaction) || 0) ? 'bg-gray-300 cursor-not-allowed' : 'bg-orange-500 hover:bg-orange-600'">
                                Gunakan
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
</div>

@endsection

@push('scripts')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('renewForm', () => ({
            // State
            isLoading: true,
            hasError: false,
            errorMessage: '',
            availablePackages: [],
            _selectedPackageId: null,
            customPricingPackageId: null,
            originalCategoryId: @js((int) ($addendum->transaction?->service_category_id ?? $addendum->contract?->transaction?->service_category_id ?? 0)),
            customDurationValue: 1,
            customDurationType: 'year',
            isSubmitting: false,
            submitError: '',
            mode: 'paket', // 'paket' | 'custom' — untuk segmented tabs

            addendumDate: '',
            addendumDateError: '',
            minimumRenewalDate: @js($addendum->end_date
                ? $addendum->end_date->copy()->addDay()->toDateString()
                : now()->toDateString()),

            // Voucher / diskon
            promoInput: '',
            appliedPromo: null,
            promoLoading: false,
            promoError: '',
            promoContext: { location_id: @js((int) ($addendum->contract?->transaction?->location_id ?? 0)), room_type: @js($addendum->contract?->transaction?->room_type ?? 'Virtual Office') },
            showPromoModal: false,
            userVouchers: @json($userVouchers ?? []),
            publicPromos: @json($publicPromos ?? []),

            packagesUrl: @js(route('virtual-office-packages')),

            get selectedPackageId() {
                return this._selectedPackageId;
            },

            set selectedPackageId(value) {
                this._selectedPackageId = value;
            },

            async init() {
                if (!this.addendumDate) {
                    this.addendumDate = this.minimumRenewalDate;
                }
                this.$watch('estimatedTotal', () => { this.appliedPromo = null; this.promoError = ''; });
                await this.fetchPackages();
            },

            async fetchPackages() {
                this.isLoading = true;
                this.hasError  = false;

                try {
                    const response = await fetch(this.packagesUrl);

                    if (!response.ok) {
                        throw new Error('Gagal memuat daftar paket');
                    }

                    const data = await response.json();
                    if (!data.success || !Array.isArray(data.data) || data.data.length === 0) {
                        throw new Error(data.message || 'Daftar paket Virtual Office belum tersedia.');
                    }
                    this.availablePackages = data.data;

                    // Skema Virtual Office: default perpanjangan = 1 Tahun.
                    // (Untuk Private Office nanti skema durasinya berbeda.)
                    this.mode                = 'custom';
                    this.customDurationType  = 'year';
                    this.customDurationValue = 1;
                    this.useCustomDuration();

                } catch (error) {
                    console.error('Fetch error:', error);
                    this.hasError     = true;
                    this.errorMessage = error.message || 'Terjadi kesalahan saat memuat paket.';
                } finally {
                    this.isLoading = false;
                }
            },

            selectPackage(pkg) {
                this._selectedPackageId = pkg.id;

            },

            // Gunakan durasi kustom
            useCustomDuration() {
                const previousPackage = this.selectedPackage;
                this._selectedPackageId = null;
                const currentPackage = this.availablePackages.find(p => p.id === this.customPricingPackageId);
                const originalPackage = this.availablePackages.find(p =>
                    Number(p.service_category_id) === this.originalCategoryId
                );
                this.customPricingPackageId = (previousPackage || currentPackage || originalPackage || null)?.id ?? null;
            },

            // Computed: paket yang dipilih
            get selectedPackage() {
                return this.availablePackages.find(p => p.id === this._selectedPackageId);
            },

            get pricingPackage() {
                return this.selectedPackage || this.availablePackages.find(p => p.id === this.customPricingPackageId);
            },

            // Harga bulanan & tahunan sebuah tier
            packageMonthly(pkg) {
                return pkg.duration_type === 'month'
                    ? pkg.base_price / pkg.duration
                    : pkg.base_price / (pkg.duration * 12);
            },
            packageYearly(pkg) {
                return this.packageMonthly(pkg) * 12;
            },

            // Computed: Harga per bulan
            get pricePerMonth() {
                return this.pricingPackage ? this.packageMonthly(this.pricingPackage) : 0;
            },

            // Computed: durasi yang dipilih
            get selectedDuration() {
                if (this.selectedPackage) {
                    // Skema Virtual Office: tier = perpanjangan 1 tahun
                    return { type: 'year', value: 1 };
                }
                return {
                    type: this.customDurationType,
                    value: Math.max(1, Math.min(this.customDurationValue, 5)),
                };
            },

            get selectedDurationText() {
                const dur     = this.selectedDuration;
                const satuan  = dur.type === 'month' ? 'Bulan' : 'Tahun';
                return `${dur.value} ${satuan}`;
            },

            get estimatedTotal() {
                if (this.selectedPackage) {
                    return this.pricePerMonth * 12; // Skema VO: 1 tahun
                }

                if (this.customDurationValue < 1 || this.customDurationValue > 5) {
                    return 0;
                }

                const price = this.pricePerMonth;
                if (price <= 0) return 0;

                const dur = this.selectedDuration;
                return dur.type === 'month'
                    ? price * dur.value
                    : price * 12 * dur.value;
            },

            get calculationDetail() {
                if (this.selectedPackage) {
                    return `Paket 1 Tahun - ${this.selectedPackage.name}`;
                }

                const price = this.pricePerMonth;
                if (price <= 0) return '';

                if (this.customDurationValue < 1) {
                    return 'Minimal durasi adalah 1 tahun';
                }

                if (this.customDurationValue > 5) {
                    return 'Maksimal durasi adalah 5 tahun';
                }

                const dur          = this.selectedDuration;
                const hargaPerBulan = this.formatRupiah(price);

                return dur.type === 'month'
                    ? `${dur.value} Bulan × ${hargaPerBulan}/bulan`
                    : `${dur.value} Tahun (${dur.value * 12} bulan) × ${hargaPerBulan}/bulan`;
            },

            get estimatedEndDate() {
                if (!this.addendumDate) return '-';

                const date = new Date(this.addendumDate);
                const dur  = this.selectedDuration;

                if (dur.type === 'month') {
                    date.setMonth(date.getMonth() + dur.value);
                } else {
                    date.setFullYear(date.getFullYear() + dur.value);
                }

                date.setDate(date.getDate() - 1);

                return this.formatDate(date.toISOString().split('T')[0]);
            },

            formatDate(dateStr) {
                if (!dateStr) return '-';
                const date = new Date(dateStr);
                return date.toLocaleDateString('id-ID', {
                    day:   'numeric',
                    month: 'long',
                    year:  'numeric',
                });
            },

            formatRupiah(amount) {
                return new Intl.NumberFormat('id-ID', {
                    style:                 'currency',
                    currency:              'IDR',
                    minimumFractionDigits: 0,
                }).format(amount);
            },

            // ===== Voucher =====
            get discountAmount() {
                return this.appliedPromo ? (this.appliedPromo.discount_amount || 0) : 0;
            },
            get grandTotal() {
                return Math.max(0, this.estimatedTotal - this.discountAmount);
            },
            async applyPromo() {
                this.promoError = '';
                const code = (this.promoInput || '').trim();
                if (!code) { this.promoError = 'Masukkan kode voucher.'; return; }
                if (this.estimatedTotal <= 0) { this.promoError = 'Pilih durasi dulu.'; return; }

                this.promoLoading = true;
                try {
                    const res = await fetch('{{ route("promo.check") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept':       'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            promo_code:  code,
                            location_id: this.promoContext.location_id,
                            room_type:   this.promoContext.room_type,
                            subtotal:    this.estimatedTotal,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        throw new Error(data.message || 'Voucher tidak valid.');
                    }
                    this.appliedPromo = {
                        code:            code,
                        discount_amount: Number(data.data?.discount_amount) || 0,
                    };
                } catch (e) {
                    this.appliedPromo = null;
                    this.promoError = e.message || 'Gagal memeriksa voucher.';
                } finally {
                    this.promoLoading = false;
                }
            },
            removePromo() {
                this.appliedPromo = null;
                this.promoInput = '';
                this.promoError = '';
            },
            formatPrice(n) {
                return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            formatExpiry(d) {
                if (!d) return '-';
                return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            },

            validateAddendumDate() {
                this.addendumDateError = '';

                if (!this.addendumDate) {
                    this.addendumDateError = 'Tanggal wajib diisi';
                    return false;
                }

                if (this.addendumDate < this.minimumRenewalDate) {
                    this.addendumDateError = `Tanggal mulai paling awal ${this.formatDate(this.minimumRenewalDate)}`;
                    return false;
                }

                return true;
            },

            async submitForm() {
                if (this.estimatedTotal <= 0) {
                    this.submitError = 'Total pembayaran tidak valid';
                    return;
                }

                if (!this.selectedPackage && this.customDurationValue < 1) {
                    this.submitError = 'Minimal durasi adalah 1 tahun';
                    return;
                }

                if (!this.selectedPackage && this.customDurationValue > 5) {
                    this.submitError = 'Maksimal durasi adalah 5 tahun';
                    return;
                }

                if (!this.validateAddendumDate()) {
                    return;
                }

                this.isSubmitting = true;
                this.submitError  = '';

                const dur = this.selectedDuration;

                const formData = new FormData();
                formData.append('duration_type',  dur.type);
                formData.append('duration_value', dur.value);
                formData.append('total_amount',   this.estimatedTotal);
                formData.append('addendum_date',  this.addendumDate);
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                if (this.pricingPackage) {
                    formData.append('package_id', this.pricingPackage.id);
                }

                if (this.appliedPromo) {
                    formData.append('promo_code', this.appliedPromo.code);
                }

                try {
                    const response = await fetch('{{ route("customer.addendums.renew.process", $addendum->id) }}', {
                        method: 'POST',
                        headers: {
                            'Accept':       'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: formData,
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || 'Gagal memproses perpanjangan');
                    }

                    // Buka popup pembayaran Midtrans (Snap) — tanpa modal perantara
                    if (window.snap && typeof window.snap.pay === 'function') {
                        const redirectUrl = '{{ route("customer.contracts.index") }}';
                        const mailsUrl = '{{ route("dashboard.mails") }}';
                        window.snap.pay(data.snap_token, {
                            onSuccess: () => { window.location.href = redirectUrl; },
                            onPending: () => { window.location.href = redirectUrl; },
                            onError:   () => { this.submitError = 'Pembayaran gagal. Silakan coba lagi.'; },
                            onClose:   () => {
                                const goToMails = window.confirm(
                                    'Pembayaran belum diselesaikan. Transaksi tetap tersimpan sebagai pending. Buka halaman Mails untuk melanjutkan pembayaran?'
                                );
                                if (goToMails) {
                                    window.location.href = mailsUrl;
                                }
                            },
                        });
                    } else {
                        this.submitError = 'Gagal memuat pembayaran. Silakan refresh halaman.';
                    }

                } catch (error) {
                    this.submitError = error.message || 'Terjadi kesalahan. Silakan coba lagi.';
                } finally {
                    this.isSubmitting = false;
                }
            },
        }));
    });
</script>
@endpush
