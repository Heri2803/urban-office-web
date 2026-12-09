@extends('layouts.notarispanel')

@section('title', 'Pencairan Komisi & Bagi Hasil')
@section('page-title', 'Pencairan Komisi & Saldo')
@section('page-subtitle', 'Kelola permohonan penarikan dana bagi hasil layanan legalitas ke rekening bank kantor notaris Anda')

@section('content')
<div class="space-y-4" x-data="{
    withdrawModalOpen: false,
    withdrawAmount: '{{ $availableBalance >= 100000 ? $availableBalance : 100000 }}',
    detailModalOpen: false,
    selectedPayout: null,
    copiedAccount: false,
    formatRupiah(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number || 0);
    }
}">

    {{-- ================================================================ --}}
    {{-- 1. TOP METRICS SUMMARY (3 COMPACT & MODERN STAT CARDS)          --}}
    {{-- ================================================================ --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        
        {{-- Card 1: Saldo Siap Dicairkan (Brand Hero Gradient Card - Sleek & Slim) --}}
        <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 text-white p-5 rounded-2xl shadow-md shadow-orange-500/15 relative overflow-hidden flex flex-col justify-between transition-all duration-200 hover:shadow-lg hover:shadow-orange-500/20">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm text-[10px] font-bold tracking-wider uppercase text-white border border-white/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                        <span>Saldo Siap Dicairkan</span>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-white/15 backdrop-blur-sm border border-white/20 flex items-center justify-center text-white shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>

                <div class="mt-2.5">
                    <h3 class="text-xl sm:text-2xl font-bold font-heading text-white tracking-tight leading-none">
                        Rp {{ number_format($availableBalance, 0, ',', '.') }}
                    </h3>
                    <p class="text-[10px] text-orange-100/90 mt-1 flex items-center gap-1 font-medium">
                        <svg class="w-3 h-3 text-orange-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Bebas ditarik kapan saja (Min. Rp 100rb)</span>
                    </p>
                </div>
            </div>

            <div class="mt-3.5 pt-2.5 border-t border-white/20 flex items-center justify-between gap-2">
                <div class="inline-flex items-center gap-1 text-[10px] font-semibold text-white/95 bg-black/15 px-2.5 py-1 rounded-lg border border-white/10">
                    <svg class="w-3 h-3 text-orange-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    <span class="truncate max-w-[110px] sm:max-w-[130px]">{{ $profile->bank_name ?: 'Bank belum diisi' }}</span>
                </div>

                @if($availableBalance >= 100000)
                    <button @click="withdrawModalOpen = true"
                            type="button"
                            class="h-7 px-3 rounded-lg bg-white text-orange-600 hover:bg-orange-50 font-bold text-[11px] transition-all duration-150 shadow-sm active:scale-95 inline-flex items-center gap-1 group shrink-0">
                        <span>Ajukan Penarikan</span>
                        <svg class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                @else
                    <button disabled type="button" class="h-7 px-2.5 rounded-lg bg-white/20 text-white/75 font-semibold text-[10px] cursor-not-allowed inline-flex items-center gap-1 shrink-0">
                        <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Saldo Belum Cukup</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Card 2: Dalam Proses Transfer (Amber Pending Card - Sleek & Slim) --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-slate-300 transition-all duration-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-heading">Dalam Proses Transfer</p>
                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>

                <div class="mt-2.5">
                    <h3 class="text-xl sm:text-2xl font-bold font-heading text-slate-900 tracking-tight leading-none">
                        Rp {{ number_format($pendingPayouts, 0, ',', '.') }}
                    </h3>
                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-semibold mt-1">
                        <svg class="w-3 h-3 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Menunggu review & approval Finance</span>
                    </div>
                </div>
            </div>

            <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center gap-1.5 text-[10px] text-slate-400 font-medium">
                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                <span>Estimasi transfer: 1-2 hari kerja</span>
            </div>
        </div>

        {{-- Card 3: Total Berhasil Ditransfer (Emerald Success Card - Sleek & Slim) --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-slate-300 transition-all duration-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-heading">Total Berhasil Ditransfer</p>
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>

                <div class="mt-2.5">
                    <h3 class="text-xl sm:text-2xl font-bold font-heading text-slate-900 tracking-tight leading-none">
                        Rp {{ number_format($paidPayouts, 0, ',', '.') }}
                    </h3>
                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-semibold mt-1">
                        <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Dana terkirim ke rekening</span>
                    </div>
                </div>
            </div>

            <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center gap-1.5 text-[10px] text-slate-400 font-medium">
                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span>Akumulasi seluruh riwayat transfer lunas</span>
            </div>
        </div>

    </div>

    {{-- ================================================================ --}}
    {{-- 2. REKENING TUJUAN PENCAIRAN RESMI (CLEAN & COMPACT CARD)       --}}
    {{-- ================================================================ --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 border border-orange-200/80 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
            </div>

            <div class="space-y-0.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-heading">Rekening Tujuan Pencairan Resmi</span>
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                        <svg class="w-2.5 h-2.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Terverifikasi Sistem</span>
                    </span>
                </div>

                <div class="flex items-center gap-2 flex-wrap pt-0.5">
                    <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-extrabold text-[10px] tracking-wide uppercase">
                        {{ $profile->bank_name ?: 'BANK' }}
                    </span>
                    <span class="font-mono text-xs sm:text-sm font-bold text-slate-800 tracking-wider">
                        {{ $profile->bank_account_number ?: 'Belum diatur' }}
                    </span>

                    @if($profile->bank_account_number)
                        <button @click="navigator.clipboard.writeText('{{ $profile->bank_account_number }}'); copiedAccount = true; setTimeout(() => copiedAccount = false, 2000)"
                                type="button"
                                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold text-slate-600 hover:text-orange-600 bg-slate-100 hover:bg-orange-50 transition border border-slate-200/70">
                            <svg x-show="!copiedAccount" class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <svg x-show="copiedAccount" class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <span x-text="copiedAccount ? 'Tersalin' : 'Salin'"></span>
                        </button>
                    @endif

                    <span class="text-[11px] text-slate-500">
                        a.n. <strong class="text-slate-800 font-semibold">{{ $profile->bank_account_holder ?: '-' }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100 shrink-0">
            <a href="{{ route('notarispanel.settings.index') }}"
               class="h-8 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-orange-50 hover:border-orange-200 text-slate-700 hover:text-orange-600 font-bold text-xs transition inline-flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-orange-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                <span>Ubah Rekening Bank</span>
                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </div>

    {{-- ================================================================ --}}
    {{-- 3. RIWAYAT PENGAJUAN PENCAIRAN (TABLE COMPACT & MODERN)        --}}
    {{-- ================================================================ --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        {{-- Card Header --}}
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-900 font-heading">Riwayat Pengajuan Pencairan</h3>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                        {{ $payouts->total() }} Transaksi
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Daftar transaksi permohonan transfer komisi bagi hasil ke rekening kantor</p>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/60 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Update Realtime
                </span>
            </div>
        </div>

        @if($payouts->isEmpty())
            <div class="p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 mx-auto flex items-center justify-center mb-2.5 border border-orange-100 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h4 class="text-sm font-bold text-slate-800 font-heading">Belum Ada Riwayat Pencairan</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    Saat Anda mengajukan penarikan komisi dari saldo yang tersedia, riwayat dan status transfer akan dicatat di sini.
                </p>
                @if($availableBalance >= 100000)
                    <button @click="withdrawModalOpen = true"
                            type="button"
                            class="mt-3 h-8 px-3.5 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition shadow-xs active:scale-95 inline-flex items-center gap-1">
                        <span>Ajukan Penarikan Sekarang</span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                @endif
            </div>
        @else
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600 border-collapse table-fixed min-w-[850px]">
                    <colgroup>
                        <col style="width: 20%;">
                        <col style="width: 15%;">
                        <col style="width: 18%;">
                        <col style="width: 21%;">
                        <col style="width: 13%;">
                        <col style="width: 13%;">
                    </colgroup>
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-3.5 py-3 whitespace-nowrap">No. Pengajuan</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Waktu</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Nominal</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Rekening Tujuan</th>
                            <th class="px-3.5 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-3.5 py-3 text-center whitespace-nowrap">Catatan / Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($payouts as $payout)
                            @php
                                $bankName = $payout->bank_name ?: ($profile->bank_name ?: 'BCA');
                                $bankNumber = $payout->bank_account_number ?: ($profile->bank_account_number ?: '-');
                                $bankHolder = $payout->bank_account_holder ?: ($profile->bank_account_holder ?: '-');
                                $proofPath = $payout->transfer_proof ?: $payout->payment_proof_path;

                                $badge = match($payout->status) {
                                    'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                    'approved' => 'bg-blue-50 text-blue-700 border-blue-200/80',
                                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200/80',
                                    default => 'bg-amber-50 text-amber-700 border-amber-200/80',
                                };
                                $label = match($payout->status) {
                                    'paid' => 'Lunas',
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Ditolak',
                                    default => 'Review',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors duration-150">
                                {{-- Column 1: No. Pengajuan --}}
                                <td class="px-3.5 py-3 align-middle">
                                    <span class="font-mono font-bold text-slate-900 text-xs block truncate" title="{{ $payout->payout_number }}">
                                        {{ $payout->payout_number }}
                                    </span>
                                    @if($payout->payout_date)
                                        <div class="text-[10px] text-emerald-600 font-semibold mt-0.5 flex items-center gap-1">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Transfer: {{ $payout->payout_date->format('d M Y') }}</span>
                                        </div>
                                    @endif
                                </td>

                                {{-- Column 2: Waktu --}}
                                <td class="px-3.5 py-3 align-middle whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-700">{{ $payout->created_at->format('d M Y') }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $payout->created_at->format('H:i') }} WIB</div>
                                </td>

                                {{-- Column 3: Nominal --}}
                                <td class="px-3.5 py-3 align-middle whitespace-nowrap">
                                    <span class="font-mono font-bold text-slate-900 text-xs">
                                        Rp {{ number_format($payout->amount, 0, ',', '.') }}
                                    </span>
                                </td>

                                {{-- Column 4: Rekening Tujuan --}}
                                <td class="px-3.5 py-3 align-middle">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.2 rounded bg-slate-800 text-white font-extrabold text-[10px] uppercase tracking-wider">
                                            {{ $bankName }}
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-800 truncate">
                                            {{ $bankNumber }}
                                        </span>
                                    </div>
                                    <div class="text-[10px] text-slate-500 truncate mt-0.5">
                                        a.n. <span class="text-slate-700 font-medium">{{ $bankHolder }}</span>
                                    </div>
                                </td>

                                {{-- Column 5: Status --}}
                                <td class="px-3.5 py-3 align-middle text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border whitespace-nowrap {{ $badge }}">
                                        @if($payout->status === 'paid')
                                            <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        @elseif($payout->status === 'approved')
                                            <svg class="w-3 h-3 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        @elseif($payout->status === 'rejected')
                                            <svg class="w-3 h-3 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        @else
                                            <svg class="w-3 h-3 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        @endif
                                        <span>{{ $label }}</span>
                                    </span>
                                </td>

                                {{-- Column 6: Catatan / Bukti & Detail Action --}}
                                <td class="px-3.5 py-3 align-middle text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1">
                                        @if($proofPath)
                                            <a href="{{ asset('storage/' . $proofPath) }}"
                                               target="_blank"
                                               class="h-6 px-2 rounded-lg bg-orange-50 hover:bg-orange-500 text-orange-600 hover:text-white border border-orange-200 text-[10px] font-bold transition inline-flex items-center gap-1"
                                               title="Buka Bukti Transfer">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <span>Slip</span>
                                            </a>
                                        @endif

                                        <button @click="selectedPayout = {
                                                    payout_number: '{{ $payout->payout_number }}',
                                                    created_at: '{{ $payout->created_at->format('d M Y, H:i') }} WIB',
                                                    payout_date: '{{ $payout->payout_date ? $payout->payout_date->format('d M Y, H:i') . ' WIB' : '-' }}',
                                                    amount: 'Rp {{ number_format($payout->amount, 0, ',', '.') }}',
                                                    status: '{{ $payout->status }}',
                                                    status_label: '{{ $label }}',
                                                    status_badge: '{{ $badge }}',
                                                    bank_name: '{{ $bankName }}',
                                                    bank_account_number: '{{ $bankNumber }}',
                                                    bank_account_holder: '{{ $bankHolder }}',
                                                    notes: '{{ addslashes($payout->rejection_reason ?: ($payout->notes ?? 'Tidak ada catatan khusus')) }}',
                                                    proof_url: '{{ $proofPath ? asset('storage/' . $proofPath) : '' }}'
                                                }; detailModalOpen = true"
                                                type="button"
                                                class="h-6 px-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[10px] transition inline-flex items-center gap-0.5">
                                            <span>Detail</span>
                                            <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination Links --}}
            @if($payouts->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs bg-slate-50/50">
                    {{ $payouts->withQueryString()->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- ================================================================ --}}
    {{-- 4. MODAL AJUKAN PENARIKAN DANA (COMPACT & MODERN)               --}}
    {{-- ================================================================ --}}
    <template x-teleport="body">
        <div x-show="withdrawModalOpen"
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="withdrawModalOpen = false">
            
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden"
                 @click.away="withdrawModalOpen = false"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">
                
                {{-- Modal Header --}}
                <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-orange-500/20 text-orange-400 border border-orange-500/30 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold font-heading text-white">Ajukan Pencairan Saldo Komisi</h4>
                            <p class="text-[10px] text-slate-400 mt-0.2">Saldo tersedia: <strong class="text-emerald-400 font-mono">Rp {{ number_format($availableBalance, 0, ',', '.') }}</strong></p>
                        </div>
                    </div>
                    <button @click="withdrawModalOpen = false"
                            type="button"
                            class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-slate-400 hover:text-white flex items-center justify-center transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Form Body --}}
                <form method="POST" action="{{ route('notarispanel.payouts.store') }}" class="p-5 space-y-3.5">
                    @csrf
                    
                    {{-- Input Nominal --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-slate-700">
                                Nominal Penarikan: <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10px] font-semibold text-slate-400">Min. Rp 100.000</span>
                        </div>

                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none font-bold text-slate-400 text-xs font-mono">
                                Rp
                            </span>
                            <input type="number"
                                   name="amount"
                                   x-model="withdrawAmount"
                                   required
                                   min="100000"
                                   max="{{ $availableBalance }}"
                                   step="1000"
                                   placeholder="Contoh: 250000"
                                   class="w-full text-xs font-mono font-bold rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 h-9 pl-9 pr-3 text-slate-800 transition">
                        </div>

                        {{-- Realtime Formatted Preview --}}
                        <div class="mt-1 flex items-center justify-between text-[10px]">
                            <span class="text-slate-400">Terbaca:</span>
                            <span class="font-mono font-bold text-orange-600" x-text="formatRupiah(withdrawAmount)"></span>
                        </div>
                        
                        {{-- Quick Fill Percentage Buttons --}}
                        <div class="grid grid-cols-4 gap-1.5 mt-2">
                            <button type="button"
                                    @click="withdrawAmount = Math.max(100000, Math.floor({{ $availableBalance }} * 0.25))"
                                    class="h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold transition active:scale-95">
                                25%
                            </button>
                            <button type="button"
                                    @click="withdrawAmount = Math.max(100000, Math.floor({{ $availableBalance }} * 0.50))"
                                    class="h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold transition active:scale-95">
                                50%
                            </button>
                            <button type="button"
                                    @click="withdrawAmount = Math.max(100000, Math.floor({{ $availableBalance }} * 0.75))"
                                    class="h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold transition active:scale-95">
                                75%
                            </button>
                            <button type="button"
                                    @click="withdrawAmount = {{ $availableBalance }}"
                                    class="h-6 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 text-[10px] font-bold border border-orange-200 transition active:scale-95">
                                100% (Maks)
                            </button>
                        </div>
                    </div>

                    {{-- Rekening Konfirmasi Card --}}
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-0.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-heading">Rekening Tujuan Transfer:</span>
                            <span class="text-[9px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Terdaftar</span>
                        </div>
                        <div class="flex items-center gap-1.5 pt-0.5">
                            <span class="px-1.5 py-0.2 rounded bg-slate-900 text-white font-bold text-[9px] uppercase tracking-wider">{{ $profile->bank_name ?: 'BANK' }}</span>
                            <span class="text-xs font-mono font-bold text-slate-800">{{ $profile->bank_account_number ?: '-' }}</span>
                        </div>
                        <p class="text-[10px] text-slate-500">Atas Nama: <strong class="text-slate-700 font-semibold">{{ $profile->bank_account_holder ?: '-' }}</strong></p>
                    </div>

                    {{-- Catatan Tambahan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional):</label>
                        <input type="text"
                               name="notes"
                               placeholder="Contoh: Pencairan komisi legalitas batch bulan ini"
                               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 h-8 px-3 text-slate-800 transition">
                    </div>

                    {{-- Notice Security --}}
                    <div class="flex items-start gap-1.5 p-2.5 rounded-xl bg-amber-50/60 border border-amber-200/60 text-[10px] text-amber-800">
                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Dana akan divalidasi dan ditransfer oleh Finance dalam 1-2 hari kerja ke rekening resmi Anda.</span>
                    </div>

                    {{-- Modal Actions --}}
                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button @click="withdrawModalOpen = false"
                                type="button"
                                class="h-8 px-3 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="h-8 px-4 rounded-lg bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 inline-flex items-center gap-1">
                            <span>Konfirmasi Penarikan</span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </template>

    {{-- ================================================================ --}}
    {{-- 5. MODAL DETAIL PENCAIRAN (RECEIPT & SLIP PREVIEW)             --}}
    {{-- ================================================================ --}}
    <template x-teleport="body">
        <div x-show="detailModalOpen"
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="detailModalOpen = false">
            
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden"
                 @click.away="detailModalOpen = false"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">
                
                {{-- Modal Header --}}
                <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                    <div>
                        <h4 class="text-xs font-bold font-heading text-white">Detail Transaksi Pencairan</h4>
                        <p class="text-[10px] font-mono text-slate-400 mt-0.5" x-text="selectedPayout?.payout_number"></p>
                    </div>
                    <button @click="detailModalOpen = false"
                            type="button"
                            class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-slate-400 hover:text-white flex items-center justify-center transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-5 space-y-3.5">
                    {{-- Status Badge & Amount Display --}}
                    <div class="text-center p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border mb-1.5"
                              :class="selectedPayout?.status_badge">
                            <span x-text="selectedPayout?.status_label"></span>
                        </span>
                        <div class="text-2xl font-extrabold font-heading text-slate-900" x-text="selectedPayout?.amount"></div>
                        <p class="text-[10px] text-slate-400 mt-0.5">Diajukan pada <span x-text="selectedPayout?.created_at"></span></p>
                    </div>

                    {{-- Breakdown Items --}}
                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-400">Rekening Tujuan:</span>
                            <span class="font-bold text-slate-800 text-right">
                                <span class="px-1.5 py-0.2 rounded bg-slate-800 text-white text-[9px] uppercase font-bold" x-text="selectedPayout?.bank_name"></span>
                                <span class="font-mono text-slate-800 text-xs" x-text="selectedPayout?.bank_account_number"></span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-400">Atas Nama:</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPayout?.bank_account_holder"></span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-400">Tanggal Transfer:</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPayout?.payout_date"></span>
                        </div>
                        <div class="py-1">
                            <span class="text-slate-400 block mb-1">Catatan Transaksi:</span>
                            <p class="p-2.5 rounded-xl bg-slate-50 text-slate-700 text-xs leading-relaxed border border-slate-200/60" x-text="selectedPayout?.notes"></p>
                        </div>
                    </div>

                    {{-- Slip Transfer Attachment Preview --}}
                    <template x-if="selectedPayout?.proof_url">
                        <div class="pt-1">
                            <span class="text-xs font-bold text-slate-700 block mb-1">Bukti Transfer Resmi:</span>
                            <a :href="selectedPayout.proof_url"
                               target="_blank"
                               class="flex items-center justify-between p-2.5 rounded-xl bg-orange-50 border border-orange-200 text-orange-700 hover:bg-orange-100 transition">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="text-xs font-bold">Buka Slip Bukti Transfer</span>
                                </div>
                                <svg class="w-3.5 h-3.5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                        </div>
                    </template>

                    <div class="pt-2 border-t border-slate-100 flex justify-end">
                        <button @click="detailModalOpen = false"
                                type="button"
                                class="h-8 px-3.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            Tutup
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </template>

</div>
@endsection
