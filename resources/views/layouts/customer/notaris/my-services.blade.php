@extends('layouts.app')

@push('styles')
{{-- Midtrans Snap Script for direct payment retry from list --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
@endpush

@section('content')
<div class="flex min-h-screen bg-slate-50/70 text-slate-800" x-data="notarisListApp()">
    
    <!-- Sidebar Component -->
    @include('layouts.components.sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 ml-0 md:ml-60 lg:ml-64 xl:ml-64 py-4 px-3 sm:py-6 sm:px-5 md:px-6 mb-16 transition-all duration-300 w-full max-w-full">
        
        {{-- TOP BAR & HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-1">
                    <a href="{{ route('dashboard.home') }}" class="hover:text-orange-600 transition">Beranda</a>
                    <span>/</span>
                    <span class="text-orange-600 font-semibold">Layanan Legalitas Saya</span>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-900 font-heading">
                        Daftar Permohonan Legalitas Saya
                    </h1>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-700 border border-orange-200">
                        Portal Pelanggan
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Kelola dan pantau status pengerjaan seluruh dokumen hukum, akta notaris, serta izin usaha yang Anda ajukan.
                </p>
            </div>

            <div>
                <a href="{{ route('notaris.catalog') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition shadow-md shadow-orange-500/20 active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Ajukan Layanan Baru</span>
                </a>
            </div>
        </div>

        {{-- SUCCESS / INFO BANNER --}}
        @if(session('success') || request()->get('payment') === 'success')
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-3 shadow-sm">
                <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-emerald-900 text-sm">Pembayaran Berhasil!</h4>
                    <p class="text-emerald-800/90 mt-0.5">Permohonan Anda telah terverifikasi lunas. Rekanan notaris kami segera memproses berkas Anda.</p>
                </div>
            </div>
        @endif

        {{-- SUMMARY STAT CARDS --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
            <a href="{{ route('customer.legalitas.index', ['status' => 'all']) }}"
               class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm transition hover:border-orange-300 {{ $statusFilter === 'all' ? 'ring-2 ring-orange-500/20 border-orange-500' : '' }}">
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Total Permohonan</span>
                <p class="text-xl sm:text-2xl font-bold font-mono text-slate-900 mt-1">{{ $totalCount }}</p>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Semua pengajuan</span>
            </a>

            <a href="{{ route('customer.legalitas.index', ['status' => 'pending_payment']) }}"
               class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm transition hover:border-amber-300 {{ $statusFilter === 'pending_payment' ? 'ring-2 ring-amber-500/20 border-amber-500' : '' }}">
                <span class="text-[11px] font-semibold text-amber-600 uppercase tracking-wider block">Menunggu Bayar</span>
                <p class="text-xl sm:text-2xl font-bold font-mono text-amber-600 mt-1">{{ $pendingPaymentCount }}</p>
                <span class="text-[11px] text-amber-700/80 mt-0.5 block">Perlu diselesaikan</span>
            </a>

            <a href="{{ route('customer.legalitas.index', ['status' => 'in_progress']) }}"
               class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm transition hover:border-blue-300 {{ $statusFilter === 'in_progress' ? 'ring-2 ring-blue-500/20 border-blue-500' : '' }}">
                <span class="text-[11px] font-semibold text-blue-600 uppercase tracking-wider block">Dalam Pengerjaan</span>
                <p class="text-xl sm:text-2xl font-bold font-mono text-blue-600 mt-1">{{ $inProgressCount }}</p>
                <span class="text-[11px] text-blue-700/80 mt-0.5 block">Diproses rekanan notaris</span>
            </a>

            <a href="{{ route('customer.legalitas.index', ['status' => 'completed']) }}"
               class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm transition hover:border-emerald-300 {{ $statusFilter === 'completed' ? 'ring-2 ring-emerald-500/20 border-emerald-500' : '' }}">
                <span class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wider block">Dokumen Terbit</span>
                <p class="text-xl sm:text-2xl font-bold font-mono text-emerald-600 mt-1">{{ $completedCount }}</p>
                <span class="text-[11px] text-emerald-700/80 mt-0.5 block">Selesai & siap diunduh</span>
            </a>
        </div>

        {{-- FILTER & SEARCH BAR --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 mb-6 shadow-sm flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            
            {{-- Status Tabs --}}
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0 text-xs font-semibold text-slate-600">
                <a href="{{ route('customer.legalitas.index', array_merge(request()->except('page'), ['status' => 'all'])) }}"
                   class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ $statusFilter === 'all' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/25 font-bold' : 'hover:bg-slate-100' }}">
                    Semua ({{ $totalCount }})
                </a>
                <a href="{{ route('customer.legalitas.index', array_merge(request()->except('page'), ['status' => 'pending_payment'])) }}"
                   class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ $statusFilter === 'pending_payment' ? 'bg-amber-500 text-white shadow-sm shadow-amber-500/25 font-bold' : 'hover:bg-slate-100' }}">
                    Menunggu Bayar ({{ $pendingPaymentCount }})
                </a>
                <a href="{{ route('customer.legalitas.index', array_merge(request()->except('page'), ['status' => 'in_progress'])) }}"
                   class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ $statusFilter === 'in_progress' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/25 font-bold' : 'hover:bg-slate-100' }}">
                    Dalam Proses ({{ $inProgressCount }})
                </a>
                <a href="{{ route('customer.legalitas.index', array_merge(request()->except('page'), ['status' => 'completed'])) }}"
                   class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ $statusFilter === 'completed' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-500/25 font-bold' : 'hover:bg-slate-100' }}">
                    Selesai ({{ $completedCount }})
                </a>
            </div>

            {{-- Search Form --}}
            <form action="{{ route('customer.legalitas.index') }}" method="GET" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative flex-1 sm:w-64">
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari No. Order / Usaha..."
                           class="w-full pl-9 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 bg-slate-50/50">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold text-xs transition">
                    Cari
                </button>
                @if(!empty($search))
                    <a href="{{ route('customer.legalitas.index', ['status' => $statusFilter]) }}" class="px-2 py-1.5 text-xs text-slate-500 hover:text-slate-700">
                        Reset
                    </a>
                @endif
            </form>

        </div>

        {{-- LIST OF LEGAL SERVICE REQUESTS --}}
        @if($requests->isEmpty())
            <div class="bg-white rounded-3xl p-12 sm:p-16 text-center border border-slate-200/80 shadow-sm max-w-lg mx-auto">
                <div class="w-16 h-16 rounded-2xl bg-orange-50 text-orange-500 mx-auto flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-800 font-heading">
                    {{ !empty($search) ? 'Tidak Ada Permohonan yang Cocok' : 'Belum Ada Permohonan Legalitas' }}
                </h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto leading-relaxed">
                    {{ !empty($search) ? 'Silakan gunakan kata kunci pencarian lain atau bersihkan filter status.' : 'Anda belum pernah mengajukan layanan legalitas seperti pendirian PT/CV, Sertifikasi Halal BPJPH, atau Izin Edar OSS.' }}
                </p>
                <div class="mt-6">
                    @if(!empty($search))
                        <a href="{{ route('customer.legalitas.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            Bersihkan Pencarian
                        </a>
                    @else
                        <a href="{{ route('notaris.catalog') }}" class="px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-md shadow-orange-500/20 transition">
                            Eksplor Katalog Layanan &rarr;
                        </a>
                    @endif
                </div>
            </div>
        @else
            {{-- DESKTOP TABLE & MOBILE CARDS --}}
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                
                {{-- Desktop Table View --}}
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/90 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                                <th class="py-3.5 px-4">No. Permohonan</th>
                                <th class="py-3.5 px-4">Layanan Legalitas</th>
                                <th class="py-3.5 px-4">Total Biaya</th>
                                <th class="py-3.5 px-4">Tahapan Pengerjaan</th>
                                <th class="py-3.5 px-4">Rekanan Notaris</th>
                                <th class="py-3.5 px-4 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                            @foreach($requests as $req)
                                @php
                                    $isPaid = in_array($req->payment_status, ['paid', 'settlement']);
                                    
                                    if (!$isPaid) {
                                        $stageNum = 1;
                                        $stageLabel = 'Tahap 1: Pembayaran';
                                        $stageColor = 'bg-amber-100 text-amber-800 border-amber-200';
                                    } elseif ($req->status === 'paid' || $req->status === 'assigned') {
                                        $stageNum = 2;
                                        $stageLabel = 'Tahap 2: Penugasan Rekanan';
                                        $stageColor = 'bg-orange-100 text-orange-800 border-orange-200';
                                    } elseif ($req->status === 'in_progress') {
                                        $stageNum = 3;
                                        $stageLabel = 'Tahap 3: Pengerjaan Berkas';
                                        $stageColor = 'bg-blue-100 text-blue-800 border-blue-200';
                                    } elseif (in_array($req->status, ['review', 'waiting_approval'])) {
                                        $stageNum = 4;
                                        $stageLabel = 'Tahap 4: Pengesahan Instansi';
                                        $stageColor = 'bg-purple-100 text-purple-800 border-purple-200';
                                    } elseif ($req->status === 'completed') {
                                        $stageNum = 5;
                                        $stageLabel = 'Tahap 5: Dokumen Terbit';
                                        $stageColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                                    } else {
                                        $stageNum = 1;
                                        $stageLabel = 'Tahap 1: Pembayaran';
                                        $stageColor = 'bg-slate-100 text-slate-800 border-slate-200';
                                    }

                                    $badgeClass = \App\Constants\NotarisConstants::STATUS_BADGES[$req->status] ?? 'bg-slate-100 text-slate-700';
                                    $statusLabel = \App\Constants\NotarisConstants::formatStatusLabel($req->status);
                                    $outputCount = $req->documents->where('type', 'output')->count();
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition">
                                    {{-- Order Number & Date --}}
                                    <td class="py-4 px-4 align-middle">
                                        <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded-md text-xs inline-block">
                                            {{ $req->request_number }}
                                        </span>
                                        <p class="text-[11px] text-slate-400 mt-1">
                                            {{ $req->created_at->format('d M Y, H:i') }}
                                        </p>
                                    </td>

                                    {{-- Service Name & Company --}}
                                    <td class="py-4 px-4 align-middle">
                                        <a href="{{ route('customer.legalitas.show', $req->id) }}" class="font-bold text-slate-900 hover:text-orange-600 transition block text-sm">
                                            {{ $req->service->name ?? 'Layanan Legalitas' }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-1 text-[11px] text-slate-500">
                                            <span>Badan Usaha:</span>
                                            <span class="font-semibold text-slate-800">{{ $req->company_name ?: '-' }}</span>
                                        </div>
                                    </td>

                                    {{-- Price & Payment Status --}}
                                    <td class="py-4 px-4 align-middle">
                                        <p class="font-mono font-bold text-slate-900 text-sm">
                                            Rp {{ number_format($req->gross_amount, 0, ',', '.') }}
                                        </p>
                                        <div class="mt-1">
                                            @if($isPaid)
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    Lunas
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Menunggu Bayar
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Stage Progress --}}
                                    <td class="py-4 px-4 align-middle">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $stageColor }}">
                                            {{ $stageLabel }}
                                        </span>
                                        <div class="flex items-center gap-1 mt-1.5">
                                            @for($i = 1; $i <= 5; $i++)
                                                <div class="h-1.5 w-4 rounded-full {{ $i <= $stageNum ? ($stageNum === 5 ? 'bg-emerald-500' : 'bg-orange-500') : 'bg-slate-200' }}"></div>
                                            @endfor
                                        </div>
                                        @if($outputCount > 0)
                                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded mt-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"/></svg>
                                                {{ $outputCount }} Berkas Terbit
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Notaris Profile --}}
                                    <td class="py-4 px-4 align-middle">
                                        @if($req->notarisProfile)
                                            <p class="font-semibold text-slate-800 text-xs">{{ $req->notarisProfile->nama_lengkap }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $req->notarisProfile->wilayah_kerja ?? 'Rekanan Terverifikasi' }}</p>
                                        @else
                                            <span class="text-[11px] text-slate-400 italic">Dalam Alokasi Sistem</span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="py-4 px-4 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2 flex-nowrap">
                                            @if(!$isPaid)
                                                <button type="button"
                                                        @click="payNow('{{ $req->id }}', '{{ $req->request_number }}')"
                                                        :disabled="payingId == '{{ $req->id }}'"
                                                        class="whitespace-nowrap shrink-0 px-3 py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-sm transition active:scale-95 inline-flex items-center gap-1.5 h-8">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                                    <span x-text="payingId == '{{ $req->id }}' ? '...' : 'Bayar'">Bayar</span>
                                                </button>
                                            @endif
                                            <a href="{{ route('customer.legalitas.show', $req->id) }}"
                                               class="whitespace-nowrap shrink-0 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-orange-300 hover:bg-orange-50 text-slate-700 hover:text-orange-600 font-bold text-xs transition inline-flex items-center gap-1.5 h-8">
                                                <span class="whitespace-nowrap">Detail & Tracking</span>
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Card List View --}}
                <div class="lg:hidden divide-y divide-slate-100">
                    @foreach($requests as $req)
                        @php
                            $isPaid = in_array($req->payment_status, ['paid', 'settlement']);
                            
                            if (!$isPaid) {
                                $stageNum = 1;
                                $stageLabel = 'Tahap 1 dari 5: Pembayaran';
                            } elseif ($req->status === 'paid' || $req->status === 'assigned') {
                                $stageNum = 2;
                                $stageLabel = 'Tahap 2 dari 5: Penugasan Rekanan';
                            } elseif ($req->status === 'in_progress') {
                                $stageNum = 3;
                                $stageLabel = 'Tahap 3 dari 5: Pengerjaan Berkas';
                            } elseif (in_array($req->status, ['review', 'waiting_approval'])) {
                                $stageNum = 4;
                                $stageLabel = 'Tahap 4 dari 5: Pengesahan Instansi';
                            } elseif ($req->status === 'completed') {
                                $stageNum = 5;
                                $stageLabel = 'Tahap 5 dari 5: Selesai';
                            } else {
                                $stageNum = 1;
                                $stageLabel = 'Tahap 1 dari 5: Pembayaran';
                            }
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-xs text-slate-800 bg-slate-100 px-2 py-0.5 rounded">
                                    {{ $req->request_number }}
                                </span>
                                <span class="text-[11px] text-slate-400">
                                    {{ $req->created_at->format('d M Y') }}
                                </span>
                            </div>

                            <div>
                                <a href="{{ route('customer.legalitas.show', $req->id) }}" class="font-bold text-slate-900 text-sm hover:text-orange-600 block">
                                    {{ $req->service->name ?? 'Layanan Legalitas' }}
                                </a>
                                <p class="text-xs text-slate-500 mt-0.5">Badan Usaha: <strong>{{ $req->company_name ?: '-' }}</strong></p>
                            </div>

                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Total Biaya:</span>
                                    <span class="font-mono font-bold text-slate-900">Rp {{ number_format($req->gross_amount, 0, ',', '.') }}</span>
                                </div>
                                <div>
                                    @if($isPaid)
                                        <span class="text-emerald-600 font-bold text-xs flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            Lunas
                                        </span>
                                    @else
                                        <span class="text-amber-600 font-bold text-xs">Menunggu Bayar</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-600 text-[11px]">{{ $stageLabel }}</span>
                                <div class="flex items-center gap-1">
                                    @for($i = 1; $i <= 5; $i++)
                                        <div class="h-1.5 w-3 rounded-full {{ $i <= $stageNum ? 'bg-orange-500' : 'bg-slate-200' }}"></div>
                                    @endfor
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                @if(!$isPaid)
                                    <button type="button"
                                            @click="payNow('{{ $req->id }}', '{{ $req->request_number }}')"
                                            :disabled="payingId == '{{ $req->id }}'"
                                            class="flex-1 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs text-center">
                                        Bayar Sekarang
                                    </button>
                                @endif
                                <a href="{{ route('customer.legalitas.show', $req->id) }}"
                                   class="flex-1 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs text-center transition">
                                    Lihat Detail & Tracking
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Pagination Links --}}
                <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                    {{ $requests->links() }}
                </div>

            </div>
        @endif

    </div>

</div>

@push('scripts')
<script>
function notarisListApp() {
    return {
        payingId: null,
        payNow(requestId, orderNumber) {
            this.payingId = requestId;
            
            fetch('{{ url("/customer/legalitas") }}/' + requestId + '/pay', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.payingId = null;
                if (data.success && data.snap_token) {
                    if (typeof window.snap === 'undefined' || data.snap_token.startsWith('SIMULATED_')) {
                        window.location.href = '{{ route("customer.legalitas.index") }}?payment=success&order_id=' + data.order_number;
                        return;
                    }

                    window.snap.pay(data.snap_token, {
                        onSuccess: function(result) {
                            window.location.href = '{{ route("customer.legalitas.index") }}?payment=success&order_id=' + data.order_number;
                        },
                        onPending: function(result) {
                            window.location.href = '{{ route("customer.legalitas.index") }}?payment=pending&order_id=' + data.order_number;
                        },
                        onError: function(result) {
                            alert('Pembayaran belum berhasil: ' + (result.status_message || 'Silakan coba lagi.'));
                        },
                        onClose: function() {
                            window.location.reload();
                        }
                    });
                } else {
                    alert(data.message || 'Gagal menyiapkan sesi pembayaran.');
                }
            })
            .catch(err => {
                this.payingId = null;
                console.error(err);
                alert('Terjadi kesalahan jaringan/server.');
            });
        }
    }
}
</script>
@endpush
@endsection
