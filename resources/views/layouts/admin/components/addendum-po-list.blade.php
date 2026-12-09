@php
    $poAddendums = $poAddendums ?? collect();
    $poLocations = $poLocations ?? collect();
    $poStats = $poStats ?? [
        'total' => 0,
        'renewal' => 0,
        'transfer' => 0,
        'pending_settlement' => 0,
        'active' => 0,
        'pending_finalization' => 0,
        'conflict' => 0,
        'terminated' => 0,
    ];
    $poSchemaReady = $poSchemaReady ?? false;
    $poWorkflowEnabled = $poWorkflowEnabled ?? false;
@endphp

<div class="p-4 sm:p-6 space-y-6">
    {{-- 9.1 Header & Panduan Konteks --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Manajemen Addendum Private Office</h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                Riwayat Addendum Private Office — daftar seluruh addendum perpanjangan masa sewa dan perpindahan unit ruangan. Addendum baru selalu dibuat melalui kontrak induk Private Office yang aktif.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-700 text-xs sm:text-sm font-semibold hover:bg-gray-50 transition shadow-xs">
                <i class="fas fa-file-contract text-orange-500"></i>
                <span>Pilih Kontrak Induk PO</span>
            </a>
        </div>
    </div>

    {{-- 9.2 Statistik Ringkas Addendum PO (8 Kartu) --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-3">
        <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-3">
            <p class="text-[10px] uppercase tracking-wider text-gray-400 font-semibold">Total Addendum</p>
            <p class="text-xl font-bold text-gray-800 mt-1">{{ $poStats['total'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-purple-100 bg-purple-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-purple-700 font-semibold">Perpanjangan</p>
            <p class="text-xl font-bold text-purple-800 mt-1">{{ $poStats['renewal'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-blue-700 font-semibold">Pindah Unit</p>
            <p class="text-xl font-bold text-blue-800 mt-1">{{ $poStats['transfer'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-amber-700 font-semibold">Menunggu Settlement</p>
            <p class="text-xl font-bold text-amber-800 mt-1">{{ $poStats['pending_settlement'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-emerald-700 font-semibold">Aktif</p>
            <p class="text-xl font-bold text-emerald-800 mt-1">{{ $poStats['active'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-orange-100 bg-orange-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-orange-700 font-semibold">Menunggu TTD/Final</p>
            <p class="text-xl font-bold text-orange-800 mt-1">{{ $poStats['pending_finalization'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-rose-100 bg-rose-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-rose-700 font-semibold">Conflict</p>
            <p class="text-xl font-bold text-rose-800 mt-1">{{ $poStats['conflict'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-red-100 bg-red-50/60 p-3">
            <p class="text-[10px] uppercase tracking-wider text-red-700 font-semibold">Dihentikan</p>
            <p class="text-xl font-bold text-red-800 mt-1">{{ $poStats['terminated'] ?? 0 }}</p>
        </div>
    </div>

    @if(!$poSchemaReady)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs sm:text-sm text-amber-800">
            <strong>Migration Private Office belum aktif sepenuhnya.</strong>
            Addendum PO lama tetap tampil, sedangkan fitur rantai addendum, pindah unit, dan arsip versi dokumen memerlukan migration Private Office terbaru.
        </div>
    @elseif(!config('private_office.enabled'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs sm:text-sm text-blue-800">
            <strong>Fitur transaksi Private Office sedang dinonaktifkan</strong> (`PRIVATE_OFFICE_CONTRACTS_ENABLED=false`).
            Daftar addendum tetap dapat dilihat untuk pemantauan.
        </div>
    @endif

    {{-- 9.3 Filter & Pencarian Addendum PO --}}
    <form method="GET" action="{{ route('admin.addendums.index') }}" class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 space-y-3">
        <input type="hidden" name="service" value="po">
        <input type="hidden" name="tab" value="po">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label for="po-addendum-search" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Pencarian</label>
                <div class="relative">
                    <i class="fas fa-search text-gray-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input id="po-addendum-search" type="text" name="po_search" value="{{ request('po_search') }}"
                           placeholder="Nomor addendum, nomor kontrak induk, order ID, perusahaan, unit..."
                           class="w-full pl-9 pr-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
            </div>

            <div>
                <label for="po-addendum-kind" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Jenis Addendum</label>
                <select id="po-addendum-kind" name="po_kind" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Jenis</option>
                    <option value="renewal" @selected(request('po_kind') === 'renewal')>Perpanjangan (Renewal)</option>
                    <option value="transfer" @selected(request('po_kind') === 'transfer')>Pindah Unit (Transfer)</option>
                </select>
            </div>

            <div>
                <label for="po-addendum-location" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Cabang</label>
                <select id="po-addendum-location" name="po_location_id" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Cabang</option>
                    @foreach($poLocations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) request('po_location_id') === (string) $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="po-addendum-room" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Nomor Unit</label>
                <input id="po-addendum-room" type="text" name="po_room" value="{{ request('po_room') }}"
                       placeholder="Misal: 201"
                       class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
            </div>

            <div>
                <label for="po-addendum-status" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Status Addendum</label>
                <select id="po-addendum-status" name="po_status" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Status Addendum</option>
                    @foreach(['draft' => 'Draft', 'active' => 'Aktif', 'expired' => 'Expired', 'terminated' => 'Terminated', 'conflict' => 'Conflict / Rekonsiliasi'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('po_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="po-addendum-payment" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Status Pembayaran</label>
                <select id="po-addendum-payment" name="po_payment_status" class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs sm:text-sm">
                    <option value="">Semua Status Pembayaran</option>
                    @foreach(['pending' => 'Menunggu Pembayaran', 'settlement' => 'Lunas (Settlement)', 'expire' => 'Kedaluwarsa (Expire)', 'cancel' => 'Dibatalkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('po_payment_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="po-addendum-start" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Mulai Dari</label>
                    <input id="po-addendum-start" type="date" name="po_start_from" value="{{ request('po_start_from') }}"
                           class="w-full px-2.5 py-2 rounded-lg border border-gray-200 bg-white text-xs">
                </div>
                <div>
                    <label for="po-addendum-end" class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Berakhir Sampai</label>
                    <input id="po-addendum-end" type="date" name="po_end_to" value="{{ request('po_end_to') }}"
                           class="w-full px-2.5 py-2 rounded-lg border border-gray-200 bg-white text-xs">
                </div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-200/70">
            <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                <input type="checkbox" name="po_conflict_only" value="1" @checked(request()->boolean('po_conflict_only'))
                       class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                <span>Hanya yang conflict / perlu rekonsiliasi</span>
            </label>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-xs font-semibold hover:bg-gray-800 transition">
                    <i class="fas fa-filter mr-1"></i> Terapkan Filter
                </button>
                @if(request()->hasAny(['po_search', 'po_kind', 'po_status', 'po_payment_status', 'po_location_id', 'po_room', 'po_start_from', 'po_end_to', 'po_conflict_only']))
                    <a href="{{ route('admin.addendums.index', ['service' => 'po', 'tab' => 'po']) }}"
                       class="px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-gray-600 text-xs font-semibold hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    @if($poAddendums->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-200 p-10 text-center">
            <div class="w-12 h-12 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-file-signature text-lg"></i>
            </div>
            <p class="font-semibold text-gray-800">Belum ada addendum Private Office</p>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 max-w-lg mx-auto">
                Addendum perpanjangan atau perpindahan unit dapat dibuat langsung dari detail kontrak Private Office yang aktif.
            </p>
            <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po']) }}"
               class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-lg bg-gray-900 text-white text-xs font-semibold hover:bg-gray-800">
                <i class="fas fa-arrow-right"></i> Buka Daftar Kontrak PO
            </a>
        </div>
    @else
        {{-- 9.4 Tabel Desktop Addendum PO (md+) --}}
        <div class="hidden md:block overflow-x-auto rounded-xl border border-gray-100">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-[11px] uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Addendum</th>
                        <th class="px-4 py-3 text-center">Jenis</th>
                        <th class="px-4 py-3 text-left">Kontrak Induk</th>
                        <th class="px-4 py-3 text-left">Customer</th>
                        <th class="px-4 py-3 text-left">Perubahan</th>
                        <th class="px-4 py-3 text-right">Nilai</th>
                        <th class="px-4 py-3 text-left">Termin</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-left">Finalisasi</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($poAddendums as $poAddendum)
                        @php
                            $contract = $poAddendum->contract;
                            $snapshot = is_array($poAddendum->po_snapshot) ? $poAddendum->po_snapshot : [];
                            $party = $snapshot['party'] ?? [];
                            $room = $snapshot['room'] ?? [];
                            $kind = $poAddendum->po_kind ?: 'renewal';
                            $hasModernSnapshot = !empty($snapshot) && $contract;
                            $paymentStatus = $poAddendum->transaction?->status ?: 'pending';
                        @endphp
                        <tr class="hover:bg-gray-50/70 align-top">
                            {{-- 1. Addendum --}}
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs font-bold text-gray-800">
                                    {{ $poAddendum->addendum_number ?: ('Draft Addendum #' . $poAddendum->id) }}
                                </p>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    Addendum ke-{{ $poAddendum->roman_order }}
                                </p>
                            </td>

                            {{-- 2. Jenis --}}
                            <td class="px-4 py-3 text-center">
                                @include('layouts.admin.components.po-status-badge', ['status' => $kind, 'type' => 'kind'])
                            </td>

                            {{-- 3. Kontrak Induk --}}
                            <td class="px-4 py-3">
                                @if($contract)
                                    <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po', 'po_search' => $contract->contract_number ?: $contract->id]) }}" 
                                       class="font-mono text-xs font-semibold text-orange-600 hover:underline"
                                       title="Lihat di Kontrak Pelanggan (Tab Private Office)">
                                        {{ $contract->contract_number ?: ('Draft #' . $contract->id) }}
                                    </a>
                                    <div class="mt-0.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium
                                            {{ $contract->status === 'active'     ? 'bg-green-100 text-green-700'  : '' }}
                                            {{ $contract->status === 'expired'    ? 'bg-orange-100 text-orange-700' : '' }}
                                            {{ $contract->status === 'renewed'    ? 'bg-blue-100 text-blue-700'    : '' }}
                                            {{ $contract->status === 'terminated' ? 'bg-red-100 text-red-700'      : '' }}
                                            {{ $contract->status === 'draft'      ? 'bg-amber-100 text-amber-700'  : '' }}
                                        ">
                                            {{ ucfirst($contract->status) }}
                                        </span>
                                    </div>
                                @else
                                    <span class="font-mono text-xs text-gray-700">-</span>
                                @endif
                                @if($poAddendum->parentAddendum)
                                    <p class="text-[11px] text-gray-400 mt-0.5">
                                        Sebelum: {{ $poAddendum->parentAddendum->addendum_number ?: ('Addendum #' . $poAddendum->parentAddendum->id) }}
                                    </p>
                                @endif
                            </td>

                            {{-- 4. Customer --}}
                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-800">
                                    {{ $party['company_name'] ?? $poAddendum->transaction?->company_name ?? $contract?->transaction?->company_name ?? '-' }}
                                </p>
                                <p class="text-xs text-gray-600">
                                    {{ $party['nama_lengkap'] ?? $poAddendum->transaction?->nama_lengkap ?? $contract?->transaction?->nama_lengkap ?? '-' }}
                                </p>
                            </td>

                            {{-- 5. Perubahan --}}
                            <td class="px-4 py-3 text-xs">
                                @if($kind === 'transfer')
                                    <div class="inline-flex items-center gap-1.5 font-semibold text-blue-800">
                                        <span>Unit {{ $poAddendum->previous_room_number ?? '-' }}</span>
                                        <i class="fas fa-arrow-right text-[10px] text-blue-500"></i>
                                        <span>Unit {{ $poAddendum->current_room_number ?? ($room['number'] ?? '-') }}</span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        {{ $poAddendum->start_date?->format('d/m/Y') ?? '-' }} – {{ $poAddendum->end_date?->format('d/m/Y') ?? '-' }}
                                    </p>
                                @else
                                    <p class="font-semibold text-purple-800">
                                        {{ $poAddendum->current_period_label ?? (($poAddendum->start_date?->format('d/m/Y') ?? '-') . ' – ' . ($poAddendum->end_date?->format('d/m/Y') ?? '-')) }}
                                    </p>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        Unit {{ $poAddendum->current_room_number ?? ($room['number'] ?? '-') }} ({{ $poAddendum->current_location_name ?? ($room['location'] ?? '-') }})
                                    </p>
                                @endif
                            </td>

                            {{-- 6. Nilai --}}
                            <td class="px-4 py-3 text-right text-xs">
                                <p class="font-bold text-gray-800">
                                    Rp {{ number_format((int) ($poAddendum->display_total_amount ?? $poAddendum->gross_amount ?? 0), 0, ',', '.') }}
                                </p>
                                <span class="inline-flex mt-0.5 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                    Deposit: Rp0
                                </span>
                            </td>

                            {{-- 7. Termin --}}
                            <td class="px-4 py-3 text-xs">
                                @if(($poAddendum->installment_total ?? 0) > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $poAddendum->installment_paid === $poAddendum->installment_total ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $poAddendum->installment_paid }}/{{ $poAddendum->installment_total }} Lunas
                                    </span>
                                    @if(!empty($poAddendum->next_due_date))
                                        <p class="text-[11px] text-gray-500 mt-1">
                                            Jatuh tempo: <strong class="text-gray-700">{{ \Carbon\Carbon::parse($poAddendum->next_due_date)->format('d/m/Y') }}</strong>
                                        </p>
                                    @else
                                        <p class="text-[11px] text-emerald-600 mt-1">Lunas</p>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- 8. Status --}}
                            <td class="px-4 py-3 text-center space-y-1">
                                <div>
                                    @if($poAddendum->po_processing_status === 'conflict')
                                        @include('layouts.admin.components.po-status-badge', ['status' => 'conflict', 'type' => 'contract'])
                                    @else
                                        @include('layouts.admin.components.po-status-badge', ['status' => $poAddendum->status, 'type' => 'contract'])
                                    @endif
                                </div>
                                @if($poAddendum->status !== 'draft' && $paymentStatus !== 'settlement')
                                    <div>
                                        @include('layouts.admin.components.po-status-badge', ['status' => $paymentStatus, 'type' => 'payment'])
                                    </div>
                                @endif
                                @if($poAddendum->po_processing_reason)
                                    <p class="text-[10px] text-rose-600 max-w-[150px] mx-auto leading-tight">{{ $poAddendum->po_processing_reason }}</p>
                                @endif
                            </td>

                            {{-- 9. Finalisasi --}}
                            <td class="px-4 py-3 text-xs space-y-1">
                                <div>
                                    @if($poAddendum->signed_at)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                                            <i class="fas fa-signature"></i> Sudah TTD
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-500">
                                            <i class="far fa-clock"></i> Belum TTD
                                        </span>
                                    @endif
                                </div>
                                <div>
                                    @if($poAddendum->document_ready)
                                        <span class="inline-flex rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                            PDF Final Siap
                                        </span>
                                    @else
                                        <span class="inline-flex rounded bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-600">
                                            Draft
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- 10. Aksi --}}
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    {{-- Pasang / Kelola E-Materai --}}
                                    <button type="button"
                                        @click="$dispatch('open-ematerai-modal', {
                                            contract_id: {{ $poAddendum->id }},
                                            contract_number: {{ json_encode($poAddendum->addendum_number ?? 'Addendum #' . $poAddendum->id) }},
                                            ematerai_url: {{ json_encode($poAddendum->ematerai_url) }},
                                            ematerai_serial_number: {{ json_encode($poAddendum->ematerai_serial_number) }},
                                            has_ematerai_pdf: {{ (method_exists($poAddendum, 'hasEmateraiPdf') && $poAddendum->hasEmateraiPdf()) ? 'true' : 'false' }},
                                            upload_url: '{{ route('admin.addendums.upload-ematerai', $poAddendum) }}',
                                            remove_url: '{{ route('admin.addendums.remove-ematerai', $poAddendum) }}'
                                        })"
                                        class="p-1.5 {{ (method_exists($poAddendum, 'hasEmaterai') && $poAddendum->hasEmaterai()) ? 'text-emerald-500 hover:bg-emerald-50' : 'text-amber-500 hover:bg-amber-50' }} rounded-lg transition"
                                        title="{{ (method_exists($poAddendum, 'hasEmaterai') && $poAddendum->hasEmaterai()) ? 'Kelola E-Materai' : 'Pasang E-Materai' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </button>

                                    {{-- Kirim Notifikasi WA --}}
                                    @if(!empty($poAddendum->wa_link) && $poAddendum->wa_link !== '#')
                                    <a href="{{ $poAddendum->wa_link }}" target="_blank"
                                       class="p-1.5 text-green-500 hover:bg-green-50 hover:text-green-600 rounded-lg transition" 
                                       title="Kirim Notifikasi WA">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12.031 0C5.385 0 0 5.388 0 12.036c0 2.124.553 4.195 1.604 6.015L.17 24l6.096-1.597C8.016 23.36 10.007 23.94 12.025 23.94h.006C18.667 23.94 24 18.549 24 11.905 24 8.683 22.753 5.65 20.475 3.375 18.201 1.099 15.192 0 12.031 0zm.006 21.942c-1.785 0-3.535-.48-5.066-1.388l-.364-.215-3.766.986.997-3.667-.236-.376C2.65 15.753 2.016 13.882 2.016 11.904c0-5.541 4.512-10.057 10.052-10.057 2.684 0 5.205 1.047 7.1 2.943 1.895 1.896 2.939 4.417 2.939 7.102 0 5.543-4.512 10.05-10.063 10.05H12.03zm5.518-7.551c-.302-.153-1.792-.888-2.069-.99-.276-.102-.477-.153-.679.153-.201.305-.78 1.002-.955 1.206-.176.204-.352.229-.654.076-.302-.153-1.28-.472-2.438-1.506-.902-.806-1.509-1.802-1.686-2.107-.176-.305-.019-.47.133-.622.136-.135.302-.354.453-.531.151-.178.201-.305.302-.508.101-.203.051-.382-.025-.535-.075-.153-.679-1.637-.93-2.243-.243-.591-.491-.512-.678-.521-.176-.008-.377-.008-.579-.008s-.528.076-.805.381c-.276.305-1.055 1.03-1.055 2.511 0 1.482 1.08 2.915 1.231 3.118.151.204 2.127 3.245 5.15 4.549.718.31 1.28.495 1.716.634.721.23 1.378.197 1.894.12.576-.086 1.792-.733 2.043-1.442.251-.709.251-1.317.176-1.442-.075-.127-.276-.204-.579-.356z" />
                                        </svg>
                                    </a>
                                    @endif

                                    {{-- Pratinjau Dokumen PDF Addendum --}}
                                    @if($contract)
                                        <a target="_blank" href="{{ route('po.addendum.document', [$contract, $poAddendum]) }}"
                                           class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition"
                                           title="Pratinjau PDF Addendum">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                    @elseif($poAddendum->file_path)
                                        <a href="{{ route('admin.addendums.download', $poAddendum) }}"
                                           class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition"
                                           title="Unduh PDF Legacy">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                            </svg>
                                        </a>
                                    @endif

                                    {{-- Unduh PDF Resmi / Final --}}
                                    @if($contract && ($poAddendum->document_ready || ($poAddendum->signed_at && method_exists($poAddendum, 'hasEmaterai') && $poAddendum->hasEmaterai())))
                                        <a target="_blank" href="{{ route('po.addendum.document', [$contract, $poAddendum]) }}?final=1"
                                           class="p-1.5 text-orange-500 hover:bg-orange-50 rounded-lg transition"
                                           title="Unduh PDF Resmi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                            </svg>
                                        </a>
                                    @endif

                                    {{-- Batalkan Addendum (hanya status active) --}}
                                    @if($poAddendum->status === 'active')
                                        <button @click="terminateAddendum({{ $poAddendum->id }})"
                                                class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition"
                                                title="Batalkan Addendum">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    @endif

                                    {{-- Link ke Kontrak Induk (Tab Private Office) --}}
                                    @if($contract)
                                        <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po', 'po_search' => $contract->contract_number ?? $contract->id]) }}"
                                           class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition"
                                           title="Lihat Kontrak Induk (Tab Private Office)">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- 9.5 Kartu Mobile Addendum PO (< md) --}}
        <div class="md:hidden space-y-3">
            @foreach($poAddendums as $poAddendum)
                @php
                    $contract = $poAddendum->contract;
                    $snapshot = is_array($poAddendum->po_snapshot) ? $poAddendum->po_snapshot : [];
                    $party = $snapshot['party'] ?? [];
                    $kind = $poAddendum->po_kind ?: 'renewal';
                    $hasModernSnapshot = !empty($snapshot) && $contract;
                @endphp
                <div class="rounded-xl border border-gray-200 bg-white p-4 space-y-3 shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-xs font-bold text-gray-800">{{ $poAddendum->addendum_number ?: ('Draft Addendum #' . $poAddendum->id) }}</p>
                            <p class="font-semibold text-sm text-gray-900 mt-0.5">{{ $party['company_name'] ?? $poAddendum->transaction?->company_name ?? '-' }}</p>
                            <p class="text-xs text-gray-500">Induk: {{ $contract?->contract_number ?: '-' }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            @include('layouts.admin.components.po-status-badge', ['status' => $kind, 'type' => 'kind'])
                            @include('layouts.admin.components.po-status-badge', ['status' => $poAddendum->po_processing_status ?: $poAddendum->status, 'type' => 'contract'])
                        </div>
                    </div>

                    <div class="text-xs text-gray-600 pt-2 border-t border-gray-100 space-y-1">
                        @if($kind === 'transfer')
                            <p><span class="text-gray-400">Perubahan Unit:</span> <strong>Unit {{ $poAddendum->previous_room_number ?? '-' }} → Unit {{ $poAddendum->current_room_number ?? '-' }}</strong></p>
                        @else
                            <p><span class="text-gray-400">Periode Baru:</span> <strong>{{ $poAddendum->current_period_label ?? '-' }}</strong></p>
                        @endif
                        <p><span class="text-gray-400">Nilai:</span> <strong>Rp {{ number_format((int) ($poAddendum->display_total_amount ?? $poAddendum->gross_amount ?? 0), 0, ',', '.') }}</strong> (Deposit: Rp0)</p>
                    </div>

                    @if($contract)
                        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-gray-100">
                            <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po', 'po_search' => $contract->contract_number ?? $contract->id]) }}" 
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-50">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                                Kontrak Induk
                            </a>
                            <a target="_blank" href="{{ route('po.addendum.document', [$contract, $poAddendum]) }}" 
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-50">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                Pratinjau PDF
                            </a>
                            @if($poAddendum->document_ready || ($poAddendum->signed_at && method_exists($poAddendum, 'hasEmaterai') && $poAddendum->hasEmaterai()))
                                <a target="_blank" href="{{ route('po.addendum.document', [$contract, $poAddendum]) }}?final=1" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-orange-500 text-white text-xs font-semibold hover:bg-orange-600">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    Unduh PDF
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div>{{ $poAddendums->links() }}</div>
    @endif
</div>
