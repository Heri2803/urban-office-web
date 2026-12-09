@extends('layouts.admin')
@section('title', 'Manajemen Kontrak')

@section('content')
<div class="space-y-6" x-data="contractManager()">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Manajemen Kontrak</h1>
            <p class="text-gray-500 text-xs sm:text-sm mt-0.5">Kelola pembuatan dan pengunduhan draft Kontrak untuk layanan office</p>
        </div>

        {{-- Mini Stat Badges (Kecil, Ramping, & Tidak Mengganggu Pemandangan) --}}
        @if(isset($contractStats))
        <div x-show="activeTab === 'vo'" class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            {{-- Kontrak Baru Menunggu --}}
            <a href="#section-draft"
               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition shadow-xs"
               title="Draf Kontrak Baru menunggu generate">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>Baru: <strong>{{ $contractStats['draft_new'] ?? 0 }}</strong></span>
            </a>

            {{-- Perpanjangan Tertaut --}}
            <a href="#section-draft"
               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 transition shadow-xs"
               title="Draf Perpanjangan tertaut induk siap generate">
                <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                <span>Perpanjangan: <strong>{{ $contractStats['draft_renewal_linked'] ?? 0 }}</strong></span>
            </a>

            {{-- Perpanjangan Belum Tertaut (Kuning - Selalu Tampil) --}}
            <a href="#section-draft"
               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 transition shadow-xs {{ ($contractStats['draft_renewal_unlinked'] ?? 0) > 0 ? 'ring-1 ring-amber-400 font-bold' : '' }}"
               title="Draf perpanjangan belum tertaut kontrak induk (klik untuk lihat antrean)">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                <span>Belum Tertaut: <strong>{{ $contractStats['draft_renewal_unlinked'] ?? 0 }}</strong></span>
            </a>

            {{-- Kontrak Aktif --}}
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-50 text-gray-600 border border-gray-200 shadow-xs"
                 title="Total kontrak aktif & terarsip">
                <i class="fas fa-file-contract text-gray-400 text-[10px]"></i>
                <span>Aktif: <strong>{{ $contractStats['total_active'] ?? 0 }}</strong></span>
            </div>
        </div>
        <div x-show="activeTab === 'po'" x-cloak class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-50 text-gray-700 border border-gray-200">Total: <strong>{{ $poStats['total'] ?? 0 }}</strong></span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Draft: <strong>{{ $poStats['draft'] ?? 0 }}</strong></span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-yellow-50 text-yellow-800 border border-yellow-200">Menunggu Pembayaran: <strong>{{ $poStats['pending_payment'] ?? 0 }}</strong></span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif: <strong>{{ $poStats['active'] ?? 0 }}</strong></span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-orange-50 text-orange-700 border border-orange-200">Akan Berakhir (≤30h): <strong>{{ $poStats['expiring_soon'] ?? 0 }}</strong></span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">Conflict: <strong>{{ $poStats['conflict'] ?? 0 }}</strong></span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200">Terminated: <strong>{{ $poStats['terminated'] ?? 0 }}</strong></span>
        </div>
        @endif
    </div>

    {{-- Flash Notifications (Success & Error / Validation) --}}
    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs sm:text-sm flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-2.5">
            <i class="fas fa-check-circle text-emerald-600 text-base"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button type="button" @click="$el.closest('div').remove()" class="text-emerald-500 hover:text-emerald-700 text-sm">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

    @if(session('error') || $errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm flex items-start justify-between shadow-xs">
        <div class="flex items-start gap-2.5">
            <i class="fas fa-exclamation-circle text-rose-600 text-base mt-0.5 shrink-0"></i>
            <div class="space-y-1">
                @if(session('error'))
                    <p class="font-semibold">{{ session('error') }}</p>
                @endif
                @if($errors->any())
                    <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <button type="button" @click="$el.closest('div').remove()" class="text-rose-400 hover:text-rose-600 text-sm">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

    {{-- Slim Contextual Highlight Line (Hanya muncul saat ada draf perpanjangan belum tertaut di tab VO) --}}
    @if(isset($contractStats) && ($contractStats['draft_renewal_unlinked'] ?? 0) > 0)
    <div x-data="{ showNotice: true }" x-show="showNotice && activeTab === 'vo'" x-transition class="flex items-center justify-between px-3 py-1.5 bg-amber-50/90 border border-amber-200 rounded-lg text-xs text-amber-800">
        <div class="flex items-center gap-2">
            <i class="fas fa-info-circle text-amber-600 text-xs shrink-0"></i>
            <span class="text-[11px] sm:text-xs">
                @if($contractStats['has_pending_master_warning'] ?? false)
                    <strong>Perhatian Alur:</strong> Ada draf perpanjangan yang kontrak barunya belum digenerate. Harap generate <strong>Kontrak Baru (🟢)</strong> terlebih dahulu agar nomor induk terbit dan otomatis tertaut.
                @else
                    <strong>Info Draf:</strong> Terdapat <strong>{{ $contractStats['draft_renewal_unlinked'] }} draf perpanjangan</strong> belum tertaut nomor induk. Tautkan induk terlebih dahulu sebelum generate PDF.
                @endif
            </span>
        </div>
        <div class="flex items-center gap-2 shrink-0 ml-2">
            <a href="#section-draft" class="text-[11px] font-semibold text-amber-700 hover:text-amber-900 underline">
                Lihat Draf ↓
            </a>
            <button type="button" @click="showNotice = false" class="text-amber-400 hover:text-amber-700 text-xs p-0.5" title="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    @endif

    {{-- Tabs Configuration (Alpine) --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-visible">
        <div class="border-b border-gray-200">
            <nav class="flex -mb-px px-2 sm:px-6 space-x-4 sm:space-x-8 overflow-x-auto" aria-label="Tabs">
                <button 
                    @click="setTab('vo')"
                    :class="{'border-orange-500 text-orange-600': activeTab === 'vo', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'vo'}"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m4-6h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    Virtual Office
                </button>
                <button 
                    @click="setTab('po')"
                    :class="{'border-orange-500 text-orange-600': activeTab === 'po', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'po'}"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Private Office
                </button>
            </nav>
        </div>

        <div class="p-0 sm:p-2">
            {{-- Tab Virtual Office --}}
            <div x-show="activeTab === 'vo'" x-transition>
                @include('layouts.admin.components.contract-pending-previews', ['previews' => $pendingContractPreviews->get('Virtual Office', collect())])
                @include('layouts.admin.components.contract-vo-list', [
                    'draftContracts' => $draftContracts,
                    'activeContracts' => $activeContracts
                ])
            </div>

            {{-- Tab Private Office --}}
            <div x-show="activeTab === 'po'" x-transition x-cloak>
                @include('layouts.admin.components.contract-pending-previews', ['previews' => $pendingContractPreviews->get('Private Office', collect())])
                @include('layouts.admin.components.contract-po-list')
            </div>
        </div>
    </div>
    
    {{-- Include Modal Contract Generate (from the previously created component) --}}
    @include('layouts.admin.components.modal-contract-generate')

    {{-- Include Modal Contract Duration Update (khusus role Finance) --}}
    @include('layouts.admin.components.modal-contract-duration')
</div>
@endsection

@push('modals')
    {{-- Include Modal Tautkan Kontrak Induk --}}
    @include('layouts.admin.components.modal-link-parent-contract')
    {{-- Include Modal E-Materai Upload --}}
    @include('layouts.admin.components.modal-contract-ematerai')
@endpush

@push('scripts')
{{-- Library Scanner QR Code E-Materai --}}
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('contractManager', () => ({
            activeTab: '{{ $activeTab ?? "vo" }}',
            setTab(tab) {
                this.activeTab = tab;
                const url = new URL(window.location.href);
                url.searchParams.set('service', tab);
                url.searchParams.set('tab', tab);
                history.replaceState({}, '', url);
            },
            showContractModal: false,
            contractForm: {
                transaction_id: null,
                contract_id: null,
                contract_date: '',
                company_name: '',
                entity_type: '',
                nama_lengkap: '',
                representative_position: '',
                nik: '',
                identity_type: 'ktp',
                npwp: '',
                business_field: '',
                is_renewal: false,
                parent_contract_id: null,
                parent_contract_number: '',
                deposit: 0,
            },

            // State Pencarian Kontrak Induk di Modal Generate
            showParentSelector: false,
            parentSearchQuery: '',
            parentSearchResults: [],
            isSearchingParent: false,

            // State Modal Update Durasi (Khusus Finance)
            showDurationModal: false,
            durationSubmitting: false,
            durationForm: {
                contract_id: null,
                contract_number: '',
                nama_lengkap: '',
                company_name: '',
                start_date: '',
                current_end_date: '',
                end_date: '',
                duration_notes: '',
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

                    this.contractForm = {
                        transaction_id: item.transaction_id || item.id,
                        contract_id: item.contract_id || null,
                        contract_date: item.contract_date || new Date().toISOString().split('T')[0],
                        company_name: item.company_name || '',
                        entity_type: detectedEntity,
                        nama_lengkap: item.nama_lengkap || '',
                        representative_position: item.representative_position || '',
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
                    this.contractForm.transaction_id = item;
                    this.contractForm.contract_date = new Date().toISOString().split('T')[0];
                    this.contractForm.entity_type = '';
                }
                this.showParentSelector = false;
                this.parentSearchQuery = '';
                this.parentSearchResults = [];
                this.isSearchingParent = false;
                this.showContractModal = true;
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
                    console.error('Error searching parent:', e);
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
            
            closeContractModal() {
                this.showContractModal = false;
                setTimeout(() => {
                    this.contractForm = {
                        transaction_id: null,
                        contract_id: null,
                        contract_date: '',
                        company_name: '',
                        entity_type: '',
                        nama_lengkap: '',
                        representative_position: '',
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
            
            generateContract() {
                if(!this.contractForm.contract_date) {
                    this.showToast('Tanggal kontrak wajib diisi', 'error');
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

                // Submit data legalitas & kontrak via POST form ke target _blank
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/admin/contracts/virtual-office/${this.contractForm.transaction_id}/pdf`;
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

                // Reload halaman agar perubahan nama / tanggal langsung tercermin di tabel
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            },

            // =============================================
            // UPDATE DURASI KONTRAK (KHUSUS ROLE FINANCE)
            // =============================================
            formatDateId(dateStr) {
                if (!dateStr) return '-';
                const date = new Date(dateStr);
                if (isNaN(date.getTime())) return dateStr;
                return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            },

            get computedDurationText() {
                if (!this.durationForm.start_date || !this.durationForm.end_date) return '';
                const start = new Date(this.durationForm.start_date);
                const end = new Date(this.durationForm.end_date);
                if (isNaN(start.getTime()) || isNaN(end.getTime()) || end <= start) return '';
                
                // Tambah 1 hari untuk durasi inklusif
                const endInclusive = new Date(end);
                endInclusive.setDate(endInclusive.getDate() + 1);

                let months = (endInclusive.getFullYear() - start.getFullYear()) * 12 + (endInclusive.getMonth() - start.getMonth());
                if (months <= 0) months = 1;
                
                if (months % 12 === 0) {
                    const years = months / 12;
                    return `${years} tahun`;
                }
                return `${months} bulan`;
            },

            openDurationModal(item) {
                this.durationForm = {
                    contract_id: item.contract_id,
                    contract_number: item.contract_number || '',
                    nama_lengkap: item.nama_lengkap || '',
                    company_name: item.company_name || '',
                    start_date: item.start_date || '',
                    current_end_date: item.current_end_date || '',
                    end_date: item.current_end_date || '',
                    duration_notes: item.duration_notes || '',
                };
                this.durationSubmitting = false;
                this.showDurationModal = true;
            },

            closeDurationModal() {
                this.showDurationModal = false;
            },

            addBonusMonths(months) {
                const baseDateStr = this.durationForm.current_end_date || this.durationForm.start_date;
                if (!baseDateStr) return;
                const d = new Date(baseDateStr);
                if (isNaN(d.getTime())) return;
                
                d.setMonth(d.getMonth() + months);
                this.durationForm.end_date = d.toISOString().split('T')[0];
            },

            async submitDurationUpdate() {
                if (!this.durationForm.end_date) {
                    this.showToast('Tanggal berakhir baru wajib diisi.', 'error');
                    return;
                }
                if (this.durationForm.start_date && this.durationForm.end_date <= this.durationForm.start_date) {
                    this.showToast('Tanggal berakhir harus setelah tanggal mulai kontrak.', 'error');
                    return;
                }

                this.durationSubmitting = true;
                try {
                    const response = await fetch(`/admin/contracts/${this.durationForm.contract_id}/duration`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            end_date: this.durationForm.end_date,
                            duration_notes: this.durationForm.duration_notes,
                        }),
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memperbarui durasi kontrak.');
                    }

                    this.showToast(data.message, 'success');
                    this.closeDurationModal();

                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } catch (e) {
                    this.showToast(e.message || 'Terjadi kesalahan saat memperbarui durasi.', 'error');
                } finally {
                    this.durationSubmitting = false;
                }
            },

            /**
             * Tandai kontrak sebagai expired
             */
            async markAsExpired(contractId) {
                if (!confirm('Tandai kontrak ini sebagai EXPIRED?\n\nStatus akan berubah dan tidak bisa dikembalikan ke Aktif.')) {
                    return;
                }
                
                await this.updateContractStatus(contractId, 'expired');
            },
            
            /**
             * Perpanjang kontrak (dari expired ke renewed)
             */
            async renewContract(contractId) {
                if (!confirm('Perpanjang kontrak ini?\n\nStatus akan berubah menjadi Diperpanjang.')) {
                    return;
                }
                
                await this.updateContractStatus(contractId, 'renewed');
            },
            
            /**
             * Terminasi kontrak
             */
            async terminateContract(contractId) {
                const reason = prompt('Alasan terminasi:');
                if (reason === null) return; // user cancel
                
                if (!reason.trim()) {
                    this.showToast('Alasan terminasi wajib diisi', 'error');
                    return;
                }
                
                await this.updateContractStatus(contractId, 'terminated', { reason });
            },

            /**
             * Terminasi Addendum khusus
             */
            async terminateAddendum(addendumId) {
                const reason = prompt('Alasan pembatalan Addendum ini:');
                if (reason === null) return; // user cancel
                
                if (!reason.trim()) {
                    this.showToast('Alasan pembatalan wajib diisi', 'error');
                    return;
                }
                
                try {
                    const response = await fetch(`/admin/contracts/addendums/${addendumId}/terminate`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ reason }),
                    });
                    
                    const data = await response.json();
                    
                    if (!response.ok) {
                        throw new Error(data.message || 'Gagal membatalkan addendum');
                    }
                    
                    this.showToast(data.message, 'success');
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                    
                } catch (error) {
                    console.error('Error terminating addendum:', error);
                    this.showToast(error.message || 'Terjadi kesalahan', 'error');
                }
            },
            
            /**
             * Core: Update status kontrak via AJAX
             */
            async updateContractStatus(contractId, status, extraData = {}) {
                const row = document.querySelector(`tr[data-contract-id="${contractId}"]`);
                
                try {
                    // Tampilkan loading di row
                    if (row) {
                        row.style.opacity = '0.5';
                        row.style.pointerEvents = 'none';
                    }
                    
                    const response = await fetch(`/admin/contracts/${contractId}/status`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ status, ...extraData }),
                    });
                    
                    const data = await response.json();
                    
                    if (!response.ok) {
                        throw new Error(data.message || 'Gagal update status');
                    }
                    
                    // Tampilkan toast sukses
                    this.showToast(data.message, 'success');
                    
                    // Refresh halaman setelah 1 detik (agar user lihat perubahan)
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                    
                } catch (error) {
                    console.error('Error updating contract status:', error);
                    this.showToast(error.message || 'Terjadi kesalahan', 'error');
                    
                    // Kembalikan row ke normal
                    if (row) {
                        row.style.opacity = '1';
                        row.style.pointerEvents = 'auto';
                    }
                }
            },
            
            /**
             * Toast notification
             */
            showToast(message, type = 'success') {
                if (window.showToast) {
                    window.showToast(message, type);
                    return;
                }
                const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
                const toast = document.createElement('div');
                toast.className = `fixed top-6 right-6 ${bgColor} text-white px-4 py-2 rounded-lg shadow-lg z-50 transition-opacity`;
                toast.textContent = message;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            },
        }));
    });
</script>
@endpush
