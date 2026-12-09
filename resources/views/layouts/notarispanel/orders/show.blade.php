@extends('layouts.notarispanel')

@section('title', 'Detail Berkas ' . $order->order_number)
@section('page-title', 'Detail Berkas: ' . $order->order_number)
@section('page-subtitle', $order->service->name ?? 'Layanan Legalitas')

@section('content')
<div class="space-y-5" x-data="{ 
    activeTab: (['stage-1', 'stage-2', 'stage-3', 'stage-4', 'all'].includes(window.location.hash ? window.location.hash.substring(1) : '') ? window.location.hash.substring(1) : 'all'),
    stages: ['stage-1', 'stage-2', 'stage-3', 'stage-4'],
    setTab(tab) {
        this.activeTab = tab;
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '#' + tab);
        }
    },
    prevTab() {
        if (this.activeTab === 'all' || this.activeTab === 'stage-1') return;
        let idx = this.stages.indexOf(this.activeTab);
        if (idx > 0) this.setTab(this.stages[idx - 1]);
    },
    nextTab() {
        if (this.activeTab === 'all') { this.setTab('stage-1'); return; }
        let idx = this.stages.indexOf(this.activeTab);
        if (idx < this.stages.length - 1) this.setTab(this.stages[idx + 1]);
    },
    uploadModalOpen: false, 
    rejectModalOpen: false, 
    rejectDocId: null, 
    rejectDocName: '',
    cancelOrderModalOpen: false
}">

    {{-- TOP BAR: BACK, TITLE, STATUS BADGE & QUICK ACTIONS --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('notarispanel.orders.index') }}"
               class="h-9 w-9 rounded-xl bg-slate-100 hover:bg-orange-50 hover:text-orange-600 text-slate-600 transition active:scale-95 flex items-center justify-center shrink-0 border border-slate-200/70"
               title="Kembali ke daftar pesanan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-mono font-bold text-sm text-slate-900 tracking-tight">{{ $order->order_number }}</span>
                    @php
                        $badgeClass = \App\Constants\NotarisConstants::STATUS_BADGES[$order->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                        $statusLabel = \App\Constants\NotarisConstants::formatStatusLabel($order->status);
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                        <span>{{ $statusLabel }}</span>
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">
                    Diterima pada {{ $order->created_at->format('d F Y, H:i') }} WIB • Layanan: <strong class="text-slate-600 font-semibold">{{ $order->service->name ?? 'Layanan Legalitas' }}</strong>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if($order->status === 'assigned')
                {{-- Mulai Kerjakan Berkas --}}
                <form method="POST" action="{{ route('notarispanel.orders.start', $order->id) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Mulai Pengerjaan</span>
                    </button>
                </form>
            @endif

            @if($order->status !== 'completed' && $order->status !== 'cancelled')
                {{-- Unggah Dokumen Hasil Legalitas --}}
                <button @click="uploadModalOpen = true"
                        type="button"
                        class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-xs active:scale-95 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Unggah Dokumen Hasil</span>
                </button>
            @endif
        </div>
    </div>

    {{-- WORKFLOW STEPPER (CLEAN, COMPACT, ALL ORANGE, CLICKABLE) --}}
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs overflow-x-auto">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 font-heading">Progres Pengerjaan Legalitas</h3>
            <span class="text-[11px] text-slate-400">Klik setiap lingkaran untuk beralih ke tahapan tersebut</span>
        </div>
        
        @php
            $statuses = ['assigned', 'in_progress', 'review', 'completed'];
            $normalizedStatus = $order->status === 'waiting_approval' ? 'review' : $order->status;
            $currentIndex = array_search($normalizedStatus, $statuses);
            if ($currentIndex === false) {
                $currentIndex = ($order->status === 'cancelled') ? -1 : 0;
            }
        @endphp

        <div class="py-2 px-4">
            <div class="flex items-center justify-between min-w-[560px] relative">
                {{-- Connecting Track (Base Gray) --}}
                <div class="absolute top-4 left-6 right-6 h-0.5 bg-slate-200 z-0"></div>
                {{-- Active Track (Filled Orange) --}}
                <div class="absolute top-4 left-6 h-0.5 bg-orange-500 transition-all duration-500 z-0"
                     style="width: {{ $currentIndex === 3 ? 'calc(100% - 3rem)' : ($currentIndex === 2 ? '66%' : ($currentIndex === 1 ? '33%' : '0%')) }}"></div>

                {{-- Step 1: Penugasan --}}
                <button type="button" 
                        @click="setTab('stage-1')"
                        class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all duration-200 {{ $currentIndex >= 0 ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                        @if($currentIndex > 0)
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            1
                        @endif
                    </div>
                    <span class="text-[11px] font-bold mt-1.5 transition-colors {{ $currentIndex >= 0 ? 'text-orange-600 group-hover:text-orange-700' : 'text-slate-400' }}">Penugasan</span>
                    <span class="text-[10px] text-slate-400">Berkas masuk</span>
                </button>

                {{-- Step 2: Pengerjaan --}}
                <button type="button" 
                        @click="setTab('stage-2')"
                        class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all duration-200 {{ $currentIndex >= 1 ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                        @if($currentIndex > 1)
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            2
                        @endif
                    </div>
                    <span class="text-[11px] font-bold mt-1.5 transition-colors {{ $currentIndex >= 1 ? 'text-orange-600 group-hover:text-orange-700' : 'text-slate-400' }}">Pengerjaan</span>
                    <span class="text-[10px] text-slate-400">Draf Akta / Izin</span>
                </button>

                {{-- Step 3: Review Dokumen --}}
                <button type="button" 
                        @click="setTab('stage-3')"
                        class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all duration-200 {{ $currentIndex >= 2 ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                        @if($currentIndex > 2)
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            3
                        @endif
                    </div>
                    <span class="text-[11px] font-bold mt-1.5 transition-colors {{ $currentIndex >= 2 ? 'text-orange-600 group-hover:text-orange-700' : 'text-slate-400' }}">Review Dokumen</span>
                    <span class="text-[10px] text-slate-400">Persetujuan Klien</span>
                </button>

                {{-- Step 4: Selesai Resmi (ALL ORANGE - NO GREEN) --}}
                <button type="button" 
                        @click="setTab('stage-4')"
                        class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all duration-200 {{ $currentIndex >= 3 ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                        @if($currentIndex >= 3)
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            4
                        @endif
                    </div>
                    <span class="text-[11px] font-bold mt-1.5 transition-colors {{ $currentIndex >= 3 ? 'text-orange-600 group-hover:text-orange-700' : 'text-slate-400' }}">Selesai Resmi</span>
                    <span class="text-[10px] text-slate-400">SK & Akta Terbit</span>
                </button>
            </div>
        </div>
    </div>

    {{-- INTERACTIVE PROGRESS TABS (FULL WIDTH - NO SCROLL X - NO PAGINATION) --}}
    <div class="bg-white rounded-2xl p-1.5 border border-slate-200/80 shadow-xs w-full">
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5 w-full">
            <button @click="setTab('all')"
                    type="button"
                    :class="activeTab === 'all' ? 'bg-orange-500 text-white font-bold shadow-xs shadow-orange-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                    class="h-9 px-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 text-center cursor-pointer col-span-2 sm:col-span-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
                <span class="truncate">Semua Ringkasan</span>
            </button>

            <button @click="setTab('stage-1')"
                    type="button"
                    :class="activeTab === 'stage-1' ? 'bg-orange-500 text-white font-bold shadow-xs shadow-orange-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                    class="h-9 px-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 text-center cursor-pointer">
                <span class="w-4.5 h-4.5 rounded-md flex items-center justify-center font-bold text-[10px] shrink-0 transition-colors"
                      :class="activeTab === 'stage-1' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700'">
                    1
                </span>
                <span class="truncate">Penugasan & Dokumen</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold transition-colors shrink-0"
                      :class="activeTab === 'stage-1' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-600 border border-slate-200/80'">
                    {{ $inputDocuments->count() }}
                </span>
            </button>

            <button @click="setTab('stage-2')"
                    type="button"
                    :class="activeTab === 'stage-2' ? 'bg-orange-500 text-white font-bold shadow-xs shadow-orange-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                    class="h-9 px-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 text-center cursor-pointer">
                <span class="w-4.5 h-4.5 rounded-md flex items-center justify-center font-bold text-[10px] shrink-0 transition-colors"
                      :class="activeTab === 'stage-2' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700'">
                    2
                </span>
                <span class="truncate">Pengerjaan & Draf</span>
            </button>

            <button @click="setTab('stage-3')"
                    type="button"
                    :class="activeTab === 'stage-3' ? 'bg-orange-500 text-white font-bold shadow-xs shadow-orange-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                    class="h-9 px-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 text-center cursor-pointer">
                <span class="w-4.5 h-4.5 rounded-md flex items-center justify-center font-bold text-[10px] shrink-0 transition-colors"
                      :class="activeTab === 'stage-3' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700'">
                    3
                </span>
                <span class="truncate">Review Dokumen</span>
            </button>

            <button @click="setTab('stage-4')"
                    type="button"
                    :class="activeTab === 'stage-4' ? 'bg-orange-500 text-white font-bold shadow-xs shadow-orange-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                    class="h-9 px-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 text-center cursor-pointer">
                <span class="w-4.5 h-4.5 rounded-md flex items-center justify-center font-bold text-[10px] shrink-0 transition-colors"
                      :class="activeTab === 'stage-4' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700'">
                    4
                </span>
                <span class="truncate">Hasil Selesai</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold transition-colors shrink-0"
                      :class="activeTab === 'stage-4' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-600 border border-slate-200/80'">
                    {{ $outputDocuments->count() }}
                </span>
            </button>
        </div>
    </div>

    {{-- ALERTS / NOTARIS NOTES (IF ANY) --}}
    @if(!empty($order->notaris_notes) || !empty($order->cancellation_reason))
        @php
            $isCancelled = $order->status === 'cancelled';
            $displayNote = $isCancelled ? ($order->cancellation_reason ?: $order->notaris_notes) : $order->notaris_notes;
        @endphp
        <div class="p-4 rounded-2xl border text-xs {{ $isCancelled ? 'bg-rose-50/80 border-rose-200 text-rose-900' : 'bg-amber-50/80 border-amber-200 text-amber-900' }} shadow-xs">
            <div class="flex items-center gap-2 font-bold text-xs mb-1 {{ $isCancelled ? 'text-rose-800' : 'text-amber-800' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                </svg>
                <span>{{ $isCancelled ? 'Catatan Alasan Penolakan Berkas (Tampil di Portal Klien):' : 'Catatan Instruksi / Koordinasi Notaris (Tampil di Portal Klien):' }}</span>
            </div>
            <p class="italic leading-relaxed whitespace-pre-line pl-6">{{ $displayNote }}</p>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- TAB 0: SEMUA RINGKASAN (OVERVIEW UTUH 2 KOLOM)                             --}}
    {{-- ========================================================================= --}}
    <div x-show="activeTab === 'all'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        
        {{-- LEFT COLUMN: INFO PEMOHON + DOKUMEN MASUK + DOKUMEN HASIL (2 COLS) --}}
        <div class="lg:col-span-2 space-y-5">
            
            {{-- Client & Request Info Card --}}
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                    <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading">Informasi Pemohon & Badan Usaha</h3>
                        <p class="text-[11px] text-slate-400">Data identitas klien dan entitas bisnis yang diajukan</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/60">
                        <span class="text-[11px] text-slate-400 font-medium">Nama Pemesan / Kontak:</span>
                        <p class="font-bold text-slate-800 text-xs mt-0.5">{{ $order->user->name ?? '-' }}</p>
                        <p class="text-slate-500 text-[11px] mt-0.5">{{ $order->user->email ?? '-' }}</p>
                        <p class="text-slate-500 text-[11px]">{{ $order->user->telephone ?? ($order->user->phone ?? '-') }}</p>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/60">
                        <span class="text-[11px] text-slate-400 font-medium">Nama PT / CV / Usaha yang Diajukan:</span>
                        <p class="font-bold text-slate-800 text-xs mt-0.5">{{ $order->company_name ?: 'Belum diisi / Perorangan' }}</p>
                        @if($order->branchLocation)
                            <p class="text-orange-600 font-semibold text-[11px] mt-1 flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Lokasi VO: {{ $order->branchLocation->name }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- DOKUMEN INPUT (Syarat dari Pelanggan) --}}
            @include('layouts.notarispanel.orders.partials.input-docs')

            {{-- DOKUMEN OUTPUT (Hasil Legalitas Dari Notaris) --}}
            @include('layouts.notarispanel.orders.partials.output-docs')

        </div>

        {{-- RIGHT COLUMN: FINANCIAL SUMMARY & STATUS CONTROLS (1 COL) --}}
        <div class="space-y-5">
            @include('layouts.notarispanel.orders.partials.financial-card')
            @include('layouts.notarispanel.orders.partials.status-control-card')
        </div>

    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 1: TAHAP 1 - PENUGASAN & DOKUMEN MASUK (FOCUS VIEW)                    --}}
    {{-- ========================================================================= --}}
    <div x-show="activeTab === 'stage-1'" x-cloak class="space-y-5">
        <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-orange-500 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                1
            </div>
            <div>
                <h4 class="text-xs font-bold text-orange-900 font-heading uppercase tracking-wider">Tahap 1: Verifikasi Berkas Masuk</h4>
                <p class="text-xs text-orange-800/90 mt-0.5 leading-relaxed">
                    Periksa keabsahan dan kejelasan seluruh dokumen persyaratan yang diunggah pemohon. Anda dapat menyetujui (Lolos) atau menolak berkas dengan menyertakan instruksi revisi yang jelas untuk customer.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                @include('layouts.notarispanel.orders.partials.input-docs')
            </div>
            <div class="space-y-5">
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading">Aksi Tahap Penugasan</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Jika seluruh berkas persyaratan telah lengkap dan memenuhi standar legalitas, klik tombol di bawah untuk memulai tahap pengerjaan draft.
                    </p>
                    @if($order->status === 'assigned')
                        <form method="POST" action="{{ route('notarispanel.orders.start', $order->id) }}">
                            @csrf
                            <button type="submit" class="w-full h-9 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                </svg>
                                <span>Mulai Pengerjaan Berkas</span>
                            </button>
                        </form>
                    @else
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-medium flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Pengerjaan telah dimulai sejak {{ optional($order->started_at)->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                </div>
                @include('layouts.notarispanel.orders.partials.financial-card')
            </div>
        </div>

        {{-- Bottom Stage Navigation --}}
        <div class="p-3.5 bg-white rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-3">
            <button @click="setTab('all')" type="button" class="h-10 px-5 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold text-xs transition inline-flex items-center gap-2 cursor-pointer shadow-2xs" style="padding-left: 1.25rem; padding-right: 1.25rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Lihat Semua Ringkasan</span>
            </button>
            <button @click="setTab('stage-2')" type="button" class="h-10 px-6 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition inline-flex items-center gap-2.5 shadow-xs shadow-orange-500/20 cursor-pointer active:scale-95" style="padding-left: 1.5rem; padding-right: 1.5rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <span>Lanjut ke Tahap 2: Pengerjaan & Draf</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 2: TAHAP 2 - PENGERJAAN & DRAF (FOCUS VIEW - NO NESTED CARD)          --}}
    {{-- ========================================================================= --}}
    <div x-show="activeTab === 'stage-2'" x-cloak class="space-y-5">
        <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-orange-500 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                2
            </div>
            <div>
                <h4 class="text-xs font-bold text-orange-900 font-heading uppercase tracking-wider">Tahap 2: Pengerjaan Draf Akta & Perizinan</h4>
                <p class="text-xs text-orange-800/90 mt-0.5 leading-relaxed">
                    Susun klausula akta pendirian, waarmeking, perizinan OSS, atau berkas legalitas. Anda dapat mengunggah satu atau beberapa berkas draf awal sekaligus agar dapat ditinjau oleh pemohon.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                {{-- DIRECT INCLUDE WITHOUT NESTED CARD WRAPPER --}}
                @include('layouts.notarispanel.orders.partials.output-docs')
            </div>

            <div class="space-y-5">
                @include('layouts.notarispanel.orders.partials.status-control-card')
            </div>
        </div>

        {{-- Bottom Stage Navigation --}}
        <div class="p-3.5 bg-white rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-3">
            <button @click="setTab('stage-1')" type="button" class="h-10 px-5 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold text-xs transition inline-flex items-center gap-2 cursor-pointer shadow-2xs" style="padding-left: 1.25rem; padding-right: 1.25rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Tahap 1: Penugasan</span>
            </button>
            <button @click="setTab('stage-3')" type="button" class="h-10 px-6 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition inline-flex items-center gap-2.5 shadow-xs shadow-orange-500/20 cursor-pointer active:scale-95" style="padding-left: 1.5rem; padding-right: 1.5rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <span>Lanjut ke Tahap 3: Review Dokumen</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 3: TAHAP 3 - REVIEW DOKUMEN (FOCUS VIEW)                               --}}
    {{-- ========================================================================= --}}
    <div x-show="activeTab === 'stage-3'" x-cloak class="space-y-5">
        <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-orange-500 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                3
            </div>
            <div>
                <h4 class="text-xs font-bold text-orange-900 font-heading uppercase tracking-wider">Tahap 3: Review Dokumen & Persetujuan Klien</h4>
                <p class="text-xs text-orange-800/90 mt-0.5 leading-relaxed">
                    Tahapan konfirmasi nama perusahaan, susunan pemegang saham, dan rincian pasal akta dengan pemesan. Jika klien meminta perbaikan, berikan catatan revisi pada form status.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                @include('layouts.notarispanel.orders.partials.output-docs')
                @include('layouts.notarispanel.orders.partials.input-docs')
            </div>
            <div class="space-y-5">
                @include('layouts.notarispanel.orders.partials.status-control-card')
            </div>
        </div>

        {{-- Bottom Stage Navigation --}}
        <div class="p-3.5 bg-white rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-3">
            <button @click="setTab('stage-2')" type="button" class="h-10 px-5 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold text-xs transition inline-flex items-center gap-2 cursor-pointer shadow-2xs" style="padding-left: 1.25rem; padding-right: 1.25rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Tahap 2: Pengerjaan</span>
            </button>
            <button @click="setTab('stage-4')" type="button" class="h-10 px-6 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition inline-flex items-center gap-2.5 shadow-xs shadow-orange-500/20 cursor-pointer active:scale-95" style="padding-left: 1.5rem; padding-right: 1.5rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <span>Lanjut ke Tahap 4: Hasil Selesai Resmi</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 4: TAHAP 4 - HASIL SELESAI RESMI (FOCUS VIEW)                          --}}
    {{-- ========================================================================= --}}
    <div x-show="activeTab === 'stage-4'" x-cloak class="space-y-5">
        <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-orange-500 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                4
            </div>
            <div>
                <h4 class="text-xs font-bold text-orange-900 font-heading uppercase tracking-wider">Tahap 4: Hasil Selesai Resmi & Pengesahan SK</h4>
                <p class="text-xs text-orange-800/90 mt-0.5 leading-relaxed">
                    Setelah berkas resmi terbit dari AHU Kemenkumham atau instansi berwenang, unggah berkas akhir digital bertanda tangan dan cap resmi. Hak komisi notaris otomatis masuk ke saldo siap cair setelah status diselesaikan.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                @include('layouts.notarispanel.orders.partials.output-docs')
            </div>
            <div class="space-y-5">
                @include('layouts.notarispanel.orders.partials.financial-card')
                @include('layouts.notarispanel.orders.partials.status-control-card')
            </div>
        </div>

        {{-- Bottom Stage Navigation --}}
        <div class="p-3.5 bg-white rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between gap-3">
            <button @click="setTab('stage-3')" type="button" class="h-10 px-5 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold text-xs transition inline-flex items-center gap-2 cursor-pointer shadow-2xs" style="padding-left: 1.25rem; padding-right: 1.25rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Tahap 3: Review Dokumen</span>
            </button>
            <button @click="setTab('all')" type="button" class="h-10 px-6 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition inline-flex items-center gap-2.5 shadow-xs shadow-orange-500/20 cursor-pointer active:scale-95" style="padding-left: 1.5rem; padding-right: 1.5rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                <span>Kembali ke Semua Ringkasan</span>
            </button>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL UPLOAD OUTPUT DOCUMENT (MODERN, MULTI-FILE READY, BALANCED BUTTONS)  --}}
    {{-- ========================================================================= --}}
    <template x-teleport="body">
        <div x-show="uploadModalOpen"
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="uploadModalOpen = false">
            
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden"
                 @click.away="uploadModalOpen = false">
                
                {{-- Modal Header: Clean White with Orange Accent (Zero Blue) --}}
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-white">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/80 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 font-heading">
                                {{ $order->status === 'completed' ? 'Unggah Dokumen Susulan / Pelengkap' : 'Unggah Draf & Hasil Legalitas' }}
                            </h4>
                            <p class="text-[10px] text-slate-400">
                                {{ $order->status === 'completed' ? 'Bukti PNBP Tambahan / Salinan Legalisir / Berkas Penunjang' : 'Draf Akta / SK Kemenkumham / Sertifikat Halal' }}
                            </p>
                        </div>
                    </div>
                    <button @click="uploadModalOpen = false" type="button" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Guidance Callout --}}
                <div class="px-5 pt-4 pb-0">
                    <div class="p-2.5 rounded-xl bg-orange-50/80 border border-orange-200/80 text-[11px] text-orange-950 flex items-start gap-2 leading-relaxed">
                        <svg class="w-4 h-4 text-orange-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Anda dapat mengunggah <strong>banyak berkas sekaligus</strong> (Draf Akta, SK AHU, Sertifikat, dll) atau mengunggahnya satu per satu bertahap kapan saja.</span>
                    </div>
                </div>

                <form method="POST" 
                      action="{{ route('notarispanel.orders.upload_output', $order->id) }}" 
                      enctype="multipart/form-data" 
                      class="p-5 space-y-3.5"
                      x-data="{ selectedCount: 0, fileNames: [] }">
                    @csrf
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Nama Dokumen / Keterangan <span class="text-slate-400 font-normal">(Opsional)</span>:
                        </label>
                        <input type="text" name="document_name" placeholder="Biarkan kosong untuk menggunakan nama file asli otomatis" 
                               class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                        <p class="text-[10.5px] text-slate-400 mt-1">Kosongkan jika ingin sistem menamai dokumen sesuai nama file yang Anda pilih.</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-semibold text-slate-700">Pilih Berkas Dokumen: <span class="text-rose-500">*</span></label>
                            <span class="text-[10px] font-bold text-orange-600 bg-orange-50 px-2 py-0.5 rounded-md border border-orange-200/80">
                                Multi-upload aktif
                            </span>
                        </div>
                        <div class="border-2 border-dashed border-slate-300 hover:border-orange-400 bg-slate-50/50 hover:bg-orange-50/20 rounded-xl p-3.5 text-center transition cursor-pointer relative">
                            <input type="file" 
                                   name="document_files[]" 
                                   multiple 
                                   required 
                                   accept=".pdf,.doc,.docx,.zip,.png,.jpg,.jpeg"
                                   @change="selectedCount = $event.target.files.length; fileNames = Array.from($event.target.files).map(f => f.name)"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            
                            <template x-if="selectedCount === 0">
                                <div>
                                    <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 mx-auto flex items-center justify-center mb-1 border border-orange-200/70">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                        </svg>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-700">Klik atau seret file ke area ini</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Pilih 1 atau beberapa file sekaligus (tahan Ctrl/Shift) • Maks 20MB/file</p>
                                </div>
                            </template>

                            <template x-if="selectedCount > 0">
                                <div class="space-y-1.5 text-left bg-white p-2 rounded-lg border border-orange-200">
                                    <div class="flex items-center justify-between text-xs font-bold text-orange-600">
                                        <span class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span x-text="selectedCount + ' berkas dipilih'"></span>
                                        </span>
                                        <span class="text-[10px] text-slate-400 font-normal">Klik untuk ubah</span>
                                    </div>
                                    <div class="max-h-24 overflow-y-auto space-y-1 pr-1 text-[11px] text-slate-600 divide-y divide-slate-100">
                                        <template x-for="(name, idx) in fileNames" :key="idx">
                                            <div class="pt-1 first:pt-0 flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-orange-400 shrink-0"></span>
                                                <span class="truncate font-mono text-[10px]" x-text="name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan (Opsional):</label>
                        <input type="text" name="notes" placeholder="Contoh: Salinan resmi bertanda tangan basah & stempel" 
                               class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button @click="uploadModalOpen = false" 
                                type="button" 
                                class="h-9 px-4 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-800 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" 
                                class="h-9 px-5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/25 active:scale-95 inline-flex items-center justify-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Unggah & Simpan</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </template>

    {{-- ========================================================================= --}}
    {{-- MODAL TOLAK DOKUMEN & MINTA REVISI KE CUSTOMER                            --}}
    {{-- ========================================================================= --}}
    <template x-teleport="body">
        <div x-show="rejectModalOpen"
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="rejectModalOpen = false">
            
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden"
                 @click.away="rejectModalOpen = false">
                
                <div class="px-5 py-4 bg-rose-600 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-white/20 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold font-heading">Tolak Dokumen & Minta Revisi</h4>
                            <p class="text-[10px] text-rose-100">Kirim alasan penolakan dan instruksi perbaikan ke klien</p>
                        </div>
                    </div>
                    <button @click="rejectModalOpen = false" type="button" class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-rose-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="'{{ url('/notarispanel/orders/' . $order->id . '/documents') }}/' + rejectDocId + '/verify'" class="p-5 space-y-3.5">
                    @csrf
                    <input type="hidden" name="status" value="rejected">
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Dokumen yang Ditolak:</label>
                        <p class="text-xs font-bold text-rose-700 bg-rose-50 px-3 py-2 rounded-xl border border-rose-200" x-text="rejectDocName"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Penolakan & Instruksi Perbaikan: <span class="text-rose-500">*</span></label>
                        <textarea name="notes" required rows="3" 
                                  placeholder="Contoh: Foto dokumen buram dan terpotong. Mohon foto ulang kartu identitas asli dalam pencahayaan yang jelas..." 
                                  class="w-full p-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-500/15 text-slate-800 transition"></textarea>
                        <p class="text-[10px] text-slate-400 mt-1">Catatan ini akan langsung terlihat oleh customer pada halaman tracking status layanan mereka.</p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button @click="rejectModalOpen = false" 
                                type="button" 
                                class="h-9 px-4 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-800 transition">
                            Batal
                        </button>
                        <button type="submit" 
                                class="h-9 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition shadow-xs shadow-rose-600/25 active:scale-95 inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Kirim Penolakan Berkas</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </template>

</div>
@endsection
