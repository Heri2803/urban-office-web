@extends('layouts.admin')
@section('title', 'Detail Kontrak Private Office')
@section('content')
@php
    $snapshot = $contract->po_snapshot ?? [];
    $party = $snapshot['party'] ?? [];
    $room = $snapshot['room'] ?? [];
    $pricing = $snapshot['pricing'] ?? [];
    $period = $snapshot['period'] ?? [];
    $status = $contract->po_processing_status ?: $contract->status;
    $allocations = $allocations ?? collect();
    $attemptsByInstallment = $attemptsByInstallment ?? collect();
    $contractVersions = $versions->filter(fn ($v) => is_null($v->addendum_id))->values();
    $currentContractVersion = $contractVersions->first();
    $contractReady = $currentContractVersion && app(\App\Services\PrivateOffice\DocumentService::class)->ready($currentContractVersion);
@endphp

<div class="space-y-6" x-data="{ showTerminateModal: false }">
    {{-- 8.1 Breadcrumb & Header Kontrak --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-gray-500 mb-3">
            <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po']) }}" class="hover:text-orange-600 font-medium">
                Kontrak Pelanggan
            </a>
            <i class="fas fa-chevron-right text-[9px] text-gray-300"></i>
            <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po']) }}" class="hover:text-orange-600 font-medium">
                Private Office
            </a>
            <i class="fas fa-chevron-right text-[9px] text-gray-300"></i>
            <span class="text-gray-800 font-semibold font-mono">{{ $contract->contract_number ?: ('Draft — ' . ($contract->transaction?->order_id ?? '#' . $contract->id)) }}</span>
        </nav>

        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-800">
                        {{ $party['company_name'] ?? $contract->transaction?->company_name ?? $party['nama_lengkap'] ?? 'Kontrak Private Office' }}
                    </h1>
                    @include('layouts.admin.components.po-status-badge', ['status' => $contract->status, 'type' => 'contract'])
                    @if($contract->po_processing_status && $contract->po_processing_status !== $contract->status)
                        @include('layouts.admin.components.po-status-badge', ['status' => $contract->po_processing_status, 'type' => 'contract'])
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-3 mt-1.5 text-xs text-gray-500">
                    <span class="font-mono font-semibold text-gray-700">
                        {{ $contract->contract_number ?: ('Draft — ' . ($contract->transaction?->order_id ?? '-')) }}
                    </span>
                    <span>•</span>
                    <span>Order: <strong class="font-mono text-gray-700">{{ $contract->transaction?->order_id ?? '-' }}</strong></span>
                    @if($contract->transaction?->invoice?->invoice_number || $contract->invoice?->invoice_number)
                        <span>•</span>
                        <span>Invoice: <strong class="font-mono text-gray-700">{{ $contract->transaction?->invoice?->invoice_number ?? $contract->invoice?->invoice_number }}</strong></span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a target="_blank" href="{{ route('po.document', $contract) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                    <i class="far fa-eye"></i> Pratinjau Dokumen
                </a>
                @if($contractReady)
                    <a target="_blank" href="{{ route('po.document', $contract) }}?final=1"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-orange-500 text-white text-xs font-semibold hover:bg-orange-600 transition">
                        <i class="fas fa-download"></i> Unduh PDF Final
                    </a>
                @endif
                @if($contract->status !== 'terminated' && $contract->status !== 'draft')
                    <a href="{{ route('po.renew', $contract) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold hover:bg-purple-100 transition">
                        <i class="fas fa-rotate"></i> Buat Perpanjangan
                    </a>
                    <a href="{{ route('po.renew', [$contract, 'kind' => 'transfer']) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold hover:bg-blue-100 transition">
                        <i class="fas fa-right-left"></i> Pindah Unit
                    </a>
                @endif
                @if($contract->status !== 'terminated')
                    <button type="button" @click="showTerminateModal = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold hover:bg-rose-100 transition">
                        <i class="fas fa-ban"></i> Hentikan Kontrak
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            <i class="fas fa-circle-check mr-2"></i>{{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="font-semibold">Tindakan belum dapat diproses:</p>
            <ul class="list-disc list-inside mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if($contract->po_processing_reason)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 flex items-start gap-2.5">
            <i class="fas fa-triangle-exclamation mt-0.5 text-rose-600"></i>
            <div>
                <p class="font-semibold">Perlu Rekonsiliasi ({{ strtoupper($contract->po_processing_status ?? 'CONFLICT') }})</p>
                <p class="text-xs mt-0.5">{{ $contract->po_processing_reason }}</p>
            </div>
        </div>
    @endif
    @if($contract->status === 'terminated')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex items-start gap-2.5">
            <i class="fas fa-ban mt-0.5 text-red-600"></i>
            <div>
                <p class="font-semibold">Kontrak Dihentikan pada {{ $contract->terminated_at?->format('d/m/Y H:i') ?? '-' }}</p>
                @if($contract->termination_reason)
                    <p class="text-xs mt-0.5">Alasan: {{ $contract->termination_reason }}</p>
                @endif
            </div>
        </div>
    @endif

    {{-- 8.2 Ringkasan Kesepakatan (Snapshot) --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-gray-800">Ringkasan Kesepakatan (Snapshot Hukum)</h2>
                <p class="text-xs text-gray-400 mt-0.5">Data penyewa, ruangan, periode, dan nilai finansial yang dikunci pada saat kontrak dibuat.</p>
            </div>
            <span class="text-[11px] font-mono text-gray-400">Tgl Kontrak: {{ !empty($period['contract_date']) ? \Carbon\Carbon::parse($period['contract_date'])->format('d/m/Y') : ($contract->contract_date?->format('d/m/Y') ?? '-') }}</span>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            {{-- Penyewa & Penandatangan --}}
            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 space-y-2">
                <p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Data Penyewa (Pihak Kedua)</p>
                <div>
                    <p class="font-semibold text-gray-800 text-sm">{{ $party['company_name'] ?? $contract->transaction?->company_name ?? '-' }}</p>
                    <p class="text-xs text-gray-500">{{ $party['entity_type'] ?? '-' }} {{ !empty($party['business_field']) ? '· ' . $party['business_field'] : '' }}</p>
                </div>
                <div class="pt-2 border-t border-gray-200/60 text-xs space-y-1 text-gray-600">
                    <p><span class="text-gray-400">Penandatangan:</span> <strong class="text-gray-800">{{ $party['nama_lengkap'] ?? $contract->transaction?->nama_lengkap ?? '-' }}</strong></p>
                    <p><span class="text-gray-400">Jabatan:</span> {{ $party['representative_position'] ?? '-' }}</p>
                    <p><span class="text-gray-400">Email:</span> {{ $party['email'] ?? $contract->transaction?->email ?? '-' }}</p>
                    <p><span class="text-gray-400">Telepon:</span> {{ $party['phone'] ?? $contract->transaction?->phone ?? '-' }}</p>
                    <p><span class="text-gray-400">Identitas ({{ strtoupper($party['identity_type'] ?? 'KTP') }}):</span> <span class="font-mono">{{ $party['nik'] ?? '-' }}</span></p>
                    <p><span class="text-gray-400">NPWP:</span> <span class="font-mono">{{ $party['npwp'] ?? '-' }}</span></p>
                    @if(!empty($party['company_address']))
                        <p><span class="text-gray-400">Alamat:</span> {{ $party['company_address'] }}</p>
                    @endif
                </div>
            </div>

            {{-- Data Unit --}}
            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 space-y-2">
                <p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Data Unit Private Office</p>
                <div>
                    <p class="font-semibold text-gray-800 text-sm">Unit {{ $room['number'] ?? $contract->transaction?->room?->room_number ?? '-' }}</p>
                    <p class="text-xs text-gray-500">{{ $room['location'] ?? ($snapshot['location']['name'] ?? null) ?? $contract->transaction?->room?->location?->name ?? $contract->transaction?->location?->name ?? '-' }}</p>
                </div>
                <div class="pt-2 border-t border-gray-200/60 text-xs space-y-1 text-gray-600">
                    <p><span class="text-gray-400">Lantai:</span> {{ $room['floor'] ?? '-' }}</p>
                    <p><span class="text-gray-400">Kapasitas:</span> {{ $room['capacity'] ?? '-' }} pax</p>
                    <p><span class="text-gray-400">Ukuran / Luas:</span> {{ $room['size'] ?? $room['size_m2'] ?? '-' }} m²</p>
                    @if(!empty($room['address']) || !empty($snapshot['location']['address']))
                        <p><span class="text-gray-400">Alamat Gedung:</span> {{ $room['address'] ?? $snapshot['location']['address'] }}</p>
                    @endif
                </div>
            </div>

            {{-- Periode Sewa --}}
            @php
                $detailDurationLabel = \App\Services\PrivateOffice\LeasePeriodService::contractDurationLabel($contract);
            @endphp
            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 space-y-2">
                <p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Periode Sewa</p>
                <div>
                    <p class="font-semibold text-gray-800 text-sm">
                        {{ $contract->start_date?->format('d/m/Y') ?? '-' }} – {{ $contract->end_date?->format('d/m/Y') ?? '-' }}
                    </p>
                    <p class="text-xs text-gray-500">
                        Durasi: {{ $detailDurationLabel }}
                    </p>
                </div>
                <div class="pt-2 border-t border-gray-200/60 text-xs space-y-1 text-gray-600">
                    <p><span class="text-gray-400">Tanggal Kontrak:</span> {{ $contract->contract_date?->format('d/m/Y') ?? '-' }}</p>
                    @if($latest && $latest instanceof \App\Models\Addendum)
                        <p><span class="text-gray-400">Posisi Rantai Aktif:</span> <strong class="text-purple-700">{{ $latest->addendum_number ?: ('Addendum #' . $latest->id) }}</strong></p>
                        <p><span class="text-gray-400">Periode Rantai Terbaru:</span> {{ $latest->start_date?->format('d/m/Y') ?? '-' }} – {{ $latest->end_date?->format('d/m/Y') ?? '-' }}</p>
                    @endif
                    @if(!is_null($contract->remaining_days))
                        <p><span class="text-gray-400">Sisa Hari Kontrak Awal:</span> <strong class="{{ $contract->remaining_days <= 30 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $contract->remaining_days }} hari</strong></p>
                    @endif
                </div>
            </div>

            {{-- Nilai Finansial --}}
            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 space-y-2">
                <p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Nilai Kontrak Awal</p>
                @php
                    $rentAmount = (int) ($pricing['rent_amount'] ?? $snapshot['rent_amount'] ?? $contract->transaction?->gross_amount ?? 0);
                    $discountAmount = (int) ($pricing['discount'] ?? $snapshot['discount_amount'] ?? $contract->transaction?->discount ?? 0);
                    $depositAmount = (int) ($pricing['deposit'] ?? $snapshot['deposit'] ?? $contract->transaction?->deposit ?? 0);
                    $totalAmount = (int) ($pricing['total_amount'] ?? $snapshot['total_amount'] ?? ($rentAmount - $discountAmount + $depositAmount));
                @endphp
                <div>
                    <p class="font-bold text-gray-800 text-base">Rp {{ number_format($totalAmount, 0, ',', '.') }}</p>
                    <p class="text-xs text-gray-500">Total nilai kesepakatan awal</p>
                </div>
                <div class="pt-2 border-t border-gray-200/60 text-xs space-y-1 text-gray-600">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Harga Sewa:</span>
                        <span class="font-medium text-gray-800">Rp {{ number_format($rentAmount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Diskon:</span>
                        <span class="font-medium text-gray-800">Rp {{ number_format($discountAmount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Deposit:</span>
                        <span class="font-medium text-gray-800">Rp {{ number_format($depositAmount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($snapshot['facilities']) || !empty($snapshot['notes']))
            <div class="px-5 pb-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                @if(!empty($snapshot['facilities']))
                    <div class="rounded-xl border border-gray-100 bg-gray-50/40 p-3.5">
                        <p class="text-[11px] uppercase text-gray-400 font-semibold">Fasilitas Khusus</p>
                        <p class="text-xs text-gray-700 mt-1 whitespace-pre-line">{{ is_array($snapshot['facilities']) ? implode(', ', $snapshot['facilities']) : $snapshot['facilities'] }}</p>
                    </div>
                @endif
                @if(!empty($snapshot['notes']))
                    <div class="rounded-xl border border-gray-100 bg-gray-50/40 p-3.5">
                        <p class="text-[11px] uppercase text-gray-400 font-semibold">Catatan Khusus</p>
                        <p class="text-xs text-gray-700 mt-1 whitespace-pre-line">{{ $snapshot['notes'] }}</p>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- 8.3 Jadwal Termin Pembayaran --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-gray-800">Jadwal Termin Pembayaran</h2>
                <p class="text-xs text-gray-400 mt-0.5">Termin pertama yang settlement mengaktifkan kontrak dan mengunci alokasi unit selama seluruh masa sewa.</p>
            </div>
            <span class="text-xs font-semibold text-gray-600">
                Terbayar: {{ $installments->whereNotNull('paid_at')->count() }} / {{ $installments->count() }} termin
            </span>
        </div>
        @include('layouts.admin.components.po-installment-timeline', [
            'installments' => $installments,
            'attemptsByInstallment' => $attemptsByInstallment,
            'showActions' => true,
        ])
    </section>

    {{-- 8.4 Alokasi Unit (po_room_allocations) --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-800">Alokasi Unit Ruangan</h2>
            <p class="text-xs text-gray-400 mt-0.5">Riwayat penguncian unit dari kontrak awal, perpanjangan, maupun perpindahan unit.</p>
        </div>
        @if($allocations->isEmpty())
            <div class="p-6 text-center text-sm text-gray-400">
                Belum ada alokasi unit yang dikunci (menunggu settlement termin pertama).
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-[11px] uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Unit & Cabang</th>
                            <th class="px-4 py-3 text-left">Sumber Dokumen</th>
                            <th class="px-4 py-3 text-left">Periode Alokasi</th>
                            <th class="px-4 py-3 text-center">Status Alokasi</th>
                            <th class="px-4 py-3 text-left">Waktu Dilepas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($allocations as $alloc)
                            @php
                                $today = now()->toDateString();
                                if (!empty($alloc->released_at)) {
                                    $allocState = 'released';
                                    $allocLabel = 'Dilepas / Digantikan';
                                    $allocClass = 'bg-gray-100 text-gray-600 border-gray-200';
                                } elseif ($alloc->start_date > $today) {
                                    $allocState = 'upcoming';
                                    $allocLabel = 'Akan Datang';
                                    $allocClass = 'bg-blue-50 text-blue-700 border-blue-200';
                                } elseif ($alloc->end_date < $today) {
                                    $allocState = 'ended';
                                    $allocLabel = 'Selesai';
                                    $allocClass = 'bg-slate-100 text-slate-600 border-slate-200';
                                } else {
                                    $allocState = 'active';
                                    $allocLabel = 'Aktif Dikunci';
                                    $allocClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-800">Unit {{ $alloc->room_number ?? ('#' . $alloc->room_id) }}</p>
                                    <p class="text-xs text-gray-500">{{ $alloc->location_name ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    @if($alloc->addendum_id)
                                        <a href="{{ route('admin.addendums.po.show', $alloc->addendum_id) }}" class="font-semibold text-purple-700 hover:underline">
                                            {{ $alloc->addendum_number ?: ('Addendum #' . $alloc->addendum_id) }}
                                        </a>
                                        <span class="block text-[11px] text-gray-400">{{ $alloc->addendum_kind === 'transfer' ? 'Addendum Pindah Unit' : 'Addendum Perpanjangan' }}</span>
                                    @else
                                        <span class="font-semibold text-gray-800">Kontrak Induk</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-700">
                                    {{ \Carbon\Carbon::parse($alloc->start_date)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($alloc->end_date)->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $allocClass }}">
                                        {{ $allocLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-500">
                                    {{ $alloc->released_at ? \Carbon\Carbon::parse($alloc->released_at)->format('d/m/Y H:i') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- 8.5 Rantai Kontrak & Addendum --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-800">Rantai Kontrak dan Addendum</h2>
            <p class="text-xs text-gray-400 mt-0.5">Semua perpanjangan dan perpindahan unit tersimpan pada kontrak induk ini.</p>
        </div>

        <div class="p-5 space-y-5">
            @include('layouts.admin.components.po-chain', [
                'contract' => $contract,
                'activeDocumentId' => null,
                'activeIsAddendum' => false,
            ])

            <div class="space-y-3 pt-2">
                @foreach(collect([$contract])->merge($contract->addendums->sortBy('addendum_order')) as $document)
                    @php
                        $isAddendum = $document instanceof \App\Models\Addendum;
                        $routeParams = $isAddendum ? [$contract, $document] : [$contract];
                        $documentVersions = $versions->filter(fn ($version) => (int) ($version->addendum_id ?? 0) === (int) ($isAddendum ? $document->id : 0))->values();
                        $documentSnapshot = $document->po_snapshot ?? [];
                        $current = $documentVersions->first();
                        $docStatus = $document->po_processing_status ?: $document->status;
                    @endphp
                    <article id="document-{{ $isAddendum ? $document->id : 'contract' }}" class="rounded-xl border border-gray-200 p-4 scroll-mt-24">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if(!$isAddendum)
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold bg-orange-50 text-orange-700 border border-orange-200">Kontrak Awal</span>
                                    @else
                                        @include('layouts.admin.components.po-status-badge', ['status' => $document->po_kind, 'type' => 'kind'])
                                    @endif
                                    @include('layouts.admin.components.po-status-badge', ['status' => $docStatus, 'type' => 'contract'])
                                    @if($document->signed_at)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                            <i class="fas fa-signature text-[9px]"></i> Ditandatangani {{ $document->signed_at->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 border border-gray-200 px-2 py-0.5 text-[10px] font-semibold text-gray-600">
                                            Belum TTD
                                        </span>
                                    @endif
                                </div>
                                <h3 class="font-semibold text-gray-800 mt-2">
                                    @if($isAddendum)
                                        <a href="{{ route('admin.addendums.po.show', $document) }}" class="hover:text-orange-600">
                                            {{ $document->addendum_number ?: ('Draft addendum #' . $document->id) }}
                                        </a>
                                    @else
                                        {{ $document->contract_number ?: 'Draft kontrak' }}
                                    @endif
                                </h3>
                                <p class="text-xs text-gray-500 mt-1">
                                    Periode: {{ $document->start_date?->format('d/m/Y') ?? '-' }} – {{ $document->end_date?->format('d/m/Y') ?? '-' }}
                                    · Unit {{ $documentSnapshot['room']['number'] ?? '-' }}
                                    @if($isAddendum)
                                        · Deposit: <strong>Rp 0</strong>
                                    @endif
                                </p>
                                @if($document->po_processing_reason)
                                    <p class="text-xs text-rose-600 mt-2">{{ $document->po_processing_reason }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if($isAddendum)
                                    <a href="{{ route('admin.addendums.po.show', $document) }}"
                                       class="px-3 py-2 rounded-lg bg-gray-900 text-white text-xs font-semibold hover:bg-gray-800">
                                        <i class="fas fa-arrow-up-right-from-square mr-1"></i> Detail Addendum
                                    </a>
                                @endif
                                @if($current)
                                    <a target="_blank" href="{{ route($isAddendum ? 'po.addendum.document' : 'po.document', $routeParams) }}"
                                       class="px-3 py-2 rounded-lg border border-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-50">
                                        <i class="far fa-eye mr-1"></i> Pratinjau
                                    </a>
                                    @if(app(\App\Services\PrivateOffice\DocumentService::class)->ready($current))
                                        <a target="_blank" href="{{ route($isAddendum ? 'po.addendum.document' : 'po.document', $routeParams) }}?final=1"
                                           class="px-3 py-2 rounded-lg bg-orange-500 text-white text-xs font-semibold hover:bg-orange-600">
                                            <i class="fas fa-download mr-1"></i> PDF Final
                                        </a>
                                    @endif
                                @endif
                                @if($document->public_token)
                                    <a target="_blank" href="{{ route('po.verify', $document->public_token) }}"
                                       class="px-3 py-2 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">
                                        <i class="fas fa-qrcode mr-1"></i> Verifikasi QR
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if($current && $document->status !== 'terminated' && $contract->status !== 'terminated')
                            <details class="mt-3 rounded-lg bg-gray-50 border border-gray-100 p-3">
                                <summary class="cursor-pointer text-xs font-semibold text-gray-700">Upload PDF final bermaterai</summary>
                                <p class="text-xs text-gray-500 my-2">Upload PDF pratinjau versi terbaru setelah tanda tangan dan proses E-Materai.</p>
                                <form method="POST" enctype="multipart/form-data" action="{{ route($isAddendum ? 'po.addendum.stamp' : 'po.stamp', $routeParams) }}" class="flex flex-col sm:flex-row gap-2">
                                    @csrf
                                    <input type="file" name="final_pdf" accept="application/pdf" required class="flex-1 text-xs border rounded-lg p-2 bg-white">
                                    <button class="px-3 py-2 rounded-lg bg-gray-800 text-white text-xs font-semibold">Upload Final</button>
                                </form>
                            </details>
                        @endif

                        @if($documentVersions->isNotEmpty())
                            <details class="mt-2">
                                <summary class="cursor-pointer text-xs font-semibold text-gray-600">Arsip {{ $documentVersions->count() }} versi dokumen</summary>
                                <div class="mt-2">
                                    @include('layouts.admin.components.po-document-versions', [
                                        'versions' => $documentVersions,
                                        'contract' => $contract,
                                        'addendum' => $isAddendum ? $document : null,
                                    ])
                                </div>
                            </details>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8.7 Audit Trail --}}
    <details class="bg-white rounded-xl border border-gray-100 shadow-sm p-5" open>
        <summary class="cursor-pointer font-semibold text-gray-800">Audit Tindakan ({{ $events->count() }})</summary>
        <div class="mt-3 divide-y divide-gray-100">
            @forelse($events as $event)
                @php
                    $details = is_string($event->details ?? null) ? json_decode($event->details, true) : ($event->details ?? []);
                @endphp
                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-2 text-gray-600">
                        <span class="font-mono text-[11px] text-gray-400">{{ \Carbon\Carbon::parse($event->created_at)->format('d/m/Y H:i') }}</span>
                        <span class="inline-flex rounded bg-gray-100 px-2 py-0.5 font-mono font-semibold text-gray-800">{{ $event->action }}</span>
                        <span>oleh <strong class="text-gray-700">{{ $event->actor_name ?? ($event->actor_id ? '#' . $event->actor_id : 'Sistem') }}</strong></span>
                        @if($event->addendum_id)
                            <span class="text-purple-600 font-medium">(Addendum #{{ $event->addendum_id }})</span>
                        @endif
                    </div>
                    @if(!empty($details))
                        <code class="text-[11px] text-gray-500 bg-gray-50 px-2 py-0.5 rounded border border-gray-100">{{ json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code>
                    @endif
                </div>
            @empty
                <p class="text-xs text-gray-400 py-2">Belum ada event audit tercatat.</p>
            @endforelse
        </div>
    </details>

    {{-- 8.8 Modal Konfirmasi Terminasi Kontrak --}}
    @if($contract->status !== 'terminated')
        <div x-show="showTerminateModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
             role="dialog" aria-modal="true" aria-labelledby="terminate-modal-title">
            <div @click.away="showTerminateModal = false" class="bg-white rounded-2xl shadow-xl border border-gray-100 max-w-lg w-full p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5 text-rose-700">
                        <span class="w-9 h-9 rounded-full bg-rose-100 flex items-center justify-center">
                            <i class="fas fa-triangle-exclamation"></i>
                        </span>
                        <div>
                            <h3 id="terminate-modal-title" class="font-bold text-gray-900">Hentikan Kontrak & Rantai Addendum</h3>
                            <p class="text-xs text-gray-500">{{ $contract->contract_number ?: ('Draft #' . $contract->id) }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showTerminateModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800 space-y-1">
                    <p class="font-semibold">Peringatan dampak terminasi:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        <li>Menghentikan kontrak induk beserta seluruh addendum perpanjangan/pindah unit.</li>
                        <li>Melepaskan alokasi ruangan aktif maupun masa depan (`released_at` diisi sekarang).</li>
                        <li>Membatalkan seluruh invoice termin yang masih berstatus `pending`.</li>
                        <li>Histori kontrak, dokumen, dan audit tetap tersimpan untuk keperluan audit.</li>
                    </ul>
                </div>

                <form method="POST" action="{{ route('po.terminate', $contract) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="termination-reason" class="block text-xs font-semibold text-gray-700 mb-1">
                            Alasan Penghentian Kontrak <span class="text-rose-600">*</span>
                        </label>
                        <textarea id="termination-reason" name="reason" required maxlength="1000" rows="3"
                                  placeholder="Jelaskan alasan penghentian kontrak secara lengkap..."
                                  class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-rose-500 focus:ring-rose-500"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showTerminateModal = false"
                                class="px-4 py-2 rounded-lg border border-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">
                            Konfirmasi Hentikan Kontrak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
