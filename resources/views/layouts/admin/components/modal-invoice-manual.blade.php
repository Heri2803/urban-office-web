{{-- resources/views/layouts/admin/components/modal-invoice-manual.blade.php --}}
<div x-show="showManualModal"
     class="fixed inset-0 z-[1050] overflow-y-auto"
     aria-labelledby="modal-title" role="dialog" aria-modal="true"
     x-cloak>
     
    {{-- Backdrop --}}
    <div x-show="showManualModal"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 transition-opacity"
         style="background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         @click="showManualModal = false"></div>

    <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
        {{-- Modal Panel --}}
        <div x-show="showManualModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-3xl border border-gray-100">
             
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h5 class="text-lg font-bold text-gray-900 flex items-center gap-2" id="modal-title">
                    <i class="fas fa-hand-pointer text-blue-600"></i>
                    Input Invoice Manual
                </h5>
                <button type="button" @click="showManualModal = false" :disabled="loading" class="text-gray-400 text-lg hover:text-gray-500 hover:bg-gray-100 rounded-lg p-1.5 transition-colors focus:outline-none">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            {{-- Success Message --}}
            <div x-show="successMessage" class="mx-6 mt-4 p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50 border border-green-200 flex items-center" x-cloak>
                <i class="fas fa-check-circle mr-2 text-green-600"></i>
                <span x-text="successMessage"></span>
            </div>

            {{-- Error Message --}}
            <div x-show="error" class="mx-6 mt-4 p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 border border-red-200 flex items-center" x-cloak>
                <i class="fas fa-exclamation-circle mr-2 text-red-600"></i>
                <span x-text="error"></span>
            </div>

            <form @submit.prevent="submitManualForm">
                <div class="px-6 py-4">
                    {{-- Loading Overlay --}}
                    <div x-show="loading" class="flex flex-col items-center justify-center py-12">
                        <svg class="animate-spin -ml-1 mr-3 h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="mt-4 text-sm text-gray-500 font-medium">Menyimpan data invoice...</p>
                    </div>

                    <div x-show="!loading">
                        {{-- Auto-Fill dari Dokumen Kontrak PDF (Legacy / Perpanjangan) --}}
                        <div class="mb-6 p-4 bg-gradient-to-r from-blue-50/70 via-indigo-50/40 to-slate-50 border border-blue-200/80 rounded-xl">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-bold shadow-sm">
                                        <i class="fas fa-file-pdf"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-xs font-bold text-gray-900">Auto-Fill dari Dokumen Kontrak PDF</h6>
                                        <p class="text-[11px] text-gray-500">Unggah kontrak lama / perpanjangan untuk membaca data & pencocokan kontrak induk otomatis</p>
                                    </div>
                                </div>
                                <template x-if="parsingPdf">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-medium text-blue-700 bg-blue-100 rounded-full animate-pulse">
                                        <svg class="animate-spin w-3 h-3 text-blue-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                        Mengekstrak PDF...
                                    </span>
                                </template>
                            </div>

                            {{-- File Dropzone --}}
                            <div class="mt-2">
                                <input type="file"
                                       x-ref="pdfAutofillInput"
                                       @change="uploadAndParsePdf($event)"
                                       accept="application/pdf"
                                       class="hidden">
                                <div @click="$refs.pdfAutofillInput.click()"
                                     class="border-2 border-dashed border-blue-300 hover:border-blue-500 hover:bg-blue-50/50 rounded-lg p-3 text-center cursor-pointer transition flex items-center justify-center gap-2 bg-white">
                                    <svg class="w-5 h-5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                    </svg>
                                    <span class="text-xs font-medium text-blue-700">Pilih / Seret Dokumen PDF Kontrak di Sini (Maks. 15MB)</span>
                                </div>
                            </div>

                            {{-- Parse Status Banner --}}
                            <template x-if="parseStatus">
                                <div class="mt-2.5 p-3 rounded-lg text-xs flex items-start gap-2.5 transition"
                                     :class="{
                                         'bg-emerald-50 border border-emerald-200 text-emerald-800': parseStatus.type === 'success',
                                         'bg-amber-50 border border-amber-300 text-amber-800': parseStatus.type === 'warning',
                                         'bg-red-50 border border-red-200 text-red-800': parseStatus.type === 'error'
                                     }">
                                    <i class="mt-0.5 text-xs shrink-0"
                                       :class="{
                                           'fas fa-check-circle text-emerald-600': parseStatus.type === 'success',
                                           'fas fa-exclamation-triangle text-amber-600': parseStatus.type === 'warning',
                                           'fas fa-times-circle text-red-600': parseStatus.type === 'error'
                                       }"></i>
                                    <div class="min-w-0">
                                        <p class="font-semibold" x-text="parseStatus.title"></p>
                                        <p class="text-[11px] mt-0.5 leading-relaxed" x-text="parseStatus.message"></p>
                                    </div>
                                </div>
                            </template>

                            {{-- Duplicate Contract Detection Alert Banner --}}
                            <template x-if="$data.duplicateContract">
                                <div class="mt-3 p-4 bg-gradient-to-r from-amber-50 via-rose-50 to-orange-50 border-2 border-rose-300 rounded-xl shadow-sm">
                                    <div class="flex items-start gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 shadow-md">
                                            <i class="fas fa-exclamation-triangle text-lg animate-bounce"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                                <h5 class="text-xs font-bold text-rose-900 uppercase tracking-wide flex items-center gap-1.5">
                                                    <span>Peringatan: Dokumen Terdeteksi Sudah Terdaftar (Potensi Duplikat)</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-200 text-rose-800" x-text="($data.duplicateContract?.confidence || 100) + '% Cocok'"></span>
                                                </h5>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                                      :class="{
                                                          'bg-emerald-100 text-emerald-800 border border-emerald-300': $data.duplicateContract?.status === 'active',
                                                          'bg-amber-100 text-amber-800 border border-amber-300': $data.duplicateContract?.status === 'draft',
                                                          'bg-blue-100 text-blue-800 border border-blue-300': $data.duplicateContract?.status === 'renewed',
                                                          'bg-gray-100 text-gray-800 border border-gray-300': !['active', 'draft', 'renewed'].includes($data.duplicateContract?.status)
                                                      }"
                                                      x-text="$data.duplicateContract?.status_label">
                                                </span>
                                            </div>

                                            <p class="text-xs text-rose-800 mt-1 font-medium" x-text="$data.duplicateContract?.match_reason"></p>

                                            {{-- Detail Box Data yang Sudah Ada --}}
                                            <div class="mt-3 bg-white/90 border border-rose-200 rounded-lg p-3 text-xs grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2.5">
                                                <div>
                                                    <span class="text-gray-500 block text-[10px]">No. Kontrak / ID:</span>
                                                    <strong class="text-gray-900 font-mono text-[11px] truncate block" x-text="$data.duplicateContract?.contract_number"></strong>
                                                </div>
                                                <div>
                                                    <span class="text-gray-500 block text-[10px]">No. Invoice:</span>
                                                    <strong class="text-blue-700 font-mono text-[11px] truncate block" x-text="$data.duplicateContract?.invoice_number"></strong>
                                                </div>
                                                <div>
                                                    <span class="text-gray-500 block text-[10px]">Perusahaan / Klien:</span>
                                                    <strong class="text-gray-900 truncate block text-[11px]" x-text="($data.duplicateContract?.company_name || '-') + ' (' + ($data.duplicateContract?.nama_lengkap || '-') + ')'"></strong>
                                                </div>
                                                <div>
                                                    <span class="text-gray-500 block text-[10px]">Periode Sewa:</span>
                                                    <strong class="text-gray-900 text-[11px]" x-text="($data.duplicateContract?.start_date || '') + ' s/d ' + ($data.duplicateContract?.end_date || '')"></strong>
                                                </div>
                                            </div>

                                            {{-- Aksi Cek Kontrak / Invoice & Bypass Checkbox --}}
                                            <div class="mt-3 pt-2.5 border-t border-rose-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <template x-if="$data.duplicateContract?.invoice_url">
                                                        <a :href="$data.duplicateContract.invoice_url" target="_blank"
                                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-blue-700 bg-blue-100 hover:bg-blue-200 rounded-lg transition">
                                                            <i class="fas fa-file-invoice"></i> Buka Invoice Terdaftar
                                                            <i class="fas fa-external-link-alt text-[10px]"></i>
                                                        </a>
                                                    </template>
                                                    <template x-if="$data.duplicateContract?.download_url">
                                                        <a :href="$data.duplicateContract.download_url" target="_blank"
                                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-100 hover:bg-rose-200 rounded-lg transition">
                                                            <i class="fas fa-download"></i> Unduh Kontrak Terdaftar
                                                        </a>
                                                    </template>
                                                </div>

                                                <label class="inline-flex items-center gap-2 cursor-pointer bg-white/80 px-2.5 py-1 rounded-lg border border-rose-300 hover:bg-white select-none">
                                                    <input type="checkbox"
                                                           x-model="allowDuplicateSubmit"
                                                           class="rounded border-rose-300 text-rose-600 focus:ring-rose-500 h-4 w-4">
                                                    <span class="text-xs font-medium text-rose-900">
                                                        Saya mengerti, tetap buat invoice duplikat
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Customer Info --}}
                        <h6 class="text-sm font-semibold text-gray-900 mb-4 border-b border-gray-100 pb-2">Data Customer</h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="manual-invoice-customer-name" class="block text-sm font-medium text-gray-700 mb-1">
                                    Nama Lengkap / Penanggung Jawab <span class="text-red-500">*</span>
                                </label>
                                <input type="text"
                                       id="manual-invoice-customer-name"
                                       x-model="manualForm.nama_lengkap"
                                       placeholder="Nama lengkap penyewa atau penanggung jawab"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.nama_lengkap ? 'border-red-300' : 'border-gray-300'"
                                       required>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.nama_lengkap" x-text="errors.nama_lengkap?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Telepon <span class="text-red-500">*</span>
                                </label>
                                <input type="text"
                                       x-model="manualForm.phone"
                                       placeholder="Contoh: 081234567890"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.phone ? 'border-red-300' : 'border-gray-300'"
                                       required>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.phone" x-text="errors.phone?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Email <span class="text-red-500">*</span>
                                </label>
                                <input type="email"
                                       x-model="manualForm.email"
                                       placeholder="customer@example.com"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.email ? 'border-red-300' : 'border-gray-300'"
                                       required>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.email" x-text="errors.email?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Badan Usaha</label>
                                <select x-model="manualForm.entity_type"
                                        @change="updateFullCompanyName()"
                                        class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        :class="errors.entity_type ? 'border-red-300' : 'border-gray-300'">
                                    <option value="">-- Pilih Jenis Badan Usaha --</option>
                                    <option value="pt">PT (Perseroan Terbatas)</option>
                                    <option value="cv">CV (Persekutuan Komanditer)</option>
                                    <option value="pt_perorangan">PT Perorangan / Perseroan Perorangan</option>
                                    <option value="perorangan">Perorangan (Pribadi)</option>
                                    <option value="koperasi">Koperasi</option>
                                    <option value="persekutuan_perdata">Persekutuan Perdata</option>
                                    <option value="firma">Firma (Fa)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Perusahaan</label>
                                <div class="relative flex items-center border rounded-lg overflow-hidden shadow-sm focus-within:ring-1 focus-within:ring-blue-500 focus-within:border-blue-500 bg-white"
                                     :class="errors.company_name ? 'border-red-300' : 'border-gray-300'">
                                    <template x-if="entityPrefix">
                                        <span class="px-2.5 py-2 text-xs font-bold text-blue-700 bg-blue-50 border-r border-blue-200 shrink-0 select-none" x-text="entityPrefix"></span>
                                    </template>
                                    <input type="text"
                                           x-model="manualForm.company_core_name"
                                           @input="updateFullCompanyName()"
                                           :placeholder="entityPrefix ? 'Nama PT / CV (tanpa prefix)' : (manualForm.entity_type === 'perorangan' ? 'Nama usaha / brand (atau nama lengkap)' : 'Nama Perusahaan')"
                                           class="w-full text-sm border-0 focus:ring-0 focus:outline-none p-2 bg-transparent">
                                </div>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.company_name" x-text="errors.company_name?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Bidang Usaha</label>
                                <input type="text"
                                       x-model="manualForm.business_field"
                                       placeholder="Contoh: Perdagangan, Jasa Konsultan, F&B"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.business_field ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.business_field" x-text="errors.business_field?.[0]"></p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Identitas</label>
                                <select x-model="manualForm.identity_type"
                                        class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        :class="errors.identity_type ? 'border-red-300' : 'border-gray-300'">
                                    <option value="ktp">KTP</option>
                                    <option value="sim">SIM</option>
                                    <option value="passport">Paspor</option>
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.identity_type" x-text="errors.identity_type?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <span x-text="identityLabel"></span> <span class="text-xs text-gray-400">(Opsional)</span>
                                </label>
                                <input type="text"
                                       x-model="manualForm.nik"
                                       :placeholder="identityPlaceholder"
                                       maxlength="30"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.nik ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.nik" x-text="errors.nik?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">NPWP (Opsional)</label>
                                <input type="text"
                                       x-model="manualForm.npwp"
                                       placeholder="Nomor Pokok Wajib Pajak"
                                       maxlength="50"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.npwp ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.npwp" x-text="errors.npwp?.[0]"></p>
                            </div>

                            <div x-show="['Private Office', 'Virtual Office'].includes(manualForm.room_type)">
                                <label for="manual-invoice-representative-position" class="block text-sm font-medium text-gray-700 mb-1">Jabatan Penanggung Jawab (Opsional)</label>
                                <input type="text"
                                       id="manual-invoice-representative-position"
                                       x-model="manualForm.representative_position"
                                       placeholder="Contoh: Direktur, Pemilik Usaha, atau Penyewa"
                                       maxlength="100"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.representative_position ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.representative_position" x-text="errors.representative_position?.[0]"></p>
                            </div>

                            <div class="md:col-span-2" x-show="manualForm.room_type === 'Private Office'">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Domisili / Perusahaan (Opsional)</label>
                                <input type="text"
                                       x-model="manualForm.company_address"
                                       placeholder="Alamat lengkap domisili perusahaan atau penyewa untuk komparisi kontrak"
                                       maxlength="1000"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.company_address ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.company_address" x-text="errors.company_address?.[0]"></p>
                            </div>
                        </div>

                        {{-- Sewa Info --}}
                        <h6 class="text-sm font-semibold text-gray-900 mb-4 mt-8 border-b border-gray-100 pb-2">Detail Sewa</h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Kota <span class="text-red-500">*</span>
                                </label>
                                <select x-model="manualForm.city_id"
                                        class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        :class="errors.city_id ? 'border-red-300' : 'border-gray-300'"
                                        required>
                                    <option value="">Pilih Kota</option>
                                    <template x-for="city in cities" :key="city.id">
                                        <option :value="city.id" x-text="city.name"></option>
                                    </template>
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.city_id" x-text="errors.city_id?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Lokasi <span class="text-red-500">*</span>
                                </label>
                                <select x-model="manualForm.location_id"
                                        class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                                        :class="errors.location_id ? 'border-red-300' : 'border-gray-300'"
                                        :disabled="!manualForm.city_id"
                                        required>
                                    <option value="">Pilih Lokasi</option>
                                    <template x-for="loc in filteredLocations" :key="loc.id">
                                        <option :value="loc.id" x-text="loc.name"></option>
                                    </template>
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.location_id" x-text="errors.location_id?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Tipe Ruangan <span class="text-red-500">*</span>
                                </label>
                                <select x-model="manualForm.room_type"
                                        class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        :class="errors.room_type ? 'border-red-300' : 'border-gray-300'"
                                        required>
                                    <option value="">Pilih Tipe</option>
                                    <option value="Virtual Office">Virtual Office</option>
                                    <option value="Private Office">Private Office</option>
                                    <option value="Meeting Room">Meeting Room</option>
                                    <option value="Coworking Space">Coworking Space</option>
                                    <option value="Sharing Room">Sharing Room</option>
                                    <option value="Event Space">Event Space</option>
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.room_type" x-text="errors.room_type?.[0]"></p>
                            </div>

                            <div x-show="['Private Office', 'Meeting Room', 'Sharing Room'].includes(manualForm.room_type)">
                                <label class="block text-sm font-medium text-black mb-1">
                                    Ruangan <span class="text-xs text-gray-500">(Spesifik)</span> <span class="text-red-500" x-show="manualForm.room_type === 'Private Office'">*</span>
                                </label>
                                <select x-model="manualForm.room_id"
                                    class="w-full text-sm text-gray-900 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                                    :class="errors.room_id ? 'border-red-300' : 'border-gray-300'"
                                    :disabled="!manualForm.location_id"
                                    :required="manualForm.room_type === 'Private Office'">
                                    <option value="">Pilih Ruangan</option>
                                    <template x-for="room in filteredRooms" :key="room.id">
                                        <option :value="room.id" x-text="room.name"></option>
                                    </template>
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.room_id" x-text="errors.room_id?.[0]"></p>

                                {{-- Badge Info Bentrok Jadwal Unit PO --}}
                                <div x-show="poRoomConflicts.length > 0"
                                     x-cloak
                                     class="mt-2 p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
                                    <div class="font-bold flex items-center gap-1.5 text-rose-900">
                                        <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Bentrok Jadwal Ruangan</span>
                                    </div>
                                    <p class="text-[11px] leading-snug">Unit ini tidak tersedia pada periode pilihan Anda karena terpakai:</p>
                                    <ul class="space-y-0.5 pl-4 list-disc text-[11px] font-medium">
                                        <template x-for="(conf, idx) in poRoomConflicts" :key="idx">
                                            <li x-text="conf.start_date && conf.end_date ? (formatShortDate(conf.start_date) + ' s/d ' + formatShortDate(conf.end_date) + ' (' + conf.reason + ')') : conf.reason"></li>
                                        </template>
                                    </ul>
                                </div>

                                {{-- Info jadwal unit sebelum tanggal mulai dipilih --}}
                                <div x-show="!manualForm.booking_date && poRoomUpcomingSchedule.length > 0"
                                     x-cloak
                                     class="mt-2 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                                    <div class="font-semibold flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Info Jadwal Terisi Ruangan Ini</span>
                                    </div>
                                    <ul class="space-y-0.5 pl-4 list-disc text-[11px]">
                                        <template x-for="(occ, idx) in poRoomUpcomingSchedule" :key="idx">
                                            <li x-text="occ.start_date && occ.end_date ? (formatShortDate(occ.start_date) + ' s/d ' + formatShortDate(occ.end_date) + ' (' + occ.reason + ')') : occ.reason"></li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <div x-show="['Meeting Room', 'Coworking Space', 'Event Space', 'Private Office', 'Sharing Room'].includes(manualForm.room_type)">
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Jumlah Pax/Orang <span class="text-red-500">*</span>
                                </label>
                                <input type="number" min="1"
                                       x-model="manualForm.jumlah_orang"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.jumlah_orang ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.jumlah_orang" x-text="errors.jumlah_orang?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Tanggal Mulai <span class="text-red-500">*</span>
                                </label>
                                <input type="date"
                                       x-model="manualForm.booking_date"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.booking_date ? 'border-red-300' : 'border-gray-300'"
                                       required>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.booking_date" x-text="errors.booking_date?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai</label>
                                <input type="time"
                                       x-model="manualForm.start_time"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.start_time ? 'border-red-300' : 'border-gray-300'">
                                <p class="mt-1 text-xs text-red-600" x-show="errors.start_time" x-text="errors.start_time?.[0]"></p>
                            </div>
                        </div>

                        <!-- Durasi & Atribut Tambahan -->
                        <div x-show="manualForm.room_type" class="mt-4 p-4 bg-blue-50 border border-blue-100 rounded-lg">
                            <h6 class="text-sm font-semibold text-blue-900 mb-3 border-b border-blue-200 pb-2">Spesifikasi Layanan</h6>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            
                                <!-- Virtual Office Specific -->
                                <template x-if="manualForm.room_type === 'Virtual Office'">
                                    <div class="col-span-1 md:col-span-2 space-y-4">
                                        {{-- Pilihan Tipe Kontrak: Baru vs Perpanjangan --}}
                                        <div class="p-3 bg-white border border-blue-200 rounded-xl shadow-sm">
                                            <label class="block text-xs font-semibold text-gray-700 mb-2">
                                                Tipe Kontrak Virtual Office <span class="text-red-500">*</span>
                                            </label>
                                            <div class="flex gap-4 items-center">
                                                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                                    <input type="radio" 
                                                           name="vo_renewal_selector"
                                                           :checked="!manualForm.is_renewal || manualForm.is_renewal === 'false' || manualForm.is_renewal === 0" 
                                                           @change="manualForm.is_renewal = false; clearParentForInvoice()"
                                                           class="text-blue-600 focus:ring-blue-500">
                                                    <span>Kontrak Baru (Pertama Kali)</span>
                                                </label>
                                                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-purple-700 font-semibold">
                                                    <input type="radio" 
                                                           name="vo_renewal_selector"
                                                           :checked="manualForm.is_renewal === true || manualForm.is_renewal === 'true' || manualForm.is_renewal === 1" 
                                                           @change="manualForm.is_renewal = true; manualForm.deposit = '0'"
                                                           class="text-purple-600 focus:ring-purple-500">
                                                    <span>Kontrak Perpanjangan (Renewal)</span>
                                                </label>
                                            </div>
                                        </div>

                                        {{-- Bagian Penautan Kontrak Induk (Hanya jika Perpanjangan) --}}
                                        <div x-show="Boolean(manualForm.is_renewal) && manualForm.is_renewal !== 'false' && manualForm.is_renewal !== 0"
                                             x-cloak
                                             x-transition:enter="transition ease-out duration-200"
                                             x-transition:enter-start="opacity-0 -translate-y-2"
                                             x-transition:enter-end="opacity-100 translate-y-0"
                                             x-transition:leave="transition ease-in duration-150"
                                             x-transition:leave-start="opacity-100 translate-y-0"
                                             x-transition:leave-end="opacity-0 -translate-y-2"
                                             class="p-4 bg-purple-50/70 border border-purple-200 rounded-xl space-y-3">
                                            <div class="flex items-center justify-between">
                                                <h6 class="text-xs font-bold text-purple-900 flex items-center gap-1.5">
                                                    <i class="fas fa-link text-purple-600"></i>
                                                    Tautkan Kontrak Induk (Master Contract)
                                                </h6>
                                                <span class="text-[10px] text-purple-600 font-medium">Uang deposit perpanjangan otomatis Rp 0</span>
                                            </div>

                                            {{-- Jika Kontrak Induk Sudah Terpilih --}}
                                            <template x-if="manualForm.parent_contract_id">
                                                <div class="p-3 bg-white border border-emerald-300 rounded-lg flex items-center justify-between gap-3 shadow-sm">
                                                    <div class="min-w-0">
                                                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-full mb-0.5">
                                                            ✅ Kontrak Induk Terpilih
                                                        </span>
                                                        <p class="text-xs font-bold text-gray-900 font-mono truncate" x-text="manualForm.parent_contract_display"></p>
                                                    </div>
                                                    <button type="button" @click="clearParentForInvoice()" class="text-xs text-red-600 hover:text-red-700 font-medium px-2 py-1 bg-red-50 border border-red-200 rounded-md shrink-0">
                                                        Ganti
                                                    </button>
                                                </div>
                                            </template>

                                            {{-- Jika Kontrak Induk Belum Terpilih --}}
                                            <template x-if="!manualForm.parent_contract_id">
                                                <div class="space-y-2">
                                                    <div class="relative">
                                                        <input type="text"
                                                               x-model="parentSearchQuery"
                                                               @input.debounce.300ms="searchParentsForInvoice()"
                                                               placeholder="Cari kontrak induk berdasarkan nama perusahaan / no. kontrak..."
                                                               class="w-full text-xs border border-purple-300 rounded-lg px-3 py-2 pr-8 focus:ring-purple-400 focus:border-purple-400 bg-white">
                                                        <div class="absolute right-2.5 top-2 text-gray-400">
                                                            <svg x-show="!isSearchingParent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                            <svg x-show="isSearchingParent" class="animate-spin w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                                        </div>
                                                    </div>

                                                    {{-- Hasil Pencarian Kontrak Induk --}}
                                                    <template x-if="parentSearchResults.length > 0">
                                                        <div class="border border-purple-200 rounded-lg max-h-40 overflow-y-auto divide-y divide-gray-100 bg-white shadow-sm">
                                                            <template x-for="item in parentSearchResults" :key="item.id">
                                                                <div class="p-2.5 hover:bg-purple-50 flex items-center justify-between gap-2 transition">
                                                                    <div class="min-w-0">
                                                                        <span class="font-mono text-xs font-bold text-gray-800" x-text="item.contract_number"></span>
                                                                        <p class="text-[11px] text-gray-600 truncate" x-text="item.company_name + ' (' + item.nama_lengkap + ')'"></p>
                                                                    </div>
                                                                    <button type="button" @click="selectParentForInvoice(item)" class="px-2.5 py-1 text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 rounded transition shrink-0">
                                                                        Pilih
                                                                    </button>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>

                                                    {{-- Input No. Kontrak Induk Manual jika belum ada di database --}}
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-gray-600 mb-1">
                                                            Atau masukkan No. Kontrak Induk Fisik / Dokumen Lama (jika belum tercatat di sistem):
                                                        </label>
                                                        <input type="text"
                                                               x-model="manualForm.parent_contract_number_ref"
                                                               placeholder="Contoh: ORDER-001/VO/001/Urban Office/IV/2025"
                                                               class="w-full text-xs border border-gray-300 rounded-lg px-3 py-1.5 font-mono focus:ring-purple-400 focus:border-purple-400 bg-white">
                                                    </div>

                                                    <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-md p-2 flex items-start gap-1.5">
                                                        <i class="fas fa-info-circle text-amber-600 mt-0.5 shrink-0"></i>
                                                        <span>Jika Kontrak Induk belum ditemukan di sistem, Anda tetap dapat menyimpan invoice ini. Kontrak akan ditandai dengan sorotan kuning pada tabel kontrak agar dapat ditautkan nanti.</span>
                                                    </p>
                                                </div>
                                            </template>
                                        </div>

                                        {{-- Form Fields VO --}}
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Paket VO</label>
                                                <select x-model="manualForm.service_category_id" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="">Pilih Paket VO</option>
                                                    <template x-for="cat in serviceCategories.filter(c => c.type === 'Virtual Office' || [3,4,5,6,10].includes(c.id) || ['starter','luxury','priority','empire','business'].includes((c.name||'').toLowerCase()))" :key="cat.id">
                                                        <option :value="cat.id" x-text="cat.name"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Status PKP</label>
                                                <select x-model="manualForm.status_pkp" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="">Pilih Status PKP</option>
                                                    <option value="PKP">PKP</option>
                                                    <option value="Non PKP">Non PKP</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Format Sewa VO</label>
                                                <select x-model="manualForm.paket" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="">Pilih Format Durasi</option>
                                                    <option value="monthly">Bulanan</option>
                                                    <option value="yearly">Tahunan</option>
                                                </select>
                                            </div>
                                            <div class="md:col-span-2" x-show="canUseVoCustomEndDate" x-cloak>
                                                <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl space-y-2.5">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <label class="text-xs font-semibold text-gray-800">
                                                            Mode Periode Sewa Virtual Office
                                                        </label>
                                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-blue-700 bg-white border border-blue-200 px-2.5 py-0.5 rounded-full">
                                                            <i class="fas fa-info-circle text-blue-600"></i>
                                                            Kontrak Baru &amp; Perpanjangan VO
                                                        </span>
                                                    </div>
                                                    <div class="flex flex-wrap gap-4 items-center">
                                                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                                            <input type="radio"
                                                                   name="vo_period_mode_selector"
                                                                   value="duration"
                                                                   x-model="manualForm.period_mode"
                                                                   class="text-blue-600 focus:ring-blue-500">
                                                            <span>Durasi Standar</span>
                                                        </label>
                                                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-blue-700">
                                                            <input type="radio"
                                                                   name="vo_period_mode_selector"
                                                                   value="custom_end_date"
                                                                   x-model="manualForm.period_mode"
                                                                   class="text-blue-600 focus:ring-blue-500">
                                                            <span>Custom Tanggal Berakhir</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div x-show="manualForm.paket === 'monthly' && !isVoCustomEndDateMode">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Bulan?</label>
                                                <input type="number" min="1" x-model="manualForm.bulan" class="w-full text-sm rounded-lg shadow-sm">
                                            </div>
                                            <div x-show="manualForm.paket === 'yearly' && !isVoCustomEndDateMode">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Tahun?</label>
                                                <input type="number" min="1" x-model="manualForm.tahun" class="w-full text-sm rounded-lg shadow-sm">
                                            </div>
                                            <div x-show="isVoCustomEndDateMode" x-cloak>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Tanggal Berakhir (Custom End Date) <span class="text-red-500">*</span>
                                                </label>
                                                <input type="date"
                                                       x-model="manualForm.custom_end_date"
                                                       :min="customEndDateStart || undefined"
                                                       :max="poCustomMaxEndDate || undefined"
                                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                                       :class="(errors.custom_end_date || poCustomPeriodBreakdown.error) ? 'border-red-300' : 'border-gray-300'"
                                                       :required="isVoCustomEndDateMode">
                                                <p class="mt-1 text-xs text-red-600"
                                                   x-show="errors.custom_end_date || poCustomPeriodBreakdown.error"
                                                   x-text="errors.custom_end_date?.[0] || poCustomPeriodBreakdown.error"></p>
                                                <div x-show="poCustomPeriodBreakdown.valid"
                                                     class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-800">
                                                    <i class="fas fa-calendar-check text-blue-600"></i>
                                                    <span>Akumulasi durasi: <strong x-text="poCustomPeriodBreakdown.text"></strong></span>
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Tanggal Mulai Kontrak <span class="text-red-500">*</span>
                                                </label>
                                                <input type="date"
                                                       x-model="manualForm.contract_date"
                                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                                       :class="errors.contract_date ? 'border-red-300' : 'border-gray-300'"
                                                       :required="manualForm.room_type === 'Virtual Office'">
                                                <p class="mt-1 text-xs text-red-600" x-show="errors.contract_date" x-text="errors.contract_date?.[0]"></p>
                                                <p class="mt-0.5 text-[11px] text-gray-500">Tanggal cetak dokumen & dasar kalkulasi masa berlaku kontrak.</p>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Meeting Room & Event Space Specific -->
                                <template x-if="['Meeting Room', 'Event Space'].includes(manualForm.room_type)">
                                    <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Format Paket</label>
                                            <select x-model="manualForm.paket" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                <option value="">Pilih Format Layanan</option>
                                                <option value="hourly">Per Jam</option>
                                                <option value="daily">Harian</option>
                                            </select>
                                        </div>
                                        <div x-show="manualForm.paket === 'hourly'">
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Jam?</label>
                                            <input type="number" min="1" x-model="manualForm.jam" class="w-full text-sm rounded-lg shadow-sm">
                                        </div>
                                        <div x-show="manualForm.paket === 'daily'">
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Hari?</label>
                                            <input type="number" min="1" x-model="manualForm.hari" class="w-full text-sm rounded-lg shadow-sm">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Coffee Break</label>
                                            <select x-model="manualForm.coffee_break" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                <option value="">Tanpa Coffee Break</option>
                                                <option value="1x">1x Coffee Break</option>
                                                <option value="2x">2x Coffee Break</option>
                                            </select>
                                        </div>
                                    </div>
                                </template>

                                <!-- Private Office / Sharing Room Specific -->
                                <template x-if="['Private Office', 'Sharing Room'].includes(manualForm.room_type)">
                                    <div class="col-span-1 md:col-span-2 space-y-4">
                                        {{-- Pilihan Tipe Kontrak PO (Khusus Private Office Bulanan / Tahunan) --}}
                                        <div x-show="manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(manualForm.paket)" class="p-3 bg-white border border-blue-200 rounded-xl shadow-sm space-y-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-700 mb-2">
                                                    Tipe Kontrak Private Office <span class="text-red-500">*</span>
                                                </label>
                                                <div class="flex flex-wrap gap-4 items-center">
                                                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                                        <input type="radio"
                                                               name="po_renewal_selector"
                                                               :checked="!manualForm.is_renewal || manualForm.is_renewal === 'false' || manualForm.is_renewal === 0"
                                                               @change="manualForm.is_renewal = false; manualForm.kind = 'renewal'; clearParentForInvoice()"
                                                               class="text-blue-600 focus:ring-blue-500">
                                                        <span>Kontrak Baru (Pertama Kali)</span>
                                                    </label>
                                                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-purple-700">
                                                        <input type="radio"
                                                               name="po_renewal_selector"
                                                               :checked="(manualForm.is_renewal === true || manualForm.is_renewal === 'true' || manualForm.is_renewal === 1) && manualForm.kind !== 'transfer'"
                                                               @change="manualForm.is_renewal = true; manualForm.kind = 'renewal'; manualForm.deposit = '0'"
                                                               class="text-purple-600 focus:ring-purple-500">
                                                        <span>Perpanjangan (Addendum Renewal)</span>
                                                    </label>
                                                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-amber-700">
                                                        <input type="radio"
                                                               name="po_renewal_selector"
                                                               :checked="(manualForm.is_renewal === true || manualForm.is_renewal === 'true' || manualForm.is_renewal === 1) && manualForm.kind === 'transfer'"
                                                               @change="manualForm.is_renewal = true; manualForm.kind = 'transfer'; manualForm.deposit = '0'"
                                                               class="text-amber-600 focus:ring-amber-500">
                                                        <span>Pindah Unit (Addendum Transfer)</span>
                                                    </label>
                                                </div>
                                            </div>

                                            {{-- Penautan Kontrak Induk PO --}}
                                            <div x-show="Boolean(manualForm.is_renewal) && manualForm.is_renewal !== 'false' && manualForm.is_renewal !== 0"
                                                 x-cloak
                                                 class="p-3.5 bg-purple-50/70 border border-purple-200 rounded-xl space-y-2.5">
                                                <div class="flex items-center justify-between">
                                                    <h6 class="text-xs font-bold text-purple-900 flex items-center gap-1.5">
                                                        <i class="fas fa-link text-purple-600"></i>
                                                        Pilih Kontrak Induk Private Office
                                                    </h6>
                                                    <span class="text-[10px] text-purple-600 font-medium">Deposit otomatis Rp 0 (mengikuti kontrak induk)</span>
                                                </div>

                                                <template x-if="manualForm.parent_contract_id">
                                                    <div class="p-2.5 bg-white border border-emerald-300 rounded-lg flex items-center justify-between gap-3 shadow-sm">
                                                        <div class="min-w-0">
                                                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-full mb-0.5">
                                                                Kontrak Induk PO Terpilih
                                                            </span>
                                                            <p class="text-xs font-bold text-gray-900 font-mono truncate" x-text="manualForm.parent_contract_display"></p>
                                                        </div>
                                                        <button type="button" @click="clearParentForInvoice()" class="text-xs text-red-600 hover:text-red-700 font-medium px-2 py-1 bg-red-50 border border-red-200 rounded-md shrink-0">
                                                            Ganti
                                                        </button>
                                                    </div>
                                                </template>

                                                <template x-if="!manualForm.parent_contract_id">
                                                    <div class="space-y-2">
                                                        <div class="relative">
                                                            <input type="text"
                                                                   x-model="parentSearchQuery"
                                                                   @input.debounce.300ms="searchParentsForInvoice()"
                                                                   placeholder="Cari kontrak induk PO berdasarkan nama perusahaan / no. kontrak..."
                                                                   class="w-full text-xs border border-purple-300 rounded-lg px-3 py-2 pr-8 focus:ring-purple-400 focus:border-purple-400 bg-white">
                                                            <div class="absolute right-2.5 top-2 text-gray-400">
                                                                <svg x-show="!isSearchingParent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                                <svg x-show="isSearchingParent" class="animate-spin w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                                            </div>
                                                        </div>

                                                        <template x-if="parentSearchResults.length > 0">
                                                            <div class="border border-purple-200 rounded-lg max-h-40 overflow-y-auto divide-y divide-gray-100 bg-white shadow-sm">
                                                                <template x-for="item in parentSearchResults" :key="item.id">
                                                                    <div class="p-2.5 hover:bg-purple-50 flex items-center justify-between gap-2 transition">
                                                                        <div class="min-w-0">
                                                                            <span class="font-mono text-xs font-bold text-gray-800" x-text="item.contract_number"></span>
                                                                            <p class="text-[11px] text-gray-600 truncate" x-text="item.company_name + ' (' + item.nama_lengkap + ') — Akhir: ' + (item.end_date || '-')"></p>
                                                                        </div>
                                                                        <button type="button" @click="selectParentForInvoice(item)" class="px-2.5 py-1 text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 rounded transition shrink-0">
                                                                            Pilih
                                                                        </button>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Format Sewa Office <span class="text-red-500">*</span></label>
                                                <select x-model="manualForm.paket" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500" required>
                                                    <option value="">Pilih Format</option>
                                                    <option value="hourly" x-show="manualForm.room_type === 'Private Office'">Per Jam</option>
                                                    <option value="daily" x-show="manualForm.room_type === 'Private Office'">Harian</option>
                                                    <option value="weekly" x-show="manualForm.room_type === 'Private Office'">Mingguan</option>
                                                    <option value="monthly">Bulanan (Kontrak PO)</option>
                                                    <option value="yearly">Tahunan (Kontrak PO)</option>
                                                </select>
                                            </div>
                                            <div x-show="manualForm.paket === 'hourly'">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Jam?</label>
                                                <input type="number" min="1" x-model="manualForm.jam" placeholder="Contoh: 2" class="w-full text-sm rounded-lg shadow-sm">
                                            </div>
                                            <div x-show="manualForm.paket === 'daily'">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Hari?</label>
                                                <input type="number" min="1" x-model="manualForm.hari" class="w-full text-sm rounded-lg shadow-sm">
                                            </div>
                                            <div x-show="manualForm.paket === 'weekly'">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Minggu?</label>
                                                <input type="number" min="1" x-model="manualForm.minggu" class="w-full text-sm rounded-lg shadow-sm">
                                            </div>
                                            <div class="md:col-span-2" x-show="canUsePoCustomEndDate" x-cloak>
                                                <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl space-y-2.5">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <label class="text-xs font-semibold text-gray-800">
                                                            Mode Periode Sewa Private Office
                                                        </label>
                                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-blue-700 bg-white border border-blue-200 px-2.5 py-0.5 rounded-full">
                                                            <i class="fas fa-info-circle text-blue-600"></i>
                                                            Khusus Kontrak Awal PO
                                                        </span>
                                                    </div>
                                                    <div class="flex flex-wrap gap-4 items-center">
                                                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                                            <input type="radio"
                                                                   name="po_period_mode_selector"
                                                                   value="duration"
                                                                   x-model="manualForm.period_mode"
                                                                   class="text-blue-600 focus:ring-blue-500">
                                                            <span>Durasi Standar</span>
                                                        </label>
                                                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-blue-700">
                                                            <input type="radio"
                                                                   name="po_period_mode_selector"
                                                                   value="custom_end_date"
                                                                   x-model="manualForm.period_mode"
                                                                   class="text-blue-600 focus:ring-blue-500">
                                                            <span>Custom Tanggal Berakhir</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div x-show="manualForm.paket === 'monthly' && !isPoCustomEndDateMode">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Bulan? <span class="text-red-500">*</span></label>
                                                <input type="number" min="1" max="60" x-model="manualForm.bulan" class="w-full text-sm rounded-lg shadow-sm" :required="manualForm.paket === 'monthly' && !isPoCustomEndDateMode">
                                            </div>
                                            <div x-show="manualForm.paket === 'yearly' && !isPoCustomEndDateMode">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Tahun? <span class="text-red-500">*</span></label>
                                                <input type="number" min="1" max="5" x-model="manualForm.tahun" class="w-full text-sm rounded-lg shadow-sm" :required="manualForm.paket === 'yearly' && !isPoCustomEndDateMode">
                                            </div>
                                            <div x-show="isPoCustomEndDateMode" x-cloak>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Tanggal Berakhir (Custom End Date) <span class="text-red-500">*</span>
                                                </label>
                                                <input type="date"
                                                       x-model="manualForm.custom_end_date"
                                                       :min="manualForm.booking_date || undefined"
                                                       :max="poCustomMaxEndDate || undefined"
                                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                                       :class="(errors.custom_end_date || poCustomPeriodBreakdown.error) ? 'border-red-300' : 'border-gray-300'"
                                                       :required="isPoCustomEndDateMode">
                                                <p class="mt-1 text-xs text-red-600"
                                                   x-show="errors.custom_end_date || poCustomPeriodBreakdown.error"
                                                   x-text="errors.custom_end_date?.[0] || poCustomPeriodBreakdown.error"></p>
                                                <div x-show="poCustomPeriodBreakdown.valid"
                                                     class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-800">
                                                    <i class="fas fa-calendar-check text-blue-600"></i>
                                                    <span>Akumulasi durasi: <strong x-text="poCustomPeriodBreakdown.text"></strong></span>
                                                </div>
                                            </div>
                                            <div x-show="manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(manualForm.paket)">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Tanggal Kontrak <span class="text-red-500">*</span>
                                                </label>
                                                <input type="date"
                                                       x-model="manualForm.contract_date"
                                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                                       :class="errors.contract_date ? 'border-red-300' : 'border-gray-300'"
                                                       :required="manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(manualForm.paket)">
                                                <p class="mt-1 text-xs text-red-600" x-show="errors.contract_date" x-text="errors.contract_date?.[0]"></p>
                                                <p class="mt-0.5 text-[11px] text-gray-500">Tanggal cetak dokumen &amp; penomoran kontrak PO.</p>
                                            </div>
                                            <div x-show="manualForm.room_type === 'Private Office' && manualForm.paket === 'yearly'">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Jumlah Termin Pembayaran
                                                </label>
                                                <input type="number"
                                                       min="1"
                                                       :max="isPoCustomEndDateMode && poCustomPeriodBreakdown.valid ? Math.max(1, poCustomPeriodBreakdown.months) : 60"
                                                       x-model="manualForm.installment_count"
                                                       :disabled="isPoCustomEndDateMode && poCustomPeriodBreakdown.valid && poCustomPeriodBreakdown.months < 2"
                                                       placeholder="1 (Lunas / Full Payment)"
                                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
                                                       :class="errors.installment_count ? 'border-red-300' : 'border-gray-300'">
                                                <p class="mt-1 text-xs text-red-600" x-show="errors.installment_count" x-text="errors.installment_count?.[0]"></p>
                                                <p class="mt-0.5 text-[11px] text-gray-500">Khusus kontrak tahunan: Isi 1 untuk pelunasan penuh di awal, atau &gt;1 (misal 2, 4, 12) untuk skema cicilan termin berkala.</p>
                                            </div>
                                            <div class="md:col-span-2" x-show="isPoCustomEndDateMode" x-cloak>
                                                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 flex items-start gap-2 text-xs text-amber-800">
                                                    <i class="fas fa-info-circle text-amber-600 mt-0.5 shrink-0"></i>
                                                    <div class="space-y-0.5">
                                                        <p class="font-semibold text-amber-900">Informasi Aturan Termin (Custom Tanggal Berakhir)</p>
                                                        <p x-show="manualForm.paket !== 'yearly' || (poCustomPeriodBreakdown.valid && poCustomPeriodBreakdown.months < 2)">
                                                            Rentang sewa kurang dari 2 bulan atau format bulanan otomatis menggunakan <strong>1x pembayaran penuh</strong> (tanpa cicilan termin).
                                                        </p>
                                                        <p x-show="manualForm.paket === 'yearly' && (!poCustomPeriodBreakdown.valid || poCustomPeriodBreakdown.months >= 2)">
                                                            Untuk paket tahunan dengan rentang &ge; 2 bulan, termin diperbolehkan selama seluruh jatuh tempo berada di antara Tanggal Mulai hingga Tanggal Berakhir (maksimal <strong x-text="poCustomPeriodBreakdown.valid ? poCustomPeriodBreakdown.months + ' termin' : 'sesuai rentang bulan'"></strong>).
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Coworking Space -->
                                <template x-if="manualForm.room_type === 'Coworking Space'">
                                    <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Pass</label>
                                            <select x-model="manualForm.service_category_id" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                <option value="">Pilih Tipe Pass</option>
                                                <template x-for="cat in serviceCategories.filter(c => c.type === 'Coworking Space')" :key="cat.id">
                                                    <option :value="cat.id" x-text="cat.name"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Format Tarif</label>
                                            <select x-model="manualForm.paket" class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                <option value="">Pilih Format Tarif</option>
                                                <option value="hourly">Per Jam</option>
                                                <option value="daily">Harian</option>
                                                <option value="monthly">Bulanan</option>
                                            </select>
                                        </div>
                                        <div x-show="manualForm.paket === 'hourly'">
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Berapa Jam?</label>
                                            <input type="number" min="1" x-model="manualForm.jam" class="w-full text-sm rounded-lg shadow-sm">
                                        </div>
                                    </div>
                                </template>

                                <!-- Makan Siang (Lunch) - Universal -->
                                <div class="col-span-1 md:col-span-2 mt-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Opsi Makan Siang (Lunch/Catering)</label>
                                    <div class="flex gap-2 items-center">
                                        <select x-model="manualForm.lunch_option_id" class="flex-1 text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                            <option value="">Tanpa Makan Siang</option>
                                            <template x-for="lunch in lunchOptions" :key="lunch.id">
                                                <option :value="lunch.id" x-text="lunch.name + ' (Rp ' + (new Intl.NumberFormat('id-ID').format(lunch.price)) + '/pax)'"></option>
                                            </template>
                                        </select>
                                        <input type="number" x-model="manualForm.lunch_quantity" min="1" placeholder="Porsi" class="w-24 text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500" :disabled="!manualForm.lunch_option_id">
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Note: Harga lunch akan diakumulasi ke Total Dibayar di bawah tapi harus direkap manual di tabel input 'Total Sewa', ya.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Financial --}}
                        <h6 class="text-sm font-semibold text-gray-900 mb-4 mt-8 border-b border-gray-100 pb-2">Informasi Pembayaran</h6>

                        {{-- Add-on Bundling Pendirian Badan Usaha (Khusus VO & PO Kontrak Awal Bulanan/Tahunan) --}}
                        <div x-show="canUseBundling" x-cloak class="mb-5 p-4 rounded-xl border border-indigo-200 bg-indigo-50 space-y-3.5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox"
                                           x-model="manualForm.enable_bundling"
                                           class="w-4 h-4 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-sm font-bold text-indigo-900">
                                        Tambahkan Bundling Pendirian / Layanan Legalitas (PT, CV, PMA, Perubahan, NIB)
                                    </span>
                                </label>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-indigo-700 border border-indigo-200 w-fit">
                                    <i class="fas fa-briefcase text-indigo-600"></i>
                                    Add-on Legalitas
                                </span>
                            </div>

                            <div x-show="manualForm.enable_bundling" x-cloak class="space-y-4 pt-2 border-t border-indigo-200">
                                {{-- Info Badge Aturan Termin Private Office --}}
                                <div x-show="manualForm.room_type === 'Private Office'"
                                     class="p-3 rounded-lg bg-amber-50 border border-amber-300 flex items-start gap-2.5 text-xs text-amber-900">
                                    <i class="fas fa-info-circle text-amber-600 mt-0.5 shrink-0"></i>
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-amber-900">Info Skema Termin Bundling Private Office</span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-300">
                                                Bundling 100% di Awal (Termin 1)
                                            </span>
                                        </div>
                                        <p class="text-amber-800 leading-relaxed">
                                            Skema cicilan/termin hanya berlaku untuk <strong>harga sewa Private Office</strong>. Biaya <strong>Bundling Pendirian Badan Usaha</strong> (serta Deposit) wajib dibayarkan penuh <strong>100% di awal pada Termin 1</strong> dan tidak ikut dicicil pada Termin 2 dst.
                                        </p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                            Paket Bundling Pendirian <span class="text-red-500">*</span>
                                        </label>
                                        <select x-model="manualForm.bundling_notaris_service_id"
                                                @change="onBundlingServiceChange()"
                                                class="w-full text-sm rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"
                                                :class="errors.bundling_notaris_service_id ? 'border-red-300' : 'border-gray-300'"
                                                :required="canUseBundling && manualForm.enable_bundling">
                                            <option value="">-- Pilih Paket Bundling --</option>
                                            <template x-for="svc in bundlingNotarisServices" :key="svc.id">
                                                <option :value="svc.id" x-text="svc.name + (svc.default_bundling_price > 0 ? ' (Default: ' + formatCurrency(svc.default_bundling_price) + ')' : '')"></option>
                                            </template>
                                        </select>
                                        <p class="mt-1 text-xs text-red-600" x-show="errors.bundling_notaris_service_id" x-text="errors.bundling_notaris_service_id?.[0]"></p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                            Biaya Bundling Pendirian (Rp) <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number"
                                               min="1"
                                               x-model="manualForm.bundling_amount"
                                               placeholder="Masukkan biaya pendirian"
                                               class="w-full text-sm rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"
                                               :class="errors.bundling_amount ? 'border-red-300' : 'border-gray-300'"
                                               :required="canUseBundling && manualForm.enable_bundling">
                                        <p class="mt-1 text-xs text-red-600" x-show="errors.bundling_amount" x-text="errors.bundling_amount?.[0]"></p>
                                        <p class="mt-0.5 text-[11px] text-gray-600">
                                            Terisi otomatis dari tarif standar legalitas; nominal dapat disesuaikan/diedit sesuai kesepakatan.
                                        </p>
                                    </div>
                                </div>

                                {{-- Opsi Rekanan Notaris --}}
                                <div class="p-3.5 bg-white rounded-lg border border-indigo-200 space-y-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-800 mb-2">
                                            Apakah pengurusan legalitas melalui Rekanan Notaris?
                                        </label>
                                        <div class="flex flex-wrap gap-4 items-center">
                                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                                <input type="radio"
                                                       name="bundling_notaris_partner_selector"
                                                       :checked="!manualForm.bundling_use_notaris_partner"
                                                       @change="manualForm.bundling_use_notaris_partner = false; manualForm.bundling_notaris_profile_id = ''"
                                                       class="text-indigo-600 focus:ring-indigo-500">
                                                <span>Tidak (Internal / Non-Rekanan Notaris)</span>
                                            </label>
                                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-indigo-700">
                                                <input type="radio"
                                                       name="bundling_notaris_partner_selector"
                                                       :checked="Boolean(manualForm.bundling_use_notaris_partner)"
                                                       @change="manualForm.bundling_use_notaris_partner = true"
                                                       class="text-indigo-600 focus:ring-indigo-500">
                                                <span>Ya, melalui Rekanan Notaris</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div x-show="manualForm.bundling_use_notaris_partner" x-cloak class="pt-2 border-t border-gray-100 space-y-2">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                                Pilih Akun Rekanan Notaris
                                            </label>
                                            <select x-model="manualForm.bundling_notaris_profile_id"
                                                    class="w-full text-sm rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"
                                                    :class="errors.bundling_notaris_profile_id ? 'border-red-300' : 'border-gray-300'">
                                                <option value="">Belum ditentukan (Assign nanti di Finance Notaris)</option>
                                                <template x-for="notaris in approvedNotarisProfiles" :key="notaris.id">
                                                    <option :value="notaris.id"
                                                            x-text="notaris.nama_lengkap + (notaris.wilayah_kerja ? ' (' + notaris.wilayah_kerja + ')' : '')"></option>
                                                </template>
                                            </select>
                                            <p class="mt-1 text-xs text-red-600" x-show="errors.bundling_notaris_profile_id" x-text="errors.bundling_notaris_profile_id?.[0]"></p>
                                        </div>
                                        <p class="text-[11px] text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-md p-2 flex items-start gap-1.5">
                                            <i class="fas fa-check-circle text-emerald-600 mt-0.5 shrink-0"></i>
                                            <span>Permintaan layanan notaris akan dibuat sebagai draf dan otomatis masuk ke portal/antrean Rekanan Notaris setelah Finance menyetujui settlement invoice ini.</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Total Sewa (Rp) <span class="text-red-500">*</span>
                                </label>
                                <input type="number"
                                       x-model="manualForm.gross_amount"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="errors.gross_amount ? 'border-red-300' : 'border-gray-300'"
                                       min="0"
                                       required>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.gross_amount" x-text="errors.gross_amount?.[0]"></p>
                                <p class="mt-0.5 text-[11px] text-gray-500">Terisi otomatis saat tarif paket/ruangan ditemukan di master price; nominal tetap bebas diedit manual.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Deposit (Rp)</label>
                                <input type="number"
                                       x-model="manualForm.deposit"
                                       class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       :class="(errors.deposit || isDepositExceeded) ? 'border-red-300' : 'border-gray-300'"
                                       min="0">
                                <p class="mt-1 text-xs text-red-600" x-show="isDepositExceeded">Deposit tidak boleh melebihi total sewa</p>
                                <p class="mt-1 text-xs text-red-600" x-show="!isDepositExceeded && errors.deposit" x-text="errors.deposit?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Status <span class="text-red-500">*</span>
                                </label>
                                <select x-model="manualForm.status"
                                        class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:text-gray-600 disabled:cursor-not-allowed"
                                        :class="errors.status ? 'border-red-300' : 'border-gray-300'"
                                        :disabled="manualForm.room_type === 'Virtual Office' || (manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(manualForm.paket))"
                                        required>
                                    <option value="pending">Pending</option>
                                    <option value="settlement">Settlement</option>
                                    <option value="expired">Expired</option>
                                </select>
                                <template x-if="manualForm.room_type === 'Virtual Office' || (manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(manualForm.paket))">
                                    <p class="mt-1 text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-md p-1.5 flex items-center gap-1.5">
                                        <i class="fas fa-info-circle text-amber-600 shrink-0"></i>
                                        <span x-text="manualForm.room_type === 'Private Office' ? 'Invoice Kontrak Private Office wajib melalui approval finance untuk mengaktifkan kontrak & alokasi unit.' : 'Invoice Virtual Office wajib melalui approval finance untuk menerbitkan kontrak.'"></span>
                                    </p>
                                </template>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.status" x-text="errors.status?.[0]"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                                <textarea x-model="manualForm.notes"
                                          class="w-full text-sm rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                          rows="2"
                                          :class="errors.notes ? 'border-red-300' : 'border-gray-300'"></textarea>
                                <p class="mt-1 text-xs text-red-600" x-show="errors.notes" x-text="errors.notes?.[0]"></p>
                            </div>
                        </div>

                        {{-- Total Preview & Installment Breakdown --}}
                        <div class="mt-6 space-y-3">
                            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4">
                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>Total Sewa:</span>
                                    <strong class="text-gray-900" x-text="formatCurrency(manualForm.gross_amount)"></strong>
                                </div>
                                <div x-show="canUseBundling && manualForm.enable_bundling" x-cloak class="flex justify-between items-center text-sm text-indigo-700 mt-2">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <span>Biaya Bundling (<span x-text="selectedBundlingServiceName"></span>):</span>
                                        <span x-show="hasInstallments" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                                            100% di Termin 1
                                        </span>
                                    </span>
                                    <strong class="text-indigo-900" x-text="formatCurrency(activeBundlingAmount)"></strong>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mt-2">
                                    <span>Deposit:</span>
                                    <span class="text-gray-900" x-text="formatCurrency(manualForm.deposit)"></span>
                                </div>
                                <hr class="my-3 border-gray-200">
                                <div class="flex justify-between text-base font-bold text-gray-900">
                                    <span>Grand Total Kontrak:</span>
                                    <span x-text="formatCurrency(totalDibayar)"></span>
                                </div>
                            </div>

                            {{-- Skema Termin (Read-only Preview) --}}
                            <template x-if="hasInstallments">
                                <div class="bg-blue-50/80 border border-blue-200 rounded-xl p-4">
                                    <div class="flex items-center justify-between pb-2 mb-3 border-b border-blue-200">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs">
                                                <i class="fas fa-calendar-alt"></i>
                                            </span>
                                            <div>
                                                <h6 class="text-xs font-bold text-blue-900 uppercase tracking-wide">Rincian Pembayaran Per Termin</h6>
                                                <p class="text-[11px] text-blue-700">Skema cicilan kontrak tahunan (Read-only)</p>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-300"
                                              x-text="installmentIntervalLabel"></span>
                                    </div>

                                    <div x-show="activeBundlingAmount > 0"
                                         class="mb-3 px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center gap-2">
                                        <i class="fas fa-info-circle text-amber-600 shrink-0"></i>
                                        <span><strong>Ketentuan Bundling:</strong> Hanya harga sewa Private Office yang dibagi per termin. Biaya Bundling (<strong x-text="formatCurrency(activeBundlingAmount)"></strong>) dan Deposit dibayar penuh di <strong>Termin 1</strong>.</span>
                                    </div>

                                    <div class="space-y-2.5">
                                        {{-- Termin 1 --}}
                                        <div class="p-3 rounded-lg bg-white border border-blue-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div class="flex items-start gap-2.5">
                                                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                                <div>
                                                    <div class="text-xs font-bold text-gray-900">
                                                        Tagihan Termin 1 (Invoice Pertama / Aktivasi Sewa)
                                                    </div>
                                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                                        Sewa Termin 1 (<span class="font-medium text-gray-700" x-text="formatCurrency(installmentRentPerTerm)"></span>) + Deposit Jaminan (<span class="font-medium text-gray-700" x-text="formatCurrency(manualForm.deposit)"></span>)<template x-if="activeBundlingAmount > 0"><span> + Bundling 100% di Awal (<span class="font-semibold text-indigo-700" x-text="formatCurrency(activeBundlingAmount)"></span>)</span></template>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-right sm:shrink-0 pl-7 sm:pl-0">
                                                <span class="text-[10px] uppercase tracking-wider text-emerald-700 font-semibold block">Diterbitkan Saat Ini</span>
                                                <strong class="text-sm font-bold text-emerald-700" x-text="formatCurrency(firstInstallmentTotal)"></strong>
                                            </div>
                                        </div>

                                        {{-- Termin 2 dst --}}
                                        <div class="p-3 rounded-lg bg-white/80 border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div class="flex items-start gap-2.5">
                                                <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 border border-blue-300 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5"
                                                      x-text="'2-' + installmentCount"></span>
                                                <div>
                                                    <div class="text-xs font-semibold text-gray-800">
                                                        Tagihan Termin 2 s.d. <span x-text="installmentCount"></span>
                                                        <span class="text-gray-500 font-normal">(<span x-text="installmentCount - 1"></span>x Pembayaran)</span>
                                                    </div>
                                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                                        Jadwal berkala <span class="font-medium text-gray-700" x-text="installmentFrequencyText"></span> <span x-text="activeBundlingAmount > 0 ? 'khusus cicilan sewa PO (tanpa deposit & tanpa biaya bundling lagi)' : 'tanpa deposit lagi'"></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-right sm:shrink-0 pl-7 sm:pl-0">
                                                <span class="text-[10px] uppercase tracking-wider text-gray-500 font-medium block">Nominal Per Termin</span>
                                                <strong class="text-sm font-semibold text-gray-900" x-text="formatCurrency(subsequentInstallmentAmount)"></strong>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 pt-2.5 border-t border-blue-200/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1 text-[11px] text-blue-800">
                                        <div class="flex items-center gap-1.5">
                                            <i class="fas fa-info-circle text-blue-600 shrink-0"></i>
                                            <span>Invoice manual yang dibuat saat ini adalah untuk <strong>Termin 1</strong>.</span>
                                        </div>
                                        <div class="font-medium">
                                            Total: <strong x-text="installmentCount + 'x Termin'"></strong> selama <strong x-text="isPoCustomEndDateMode && poCustomPeriodBreakdown.valid ? poCustomPeriodBreakdown.text : ((manualForm.tahun || 1) + ' Tahun')"></strong>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 rounded-b-xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-if="$data.duplicateContract && !$data.allowDuplicateSubmit">
                            <span class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-medium bg-rose-50 border border-rose-200 px-3 py-1.5 rounded-lg">
                                <i class="fas fa-exclamation-triangle shrink-0"></i>
                                Centang konfirmasi duplikat di atas untuk menyimpan
                            </span>
                        </template>
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600 font-medium bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
                            <i class="far fa-clock text-blue-600 shrink-0"></i>
                            <span>Masa berlaku invoice manual: <strong>{{ max(1, (int) round(\App\Models\Transaction::manualExpiryHours() / 24)) }} hari</strong></span>
                        </span>
                    </div>
                    <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                        <button type="button"
                                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 shadow-sm rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors"
                                @click="showManualModal = false"
                                :disabled="loading">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 text-sm font-medium text-white shadow-sm rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors disabled:opacity-75 disabled:cursor-not-allowed"
                                :class="isDepositExceeded || ($data.duplicateContract && !$data.allowDuplicateSubmit) || (isCustomEndDateMode && Boolean(poCustomPeriodBreakdown.error)) ? 'bg-blue-400' : 'bg-blue-600 hover:bg-blue-700'"
                                :disabled="loading || isDepositExceeded || ($data.duplicateContract && !$data.allowDuplicateSubmit) || (isCustomEndDateMode && Boolean(poCustomPeriodBreakdown.error))">
                            <span x-show="!loading" class="flex items-center gap-2">
                                <i class="fas fa-save"></i> Simpan Invoice
                            </span>
                            <span x-show="loading" class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
