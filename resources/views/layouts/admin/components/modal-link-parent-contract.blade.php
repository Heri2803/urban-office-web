{{-- modal-link-parent-contract.blade.php --}}
<div 
    x-data="linkParentContractModal()"
    @open-link-parent-modal.window="openModal($event.detail)"
    x-show="show"
    class="fixed inset-0 z-[1050] overflow-y-auto"
    style="z-index: 2000;"
    aria-labelledby="modal-title" role="dialog" aria-modal="true"
    x-cloak
>
    {{-- Backdrop with soft blur matching modal-invoice-manual --}}
    <div x-show="show"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 transition-opacity"
         style="background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         @click="if(!isSubmitting) closeModal()"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
        {{-- Modal Box (Centered & Compact 520px Width) --}}
        <div 
            x-show="show"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all my-6 border border-gray-100 flex flex-col mx-auto"
            style="width: 100%; max-width: 520px; max-height: calc(100vh - 4rem);"
        >

            {{-- Header --}}
            <div class="bg-gray-50 px-5 py-3.5 border-b border-gray-200 flex justify-between items-center shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center text-amber-700 shadow-sm shrink-0">
                        <i class="fas fa-link text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-gray-900 leading-tight truncate" id="modal-title">
                            Tautkan Kontrak Induk (Master)
                        </h3>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="text-[11px] text-gray-500 font-mono truncate max-w-[240px]" x-text="contractNumber"></span>
                        </div>
                    </div>
                </div>
                <button type="button" @click="closeModal()" :disabled="isSubmitting"
                        class="text-gray-400 text-lg hover:text-gray-500 hover:bg-gray-100 rounded-lg p-1.5 transition-colors focus:outline-none shrink-0">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            {{-- Body (Scrollable) --}}
            <div class="p-5 space-y-3.5 overflow-y-auto flex-1">

                {{-- Info Kontrak Saat Ini --}}
                <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-xl">
                    <div class="flex items-center justify-between mb-1">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-900">
                            <i class="fas fa-sync-alt text-[9px] text-amber-600"></i> Kontrak Perpanjangan Saat Ini:
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-amber-900">
                        <div class="min-w-0">
                            <span class="text-gray-500 block text-[10px] font-medium">Perusahaan / Entitas:</span>
                            <strong class="font-semibold text-gray-900 truncate block text-[11px]" x-text="companyName || '-'"></strong>
                        </div>
                        <div class="min-w-0">
                            <span class="text-gray-500 block text-[10px] font-medium">Penanggung Jawab / Direktur:</span>
                            <strong class="font-semibold text-gray-900 truncate block text-[11px]" x-text="customerName || '-'"></strong>
                        </div>
                    </div>
                </div>

                {{-- Status Jika Sudah Pernah Tertaut --}}
                <template x-if="currentParentNumber">
                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-info-circle text-blue-600 shrink-0"></i>
                            <div>
                                <span class="text-gray-600">Status saat ini tertaut ke:</span>
                                <strong class="text-blue-900 font-mono font-bold ml-1" x-text="currentParentNumber"></strong>
                            </div>
                        </div>
                        <button type="button" 
                                @click="unlinkParent()"
                                :disabled="isSubmitting"
                                class="text-[11px] font-semibold text-rose-600 hover:text-rose-800 bg-white border border-rose-200 hover:bg-rose-50 px-2 py-1 rounded-lg transition shrink-0 shadow-sm">
                            <i class="fas fa-unlink text-[10px]"></i> Lepas Tautan
                        </button>
                    </div>
                </template>

                {{-- Tab Switcher: Cari di Sistem vs Input Manual --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Metode Penautan Kontrak Induk:
                    </label>
                    <div class="grid grid-cols-2 gap-1.5 p-1 bg-gray-100 rounded-xl">
                        <button type="button"
                                @click="activeTab = 'system'"
                                class="py-2 px-3 text-xs font-semibold rounded-lg transition-all flex items-center justify-center gap-2"
                                :class="activeTab === 'system' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'">
                            <i class="fas fa-database text-[11px]" :class="activeTab === 'system' ? 'text-amber-500' : 'text-gray-400'"></i>
                            <span>Cari di Sistem</span>
                        </button>
                        <button type="button"
                                @click="activeTab = 'manual'"
                                class="py-2 px-3 text-xs font-semibold rounded-lg transition-all flex items-center justify-center gap-2"
                                :class="activeTab === 'manual' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'">
                            <i class="fas fa-file-signature text-[11px]" :class="activeTab === 'manual' ? 'text-amber-500' : 'text-gray-400'"></i>
                            <span>Input Manual (Fisik)</span>
                        </button>
                    </div>
                </div>

                {{-- ========================================================
                     TAB 1: CARI DI SISTEM (DATABASE)
                ======================================================== --}}
                <div x-show="activeTab === 'system'" x-transition class="space-y-3">
                    {{-- Kontrak Induk Terpilih dari Database --}}
                    <template x-if="selectedParent">
                        <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-full mb-1">
                                        <i class="fas fa-check-circle text-[9px]"></i> Kontrak Induk Terpilih
                                    </span>
                                    <h4 class="text-xs font-bold text-emerald-950 font-mono tracking-wide" x-text="selectedParent.contract_number"></h4>
                                    <p class="text-xs text-emerald-800 font-medium mt-0.5" x-text="selectedParent.company_name"></p>
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        Tgl: <span x-text="selectedParent.contract_date"></span> | Deposit Asli: <strong class="text-gray-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedParent.deposit || 0)"></strong>
                                    </p>
                                </div>
                                <button type="button" @click="clearSelectedParent()" class="text-xs text-rose-600 hover:text-rose-700 font-semibold px-2.5 py-1 bg-white border border-rose-200 rounded-lg shadow-sm">
                                    Ganti
                                </button>
                            </div>
                        </div>
                    </template>

                    {{-- Form Pencarian Sistem (jika belum terpilih) --}}
                    <div x-show="!selectedParent" class="space-y-2.5">
                        <div class="relative">
                            <input 
                                type="text"
                                x-model="searchQuery"
                                @input.debounce.300ms="searchParents()"
                                placeholder="Ketik nama PT/CV, nomor kontrak, atau nama direktur..."
                                class="w-full text-xs border border-gray-300 rounded-xl px-3.5 py-2.5 pr-10 focus:ring-2 focus:ring-amber-300 focus:border-amber-400 outline-none text-gray-800"
                            >
                            <div class="absolute right-3 top-2.5 text-gray-400">
                                <i x-show="!isSearching" class="fas fa-search text-xs"></i>
                                <svg x-show="isSearching" class="animate-spin w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </div>
                        </div>

                        {{-- Hasil Pencarian Database --}}
                        <div class="border border-gray-200 rounded-xl max-h-48 overflow-y-auto divide-y divide-gray-100 bg-white">
                            <template x-for="item in searchResults" :key="item.id">
                                <div class="p-3 hover:bg-amber-50/50 flex items-center justify-between gap-3 transition">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-gray-800 truncate" x-text="item.contract_number"></span>
                                            <span class="text-[10px] px-1.5 py-0.2 rounded-full font-medium"
                                                  :class="item.status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                                                  x-text="item.status"></span>
                                        </div>
                                        <p class="text-xs font-medium text-gray-700 truncate mt-0.5" x-text="item.company_name"></p>
                                        <div class="text-[11px] text-gray-400 flex items-center gap-2 mt-0.5">
                                            <span>Dir: <span x-text="item.nama_lengkap"></span></span>
                                            <span>•</span>
                                            <span>Deposit: <span x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(item.deposit || 0)"></span></span>
                                        </div>
                                    </div>
                                    <button type="button" @click="selectParent(item)" class="px-3 py-1.5 text-xs font-semibold text-white bg-amber-500 hover:bg-amber-600 rounded-lg transition shrink-0 shadow-sm">
                                        Pilih
                                    </button>
                                </div>
                            </template>

                            {{-- Tidak ada hasil (Empty State dengan shortcut ke Manual) --}}
                            <template x-if="searchResults.length === 0 && searchQuery.length >= 2 && !isSearching">
                                <div class="p-4 text-center space-y-2 bg-amber-50/40">
                                    <div class="w-8 h-8 mx-auto rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                                        <i class="fas fa-search-minus text-xs"></i>
                                    </div>
                                    <p class="text-xs font-semibold text-amber-950">
                                        Tidak ada kontrak induk yang cocok di sistem.
                                    </p>
                                    <p class="text-[11px] text-gray-500 max-w-sm mx-auto leading-relaxed">
                                        Jika kontrak sebelumnya dibuat secara offline/fisik (belum tercatat di sistem), silakan beralih ke input manual:
                                    </p>
                                    <button type="button" 
                                            @click="switchToManual()"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-lg shadow-sm transition">
                                        <i class="fas fa-edit text-[10px]"></i>
                                        <span>Beralih ke Input Manual Nomor Fisik</span>
                                    </button>
                                </div>
                            </template>

                            <template x-if="searchQuery.length < 2 && searchResults.length === 0">
                                <div class="p-4 text-center text-xs text-gray-400">
                                    Masukkan minimal 2 huruf untuk mulai mencari.
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ========================================================
                     TAB 2: INPUT MANUAL NO. KONTRAK FISIK / OFFLINE
                ======================================================== --}}
                <div x-show="activeTab === 'manual'" x-transition class="space-y-3.5">
                    <div class="p-3 bg-blue-50/70 border border-blue-200 rounded-xl text-xs text-blue-900 leading-relaxed">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-info-circle text-blue-600 mt-0.5 shrink-0"></i>
                            <div>
                                <strong>Dokumen Fisik / Offline:</strong> Gunakan opsi ini jika kontrak induk/pertama pelanggan ditandatangani secara offline di atas kertas sebelum sistem web ini digunakan.
                            </div>
                        </div>
                    </div>

                    {{-- Nomor Kontrak Fisik --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Nomor Kontrak Induk Fisik <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="text"
                            x-model="manualParentNumber"
                            placeholder="Contoh: 001/VO-PK/URBAN/III/2025"
                            class="w-full text-xs font-mono border border-gray-300 rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-amber-300 focus:border-amber-400 outline-none text-gray-800"
                        >
                        <p class="text-[10px] text-gray-500 mt-1">
                            Nomor ini akan dicantumkan pada klausul perpanjangan kontrak PDF resmi pelanggan.
                        </p>
                    </div>

                    {{-- Deposit Awal (Opsional) --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Deposit Kontrak Awal (Rp) <span class="text-gray-400 font-normal">(Opsional)</span>
                        </label>
                        <input 
                            type="number"
                            x-model="manualDeposit"
                            placeholder="Contoh: 1000000"
                            class="w-full text-xs border border-gray-300 rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-amber-300 focus:border-amber-400 outline-none text-gray-800"
                        >
                        <p class="text-[10px] text-gray-500 mt-1">
                            Nominal deposit yang pernah disetorkan pelanggan pada kontrak awal pertama.
                        </p>
                    </div>
                </div>

                {{-- Catatan Penautan (Tampil di kedua tab) --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Catatan Penautan <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea 
                        x-model="linkingNotes"
                        rows="2"
                        placeholder="Contoh: Mengacu pada kontrak fisik bermaterai tahun 2025 dengan deposit Rp 1.000.000"
                        class="w-full text-xs border border-gray-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-amber-300 focus:border-amber-400 outline-none text-gray-800"
                    ></textarea>
                </div>

                {{-- Alert Error / Info --}}
                <div x-show="errorMessage" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium" x-text="errorMessage"></div>
            </div>

            {{-- Footer Buttons --}}
            <div class="bg-gray-50 px-5 py-3.5 border-t border-gray-200 flex items-center justify-between gap-2 shrink-0">
                <div>
                    <template x-if="currentParentNumber">
                        <button 
                            type="button" 
                            @click="unlinkParent()"
                            :disabled="isSubmitting"
                            class="px-3 py-2 text-xs font-medium text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded-xl transition"
                        >
                            <i class="fas fa-trash-alt mr-1"></i> Hapus Tautan
                        </button>
                    </template>
                </div>
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="closeModal()" 
                        class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition"
                        :disabled="isSubmitting"
                    >
                        Batal
                    </button>
                    <button 
                        type="button" 
                        @click="submitLink()"
                        :disabled="!canSubmit() || isSubmitting"
                        class="px-4 py-2 text-xs font-semibold text-white bg-amber-500 hover:bg-amber-600 disabled:opacity-50 disabled:cursor-not-allowed rounded-xl transition shadow-sm flex items-center gap-1.5"
                    >
                        <svg x-show="isSubmitting" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Tautan Induk'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function linkParentContractModal() {
        return {
            show: false,
            activeTab: 'system', // 'system' | 'manual'
            contractId: null,
            contractNumber: '',
            companyName: '',
            customerName: '',
            currentParentId: null,
            currentParentNumber: '',
            linkingNotes: '',

            // Pencarian Sistem
            searchQuery: '',
            isSearching: false,
            searchResults: [],
            selectedParent: null,

            // Input Manual Offline
            manualParentNumber: '',
            manualDeposit: '',

            isSubmitting: false,
            errorMessage: null,

            openModal(data) {
                this.contractId          = data.contract_id;
                this.contractNumber      = data.contract_number || ('Kontrak #' + data.contract_id);
                this.companyName         = data.company_name || '';
                this.customerName        = data.customer_name || '';
                this.currentParentId     = data.parent_contract_id || null;
                this.currentParentNumber = data.parent_contract_number || '';
                this.linkingNotes        = data.linking_notes || '';
                this.manualDeposit       = '';
                this.manualParentNumber  = '';
                this.selectedParent      = null;
                this.searchResults       = [];
                this.isSubmitting        = false;
                this.errorMessage        = null;

                // Pre-fill query pencarian dengan nama PT yang dibersihkan
                this.searchQuery = this.companyName ? this.companyName.replace(/^(PT|CV|Fa)\.?\s+/i, '').trim() : '';

                // Logika inisialisasi tab
                if (this.currentParentId) {
                    this.activeTab = 'system';
                    this.selectedParent = {
                        id: this.currentParentId,
                        contract_number: this.currentParentNumber || 'Kontrak Induk Terdaftar',
                        company_name: this.companyName,
                        contract_date: '-',
                        deposit: 0
                    };
                } else if (this.currentParentNumber) {
                    this.activeTab = 'manual';
                    this.manualParentNumber = this.currentParentNumber;
                } else {
                    this.activeTab = 'system';
                }

                this.show = true;

                if (this.activeTab === 'system' && this.searchQuery.length >= 2 && !this.selectedParent) {
                    this.searchParents();
                }
            },

            closeModal() {
                if (this.isSubmitting) return;
                this.show = false;
            },

            switchToManual() {
                this.activeTab = 'manual';
                if (!this.manualParentNumber && this.currentParentNumber) {
                    this.manualParentNumber = this.currentParentNumber;
                }
            },

            canSubmit() {
                if (this.activeTab === 'system') {
                    return this.selectedParent !== null;
                }
                if (this.activeTab === 'manual') {
                    return this.manualParentNumber && this.manualParentNumber.trim().length >= 3;
                }
                return false;
            },

            async searchParents() {
                if (this.searchQuery.length < 2) {
                    this.searchResults = [];
                    return;
                }

                this.isSearching = true;
                this.errorMessage = null;

                try {
                    const res = await fetch(`/admin/contracts/search-parent?q=${encodeURIComponent(this.searchQuery)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const json = await res.json();
                    if (json.success) {
                        // Jangan tampilkan kontrak itu sendiri
                        this.searchResults = (json.data || []).filter(item => item.id !== this.contractId);
                    }
                } catch (e) {
                    console.error('Error searching parent contracts:', e);
                } finally {
                    this.isSearching = false;
                }
            },

            selectParent(item) {
                this.selectedParent = item;
            },

            clearSelectedParent() {
                this.selectedParent = null;
                this.searchParents();
            },

            async submitLink() {
                if (!this.canSubmit()) return;

                this.isSubmitting = true;
                this.errorMessage = null;

                const payload = {
                    linking_notes: this.linkingNotes,
                };

                if (this.activeTab === 'system') {
                    payload.parent_contract_id         = this.selectedParent.id;
                    payload.parent_contract_number_ref = this.selectedParent.contract_number;
                } else {
                    payload.parent_contract_id         = null;
                    payload.parent_contract_number_ref = this.manualParentNumber.trim();
                    if (this.manualDeposit) {
                        payload.deposit = parseFloat(this.manualDeposit);
                    }
                }

                try {
                    const res = await fetch(`/admin/contracts/${this.contractId}/link-parent`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(payload)
                    });

                    const json = await res.json();

                    if (res.ok && json.success) {
                        if (window.showToast) {
                            window.showToast(json.message || 'Kontrak induk berhasil ditautkan.', 'success');
                        }
                        this.closeModal();
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        this.errorMessage = json.message || 'Gagal menautkan kontrak induk.';
                        if (window.showToast) {
                            window.showToast(this.errorMessage, 'error');
                        }
                    }
                } catch (e) {
                    this.errorMessage = 'Terjadi kesalahan sistem saat menautkan kontrak.';
                    if (window.showToast) {
                        window.showToast(this.errorMessage, 'error');
                    }
                } finally {
                    this.isSubmitting = false;
                }
            },

            async unlinkParent() {
                if (!confirm('Apakah Anda yakin ingin melepas tautan kontrak induk dari kontrak ini?')) {
                    return;
                }

                this.isSubmitting = true;
                this.errorMessage = null;

                try {
                    const res = await fetch(`/admin/contracts/${this.contractId}/unlink-parent`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const json = await res.json();

                    if (res.ok && json.success) {
                        if (window.showToast) {
                            window.showToast(json.message || 'Tautan kontrak induk berhasil dilepas.', 'success');
                        }
                        this.closeModal();
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        this.errorMessage = json.message || 'Gagal melepas tautan kontrak induk.';
                        if (window.showToast) {
                            window.showToast(this.errorMessage, 'error');
                        }
                    }
                } catch (e) {
                    this.errorMessage = 'Terjadi kesalahan sistem saat melepas tautan kontrak.';
                    if (window.showToast) {
                        window.showToast(this.errorMessage, 'error');
                    }
                } finally {
                    this.isSubmitting = false;
                }
            }
        };
    }
</script>
