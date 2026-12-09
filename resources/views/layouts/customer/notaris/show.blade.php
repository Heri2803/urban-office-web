@extends('layouts.app')

@push('styles')
{{-- Midtrans Snap Script for pending payment retry --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>

<style>
/* Guaranteed Flexbox Progress Stepper (Non-animated, static, clean) */
.stepper-scroll-container {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    padding-bottom: 8px;
}
.stepper-track-wrap {
    position: relative;
    width: 100%;
    min-width: 520px;
    padding: 0;
}
.stepper-track-wrap, .stepper-track-wrap * {
    animation: none !important;
    transition: none !important;
}
.stepper-bg-line {
    position: absolute;
    top: 22px;
    transform: translateY(-50%);
    left: 10%;
    right: 10%;
    height: 4px;
    background-color: #e2e8f0;
    z-index: 1;
    border-radius: 9999px;
}
.stepper-fill-line {
    position: absolute;
    top: 22px;
    transform: translateY(-50%);
    left: 10%;
    height: 4px;
    background-color: #ea580c !important;
    z-index: 2;
    border-radius: 9999px;
    animation: none !important;
    transition: none !important;
}
.stepper-flex-row {
    display: flex !important;
    flex-direction: row !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    width: 100% !important;
    position: relative;
    z-index: 3;
}
.stepper-step-col {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    text-align: center !important;
    flex: 1 1 0% !important;
    padding: 0 4px;
}
.stepper-circle-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 14px;
    font-weight: 700;
    position: relative;
    z-index: 4;
    background: #ffffff;
    box-shadow: none !important;
    animation: none !important;
    transition: none !important;
}
.step-circle-done {
    background-color: #ea580c !important;
    color: #ffffff !important;
    border: 2px solid #ea580c !important;
    box-shadow: none !important;
}
.step-circle-current {
    background-color: #ea580c !important;
    color: #ffffff !important;
    border: 2px solid #ea580c !important;
    box-shadow: 0 0 0 4px #ffedd5 !important;
}
.step-circle-idle {
    background-color: #ffffff !important;
    border: 2px solid #cbd5e1 !important;
    color: #94a3b8 !important;
    box-shadow: none !important;
}
</style>
@endpush

@section('content')
<div class="flex min-h-screen bg-slate-50/70 text-slate-800" x-data="notarisTrackingApp()">
    
    <!-- Sidebar Component -->
    @include('layouts.components.sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 ml-0 md:ml-60 lg:ml-64 xl:ml-64 py-4 px-3 sm:py-6 sm:px-5 md:px-6 mb-16 transition-all duration-300 w-full max-w-full">
        
        {{-- TOP BAR --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-1">
                    <a href="{{ route('dashboard.home') }}" class="hover:text-orange-600 transition">Beranda</a>
                    <span>/</span>
                    <a href="{{ route('customer.legalitas.index') }}" class="hover:text-orange-600 transition">Layanan Legalitas</a>
                    <span>/</span>
                    <span class="text-orange-600 font-semibold">{{ $req->request_number }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('customer.legalitas.index') }}"
                       class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-orange-600 hover:border-orange-300 flex items-center justify-center transition shadow-sm"
                       title="Kembali ke Daftar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <h1 class="text-xl md:text-2xl font-bold text-slate-900 font-heading">
                        Detail Permohonan Legalitas
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 pl-11">
                    Nomor Ref: <span class="font-mono font-bold text-slate-700">{{ $req->request_number }}</span> • Diajukan: {{ $req->created_at->format('d M Y, H:i') }} WIB
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('customer.legalitas.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    <span>Daftar Permohonan</span>
                </a>
                <a href="{{ route('notaris.catalog') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition shadow-md shadow-orange-500/20 active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Pesan Layanan Baru</span>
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
                    <h4 class="font-bold text-emerald-900 text-sm">Pembayaran Berhasil Diverifikasi!</h4>
                    <p class="text-emerald-800/90 mt-0.5">Permohonan legalitas Anda telah lunas dan saat ini sedang diproses oleh rekanan notaris terpercaya.</p>
                </div>
            </div>
        @endif

        @php
            $isPaid = in_array($req->payment_status, ['paid', 'settlement']);

            // Hitung tahapan saat ini (1 sampai 5)
            // 5 titik: Step 1 (10%), Step 2 (30%), Step 3 (50%), Step 4 (70%), Step 5 (90%)
            // Jarak antar titik adalah 20%, garis berawal dari left: 10%
            if (!$isPaid) {
                $stage = 1; // Menunggu pembayaran
                $progressPercent = 0;
            } elseif ($req->status === 'paid' || $req->status === 'assigned') {
                $stage = 2; // Lunas, alokasi penugasan rekanan (menghubungkan Step 1 ke Step 2 = 20%)
                $progressPercent = 20;
            } elseif ($req->status === 'in_progress') {
                $stage = 3; // Proses pengerjaan draf akta / pendaftaran (menghubungkan ke Step 3 = 40%)
                $progressPercent = 40;
            } elseif (in_array($req->status, ['review', 'waiting_approval'])) {
                $stage = 4; // Validasi & pengesahan instansi (menghubungkan ke Step 4 = 60%)
                $progressPercent = 60;
            } elseif ($req->status === 'completed') {
                $stage = 5; // Selesai (menghubungkan ke Step 5 = 80%)
                $progressPercent = 80;
            } else {
                $stage = 1;
                $progressPercent = 0;
            }

            $badgeClass = \App\Constants\NotarisConstants::STATUS_BADGES[$req->status] ?? 'bg-slate-100 text-slate-700';
            $statusLabel = \App\Constants\NotarisConstants::formatStatusLabel($req->status);
            $inputDocs = $req->documents->where('type', 'input');
            $outputDocs = $req->documents->where('type', 'output');
        @endphp

        <div class="bg-white rounded-3xl border-2 border-slate-200/90 shadow-sm overflow-hidden w-full mb-8">
            
            {{-- Card Header --}}
            <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-r from-orange-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-md shadow-orange-500/20 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base sm:text-lg font-bold text-slate-900 font-heading">{{ $req->service->name ?? 'Layanan Legalitas' }}</h3>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-slate-500 mt-1 flex-wrap">
                            <span class="font-mono font-bold text-slate-700 bg-slate-200/70 px-2 py-0.5 rounded-md">{{ $req->request_number }}</span>
                            <span>•</span>
                            <span>Badan Usaha: <strong>{{ $req->company_name ?: '-' }}</strong></span>
                            @if($req->branchLocation)
                                <span>•</span>
                                <span>Lokasi: {{ $req->branchLocation->name }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="text-left sm:text-right shrink-0 border-t sm:border-t-0 pt-3 sm:pt-0">
                    <p class="text-[10px] text-slate-400 uppercase font-semibold">Total Biaya Layanan</p>
                    <p class="font-mono font-bold text-slate-900 text-lg sm:text-xl">
                        Rp {{ number_format($req->gross_amount, 0, ',', '.') }}
                    </p>
                    <div class="flex items-center sm:justify-end gap-2 mt-1">
                        <span class="inline-flex items-center gap-1 text-xs font-semibold {{ $isPaid ? 'text-orange-600' : 'text-amber-600' }}">
                            @if($isPaid)
                                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Pembayaran Lunas
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Menunggu Pembayaran
                            @endif
                        </span>

                        @if(!$isPaid)
                            <button type="button"
                                    @click="payNow('{{ $req->id }}', '{{ $req->request_number }}')"
                                    :disabled="payingId == '{{ $req->id }}'"
                                    class="px-3.5 py-1.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-sm shadow-orange-500/20 active:scale-95 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                <span x-text="payingId == '{{ $req->id }}' ? 'Memuat...' : 'Bayar Sekarang'">Bayar Sekarang</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Card Body --}}
            <div class="p-5 sm:p-6 space-y-6">
                
                {{-- ====================================================== --}}
                {{-- STEP-BY-STEP PROGRESS TRACKER (5 TAHAP TIDUR / STATIK)  --}}
                {{-- ====================================================== --}}
                <div class="bg-slate-50/80 rounded-2xl p-4 sm:p-6 border border-slate-200/80 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 font-heading flex items-center gap-2">
                            <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            Status & Tahapan Pengerjaan Dokumen
                        </h4>
                        <span class="text-xs font-bold text-orange-600 bg-orange-50 border border-orange-200/80 px-2.5 py-0.5 rounded-full">
                            Tahap {{ min($stage, 5) }} dari 5
                        </span>
                    </div>

                    {{-- Horizontal Stepper Track (TIDUR, SOLID, STATIC TANPA ANIMASI) --}}
                    <div class="stepper-scroll-container" style="width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; padding: 12px 0 16px 0;">
                        <div class="stepper-track-wrap" style="position: relative; width: 100%; min-width: 520px;">
                            {{-- Background Gray Bar (center: top 22px, transform: translateY(-50%)) --}}
                            <div class="stepper-bg-line" style="position: absolute; top: 22px; transform: translateY(-50%); left: 10%; right: 10%; height: 4px; background-color: #e2e8f0; z-index: 1; border-radius: 9999px;"></div>
                            {{-- Active Orange Bar (menghubungkan tepat dari titik ke titik tanpa overshoot) --}}
                            <div class="stepper-fill-line" style="position: absolute; top: 22px; transform: translateY(-50%); left: 10%; width: {{ $progressPercent }}%; height: 4px; background-color: #ea580c; z-index: 2; border-radius: 9999px; animation: none !important; transition: none !important;"></div>

                            {{-- 5 Step Columns in Horizontal Flex (TIDUR) --}}
                            <div class="stepper-flex-row" style="display: flex !important; flex-direction: row !important; align-items: flex-start !important; justify-content: space-between !important; width: 100% !important; position: relative; z-index: 3;">
                                
                                {{-- Step 1: Pembayaran --}}
                                <div class="stepper-step-col" style="display: flex !important; flex-direction: column !important; align-items: center !important; text-align: center !important; flex: 1 1 0% !important; padding: 0 6px;">
                                    <div class="stepper-circle-btn {{ $isPaid ? 'step-circle-done' : 'step-circle-current' }}"
                                         style="width: 44px; height: 44px; border-radius: 50%; display: flex !important; align-items: center !important; justify-content: center !important; font-size: 14px; font-weight: 700; position: relative; z-index: 4; margin: 0 auto; {{ $isPaid ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c;' : 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c; box-shadow: 0 0 0 4px #ffedd5 !important;' }}">
                                        @if($isPaid)
                                            <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <span>1</span>
                                        @endif
                                    </div>
                                    <span style="font-size: 13px; font-weight: 700; margin-top: 10px; color: #1e293b; display: block;">1. Pembayaran</span>
                                    <span style="font-size: 11px; font-weight: 600; margin-top: 2px; color: {{ $isPaid ? '#ea580c' : '#d97706' }}; display: block;">
                                        {{ $isPaid ? 'Lunas Terverifikasi' : 'Menunggu Bayar' }}
                                    </span>
                                </div>

                                {{-- Step 2: Penugasan Notaris --}}
                                <div class="stepper-step-col" style="display: flex !important; flex-direction: column !important; align-items: center !important; text-align: center !important; flex: 1 1 0% !important; padding: 0 6px;">
                                    <div class="stepper-circle-btn {{ $stage > 2 ? 'step-circle-done' : ($stage === 2 ? 'step-circle-current' : 'step-circle-idle') }}"
                                         style="width: 44px; height: 44px; border-radius: 50%; display: flex !important; align-items: center !important; justify-content: center !important; font-size: 14px; font-weight: 700; position: relative; z-index: 4; margin: 0 auto; {{ $stage > 2 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c;' : ($stage === 2 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c; box-shadow: 0 0 0 4px #ffedd5 !important;' : 'background-color: #ffffff; border: 2px solid #cbd5e1; color: #94a3b8;') }}">
                                        @if($stage > 2)
                                            <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <span>2</span>
                                        @endif
                                    </div>
                                    <span style="font-size: 13px; font-weight: 700; margin-top: 10px; color: {{ $stage >= 2 ? '#1e293b' : '#94a3b8' }}; display: block;">2. Penugasan</span>
                                    <span style="font-size: 11px; font-weight: 500; margin-top: 2px; color: {{ $stage >= 2 ? '#ea580c' : '#94a3b8' }}; display: block;">
                                        {{ $req->notarisProfile ? 'Notaris Ditugaskan' : 'Alokasi Rekanan' }}
                                    </span>
                                </div>

                                {{-- Step 3: Pengerjaan Berkas --}}
                                <div class="stepper-step-col" style="display: flex !important; flex-direction: column !important; align-items: center !important; text-align: center !important; flex: 1 1 0% !important; padding: 0 6px;">
                                    <div class="stepper-circle-btn {{ $stage > 3 ? 'step-circle-done' : ($stage === 3 ? 'step-circle-current' : 'step-circle-idle') }}"
                                         style="width: 44px; height: 44px; border-radius: 50%; display: flex !important; align-items: center !important; justify-content: center !important; font-size: 14px; font-weight: 700; position: relative; z-index: 4; margin: 0 auto; {{ $stage > 3 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c;' : ($stage === 3 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c; box-shadow: 0 0 0 4px #ffedd5 !important;' : 'background-color: #ffffff; border: 2px solid #cbd5e1; color: #94a3b8;') }}">
                                        @if($stage > 3)
                                            <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <span>3</span>
                                        @endif
                                    </div>
                                    <span style="font-size: 13px; font-weight: 700; margin-top: 10px; color: {{ $stage >= 3 ? '#1e293b' : '#94a3b8' }}; display: block;">3. Pengerjaan</span>
                                    <span style="font-size: 11px; font-weight: 500; margin-top: 2px; color: {{ $stage >= 3 ? '#ea580c' : '#94a3b8' }}; display: block;">
                                        Draf Akta & Izin
                                    </span>
                                </div>

                                {{-- Step 4: Validasi & Pengesahan --}}
                                <div class="stepper-step-col" style="display: flex !important; flex-direction: column !important; align-items: center !important; text-align: center !important; flex: 1 1 0% !important; padding: 0 6px;">
                                    <div class="stepper-circle-btn {{ $stage > 4 ? 'step-circle-done' : ($stage === 4 ? 'step-circle-current' : 'step-circle-idle') }}"
                                         style="width: 44px; height: 44px; border-radius: 50%; display: flex !important; align-items: center !important; justify-content: center !important; font-size: 14px; font-weight: 700; position: relative; z-index: 4; margin: 0 auto; {{ $stage > 4 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c;' : ($stage === 4 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c; box-shadow: 0 0 0 4px #ffedd5 !important;' : 'background-color: #ffffff; border: 2px solid #cbd5e1; color: #94a3b8;') }}">
                                        @if($stage > 4)
                                            <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <span>4</span>
                                        @endif
                                    </div>
                                    <span style="font-size: 13px; font-weight: 700; margin-top: 10px; color: {{ $stage >= 4 ? '#1e293b' : '#94a3b8' }}; display: block;">4. Pengesahan</span>
                                    <span style="font-size: 11px; font-weight: 500; margin-top: 2px; color: {{ $stage >= 4 ? '#ea580c' : '#94a3b8' }}; display: block;">
                                        SK Kemenkumham/OSS
                                    </span>
                                </div>

                                {{-- Step 5: Selesai & Unduh --}}
                                <div class="stepper-step-col" style="display: flex !important; flex-direction: column !important; align-items: center !important; text-align: center !important; flex: 1 1 0% !important; padding: 0 6px;">
                                    <div class="stepper-circle-btn {{ $stage >= 5 ? 'step-circle-done' : 'step-circle-idle' }}"
                                         style="width: 44px; height: 44px; border-radius: 50%; display: flex !important; align-items: center !important; justify-content: center !important; font-size: 14px; font-weight: 700; position: relative; z-index: 4; margin: 0 auto; {{ $stage >= 5 ? 'background-color: #ea580c; color: #ffffff; border: 2px solid #ea580c; box-shadow: 0 0 0 4px #ffedd5 !important;' : 'background-color: #ffffff; border: 2px solid #cbd5e1; color: #94a3b8;' }}">
                                        @if($stage >= 5)
                                            <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <span>5</span>
                                        @endif
                                    </div>
                                    <span style="font-size: 13px; font-weight: 700; margin-top: 10px; color: {{ $stage >= 5 ? '#ea580c' : '#94a3b8' }}; display: block;">5. Selesai</span>
                                    <span style="font-size: 11px; font-weight: 500; margin-top: 2px; color: {{ $stage >= 5 ? '#ea580c' : '#94a3b8' }}; display: block;">
                                        Dokumen Terbit
                                    </span>
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- Live Explanation Banner for Current State --}}
                    @if(!$isPaid)
                        <div class="p-4 rounded-2xl border bg-amber-50/90 border-amber-200 text-amber-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                                <div class="text-xs leading-relaxed">
                                    <p class="font-bold text-amber-950 text-sm">Menunggu Pembayaran</p>
                                    <p class="text-amber-800/95 mt-0.5">Permohonan legalitas telah tercatat. Silakan selesaikan pembayaran biaya layanan sebesar <strong>Rp {{ number_format($req->gross_amount, 0, ',', '.') }}</strong> agar rekanan notaris dapat segera memproses pengerjaan dokumen Anda.</p>
                                </div>
                            </div>
                            <button type="button"
                                    @click="payNow('{{ $req->id }}', '{{ $req->request_number }}')"
                                    :disabled="payingId == '{{ $req->id }}'"
                                    class="shrink-0 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-md shadow-orange-500/20 active:scale-95 transition flex items-center justify-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span x-text="payingId == '{{ $req->id }}' ? 'Menyiapkan...' : 'Bayar via Midtrans'">Bayar via Midtrans</span>
                            </button>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl border text-xs leading-relaxed flex items-start gap-2.5 
                            {{ $req->status === 'completed' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : ($req->status === 'cancelled' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-blue-50/80 border-blue-200 text-blue-900') }}">
                            <div class="mt-0.5 shrink-0">
                                @if($req->status === 'completed')
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @elseif($req->status === 'cancelled')
                                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                @else
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                @endif
                            </div>
                            <div>
                                @if($req->status === 'paid')
                                    <span class="font-bold">Pembayaran Diterima:</span> Pembayaran Anda telah terverifikasi resmi via Midtrans Snap. Permohonan sedang dalam proses alokasi ke kantor notaris rekanan terdekat (Maks. 1x24 jam kerja).
                                @elseif($req->status === 'assigned')
                                    <span class="font-bold">Notaris Rekanan Ditugaskan:</span> Permohonan Anda telah dialokasikan kepada <strong>{{ $req->notarisProfile->nama_lengkap ?? 'Kantor Notaris Rekanan' }}</strong>. Notaris sedang menelaah kelengkapan berkas Anda sebelum menyusun akta.
                                @elseif($req->status === 'in_progress')
                                    <span class="font-bold">Dalam Proses Pengerjaan:</span> Notaris sedang memproses draf akta resmi dan mendaftarkan berkas ke sistem AHU Kemenkumham / OSS / instansi terkait.
                                @elseif(in_array($req->status, ['review', 'waiting_approval']))
                                    <span class="font-bold">Verifikasi & Pengesahan Akhir:</span> Dokumen draf telah selesai disusun dan saat ini sedang dalam proses validasi akhir dan penerbitan SK pengesahan resmi.
                                @elseif($req->status === 'completed')
                                    <span class="font-bold">Legalitas Selesai 100%:</span> Dokumen resmi legalitas (SK Kemenkumham, Akta Notaris, NIB OSS) telah terbit resmi dan siap Anda unduh di bawah ini.
                                @elseif($req->status === 'cancelled')
                                    <span class="font-bold">Permohonan Ditolak / Dibatalkan:</span> Berkas permohonan ini ditolak atau dibatalkan oleh kantor notaris. Silakan pelajari alasan penolakan pada catatan berikut.
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Catatan Langsung / Alasan Penolakan dari Notaris --}}
                    @if(!empty($req->cancellation_reason) || !empty($req->notaris_notes))
                        @php
                            $isCancelled = $req->status === 'cancelled';
                            $displayNote = $isCancelled ? ($req->cancellation_reason ?: $req->notaris_notes) : $req->notaris_notes;
                        @endphp
                        <div class="p-3.5 rounded-xl border text-xs {{ $isCancelled ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                            <p class="font-bold text-[11px] uppercase tracking-wider {{ $isCancelled ? 'text-rose-800' : 'text-amber-800' }} flex items-center gap-1.5 mb-1">
                                <svg class="w-3.5 h-3.5 {{ $isCancelled ? 'text-rose-600' : 'text-amber-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                                </svg>
                                {{ $isCancelled ? 'Alasan Pembatalan / Catatan Notaris:' : 'Catatan dari Kantor Notaris:' }}
                            </p>
                            <p class="font-medium italic leading-relaxed">"{{ $displayNote }}"</p>
                        </div>
                    @endif

                    {{-- CASE 8: Kartu Transparansi Pengembalian Dana (Refund Breakdown) --}}
                    @if($req->status === 'cancelled')
                        @php
                            $refundAmt = (float) ($req->refund_amount ?? max(0, $req->total_package_price - $req->cancellation_fee));
                            $isFullRefund = ((float) $req->cancellation_fee) == 0;
                        @endphp
                        <div class="p-4 rounded-2xl bg-white border border-rose-200/90 shadow-xs space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-slate-900">Rincian Pengembalian Dana (Refund)</h4>
                                        <p class="text-[10px] text-slate-500">Transparansi kompensasi berkas dan dana kembali (Case 8)</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $req->payment_status === 'refunded' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                    {{ $req->payment_status === 'refunded' ? 'Telah Ditransfer' : 'Menunggu Transfer Finance' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <span class="text-[10px] text-slate-400 block">Total Pembayaran Awal</span>
                                    <span class="font-mono font-bold text-slate-800 text-xs">Rp {{ number_format($req->total_package_price, 0, ',', '.') }}</span>
                                </div>
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <span class="text-[10px] text-slate-400 block">Biaya Batal / Dokumen Hangus</span>
                                    <span class="font-mono font-bold {{ $isFullRefund ? 'text-emerald-600' : 'text-rose-600' }} text-xs">
                                        {{ $isFullRefund ? 'Rp 0 (Full Refund 100%)' : 'Rp ' . number_format($req->cancellation_fee, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="p-2.5 bg-emerald-50/70 rounded-xl border border-emerald-200">
                                    <span class="text-[10px] text-emerald-700 font-medium block">Total Dana Dikembalikan</span>
                                    <span class="font-mono font-extrabold text-emerald-700 text-sm">Rp {{ number_format($refundAmt, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            @if($req->refund_bank_name || $req->refund_account_number)
                                <div class="p-2.5 bg-slate-50/80 rounded-xl border border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                                    <div>
                                        <span class="text-[10px] text-slate-400 block">Rekening Penerima Refund:</span>
                                        <span class="font-semibold text-slate-800">{{ $req->refund_bank_name }} - {{ $req->refund_account_number }}</span>
                                        @if($req->refund_account_holder)
                                            <span class="text-slate-500 text-[11px] block">a.n. {{ $req->refund_account_holder }}</span>
                                        @endif
                                    </div>
                                    @if($req->refund_proof_path)
                                        <a href="{{ asset('storage/' . $req->refund_proof_path) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 hover:border-orange-300 rounded-lg text-xs font-semibold text-slate-700 hover:text-orange-600 transition shadow-2xs shrink-0">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Bukti Transfer Refund</span>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
                
                {{-- Info Ringkasan Order Grid --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-medium">Nama Usaha / Perusahaan:</span>
                        <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $req->company_name ?: 'Badan Usaha' }}</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-medium">Estimasi Waktu Pengerjaan:</span>
                        <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $req->service->processing_days_estimate ?? 7 }} Hari Kerja</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-medium">Kantor Notaris Pelaksana:</span>
                        <p class="font-bold text-slate-800 text-sm mt-0.5">
                            {{ $req->notarisProfile->nama_lengkap ?? 'Dialokasikan oleh Sistem' }}
                        </p>
                    </div>
                </div>

                {{-- INFORMASI PAKET BUNDLING VIRTUAL OFFICE --}}
                @if($req->isBundling())
                    <div class="p-4 rounded-2xl bg-gradient-to-r from-orange-50 via-amber-50 to-orange-50 border border-orange-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-orange-500 text-white flex items-center justify-center font-bold text-sm shadow-sm shrink-0">
                                🏢
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h5 class="text-xs font-bold text-slate-900">Termasuk Paket Sewa Virtual Office (1 Tahun)</h5>
                                    <span class="text-[10px] bg-orange-100 text-orange-800 font-semibold px-2 py-0.5 rounded-full border border-orange-300/50">Bundling VO</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Cabang: <strong>{{ $req->branchLocation->name ?? ($req->location->name ?? 'Cabang Urban Office') }}</strong>
                                    @if($req->contract)
                                        • No. Kontrak: <span class="font-mono font-bold text-slate-700">{{ $req->contract->contract_number }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($req->contract)
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('customer.contracts.preview', $req->contract->id) }}"
                                   target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-orange-500 hover:text-white border border-orange-300 text-orange-700 text-xs font-bold rounded-xl transition shadow-xs">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Kontrak VO</span>
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Catatan / Instruksi Pemohon --}}
                @if($req->notes)
                    <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-100 text-xs">
                        <span class="text-slate-400 font-medium block mb-1">Catatan Tambahan dari Anda:</span>
                        <p class="text-slate-700 font-medium">{{ $req->notes }}</p>
                    </div>
                @endif

                {{-- Berkas Prasyarat yang Diunggah Pemohon --}}
                <div class="border-t border-slate-100 pt-5" x-data="{ showUploadedDocs: true }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-2 cursor-pointer select-none" @click="showUploadedDocs = !showUploadedDocs">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading flex items-center gap-2">
                                <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                Berkas Prasyarat yang Anda Unggah ({{ $inputDocs->count() }})
                            </h4>
                            <span class="text-xs text-slate-400">
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="showUploadedDocs ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            {{-- Status Counter Summary --}}
                            @php
                                $approvedCount = $inputDocs->filter(fn($d) => $d->isApproved())->count();
                                $rejectedCount = $inputDocs->filter(fn($d) => $d->isRejected())->count();
                                $pendingCount  = $inputDocs->filter(fn($d) => $d->isPending())->count();
                            @endphp
                            @if($approvedCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    {{ $approvedCount }} Lolos
                                </span>
                            @endif
                            @if($rejectedCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    {{ $rejectedCount }} Perlu Revisi
                                </span>
                            @endif
                            @if($pendingCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ $pendingCount }} Menunggu
                                </span>
                            @endif

                            <button type="button"
                                    @click="openUploadModal()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>Tambah Berkas Susulan</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="showUploadedDocs" class="space-y-3">
                        @forelse($inputDocs as $doc)
                            @php
                                $isApproved = $doc->isApproved();
                                $isRejected = $doc->isRejected();
                                $isPending  = $doc->isPending();
                            @endphp
                            <div class="p-4 rounded-2xl border text-xs transition {{ $isRejected ? 'bg-rose-50/40 border-rose-300 ring-1 ring-rose-200' : ($isApproved ? 'bg-emerald-50/30 border-emerald-200/90' : 'bg-slate-50/80 border-slate-200/90') }} flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:shadow-sm">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-xl {{ $isRejected ? 'bg-rose-100 text-rose-600' : ($isApproved ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-600') }} flex items-center justify-center shrink-0 mt-0.5">
                                        @if($isApproved)
                                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @elseif($isRejected)
                                            <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        @elseif($doc->isPdf())
                                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        @elseif($doc->isImage())
                                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        @else
                                            <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        {{-- Document Name + Status Badges --}}
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="font-bold text-slate-900 text-sm">
                                                {{ $doc->document_name ?: $doc->title }}
                                            </p>

                                            {{-- Status Lolos / Tidaknya Dokumen --}}
                                            @if($isApproved)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    Lolos / Memenuhi Syarat
                                                </span>
                                            @elseif($isRejected)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                                    <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    Ditolak / Perlu Perbaikan
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                                    <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    Menunggu Verifikasi Notaris
                                                </span>
                                            @endif
                                        </div>

                                        {{-- File Meta Details --}}
                                        <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono text-slate-600 bg-white px-1.5 py-0.5 rounded border border-slate-200">{{ $doc->original_filename ?: $doc->file_name }}</span>
                                            <span>•</span>
                                            <span>{{ number_format(($doc->file_size ?? 0) / 1024, 0) }} KB</span>
                                            <span>•</span>
                                            <span class="text-slate-400">Diunggah: {{ $doc->updated_at->format('d M Y, H:i') }} WIB</span>
                                        </p>

                                        {{-- Verification Status Messages & Revision Notes --}}
                                        @if($isRejected)
                                            <div class="mt-2 p-2.5 rounded-xl bg-rose-100/80 border border-rose-300 text-xs text-rose-900 flex items-start gap-2">
                                                <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                <div>
                                                    <p class="font-bold text-rose-900">Perhatian: Berkas ini ditolak / memerlukan perbaikan</p>
                                                    <p class="text-[11px] text-rose-800 mt-0.5">
                                                        <span class="font-semibold">Catatan dari Notaris:</span> {{ $doc->notes ?: 'Dokumen tidak terbaca jelas atau belum sesuai persyaratan. Silakan klik tombol Ganti Berkas untuk mengunggah berkas pengganti.' }}
                                                    </p>
                                                </div>
                                            </div>
                                        @elseif($isApproved)
                                            <div class="mt-1 flex items-center gap-1.5 text-[11px] text-emerald-700 font-medium">
                                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>Dokumen telah diperiksa dan dinyatakan <strong>Lolos verifikasi</strong> oleh kantor Notaris.</span>
                                            </div>
                                        @else
                                            @if(!empty($doc->notes))
                                                <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200/80 px-2 py-1 rounded-lg mt-1.5 inline-block">
                                                    <strong>Catatan:</strong> {{ $doc->notes }}
                                                </p>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                {{-- Action Buttons: View, Download, Replace/Edit --}}
                                <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                    {{-- Preview / View inline --}}
                                    <a href="{{ route('customer.legalitas.documents.view', $doc->id) }}"
                                       target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-semibold text-xs transition flex items-center gap-1 shadow-sm"
                                       title="Lihat Pratinjau Dokumen">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat</span>
                                    </a>

                                    {{-- Unduh --}}
                                    <a href="{{ route('customer.legalitas.documents.download', $doc->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-xs transition flex items-center gap-1 shadow-sm"
                                       title="Unduh Berkas">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh</span>
                                    </a>

                                    {{-- Edit / Ganti Berkas (Highlighted if rejected) --}}
                                    <button type="button"
                                            @click="openEditModal({{ $doc->id }}, '{{ addslashes($doc->document_name ?: $doc->title) }}', '{{ addslashes($doc->original_filename ?: $doc->file_name) }}')"
                                            class="{{ $isRejected ? 'px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold' : 'px-2.5 py-1.5 rounded-lg bg-orange-50 border border-orange-200 text-orange-700 hover:bg-orange-500 hover:text-white font-bold' }} text-xs transition flex items-center gap-1 shadow-sm"
                                            title="Ganti atau Unggah Ulang Berkas">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>{{ $isRejected ? 'Unggah Perbaikan' : 'Ganti Berkas' }}</span>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center">
                                <p class="text-xs text-slate-500 italic">Tidak ada dokumen prasyarat yang terunggah.</p>
                                <button type="button"
                                        @click="openUploadModal()"
                                        class="mt-2 text-xs font-bold text-orange-600 hover:underline">
                                    + Unggah Dokumen Sekarang
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Dokumen Hasil / Output dari Notaris (SK Kemenkumham, Akta, dll) --}}
                <div class="border-t border-slate-100 pt-5">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Dokumen Resmi Terbit dari Kantor Notaris ({{ $outputDocs->count() }})
                        </h4>
                    </div>

                    @if($outputDocs->isEmpty())
                        <div class="p-5 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center">
                            <svg class="w-8 h-8 text-slate-300 mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <p class="text-xs font-bold text-slate-700">Dokumen Resmi Belum Diterbitkan</p>
                            <p class="text-[11px] text-slate-400 mt-0.5 max-w-md mx-auto">
                                Berkas resmi (Akta Notaris, SK Kemenkumham, NIB OSS) akan otomatis tampil dan dapat diunduh langsung di sini setelah selesai disahkan oleh rekanan notaris.
                            </p>
                        </div>
                    @else
                        <div class="space-y-2.5">
                            @foreach($outputDocs as $doc)
                                <div class="flex items-center justify-between p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 text-xs">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-900 text-sm">{{ $doc->document_name ?: $doc->title }}</p>
                                            <p class="text-[11px] text-slate-500 font-mono">{{ $doc->original_filename ?: $doc->file_name }} • {{ number_format(($doc->file_size ?? 0) / 1024, 0) }} KB • Terbit {{ $doc->created_at->format('d M Y') }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('customer.legalitas.documents.view', $doc->id) }}"
                                           target="_blank"
                                           class="px-3 py-2 rounded-xl bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50 font-bold text-xs transition shrink-0 active:scale-95 flex items-center gap-1.5 shadow-sm">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat</span>
                                        </a>
                                        <a href="{{ route('customer.legalitas.documents.download', $doc->id) }}"
                                           class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shrink-0 active:scale-95 flex items-center gap-1.5 shadow-sm">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            <span>Unduh Berkas</span>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

        </div>

    </div>

    {{-- ==================================================== --}}
    {{-- MODAL 1: GANTI / PERBARUI DOKUMEN PRASYARAT          --}}
    {{-- ==================================================== --}}
    <div x-show="showEditModal"
         x-cloak
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="closeEditModal()">
        
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100"
             @click.away="closeEditModal()">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm font-heading">Perbarui / Unggah Ulang Berkas</h3>
                        <p class="text-[11px] text-slate-400">Ganti berkas prasyarat jika ditolak atau diminta perbaikan</p>
                    </div>
                </div>
                <button type="button" @click="closeEditModal()" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form :action="'{{ url('/customer/legalitas/' . $req->id . '/documents') }}/' + editingDocId + '/replace'"
                  method="POST"
                  enctype="multipart/form-data"
                  class="mt-4 space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Dokumen yang Diperbarui:</label>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-800">
                        <p class="font-bold text-sm text-slate-900" x-text="editingDocName"></p>
                        <p class="text-[11px] text-slate-400 font-mono mt-0.5">Berkas saat ini: <span x-text="editingDocFileName"></span></p>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Berkas Baru <span class="text-red-500">*</span></label>
                    <input type="file"
                           name="document_file"
                           required
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.zip"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 border border-slate-200 rounded-xl p-2 bg-slate-50/50">
                    <p class="text-[10px] text-slate-400 mt-1">Format didukung: PDF, JPG, PNG, DOCX, ZIP (Maks. 10 MB)</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keterangan Perbaikan (Opsional):</label>
                    <textarea name="notes"
                              rows="2"
                              placeholder="Contoh: Sudah diunggah scan KTP asli dengan tulisan yang lebih jelas..."
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-orange-500 text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button"
                            @click="closeEditModal()"
                            class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold shadow-md shadow-orange-500/20 active:scale-95 transition">
                        Unggah & Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================================================== --}}
    {{-- MODAL 2: UNGGAH DOKUMEN TAMBAHAN / SUSULAN           --}}
    {{-- ==================================================== --}}
    <div x-show="showUploadModal"
         x-cloak
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="closeUploadModal()">
        
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100"
             @click.away="closeUploadModal()">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm font-heading">Unggah Dokumen Tambahan / Susulan</h3>
                        <p class="text-[11px] text-slate-400">Tambahkan berkas pendukung baru yang diminta rekanan notaris</p>
                    </div>
                </div>
                <button type="button" @click="closeUploadModal()" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('customer.legalitas.documents.upload', $req->id) }}"
                  method="POST"
                  enctype="multipart/form-data"
                  class="mt-4 space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama / Jenis Dokumen <span class="text-red-500">*</span></label>
                    <input type="text"
                           name="document_name"
                           required
                           placeholder="Contoh: Surat Kuasa Direktur / Bukti Domisili Tambahan"
                           class="w-full px-3 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:border-orange-500 text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Berkas Dokumen <span class="text-red-500">*</span></label>
                    <input type="file"
                           name="document_file"
                           required
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.zip"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-200 rounded-xl p-2 bg-slate-50/50">
                    <p class="text-[10px] text-slate-400 mt-1">Format: PDF, JPG, PNG, DOCX, ZIP (Maks. 10 MB)</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Dokumen (Opsional):</label>
                    <textarea name="notes"
                              rows="2"
                              placeholder="Tuliskan keterangan mengenai dokumen ini..."
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-orange-500 text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button"
                            @click="closeUploadModal()"
                            class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md shadow-emerald-500/20 active:scale-95 transition">
                        Unggah Dokumen
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
function notarisTrackingApp() {
    return {
        payingId: null,
        showEditModal: false,
        editingDocId: null,
        editingDocName: '',
        editingDocFileName: '',

        openEditModal(docId, docName, docFileName) {
            this.editingDocId = docId;
            this.editingDocName = docName;
            this.editingDocFileName = docFileName;
            this.showEditModal = true;
        },
        closeEditModal() {
            this.showEditModal = false;
            this.editingDocId = null;
            this.editingDocName = '';
            this.editingDocFileName = '';
        },

        showUploadModal: false,
        openUploadModal() {
            this.showUploadModal = true;
        },
        closeUploadModal() {
            this.showUploadModal = false;
        },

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
                        // Simulasi otomatis jika server key belum ada di env lokal
                        window.location.href = '{{ route("customer.legalitas.show", $req->id) }}?payment=success&order_id=' + data.order_number;
                        return;
                    }

                    window.snap.pay(data.snap_token, {
                        onSuccess: function(result) {
                            window.location.href = '{{ route("customer.legalitas.show", $req->id) }}?payment=success&order_id=' + data.order_number;
                        },
                        onPending: function(result) {
                            window.location.href = '{{ route("customer.legalitas.show", $req->id) }}?payment=pending&order_id=' + data.order_number;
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
    };
}
window.notarisTrackingApp = notarisTrackingApp;
document.addEventListener('alpine:init', () => {
    Alpine.data('notarisTrackingApp', notarisTrackingApp);
});
</script>
@endpush
@endsection
