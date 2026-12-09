{{-- resources/views/layouts/admin/management-invoice.blade.php --}}
@extends('layouts.admin')

@section('title', 'Manajemen Invoice & Kontrak')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
@endpush

@section('content')
<div class="min-h-screen bg-gray-50 py-6 font-['DM_Sans'] text-gray-900">
    <div class="container mx-auto px-4 max-w-7xl">

        {{-- ── PAGE HEADER ── --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="font-['Syne'] text-2xl md:text-3xl font-extrabold text-gray-900 leading-tight tracking-tight">
                    Manajemen Invoice
                    <span class="block font-['DM_Sans'] text-sm font-normal text-gray-500 mt-1 tracking-normal">Kelola invoice & kontrak sewa ruangan</span>
                </h1>
            </div>
            <nav class="flex items-center gap-2 text-sm text-gray-500">
                <a href="#" class="text-blue-600 hover:underline">Dashboard</a>
                <span class="text-gray-300">/</span>
                <span>Invoice</span>
            </nav>
        </div>

        {{-- ── MAIN CARD & ALPINE WRAPPER ── --}}
        <div x-data="invoiceManager()" class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden relative">

            {{-- Global success toast --}}
            <div x-show="successMessage"
                 x-cloak
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-x-4 scale-95"
                 x-transition:enter-end="opacity-100 translate-x-0 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed top-6 right-6 z-50 flex items-center gap-3 px-5 py-3.5 bg-green-50 text-green-700 border border-green-200 rounded-xl shadow-lg font-medium text-sm max-w-sm pointer-events-none">
                <i class="fas fa-check-circle text-base"></i>
                <span x-text="successMessage"></span>
            </div>

            {{-- TAB NAVIGATION --}}
            <div class="bg-gray-50/50 border-b border-gray-200 px-6 pt-4 flex items-end gap-2 overflow-x-auto hide-scrollbar">
                <button @click="setTab('list')"
                        :class="activeTab === 'list' ? 'text-blue-600 border-blue-600 bg-white font-semibold' : 'text-gray-500 border-transparent hover:text-gray-800 hover:bg-blue-50/50'"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium transition-all duration-200 border-b-2 rounded-t-lg relative outline-none whitespace-nowrap">
                    <span :class="activeTab === 'list' ? 'bg-blue-50 text-blue-600' : 'bg-gray-100'"
                          class="w-7 h-7 flex items-center justify-center rounded-md text-xs transition-colors">
                        <i class="fas fa-file-invoice"></i>
                    </span>
                    <span class="hidden sm:inline">Daftar Invoice</span>
                </button>
                <button @click="setTab('generate')"
                        :class="activeTab === 'generate' ? 'text-blue-600 border-blue-600 bg-white font-semibold' : 'text-gray-500 border-transparent hover:text-gray-800 hover:bg-blue-50/50'"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium transition-all duration-200 border-b-2 rounded-t-lg relative outline-none whitespace-nowrap">
                    <span :class="activeTab === 'generate' ? 'bg-blue-50 text-blue-600' : 'bg-gray-100'"
                          class="w-7 h-7 flex items-center justify-center rounded-md text-xs transition-colors">
                        <i class="fas fa-plus-circle"></i>
                    </span>
                    <span class="hidden sm:inline">Generate Invoice</span>
                </button>
                @if(auth()->check() && auth()->user()->role === 'finance')
                <button @click="setTab('approvals')"
                        :class="activeTab === 'approvals' ? 'text-blue-600 border-blue-600 bg-white font-semibold' : 'text-gray-500 border-transparent hover:text-gray-800 hover:bg-blue-50/50'"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium transition-all duration-200 border-b-2 rounded-t-lg relative outline-none whitespace-nowrap">
                    <span :class="activeTab === 'approvals' ? 'bg-blue-50 text-blue-600' : 'bg-gray-100'"
                          class="w-7 h-7 flex items-center justify-center rounded-md text-xs transition-colors relative">
                        <i class="fas fa-clipboard-check"></i>
                        @if(($stats['pending_approvals'] ?? 0) > 0)
                            <span class="absolute -top-1 -right-1 w-2 h-2 bg-red-500 rounded-full"></span>
                        @endif
                    </span>
                    <span class="hidden sm:inline">Persetujuan Settlement</span>
                </button>
                @endif
                @if(in_array(auth()->user()->role, ['finance', 'superadmin'], true))
                    <button type="button" @click="setTab('contract-previews')"
                            :class="activeTab === 'contract-previews' ? 'text-blue-600 border-blue-600 bg-white font-semibold' : 'text-gray-500 border-transparent hover:text-gray-800'"
                            class="px-4 py-3 text-sm border-b-2 whitespace-nowrap">
                        Pengajuan Pratinjau
                    </button>
                @endif

                @if(auth()->check() && auth()->user()->role === 'admin')
                <button @click="setTab('history')"
                        :class="activeTab === 'history' ? 'text-blue-600 border-blue-600 bg-white font-semibold' : 'text-gray-500 border-transparent hover:text-gray-800 hover:bg-blue-50/50'"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium transition-all duration-200 border-b-2 rounded-t-lg relative outline-none whitespace-nowrap">
                    <span :class="activeTab === 'history' ? 'bg-blue-50 text-blue-600' : 'bg-gray-100'"
                          class="w-7 h-7 flex items-center justify-center rounded-md text-xs transition-colors">
                        <i class="fas fa-history"></i>
                    </span>
                    <span class="hidden sm:inline">Riwayat Pengajuan</span>
                </button>
                @endif
            </div>

            {{-- TAB CONTENT --}}
            <div class="p-6 md:p-8">

                {{-- TAB 1: DAFTAR INVOICE --}}
                <div x-show="activeTab === 'list'"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="space-y-6">
                    @include('layouts.admin.components.invoice-list')
                </div>

                {{-- TAB 2: GENERATE INVOICE --}}
                <div x-show="activeTab === 'generate'"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-cloak
                     class="space-y-6">
                    @include('layouts.admin.components.invoice-generate')
                </div>

                {{-- TAB 3: APPROVALS (FINANCE) --}}
                @if(auth()->check() && auth()->user()->role === 'finance')
                <div x-show="activeTab === 'approvals'"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-cloak
                     class="space-y-6">
                    @include('layouts.admin.components.invoice-approval')
                </div>
                @endif

                {{-- TAB 4: RIWAYAT PENGAJUAN (ALL ADMINS) --}}
                @if(in_array(auth()->user()->role, ['finance', 'superadmin'], true))
                    <div x-show="activeTab === 'contract-previews'" x-cloak class="p-4">
                        <ul class="divide-y divide-gray-200">
                            @forelse($contractPreviewRequests ?? [] as $previewInvoice)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <div class="min-w-0 break-words">
                                        <p class="text-sm font-semibold text-gray-900">{{ $previewInvoice->invoice_number }}</p>
                                        <p class="text-sm text-gray-600">{{ $previewInvoice->transaction?->nama_lengkap }} · {{ $previewInvoice->transaction?->room_type }}</p>
                                        @include('layouts.admin.components.invoice-expiry-badge', ['invoiceModel' => $previewInvoice])
                                    </div>
                                    <button type="button" @click="openDetailModal({{ $previewInvoice->id }})"
                                            class="rounded-md border border-blue-200 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">
                                        Lihat Pengajuan
                                    </button>
                                </li>
                            @empty
                                <li class="py-4 text-sm text-gray-600">Belum ada pengajuan pratinjau yang menunggu Finance.</li>
                            @endforelse
                        </ul>
                        @if(isset($contractPreviewRequests) && $contractPreviewRequests instanceof \Illuminate\Contracts\Pagination\Paginator)
                            {{ $contractPreviewRequests->links() }}
                        @endif
                    </div>
                @endif

                @if(auth()->check() && auth()->user()->role === 'admin')
                <div x-show="activeTab === 'history'"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-cloak
                     class="space-y-6">
                    @include('layouts.admin.components.invoice-history')
                </div>
                @endif

            </div>{{-- end p-6 --}}

            {{-- MODAL BUKTI TRANSFER (POPUP KECIL DI TENGAH) --}}
            <div x-show="showProofModal"
                 class="fixed inset-0 z-[2000] overflow-y-auto"
                 style="z-index: 2000;"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 x-cloak>
                 <div class="fixed inset-0 transition-opacity" style="background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);" @click="closeProofModal()"></div>
                <div class="flex min-h-full items-center justify-center p-4 text-center">
                    <div class="relative transform overflow-hidden rounded-xl bg-white p-6 text-left shadow-2xl transition-all max-w-lg w-full border border-gray-100"
                         @keydown.escape.window="closeProofModal()">
                        <div class="flex justify-between items-center mb-4">
                            <h5 class="text-md font-bold text-gray-900"><i class="fas fa-image text-blue-600 mr-1.5"></i> Bukti Transfer</h5>
                            <button type="button" @click="closeProofModal()" class="text-gray-400 hover:text-gray-500 rounded-lg p-1 hover:bg-gray-100 transition-colors">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="flex justify-center bg-gray-50 rounded-xl p-2 border border-gray-100 overflow-hidden max-h-[70vh]">
                            <img :src="proofImgUrl" alt="Bukti Transfer" class="max-w-full max-h-[60vh] object-contain rounded-lg">
                        </div>
                        <div class="mt-4 flex justify-end">
                            <a :href="proofImgUrl" target="_blank" class="px-3.5 py-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg font-medium text-xs hover:bg-blue-100 transition-colors mr-2">
                                <i class="fas fa-external-link-alt mr-1"></i> Buka di Tab Baru
                            </a>
                            <button type="button" @click="closeProofModal()" class="px-3.5 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium text-xs hover:bg-gray-200 transition-colors">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- MODAL KONFIRMASI APPROVE --}}
            <div x-show="showApproveConfirmModal"
                 class="fixed inset-0 z-[2000] overflow-y-auto"
                 style="z-index: 2000;"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 x-cloak>
                 <div class="fixed inset-0 transition-opacity" style="background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);" @click="closeApproveConfirmModal()"></div>
                <div class="flex min-h-full items-center justify-center p-4 text-center">
                    <div class="relative transform overflow-hidden rounded-xl bg-white p-5 text-left shadow-2xl transition-all max-w-sm w-full border border-gray-100"
                         @keydown.escape.window="closeApproveConfirmModal()">
                        <div class="flex items-center gap-3 mb-3 text-green-600">
                            <div class="w-10 h-10 rounded-full bg-green-50 flex items-center justify-center text-lg">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h5 class="text-sm font-bold text-gray-900">Setujui Settlement</h5>
                        </div>
                        <p class="text-xs text-gray-600 mb-4 leading-relaxed" style="font-size: 11px;">
                            Apakah Anda yakin ingin menyetujui pengajuan settlement untuk nomor invoice <strong class="text-gray-900 font-semibold" x-text="confirmInvoiceNumber"></strong>? Tindakan ini akan langsung mengubah status invoice menjadi <strong class="text-green-600">settlement</strong>.
                        </p>
                        <form :action="'/admin/invoices/approvals/' + confirmInvoiceId + '/approve'" method="POST">
                            @csrf
                            <input type="hidden" name="settlement_request_id" :value="openedConfirmFromDetail ? (currentInvoice?.settlement_request_id || '') : ''">
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="closeApproveConfirmModal()" class="px-3.5 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium text-xs hover:bg-gray-200 transition-colors" style="font-size: 11px;">
                                    Batal
                                </button>
                                <button type="submit" class="px-3.5 py-2 bg-green-600 text-white rounded-lg font-medium text-xs hover:bg-green-700 transition-colors shadow-sm" style="font-size: 11px;">
                                    Ya, Setujui
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- MODAL KONFIRMASI REJECT --}}
            <div x-show="showRejectConfirmModal"
                 class="fixed inset-0 z-[2000] overflow-y-auto"
                 style="z-index: 2000;"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 x-cloak>
                 <div class="fixed inset-0 transition-opacity" style="background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);" @click="closeRejectConfirmModal()"></div>
                <div class="flex min-h-full items-center justify-center p-4 text-center">
                    <div class="relative transform overflow-hidden rounded-xl bg-white p-5 text-left shadow-2xl transition-all max-w-md w-full border border-gray-100"
                         @keydown.escape.window="closeRejectConfirmModal()">
                        <div class="flex items-center gap-3 mb-3 text-red-600">
                            <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center text-lg">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <h5 class="text-sm font-bold text-gray-900">Tolak Settlement</h5>
                        </div>
                        <p class="text-xs text-gray-600 mb-3 leading-relaxed" style="font-size: 11px;">
                            Silakan masukkan alasan penolakan untuk pengajuan settlement nomor invoice <strong class="text-gray-900 font-semibold" x-text="confirmInvoiceNumber"></strong>:
                        </p>
                        <form :action="'/admin/invoices/approvals/' + confirmInvoiceId + '/reject'" method="POST">
                            @csrf
                            <input type="hidden" name="settlement_request_id" :value="openedConfirmFromDetail ? (currentInvoice?.settlement_request_id || '') : ''">
                            <div class="mb-4">
                                <textarea name="rejection_reason" 
                                          required 
                                          rows="3" 
                                          class="w-full text-xs border border-gray-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-lg p-2 outline-none resize-none" 
                                          placeholder="Tuliskan alasan penolakan di sini..." style="font-size: 11px;"></textarea>
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="closeRejectConfirmModal()" class="px-3.5 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium text-xs hover:bg-gray-200 transition-colors" style="font-size: 11px;">
                                    Batal
                                </button>
                                <button type="submit" class="px-3.5 py-2 bg-red-600 text-white rounded-lg font-medium text-xs hover:bg-red-700 transition-colors shadow-sm" style="font-size: 11px;">
                                    Tolak Pengajuan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @include('layouts.admin.components.modal-invoice-manual')
            @include('layouts.admin.components.modal-invoice-detail')
            @include('layouts.admin.components.modal-contract-generate')
        </div>{{-- end inv-card --}}

    </div>
</div>
@endsection

@push('scripts')
<style>
/* Hide scrollbar for Chrome, Safari and Opera */
.hide-scrollbar::-webkit-scrollbar {
  display: none;
}
/* Hide scrollbar for IE, Edge and Firefox */
.hide-scrollbar {
  -ms-overflow-style: none;  /* IE and Edge */
  scrollbar-width: none;  /* Firefox */
}
[x-cloak] { display: none !important; }
</style>
<script>
document.addEventListener('alpine:init', () => {
    console.log('=== PHP ROOMS DATA ===');
    console.log(@json($rooms));
    Alpine.data('invoiceManager', () => ({
        // Tabs
        activeTab: new URLSearchParams(window.location.search).get('tab') || 'list',
        setTab(tab) {
            this.activeTab = tab;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            history.replaceState({}, '', url);
        },

        // Modal states
        showManualModal: false,
        showDetailModal: false,
        showContractModal: false,
        showRequestForm: false,
        showRejectForm: false,
        showProofModal: false,
        proofImgUrl: '',
        openedProofFromDetail: false,
        showApproveConfirmModal: false,
        showRejectConfirmModal: false,
        confirmInvoiceId: null,
        confirmInvoiceNumber: '',
        rejectionReason: '',
        openedConfirmFromDetail: false,

        // Data
        currentInvoice: null,
        contractTransactionId: null,
        contractDate: '',
        contractForm: {
            transaction_id: null,
            contract_id: null,
            contract_date: '',
            company_name: '',
            entity_type: '',
            nama_lengkap: '',
            nik: '',
            identity_type: 'ktp',
            npwp: '',
            business_field: '',
            is_renewal: false,
            parent_contract_id: null,
            parent_contract_number: '',
            deposit: 0,
        },
        showParentSelector: false,
        parentSearchQuery: '',
        parentSearchResults: [],
        isSearchingParent: false,

        // Loading
        loading: false,
        loadingDetail: false,
        savingDetailPosition: false,
        detailRepresentativePosition: '',
        savingDetailAddon: false,
        showAddonPanelForm: false,
        addonForm: {
            mode: 'update_pending',
            bundling_notaris_service_id: '',
            bundling_amount: '',
            bundling_use_notaris_partner: false,
            bundling_notaris_profile_id: '',
            notes: ''
        },

        // Feedback
        error: @json($errors->first() ?: session('error')) || null,
        successMessage: @json(session('success')) || null,

        // Form
        manualForm: {
            nama_lengkap: '', entity_type: '', company_core_name: '', company_name: '', business_field: '',
            company_address: '', representative_position: '',
            phone: '', email: '', nik: '', identity_type: 'ktp', npwp: '',
            city_id: '', location_id: '', room_id: '', room_type: '',
            booking_date: '', start_time: '',
            jumlah_orang: '',
            paket: '', jam: '', hari: '', minggu: '', bulan: '', tahun: '',
            period_mode: 'duration', custom_end_date: '',
            service_category_id: '', coffee_break: '', status_pkp: '',
            contract_date: '', installment_count: 1,
            lunch_option_id: '', lunch_quantity: '',
            gross_amount: '', deposit: '0', status: 'pending', notes: '',
            enable_bundling: false,
            bundling_notaris_service_id: '',
            bundling_amount: '',
            bundling_use_notaris_partner: false,
            bundling_notaris_profile_id: '',
            is_renewal: false,
            kind: 'renewal',
            parent_contract_id: null,
            parent_contract_number_ref: '',
            parent_contract_display: '',
            linking_notes: ''
        },

        // PDF Autofill & Parent Search states
        parsingPdf: false,
        isAutoFilling: false,
        parseStatus: null,
        duplicateContract: null,
        allowDuplicateSubmit: false,

        // Dropdown Data
        cities: @json($cities ?? []),
        locations: @json($locations ?? []),
        rooms: @json($rooms ?? []),
        serviceCategories: @json($serviceCategories ?? []),
        lunchOptions: @json($lunchOptions ?? []),
        bundlingNotarisServices: @json($bundlingNotarisServices ?? []),
        approvedNotarisProfiles: @json($approvedNotarisProfiles ?? []),
        servicePrices: @json($servicePrices ?? []),
        poOccupiedRanges: @json($poOccupiedRanges ?? []),

        errors: {},
        todayDate: '',

        get entityPrefix() {
            const prefixes = {
                'pt': 'PT',
                'cv': 'CV',
                'pt_perorangan': 'PT Perorangan',
                'koperasi': 'Koperasi',
                'persekutuan_perdata': 'Persekutuan Perdata',
                'firma': 'Firma',
            };
            return prefixes[this.manualForm.entity_type] || '';
        },

        get identityLabel() {
            return {
                ktp: 'Nomor KTP (NIK)',
                sim: 'Nomor SIM',
                passport: 'Nomor Paspor',
            }[this.manualForm.identity_type] || 'Nomor Identitas';
        },

        get identityPlaceholder() {
            return {
                ktp: '16 digit NIK (KTP)',
                sim: 'Nomor Surat Izin Mengemudi',
                passport: 'Contoh: A1234567',
            }[this.manualForm.identity_type] || 'Nomor Identitas';
        },

        get contractIdentityLabel() {
            return {
                ktp: 'Nomor KTP (NIK)',
                sim: 'Nomor SIM',
                passport: 'Nomor Paspor',
            }[this.contractForm.identity_type] || 'Nomor Identitas';
        },

        get contractIdentityPlaceholder() {
            return {
                ktp: '16 digit NIK (KTP)',
                sim: 'Nomor Surat Izin Mengemudi',
                passport: 'Contoh: A1234567',
            }[this.contractForm.identity_type] || 'Nomor Identitas';
        },

        updateFullCompanyName() {
            const core = (this.manualForm.company_core_name || '').trim();
            if (!core) {
                this.manualForm.company_name = this.manualForm.entity_type === 'perorangan' ? (this.manualForm.nama_lengkap || '').trim() : '';
                return;
            }
            this.manualForm.company_name = this.entityPrefix ? `${this.entityPrefix} ${core}` : core;
        },

        clearDuplicateWarning() {
            if (this.duplicateContract || this.allowDuplicateSubmit) {
                this.duplicateContract = null;
                this.allowDuplicateSubmit = false;
            }
            if (typeof this.error === 'string' && this.error.startsWith('Peringatan Duplikat:')) {
                this.error = null;
            }
        },

        init() {
            this.todayDate = new Date().toISOString().split('T')[0];

            ['company_name', 'company_core_name', 'entity_type', 'nik', 'booking_date', 'contract_date', 'room_type', 'is_renewal'].forEach(field => {
                this.$watch(`manualForm.${field}`, () => {
                    if (!this.isAutoFilling) {
                        this.clearDuplicateWarning();
                    }
                });
            });
            
            // Watchers for cascading dropdowns
            this.$watch('manualForm.city_id', value => {
                if (this.isAutoFilling) return;
                this.manualForm.location_id = '';
                this.manualForm.room_id = '';
            });
            this.$watch('manualForm.location_id', value => {
                if (this.isAutoFilling) return;
                this.manualForm.room_id = '';
                this.autoFillRentalPricing();
            });
            this.$watch('manualForm.room_id', () => {
                if (this.isAutoFilling) return;
                this.autoFillRentalPricing();
            });
            this.$watch('manualForm.service_category_id', () => {
                if (this.isAutoFilling) return;
                this.autoFillRentalPricing();
            });
            this.$watch('manualForm.jam', () => {
                if (!this.isAutoFilling) this.autoFillRentalPricing();
            });
            this.$watch('manualForm.hari', () => {
                if (!this.isAutoFilling) this.autoFillRentalPricing();
            });
            this.$watch('manualForm.minggu', () => {
                if (!this.isAutoFilling) this.autoFillRentalPricing();
            });
            this.$watch('manualForm.bulan', () => {
                if (!this.isAutoFilling) this.autoFillRentalPricing();
            });
            this.$watch('manualForm.tahun', () => {
                if (!this.isAutoFilling) this.autoFillRentalPricing();
            });
            this.$watch('manualForm.room_type', value => {
                if (this.isAutoFilling) return;
                // Reset fields dependent on room_type
                this.manualForm.room_id = '';
                this.manualForm.paket = '';
                this.manualForm.jam = '';
                this.manualForm.hari = '';
                this.manualForm.minggu = '';
                this.manualForm.bulan = '';
                this.manualForm.tahun = '';
                this.manualForm.service_category_id = '';
                this.manualForm.coffee_break = '';
                this.manualForm.status_pkp = '';
                
                if (value === 'Virtual Office' || value === 'Private Office') {
                    this.manualForm.status = 'pending';
                    if (!this.manualForm.contract_date) {
                        this.manualForm.contract_date = this.manualForm.booking_date || this.todayDate;
                    }
                } else {
                    this.manualForm.contract_date = '';
                }
                this.manualForm.is_renewal = false;
                this.manualForm.period_mode = 'duration';
                this.manualForm.custom_end_date = '';
                this.resetBundlingFields();
                this.clearParentForInvoice();
            });
            this.$watch('manualForm.paket', value => {
                if (this.isAutoFilling) return;
                if (value !== 'hourly') this.manualForm.jam = '';
                if (value !== 'daily') this.manualForm.hari = '';
                if (value !== 'weekly') this.manualForm.minggu = '';
                if (value !== 'monthly') this.manualForm.bulan = '';
                if (value !== 'yearly') {
                    this.manualForm.tahun = '';
                    this.manualForm.installment_count = 1;
                }
                if (!['monthly', 'yearly'].includes(value)) {
                    this.manualForm.period_mode = 'duration';
                    this.manualForm.custom_end_date = '';
                }
                if (!this.canUseBundling) {
                    this.resetBundlingFields();
                }
                if (this.manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(value)) {
                    this.manualForm.status = 'pending';
                    if (!this.manualForm.contract_date) {
                        this.manualForm.contract_date = this.manualForm.booking_date || this.todayDate;
                    }
                    this.syncCustomInstallmentRule();
                }
                this.autoFillRentalPricing();
            });
            this.$watch('manualForm.is_renewal', value => {
                const isRenewal = Boolean(value) && value !== 'false' && value !== 0;
                if (isRenewal) {
                    if (this.manualForm.room_type !== 'Virtual Office') {
                        this.manualForm.period_mode = 'duration';
                        this.manualForm.custom_end_date = '';
                    }
                    this.manualForm.deposit = '0';
                    this.resetBundlingFields();
                } else if (!this.isAutoFilling) {
                    this.autoFillRentalPricing();
                }
            });
            this.$watch('manualForm.enable_bundling', value => {
                if (!value) {
                    this.manualForm.bundling_notaris_service_id = '';
                    this.manualForm.bundling_amount = '';
                    this.manualForm.bundling_use_notaris_partner = false;
                    this.manualForm.bundling_notaris_profile_id = '';
                }
            });
            this.$watch('manualForm.bundling_use_notaris_partner', value => {
                if (!value) {
                    this.manualForm.bundling_notaris_profile_id = '';
                }
            });
            this.$watch('manualForm.period_mode', value => {
                if (value !== 'custom_end_date') {
                    this.manualForm.custom_end_date = '';
                } else {
                    this.syncCustomInstallmentRule();
                }
            });
            this.$watch('manualForm.booking_date', () => this.syncCustomInstallmentRule());
            this.$watch('manualForm.custom_end_date', () => this.syncCustomInstallmentRule());
            this.$watch('manualRoomSelectionKey', () => {
                const roomError = this.errors.room_id?.[0];
                if (!roomError) return;
                delete this.errors.room_id;
                if (this.error === roomError) {
                    this.error = Object.values(this.errors)[0]?.[0] || null;
                }
            });

            // Cek URL params untuk mempertahankan tab aktif atau membuka modal manual langsung
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('tab')) {
                const requestedTab = urlParams.get('tab');
                if (['list', 'generate', 'approvals', 'history', 'contract-previews'].includes(requestedTab)) {
                    this.activeTab = requestedTab;
                }
            }
            if (urlParams.get('open_manual') === '1') {
                this.openManualModal();
                const requestedService = urlParams.get('service');
                if (requestedService) {
                    this.manualForm.room_type = requestedService;
                }
            }
        },

        // Getters for cascading dropdowns
        get filteredLocations() {
            if (!this.manualForm.city_id) return [];
            return this.locations.filter(l => l.city_id == this.manualForm.city_id);
        },
        get filteredRooms() {
            if (!this.manualForm.location_id || !this.manualForm.room_type) return [];

            return this.rooms.filter(r =>
                String(r.location_id) === String(this.manualForm.location_id) &&
                r.type === this.manualForm.room_type
            );
        },

        get pdfUrl() {
            if (!this.currentInvoice) return '#';
            return '{{ route("admin.invoices.pdf", ["invoice" => "__ID__"]) }}'
                .replace('__ID__', this.currentInvoice.id);
        },
        get waUrl() {
            if (!this.currentInvoice) return '#';
            return '{{ route("admin.invoices.whatsapp", ["invoice" => "__ID__"]) }}'
                .replace('__ID__', this.currentInvoice.id);
        },

        resetBundlingFields() {
            this.manualForm.enable_bundling = false;
            this.manualForm.bundling_notaris_service_id = '';
            this.manualForm.bundling_amount = '';
            this.manualForm.bundling_use_notaris_partner = false;
            this.manualForm.bundling_notaris_profile_id = '';
        },
        autoFillRentalPricing() {
            const f = this.manualForm;
            if (!f.room_type || !f.paket || !f.location_id || !Array.isArray(this.servicePrices) || this.servicePrices.length === 0) {
                return;
            }

            const qtyMap = {
                hourly: parseInt(f.jam, 10) || 0,
                daily: parseInt(f.hari, 10) || 0,
                weekly: parseInt(f.minggu, 10) || 0,
                monthly: parseInt(f.bulan, 10) || 0,
                yearly: parseInt(f.tahun, 10) || 0,
            };
            const qty = qtyMap[f.paket] || 0;
            if (qty <= 0) return;

            const typeMap = {
                hourly: ['hour', 'hours'],
                daily: ['day', 'days'],
                weekly: ['week', 'weeks'],
                monthly: ['month', 'months'],
                yearly: ['year', 'years'],
            };
            const targetTypes = typeMap[f.paket] || [];
            const isRenewal = Boolean(f.is_renewal) && f.is_renewal !== 'false' && f.is_renewal !== 0;

            let candidates = this.servicePrices.filter(p => p.room_type === f.room_type);

            if (f.room_type === 'Virtual Office') {
                if (!f.service_category_id) return;
                candidates = candidates.filter(p => String(p.service_category_id) === String(f.service_category_id));
            } else {
                if (['Private Office', 'Meeting Room', 'Event Space', 'Sharing Room'].includes(f.room_type) && !f.room_id) {
                    return;
                }
                if (f.room_id) {
                    const roomExact = candidates.filter(p => String(p.room_id) === String(f.room_id));
                    candidates = roomExact.length > 0 ? roomExact : candidates.filter(p => p.room_id === null || p.room_id === '');
                }
                if (f.room_type === 'Coworking Space' && f.service_category_id) {
                    const catExact = candidates.filter(p => String(p.service_category_id) === String(f.service_category_id));
                    if (catExact.length > 0) candidates = catExact;
                }
            }

            const locExact = candidates.filter(p => String(p.location_id) === String(f.location_id));
            candidates = locExact.length > 0 ? locExact : candidates.filter(p => p.location_id === null || p.location_id === '');
            if (candidates.length === 0) return;

            let matched = candidates.find(p => targetTypes.includes(p.duration_type) && Number(p.duration) === qty)
                || candidates.find(p => targetTypes.includes(p.duration_type));
            let rent = 0;
            let deposit = 0;

            if (matched) {
                const unitDur = Math.max(1, Number(matched.duration) || 1);
                rent = Math.round((Number(matched.base_price) / unitDur) * qty);
                deposit = Number(matched.deposit) || 0;
            } else if (f.paket === 'monthly') {
                const yearRow = candidates.find(p => ['year', 'years'].includes(p.duration_type));
                if (!yearRow) return;
                const totalMonths = Math.max(1, (Number(yearRow.duration) || 1) * 12);
                rent = Math.round((Number(yearRow.base_price) / totalMonths) * qty);
                deposit = Number(yearRow.deposit) || 0;
            } else if (f.paket === 'yearly') {
                const monthRow = candidates.find(p => ['month', 'months'].includes(p.duration_type));
                if (!monthRow) return;
                const unitMonths = Math.max(1, Number(monthRow.duration) || 1);
                rent = Math.round((Number(monthRow.base_price) / unitMonths) * qty * 12);
                deposit = Number(monthRow.deposit) || 0;
            } else {
                return;
            }

            if (rent > 0) {
                this.manualForm.gross_amount = String(rent);
                this.manualForm.deposit = isRenewal ? '0' : String(deposit);
            }
        },
        onBundlingServiceChange() {
            const selected = this.bundlingNotarisServices.find(
                s => String(s.id) === String(this.manualForm.bundling_notaris_service_id)
            );
            if (selected && Number(selected.default_bundling_price) > 0) {
                this.manualForm.bundling_amount = String(selected.default_bundling_price);
            } else {
                this.manualForm.bundling_amount = '';
            }
        },
        get canUseBundling() {
            const isRenewal = Boolean(this.manualForm.is_renewal) && this.manualForm.is_renewal !== 'false' && this.manualForm.is_renewal !== 0;
            if (isRenewal) return false;
            if (this.manualForm.room_type === 'Virtual Office') return true;
            return this.manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(this.manualForm.paket);
        },
        get activeBundlingAmount() {
            if (!this.canUseBundling || !this.manualForm.enable_bundling) return 0;
            return Math.max(0, parseFloat(this.manualForm.bundling_amount) || 0);
        },
        get selectedBundlingServiceName() {
            const svc = this.bundlingNotarisServices.find(
                s => String(s.id) === String(this.manualForm.bundling_notaris_service_id)
            );
            return svc ? svc.name : 'Pendirian Badan Usaha';
        },
        get manualRoomSelectionKey() {
            const form = this.manualForm;
            return JSON.stringify([
                form.location_id, form.room_type, form.room_id, form.booking_date, form.start_time,
                form.paket, form.jam, form.hari, form.minggu, form.bulan, form.tahun,
                form.period_mode, form.custom_end_date, form.is_renewal, form.kind, form.parent_contract_id,
            ]);
        },
        get poSelectedDateRange() {
            if (this.manualForm.room_type !== 'Private Office' || !this.manualForm.booking_date) {
                return null;
            }
            const startStr = String(this.manualForm.booking_date);
            if (this.isPoCustomEndDateMode) {
                if (!this.manualForm.custom_end_date || this.poCustomPeriodBreakdown.error) return null;
                return { start: startStr, end: String(this.manualForm.custom_end_date) };
            }
            const parts = startStr.split('-').map(Number);
            if (parts.length !== 3 || parts.some(isNaN)) return null;
            const [y, m, d] = parts;
            let endUtc = null;
            if (this.manualForm.paket === 'yearly') {
                const years = Math.max(1, parseInt(this.manualForm.tahun, 10) || 1);
                const targetIdx = (y * 12 + (m - 1)) + (years * 12);
                const ty = Math.floor(targetIdx / 12);
                const tm = (targetIdx % 12) + 1;
                const clampedDay = Math.min(d, new Date(Date.UTC(ty, tm, 0)).getUTCDate());
                endUtc = new Date(Date.UTC(ty, tm - 1, clampedDay - 1));
            } else if (this.manualForm.paket === 'monthly') {
                const months = Math.max(1, parseInt(this.manualForm.bulan, 10) || 1);
                const targetIdx = (y * 12 + (m - 1)) + months;
                const ty = Math.floor(targetIdx / 12);
                const tm = (targetIdx % 12) + 1;
                const clampedDay = Math.min(d, new Date(Date.UTC(ty, tm, 0)).getUTCDate());
                endUtc = new Date(Date.UTC(ty, tm - 1, clampedDay - 1));
            } else if (this.manualForm.paket === 'weekly') {
                const weeks = Math.max(1, parseInt(this.manualForm.minggu, 10) || 1);
                endUtc = new Date(Date.UTC(y, m - 1, d + (weeks * 7) - 1));
            } else if (this.manualForm.paket === 'daily') {
                const days = Math.max(1, parseInt(this.manualForm.hari, 10) || 1);
                endUtc = new Date(Date.UTC(y, m - 1, d + days - 1));
            } else if (this.manualForm.paket === 'hourly') {
                return { start: startStr, end: startStr };
            } else {
                return { start: startStr, end: startStr };
            }
            return { start: startStr, end: endUtc.toISOString().split('T')[0] };
        },
        get poRoomOccupiedList() {
            if (this.manualForm.room_type !== 'Private Office' || !this.manualForm.room_id) return [];
            const rid = String(this.manualForm.room_id);
            const isTransfer = Boolean(this.manualForm.is_renewal) && this.manualForm.kind === 'transfer';
            const ignoreContractId = isTransfer && this.manualForm.parent_contract_id ? String(this.manualForm.parent_contract_id) : null;
            return (this.poOccupiedRanges || []).filter(r => {
                if (String(r.room_id) !== rid) return false;
                if (ignoreContractId && r.contract_id && String(r.contract_id) === ignoreContractId) return false;
                return true;
            });
        },
        get poRoomConflicts() {
            const range = this.poSelectedDateRange;
            if (!range) return [];
            return this.poRoomOccupiedList.filter(r => {
                if (!r.start_date || !r.end_date) return r.reason === 'Maintenance';
                return r.start_date <= range.end && r.end_date >= range.start;
            });
        },
        get poRoomUpcomingSchedule() {
            const today = this.todayDate || new Date().toISOString().split('T')[0];
            return this.poRoomOccupiedList.filter(r => !r.end_date || r.end_date >= today);
        },
        formatShortDate(dateString) {
            if (!dateString) return '-';
            const parts = String(dateString).split('-').map(Number);
            if (parts.length !== 3 || parts.some(isNaN)) return dateString;
            return new Date(parts[0], parts[1] - 1, parts[2]).toLocaleDateString('id-ID', {
                day: '2-digit', month: 'short', year: 'numeric'
            });
        },

        get totalDibayar() {
            const total    = parseFloat(this.manualForm.gross_amount) || 0;
            const deposit  = parseFloat(this.manualForm.deposit)      || 0;
            const bundling = this.activeBundlingAmount;
            return Math.max(0, total + deposit + bundling);
        },
        get isDepositExceeded() {
            const total   = parseFloat(this.manualForm.gross_amount) || 0;
            const deposit = parseFloat(this.manualForm.deposit)      || 0;
            return deposit > 0 && total > 0 && deposit > total;
        },

        get canUsePoCustomEndDate() {
            const isRenewal = Boolean(this.manualForm.is_renewal) && this.manualForm.is_renewal !== 'false' && this.manualForm.is_renewal !== 0;
            return this.manualForm.room_type === 'Private Office'
                && ['monthly', 'yearly'].includes(this.manualForm.paket)
                && !isRenewal;
        },
        get canUseVoCustomEndDate() {
            return this.manualForm.room_type === 'Virtual Office'
                && ['monthly', 'yearly'].includes(this.manualForm.paket);
        },
        get isPoCustomEndDateMode() {
            return this.canUsePoCustomEndDate && this.manualForm.period_mode === 'custom_end_date';
        },
        get isVoCustomEndDateMode() {
            return this.canUseVoCustomEndDate && this.manualForm.period_mode === 'custom_end_date';
        },
        get isCustomEndDateMode() {
            return this.isPoCustomEndDateMode || this.isVoCustomEndDateMode;
        },
        get customEndDateStart() {
            if (this.manualForm.room_type === 'Virtual Office') {
                return this.manualForm.contract_date || this.manualForm.booking_date || '';
            }
            return this.manualForm.booking_date || '';
        },
        get poCustomMaxEndDate() {
            if (!this.customEndDateStart) return '';
            const parts = String(this.customEndDateStart).split('-').map(Number);
            if (parts.length !== 3 || parts.some(isNaN)) return '';
            const [sy, sm, sd] = parts;
            const maxMonths = {{ (int) config('private_office.max_months', 60) }};
            const targetIdx = (sy * 12 + (sm - 1)) + maxMonths;
            const ty = Math.floor(targetIdx / 12);
            const tm = (targetIdx % 12) + 1;
            const daysInTarget = new Date(Date.UTC(ty, tm, 0)).getUTCDate();
            const clampedDay = Math.min(sd, daysInTarget);
            const maxEnd = new Date(Date.UTC(ty, tm - 1, clampedDay - 1));
            return maxEnd.toISOString().split('T')[0];
        },
        get poCustomPeriodBreakdown() {
            if (!this.isCustomEndDateMode || !this.customEndDateStart || !this.manualForm.custom_end_date) {
                return { valid: false, error: null, months: 0, days: 0, text: '' };
            }
            const startStr = String(this.customEndDateStart);
            const endStr = String(this.manualForm.custom_end_date);
            if (endStr < startStr) {
                return { valid: false, error: 'Tanggal berakhir harus sama dengan atau setelah tanggal mulai.', months: 0, days: 0, text: '' };
            }
            const maxEnd = this.poCustomMaxEndDate;
            const serviceLabel = this.manualForm.room_type === 'Virtual Office' ? 'VO' : 'PO';
            if (maxEnd && endStr > maxEnd) {
                return { valid: false, error: `Maksimal tanggal berakhir ${serviceLabel} adalah {{ (int) config("private_office.max_months", 60) }} bulan dari tanggal mulai.`, months: 0, days: 0, text: '' };
            }
            const [sy, sm, sd] = startStr.split('-').map(Number);
            const [ey, em, ed] = endStr.split('-').map(Number);
            const ex = new Date(Date.UTC(ey, em - 1, ed + 1));
            const exY = ex.getUTCFullYear();
            const exM = ex.getUTCMonth() + 1;
            const exD = ex.getUTCDate();
            let months = (exY - sy) * 12 + (exM - sm);
            let days = exD - sd;
            if (days < 0) {
                months -= 1;
                const prevMonthDays = new Date(Date.UTC(exY, exM - 1, 0)).getUTCDate();
                days += prevMonthDays;
                if (days < 0) {
                    days = Math.round((ex.getTime() - Date.UTC(sy, sm - 1, sd)) / 86400000);
                    months = 0;
                }
            }
            const parts = [];
            if (months > 0) parts.push(`${months} bulan`);
            if (days > 0 || months <= 0) parts.push(`${Math.max(1, days)} hari`);
            return { valid: true, error: null, months, days, text: parts.join(' ') };
        },
        syncCustomInstallmentRule() {
            if (!this.isPoCustomEndDateMode) return;
            const info = this.poCustomPeriodBreakdown;
            if (this.manualForm.paket !== 'yearly' || (info.valid && info.months < 2)) {
                this.manualForm.installment_count = 1;
            }
        },

        get hasInstallments() {
            return this.manualForm.room_type === 'Private Office' &&
                   this.manualForm.paket === 'yearly' &&
                   (parseInt(this.manualForm.installment_count) || 1) > 1;
        },
        get installmentCount() {
            return Math.max(1, parseInt(this.manualForm.installment_count) || 1);
        },
        get installmentDurationMonths() {
            if (this.isPoCustomEndDateMode) {
                return Math.max(1, this.poCustomPeriodBreakdown.months || 1);
            }
            return (parseInt(this.manualForm.tahun) || 1) * 12;
        },
        get installmentIntervalMonths() {
            const months = this.installmentDurationMonths;
            const count = this.installmentCount;
            if (count <= 1) return months;
            const interval = months / count;
            return Number.isInteger(interval) ? interval : Math.round(interval * 10) / 10;
        },
        get installmentIntervalLabel() {
            const interval = this.installmentIntervalMonths;
            if (interval === 1) return 'Setiap 1 Bulan (Bulanan)';
            if (interval === 3) return 'Setiap 3 Bulan (Triwulan)';
            if (interval === 6) return 'Setiap 6 Bulan (Semester)';
            if (interval === 12) return 'Setiap 12 Bulan (Tahunan)';
            return `Setiap ${interval} Bulan Sekali`;
        },
        get installmentFrequencyText() {
            const interval = this.installmentIntervalMonths;
            if (interval === 1) return 'setiap 1 bulan (bulanan)';
            if (interval === 3) return 'setiap 3 bulan (triwulan)';
            if (interval === 6) return 'setiap 6 bulan (semester)';
            if (interval === 12) return 'setiap 12 bulan (tahunan)';
            return `setiap ${interval} bulan sekali`;
        },
        get installmentRentPerTerm() {
            const totalRent = parseFloat(this.manualForm.gross_amount) || 0;
            const count = this.installmentCount;
            return count > 0 ? Math.floor(totalRent / count) : 0;
        },
        get firstInstallmentTotal() {
            const rentPerTerm = this.installmentRentPerTerm;
            const deposit     = parseFloat(this.manualForm.deposit) || 0;
            const bundling    = this.activeBundlingAmount;
            return rentPerTerm + deposit + bundling;
        },
        get subsequentInstallmentAmount() {
            return this.installmentRentPerTerm;
        },

        async openDetailModal(invoiceId) {
            this.currentInvoice  = null;
            this.error           = null;
            this.loadingDetail   = true;
            this.showDetailModal = true;
            this.showRequestForm = false;
            this.showRejectForm  = false;

            try {
                const response = await fetch(`/admin/invoices/${invoiceId}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!response.ok) throw new Error('Network response was not ok');
                const result = await response.json();
                if (result.success) {
                    this.currentInvoice = result.data;
                    this.detailRepresentativePosition = result.data?.transaction?.representative_position || '';
                    this.resetDetailAddonForm(result.data?.bundling_panel);
                } else {
                    this.error = result.message || 'Gagal mengambil data invoice';
                }
            } catch (error) {
                this.error = 'Terjadi kesalahan saat mengambil data';
                console.error('Error:', error);
            } finally {
                this.loadingDetail = false;
            }
        },

        async saveDetailRepresentativePosition() {
            if (!this.currentInvoice?.representative_position_url || this.savingDetailPosition) return;
            this.savingDetailPosition = true;
            this.error = null;
            try {
                const response = await fetch(this.currentInvoice.representative_position_url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        representative_position: this.detailRepresentativePosition,
                    }),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Gagal memperbarui jabatan penanggung jawab.');
                }
                this.successMessage = result.message || 'Jabatan penanggung jawab berhasil diperbarui.';
                setTimeout(() => { this.successMessage = null; }, 3500);
                await this.openDetailModal(this.currentInvoice.id);
            } catch (e) {
                this.error = e.message || 'Terjadi kesalahan saat menyimpan jabatan.';
            } finally {
                this.savingDetailPosition = false;
            }
        },

        resetDetailAddonForm(panel) {
            this.showAddonPanelForm = false;
            const canUpdatePending = Boolean(panel?.can_update_pending);
            const current = panel?.current || null;
            this.addonForm = {
                mode: canUpdatePending ? 'update_pending' : 'addon_separate',
                bundling_notaris_service_id: (canUpdatePending && current?.service_id) ? String(current.service_id) : '',
                bundling_amount: (canUpdatePending && current?.amount) ? String(current.amount) : '',
                bundling_use_notaris_partner: (canUpdatePending && current) ? Boolean(current.use_notaris_partner) : false,
                bundling_notaris_profile_id: (canUpdatePending && current?.notaris_profile_id) ? String(current.notaris_profile_id) : '',
                notes: ''
            };
        },

        switchDetailAddonMode(mode) {
            this.addonForm.mode = mode;
            const current = this.currentInvoice?.bundling_panel?.current || null;
            if (mode === 'update_pending' && current) {
                this.addonForm.bundling_notaris_service_id = current.service_id ? String(current.service_id) : '';
                this.addonForm.bundling_amount = current.amount ? String(current.amount) : '';
                this.addonForm.bundling_use_notaris_partner = Boolean(current.use_notaris_partner);
                this.addonForm.bundling_notaris_profile_id = current.notaris_profile_id ? String(current.notaris_profile_id) : '';
            } else if (mode === 'addon_separate') {
                this.addonForm.bundling_notaris_service_id = '';
                this.addonForm.bundling_amount = '';
                this.addonForm.bundling_use_notaris_partner = false;
                this.addonForm.bundling_notaris_profile_id = '';
            }
        },

        onDetailAddonServiceChange() {
            const selected = this.bundlingNotarisServices.find(
                s => String(s.id) === String(this.addonForm.bundling_notaris_service_id)
            );
            if (selected) {
                this.addonForm.bundling_amount = String(selected.default_bundling_price || selected.base_price || 0);
            }
        },

        async submitDetailAddon(action = 'save') {
            const panel = this.currentInvoice?.bundling_panel;
            if (!panel || this.savingDetailAddon) return;

            const isPendingUpdate = this.addonForm.mode === 'update_pending' && panel.can_update_pending;
            const url = isPendingUpdate ? panel.update_url : panel.addon_url;
            const method = isPendingUpdate ? 'PATCH' : 'POST';
            if (!url) return;

            const payload = action === 'remove'
                ? { action: 'remove' }
                : {
                    action: 'save',
                    bundling_notaris_service_id: this.addonForm.bundling_notaris_service_id,
                    bundling_amount: this.addonForm.bundling_amount,
                    bundling_use_notaris_partner: this.addonForm.bundling_use_notaris_partner ? 1 : 0,
                    bundling_notaris_profile_id: this.addonForm.bundling_use_notaris_partner ? (this.addonForm.bundling_notaris_profile_id || null) : null,
                    notes: this.addonForm.notes || null,
                };

            this.savingDetailAddon = true;
            this.error = null;
            try {
                const response = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(firstErr || result.message || 'Gagal memproses bundling / add-on legalitas.');
                }

                this.successMessage = result.message || 'Berhasil menyimpan add-on legalitas.';
                if (typeof window.showToast === 'function') {
                    window.showToast(this.successMessage, 'success');
                }
                setTimeout(() => { this.successMessage = null; }, 4500);
                await this.openDetailModal(this.currentInvoice.id);
            } catch (e) {
                this.error = e.message || 'Terjadi kesalahan saat memproses bundling legalitas.';
                if (typeof window.showToast === 'function') {
                    window.showToast(this.error, 'error');
                }
            } finally {
                this.savingDetailAddon = false;
            }
        },

        openContractModal(item) {
            if (typeof item === 'object') {
                const rawCompany = (item.company_name || '').trim().toUpperCase();
                let detectedEntity = item.entity_type || (item.transaction && item.transaction.entity_type) || '';
                if (!detectedEntity) {
                    if (rawCompany.includes('PERORANGAN') || rawCompany.includes('PERSEORANGAN')) detectedEntity = 'pt_perorangan';
                    else if (rawCompany.startsWith('PT ') || rawCompany.startsWith('PT.') || rawCompany.includes('(PT)')) detectedEntity = 'pt';
                    else if (rawCompany.startsWith('CV ') || rawCompany.startsWith('CV.') || rawCompany.includes('(CV)')) detectedEntity = 'cv';
                    else if (rawCompany.includes('KOPERASI')) detectedEntity = 'koperasi';
                    else if (rawCompany.includes('PERSEKUTUAN PERDATA')) detectedEntity = 'persekutuan_perdata';
                    else if (rawCompany.startsWith('FIRMA') || rawCompany.startsWith('FA.') || rawCompany.startsWith('FA ')) detectedEntity = 'firma';
                }

                this.contractTransactionId = item.transaction_id || item.id;
                this.contractDate = item.contract_date || new Date().toISOString().split('T')[0];
                this.contractForm = {
                    transaction_id: this.contractTransactionId,
                    contract_id: item.contract_id || null,
                    contract_date: this.contractDate,
                    company_name: item.company_name || '',
                    entity_type: detectedEntity,
                    nama_lengkap: item.nama_lengkap || '',
                    nik: item.nik || '',
                    identity_type: item.identity_type || 'ktp',
                    npwp: item.npwp || '',
                    business_field: item.business_field || '',
                    is_renewal: !!item.is_renewal,
                    parent_contract_id: item.parent_contract_id || null,
                    parent_contract_number: item.parent_contract_number || '',
                    deposit: item.deposit !== undefined ? item.deposit : 0,
                    has_pending_master_draft: !!item.has_pending_master_draft,
                    pending_master_order_id: item.pending_master_order_id || '',
                };
            } else {
                this.contractTransactionId = item;
                this.contractDate = new Date().toISOString().split('T')[0];
                this.contractForm.transaction_id = item;
                this.contractForm.contract_date = this.contractDate;
                this.contractForm.entity_type = '';
            }
            this.showParentSelector = false;
            this.parentSearchQuery = '';
            this.parentSearchResults = [];
            this.isSearchingParent = false;
            this.showContractModal = true;
        },
        
        closeContractModal() {
            this.showContractModal = false;
            setTimeout(() => {
                this.contractTransactionId = null;
                this.contractDate = '';
                this.contractForm = {
                    transaction_id: null,
                    contract_id: null,
                    contract_date: '',
                    company_name: '',
                    entity_type: '',
                    nama_lengkap: '',
                    nik: '',
                    identity_type: 'ktp',
                    npwp: '',
                    business_field: '',
                    is_renewal: false,
                    parent_contract_id: null,
                    parent_contract_number: '',
                    deposit: 0,
                    has_pending_master_draft: false,
                    pending_master_order_id: '',
                };
                this.showParentSelector = false;
                this.parentSearchQuery = '';
                this.parentSearchResults = [];
                this.isSearchingParent = false;
            }, 300);
        },
        
        openProofModal(imageUrl, fromDetail = false) {
            if (fromDetail) {
                this.showDetailModal = false;
                this.openedProofFromDetail = true;
                this.proofImgUrl = imageUrl;
                setTimeout(() => {
                    this.showProofModal = true;
                }, 300);
            } else {
                this.openedProofFromDetail = false;
                this.proofImgUrl = imageUrl;
                this.showProofModal = true;
            }
        },

        closeProofModal() {
            this.showProofModal = false;
            this.proofImgUrl = '';
            if (this.openedProofFromDetail) {
                setTimeout(() => {
                    this.showDetailModal = true;
                    this.openedProofFromDetail = false;
                }, 300);
            }
        },

        triggerApprove(invoiceId, invoiceNumber, fromDetail = false) {
            this.confirmInvoiceId = invoiceId;
            this.confirmInvoiceNumber = invoiceNumber;
            this.openedConfirmFromDetail = fromDetail;
            if (fromDetail) {
                this.showDetailModal = false;
                setTimeout(() => {
                    this.showApproveConfirmModal = true;
                }, 300);
            } else {
                this.showApproveConfirmModal = true;
            }
        },

        closeApproveConfirmModal() {
            this.showApproveConfirmModal = false;
            if (this.openedConfirmFromDetail) {
                setTimeout(() => {
                    this.showDetailModal = true;
                    this.openedConfirmFromDetail = false;
                }, 300);
            }
        },

        triggerReject(invoiceId, invoiceNumber, fromDetail = false) {
            this.confirmInvoiceId = invoiceId;
            this.confirmInvoiceNumber = invoiceNumber;
            this.rejectionReason = '';
            this.openedConfirmFromDetail = fromDetail;
            if (fromDetail) {
                this.showDetailModal = false;
                setTimeout(() => {
                    this.showRejectConfirmModal = true;
                }, 300);
            } else {
                this.showRejectConfirmModal = true;
            }
        },

        closeRejectConfirmModal() {
            this.showRejectConfirmModal = false;
            if (this.openedConfirmFromDetail) {
                setTimeout(() => {
                    this.showDetailModal = true;
                    this.openedConfirmFromDetail = false;
                }, 300);
            }
        },
        
        async searchParentForModal() {
            if (this.parentSearchQuery.length < 2) {
                this.parentSearchResults = [];
                return;
            }
            this.isSearchingParent = true;
            try {
                const res = await fetch(`/admin/contracts/search-parent?q=${encodeURIComponent(this.parentSearchQuery)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                if (json.success) {
                    this.parentSearchResults = json.data || [];
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.isSearchingParent = false;
            }
        },

        selectParentForModal(item) {
            this.contractForm.parent_contract_id = item.id;
            this.contractForm.parent_contract_number = item.contract_number;
            this.contractForm.is_renewal = true;
            this.parentSearchResults = [];
            this.parentSearchQuery = '';
            this.showParentSelector = false;
        },

        clearParentForModal() {
            this.contractForm.parent_contract_id = null;
            this.contractForm.parent_contract_number = '';
            this.parentSearchResults = [];
            this.parentSearchQuery = '';
        },

        generateContract() {
            const date = this.contractForm.contract_date || this.contractDate;
            if(!date) {
                alert('Tanggal kontrak wajib diisi');
                return;
            }

            // Guard jika kontrak perpanjangan belum ditautkan ke induk
            if (this.contractForm.is_renewal && !this.contractForm.parent_contract_id && !this.contractForm.parent_contract_number) {
                if (this.contractForm.has_pending_master_draft) {
                    const confirmGen = confirm(
                        "PERINGATAN:\nPelanggan ini memiliki draf Kontrak Baru (" + this.contractForm.pending_master_order_id + ") yang BELUM di-generate!\n\n" +
                        "Disarankan untuk men-generate Kontrak Baru terlebih dahulu agar nomor kontrak induknya terbit dan sah.\n\n" +
                        "Apakah Anda tetap ingin men-generate kontrak perpanjangan ini sekarang tanpa nomor induk?"
                    );
                    if (!confirmGen) return;
                } else {
                    const confirmGen = confirm(
                        "PERHATIAN:\nKontrak ini berstatus Perpanjangan tetapi belum memiliki Nomor Kontrak Induk.\n" +
                        "Klausul uang jaminan di dokumen PDF akan mencantumkan rujukan kosong (-).\n\n" +
                        "Apakah Anda yakin ingin melanjutkan cetak kontrak tanpa rujukan induk?"
                    );
                    if (!confirmGen) return;
                }
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/admin/contracts/virtual-office/${this.contractTransactionId}/pdf`;
            form.target = '_blank';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            if (csrfToken) {
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken;
                form.appendChild(csrfInput);
            }

            for (const [key, value] of Object.entries(this.contractForm)) {
                if (value !== null && value !== undefined) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = value;
                    form.appendChild(input);
                }
            }

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);

            this.closeContractModal();
        },

        openManualModal() {
            this.resetManualForm();
            this.errors          = {};
            this.error           = null;
            this.successMessage  = null;
            this.showManualModal = true;
        },

        resetManualForm() {
            this.manualForm = {
                nama_lengkap: '', entity_type: '', company_core_name: '', company_name: '', business_field: '',
                company_address: '', representative_position: '',
                phone: '', email: '', nik: '', identity_type: 'ktp', npwp: '',
                city_id: '', location_id: '', room_id: '', room_type: '',
                booking_date: '', start_time: '',
                jumlah_orang: '',
                paket: '', jam: '', hari: '', minggu: '', bulan: '', tahun: '',
                period_mode: 'duration', custom_end_date: '',
                service_category_id: '', coffee_break: '', status_pkp: '',
                contract_date: '', installment_count: 1,
                lunch_option_id: '', lunch_quantity: '',
                gross_amount: '', deposit: '0', status: 'pending', notes: '',
                enable_bundling: false,
                bundling_notaris_service_id: '',
                bundling_amount: '',
                bundling_use_notaris_partner: false,
                bundling_notaris_profile_id: '',
                is_renewal: false,
                kind: 'renewal',
                parent_contract_id: null,
                parent_contract_number_ref: '',
                parent_contract_display: '',
                linking_notes: ''
            };
            this.parseStatus          = null;
            this.parsingPdf           = false;
            this.duplicateContract    = null;
            this.allowDuplicateSubmit = false;
            this.parentSearchQuery    = '';
            this.parentSearchResults  = [];
        },

        async uploadAndParsePdf(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (file.type !== 'application/pdf') {
                this.parseStatus = {
                    type: 'error',
                    title: 'Format Salah',
                    message: 'File yang diunggah harus berformat PDF.'
                };
                return;
            }

            if (file.size > 15 * 1024 * 1024) {
                this.parseStatus = {
                    type: 'error',
                    title: 'Ukuran Terlalu Besar',
                    message: 'Ukuran file PDF maksimal 15MB.'
                };
                return;
            }

            this.parsingPdf           = true;
            this.parseStatus          = null;
            this.duplicateContract    = null;
            this.allowDuplicateSubmit = false;

            try {
                const formData = new FormData();
                formData.append('pdf_file', file);

                const response = await fetch('{{ route("admin.contracts.parse-pdf") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.success && result.data) {
                    const d = result.data;
                    this.isAutoFilling = true;
                    this.duplicateContract = result.duplicate || null;
                    this.allowDuplicateSubmit = false;

                    // Set tipe ruangan & format layanan VO
                    this.manualForm.room_type = 'Virtual Office';
                    this.manualForm.paket     = 'monthly';

                    if (d.nama_lengkap) this.manualForm.nama_lengkap = d.nama_lengkap;
                    if (d.entity_type)  this.manualForm.entity_type  = d.entity_type;
                    if (d.company_name) {
                        this.manualForm.company_name = d.company_name;
                        this.manualForm.company_core_name = d.company_name.replace(/^(PT|CV|Fa|PT\s+Perorangan)\.?\s+/i, '').trim();
                    }
                    if (d.nik)           this.manualForm.nik           = d.nik;
                    if (d.bulan)         this.manualForm.bulan         = d.bulan;
                    if (d.contract_date) this.manualForm.contract_date = d.contract_date;
                    if (d.start_date)    this.manualForm.booking_date  = d.start_date;
                    else if (d.contract_date) this.manualForm.booking_date = d.contract_date;

                    if (d.gross_amount)  this.manualForm.gross_amount  = d.gross_amount;
                    if (d.deposit !== undefined && d.deposit !== null) {
                        this.manualForm.deposit = d.deposit;
                    }

                    // Paket VO (service_category_id)
                    // Hanya pilih otomatis jika nama paket terdeteksi di dokumen. Jika tidak ada, biarkan kosong agar admin memilih manual.
                    if (d.service_category_id) {
                        this.manualForm.service_category_id = d.service_category_id;
                    } else {
                        this.manualForm.service_category_id = '';
                    }

                    // Status PKP
                    if (d.status_pkp) {
                        this.manualForm.status_pkp = d.status_pkp;
                    } else {
                        this.manualForm.status_pkp = 'Non PKP';
                    }

                    // Set Kota & Lokasi (dengan $nextTick agar opsi lokasi render sebelum value terpilih)
                    if (d.city_id) this.manualForm.city_id = d.city_id;
                    await this.$nextTick();
                    if (d.location_id) this.manualForm.location_id = d.location_id;

                    // Renewal handling
                    this.manualForm.is_renewal = !!d.is_renewal;
                    if (this.manualForm.is_renewal) {
                        this.manualForm.deposit = '0';
                    }

                    this.isAutoFilling = false;

                    if (result.matched_parent) {
                        const mp = result.matched_parent;
                        this.manualForm.parent_contract_id         = mp.id;
                        this.manualForm.parent_contract_number_ref = mp.contract_number;
                        this.manualForm.parent_contract_display     = `${mp.contract_number} (${mp.company_name || mp.nama_lengkap})`;

                        let matchMsg = 'Kontrak induk berhasil dicocokkan otomatis ';
                        if (result.match_status === 'matched_by_parent_ref') matchMsg += 'berdasarkan nomor kontrak induk pada dokumen.';
                        else if (result.match_status === 'matched_by_nik') matchMsg += 'berdasarkan NIK Direktur.';
                        else if (result.match_status === 'matched_by_company') matchMsg += 'berdasarkan kesamaan nama perusahaan.';

                        this.parseStatus = {
                            type: 'success',
                            title: 'Ekstraksi Berhasil (Perpanjangan Terhubung)',
                            message: `PDF terbaca sebagai Perpanjangan VO. ${matchMsg} (${mp.contract_number})`
                        };
                    } else if (d.is_renewal) {
                        this.manualForm.parent_contract_id         = null;
                        this.manualForm.parent_contract_number_ref = d.parent_contract_number_ref || '';
                        this.manualForm.parent_contract_display     = '';

                        this.parseStatus = {
                            type: 'warning',
                            title: 'Perpanjangan Terdeteksi (Induk Belum Terhubung)',
                            message: 'Dokumen terdeteksi sebagai Perpanjangan, namun Kontrak Induk belum ditemukan di sistem. Anda dapat mencari kontrak induk manual di bawah atau menyimpannya untuk ditautkan nanti (akan disorot kuning di tabel kontrak).'
                        };
                    } else {
                        this.manualForm.parent_contract_id         = null;
                        this.manualForm.parent_contract_number_ref = '';
                        this.manualForm.parent_contract_display     = '';

                        this.parseStatus = {
                            type: 'success',
                            title: 'Ekstraksi Berhasil (Kontrak Baru)',
                            message: `Semua data kontrak baru (${d.company_name || d.nama_lengkap}) berhasil dimasukkan ke dalam formulir.`
                        };
                    }

                } else {
                    this.parseStatus = {
                        type: 'error',
                        title: 'Gagal Membaca PDF',
                        message: result.message || 'Format teks PDF tidak dapat dikenali.'
                    };
                }
            } catch (err) {
                console.error('Error parsing PDF:', err);
                this.parseStatus = {
                    type: 'error',
                    title: 'Kesalahan Sistem',
                    message: 'Terjadi kesalahan saat memproses file PDF.'
                };
            } finally {
                this.parsingPdf = false;
                event.target.value = '';
            }
        },

        async searchParentsForInvoice() {
            if (this.parentSearchQuery.length < 2) {
                this.parentSearchResults = [];
                return;
            }

            this.isSearchingParent = true;
            try {
                const contractType = this.manualForm.room_type || '';
                const res = await fetch(`/admin/contracts/search-parent?q=${encodeURIComponent(this.parentSearchQuery)}&type=${encodeURIComponent(contractType)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                if (json.success) {
                    this.parentSearchResults = json.data || [];
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.isSearchingParent = false;
            }
        },

        async selectParentForInvoice(item) {
            this.manualForm.parent_contract_id         = item.id;
            this.manualForm.parent_contract_number_ref = item.contract_number;
            this.manualForm.parent_contract_display     = `${item.contract_number} (${item.company_name || item.nama_lengkap})`;
            this.parentSearchResults                   = [];
            this.parentSearchQuery                     = '';
            this.manualForm.deposit                    = '0';

            if (this.manualForm.room_type === 'Private Office') {
                this.isAutoFilling = true;
                if (!this.manualForm.nama_lengkap && item.nama_lengkap && item.nama_lengkap !== '-') this.manualForm.nama_lengkap = item.nama_lengkap;
                if (!this.manualForm.email && item.email) this.manualForm.email = item.email;
                if (!this.manualForm.phone && item.phone) this.manualForm.phone = item.phone;
                if (!this.manualForm.entity_type && item.entity_type) this.manualForm.entity_type = item.entity_type;
                if (!this.manualForm.company_name && item.company_name && item.company_name !== '-') {
                    this.manualForm.company_name = item.company_name;
                    this.manualForm.company_core_name = item.company_name.replace(/^(PT|CV|Fa|PT\s+Perorangan)\.?\s+/i, '').trim();
                }
                if (!this.manualForm.business_field && item.business_field) this.manualForm.business_field = item.business_field;
                if (!this.manualForm.company_address && item.company_address) this.manualForm.company_address = item.company_address;
                if (!this.manualForm.representative_position && item.representative_position) this.manualForm.representative_position = item.representative_position;
                if (!this.manualForm.nik && item.nik && item.nik !== '-') this.manualForm.nik = item.nik;
                if (!this.manualForm.npwp && item.npwp) this.manualForm.npwp = item.npwp;
                if (item.next_start_date_iso && this.manualForm.kind !== 'transfer') {
                    this.manualForm.booking_date = item.next_start_date_iso;
                }
                if (item.city_id) this.manualForm.city_id = item.city_id;
                await this.$nextTick();
                if (item.location_id) this.manualForm.location_id = item.location_id;
                await this.$nextTick();
                if (item.room_id && this.manualForm.kind !== 'transfer') this.manualForm.room_id = item.room_id;
                this.isAutoFilling = false;
            }
        },

        clearParentForInvoice() {
            this.manualForm.parent_contract_id         = null;
            this.manualForm.parent_contract_number_ref = '';
            this.manualForm.parent_contract_display     = '';
            this.parentSearchQuery                     = '';
            this.parentSearchResults                   = [];
        },

        async submitManualForm() {
            if (this.isDepositExceeded) {
                this.error = 'Deposit tidak boleh melebihi total sewa';
                return;
            }
            if (this.canUseBundling && this.manualForm.enable_bundling) {
                if (!this.manualForm.bundling_notaris_service_id) {
                    this.error = 'Silakan pilih paket bundling pendirian badan usaha.';
                    return;
                }
                if (this.activeBundlingAmount <= 0) {
                    this.error = 'Nominal biaya bundling pendirian harus lebih dari Rp 0.';
                    return;
                }
            }
            if (this.isCustomEndDateMode) {
                if (!this.manualForm.custom_end_date) {
                    this.error = 'Tanggal berakhir wajib diisi untuk mode Custom Tanggal Berakhir.';
                    return;
                }
                if (this.poCustomPeriodBreakdown.error) {
                    this.error = this.poCustomPeriodBreakdown.error;
                    return;
                }
            }

            if (this.duplicateContract && !this.allowDuplicateSubmit) {
                const ref = (this.duplicateContract.contract_number && this.duplicateContract.contract_number !== '-') 
                    ? this.duplicateContract.contract_number 
                    : this.duplicateContract.invoice_number;
                this.error = `Peringatan Duplikat: Dokumen terdeteksi sudah terdaftar (${ref}). Silakan centang "Saya mengerti, tetap buat invoice duplikat" pada kotak peringatan jika Anda ingin melanjutkan.`;
                return;
            }

            this.loading        = true;
            this.errors         = {};
            this.error          = null;
            this.successMessage = null;

            try {
                const submittedRoomSelection = this.manualRoomSelectionKey;
                const formData = new FormData();
                const bundlingActive = this.canUseBundling && Boolean(this.manualForm.enable_bundling);
                Object.keys(this.manualForm).forEach(key => {
                    if (key === 'is_renewal') {
                        formData.append(key, (this.manualForm.is_renewal === true || this.manualForm.is_renewal === 'true' || this.manualForm.is_renewal === 1 || this.manualForm.is_renewal === '1') ? '1' : '0');
                    } else if (key === 'enable_bundling') {
                        formData.append(key, bundlingActive ? '1' : '0');
                    } else if (key === 'bundling_use_notaris_partner') {
                        formData.append(key, (bundlingActive && Boolean(this.manualForm.bundling_use_notaris_partner)) ? '1' : '0');
                    } else if (['bundling_notaris_service_id', 'bundling_amount', 'bundling_notaris_profile_id'].includes(key)) {
                        formData.append(key, bundlingActive ? (this.manualForm[key] ?? '') : '');
                    } else {
                        formData.append(key, this.manualForm[key] ?? '');
                    }
                });
                if (this.allowDuplicateSubmit) {
                    formData.append('allow_duplicate', '1');
                }

                const response = await fetch('{{ route("admin.invoices.store-manual") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    this.successMessage  = result.message;
                    this.showManualModal = false;
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    if (result.duplicate) {
                        this.duplicateContract = result.duplicate;
                    }
                    if (result.errors) {
                        this.errors = { ...result.errors };
                        if (this.errors.room_id && submittedRoomSelection !== this.manualRoomSelectionKey) {
                            delete this.errors.room_id;
                            if (Object.keys(this.errors).length === 0) return;
                        }
                        const firstKey = Object.keys(this.errors)[0];
                        if (firstKey && this.errors[firstKey]?.[0]) {
                            this.error = this.errors[firstKey][0];
                        } else {
                            this.error = result.message || 'Validasi gagal';
                        }
                    } else {
                        this.error = result.message || 'Gagal menyimpan invoice';
                    }
                }
            } catch (error) {
                this.error = 'Terjadi kesalahan saat menyimpan data';
                console.error('Error:', error);
            } finally {
                this.loading = false;
            }
        },

        formatCurrency(value) {
            if (!value && value !== 0) return 'Rp 0';
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        },
        formatDate(dateString) {
            if (!dateString) return '-';
            return new Date(dateString).toLocaleDateString('id-ID', {
                day: 'numeric', month: 'long', year: 'numeric'
            });
        }
    }));
});
</script>
@endpush
