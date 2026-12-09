{{-- resources/views/layouts/admin/components/modal-contract-duration.blade.php --}}

<div x-show="showDurationModal" 
     x-cloak
     class="fixed inset-0 overflow-y-auto overflow-x-hidden flex items-center justify-center p-4"
     style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 99999; display: flex; align-items: center; justify-content: center; width: 100vw; height: 100vh;">
     
    {{-- Backdrop Overlay penuh --}}
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity"
         style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(17, 24, 39, 0.6); backdrop-filter: blur(4px); z-index: 99998;"
         x-show="showDurationModal"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="if(!durationSubmitting) closeDurationModal()"></div>
         
    <div class="relative w-full max-w-lg p-2 sm:p-4 mx-auto my-auto"
         style="position: relative; z-index: 99999; width: 100%; max-width: 32rem; margin: auto;"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
         
        {{-- Modal content --}}
        <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden flex flex-col"
             style="max-height: 85vh; display: flex; flex-direction: column;">
            
            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-amber-50 via-white to-orange-50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center text-amber-600 shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                            Update Durasi Kontrak (VO)
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 uppercase tracking-wider">Khusus Finance</span>
                        </h3>
                        <p class="text-xs text-gray-500">Sesuaikan tanggal berakhir kontrak (mis. promo free bulan)</p>
                    </div>
                </div>
                <button type="button" @click="closeDurationModal()" :disabled="durationSubmitting"
                        class="text-gray-400 bg-transparent hover:bg-gray-100 hover:text-gray-700 rounded-lg text-sm w-8 h-8 flex justify-center items-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            
            {{-- Body --}}
            <div class="p-6 space-y-4 overflow-y-auto flex-1" style="overflow-y: auto; flex: 1 1 auto; max-height: calc(85vh - 135px);">
                {{-- Info Ringkasan Kontrak --}}
                <div class="bg-gray-50 border border-gray-200/80 rounded-xl p-3.5 text-xs space-y-2">
                    <div class="flex justify-between items-start">
                        <span class="text-gray-500">No. Kontrak:</span>
                        <span class="font-semibold text-gray-800 font-mono text-right" x-text="durationForm.contract_number"></span>
                    </div>
                    <div class="flex justify-between items-start">
                        <span class="text-gray-500">Pelanggan:</span>
                        <span class="font-medium text-gray-800 text-right" x-text="durationForm.nama_lengkap"></span>
                    </div>
                    <div class="flex justify-between items-start">
                        <span class="text-gray-500">Tanggal Mulai:</span>
                        <span class="font-medium text-gray-700 text-right" x-text="formatDateId(durationForm.start_date)"></span>
                    </div>
                    <div class="flex justify-between items-start pt-1 border-t border-gray-200">
                        <span class="text-gray-500">Berlaku s/d Saat Ini:</span>
                        <span class="font-semibold text-orange-600 text-right" x-text="formatDateId(durationForm.current_end_date)"></span>
                    </div>
                </div>

                {{-- Pilihan Cepat Tambah Bulan Bonus --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Pilihan Cepat Tambah Bulan Bonus
                    </label>
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" @click="addBonusMonths(1)"
                                class="px-2.5 py-2 text-xs font-medium rounded-lg border border-gray-200 hover:border-amber-400 hover:bg-amber-50 text-gray-700 transition active:scale-95 text-center">
                            +1 Bulan
                        </button>
                        <button type="button" @click="addBonusMonths(2)"
                                class="px-2.5 py-2 text-xs font-medium rounded-lg border border-amber-300 bg-amber-50/50 hover:border-amber-500 hover:bg-amber-100 text-amber-900 transition active:scale-95 text-center">
                            +2 Bulan
                        </button>
                        <button type="button" @click="addBonusMonths(3)"
                                class="px-2.5 py-2 text-xs font-medium rounded-lg border border-gray-200 hover:border-amber-400 hover:bg-amber-50 text-gray-700 transition active:scale-95 text-center">
                            +3 Bulan
                        </button>
                        <button type="button" @click="addBonusMonths(6)"
                                class="px-2.5 py-2 text-xs font-medium rounded-lg border border-gray-200 hover:border-amber-400 hover:bg-amber-50 text-gray-700 transition active:scale-95 text-center">
                            +6 Bulan
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">Mengklik tombol akan otomatis menambahkan bulan dari tanggal berakhir saat ini.</p>
                </div>

                {{-- Tanggal Berakhir Baru --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Tanggal Berakhir Baru <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           x-model="durationForm.end_date"
                           class="w-full text-sm border border-gray-300 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 rounded-lg p-2.5 text-gray-800 font-medium transition">
                    <template x-if="computedDurationText">
                        <div class="mt-2 p-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-xs text-emerald-800 flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                Durasi baru: <strong x-text="computedDurationText"></strong>
                                <span class="text-emerald-600">(Berlaku s/d <span x-text="formatDateId(durationForm.end_date)"></span>)</span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Catatan Alasan Perubahan --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Catatan / Alasan Perubahan Durasi <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea x-model="durationForm.duration_notes"
                              rows="3"
                              placeholder="Contoh: Promo Sewa 1 Tahun Free 2 Bulan (Disetujui Finance/Management)"
                              class="w-full text-sm border border-gray-300 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 rounded-lg p-2.5 text-gray-800 transition"></textarea>
                    <p class="text-[11px] text-gray-400 mt-0.5">Catatan ini akan tersimpan sebagai riwayat audit perubahan kontrak.</p>
                </div>

                <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-xl text-xs text-amber-800 flex items-start gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Setelah disimpan, dokumen PDF lama akan di-reset dan di-generate ulang dengan durasi baru. Tanda tangan digital customer tetap utuh.</span>
                </div>
            </div>
            
            {{-- Footer --}}
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50/70">
                <button @click="closeDurationModal()" type="button" :disabled="durationSubmitting"
                        class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-xl transition-colors shadow-sm disabled:opacity-50">
                    Batal
                </button>
                <button @click="submitDurationUpdate()" type="button" :disabled="durationSubmitting || !durationForm.end_date"
                        class="px-5 py-2.5 text-xs font-semibold text-white bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 rounded-xl transition-all shadow-sm hover:shadow-md flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <template x-if="durationSubmitting">
                        <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </template>
                    <span x-text="durationSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                </button>
            </div>
            
        </div>
    </div>
</div>
