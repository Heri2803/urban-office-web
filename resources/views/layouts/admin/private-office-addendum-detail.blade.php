@extends('layouts.admin')
@section('title', 'Detail Addendum Private Office')
@section('content')
@php
    $party = $currentSnapshot['party'] ?? ($contract->po_snapshot['party'] ?? []);
    $currentRoom = $currentSnapshot['room'] ?? [];
    $previousRoom = $parentSnapshot['room'] ?? [];
    $pricing = $currentSnapshot['pricing'] ?? [];
    $period = $currentSnapshot['period'] ?? [];
    $docStatus = $addendum->po_processing_status ?: $addendum->status;
    $currentVersion = $addendumVersions->first();
    $addendumReady = $currentVersion && app(\App\Services\PrivateOffice\DocumentService::class)->ready($currentVersion);
    $isLatestInChain = $latest && ($latest instanceof \App\Models\Addendum) && (int) $latest->id === (int) $addendum->id;
    $parentIsAddendum = $parentDocument instanceof \App\Models\Addendum;
@endphp

<div class="space-y-6">
    {{-- 10.1 Header & Informasi Umum Addendum --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-gray-500 mb-3">
            <a href="{{ route('admin.addendums.index', ['service' => 'po', 'tab' => 'po']) }}" class="hover:text-orange-600 font-medium">
                Addendum Kontrak
            </a>
            <i class="fas fa-chevron-right text-[9px] text-gray-300"></i>
            <a href="{{ route('admin.addendums.index', ['service' => 'po', 'tab' => 'po']) }}" class="hover:text-orange-600 font-medium">
                Private Office
            </a>
            <i class="fas fa-chevron-right text-[9px] text-gray-300"></i>
            <span class="text-gray-800 font-semibold font-mono">{{ $addendum->addendum_number ?: ('Draft Addendum #' . $addendum->id) }}</span>
        </nav>

        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-800">
                        {{ $addendum->addendum_number ?: ('Draft Addendum #' . $addendum->id) }}
                    </h1>
                    @include('layouts.admin.components.po-status-badge', ['status' => $addendum->po_kind, 'type' => 'kind'])
                    @include('layouts.admin.components.po-status-badge', ['status' => $addendum->status, 'type' => 'contract'])
                    @if($addendum->po_processing_status && $addendum->po_processing_status !== $addendum->status)
                        @include('layouts.admin.components.po-status-badge', ['status' => $addendum->po_processing_status, 'type' => 'contract'])
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-3 mt-1.5 text-xs text-gray-500">
                    <span>Addendum ke-<strong class="text-gray-700">{{ $addendum->roman_order }}</strong></span>
                    <span>•</span>
                    <span>Kontrak Induk:
                        <a href="{{ route('admin.contracts.po.show', $contract) }}" class="font-mono font-semibold text-orange-600 hover:underline">
                            {{ $contract->contract_number ?: ('Draft #' . $contract->id) }}
                        </a>
                    </span>
                    <span>•</span>
                    <span>Dokumen Sebelumnya:
                        @if($parentIsAddendum)
                            <a href="{{ route('admin.addendums.po.show', $parentDocument) }}" class="font-mono font-semibold text-purple-600 hover:underline">
                                {{ $parentDocument->addendum_number ?: ('Addendum #' . $parentDocument->id) }}
                            </a>
                        @else
                            <a href="{{ route('admin.contracts.po.show', $contract) }}" class="font-mono font-semibold text-gray-700 hover:underline">
                                {{ $contract->contract_number ?: ('Kontrak Induk #' . $contract->id) }}
                            </a>
                        @endif
                    </span>
                    <span>•</span>
                    <span>Tanggal Addendum: <strong class="text-gray-700">{{ $addendum->addendum_date?->format('d/m/Y') ?? '-' }}</strong></span>
                </div>
            </div>

            {{-- 10.5 Aksi Halaman Detail Addendum --}}
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.contracts.po.show', $contract) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                    <i class="fas fa-file-contract"></i> Buka Kontrak Induk
                </a>
                <a target="_blank" href="{{ route('po.addendum.document', [$contract, $addendum]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                    <i class="far fa-eye"></i> Pratinjau Dokumen Addendum
                </a>
                @if($addendumReady)
                    <a target="_blank" href="{{ route('po.addendum.document', [$contract, $addendum]) }}?final=1"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-orange-500 text-white text-xs font-semibold hover:bg-orange-600 transition">
                        <i class="fas fa-download"></i> Unduh PDF Final
                    </a>
                @endif
                @if($addendum->status === 'active' && $contract->status !== 'terminated' && $isLatestInChain)
                    <a href="{{ route('po.renew', $contract) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold hover:bg-purple-100 transition">
                        <i class="fas fa-rotate"></i> Buat Addendum Lanjutan
                    </a>
                    <a href="{{ route('po.renew', [$contract, 'kind' => 'transfer']) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold hover:bg-blue-100 transition">
                        <i class="fas fa-right-left"></i> Pindah Unit Lanjutan
                    </a>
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
    @if($addendum->po_processing_reason)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 flex items-start gap-2.5">
            <i class="fas fa-triangle-exclamation mt-0.5 text-rose-600"></i>
            <div>
                <p class="font-semibold">Perlu Rekonsiliasi ({{ strtoupper($addendum->po_processing_status ?? 'CONFLICT') }})</p>
                <p class="text-xs mt-0.5">{{ $addendum->po_processing_reason }}</p>
            </div>
        </div>
    @endif

    {{-- 10.2 & 10.3 Blok Perbandingan Perubahan (Renewal vs Transfer) --}}
    @if($addendum->po_kind === 'transfer')
        {{-- 10.3 Blok Perbandingan untuk Pindah Unit (transfer) --}}
        <section class="bg-white rounded-xl border border-blue-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-blue-100 bg-blue-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-blue-900 flex items-center gap-2">
                        <i class="fas fa-right-left text-blue-600"></i>
                        Perbandingan Perpindahan Unit (Addendum Transfer)
                    </h2>
                    <p class="text-xs text-blue-700/80 mt-0.5">Perbandingan antara ruangan sebelumnya dengan ruangan baru beserta status alokasi.</p>
                </div>
                <span class="inline-flex items-center rounded-full bg-white border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-800">
                    Efektif Mulai: {{ $addendum->start_date?->format('d/m/Y') ?? '-' }}
                </span>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
                {{-- Unit Lama --}}
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-500">Unit Sebelumnya (Lama)</span>
                        <span class="inline-flex rounded-full bg-gray-200 text-gray-700 px-2 py-0.5 text-[10px] font-semibold">Digantikan</span>
                    </div>
                    <p class="text-lg font-bold text-gray-800">Unit {{ $previousRoom['number'] ?? '-' }}</p>
                    <p class="text-xs text-gray-600">{{ $previousRoom['location'] ?? '-' }}</p>
                    <div class="pt-2 border-t border-gray-200 text-xs text-gray-600 space-y-1">
                        <p><span class="text-gray-400">Lantai:</span> {{ $previousRoom['floor'] ?? '-' }}</p>
                        <p><span class="text-gray-400">Kapasitas:</span> {{ $previousRoom['capacity'] ?? '-' }} pax</p>
                        <p><span class="text-gray-400">Luas:</span> {{ $previousRoom['size'] ?? '-' }} m²</p>
                        <p><span class="text-gray-400">Periode Dokumen Sebelumnya:</span> {{ $parentDocument->start_date?->format('d/m/Y') ?? '-' }} – {{ $parentDocument->end_date?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                </div>

                {{-- Unit Baru --}}
                <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] uppercase tracking-wider font-semibold text-blue-700">Unit Tujuan (Baru)</span>
                        <span class="inline-flex rounded-full bg-blue-100 text-blue-800 px-2 py-0.5 text-[10px] font-semibold">Unit Aktif Addendum</span>
                    </div>
                    <p class="text-lg font-bold text-blue-900">Unit {{ $currentRoom['number'] ?? '-' }}</p>
                    <p class="text-xs text-blue-800">{{ $currentRoom['location'] ?? '-' }}</p>
                    <div class="pt-2 border-t border-blue-200/60 text-xs text-blue-900 space-y-1">
                        <p><span class="text-blue-600/80">Lantai:</span> {{ $currentRoom['floor'] ?? '-' }}</p>
                        <p><span class="text-blue-600/80">Kapasitas:</span> {{ $currentRoom['capacity'] ?? '-' }} pax</p>
                        <p><span class="text-blue-600/80">Luas:</span> {{ $currentRoom['size'] ?? '-' }} m²</p>
                        <p><span class="text-blue-600/80">Periode Efektif Baru:</span> {{ $addendum->start_date?->format('d/m/Y') ?? '-' }} – {{ $addendum->end_date?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                </div>

                {{-- Ringkasan Finansial & Status Alokasi Transfer --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 space-y-2">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-400">Biaya & Status Alokasi</span>
                    @php
                        $transferTotal = (int) ($pricing['total_amount'] ?? $addendum->gross_amount ?? 0);
                    @endphp
                    <div>
                        <p class="text-lg font-bold text-gray-800">Rp {{ number_format($transferTotal, 0, ',', '.') }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $transferTotal === 0 ? 'Tanpa biaya tambahan (Rp0)' : 'Selisih / biaya tambahan pindah unit' }}
                        </p>
                    </div>
                    <div class="pt-2 border-t border-gray-100 text-xs text-gray-600 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-gray-400">Deposit Addendum:</span>
                            <span class="font-semibold text-emerald-700">Rp 0 (Mengikuti Kontrak Induk)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Tanggal Efektif Pindah:</span>
                            <span class="font-semibold text-gray-800">{{ $addendum->start_date?->format('d/m/Y') ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Tanggal Berakhir Sewa:</span>
                            <span class="font-semibold text-gray-800">{{ $addendum->end_date?->format('d/m/Y') ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Status Alokasi Unit Baru:</span>
                            <span class="font-semibold {{ $addendum->status === 'active' ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $addendum->status === 'active' ? 'Terkunci & Aktif (Unit lama dilepas)' : 'Menunggu Settlement' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @else
        {{-- 10.2 Blok Perbandingan untuk Perpanjangan (renewal) --}}
        <section class="bg-white rounded-xl border border-purple-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-purple-100 bg-purple-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-purple-900 flex items-center gap-2">
                        <i class="fas fa-rotate text-purple-600"></i>
                        Perbandingan Perpanjangan Masa Sewa (Addendum Renewal)
                    </h2>
                    <p class="text-xs text-purple-700/80 mt-0.5">Perbandingan periode sebelumnya dengan periode perpanjangan baru serta rincian nilai sewa.</p>
                </div>
                <span class="inline-flex items-center rounded-full bg-white border border-purple-200 px-3 py-1 text-xs font-semibold text-purple-800">
                    Deposit Addendum: Rp 0 (Mengikuti Kontrak Induk)
                </span>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
                {{-- Periode Sebelumnya --}}
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-2">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-500">Periode Sebelumnya</span>
                    <p class="text-base font-bold text-gray-800">
                        {{ $parentDocument->start_date?->format('d/m/Y') ?? '-' }} – {{ $parentDocument->end_date?->format('d/m/Y') ?? '-' }}
                    </p>
                    <p class="text-xs text-gray-500">
                        Dokumen: {{ $parentIsAddendum ? ($parentDocument->addendum_number ?: 'Addendum #' . $parentDocument->id) : ($contract->contract_number ?: 'Kontrak Induk') }}
                    </p>
                    <div class="pt-2 border-t border-gray-200 text-xs text-gray-600 space-y-1">
                        <p><span class="text-gray-400">Unit:</span> Unit {{ $previousRoom['number'] ?? $currentRoom['number'] ?? '-' }} ({{ $previousRoom['location'] ?? $currentRoom['location'] ?? '-' }})</p>
                        <p><span class="text-gray-400">Status Dokumen Lama:</span> {{ ucfirst($parentDocument->status ?? '-') }}</p>
                    </div>
                </div>

                {{-- Periode Perpanjangan --}}
                <div class="rounded-xl border border-purple-200 bg-purple-50/40 p-4 space-y-2">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-purple-700">Periode Perpanjangan Baru</span>
                    <p class="text-base font-bold text-purple-900">
                        {{ $addendum->start_date?->format('d/m/Y') ?? '-' }} – {{ $addendum->end_date?->format('d/m/Y') ?? '-' }}
                    </p>
                    <p class="text-xs text-purple-700">
                        Durasi: {{ $addendum->duration }} {{ $addendum->duration_type === 'year' ? 'Tahun' : 'Bulan' }}
                    </p>
                    <div class="pt-2 border-t border-purple-200/60 text-xs text-purple-900 space-y-1">
                        <p><span class="text-purple-600/80">Unit Diperpanjang:</span> Unit {{ $currentRoom['number'] ?? '-' }} ({{ $currentRoom['location'] ?? '-' }})</p>
                        <p><span class="text-purple-600/80">Lantai / Kapasitas:</span> Lantai {{ $currentRoom['floor'] ?? '-' }} · {{ $currentRoom['capacity'] ?? '-' }} pax · {{ $currentRoom['size'] ?? '-' }} m²</p>
                    </div>
                </div>

                {{-- Nilai Perpanjangan & Deposit --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 space-y-2">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-400">Nilai Sewa Perpanjangan</span>
                    @php
                        $renewalRent = (int) ($pricing['rent_amount'] ?? $addendum->gross_amount ?? 0);
                        $renewalDiscount = (int) ($pricing['discount'] ?? 0);
                        $renewalTotal = (int) ($pricing['total_amount'] ?? ($renewalRent - $renewalDiscount));
                    @endphp
                    <div>
                        <p class="text-lg font-bold text-gray-800">Rp {{ number_format($renewalTotal, 0, ',', '.') }}</p>
                        <p class="text-xs text-gray-500">Total nilai addendum perpanjangan</p>
                    </div>
                    <div class="pt-2 border-t border-gray-100 text-xs text-gray-600 space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-400">Harga Sewa:</span>
                            <span class="font-medium text-gray-800">Rp {{ number_format($renewalRent, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Diskon:</span>
                            <span class="font-medium text-gray-800">Rp {{ number_format($renewalDiscount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Deposit Addendum:</span>
                            <span class="font-semibold text-emerald-700">Rp 0 (Tidak ditagih ulang)</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Ringkasan Penyewa & Catatan Addendum --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="font-semibold text-gray-800 mb-3">Ringkasan Penyewa & Ketentuan Addendum</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-gray-600">
            <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-3.5 space-y-1">
                <p class="text-[11px] uppercase text-gray-400 font-semibold">Penyewa & Perusahaan</p>
                <p class="font-semibold text-gray-800 text-sm">{{ $party['company_name'] ?? $contract->transaction?->company_name ?? '-' }}</p>
                <p>Penandatangan: <strong class="text-gray-800">{{ $party['nama_lengkap'] ?? '-' }}</strong> ({{ $party['representative_position'] ?? '-' }})</p>
                <p>Email: {{ $party['email'] ?? '-' }} · Telp: {{ $party['phone'] ?? '-' }}</p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-3.5 space-y-1">
                <p class="text-[11px] uppercase text-gray-400 font-semibold">Order & Invoice Terkait</p>
                <p>Order ID: <strong class="font-mono text-gray-800">{{ $addendum->transaction?->order_id ?? '-' }}</strong></p>
                <p>Invoice: <strong class="font-mono text-gray-800">{{ $addendum->transaction?->invoice?->invoice_number ?? $addendum->invoice?->invoice_number ?? '-' }}</strong></p>
                <p>Status Pembayaran Awal: @include('layouts.admin.components.po-status-badge', ['status' => $addendum->transaction?->status ?: 'pending', 'type' => 'payment'])</p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-3.5 space-y-1">
                <p class="text-[11px] uppercase text-gray-400 font-semibold">Fasilitas & Catatan Addendum</p>
                <p>Fasilitas: {{ !empty($currentSnapshot['facilities']) ? (is_array($currentSnapshot['facilities']) ? implode(', ', $currentSnapshot['facilities']) : $currentSnapshot['facilities']) : '-' }}</p>
                <p>Catatan: {{ $currentSnapshot['notes'] ?? '-' }}</p>
            </div>
        </div>
    </section>

    {{-- Jadwal Termin Addendum --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-gray-800">Jadwal Termin Pembayaran Addendum</h2>
                <p class="text-xs text-gray-400 mt-0.5">Daftar cicilan / termin untuk addendum ini beserta aksi penagihan dan konfirmasi settlement.</p>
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

    {{-- 10.4 Dokumen, Versi, dan Finalisasi --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-gray-800">Dokumen, Versi & Finalisasi Addendum</h2>
                <p class="text-xs text-gray-400 mt-0.5">Status tanda tangan digital penyewa, upload PDF final bermaterai, verifikasi QR publik, dan arsip versi.</p>
            </div>
            @if($addendum->public_token)
                <a target="_blank" href="{{ route('po.verify', $addendum->public_token) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">
                    <i class="fas fa-qrcode"></i> Buka Halaman Verifikasi Publik
                </a>
            @endif
        </div>

        <div class="p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="rounded-xl border border-gray-100 p-3.5">
                    <p class="text-[11px] uppercase text-gray-400 font-semibold">Status Tanda Tangan Penyewa</p>
                    @if($addendum->signed_at)
                        <p class="font-semibold text-emerald-700 mt-1"><i class="fas fa-check-circle mr-1"></i> Sudah Ditandatangani</p>
                        <p class="text-gray-500 mt-0.5">Oleh: {{ $addendum->signed_by_name ?? '-' }} ({{ $addendum->signed_at->format('d/m/Y H:i') }})</p>
                    @else
                        <p class="font-semibold text-amber-700 mt-1"><i class="fas fa-clock mr-1"></i> Belum Ditandatangani Penyewa</p>
                        <p class="text-gray-500 mt-0.5">Penyewa dapat menandatangani melalui halaman kontrak customer.</p>
                    @endif
                </div>

                <div class="rounded-xl border border-gray-100 p-3.5">
                    <p class="text-[11px] uppercase text-gray-400 font-semibold">Status PDF Final Bermaterai</p>
                    @if($addendumReady)
                        <p class="font-semibold text-emerald-700 mt-1"><i class="fas fa-file-shield mr-1"></i> PDF Final Tersedia (Versi {{ $currentVersion->version }})</p>
                        <p class="text-gray-500 mt-0.5">Siap diunduh oleh admin maupun penyewa.</p>
                    @else
                        <p class="font-semibold text-gray-700 mt-1"><i class="fas fa-file-Arrow-up mr-1"></i> Menunggu Upload PDF Final</p>
                        <p class="text-gray-500 mt-0.5">Upload PDF versi terbaru yang telah dibubuhi E-Materai.</p>
                    @endif
                </div>

                <div class="rounded-xl border border-gray-100 p-3.5">
                    <p class="text-[11px] uppercase text-gray-400 font-semibold">Verifikasi QR Publik</p>
                    @if($addendum->public_token && $addendum->isTokenValid())
                        <p class="font-semibold text-emerald-700 mt-1"><i class="fas fa-qrcode mr-1"></i> Token Aktif & Valid</p>
                        <p class="text-gray-500 mt-0.5">Berlaku hingga: {{ $addendum->token_expires_at?->format('d/m/Y') ?? 'Permanen' }}</p>
                    @else
                        <p class="font-semibold text-gray-600 mt-1">Token dibuat saat addendum aktif</p>
                    @endif
                </div>
            </div>

            @if($currentVersion && $addendum->status !== 'terminated' && $contract->status !== 'terminated')
                <div class="rounded-xl bg-gray-50 border border-gray-200 p-4">
                    <h3 class="text-xs font-semibold text-gray-800">Upload PDF Final Bermaterai (Versi {{ $currentVersion->version }})</h3>
                    <p class="text-xs text-gray-500 mt-0.5 mb-3">Pastikan file PDF yang diunggah sesuai dengan pratinjau versi terbaru setelah tanda tangan.</p>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('po.addendum.stamp', [$contract, $addendum]) }}" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input type="file" name="final_pdf" accept="application/pdf" required class="flex-1 text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-xs font-semibold hover:bg-gray-800">
                            <i class="fas fa-upload mr-1"></i> Upload PDF Final
                        </button>
                    </form>
                </div>
            @endif

            @include('layouts.admin.components.po-document-versions', [
                'versions' => $addendumVersions,
                'contract' => $contract,
                'addendum' => $addendum,
            ])
        </div>
    </section>

    {{-- Posisi dalam Rantai Kontrak --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-3">
        <div>
            <h2 class="font-semibold text-gray-800">Posisi dalam Rantai Kontrak Induk</h2>
            <p class="text-xs text-gray-400 mt-0.5">Urutan dokumen dari kontrak awal hingga addendum terbaru.</p>
        </div>
        @include('layouts.admin.components.po-chain', [
            'contract' => $contract,
            'activeDocumentId' => $addendum->id,
            'activeIsAddendum' => true,
        ])
    </section>

    {{-- Audit Trail --}}
    <details class="bg-white rounded-xl border border-gray-100 shadow-sm p-5" open>
        <summary class="cursor-pointer font-semibold text-gray-800">Audit Tindakan Terkait ({{ $events->count() }})</summary>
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
</div>
@endsection
