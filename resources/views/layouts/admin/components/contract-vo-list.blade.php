{{--
    contract-vo-list.blade.php
    Komponen daftar kontrak Virtual Office (aktif & draft)
    - Search fix: setiap form menyimpan state form lain sebagai hidden input
    - Teks dipendekkan + truncated, detail bisa dibuka via popup
    - Section addendum dihapus (ada di halaman Addendum Management)
--}}

{{-- ============================================================
     POPUP MODAL — Detail Kontrak / Customer
     Dipanggil dari tombol info di tiap baris tabel
============================================================ --}}
<div
    x-data="contractDetailPopup()"
    @open-contract-detail.window="open($event.detail)"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-[60] flex items-center justify-center p-4"
>
    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="close()"></div>

    {{-- Panel --}}
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg border border-gray-100 z-10"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800" x-text="title"></h3>
            <button @click="close()" class="p-1.5 hover:bg-gray-100 rounded-lg transition">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="px-6 py-5 space-y-3 max-h-[70vh] overflow-y-auto">
            <template x-for="item in rows" :key="item.label">
                <div class="flex gap-3">
                    <span class="text-xs font-medium text-gray-400 w-36 shrink-0 pt-0.5" x-text="item.label"></span>
                    <span class="text-sm text-gray-800 break-all" x-text="item.value"></span>
                </div>
            </template>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-3 border-t border-gray-100 flex justify-end">
            <button @click="close()"
                    class="px-4 py-2 bg-gray-100 text-gray-600 text-sm rounded-lg hover:bg-gray-200 transition font-medium">
                Tutup
            </button>
        </div>
    </div>
</div>

<div class="px-4 sm:px-6 py-4 space-y-8">

    {{-- ============================================================
         SECTION 1: KONTRAK AKTIF / TERARSIP
    ============================================================ --}}
    <div>
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
            <h2 class="text-base font-semibold text-gray-800">Kontrak Aktif / Terarsip</h2>

            {{-- Search Form — Aktif --}}
            <form action="{{ route('admin.contracts.index') }}" method="GET" class="flex flex-wrap gap-2">
                {{-- Preserve state --}}
                <input type="hidden" name="service"      value="vo">
                <input type="hidden" name="tab"          value="vo">
                <input type="hidden" name="search_draft" value="{{ request('search_draft') }}">
                <input type="hidden" name="draft_page"   value="{{ request('draft_page') }}">

                <select name="status_active"
                        class="text-sm border border-gray-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-orange-300 focus:border-orange-400 outline-none bg-white"
                        onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="active"     {{ request('status_active') == 'active'     ? 'selected' : '' }}>Active</option>
                    <option value="expired"    {{ request('status_active') == 'expired'    ? 'selected' : '' }}>Expired</option>
                    <option value="terminated" {{ request('status_active') == 'terminated' ? 'selected' : '' }}>Terminated</option>
                    <option value="renewed"    {{ request('status_active') == 'renewed'    ? 'selected' : '' }}>Renewed</option>
                </select>

                <div class="flex gap-1">
                    <input type="text" name="search_active" value="{{ request('search_active') }}"
                           placeholder="No. kontrak, invoice, nama, order ID..."
                           class="text-sm border border-gray-200 rounded-lg px-3 py-2 w-60 focus:ring-2 focus:ring-orange-300 focus:border-orange-400 outline-none">
                    <button type="submit"
                            class="px-3 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                    @if(request('search_active') || request('status_active'))
                    <a href="{{ route('admin.contracts.index', ['tab' => 'vo']) }}"
                       class="px-3 py-2 bg-gray-100 text-gray-500 rounded-lg hover:bg-gray-200 transition text-xs flex items-center">
                        Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto border border-gray-200 rounded-xl min-h-[360px]">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-600 uppercase bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3">No. Kontrak</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3">Tgl Kontrak</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">E-Materai</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($activeContracts as $index => $contract)
                    @php
                        $contractNo  = $contract->contract_number ?? '-';
                        $orderId     = $contract->transaction->order_id ?? '-';
                        $namaLengkap = $contract->transaction->nama_lengkap ?? '-';
                        $company     = $contract->transaction->company_name ?? '-';
                        $lokasi      = $contract->transaction->location->name ?? '-';
                        $alamat      = $contract->transaction->location->address ?? '-';
                    @endphp
                    <tr class="{{ $contract->is_missing_parent ? 'bg-amber-50/70 border-l-4 border-amber-400' : 'bg-white' }} hover:bg-gray-50 transition" data-contract-id="{{ $contract->id }}">

                        {{-- No. Kontrak --}}
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900 text-xs leading-tight max-w-[170px]">
                                <span class="block truncate" title="{{ $contractNo }}">
                                    {{ Str::limit($contractNo, 28, '…') }}
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 font-mono mt-0.5 truncate max-w-[140px]" title="{{ $orderId }}">
                                {{ Str::limit($orderId, 22, '…') }}
                            </div>
                            @if($contract->isRenewal())
                                <div class="mt-1 flex flex-wrap gap-1 items-center">
                                    @if($contract->is_missing_parent)
                                        <button type="button"
                                                @click="$dispatch('open-link-parent-modal', {
                                                    contract_id: {{ $contract->id }},
                                                    contract_number: {{ json_encode($contractNo) }},
                                                    company_name: {{ json_encode($company) }},
                                                    customer_name: {{ json_encode($namaLengkap) }},
                                                    parent_contract_id: {{ json_encode($contract->parent_contract_id) }},
                                                    parent_contract_number: {{ json_encode($contract->parentContract?->contract_number ?? $contract->parent_contract_number_ref ?? '') }},
                                                    linking_notes: {{ json_encode($contract->linking_notes ?? '') }}
                                                })"
                                                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 border border-amber-300 hover:bg-amber-200 transition"
                                                title="Klik untuk menautkan kontrak induk">
                                            <span>⚠️ Induk Belum Terhubung</span>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-100 text-purple-700 border border-purple-200"
                                              title="Perpanjangan dari {{ $contract->parentContract?->contract_number ?? $contract->parent_contract_number_ref }}">
                                            <i class="fas fa-sync-alt text-[8px]"></i> Perpanjangan
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </td>

                        {{-- Pelanggan --}}
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900 text-xs truncate max-w-[120px]" title="{{ $namaLengkap }}">
                                {{ Str::limit($namaLengkap, 18, '…') }}
                            </div>
                            <div class="text-[11px] text-gray-400 truncate max-w-[120px]" title="{{ $company }}">
                                {{ Str::limit($company, 18, '…') }}
                            </div>
                            <div class="mt-1">
                                @if($contract->isSigned())
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-full"
                                          title="Ditandatangani customer pada {{ $contract->signed_at?->format('d/m/Y H:i') }}">
                                        <svg class="w-2.5 h-2.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        Customer TTD
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-full"
                                          title="Customer belum menandatangani draf kontrak">
                                        <svg class="w-2.5 h-2.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Belum TTD
                                    </span>
                                @endif
                            </div>
                        </td>

                        {{-- Lokasi --}}
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800 text-xs truncate max-w-[100px]" title="{{ $lokasi }}">
                                {{ Str::limit($lokasi, 14, '…') }}
                            </div>
                            <div class="text-[11px] text-gray-400 truncate max-w-[100px]" title="{{ $alamat }}">
                                {{ Str::limit($alamat, 16, '…') }}
                            </div>
                        </td>

                        {{-- Tgl Kontrak --}}
                        <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-600">
                            <div>{{ $contract->formatted_contract_date ?: ($contract->contract_date ? $contract->contract_date->format('d M Y') : '-') }}</div>
                            <div class="text-[11px] text-gray-400">
                                s/d {{ $contract->end_date ? $contract->end_date->format('d M Y') : '-' }}
                            </div>
                        </td>

                        {{-- Status --}}
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $contract->status_badge_class }}">
                                {{ ucfirst($contract->status) }}
                            </span>
                        </td>

                        {{-- E-Materai --}}
                        <td class="px-4 py-3 whitespace-nowrap text-xs">
                            @if($contract->hasEmaterai())
                                <span class="inline-flex items-center gap-1 text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full text-[11px] font-medium"
                                      title="SN: {{ $contract->ematerai_serial_number ?? 'Ada' }}">
                                    <svg class="w-3 h-3 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Terpasang
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full text-[11px] font-medium">
                                    <svg class="w-3 h-3 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Belum Ada
                                </span>
                            @endif
                        </td>

                        {{-- Aksi (Dropdown Titik Tiga) --}}
                        <td class="px-4 py-3 text-right">
                            <div class="relative inline-block text-left" 
                                 x-data="contractActionDropdown"
                                 @keydown.escape.window="openAction = false"
                                 @resize.window="openAction = false"
                                 @scroll.window.capture="handleScroll($event)"
                                 @close-other-actions.window="if ($event.detail !== {{ $contract->id }}) openAction = false">
                                <button @click="toggle({{ $contract->id }})"
                                        x-ref="actionButton"
                                        :aria-expanded="openAction"
                                        type="button"
                                        class="p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-orange-200"
                                        title="Pilihan Aksi">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                                    </svg>
                                </button>

                                {{-- Escape table clipping; place within the visible viewport. --}}
                                <template x-teleport="body">
                                <div x-show="openAction"
                                     x-ref="actionMenu"
                                     :style="menuStyle"
                                     @click.outside="if (!$refs.actionButton.contains($event.target)) openAction = false"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="fixed w-52 max-w-[calc(100vw-24px)] overflow-y-auto overscroll-contain bg-white rounded-xl shadow-2xl border border-gray-100 py-1.5 z-[45] divide-y divide-gray-100 text-left">
                                    
                                    {{-- Group 1: Info & WA --}}
                                    <div class="py-1">
                                        {{-- Info Detail Popup --}}
                                        <button type="button"
                                            @click="openAction = false; $dispatch('open-contract-detail', {
                                                title: 'Detail Kontrak',
                                                rows: [
                                                    { label: 'No. Kontrak',   value: {{ json_encode($contractNo) }} },
                                                    { label: 'Order ID',       value: {{ json_encode($orderId) }} },
                                                    { label: 'Pelanggan',      value: {{ json_encode($namaLengkap) }} },
                                                    { label: 'Perusahaan',     value: {{ json_encode($company) }} },
                                                    { label: 'Lokasi',         value: {{ json_encode($lokasi) }} },
                                                    { label: 'Alamat',         value: {{ json_encode($alamat) }} },
                                                    { label: 'Tgl Kontrak',    value: {{ json_encode($contract->formatted_contract_date) }} },
                                                    { label: 'Berlaku s/d',    value: {{ json_encode($contract->end_date?->format('d/m/Y') ?? '-') }} },
                                                    { label: 'Status',         value: {{ json_encode(ucfirst($contract->status)) }} },
                                                    @if($contract->isRenewal())
                                                    { label: 'Tipe Kontrak',   value: 'Perpanjangan' },
                                                    { label: 'Kontrak Induk',  value: {{ json_encode($contract->parentContract?->contract_number ?? $contract->parent_contract_number_ref ?? 'Belum terhubung') }} },
                                                    @endif
                                                    @if($contract->duration_notes)
                                                    { label: 'Catatan Durasi', value: {{ json_encode($contract->duration_notes) }} },
                                                    @endif
                                                    @if($contract->termination_reason)
                                                    { label: 'Alasan Terminasi', value: {{ json_encode($contract->termination_reason) }} },
                                                    @endif
                                                ]
                                            })"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Lihat Detail Kontrak</span>
                                        </button>

                                        {{-- WhatsApp --}}
                                        @if($contract->wa_link !== '#')
                                        <a href="{{ $contract->wa_link }}" target="_blank" @click="openAction = false"
                                           class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-green-600 hover:bg-green-50 transition-colors">
                                            <svg class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12.031 0C5.385 0 0 5.388 0 12.036c0 2.124.553 4.195 1.604 6.015L.17 24l6.096-1.597C8.016 23.36 10.007 23.94 12.025 23.94h.006C18.667 23.94 24 18.549 24 11.905 24 8.683 22.753 5.65 20.475 3.375 18.201 1.099 15.192 0 12.031 0zm.006 21.942c-1.785 0-3.535-.48-5.066-1.388l-.364-.215-3.766.986.997-3.667-.236-.376C2.65 15.753 2.016 13.882 2.016 11.904c0-5.541 4.512-10.057 10.052-10.057 2.684 0 5.205 1.047 7.1 2.943 1.895 1.896 2.939 4.417 2.939 7.102 0 5.543-4.512 10.05-10.063 10.05H12.03zm5.518-7.551c-.302-.153-1.792-.888-2.069-.99-.276-.102-.477-.153-.679.153-.201.305-.78 1.002-.955 1.206-.176.204-.352.229-.654.076-.302-.153-1.28-.472-2.438-1.506-.902-.806-1.509-1.802-1.686-2.107-.176-.305-.019-.47.133-.622.136-.135.302-.354.453-.531.151-.178.201-.305.302-.508.101-.203.051-.382-.025-.535-.075-.153-.679-1.637-.93-2.243-.243-.591-.491-.512-.678-.521-.176-.008-.377-.008-.579-.008s-.528.076-.805.381c-.276.305-1.055 1.03-1.055 2.511 0 1.482 1.08 2.915 1.231 3.118.151.204 2.127 3.245 5.15 4.549.718.31 1.28.495 1.716.634.721.23 1.378.197 1.894.12.576-.086 1.792-.733 2.043-1.442.251-.709.251-1.317.176-1.442-.075-.127-.276-.204-.579-.356z" />
                                            </svg>
                                            <span>Kirim Notifikasi WA</span>
                                        </a>
                                        @endif
                                    </div>

                                    {{-- Group 2: Download & Legalitas --}}
                                    <div class="py-1">
                                        {{-- Pasang / Kelola E-Materai --}}
                                        @if(in_array($contract->status, ['active', 'expired', 'renewed']))
                                        <button type="button"
                                            @click="openAction = false; $dispatch('open-ematerai-modal', {
                                                contract_id: {{ $contract->id }},
                                                contract_number: {{ json_encode($contractNo) }},
                                                ematerai_url: {{ json_encode($contract->ematerai_url) }},
                                                ematerai_serial_number: {{ json_encode($contract->ematerai_serial_number) }},
                                                has_ematerai_pdf: {{ $contract->hasEmateraiPdf() ? 'true' : 'false' }},
                                                upload_url: {{ json_encode(route('admin.contracts.upload-ematerai', $contract)) }},
                                                remove_url: {{ json_encode(route('admin.contracts.remove-ematerai', $contract)) }}
                                            })"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium {{ $contract->hasEmaterai() ? 'text-emerald-600 hover:bg-emerald-50' : 'text-amber-600 hover:bg-amber-50' }} transition-colors">
                                            <svg class="w-4 h-4 {{ $contract->hasEmaterai() ? 'text-emerald-500' : 'text-amber-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                            </svg>
                                            <span>{{ $contract->hasEmaterai() ? 'Kelola E-Materai' : 'Pasang E-Materai' }}</span>
                                        </button>
                                        @endif

                                        {{-- Download PDF --}}
                                        @if($contract->hasPdf() || in_array($contract->status, ['active', 'expired', 'renewed']))
                                        <a href="{{ route('admin.contracts.download', $contract) }}" target="_blank" @click="openAction = false"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs font-medium text-blue-600 hover:bg-blue-50 transition-colors">
                                            <div class="flex items-center gap-2.5">
                                                <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                </svg>
                                                <span>Download PDF Kontrak</span>
                                            </div>
                                            @if(!$contract->isSigned())
                                                <span class="text-[9px] bg-amber-50 text-amber-700 font-normal px-1.5 py-0.5 rounded border border-amber-200">Tanpa TTD</span>
                                            @endif
                                        </a>
                                        @endif

                                        {{-- Buat Surat Domisili --}}
                                        <a href="{{ route('admin.surat-domisili.index', ['create_for_trx' => $contract->transaction_id]) }}" @click="openAction = false"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-orange-600 hover:bg-orange-50 transition-colors">
                                            <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <span>Buat Surat Domisili</span>
                                        </a>

                                        {{-- Ubah Tanggal / Terbitkan Ulang --}}
                                        @if(in_array($contract->status, ['active', 'expired', 'renewed']) && $contract->transaction)
                                        <button type="button"
                                            @click="openAction = false; openContractModal({
                                                transaction_id: {{ $contract->transaction_id }},
                                                contract_id: {{ $contract->id }},
                                                contract_date: '{{ $contract->contract_date ? $contract->contract_date->format('Y-m-d') : ($contract->transaction?->contract_date ?? date('Y-m-d')) }}',
                                                company_name: {{ json_encode($contract->transaction?->company_name ?? '') }},
                                                nama_lengkap: {{ json_encode($contract->transaction?->nama_lengkap ?? '') }},
                                                representative_position: {{ json_encode($contract->transaction?->representative_position ?? '') }},
                                                nik: {{ json_encode($contract->transaction?->nik ?? '') }},
                                                identity_type: {{ json_encode($contract->transaction?->identity_type ?? 'ktp') }},
                                                npwp: {{ json_encode($contract->transaction?->npwp ?? '') }},
                                                business_field: {{ json_encode($contract->transaction?->business_field ?? '') }},
                                                entity_type: {{ json_encode($contract->transaction?->entity_type ?? '') }}
                                            })"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition-colors">
                                            <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                            <span>Edit Legalitas & Terbitkan</span>
                                        </button>
                                        @endif

                                        {{-- Update Durasi Kontrak (Khusus Role Finance) --}}
                                        @if(auth()->check() && auth()->user()->role === 'finance' && in_array($contract->status, ['active', 'expired', 'renewed']))
                                        <button type="button"
                                            @click="openAction = false; openDurationModal({
                                                contract_id: {{ $contract->id }},
                                                contract_number: {{ json_encode($contractNo) }},
                                                nama_lengkap: {{ json_encode($namaLengkap) }},
                                                company_name: {{ json_encode($company) }},
                                                start_date: '{{ $contract->start_date ? $contract->start_date->format('Y-m-d') : ($contract->contract_date ? $contract->contract_date->format('Y-m-d') : date('Y-m-d')) }}',
                                                current_end_date: '{{ $contract->end_date ? $contract->end_date->format('Y-m-d') : '' }}',
                                                duration_notes: {{ json_encode($contract->duration_notes ?? '') }}
                                            })"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-amber-700 bg-amber-50/50 hover:bg-amber-100/70 transition-colors">
                                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Update Durasi (Bonus Bulan)</span>
                                        </button>
                                        @endif

                                        {{-- Tautkan / Ubah Kontrak Induk --}}
                                        @if($contract->isRenewal() || $contract->is_missing_parent)
                                        <button type="button"
                                            @click="openAction = false; $dispatch('open-link-parent-modal', {
                                                contract_id: {{ $contract->id }},
                                                contract_number: {{ json_encode($contractNo) }},
                                                company_name: {{ json_encode($company) }},
                                                customer_name: {{ json_encode($namaLengkap) }},
                                                parent_contract_id: {{ json_encode($contract->parent_contract_id) }},
                                                parent_contract_number: {{ json_encode($contract->parentContract?->contract_number ?? $contract->parent_contract_number_ref ?? '') }},
                                                linking_notes: {{ json_encode($contract->linking_notes ?? '') }}
                                            })"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-amber-700 hover:bg-amber-50 transition-colors">
                                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                            </svg>
                                            <span>{{ ($contract->parent_contract_id || $contract->parent_contract_number_ref) ? 'Ubah Kontrak Induk' : 'Tautkan Kontrak Induk' }}</span>
                                        </button>
                                        @endif
                                    </div>

                                    {{-- Group 3: Status Management --}}
                                    @if($contract->status === 'active' || $contract->status === 'expired')
                                    <div class="py-1">
                                        {{-- Tandai Expired --}}
                                        @if($contract->status === 'active')
                                        <button type="button"
                                            @click="openAction = false; markAsExpired({{ $contract->id }})"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-orange-600 hover:bg-orange-50 transition-colors">
                                            <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Tandai Expired</span>
                                        </button>

                                        {{-- Terminasi --}}
                                        <button type="button"
                                            @click="openAction = false; terminateContract({{ $contract->id }})"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-red-600 hover:bg-red-50 transition-colors">
                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Terminasi Kontrak</span>
                                        </button>
                                        @endif

                                        {{-- Perpanjang (Expired) --}}
                                        @if($contract->status === 'expired')
                                        <button type="button"
                                            @click="openAction = false; renewContract({{ $contract->id }})"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-green-700 hover:bg-green-50 transition-colors">
                                            <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                            <span>Perpanjang Kontrak</span>
                                        </button>
                                        @endif
                                    </div>
                                    @endif

                                </div>
                                </template>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-gray-400 text-sm">
                            Belum ada kontrak Virtual Office aktif / terarsip.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $activeContracts->appends([
                'service'       => 'vo',
                'tab'           => 'vo',
                'status_active' => request('status_active'),
                'search_active' => request('search_active'),
                'search_draft'  => request('search_draft'),
                'draft_page'    => request('draft_page'),
            ])->links() }}
        </div>
    </div>

    {{-- ============================================================
         SECTION 2: MENUNGGU DIGENERATE (DRAFT)
    ============================================================ --}}
    <div class="pt-6 border-t border-gray-200" id="section-draft">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
            <h2 class="text-base font-semibold text-gray-800">Menunggu Generate Kontrak</h2>

            {{-- Search Draft --}}
            <form action="{{ route('admin.contracts.index') }}" method="GET" class="flex gap-1">
                <input type="hidden" name="service"       value="vo">
                <input type="hidden" name="tab"           value="vo">
                <input type="hidden" name="status_active" value="{{ request('status_active') }}">
                <input type="hidden" name="search_active" value="{{ request('search_active') }}">
                <input type="hidden" name="active_page"   value="{{ request('active_page') }}">

                <input type="text" name="search_draft" value="{{ request('search_draft') }}"
                       placeholder="Cari draft kontrak..."
                       class="text-sm border border-gray-200 rounded-lg px-3 py-2 w-52 focus:ring-2 focus:ring-orange-300 focus:border-orange-400 outline-none">
                <button type="submit"
                        class="px-3 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>
                @if(request('search_draft'))
                <a href="{{ route('admin.contracts.index', ['tab' => 'vo']) }}"
                   class="px-3 py-2 bg-gray-100 text-gray-500 rounded-lg hover:bg-gray-200 transition text-xs flex items-center">
                    Reset
                </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto border border-gray-200 rounded-xl">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-600 uppercase bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3">Order ID</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Tipe Kontrak</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($draftContracts as $trx)
                    @php
                        $dNama    = $trx->nama_lengkap    ?? '-';
                        $dCompany = $trx->company_name    ?? '-';
                        $dLokasi  = $trx->location->name  ?? '-';
                        $dAlamat  = $trx->location->address ?? '-';
                        $dOrder   = $trx->order_id        ?? '-';
                        $isRen    = (bool) ($trx->resolved_is_renewal ?? false);
                        $parentC  = $trx->resolved_parent_contract ?? null;
                        $parentNo = $trx->resolved_parent_ref ?? ($parentC?->contract_number ?? null);
                    @endphp
                    <tr class="bg-white hover:bg-gray-50 transition">

                        {{-- Order ID --}}
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs text-gray-700 truncate block max-w-[110px]" title="{{ $dOrder }}">
                                {{ Str::limit($dOrder, 18, '…') }}
                            </span>
                        </td>

                        {{-- Pelanggan --}}
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900 text-xs truncate max-w-[120px]" title="{{ $dNama }}">
                                {{ Str::limit($dNama, 18, '…') }}
                            </div>
                            <div class="text-[11px] text-gray-400 truncate max-w-[120px]" title="{{ $dCompany }}">
                                {{ Str::limit($dCompany, 20, '…') }}
                            </div>
                        </td>

                        {{-- Tipe Kontrak (Badge Status) --}}
                        <td class="px-4 py-3">
                            @if($isRen && $parentNo)
                                {{-- 🟣 Perpanjangan (Terhubung Induk) --}}
                                <div>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200 shadow-sm"
                                          title="Perpanjangan dari Kontrak Induk: {{ $parentNo }}">
                                        <i class="fas fa-sync-alt text-[9px]"></i> Perpanjangan
                                    </span>
                                    <span class="text-[10px] text-purple-700 font-mono block mt-1 truncate max-w-[150px]" title="Induk: {{ $parentNo }}">
                                        Induk: {{ Str::limit($parentNo, 16, '…') }}
                                    </span>
                                </div>
                            @elseif($isRen)
                                {{-- 🟡 Perpanjangan (Belum Ditautkan) --}}
                                <div>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-300 shadow-sm"
                                          title="Perpanjangan ini belum memiliki nomor kontrak induk">
                                        <i class="fas fa-exclamation-triangle text-amber-600 text-[10px]"></i> Perpanjangan
                                    </span>
                                    @if($trx->has_pending_master_draft)
                                        <span class="inline-flex items-center gap-1 text-[10px] text-amber-800 font-semibold bg-amber-100/90 border border-amber-300 px-2 py-0.5 rounded-md mt-1 block"
                                              title="Ditemukan draf Kontrak Baru ({{ $trx->pending_master_order_id }}) untuk pelanggan ini yang belum digenerate">
                                            <i class="fas fa-clock text-[9px] text-amber-600"></i> Generate Baru Dulu
                                        </span>
                                    @else
                                        <span class="text-[10px] text-amber-700 font-medium block mt-1">
                                            Belum Tertaut Induk
                                        </span>
                                    @endif
                                </div>
                            @else
                                {{-- 🟢 Kontrak Baru (Pertama Kali) --}}
                                <div>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-sm"
                                          title="Kontrak Baru pertama kali (bukan perpanjangan)">
                                        <i class="fas fa-file-contract text-[9px]"></i> Kontrak Baru
                                    </span>
                                    <span class="text-[10px] text-gray-400 block mt-0.5">
                                        Pertama kali
                                    </span>
                                </div>
                            @endif
                        </td>

                        {{-- Lokasi --}}
                        <td class="px-4 py-3">
                            <div class="text-xs text-gray-700 font-medium truncate max-w-[100px]" title="{{ $dLokasi }}">
                                {{ Str::limit($dLokasi, 14, '…') }}
                            </div>
                            <div class="text-[11px] text-gray-400 truncate max-w-[100px]" title="{{ $dAlamat }}">
                                {{ Str::limit($dAlamat, 16, '…') }}
                            </div>
                        </td>

                        {{-- Invoice --}}
                        <td class="px-4 py-3">
                            @if($trx->invoice)
                                <span class="text-blue-600 font-medium text-xs">
                                    {{ Str::limit(str_replace('INV-', '', $trx->invoice->invoice_number), 16, '…') }}
                                </span>
                            @else
                                <span class="bg-red-100 text-red-700 text-[11px] font-medium px-2 py-0.5 rounded">No Invoice</span>
                            @endif
                        </td>

                        {{-- Aksi --}}
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {{-- Info Popup --}}
                                <button
                                    @click="$dispatch('open-contract-detail', {
                                        title: 'Detail Draft Kontrak',
                                        rows: [
                                            { label: 'Order ID',     value: {{ json_encode($dOrder) }} },
                                            { label: 'Pelanggan',    value: {{ json_encode($dNama) }} },
                                            { label: 'Perusahaan',   value: {{ json_encode($dCompany) }} },
                                            { label: 'Tipe Kontrak', value: {{ json_encode($isRen ? ('Perpanjangan' . ($parentNo ? ' (Induk: ' . $parentNo . ')' : ' (Belum Tertaut)')) : 'Kontrak Baru (Pertama Kali)') }} },
                                            { label: 'Lokasi',       value: {{ json_encode($dLokasi) }} },
                                            { label: 'Alamat',       value: {{ json_encode($dAlamat) }} },
                                            { label: 'Invoice',      value: {{ json_encode($trx->invoice?->invoice_number ?? 'Belum ada') }} },
                                        ]
                                    })"
                                    class="p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 rounded-lg transition"
                                    title="Lihat Detail">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </button>

                                {{-- Generate Kontrak --}}
                                <button @click="openContractModal({
                                            transaction_id: {{ $trx->id }},
                                            contract_id: {{ $trx->contract?->id ?? 'null' }},
                                            contract_date: '{{ $trx->contract_date ?? date('Y-m-d') }}',
                                            company_name: {{ json_encode($trx->company_name ?? '') }},
                                            nama_lengkap: {{ json_encode($trx->nama_lengkap ?? '') }},
                                            representative_position: {{ json_encode($trx->representative_position ?? '') }},
                                            nik: {{ json_encode($trx->nik ?? '') }},
                                            identity_type: {{ json_encode($trx->identity_type ?? 'ktp') }},
                                            npwp: {{ json_encode($trx->npwp ?? '') }},
                                            business_field: {{ json_encode($trx->business_field ?? '') }},
                                            entity_type: {{ json_encode($trx->entity_type ?? '') }},
                                            is_renewal: {{ $isRen ? 'true' : 'false' }},
                                            parent_contract_id: {{ $parentC?->id ?? 'null' }},
                                            parent_contract_number: {{ json_encode($parentNo ?? '') }},
                                            deposit: {{ (int) ($trx->deposit ?? 0) }},
                                            has_pending_master_draft: {{ $trx->has_pending_master_draft ? 'true' : 'false' }},
                                            pending_master_order_id: {{ json_encode($trx->pending_master_order_id ?? '') }}
                                        })"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium {{ $trx->has_pending_master_draft ? 'text-amber-800 bg-amber-50 border border-amber-300 hover:bg-amber-100' : 'text-purple-700 bg-purple-50 border border-purple-200 hover:bg-purple-100' }} rounded-md transition"
                                        title="{{ $trx->has_pending_master_draft ? 'Peringatan: Draf Kontrak Baru belum digenerate!' : 'Generate Kontrak' }}">
                                    @if($trx->has_pending_master_draft)
                                        <i class="fas fa-exclamation-triangle text-amber-600 text-[10px]"></i>
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    @endif
                                    Generate
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-gray-400 text-sm">
                            Tidak ada draft kontrak yang menunggu generate.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $draftContracts->appends([
                'service'       => 'vo',
                'tab'           => 'vo',
                'search_draft'  => request('search_draft'),
                'status_active' => request('status_active'),
                'search_active' => request('search_active'),
                'active_page'   => request('active_page'),
            ])->links() }}
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('contractActionDropdown', () => ({
            openAction: false,
            menuStyle: { visibility: 'hidden' },
            anchorRect: null,

            toggle(id) {
                if (this.openAction) {
                    this.openAction = false;
                    return;
                }
                this.$dispatch('close-other-actions', id);
                this.menuStyle = { visibility: 'hidden' };
                this.anchorRect = null;
                this.openAction = true;
                this.$nextTick(() => this.positionMenu());
            },

            positionMenu() {
                const button = this.$refs.actionButton.getBoundingClientRect();
                this.anchorRect = { top: button.top, right: button.right };
                const menu = this.$refs.actionMenu;
                const margin = 12;
                const gap = 6;
                const below = Math.max(0, window.innerHeight - button.bottom - gap - margin);
                const above = Math.max(0, button.top - gap - margin);
                const openAbove = menu.scrollHeight > below && above > below;
                const available = openAbove ? above : below;
                const height = Math.min(menu.scrollHeight, available);
                const left = Math.max(margin, Math.min(button.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - margin));

                this.menuStyle = {
                    visibility: 'visible',
                    top: `${openAbove ? Math.max(margin, button.top - gap - height) : button.bottom + gap}px`,
                    left: `${left}px`,
                    maxHeight: `${available}px`,
                };
            },

            handleScroll(event) {
                if (!this.openAction || !this.anchorRect || this.$refs.actionMenu.contains(event.target)) return;
                const button = this.$refs.actionButton.getBoundingClientRect();
                if (Math.abs(button.top - this.anchorRect.top) > 1 || Math.abs(button.right - this.anchorRect.right) > 1) {
                    this.openAction = false;
                }
            },
        }));

        Alpine.data('contractDetailPopup', () => ({
            show: false,
            title: '',
            rows: [],

            open(detail) {
                this.title = detail.title ?? 'Detail';
                this.rows  = detail.rows  ?? [];
                this.show  = true;
                document.body.style.overflow = 'hidden';
            },

            close() {
                this.show = false;
                document.body.style.overflow = '';
            },
        }));
    });
</script>
@endpush
