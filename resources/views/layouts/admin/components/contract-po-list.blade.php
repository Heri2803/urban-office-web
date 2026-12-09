@php
    $poContracts = $poContracts ?? collect();
    $poLegacyTransactions = $poLegacyTransactions ?? collect();
    $poLocations = $poLocations ?? collect();
    $poStats = $poStats ?? [
        'total' => 0,
        'draft' => 0,
        'pending_payment' => 0,
        'active' => 0,
        'expiring_soon' => 0,
        'conflict' => 0,
        'terminated' => 0,
        'attention' => 0,
    ];
    $poSchemaReady = $poSchemaReady ?? false;
    $poWorkflowEnabled = $poWorkflowEnabled ?? false;
    $isFinanceOrSuper = auth()->check() && in_array(auth()->user()->role, ['finance', 'superadmin'], true);
@endphp

<div class="p-4 sm:p-6 space-y-6" x-data="poContractListManager()">
    {{-- 7.1 Header --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Manajemen Kontrak Private Office</h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                Daftar Kontrak Private Office — kelola penerbitan kontrak dari transaksi lunas, jadwal termin pembayaran, alokasi unit, dan rantai addendum.
            </p>
        </div>
    </div>

    {{-- 7.2 Statistik Ringkas --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
        <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-3.5">
            <p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Total Kontrak PO</p>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $poStats['total'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-3.5">
            <p class="text-[11px] uppercase tracking-wider text-amber-700 font-semibold">Draft / Pending</p>
            <p class="text-2xl font-bold text-amber-800 mt-1">{{ $poStats['draft'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5">
            <p class="text-[11px] uppercase tracking-wider text-emerald-700 font-semibold">Aktif</p>
            <p class="text-2xl font-bold text-emerald-800 mt-1">{{ $poStats['active'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-orange-100 bg-orange-50/60 p-3.5">
            <p class="text-[11px] uppercase tracking-wider text-orange-700 font-semibold">Akan Berakhir (≤30h)</p>
            <p class="text-2xl font-bold text-orange-800 mt-1">{{ $poStats['expiring_soon'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-rose-100 bg-rose-50/60 p-3.5">
            <p class="text-[11px] uppercase tracking-wider text-rose-700 font-semibold">Perlu Rekonsiliasi</p>
            <p class="text-2xl font-bold text-rose-800 mt-1">{{ $poStats['conflict'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-red-100 bg-red-50/60 p-3.5">
            <p class="text-[11px] uppercase tracking-wider text-red-700 font-semibold">Dihentikan</p>
            <p class="text-2xl font-bold text-red-800 mt-1">{{ $poStats['terminated'] ?? 0 }}</p>
        </div>
    </div>

    @if(!$poSchemaReady)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs sm:text-sm text-amber-800">
            <strong>Migration Private Office belum aktif sepenuhnya.</strong>
            Data kontrak PO lama tetap dapat dilihat, namun pembuatan kontrak baru, termin, alokasi unit, dan versi dokumen membutuhkan migration Private Office terbaru.
        </div>
    @elseif(!config('private_office.enabled'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs sm:text-sm text-blue-800">
            <strong>Fitur transaksi Private Office sedang dinonaktifkan</strong> (`PRIVATE_OFFICE_CONTRACTS_ENABLED=false`).
            Daftar kontrak tetap tampil untuk pemantauan; aktifkan flag pada `.env` untuk membuka pembuatan kontrak baru dan alur dokumen PO.
        </div>
    @endif

    {{-- 7.3 Filter & Pencarian --}}
    <form method="GET" action="{{ route('admin.contracts.index') }}" class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 space-y-3">
        <input type="hidden" name="service" value="po">
        <input type="hidden" name="tab" value="po">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label for="po-contract-search" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Pencarian</label>
                <div class="relative">
                    <i class="fas fa-search text-gray-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input id="po-contract-search" type="text" name="po_search" value="{{ request('po_search') }}"
                           placeholder="Nomor kontrak, order ID, invoice, perusahaan, penyewa, unit..."
                           class="w-full pl-9 pr-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
            </div>

            <div>
                <label for="po-contract-location" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Cabang</label>
                <select id="po-contract-location" name="po_location_id" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Cabang</option>
                    @foreach($poLocations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) request('po_location_id') === (string) $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="po-contract-room" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Nomor Unit</label>
                <input id="po-contract-room" type="text" name="po_room" value="{{ request('po_room') }}"
                        placeholder="Misal: 201"
                        class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
            </div>

            <div>
                <label for="po-contract-status" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Status Kontrak</label>
                <select id="po-contract-status" name="po_status" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Status Kontrak</option>
                    @foreach(['draft' => 'Draft', 'active' => 'Aktif', 'renewed' => 'Diperpanjang', 'expired' => 'Expired', 'terminated' => 'Terminated', 'conflict' => 'Conflict / Rekonsiliasi'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('po_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="po-contract-payment-status" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Status Pembayaran</label>
                <select id="po-contract-payment-status" name="po_payment_status" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Status Pembayaran</option>
                    @foreach(['pending' => 'Menunggu Pembayaran', 'settlement' => 'Lunas (Settlement)', 'expire' => 'Kedaluwarsa (Expire)', 'cancel' => 'Dibatalkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('po_payment_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="po-contract-start-from" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Periode Mulai Dari</label>
                <input id="po-contract-start-from" type="date" name="po_start_from" value="{{ request('po_start_from') }}"
                       class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
            </div>

            <div>
                <label for="po-contract-end-to" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Periode Berakhir Sampai</label>
                <input id="po-contract-end-to" type="date" name="po_end_to" value="{{ request('po_end_to') }}"
                       class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-200/70">
            <div class="flex flex-wrap items-center gap-4 text-xs text-gray-700">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="po_due_only" value="1" @checked(request()->boolean('po_due_only'))
                           class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                    <span>Hanya yang memiliki termin jatuh tempo (≤14 hari)</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="po_conflict_only" value="1" @checked(request()->boolean('po_conflict_only'))
                           class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                    <span>Hanya yang conflict</span>
                </label>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-xs font-semibold hover:bg-gray-800 transition">
                    <i class="fas fa-filter mr-1"></i> Terapkan Filter
                </button>
                @if(request()->hasAny(['po_search', 'po_status', 'po_payment_status', 'po_location_id', 'po_room', 'po_start_from', 'po_end_to', 'po_due_only', 'po_conflict_only']))
                    <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po']) }}"
                       class="px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-gray-600 text-xs font-semibold hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Empty state (no modern contracts and no legacy transactions) --}}
    @if($poContracts->isEmpty() && $poLegacyTransactions->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-200 p-10 text-center">
            <div class="w-12 h-12 rounded-full bg-orange-50 text-orange-600 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-door-open text-lg"></i>
            </div>
            <p class="font-semibold text-gray-800">Belum ada kontrak Private Office</p>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 max-w-lg mx-auto">
                Transaksi Private Office dari pemesanan online maupun invoice manual yang telah lunas akan muncul di sini untuk diterbitkan kontraknya.
            </p>
        </div>
    @endif

    {{-- ============================================================
         SECTION 1: DAFTAR KONTRAK PRIVATE OFFICE AKTIF / TERARSIP
    ============================================================ --}}
    @if($poContracts->isNotEmpty())
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800">Daftar Kontrak Aktif &amp; Terarsip</h3>
                <span class="text-xs text-gray-400">Menampilkan {{ $poContracts->count() }} dari {{ $poContracts->total() }} kontrak</span>
            </div>

            {{-- Tabel Kontrak PO --}}
            <div class="overflow-x-auto rounded-xl border border-gray-200 min-h-[360px]">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-[11px] uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left">No. Kontrak</th>
                            <th class="px-4 py-3 text-left">Pelanggan</th>
                            <th class="px-4 py-3 text-left">Unit &amp; Lokasi</th>
                            <th class="px-4 py-3 text-left">Periode Sewa</th>
                            <th class="px-4 py-3 text-right">Nilai &amp; Termin</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Dokumen</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($poContracts as $idx => $poContract)
                            @php
                                $isBottomRow = ($idx >= count($poContracts) - 2) && (count($poContracts) > 3);
                                $snapshot = is_array($poContract->po_snapshot) ? $poContract->po_snapshot : [];
                                $party = $snapshot['party'] ?? [];
                                $room = $snapshot['room'] ?? [];
                                $period = $snapshot['period'] ?? [];
                                $hasModernSnapshot = !empty($snapshot);
                                $activeAddendumsCount = $poContract->addendums->whereIn('status', ['active', 'renewed'])->count();
                                $totalAddendumsCount = $poContract->addendums->count();
                                $paymentStatus = $poContract->transaction?->status ?: 'pending';

                                $companyName = $party['company_name'] ?? $poContract->transaction?->company_name ?? '-';
                                $customerName = $party['nama_lengkap'] ?? $poContract->transaction?->nama_lengkap ?? '-';
                                $customerEmail = $party['email'] ?? $poContract->transaction?->email ?? '-';
                                $customerPhone = $party['phone'] ?? $poContract->transaction?->phone ?? '';
                                $unitNumber = $room['number'] ?? $poContract->transaction?->room?->room_number ?? $poContract->transaction?->room_number ?? '-';
                                $locationName = $room['location'] ?? $poContract->transaction?->location?->name ?? '-';
                                $periodeStr = ($poContract->start_date?->format('d/m/Y') ?? '-') . ' s/d ' . ($poContract->end_date?->format('d/m/Y') ?? '-');

                                $accurateDuration = \App\Services\PrivateOffice\LeasePeriodService::contractDurationLabel($poContract);

                                $unitDetailStr = 'Unit ' . $unitNumber . ' — ' . $locationName
                                    . (!empty($room['floor']) ? ' (Lantai ' . $room['floor'] . (!empty($room['capacity']) ? ', ' . $room['capacity'] . ' pax' : '') . ')' : '');

                                $totalAmountFormatted = 'Rp ' . number_format((int) ($poContract->display_total_amount ?? $poContract->transaction?->gross_amount ?? 0), 0, ',', '.');
                                $rentAmountFormatted = 'Rp ' . number_format((int) ($poContract->display_rent_amount ?? $poContract->transaction?->gross_amount ?? 0), 0, ',', '.');
                                $depositAmountFormatted = 'Rp ' . number_format((int) ($poContract->display_deposit_amount ?? $poContract->transaction?->deposit ?? 0), 0, ',', '.');

                                $cleanPhone = preg_replace('/[^0-9]/', '', (string) $customerPhone);
                                if (str_starts_with($cleanPhone, '0')) {
                                    $cleanPhone = '62' . substr($cleanPhone, 1);
                                }
                                $waMsg = "Halo {$customerName},\n\nBerikut informasi terkait kontrak sewa Private Office Anda dengan Nomor Kontrak: " . ($poContract->contract_number ?: '-') . " di Urban Office ({$locationName} - Unit {$unitNumber}).\n\nTerima kasih,\nUrban Office";
                                $waLink = $cleanPhone ? "https://wa.me/{$cleanPhone}?text=" . rawurlencode($waMsg) : '#';
                            @endphp
                            <tr class="bg-white hover:bg-gray-50/70 align-middle">
                                {{-- 1. No. Kontrak --}}
                                <td class="px-4 py-3">
                                    <p class="font-mono text-xs font-semibold text-gray-800 truncate max-w-[190px]" title="{{ $poContract->contract_number ?: 'Draft Kontrak' }}">
                                        {{ $poContract->contract_number ?: 'Draft Kontrak' }}
                                    </p>
                                    <p class="text-[11px] text-gray-400 font-mono mt-0.5 truncate max-w-[160px]" title="{{ $poContract->transaction?->order_id ?? '-' }}">
                                        {{ $poContract->transaction?->order_id ?? '-' }}
                                    </p>
                                </td>

                                {{-- 2. Pelanggan --}}
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-800 text-xs truncate max-w-[160px]" title="{{ $companyName }}">
                                        {{ $companyName }}
                                    </p>
                                    @if(mb_strtolower(trim($customerName)) !== mb_strtolower(trim($companyName)))
                                        <p class="text-[11px] text-gray-500 truncate max-w-[160px]" title="{{ $customerName }}">
                                            {{ $customerName }}
                                        </p>
                                    @endif
                                </td>

                                {{-- 3. Unit & Lokasi --}}
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-semibold text-gray-800 text-xs">Unit {{ $unitNumber }}</p>
                                    <p class="text-[11px] text-gray-500 truncate max-w-[130px]" title="{{ $locationName }}">{{ $locationName }}</p>
                                </td>

                                {{-- 4. Periode Sewa --}}
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-600">
                                    <p class="font-medium text-gray-800">{{ $poContract->start_date?->format('d/m/Y') ?? '-' }}</p>
                                    <p class="text-[11px] text-gray-400">s/d {{ $poContract->end_date?->format('d/m/Y') ?? '-' }}</p>
                                </td>

                                {{-- 5. Nilai & Termin --}}
                                <td class="px-4 py-3 text-right whitespace-nowrap text-xs">
                                    <p class="font-bold text-gray-800">{{ $totalAmountFormatted }}</p>
                                    @if(($poContract->installment_total ?? 0) > 0)
                                        <span class="inline-flex items-center mt-0.5 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $poContract->installment_paid === $poContract->installment_total ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                            {{ $poContract->installment_paid }}/{{ $poContract->installment_total }} Lunas
                                        </span>
                                    @endif
                                </td>

                                {{-- 6. Status --}}
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @include('layouts.admin.components.po-status-badge', ['status' => $poContract->status, 'type' => 'contract'])
                                </td>

                                {{-- 7. Dokumen --}}
                                <td class="px-4 py-3 text-center whitespace-nowrap text-xs">
                                    @if($poContract->document_ready || $poContract->hasEmaterai())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-medium text-emerald-700"
                                              title="{{ $poContract->ematerai_serial_number ? 'SN: ' . $poContract->ematerai_serial_number : 'Dokumen Bermaterai / Final' }}">
                                            <i class="fas fa-check-circle text-[10px]"></i> {{ $poContract->hasEmaterai() ? 'E-Materai' : 'PDF Final' }}
                                        </span>
                                    @elseif($poContract->signed_at)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 px-2 py-0.5 text-[11px] font-medium text-blue-700">
                                            <i class="fas fa-signature text-[10px]"></i> Sudah TTD
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-medium text-amber-700">
                                            <i class="far fa-clock text-[10px]"></i> Belum TTD
                                        </span>
                                    @endif
                                </td>

                                {{-- 9. Aksi (Satu Tombol Dropdown Titik Tiga persis seperti Virtual Office) --}}
                                <td class="px-4 py-3 text-right">
                                    <div class="relative inline-block text-left"
                                         x-data="{ openAction: false, menuStyle: '' }"
                                         @click.outside="openAction = false"
                                         @scroll.window="openAction = false"
                                         @close-po-actions.window="if ($event.detail !== 'c-{{ $poContract->id }}') openAction = false">
                                        <button type="button"
                                                @click="if (!openAction) {
                                                    $dispatch('close-po-actions', 'c-{{ $poContract->id }}');
                                                    const r = $event.currentTarget.getBoundingClientRect();
                                                    const left = Math.max(8, r.right - 224);
                                                    if (window.innerHeight - r.bottom < 340 && r.top > 340) {
                                                        menuStyle = `bottom: ${window.innerHeight - r.top + 6}px; left: ${left}px;`;
                                                    } else {
                                                        menuStyle = `top: ${r.bottom + 6}px; left: ${left}px;`;
                                                    }
                                                    openAction = true;
                                                } else {
                                                    openAction = false;
                                                }"
                                                class="p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-orange-200"
                                                title="Pilihan Aksi">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                                            </svg>
                                        </button>

                                        {{-- Dropdown Menu --}}
                                        <div x-show="openAction"
                                             x-cloak
                                             :style="menuStyle"
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="fixed z-[70] w-56 bg-white rounded-xl shadow-2xl border border-gray-100 py-1.5 divide-y divide-gray-100 text-left">

                                            {{-- Group 1: Info & WA --}}
                                            <div class="py-1">
                                                <button type="button"
                                                    @click="openAction = false; openPoDetailModal({
                                                        title: 'Detail Kontrak Private Office',
                                                        detailUrl: null,
                                                        pdfUrl: {{ json_encode(($poWorkflowEnabled && $hasModernSnapshot && Route::has('po.document')) ? route('po.document', $poContract) : null) }},
                                                        rows: [
                                                            { label: 'No. Kontrak', value: {{ json_encode($poContract->contract_number ?: 'Draft Kontrak') }} },
                                                            { label: 'Tanggal Kontrak', value: {{ json_encode($poContract->contract_date?->format('d/m/Y') ?? '-') }} },
                                                            { label: 'Order ID', value: {{ json_encode($poContract->transaction?->order_id ?? '-') }} },
                                                            { label: 'No. Invoice', value: {{ json_encode($poContract->invoice?->invoice_number ?? $poContract->transaction?->invoice?->invoice_number ?? '-') }} },
                                                            { label: 'Perusahaan', value: {{ json_encode($companyName) }} },
                                                            { label: 'Penanggung Jawab', value: {{ json_encode($customerName) }} },
                                                            { label: 'Email / Telepon', value: {{ json_encode($customerEmail . ($customerPhone ? ' / ' . $customerPhone : '')) }} },
                                                            { label: 'Unit & Lokasi', value: {{ json_encode($unitDetailStr) }} },
                                                            { label: 'Periode Sewa', value: {{ json_encode($periodeStr) }} },
                                                            { label: 'Durasi Sewa', value: {{ json_encode($accurateDuration) }} },
                                                            { label: 'Total Nilai Kontrak', value: {{ json_encode($totalAmountFormatted . ' (Sewa: ' . $rentAmountFormatted . ', Deposit: ' . $depositAmountFormatted . ')') }} },
                                                            { label: 'Status Termin', value: {{ json_encode(($poContract->installment_paid ?? 0) . '/' . ($poContract->installment_total ?? 0) . ' Termin Lunas') }} },
                                                            { label: 'Status Pembayaran', value: {{ json_encode($paymentStatus === 'settlement' ? 'Lunas (Settlement)' : strtoupper($paymentStatus)) }} },
                                                            { label: 'Status Kontrak', value: {{ json_encode(strtoupper($poContract->status)) }} },
                                                            { label: 'Status Dokumen', value: {{ json_encode(($poContract->signed_at ? 'Sudah TTD' : 'Belum TTD') . ($poContract->hasEmaterai() ? ' · E-Materai Terpasang' : '') . ' · Versi ' . ($poContract->latest_version_number ? 'v' . $poContract->latest_version_number : '-') . ' (' . ($poContract->version_count ?? 0) . ' arsip)') }} },
                                                            @if($totalAddendumsCount > 0)
                                                            { label: 'Addendum', value: {{ json_encode($totalAddendumsCount . ' Addendum (' . $activeAddendumsCount . ' aktif)') }} },
                                                            @endif
                                                            @if($poContract->termination_reason)
                                                            { label: 'Alasan Terminasi', value: {{ json_encode($poContract->termination_reason) }} },
                                                            @endif
                                                        ]
                                                    })"
                                                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span>Lihat Detail Kontrak</span>
                                                </button>

                                                @if($cleanPhone)
                                                    <a href="{{ $waLink }}" target="_blank" @click="openAction = false"
                                                       class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-green-600 hover:bg-green-50 transition-colors">
                                                        <i class="fab fa-whatsapp w-4 text-center text-green-500 text-sm"></i>
                                                        <span>Kirim Notifikasi WA</span>
                                                    </a>
                                                @endif
                                            </div>

                                            {{-- Group 2: Download & Legalitas --}}
                                            <div class="py-1">
                                                {{-- Pasang E-Materai / Kelola E-Materai (sama seperti Virtual Office) --}}
                                                @if($poWorkflowEnabled && $hasModernSnapshot)
                                                    <button type="button"
                                                        @click="openAction = false; $dispatch('open-ematerai-modal', {
                                                            contract_id: {{ $poContract->id }},
                                                            contract_number: {{ json_encode($poContract->contract_number ?: ($poContract->transaction?->order_id ?? 'Draft Kontrak')) }},
                                                            ematerai_url: {{ json_encode($poContract->ematerai_url) }},
                                                            ematerai_serial_number: {{ json_encode($poContract->ematerai_serial_number) }},
                                                            has_ematerai_pdf: {{ ($poContract->hasEmateraiPdf() || $poContract->document_ready) ? 'true' : 'false' }},
                                                            upload_url: {{ json_encode(route('admin.contracts.upload-ematerai', $poContract)) }},
                                                            remove_url: {{ json_encode(route('admin.contracts.remove-ematerai', $poContract)) }}
                                                        })"
                                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium {{ ($poContract->document_ready || $poContract->hasEmaterai()) ? 'text-emerald-600 hover:bg-emerald-50' : 'text-amber-600 hover:bg-amber-50' }} transition-colors">
                                                        <svg class="w-4 h-4 {{ ($poContract->document_ready || $poContract->hasEmaterai()) ? 'text-emerald-500' : 'text-amber-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                        </svg>
                                                        <span>{{ ($poContract->document_ready || $poContract->hasEmaterai()) ? 'Kelola E-Materai' : 'Pasang E-Materai' }}</span>
                                                    </button>
                                                @endif

                                                {{-- Download PDF Kontrak --}}
                                                @if($poWorkflowEnabled && $hasModernSnapshot && Route::has('po.document'))
                                                    <a href="{{ route('po.document', $poContract) }}{{ $poContract->document_ready ? '?final=1' : '' }}" target="_blank" @click="openAction = false"
                                                       class="w-full flex items-center justify-between px-3.5 py-2 text-xs font-medium text-blue-600 hover:bg-blue-50 transition-colors">
                                                        <div class="flex items-center gap-2.5">
                                                            <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                            </svg>
                                                            <span>Download PDF Kontrak</span>
                                                        </div>
                                                        @if(!$poContract->signed_at && !$poContract->document_ready && !$poContract->hasEmaterai())
                                                            <span class="text-[9px] bg-amber-50 text-amber-700 font-normal px-1.5 py-0.5 rounded border border-amber-200">Tanpa TTD</span>
                                                        @endif
                                                    </a>
                                                @elseif($poContract->file_path)
                                                    <a href="{{ route('admin.contracts.download', $poContract) }}" target="_blank" @click="openAction = false"
                                                       class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-blue-600 hover:bg-blue-50 transition-colors">
                                                        <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                        </svg>
                                                        <span>Download PDF Kontrak</span>
                                                    </a>
                                                @endif

                                                {{-- Edit Legalitas & Terbitkan --}}
                                                @if($poWorkflowEnabled && $poContract->transaction && Route::has('po.issue-legacy'))
                                                    <button type="button"
                                                        @click="openAction = false; openPoGenerateModal({
                                                            transaction_id: {{ $poContract->transaction->id }},
                                                            contract_id: {{ $poContract->id }},
                                                            order_id: {{ json_encode($poContract->transaction->order_id ?? '-') }},
                                                            action_url: {{ json_encode(route('po.issue-legacy', $poContract->transaction)) }},
                                                            contract_date: {{ json_encode($poContract->contract_date?->format('Y-m-d') ?? $poContract->transaction->contract_date?->format('Y-m-d') ?? date('Y-m-d')) }},
                                                            company_name: {{ json_encode($party['company_name'] ?? $poContract->transaction->company_name ?? '') }},
                                                            entity_type: {{ json_encode($party['entity_type'] ?? $poContract->transaction->entity_type ?? '') }},
                                                            nama_lengkap: {{ json_encode($party['nama_lengkap'] ?? $poContract->transaction->nama_lengkap ?? '') }},
                                                            representative_position: {{ json_encode($party['representative_position'] ?? '') }},
                                                            nik: {{ json_encode($party['nik'] ?? $poContract->transaction->nik ?? '') }},
                                                            identity_type: {{ json_encode($party['identity_type'] ?? $poContract->transaction->identity_type ?? 'ktp') }},
                                                            npwp: {{ json_encode($party['npwp'] ?? $poContract->transaction->npwp ?? '') }},
                                                            business_field: {{ json_encode($party['business_field'] ?? $poContract->transaction->business_field ?? '') }},
                                                            company_address: {{ json_encode($party['company_address'] ?? $poContract->transaction->company_address ?? '') }},
                                                            unit_label: {{ json_encode('Unit ' . $unitNumber . ' (' . $locationName . ')') }}
                                                        })"
                                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition-colors">
                                                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                                        </svg>
                                                        <span>Edit Legalitas &amp; Terbitkan</span>
                                                    </button>
                                                @endif

                                                {{-- Update Durasi (Bonus Bulan) - Khusus Finance / Superadmin --}}
                                                @if($isFinanceOrSuper && $poWorkflowEnabled && $poContract->status !== 'terminated' && Route::has('po.duration'))
                                                    <button type="button"
                                                        @click="openAction = false; openPoDurationModal({
                                                            contract_number: {{ json_encode($poContract->contract_number ?: 'Draft Kontrak') }},
                                                            company_name: {{ json_encode($companyName) }},
                                                            nama_lengkap: {{ json_encode($customerName) }},
                                                            start_date: {{ json_encode($poContract->start_date?->format('Y-m-d') ?? date('Y-m-d')) }},
                                                            current_end_date: {{ json_encode($poContract->end_date?->format('Y-m-d') ?? '') }},
                                                            action_url: {{ json_encode(route('po.duration', $poContract)) }}
                                                        })"
                                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-amber-700 bg-amber-50/50 hover:bg-amber-100/70 transition-colors">
                                                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <span>Update Durasi (Bonus Bulan)</span>
                                                    </button>
                                                @endif

                                                {{-- Perpanjang Sewa & Pindah Unit --}}
                                                @if($poWorkflowEnabled && $hasModernSnapshot && !in_array($poContract->status, ['draft', 'terminated'], true) && Route::has('po.renew'))
                                                    <a href="{{ route('po.renew', $poContract) }}" @click="openAction = false"
                                                       class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-purple-700 hover:bg-purple-50 transition-colors">
                                                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                        </svg>
                                                        <span>Perpanjang Kontrak</span>
                                                    </a>
                                                    <a href="{{ route('po.renew', [$poContract, 'kind' => 'transfer']) }}" @click="openAction = false"
                                                       class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-blue-700 hover:bg-blue-50 transition-colors">
                                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                                        </svg>
                                                        <span>Pindah Unit</span>
                                                    </a>
                                                @endif
                                            </div>

                                            {{-- Group 3: Status Management --}}
                                            @if($poWorkflowEnabled && $poContract->status !== 'terminated')
                                                <div class="py-1">
                                                    @if($poContract->status !== 'expired' && Route::has('po.expire'))
                                                        <form method="POST" action="{{ route('po.expire', $poContract) }}"
                                                              onsubmit="return confirm('Tandai kontrak Private Office ini sebagai EXPIRED?');">
                                                            @csrf
                                                            <button type="submit"
                                                                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-orange-600 hover:bg-orange-50 transition-colors">
                                                                <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                                </svg>
                                                                <span>Tandai Expired</span>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if(Route::has('po.terminate'))
                                                        <button type="button"
                                                            @click="openAction = false; openPoTerminateModal({
                                                                contract_id: {{ $poContract->id }},
                                                                contract_number: {{ json_encode($poContract->contract_number ?: 'Draft Kontrak') }},
                                                                company_name: {{ json_encode($companyName) }},
                                                                customer_name: {{ json_encode($customerName) }},
                                                                unit_label: {{ json_encode('Unit ' . $unitNumber . ' — ' . $locationName) }},
                                                                action_url: {{ json_encode(route('po.terminate', $poContract)) }}
                                                            })"
                                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-red-600 hover:bg-red-50 transition-colors">
                                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                            </svg>
                                                            <span>Terminasi Kontrak</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $poContracts->links() }}</div>
        </div>
    @endif

    {{-- ============================================================
         SECTION 2: TRANSAKSI PRIVATE OFFICE (MENUNGGU GENERATE / HISTORIS)
         Menggunakan Satu Tombol Dropdown Titik Tiga (⋮) dengan Beberapa Opsi seperti Virtual Office
    ============================================================ --}}
    @if($poLegacyTransactions->isNotEmpty())
        <div class="space-y-3 pt-4 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">Menunggu Generate Kontrak (Transaksi PO existing)</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Klik tombol titik tiga (<strong>⋮</strong>) pada kolom <strong>Tindakan</strong> untuk membuka menu opsi kontrak (Lihat Detail, Pasang E-Materai, Download PDF, Edit Legalitas &amp; Terbitkan, Update Durasi, Tandai Expired, atau Terminasi Kontrak).
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="bg-gray-50 text-[11px] uppercase text-gray-600 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left">Order / Invoice</th>
                            <th class="px-4 py-3 text-left">Perusahaan / Penyewa</th>
                            <th class="px-4 py-3 text-left">Unit &amp; Lokasi</th>
                            <th class="px-4 py-3 text-left">Tanggal Booking &amp; Durasi</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-center">Status Transaksi</th>
                            <th class="px-4 py-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($poLegacyTransactions as $tIdx => $legacyTrx)
                            @php
                                $isBottomTrxRow = ($tIdx >= count($poLegacyTransactions) - 1) && (count($poLegacyTransactions) > 3);
                                $durationLabel = $legacyTrx->tahun
                                    ? $legacyTrx->tahun . ' tahun'
                                    : ($legacyTrx->bulan ? $legacyTrx->bulan . ' bulan' : ($legacyTrx->hari ? $legacyTrx->hari . ' hari' : ($legacyTrx->paket ?: '-')));
                                $legacyUnit = $legacyTrx->room?->room_number ? 'Ruang ' . $legacyTrx->room->room_number : ($legacyTrx->room_number ?: '-');
                                $legacyLocation = $legacyTrx->location?->name ?? '-';
                                $legacyCustomer = $legacyTrx->nama_lengkap ?: ($legacyTrx->user?->name ?? '-');
                                $legacyCompany = $legacyTrx->company_name ?: '-';
                                $legacyTotalFormatted = 'Rp ' . number_format((int) ($legacyTrx->gross_amount ?? 0), 0, ',', '.');
                                $legacyStart = ($legacyTrx->booking_date ?? $legacyTrx->created_at ?? now())->format('Y-m-d');
                                $legacyEnd = $legacyTrx->bulan
                                    ? \Carbon\Carbon::parse($legacyStart)->addMonths((int) $legacyTrx->bulan)->subDay()->format('Y-m-d')
                                    : ($legacyTrx->tahun
                                        ? \Carbon\Carbon::parse($legacyStart)->addYears((int) $legacyTrx->tahun)->subDay()->format('Y-m-d')
                                        : \Carbon\Carbon::parse($legacyStart)->addDays(max(1, (int) ($legacyTrx->hari ?: 1)))->subDay()->format('Y-m-d'));

                                $legacyPhone = preg_replace('/[^0-9]/', '', (string) ($legacyTrx->phone ?? ''));
                                if (str_starts_with($legacyPhone, '0')) {
                                    $legacyPhone = '62' . substr($legacyPhone, 1);
                                }
                                $legacyWaMsg = "Halo {$legacyCustomer},\n\nBerikut informasi terkait layanan Private Office Anda dengan Order ID: {$legacyTrx->order_id} di Urban Office ({$legacyLocation} - {$legacyUnit}).\n\nTerima kasih,\nUrban Office";
                                $legacyWaLink = $legacyPhone ? "https://wa.me/{$legacyPhone}?text=" . rawurlencode($legacyWaMsg) : '#';
                            @endphp
                            <tr class="bg-white hover:bg-gray-50 transition align-middle">
                                <td class="px-4 py-3">
                                    <p class="font-mono text-xs font-semibold text-gray-800 truncate max-w-[180px]" title="{{ $legacyTrx->order_id }}">{{ $legacyTrx->order_id }}</p>
                                    <p class="text-[11px] text-gray-400 mt-0.5 truncate max-w-[160px]">{{ $legacyTrx->invoice?->invoice_number ?? 'Tanpa nomor invoice' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 text-xs truncate max-w-[160px]" title="{{ $legacyCompany }}">{{ $legacyCompany }}</p>
                                    @if(mb_strtolower(trim($legacyCustomer)) !== mb_strtolower(trim($legacyCompany)))
                                        <p class="text-[11px] text-gray-500 truncate max-w-[160px]" title="{{ $legacyCustomer }}">{{ $legacyCustomer }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-medium text-gray-800 text-xs">{{ $legacyUnit }}</p>
                                    <p class="text-[11px] text-gray-500 truncate max-w-[130px]" title="{{ $legacyLocation }}">{{ $legacyLocation }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    <p class="font-medium text-gray-800">{{ $legacyTrx->booking_date?->format('d/m/Y') ?? $legacyTrx->created_at?->format('d/m/Y') ?? '-' }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $durationLabel }}</p>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-800 text-xs whitespace-nowrap">
                                    {{ $legacyTotalFormatted }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @include('layouts.admin.components.po-status-badge', ['status' => $legacyTrx->status ?: 'pending', 'type' => 'payment'])
                                </td>

                                {{-- TINDAKAN: Satu Tombol Dropdown Titik Tiga (⋮) dengan Beberapa Opsi seperti Gambar Kedua --}}
                                <td class="px-4 py-3 text-right">
                                    <div class="relative inline-block text-left"
                                         x-data="{ openAction: false, menuStyle: '' }"
                                         @click.outside="openAction = false"
                                         @scroll.window="openAction = false"
                                         @close-po-actions.window="if ($event.detail !== 't-{{ $legacyTrx->id }}') openAction = false">
                                        <button type="button"
                                                @click="if (!openAction) {
                                                    $dispatch('close-po-actions', 't-{{ $legacyTrx->id }}');
                                                    const r = $event.currentTarget.getBoundingClientRect();
                                                    const left = Math.max(8, r.right - 224);
                                                    if (window.innerHeight - r.bottom < 340 && r.top > 340) {
                                                        menuStyle = `bottom: ${window.innerHeight - r.top + 6}px; left: ${left}px;`;
                                                    } else {
                                                        menuStyle = `top: ${r.bottom + 6}px; left: ${left}px;`;
                                                    }
                                                    openAction = true;
                                                } else {
                                                    openAction = false;
                                                }"
                                                class="p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-orange-200"
                                                title="Pilihan Aksi">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                                            </svg>
                                        </button>

                                        {{-- Dropdown Menu --}}
                                        <div x-show="openAction"
                                             x-cloak
                                             :style="menuStyle"
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="fixed z-[70] w-56 bg-white rounded-xl shadow-2xl border border-gray-100 py-1.5 divide-y divide-gray-100 text-left">

                                            {{-- Group 1: Info & WA --}}
                                            <div class="py-1">
                                                <button type="button"
                                                    @click="openAction = false; openPoDetailModal({
                                                        title: 'Detail Kontrak / Transaksi Private Office',
                                                        detailUrl: {{ json_encode(($legacyTrx->invoice && Route::has('admin.invoices.index')) ? route('admin.invoices.index', ['search' => $legacyTrx->invoice->invoice_number ?: $legacyTrx->order_id]) : null) }},
                                                        detailLabel: 'Lihat Invoice',
                                                        pdfUrl: {{ json_encode(($poWorkflowEnabled && $legacyTrx->status === 'settlement' && Route::has('po.transaction.document')) ? route('po.transaction.document', $legacyTrx) : null) }},
                                                        rows: [
                                                            { label: 'Order ID', value: {{ json_encode($legacyTrx->order_id) }} },
                                                            { label: 'Invoice', value: {{ json_encode($legacyTrx->invoice?->invoice_number ?? 'Belum ada invoice') }} },
                                                            { label: 'Pelanggan', value: {{ json_encode($legacyCustomer) }} },
                                                            { label: 'Perusahaan', value: {{ json_encode($legacyCompany) }} },
                                                            { label: 'Unit & Lokasi', value: {{ json_encode($legacyUnit . ' — ' . $legacyLocation) }} },
                                                            { label: 'Tanggal Mulai / Durasi', value: {{ json_encode(($legacyTrx->booking_date?->format('d/m/Y') ?? '-') . ' (' . $durationLabel . ')') }} },
                                                            { label: 'Total Pembayaran', value: {{ json_encode($legacyTotalFormatted) }} },
                                                            { label: 'Status Pembayaran', value: {{ json_encode($legacyTrx->status === 'settlement' ? 'Lunas (Settlement)' : 'Menunggu Pembayaran (Pending)') }} },
                                                        ]
                                                    })"
                                                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span>Lihat Detail Kontrak</span>
                                                </button>

                                                @if($legacyPhone)
                                                    <a href="{{ $legacyWaLink }}" target="_blank" @click="openAction = false"
                                                       class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-green-600 hover:bg-green-50 transition-colors">
                                                        <i class="fab fa-whatsapp w-4 text-center text-green-500 text-sm"></i>
                                                        <span>Kirim Notifikasi WA</span>
                                                    </a>
                                                @endif
                                            </div>

                                            {{-- Group 2: Download & Legalitas --}}
                                            <div class="py-1">
                                                {{-- Pasang E-Materai --}}
                                                @if($poWorkflowEnabled && $legacyTrx->status === 'settlement' && Route::has('po.transaction.stamp'))
                                                    <button type="button"
                                                        @click="openAction = false; $dispatch('open-ematerai-modal', {
                                                            contract_id: null,
                                                            contract_number: {{ json_encode($legacyTrx->order_id) }},
                                                            ematerai_url: null,
                                                            ematerai_serial_number: '',
                                                            has_ematerai_pdf: false,
                                                            upload_url: {{ json_encode(route('po.transaction.stamp', $legacyTrx)) }},
                                                            remove_url: ''
                                                        })"
                                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-amber-600 hover:bg-amber-50 transition-colors">
                                                        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                        </svg>
                                                        <span>Pasang E-Materai</span>
                                                    </button>
                                                @endif

                                                {{-- Download PDF Kontrak --}}
                                                @if($poWorkflowEnabled && $legacyTrx->status === 'settlement' && Route::has('po.transaction.document'))
                                                    <a href="{{ route('po.transaction.document', $legacyTrx) }}" target="_blank" @click="openAction = false"
                                                       class="w-full flex items-center justify-between px-3.5 py-2 text-xs font-medium text-blue-600 hover:bg-blue-50 transition-colors">
                                                        <div class="flex items-center gap-2.5">
                                                            <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                            </svg>
                                                            <span>Download PDF Kontrak</span>
                                                        </div>
                                                        <span class="text-[9px] bg-amber-50 text-amber-700 font-normal px-1.5 py-0.5 rounded border border-amber-200">Tanpa TTD</span>
                                                    </a>
                                                @endif

                                                {{-- Lihat Invoice --}}
                                                @if($legacyTrx->invoice && Route::has('admin.invoices.index'))
                                                    <a href="{{ route('admin.invoices.index', ['search' => $legacyTrx->invoice->invoice_number ?: $legacyTrx->order_id]) }}" @click="openAction = false"
                                                       class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-orange-600 hover:bg-orange-50 transition-colors">
                                                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                        </svg>
                                                        <span>Lihat Invoice</span>
                                                    </a>
                                                @endif

                                                {{-- Edit Legalitas & Terbitkan --}}
                                                @if($poWorkflowEnabled && Route::has('po.issue-legacy'))
                                                    <button type="button"
                                                        @click="openAction = false; openPoGenerateModal({
                                                            transaction_id: {{ $legacyTrx->id }},
                                                            contract_id: null,
                                                            order_id: {{ json_encode($legacyTrx->order_id) }},
                                                            action_url: {{ json_encode(route('po.issue-legacy', $legacyTrx)) }},
                                                            contract_date: {{ json_encode(($legacyTrx->contract_date ?? $legacyTrx->booking_date ?? now())->format('Y-m-d')) }},
                                                            company_name: {{ json_encode($legacyTrx->company_name ?? '') }},
                                                            entity_type: {{ json_encode($legacyTrx->entity_type ?? '') }},
                                                            nama_lengkap: {{ json_encode($legacyTrx->nama_lengkap ?: ($legacyTrx->user?->name ?? '')) }},
                                                            representative_position: '',
                                                            nik: {{ json_encode($legacyTrx->nik ?? '') }},
                                                            identity_type: {{ json_encode($legacyTrx->identity_type ?: 'ktp') }},
                                                            npwp: {{ json_encode($legacyTrx->npwp ?? '') }},
                                                            business_field: {{ json_encode($legacyTrx->business_field ?? '') }},
                                                            company_address: {{ json_encode($legacyTrx->company_address ?? '') }},
                                                            unit_label: {{ json_encode($legacyUnit . ' (' . $legacyLocation . ')') }}
                                                        })"
                                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition-colors">
                                                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                                        </svg>
                                                        <span>Edit Legalitas &amp; Terbitkan</span>
                                                    </button>
                                                @endif

                                                {{-- Update Durasi (Bonus Bulan) --}}
                                                @if($isFinanceOrSuper && $poWorkflowEnabled && $legacyTrx->status === 'settlement' && Route::has('po.transaction.duration'))
                                                    <button type="button"
                                                        @click="openAction = false; openPoDurationModal({
                                                            contract_number: {{ json_encode($legacyTrx->order_id) }},
                                                            company_name: {{ json_encode($legacyCompany) }},
                                                            nama_lengkap: {{ json_encode($legacyCustomer) }},
                                                            start_date: {{ json_encode($legacyStart) }},
                                                            current_end_date: {{ json_encode($legacyEnd) }},
                                                            action_url: {{ json_encode(route('po.transaction.duration', $legacyTrx)) }}
                                                        })"
                                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-amber-700 bg-amber-50/50 hover:bg-amber-100/70 transition-colors">
                                                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <span>Update Durasi (Bonus Bulan)</span>
                                                    </button>
                                                @endif
                                            </div>

                                            {{-- Group 3: Status Management --}}
                                            @if($poWorkflowEnabled && !in_array($legacyTrx->status, ['cancel', 'cancelled', 'deny'], true))
                                                <div class="py-1">
                                                    @if($legacyTrx->status === 'settlement' && Route::has('po.transaction.expire'))
                                                        <form method="POST" action="{{ route('po.transaction.expire', $legacyTrx) }}"
                                                              onsubmit="return confirm('Tandai kontrak Private Office ini sebagai EXPIRED?');">
                                                            @csrf
                                                            <button type="submit"
                                                                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-orange-600 hover:bg-orange-50 transition-colors">
                                                                <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                                </svg>
                                                                <span>Tandai Expired</span>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if(Route::has('po.transaction.terminate'))
                                                        <button type="button"
                                                            @click="openAction = false; openPoTerminateModal({
                                                                contract_id: null,
                                                                contract_number: {{ json_encode($legacyTrx->order_id) }},
                                                                company_name: {{ json_encode($legacyCompany) }},
                                                                customer_name: {{ json_encode($legacyCustomer) }},
                                                                unit_label: {{ json_encode($legacyUnit . ' — ' . $legacyLocation) }},
                                                                action_url: {{ json_encode(route('po.transaction.terminate', $legacyTrx)) }}
                                                            })"
                                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-red-600 hover:bg-red-50 transition-colors">
                                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                            </svg>
                                                            <span>Terminasi Kontrak</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $poLegacyTransactions->links() }}</div>
        </div>
    @endif

    {{-- ============================================================
         POPUP MODAL 1: DETAIL KONTRAK / TRANSAKSI PO
    ============================================================ --}}
    <div x-show="showPoDetailModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="closePoDetailModal()">
        <div class="fixed inset-0 bg-black/40 backdrop-blur-[1px]" @click="closePoDetailModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md z-10 overflow-hidden"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-800" x-text="poDetail.title"></h3>
                <button type="button" @click="closePoDetailModal()" class="text-gray-400 hover:text-gray-600 transition p-1 rounded-lg hover:bg-gray-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="divide-y divide-gray-50 px-5 py-2 max-h-[70vh] overflow-y-auto">
                <template x-for="row in poDetail.rows" :key="row.label">
                    <div class="py-2.5 flex justify-between items-start gap-4">
                        <span class="text-xs text-gray-400 shrink-0 w-36" x-text="row.label"></span>
                        <span class="text-xs font-medium text-gray-800 text-right break-all" x-text="row.value || '-'"></span>
                    </div>
                </template>
            </div>
            <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex flex-wrap justify-end gap-2">
                <template x-if="poDetail.pdfUrl">
                    <a :href="poDetail.pdfUrl" target="_blank"
                       class="px-3.5 py-1.5 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition">
                        <i class="far fa-file-pdf mr-1"></i> Pratinjau PDF
                    </a>
                </template>
                <template x-if="poDetail.detailUrl">
                    <a :href="poDetail.detailUrl"
                       class="px-3.5 py-1.5 text-xs font-medium text-white bg-orange-500 rounded-lg hover:bg-orange-600 transition">
                        <span x-text="poDetail.detailLabel || 'Buka Halaman Detail'"></span>
                    </a>
                </template>
                <button type="button" @click="closePoDetailModal()"
                        class="px-4 py-1.5 text-xs font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- ============================================================
         POPUP MODAL 2: GENERATE / KONFIRMASI DATA LEGALITAS KONTRAK PO
    ============================================================ --}}
    <div x-show="showPoGenerateModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="closePoGenerateModal()">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-[1px] transition-opacity" @click="closePoGenerateModal()"></div>

        <div class="relative bg-white rounded-2xl text-left shadow-2xl border border-gray-100 w-full max-w-xl max-h-[92vh] flex flex-col z-10 overflow-hidden"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            <form method="POST" :action="poGenerateForm.action_url" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="return_to_list" value="1">

                {{-- Modal Header --}}
                <div class="px-5 py-4 border-b border-gray-100 flex items-start justify-between gap-3 shrink-0 bg-white">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-purple-100">
                            <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-gray-900 leading-snug"
                                x-text="poGenerateForm.contract_id ? 'Edit Legalitas & Terbitkan Ulang Kontrak PO' : 'Konfirmasi Data & Terbitkan Kontrak PO'">
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5 truncate">
                                Order: <span class="font-mono font-semibold text-gray-700" x-text="poGenerateForm.order_id"></span>
                                · <span x-text="poGenerateForm.unit_label"></span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closePoGenerateModal()"
                            class="text-gray-400 hover:text-gray-600 transition p-1 rounded-lg hover:bg-gray-100 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Modal Body (Full Width, Clean Vertical Scroll Only When Viewport Is Small) --}}
                <div class="px-5 py-4 space-y-3.5 text-left overflow-y-auto flex-1 w-full">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                Tanggal Kontrak <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="contract_date" x-model="poGenerateForm.contract_date" required
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                Bentuk Badan Usaha / Tipe Entitas
                            </label>
                            <select name="entity_type" x-model="poGenerateForm.entity_type"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500 bg-white">
                                <option value="">— Pilih Bentuk Badan Usaha —</option>
                                <option value="pt">PT (Perseroan Terbatas)</option>
                                <option value="cv">CV (Commanditaire Vennootschap)</option>
                                <option value="pt_perorangan">PT Perorangan (Perseroan Perorangan)</option>
                                <option value="firma">Firma (Fa)</option>
                                <option value="koperasi">Koperasi</option>
                                <option value="persekutuan_perdata">Persekutuan Perdata (Maatschap)</option>
                                <option value="yayasan">Yayasan</option>
                                <option value="perorangan">Perorangan / Usaha Dagang (UD)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">
                            Nama Perusahaan / Instansi <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="company_name" x-model="poGenerateForm.company_name" required
                               placeholder="Contoh: PT Maju Bersama"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                Nama Penanggung Jawab <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama_lengkap" x-model="poGenerateForm.nama_lengkap" required
                                   placeholder="Nama Direktur / Penyewa"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                Jabatan Penanggung Jawab
                            </label>
                            <input type="text" name="representative_position" x-model="poGenerateForm.representative_position"
                                   placeholder="Misal: Direktur / Penyewa"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Jenis Identitas</label>
                            <select name="identity_type" x-model="poGenerateForm.identity_type"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500 bg-white">
                                <option value="ktp">KTP (NIK)</option>
                                <option value="sim">SIM</option>
                                <option value="passport">Paspor</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Nomor Identitas (NIK / SIM / Paspor)</label>
                            <input type="text" name="nik" x-model="poGenerateForm.nik"
                                   placeholder="16 digit NIK / Nomor Identitas"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500 font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">NPWP</label>
                            <input type="text" name="npwp" x-model="poGenerateForm.npwp"
                                   placeholder="00.000.000.0-000.000"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Bidang Usaha (KBLI)</label>
                            <input type="text" name="business_field" x-model="poGenerateForm.business_field"
                                   placeholder="Contoh: Perdagangan Besar"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Alamat Perusahaan / Domisili</label>
                        <textarea name="company_address" x-model="poGenerateForm.company_address" rows="2"
                                  placeholder="Alamat lengkap perusahaan / penyewa..."
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-purple-500 focus:border-purple-500"></textarea>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="bg-gray-50 px-5 py-3.5 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 shrink-0">
                    <button type="button" @click="closePoGenerateModal()"
                            class="w-full sm:w-auto inline-flex justify-center rounded-xl border border-gray-300 shadow-xs px-4 py-2 bg-white text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="w-full sm:w-auto inline-flex justify-center rounded-xl border border-transparent shadow-xs px-4 py-2 bg-purple-600 text-xs sm:text-sm font-semibold text-white hover:bg-purple-700 focus:outline-none transition">
                        <span x-text="poGenerateForm.contract_id ? 'Simpan Perubahan & Terbitkan Ulang' : 'Terbitkan Kontrak PO'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============================================================
         POPUP MODAL 3: PASANG E-MATERAI / UPLOAD PDF FINAL BERMATERAI
    ============================================================ --}}
    <div x-show="showPoStampModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="closePoStampModal()">
        <div class="fixed inset-0 bg-black/40 backdrop-blur-[1px]" @click="closePoStampModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md z-10 overflow-hidden">
            <form method="POST" :action="poStampForm.action_url" enctype="multipart/form-data">
                @csrf
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800">Pasang E-Materai / Upload PDF Final</h3>
                    <button type="button" @click="closePoStampModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-5 space-y-3 text-xs text-gray-600">
                    <p>
                        Kontrak / Order: <strong class="font-mono text-gray-800" x-text="poStampForm.contract_number"></strong><br>
                        Perusahaan: <strong class="text-gray-800" x-text="poStampForm.company_name"></strong>
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih File PDF Final Bermaterai (.pdf, maks 8MB)</label>
                        <input type="file" name="final_pdf" accept="application/pdf" required
                               class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    </div>
                </div>
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="closePoStampModal()" class="px-4 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-600 hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                        Upload &amp; Simpan PDF Final
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============================================================
         POPUP MODAL 4: UPDATE DURASI (BONUS BULAN)
    ============================================================ --}}
    <div x-show="showPoDurationModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="closePoDurationModal()">
        <div class="fixed inset-0 bg-black/40 backdrop-blur-[1px]" @click="closePoDurationModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl border border-amber-200 w-full max-w-md z-10 overflow-hidden">
            <form method="POST" :action="poDurationForm.action_url">
                @csrf
                <div class="px-5 py-4 bg-amber-50 border-b border-amber-100 flex items-center justify-between">
                    <div class="flex items-center gap-2 text-amber-800">
                        <i class="fas fa-clock text-amber-600"></i>
                        <h3 class="text-sm font-bold">Update Durasi Kontrak PO (Bonus Bulan)</h3>
                    </div>
                    <button type="button" @click="closePoDurationModal()" class="text-amber-500 hover:text-amber-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-3 text-xs text-gray-600">
                    <div class="rounded-xl bg-gray-50 border border-gray-200 p-3 space-y-1">
                        <p>Kontrak / Order: <strong class="font-mono text-gray-900" x-text="poDurationForm.contract_number"></strong></p>
                        <p>Perusahaan: <strong class="text-gray-900" x-text="poDurationForm.company_name"></strong> (<span x-text="poDurationForm.nama_lengkap"></span>)</p>
                        <p>Mulai Sewa: <strong class="text-gray-900" x-text="poDurationForm.start_date"></strong></p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tambah Cepat Bonus Bulan</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="addPoBonusMonths(1)" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold hover:bg-amber-100">+1 Bulan</button>
                            <button type="button" @click="addPoBonusMonths(2)" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold hover:bg-amber-100">+2 Bulan</button>
                            <button type="button" @click="addPoBonusMonths(3)" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold hover:bg-amber-100">+3 Bulan</button>
                            <button type="button" @click="addPoBonusMonths(6)" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold hover:bg-amber-100">+6 Bulan</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Berakhir Baru <span class="text-red-500">*</span></label>
                        <input type="date" name="end_date" x-model="poDurationForm.end_date" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs sm:text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan Perubahan Durasi</label>
                        <textarea name="duration_notes" x-model="poDurationForm.duration_notes" rows="2"
                                  placeholder="Misal: Bonus 1 bulan sesuai kesepakatan manajemen..."
                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs sm:text-sm focus:border-amber-500 focus:ring-amber-500"></textarea>
                    </div>
                </div>

                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="closePoDurationModal()"
                            class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition">
                        Simpan Durasi Baru
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============================================================
         POPUP MODAL 5: KONFIRMASI TERMINASI KONTRAK PO
    ============================================================ --}}
    <div x-show="showPoTerminateModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="closePoTerminateModal()">
        <div class="fixed inset-0 bg-black/40 backdrop-blur-[1px]" @click="closePoTerminateModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl border border-red-200 w-full max-w-md z-10 overflow-hidden">
            <form method="POST" :action="poTerminateForm.action_url">
                @csrf
                <div class="px-5 py-4 bg-red-50 border-b border-red-100 flex items-center justify-between">
                    <div class="flex items-center gap-2 text-red-800">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                        <h3 class="text-sm font-bold">Konfirmasi Terminasi Kontrak PO</h3>
                    </div>
                    <button type="button" @click="closePoTerminateModal()" class="text-red-400 hover:text-red-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-3 text-xs text-gray-600">
                    <div class="rounded-xl bg-gray-50 border border-gray-200 p-3 space-y-1">
                        <p>No. Kontrak / Order: <strong class="font-mono text-gray-900" x-text="poTerminateForm.contract_number"></strong></p>
                        <p>Perusahaan: <strong class="text-gray-900" x-text="poTerminateForm.company_name"></strong> (<span x-text="poTerminateForm.customer_name"></span>)</p>
                        <p>Unit: <strong class="text-gray-900" x-text="poTerminateForm.unit_label"></strong></p>
                    </div>

                    <p class="text-red-700 leading-relaxed">
                        Menghentikan kontrak ini akan membatalkan seluruh termin pembayaran yang masih <em>pending</em>, menghentikan addendum terkait, dan melepaskan alokasi ruangan agar dapat disewakan kembali.
                    </p>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Alasan Terminasi Kontrak <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reason" x-model="poTerminateForm.reason" rows="3" required
                                  placeholder="Tuliskan alasan penghentian kontrak secara jelas untuk kebutuhan audit..."
                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs sm:text-sm focus:border-red-500 focus:ring-red-500"></textarea>
                    </div>
                </div>

                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="closePoTerminateModal()"
                            class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 transition">
                        Hentikan Kontrak Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('poContractListManager', () => ({
            showPoDetailModal: false,
            poDetail: {
                title: 'Detail Kontrak Private Office',
                detailUrl: null,
                detailLabel: 'Buka Halaman Detail',
                pdfUrl: null,
                rows: [],
            },

            showPoGenerateModal: false,
            poGenerateForm: {
                transaction_id: null,
                contract_id: null,
                order_id: '',
                action_url: '',
                contract_date: '',
                company_name: '',
                entity_type: '',
                nama_lengkap: '',
                representative_position: '',
                nik: '',
                identity_type: 'ktp',
                npwp: '',
                business_field: '',
                company_address: '',
                unit_label: '',
            },

            showPoStampModal: false,
            poStampForm: {
                contract_id: null,
                contract_number: '',
                company_name: '',
                action_url: '',
            },

            showPoDurationModal: false,
            poDurationForm: {
                contract_number: '',
                company_name: '',
                nama_lengkap: '',
                start_date: '',
                current_end_date: '',
                end_date: '',
                duration_notes: '',
                action_url: '',
            },

            showPoTerminateModal: false,
            poTerminateForm: {
                contract_id: null,
                contract_number: '',
                company_name: '',
                customer_name: '',
                unit_label: '',
                action_url: '',
                reason: '',
            },

            openPoDetailModal(payload) {
                this.poDetail = {
                    title: payload.title || 'Detail Kontrak Private Office',
                    detailUrl: payload.detailUrl || null,
                    detailLabel: payload.detailLabel || 'Buka Halaman Detail',
                    pdfUrl: payload.pdfUrl || null,
                    rows: payload.rows || [],
                };
                this.showPoDetailModal = true;
            },

            closePoDetailModal() {
                this.showPoDetailModal = false;
            },

            openPoGenerateModal(item) {
                const rawCompany = (item.company_name || '').trim().toUpperCase();
                let detectedEntity = item.entity_type || '';
                if (!detectedEntity) {
                    if (rawCompany.includes('PERORANGAN') || rawCompany.includes('PERSEORANGAN')) detectedEntity = 'pt_perorangan';
                    else if (rawCompany.startsWith('PT ') || rawCompany.startsWith('PT.') || rawCompany.includes('(PT)')) detectedEntity = 'pt';
                    else if (rawCompany.startsWith('CV ') || rawCompany.startsWith('CV.') || rawCompany.includes('(CV)')) detectedEntity = 'cv';
                    else if (rawCompany.includes('KOPERASI')) detectedEntity = 'koperasi';
                    else if (rawCompany.includes('PERSEKUTUAN PERDATA')) detectedEntity = 'persekutuan_perdata';
                    else if (rawCompany.startsWith('FIRMA') || rawCompany.startsWith('FA.') || rawCompany.startsWith('FA ')) detectedEntity = 'firma';
                }

                this.poGenerateForm = {
                    transaction_id: item.transaction_id,
                    contract_id: item.contract_id || null,
                    order_id: item.order_id || '-',
                    action_url: item.action_url,
                    contract_date: item.contract_date || new Date().toISOString().split('T')[0],
                    company_name: item.company_name || '',
                    entity_type: detectedEntity,
                    nama_lengkap: item.nama_lengkap || '',
                    representative_position: item.representative_position || '',
                    nik: item.nik || '',
                    identity_type: item.identity_type || 'ktp',
                    npwp: item.npwp || '',
                    business_field: item.business_field || '',
                    company_address: item.company_address || '',
                    unit_label: item.unit_label || '',
                };
                this.showPoGenerateModal = true;
            },

            closePoGenerateModal() {
                this.showPoGenerateModal = false;
            },

            openPoStampModal(item) {
                this.poStampForm = {
                    contract_id: item.contract_id,
                    contract_number: item.contract_number || '-',
                    company_name: item.company_name || '-',
                    action_url: item.action_url,
                };
                this.showPoStampModal = true;
            },

            closePoStampModal() {
                this.showPoStampModal = false;
            },

            openPoDurationModal(item) {
                this.poDurationForm = {
                    contract_number: item.contract_number || '-',
                    company_name: item.company_name || '-',
                    nama_lengkap: item.nama_lengkap || '-',
                    start_date: item.start_date || '',
                    current_end_date: item.current_end_date || '',
                    end_date: item.current_end_date || item.start_date || '',
                    duration_notes: '',
                    action_url: item.action_url,
                };
                this.showPoDurationModal = true;
            },

            closePoDurationModal() {
                this.showPoDurationModal = false;
            },

            addPoBonusMonths(months) {
                const baseDateStr = this.poDurationForm.current_end_date || this.poDurationForm.start_date;
                if (!baseDateStr) return;
                const d = new Date(baseDateStr);
                if (isNaN(d.getTime())) return;
                d.setMonth(d.getMonth() + months);
                this.poDurationForm.end_date = d.toISOString().split('T')[0];
            },

            openPoTerminateModal(item) {
                this.poTerminateForm = {
                    contract_id: item.contract_id,
                    contract_number: item.contract_number || '-',
                    company_name: item.company_name || '-',
                    customer_name: item.customer_name || '-',
                    unit_label: item.unit_label || '-',
                    action_url: item.action_url,
                    reason: '',
                };
                this.showPoTerminateModal = true;
            },

            closePoTerminateModal() {
                this.showPoTerminateModal = false;
            },
        }));
    });
</script>
@endpush
