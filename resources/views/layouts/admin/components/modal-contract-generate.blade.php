{{-- resources/views/layouts/admin/components/modal-contract-generate.blade.php --}}

<div x-show="showContractModal" 
     x-cloak
     class="fixed inset-0 z-[70] overflow-y-auto overflow-x-hidden flex items-center justify-center p-4">
     
    {{-- Backdrop Overlay penuh --}}
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity"
         x-show="showContractModal"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closeContractModal()"></div>
         
    <div class="relative w-full max-w-2xl p-2 sm:p-4 mx-auto z-10"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
         
        {{-- Modal content --}}
        <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">
            
            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-purple-50 via-white to-orange-50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center text-purple-600 shadow-sm">
                        <i class="fas fa-file-contract text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">
                            Edit Legalitas & Terbitkan Kontrak (VO)
                        </h3>
                        <p class="text-xs text-gray-500">Lengkapi data perjanjian sebelum mencetak PDF Kontrak</p>
                    </div>
                </div>
                <button type="button" @click="closeContractModal()"
                        class="text-gray-400 bg-transparent hover:bg-gray-100 hover:text-gray-700 rounded-lg text-sm w-8 h-8 flex justify-center items-center transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            {{-- Body --}}
            <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                <div class="p-3.5 bg-blue-50/80 border border-blue-100 rounded-xl text-xs text-blue-800 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Data legalitas di bawah ini akan <strong>disimpan ke transaksi</strong> dan otomatis dicetak rapi pada dokumen PDF Kontrak Perjanjian.</span>
                </div>

                {{-- Banner Tipe Kontrak (Kontrak Baru vs Perpanjangan) --}}
                <div class="rounded-xl border p-4 transition shadow-sm"
                     :class="{
                         'bg-purple-50/90 border-purple-200': contractForm.is_renewal && (contractForm.parent_contract_id || contractForm.parent_contract_number),
                         'bg-amber-50/90 border-amber-300': contractForm.is_renewal && !contractForm.parent_contract_id && !contractForm.parent_contract_number,
                         'bg-emerald-50/90 border-emerald-200': !contractForm.is_renewal
                     }">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs text-white shrink-0 shadow-md mt-0.5"
                                 :class="{
                                     'bg-purple-600': contractForm.is_renewal && (contractForm.parent_contract_id || contractForm.parent_contract_number),
                                     'bg-amber-500': contractForm.is_renewal && !contractForm.parent_contract_id && !contractForm.parent_contract_number,
                                     'bg-emerald-600': !contractForm.is_renewal
                                 }">
                                <i class="fas text-sm" :class="contractForm.is_renewal ? 'fa-sync-alt' : 'fa-file-contract'"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h5 class="text-xs font-bold uppercase tracking-wide"
                                        :class="{
                                            'text-purple-900': contractForm.is_renewal && (contractForm.parent_contract_id || contractForm.parent_contract_number),
                                            'text-amber-900': contractForm.is_renewal && !contractForm.parent_contract_id && !contractForm.parent_contract_number,
                                            'text-emerald-900': !contractForm.is_renewal
                                        }"
                                        x-text="contractForm.is_renewal ? (contractForm.parent_contract_id || contractForm.parent_contract_number ? 'Tipe: Perpanjangan Kontrak (Terhubung)' : 'Tipe: Perpanjangan (Belum Tertaut Induk)') : 'Tipe: Kontrak Baru (Pertama Kali)'">
                                    </h5>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="{
                                              'bg-purple-200 text-purple-800': contractForm.is_renewal && (contractForm.parent_contract_id || contractForm.parent_contract_number),
                                              'bg-amber-200 text-amber-800': contractForm.is_renewal && !contractForm.parent_contract_id && !contractForm.parent_contract_number,
                                              'bg-emerald-200 text-emerald-800': !contractForm.is_renewal
                                          }"
                                          x-text="contractForm.is_renewal ? 'Renewal' : 'Master Baru'">
                                    </span>
                                </div>
                                <div class="text-xs mt-1"
                                   :class="{
                                       'text-purple-700': contractForm.is_renewal && (contractForm.parent_contract_id || contractForm.parent_contract_number),
                                       'text-amber-800': contractForm.is_renewal && !contractForm.parent_contract_id && !contractForm.parent_contract_number,
                                       'text-emerald-700': !contractForm.is_renewal
                                   }">
                                    <template x-if="contractForm.is_renewal && (contractForm.parent_contract_id || contractForm.parent_contract_number)">
                                        <span>
                                            Kontrak Induk: <strong class="font-mono text-purple-900" x-text="contractForm.parent_contract_number || ('ID #' + contractForm.parent_contract_id)"></strong>
                                        </span>
                                    </template>
                                    <template x-if="contractForm.is_renewal && !contractForm.parent_contract_id && !contractForm.parent_contract_number">
                                        <span>
                                            <span x-show="!contractForm.has_pending_master_draft">Kontrak ini ditandai sebagai perpanjangan tetapi belum memiliki nomor kontrak induk. Anda dapat memilih kontrak induk di bawah.</span>
                                            <span x-show="contractForm.has_pending_master_draft" class="text-amber-900 font-medium">Kontrak perpanjangan ini belum memiliki induk karena kontrak pertamanya belum digenerate.</span>
                                        </span>
                                    </template>
                                    <template x-if="!contractForm.is_renewal">
                                        <span>
                                            Dokumen ini akan diterbitkan sebagai kontrak induk utama pertama untuk pelanggan ini.
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Toggle Opsi / Ubah Tipe --}}
                        <div class="flex items-center gap-1.5 shrink-0">
                            <template x-if="!contractForm.is_renewal">
                                <button type="button"
                                        @click="contractForm.is_renewal = true; showParentSelector = true"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-purple-700 bg-white border border-purple-300 hover:bg-purple-50 rounded-lg transition shadow-sm">
                                    <i class="fas fa-sync-alt text-[10px]"></i> Ubah ke Perpanjangan
                                </button>
                            </template>
                            <template x-if="contractForm.is_renewal">
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            @click="showParentSelector = !showParentSelector"
                                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition shadow-sm bg-white"
                                            :class="showParentSelector ? 'border border-gray-400 text-gray-700' : 'border border-purple-300 text-purple-700 hover:bg-purple-50'"
                                            x-text="showParentSelector ? 'Tutup Pilihan' : (contractForm.parent_contract_id ? 'Ubah Induk' : 'Pilih Kontrak Induk')">
                                    </button>
                                    <button type="button"
                                            @click="contractForm.is_renewal = false; contractForm.parent_contract_id = null; contractForm.parent_contract_number = ''; showParentSelector = false"
                                            class="px-2 py-1 text-[11px] font-medium text-gray-500 hover:text-rose-600 rounded-lg transition"
                                            title="Ubah menjadi kontrak baru">
                                        Jadikan Baru
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Highlight Peringatan jika Kontrak Baru Belum Digenerate --}}
                    <template x-if="contractForm.is_renewal && contractForm.has_pending_master_draft">
                        <div class="mt-3 p-3 bg-amber-100 border border-amber-300 rounded-lg text-amber-900 text-xs flex items-start gap-2.5 shadow-sm">
                            <i class="fas fa-exclamation-triangle text-amber-700 mt-0.5 text-base shrink-0"></i>
                            <div class="space-y-1">
                                <div class="font-bold text-amber-950">Perhatian: Draf Kontrak Baru Belum Diterbitkan!</div>
                                <div class="text-[11px] text-amber-900 leading-relaxed">
                                    Pelanggan ini terdeteksi memiliki draf <strong>Kontrak Baru (Pertama Kali)</strong> dengan Order ID: <code class="bg-amber-200/90 font-mono font-bold px-1.5 py-0.5 rounded text-amber-950" x-text="contractForm.pending_master_order_id"></code> yang masih berstatus antre di tabel draft.
                                </div>
                                <div class="text-[11px] text-amber-800 font-medium bg-amber-50/70 p-2 rounded border border-amber-200 mt-1">
                                    💡 <strong>Langkah yang Disarankan:</strong><br>
                                    1. Tutup modal ini.<br>
                                    2. Klik tombol <strong>Generate</strong> pada baris Kontrak Baru (Order ID di atas) terlebih dahulu.<br>
                                    3. Setelah Kontrak Baru terbit dan memiliki nomor resmi, kembali ke baris perpanjangan ini untuk digenerate.
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Section Pencarian Kontrak Induk (Collapsible) --}}
                    <div x-show="showParentSelector" x-transition class="mt-3 pt-3 border-t border-purple-200">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Pilih Kontrak Induk Aktif:
                        </label>
                        <div class="relative">
                            <input type="text"
                                   x-model="parentSearchQuery"
                                   @input.debounce.300ms="searchParentForModal()"
                                   placeholder="Ketik minimal 2 huruf untuk mencari (No. Kontrak, Nama PT, atau NIK)..."
                                   class="w-full text-xs border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2 text-gray-800">
                            <template x-if="isSearchingParent">
                                <div class="absolute right-2.5 top-2.5">
                                    <svg class="animate-spin w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                </div>
                            </template>
                        </div>

                        {{-- Hasil Pencarian Kontrak Induk --}}
                        <div x-show="parentSearchResults.length > 0" class="mt-2 max-h-40 overflow-y-auto border border-gray-200 rounded-lg bg-white shadow-sm divide-y divide-gray-100">
                            <template x-for="item in parentSearchResults" :key="item.id">
                                <div @click="selectParentForModal(item)"
                                     class="p-2.5 hover:bg-purple-50 cursor-pointer transition text-xs flex items-center justify-between">
                                    <div>
                                        <div class="font-bold text-gray-900 font-mono text-[11px]" x-text="item.contract_number"></div>
                                        <div class="text-gray-600 font-medium text-[11px]" x-text="item.company_name + ' (' + item.nama_lengkap + ')'"></div>
                                        <div class="text-[10px] text-gray-400" x-text="'Tgl: ' + (item.contract_date || '-') + ' | Status: ' + (item.status || '-')"></div>
                                    </div>
                                    <button type="button" class="px-2.5 py-1 text-[11px] font-semibold text-purple-700 bg-purple-100 hover:bg-purple-200 rounded-lg">
                                        Pilih
                                    </button>
                                </div>
                            </template>
                        </div>

                        {{-- Fallback Manual: Masukkan No. Kontrak Fisik / Lama --}}
                        <div class="mt-3 pt-2.5 border-t border-purple-200">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">
                                Atau ketik manual No. Kontrak Induk (Fisik / Dokumen Offline):
                            </label>
                            <input type="text"
                                   x-model="contractForm.parent_contract_number"
                                   placeholder="Contoh: 001/VO-PK/URBAN/III/2025"
                                   class="w-full text-xs border border-gray-300 focus:border-purple-500 rounded-lg p-2 font-mono text-gray-800">
                            <p class="text-[10px] text-gray-400 mt-0.5">Gunakan opsi ini jika kontrak pertama dibuat sebelum sistem aplikasi ada.</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Tanggal Kontrak --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Tanggal Kontrak <span class="text-red-500">*</span>
                        </label>
                        <input type="date" 
                               x-model="contractForm.contract_date"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 font-medium transition">
                    </div>

                    {{-- Jenis Badan Usaha --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Jenis Badan Usaha (Klausul Pihak Kedua)
                        </label>
                        <select x-model="contractForm.entity_type"
                                class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition bg-white">
                            <option value="">-- Deteksi Otomatis dari Nama Perusahaan --</option>
                            <option value="pt">PT (Perseroan Terbatas)</option>
                            <option value="cv">CV (Persekutuan Komanditer)</option>
                            <option value="pt_perorangan">PT Perorangan / Perseroan Perorangan (UMK)</option>
                            <option value="perorangan">Perorangan (Pribadi / Usaha Perorangan)</option>
                            <option value="koperasi">Koperasi</option>
                            <option value="persekutuan_perdata">Persekutuan Perdata</option>
                            <option value="firma">Firma (Fa)</option>
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1">Menentukan klausul legalitas dan kedudukan penanggung jawab pada Pihak Kedua di PDF kontrak.</p>
                    </div>

                    {{-- Nama Perusahaan / Badan Usaha --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Nama Perusahaan / Badan Usaha <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               x-model="contractForm.company_name"
                               placeholder="Contoh: PT. MAJU JAYA atau CV. NUSA TECH SOLUTION"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                        <p class="text-[11px] text-gray-400 mt-1">Sertakan tipe badan usaha di nama jika ada, atau pilih Jenis Badan Usaha di atas.</p>
                    </div>

                    {{-- Nama PIC / Direktur --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Nama Penanggung Jawab / Direktur (PIC) <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               x-model="contractForm.nama_lengkap"
                               placeholder="Nama lengkap direktur / PIC"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                        <p class="text-[11px] text-gray-400 mt-1">Muncul di klausul <em>"diwakili secara sah oleh..."</em></p>
                    </div>

                    {{-- Jabatan Penanggung Jawab --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Jabatan Penanggung Jawab (Opsional)
                        </label>
                        <input type="text"
                               x-model="contractForm.representative_position"
                               maxlength="100"
                               placeholder="Contoh: Direktur, Komisaris, atau Pemilik Usaha"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                        <p class="text-[11px] text-gray-400 mt-1">Tampil di pembuka Pihak Kedua &amp; bagian tanda tangan kontrak.</p>
                    </div>

                    {{-- Jenis Identitas Penanggung Jawab --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Jenis Identitas Penanggung Jawab
                        </label>
                        <select x-model="contractForm.identity_type"
                                class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                            <option value="ktp">KTP</option>
                            <option value="sim">SIM</option>
                            <option value="passport">Paspor</option>
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1">Menentukan penyebutan identitas pada klausul kontrak.</p>
                    </div>

                    {{-- Nomor Identitas (dinamis sesuai jenis) --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            <span x-text="contractIdentityLabel"></span> Penanggung Jawab
                        </label>
                        <input type="text"
                               x-model="contractForm.nik"
                               :placeholder="contractIdentityPlaceholder"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                    </div>

                    {{-- NPWP --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            NPWP Perusahaan / Penanggung Jawab
                        </label>
                        <input type="text" 
                               x-model="contractForm.npwp"
                               placeholder="Contoh: 01.234.567.8-901.000"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                    </div>

                    {{-- Bidang Usaha --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Bidang Usaha
                        </label>
                        <input type="text" 
                               x-model="contractForm.business_field"
                               placeholder="Contoh: Jasa IT / Perdagangan Umum"
                               class="w-full text-sm border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 rounded-lg p-2.5 text-gray-800 transition">
                    </div>
                </div>
            </div>
            
            {{-- Footer --}}
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50/70">
                <button @click="closeContractModal()" type="button"
                        class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-xl transition-colors shadow-sm">
                    Batal
                </button>
                <button @click="generateContract()" type="button"
                        class="px-5 py-2.5 text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 rounded-xl transition-colors shadow-md flex items-center gap-2">
                    <i class="fas fa-print"></i> Simpan & Terbitkan PDF
                </button>
            </div>
            
        </div>
    </div>
</div>
