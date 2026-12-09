{{-- modal-contract-ematerai.blade.php --}}
<div 
    x-data="emateraiModal()"
    @open-ematerai-modal.window="openModal($event.detail)"
    x-show="show"
    class="fixed inset-0 z-[1050] overflow-y-auto"
    aria-labelledby="modal-title" role="dialog" aria-modal="true"
    x-cloak
>
    {{-- Backdrop (Sama persis seperti modal-invoice-manual: putih transparan 50% + blur) --}}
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

    <div class="flex min-h-full items-center justify-center p-4 text-center">
        {{-- Modal Box --}}
        <div 
            x-show="show"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-xl transition-all my-8 mx-auto border border-gray-100 w-full"
            style="max-width: 500px;"
        >
            {{-- Header --}}
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-orange-500 text-white flex items-center justify-center text-sm font-bold shadow-sm shrink-0">
                        <i class="fas fa-stamp"></i>
                    </div>
                    <div>
                        <h5 class="text-base font-bold text-gray-900 flex items-center gap-2" id="modal-title">
                            Pembubuhan E-Materai
                        </h5>
                        <p class="text-xs text-gray-500 font-mono mt-0.5 truncate max-w-[320px]" x-text="contractNumber ? contractNumber : 'Virtual Office Contract'"></p>
                    </div>
                </div>
                <button type="button" @click="closeModal()" :disabled="isSubmitting"
                        class="text-gray-400 text-lg hover:text-gray-500 hover:bg-gray-100 rounded-lg p-1.5 transition-colors focus:outline-none">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            {{-- Form --}}
            <form :action="uploadUrl" method="POST" enctype="multipart/form-data" @submit.prevent="handleSubmit($event)">
            @csrf
            <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">

                {{-- Status saat ini jika sudah ada e-materai (PDF eksternal atau gambar) --}}
                <template x-if="hasEmateraiPdf">
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-emerald-100 border border-emerald-300 flex items-center justify-center text-emerald-700 shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-emerald-800">Dokumen PDF Bermaterai Terpasang</p>
                                <p class="text-[11px] text-emerald-600 truncate font-mono" x-text="currentSerialNumber ? 'SN: ' + currentSerialNumber : 'Dari Sistem Eksternal'"></p>
                            </div>
                        </div>
                        <button type="button" @click="confirmRemove()" class="text-xs font-medium text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-2.5 py-1.5 rounded-lg transition shrink-0">
                            Hapus
                        </button>
                    </div>
                </template>

                <template x-if="!hasEmateraiPdf && currentEmateraiUrl">
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img :src="currentEmateraiUrl" class="w-10 h-10 object-contain rounded border border-emerald-300 bg-white p-0.5 shrink-0" alt="E-Materai Saat Ini">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-emerald-800">Gambar E-Materai Terpasang</p>
                                <p class="text-[11px] text-emerald-600 truncate font-mono" x-text="currentSerialNumber ? 'SN: ' + currentSerialNumber : 'Terpasang'"></p>
                            </div>
                        </div>
                        <button type="button" @click="confirmRemove()" class="text-xs font-medium text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-2.5 py-1.5 rounded-lg transition shrink-0">
                            Hapus
                        </button>
                    </div>
                </template>

                {{-- Pilihan Mode Upload --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-2">
                        Pilih Metode E-Materai:
                    </label>
                    <div class="grid grid-cols-2 gap-2 bg-gray-100 p-1 rounded-xl">
                        <button 
                            type="button"
                            @click="switchMode('pdf')"
                            class="py-2 px-3 text-xs font-medium rounded-lg transition flex items-center justify-center gap-1.5"
                            :class="uploadMode === 'pdf' ? 'bg-white text-orange-600 shadow-sm font-semibold' : 'text-gray-600 hover:text-gray-800'"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            <span>Upload PDF Bermaterai</span>
                        </button>
                        <button 
                            type="button"
                            @click="switchMode('image')"
                            class="py-2 px-3 text-xs font-medium rounded-lg transition flex items-center justify-center gap-1.5"
                            :class="uploadMode === 'image' ? 'bg-white text-orange-600 shadow-sm font-semibold' : 'text-gray-600 hover:text-gray-800'"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Gambar E-Materai</span>
                        </button>
                    </div>
                </div>

                {{-- Mode 1: Upload File PDF Bermaterai (Eksternal / Peruri / Mekari) --}}
                <div x-show="uploadMode === 'pdf'" class="space-y-3">
                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl text-[11px] text-blue-800 leading-relaxed">
                        <strong class="font-semibold block mb-0.5">Alur Sistem Eksternal:</strong>
                        Unduh PDF kontrak dari Urban Office, lalu unggah ke portal E-Materai resmi (seperti Peruri, Mekari Sign, atau Privy). Setelah dibubuhi meterai elektronik, unggah kembali file PDF hasilnya di sini.
                    </div>

                    <div 
                        class="border-2 border-dashed rounded-xl p-5 text-center cursor-pointer transition relative"
                        :class="selectedPdf ? 'border-orange-400 bg-orange-50/20' : 'border-gray-300 hover:border-orange-400 hover:bg-gray-50'"
                        @click="$refs.pdfInput.click()"
                    >
                        <input 
                            type="file" 
                            name="ematerai_pdf"
                            x-ref="pdfInput" 
                            @change="handlePdfChange($event)" 
                            accept="application/pdf" 
                            class="hidden"
                        >

                        <template x-if="!selectedPdf">
                            <div class="py-2">
                                <svg class="w-10 h-10 text-orange-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                                <p class="text-xs font-semibold text-gray-800">Pilih File PDF Kontrak Bermaterai</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">Format PDF (Maks. 20MB)</p>
                            </div>
                        </template>

                        <template x-if="selectedPdf">
                            <div class="flex items-center justify-center gap-3 py-1">
                                <div class="w-10 h-10 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-xs shrink-0">
                                    PDF
                                </div>
                                <div class="text-left min-w-0">
                                    <p class="text-xs font-semibold text-gray-800 truncate max-w-[220px]" x-text="pdfName"></p>
                                    <p class="text-[11px] text-gray-400" x-text="pdfSize"></p>
                                    <button type="button" @click.stop="$refs.pdfInput.click()" class="mt-1 text-xs text-orange-600 hover:text-orange-700 font-medium underline">
                                        Ganti File PDF
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Feedback Hasil Pengecekan Dokumen --}}
                    <div x-show="pdfVerificationStatus === 'checking'" class="p-2.5 bg-blue-50 border border-blue-200 rounded-xl flex items-center gap-2 text-xs text-blue-700">
                        <svg class="animate-spin w-4 h-4 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memeriksa kesesuaian nomor dokumen pada file PDF...</span>
                    </div>

                    <div x-show="pdfVerificationStatus === 'valid'" class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-2.5 text-xs text-emerald-800">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <div class="min-w-0">
                            <strong class="font-semibold block text-emerald-900">Dokumen Cocok & Sesuai!</strong>
                            <p class="text-[11px] text-emerald-700 mt-0.5" x-text="pdfVerificationMessage"></p>
                        </div>
                    </div>

                    <div x-show="pdfVerificationStatus === 'mismatch'" class="p-2.5 bg-rose-50 border border-rose-300 rounded-xl flex items-start gap-2.5 text-xs text-rose-800">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div class="min-w-0">
                            <strong class="font-semibold block text-rose-900">Peringatan: Dokumen Tidak Cocok!</strong>
                            <p class="text-[11px] text-rose-700 mt-0.5" x-text="pdfVerificationMessage"></p>
                            <p class="text-[10px] text-rose-600 mt-1 font-semibold">Tombol "Terapkan E-Materai" dinonaktifkan untuk mencegah kesalahan berkas.</p>
                        </div>
                    </div>

                    <div x-show="pdfVerificationStatus === 'scanned'" class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl flex items-start gap-2.5 text-xs text-amber-800">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="text-[11px] text-amber-700" x-text="pdfVerificationMessage"></p>
                        </div>
                    </div>
                </div>

                {{-- Mode 2: Upload Gambar E-Materai (Stempel DomPDF) --}}
                <div x-show="uploadMode === 'image'" class="space-y-3">
                    <div 
                        class="border-2 border-dashed rounded-xl p-4 text-center cursor-pointer transition relative"
                        :class="previewUrl ? 'border-orange-400 bg-orange-50/20' : 'border-gray-300 hover:border-orange-400 hover:bg-gray-50'"
                        @click="$refs.fileInput.click()"
                    >
                        <input 
                            type="file" 
                            name="ematerai_image"
                            x-ref="fileInput" 
                            @change="handleFileChange($event)" 
                            accept="image/png,image/jpeg,image/jpg" 
                            class="hidden"
                        >

                        <template x-if="!previewUrl">
                            <div class="py-2">
                                <svg class="w-10 h-10 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <p class="text-xs font-medium text-gray-700">Klik untuk memilih file E-Materai</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">Format PNG atau JPG (Maks. 2MB)</p>
                            </div>
                        </template>

                        <template x-if="previewUrl">
                            <div class="flex items-center justify-center gap-4 py-1">
                                <img :src="previewUrl" class="w-20 h-20 object-contain rounded-lg border border-gray-200 bg-white p-1 shadow-sm" alt="Preview E-Materai">
                                <div class="text-left">
                                    <p class="text-xs font-semibold text-gray-800 truncate max-w-[180px]" x-text="fileName"></p>
                                    <p class="text-[11px] text-gray-400" x-text="fileSize"></p>
                                    <button type="button" @click.stop="$refs.fileInput.click()" class="mt-2 text-xs text-orange-600 hover:text-orange-700 font-medium underline">
                                        Ganti Gambar
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Status Scanning QR --}}
                    <div x-show="scanning" class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center gap-2 text-xs text-blue-700">
                        <svg class="animate-spin w-4 h-4 text-blue-500 shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memindai QR Code E-Materai secara otomatis...</span>
                    </div>

                    {{-- QR Berhasil Terdeteksi --}}
                    <div x-show="!scanning && qrDetected" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-2.5 text-xs text-emerald-800">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="font-semibold">QR Code E-Materai Berhasil Terdeteksi!</p>
                            <p class="text-[11px] text-emerald-700 mt-0.5 truncate font-mono" x-text="qrRawData ? 'Data: ' + qrRawData : ''"></p>
                        </div>
                    </div>
                </div>

                {{-- Input Nomor Seri (Auto-filled / Manual) --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Nomor Seri E-Materai (Serial Number) <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <input 
                        type="text" 
                        name="ematerai_serial_number" 
                        x-model="serialNumber"
                        placeholder="Contoh: SN-2026-XXXXXXXX / Terisi Otomatis" 
                        class="w-full text-xs border border-gray-200 rounded-xl px-3 py-2.5 font-mono focus:ring-2 focus:ring-orange-300 focus:border-orange-400 outline-none bg-white"
                    >
                    <p class="text-[10px] text-gray-400 mt-1">Masukkan nomor seri e-materai dari sistem eksternal atau biarkan terisi dari QR code gambar.</p>
                </div>

                {{-- Hidden Canvas for QR scanning --}}
                <canvas x-ref="qrCanvas" class="hidden"></canvas>
            </div>

            {{-- Footer Buttons --}}
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-end gap-3 rounded-b-xl">
                <button 
                    type="button" 
                    @click="closeModal()" 
                    :disabled="isSubmitting"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 shadow-sm rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-colors"
                >
                    Batal
                </button>
                <button 
                    type="submit" 
                    :disabled="!canSubmit()"
                    class="px-5 py-2.5 text-sm font-medium text-white shadow-sm rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-colors bg-orange-500 hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                >
                    <svg x-show="isSubmitting" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <span x-text="isSubmitting ? 'Menyimpan...' : (uploadMode === 'pdf' && pdfVerificationStatus === 'checking' ? 'Memverifikasi...' : (uploadMode === 'pdf' && pdfVerificationStatus === 'mismatch' ? 'Dokumen Tidak Cocok' : 'Terapkan E-Materai'))"></span>
                </button>
            </div>
        </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
    function emateraiModal() {
        return {
            show: false,
            contractId: null,
            contractNumber: '',
            currentEmateraiUrl: null,
            currentSerialNumber: '',
            hasEmateraiPdf: false,
            uploadUrl: '',
            removeUrl: '',

            uploadMode: 'pdf', // 'pdf' atau 'image'

            // Mode Image
            selectedFile: null,
            previewUrl: null,
            fileName: '',
            fileSize: '',

            // Mode PDF
            selectedPdf: null,
            pdfName: '',
            pdfSize: '',
            pdfVerificationStatus: null, // 'checking' | 'valid' | 'mismatch' | 'scanned' | null
            pdfVerificationMessage: '',

            serialNumber: '',
            scanning: false,
            qrSearched: false,
            qrDetected: false,
            qrRawData: '',
            isSubmitting: false,

            openModal(data) {
                this.contractId           = data.contract_id;
                this.contractNumber       = data.contract_number || ('Kontrak #' + data.contract_id);
                this.currentEmateraiUrl   = data.ematerai_url || null;
                this.currentSerialNumber = data.ematerai_serial_number || '';
                this.hasEmateraiPdf       = data.has_ematerai_pdf || false;
                this.uploadUrl            = data.upload_url || `/admin/contracts/${data.contract_id}/upload-ematerai`;
                this.removeUrl            = data.remove_url || `/admin/contracts/${data.contract_id}/remove-ematerai`;

                this.uploadMode   = this.hasEmateraiPdf ? 'pdf' : (this.currentEmateraiUrl ? 'image' : 'pdf');
                this.selectedFile = null;
                this.previewUrl   = null;
                this.fileName     = '';
                this.fileSize     = '';

                this.selectedPdf  = null;
                this.pdfName      = '';
                this.pdfSize      = '';
                this.pdfVerificationStatus = null;
                this.pdfVerificationMessage = '';

                this.serialNumber = this.currentSerialNumber;
                this.scanning     = false;
                this.qrSearched   = false;
                this.qrDetected   = false;
                this.qrRawData    = '';
                this.isSubmitting = false;

                if (this.$refs.fileInput) this.$refs.fileInput.value = '';
                if (this.$refs.pdfInput)  this.$refs.pdfInput.value = '';

                this.show = true;
            },

            switchMode(mode) {
                this.uploadMode = mode;
            },

            closeModal() {
                this.show = false;
            },

            notify(message, type = 'error', title = null) {
                if (window.showToast) {
                    window.showToast({
                        type: type,
                        title: title || (type === 'success' ? 'Berhasil!' : 'Perhatian'),
                        message: message
                    });
                } else {
                    alert(message);
                }
            },

            handlePdfChange(event) {
                const file = event.target.files[0];
                if (!file) return;

                if (file.type !== 'application/pdf') {
                    this.notify('File harus berupa dokumen PDF.', 'error');
                    return;
                }

                if (file.size > 20 * 1024 * 1024) {
                    this.notify('Ukuran file PDF maksimal 20MB.', 'error');
                    return;
                }

                this.selectedPdf = file;
                this.pdfName     = file.name;
                this.pdfSize     = (file.size / (1024 * 1024)).toFixed(2) + ' MB';

                this.verifyPdfContent(file);
            },

            async verifyPdfContent(file) {
                if (!window.pdfjsLib) {
                    this.pdfVerificationStatus = null;
                    return;
                }

                this.pdfVerificationStatus = 'checking';
                this.pdfVerificationMessage = 'Memverifikasi nomor dokumen pada file PDF...';

                try {
                    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    const arrayBuffer = await file.arrayBuffer();
                    const loadingTask = pdfjsLib.getDocument({ data: arrayBuffer });
                    const pdf = await loadingTask.promise;

                    let extractedText = '';
                    const pagesToScan = Math.min(pdf.numPages, 3);
                    for (let i = 1; i <= pagesToScan; i++) {
                        const page = await pdf.getPage(i);
                        const textContent = await page.getTextContent();
                        extractedText += textContent.items.map(it => it.str).join(' ') + ' ';
                    }

                    const normText = extractedText.toLowerCase().replace(/[^a-z0-9]/g, '');

                    if (normText.length < 30) {
                        this.pdfVerificationStatus = 'scanned';
                        this.pdfVerificationMessage = 'Dokumen terbaca sebagai scan/gambar tanpa teks digital. Verifikasi nomor otomatis dilewati.';
                        return;
                    }

                    const target = this.contractNumber ? this.contractNumber.toLowerCase().replace(/[^a-z0-9]/g, '') : '';

                    if (target.length >= 3 && normText.includes(target)) {
                        this.pdfVerificationStatus = 'valid';
                        this.pdfVerificationMessage = 'Nomor dokumen cocok (' + this.contractNumber + ').';
                    } else {
                        this.pdfVerificationStatus = 'mismatch';
                        this.pdfVerificationMessage = 'Perhatian: Nomor dokumen (' + (this.contractNumber || '-') + ') tidak ditemukan dalam file ini. Pastikan file tidak tertukar!';
                    }
                } catch (err) {
                    console.warn('PDF verification error:', err);
                    this.pdfVerificationStatus = null;
                }
            },

            handleFileChange(event) {
                const file = event.target.files[0];
                if (!file) return;

                if (!file.type.match('image.*')) {
                    this.notify('File harus berupa gambar (PNG/JPG).', 'error');
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    this.notify('Ukuran file maksimal 2MB.', 'error');
                    return;
                }

                this.selectedFile = file;
                this.fileName     = file.name;
                this.fileSize     = (file.size / 1024).toFixed(1) + ' KB';
                this.previewUrl   = URL.createObjectURL(file);

                this.scanQRCode(file);
            },

            scanQRCode(file) {
                this.scanning   = true;
                this.qrSearched = false;
                this.qrDetected = false;
                this.qrRawData  = '';

                const img = new Image();
                img.onload = () => {
                    const canvas = this.$refs.qrCanvas;
                    const ctx    = canvas.getContext('2d');
                    canvas.width  = img.width;
                    canvas.height = img.height;
                    ctx.drawImage(img, 0, 0);

                    const imageData = ctx.getImageData(0, 0, img.width, img.height);

                    if (typeof jsQR !== 'undefined') {
                        const code = jsQR(imageData.data, imageData.width, imageData.height, {
                            inversionAttempts: 'dontInvert',
                        });

                        this.scanning   = false;
                        this.qrSearched = true;

                        if (code && code.data) {
                            this.qrDetected = true;
                            this.qrRawData  = code.data;

                            let sn = code.data;
                            try {
                                if (code.data.startsWith('http')) {
                                    const urlObj = new URL(code.data);
                                    sn = urlObj.searchParams.get('sn') 
                                      || urlObj.searchParams.get('serial') 
                                      || urlObj.pathname.split('/').filter(Boolean).pop() 
                                      || code.data;
                                }
                            } catch (e) {
                                sn = code.data;
                            }

                            this.serialNumber = sn;
                        } else {
                            this.qrDetected = false;
                        }
                    } else {
                        this.scanning   = false;
                        this.qrSearched = true;
                        this.qrDetected = false;
                    }
                };

                img.onerror = () => {
                    this.scanning   = false;
                    this.qrSearched = true;
                    this.qrDetected = false;
                };

                img.src = this.previewUrl;
            },

            canSubmit() {
                if (this.isSubmitting) return false;

                if (this.uploadMode === 'pdf') {
                    if (!this.selectedPdf) return false;
                    // Blokir tombol jika verifikasi sedang berlangsung atau nomor dokumen tidak cocok
                    if (this.pdfVerificationStatus === 'checking' || this.pdfVerificationStatus === 'mismatch') {
                        return false;
                    }
                    return true;
                }

                if (this.uploadMode === 'image') {
                    if (!this.selectedFile) return false;
                    if (this.scanning) return false;
                    return true;
                }

                return false;
            },

            async handleSubmit(e) {
                if (!this.canSubmit()) {
                    e.preventDefault();
                    if (this.uploadMode === 'pdf' && this.pdfVerificationStatus === 'mismatch') {
                        this.notify('Upload dibatalkan: File PDF tidak cocok dengan nomor dokumen ' + (this.contractNumber || '') + '. Pastikan file tidak tertukar!', 'error', 'Verifikasi Gagal');
                    }
                    this.isSubmitting = false;
                    return;
                }

                e.preventDefault();
                this.isSubmitting = true;

                const form = e.target;
                const formData = new FormData(form);
                if (this.uploadMode === 'pdf' && this.selectedPdf) {
                    formData.set('ematerai_pdf', this.selectedPdf);
                }
                if (this.uploadMode === 'image' && this.selectedFile) {
                    formData.set('ematerai_image', this.selectedFile);
                }

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content 
                                   || document.querySelector('input[name="_token"]')?.value 
                                   || '';
                    const response = await fetch(this.uploadUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        }
                    });

                    let data = {};
                    try {
                        data = await response.json();
                    } catch (jsonErr) {
                        data = {
                            success: false,
                            message: 'Respon server (' + response.status + '): ' + (response.statusText || 'Terjadi kesalahan pada server.')
                        };
                    }

                    if (response.ok && data.success) {
                        this.notify(data.message || 'E-Materai berhasil dipasang!', 'success');
                        this.closeModal();
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join('\n') : 'Gagal mengunggah E-Materai.');
                        this.notify(errMsg, 'error', 'Gagal Memasang E-Materai');
                        this.isSubmitting = false;
                    }
                } catch (err) {
                    console.error('Upload error:', err);
                    this.notify('Terjadi kesalahan saat mengunggah E-Materai: ' + err.message, 'error');
                    this.isSubmitting = false;
                } finally {
                    // Pastikan tombol tidak pernah stuck loading jika modal masih terbuka
                    if (this.show) {
                        this.isSubmitting = false;
                    }
                }
            },

            async confirmRemove() {
                if (!confirm('Apakah Anda yakin ingin menghapus e-materai dari kontrak ini?')) {
                    return;
                }

                try {
                    const res = await fetch(this.removeUrl, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.notify(data.message || 'E-Materai berhasil dihapus.', 'success');
                        this.closeModal();
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        this.notify(data.message || 'Gagal menghapus E-Materai.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan saat menghapus E-Materai.', 'error');
                }
            }
        };
    }
</script>
