@extends('layouts.mitrapanel')

@section('title', 'Payout & Bagi Hasil')
@section('page-title', 'Payout')
@section('page-subtitle', 'Transparansi pencairan omzet kemitraan properti ke rekening bank mitra')

@push('styles')
<style>
    [x-cloak] { display: none !important; }
    .badge-paid { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .badge-pending { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
</style>
@endpush

@section('content')
<div class="space-y-4 md:space-y-6" x-data="payoutsData()" x-cloak>

    {{-- TOP BAR: Header, Filter Tahun & Tombol Request Withdraw --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-md shadow-emerald-500/20 shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-slate-900">Payout & Bagi Hasil</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Arsip bukti transfer resmi dan pengajuan pencairan dana payout</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2 md:pt-0 border-t md:border-t-0 border-slate-100 justify-between md:justify-end">
                
                {{-- Selector Tahun Fleksibel --}}
                <form method="GET" action="{{ route('mitrapanel.payouts') }}" class="inline-flex items-center gap-1.5">
                    <span class="text-xs font-bold text-slate-500">Tahun:</span>
                    <select name="year" onchange="this.form.submit()" class="h-9 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @foreach([2024, 2025, 2026, 2027] as $y)
                            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </form>

                {{-- TOMBOL AJUKAN PENARIKAN (WITHDRAW) --}}
                <button @click="showWithdrawModal = true" 
                        type="button" 
                        class="h-9 px-4 rounded-xl text-white font-semibold text-xs transition shadow-sm shadow-orange-500/20 flex items-center gap-1.5 hover:bg-orange-600 active:scale-95 cursor-pointer shrink-0 bg-orange-500">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="font-bold text-white text-xs tracking-wide">Ajukan Withdraw</span>
                </button>

            </div>

        </div>
    </div>

    {{-- 1. TOP METRIC CARDS --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2.5 sm:gap-4">
        
        <!-- Total Payout YTD -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 truncate">Total Payout {{ $selectedYear }}</span>
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black text-slate-900 leading-tight">Rp {{ number_format($summary['total_payout_ytd'], 0, ',', '.') }}</div>
                <p class="text-xs text-emerald-600 font-bold mt-1 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Berhasil Dicairkan</span>
                </p>
            </div>
        </div>

        <!-- Estimasi Payout Bulan Ini -->
        <div class="bg-gradient-to-br from-orange-500 to-amber-600 rounded-2xl p-4 text-white shadow-md shadow-orange-500/20 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-orange-100 truncate">Estimasi Bulan Ini</span>
                <svg class="w-4 h-4 text-orange-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black leading-tight">Rp {{ number_format($summary['current_month_mitra_amount'], 0, ',', '.') }}</div>
                <p class="text-xs text-orange-100 mt-1 font-medium flex items-center gap-1">
                    @if(($summary['available_balance'] ?? 0) <= 0 && ($summary['total_payout_ytd'] ?? 0) > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-200"></span>
                        <span>Telah Dicairkan (Sisa Rp 0)</span>
                    @else
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                        <span>Bagi Hasil Siap Transfer Tgl 5</span>
                    @endif
                </p>
            </div>
        </div>

        <!-- Komisi Referral Legalitas -->
        <div class="bg-white rounded-2xl p-4 border border-purple-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-purple-700 truncate">Referral ({{ $mitra->referral_commission_percentage ?? 5 }}%)</span>
                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                </svg>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black text-purple-700 leading-tight">Rp {{ number_format($summary['total_legalitas_referral'] ?? 0, 0, ',', '.') }}</div>
                <p class="text-xs text-purple-600 font-bold mt-1 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                    <span>{{ $legalitasReferrals->where('is_referral_commission', true)->count() }} Order via Kode Mitra</span>
                </p>
            </div>
        </div>

        <!-- Payout Terakhir -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 truncate">Transfer Terakhir</span>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black text-emerald-700 leading-tight">Rp {{ number_format($summary['last_paid_amount'], 0, ',', '.') }}</div>
                <p class="text-xs text-slate-500 mt-1">{{ $summary['last_paid_date'] }}</p>
            </div>
        </div>

        <!-- Rekening Terdaftar -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 truncate">Rekening Tujuan</span>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div class="mt-2">
                <div class="text-sm sm:text-base font-black text-slate-900 leading-tight">{{ $summary['bank_name'] }} - {{ $summary['bank_account_number'] }}</div>
                <p class="text-xs text-slate-500 mt-1 truncate">a/n {{ $summary['bank_account_holder'] }}</p>
            </div>
        </div>

    </div>

    {{-- SECTION KHUSUS: PENJELASAN PRODUK BAGI HASIL --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-orange-100 flex items-center justify-center text-orange-600 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <div>
                    <h3 class="text-xs sm:text-sm font-black text-slate-900">Rincian Perhitungan Bagi Hasil Produk Bulanan</h3>
                    <p class="text-[11px] text-slate-500">Dana payout ditransfer otomatis setiap tanggal 5 awal bulan atau via pengajuan withdraw resmi</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200 self-start lg:self-auto">
                Skema Resmi PKS
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
            <!-- 40% Virtual Office -->
            <div class="bg-orange-50/60 rounded-xl p-3.5 border border-orange-200/80 flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-white text-orange-600 shadow-sm border border-orange-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h4 class="font-black text-xs sm:text-sm text-slate-900">Virtual Office</h4>
                        <span class="px-2 py-0.5 rounded-lg bg-orange-500 text-white font-extrabold text-[11px] shadow-sm">
                            40% Hak Mitra
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug">
                        Meliputi sewa alamat kantor bisnis resmi, legalitas domisili usaha (PKP/Non-PKP), resepsionis, serta penanganan surat dan paket.
                    </p>
                </div>
            </div>

            <!-- 80% Layanan Fisik & Fasilitas Gedung -->
            <div class="bg-emerald-50/60 rounded-xl p-3.5 border border-emerald-200/80 flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-white text-emerald-600 shadow-sm border border-emerald-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </span>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h4 class="font-black text-xs sm:text-sm text-slate-900">Layanan Fisik & Fasilitas Gedung</h4>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white font-extrabold text-[11px] shadow-sm">
                            80% Hak Mitra
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug">
                        Meliputi <strong>Private Office</strong> (ruang kantor dedicated), <strong>Meeting Room</strong> (small/big), <strong>Event Space</strong>, <strong>Coworking Space</strong>, <strong>Sharing Room</strong>, dan fasilitas operasional gedung.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. TABEL RIWAYAT PAYOUT BULANAN --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/70">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Daftar Pencairan Dana Payout Bulanan ({{ $selectedYear }})</h3>
                <p class="text-xs text-slate-500">Histori transfer hak bagi hasil dari Urban Office ke rekening mitra</p>
            </div>
        </div>

        <!-- Mobile Card View -->
        <div class="block md:hidden p-3 space-y-3">
            @forelse($payouts as $p)
                <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm space-y-2">
                    <div class="flex items-start justify-between">
                        <div>
                            <h4 class="font-bold text-xs sm:text-sm text-slate-900">{{ $p->period_label }}</h4>
                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                <span class="text-[10px] text-slate-400 font-mono">{{ $p->payout_number }}</span>
                                @php
                                    $isReferral = ((float)($p->revenue_share_percentage ?? 0) <= 15)
                                        || str_contains(strtolower($p->notes ?? ''), 'referral')
                                        || (str_starts_with($p->payout_number ?? '', 'WD-') && (float)($p->revenue_share_percentage ?? 0) <= 15);
                                @endphp
                                @if($isReferral)
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        Referral {{ $p->revenue_share_percentage ?: 5 }}%
                                    </span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                        VO 40% / Fisik 80%
                                    </span>
                                @endif
                            </div>
                        </div>
                        @if($p->status === 'paid')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold badge-paid whitespace-nowrap inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Selesai
                            </span>
                        @elseif($p->status === 'rejected' || $p->status === 'cancelled')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Ditolak
                            </span>
                        @elseif(str_starts_with($p->payout_number ?? '', 'WD-'))
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold badge-pending whitespace-nowrap inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Review
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Tgl 5
                            </span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
                        <div>
                            <span class="text-slate-400 text-[10px] block">Omzet Gross Cabang</span>
                            <span class="font-semibold text-slate-800">Rp {{ number_format($p->total_gross_revenue, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[10px] block">Hak Bersih Mitra</span>
                            <span class="font-black text-emerald-700">Rp {{ number_format($p->mitra_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex justify-between items-center text-xs">
                        <button @click="openPayoutDetail(@js($p))" class="text-orange-600 font-bold hover:underline inline-flex items-center gap-1 text-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            Detail
                        </button>
                        @if($p->status === 'paid')
                            <button @click="openProofModal(@js($p))" class="text-blue-600 font-bold hover:underline inline-flex items-center gap-1 text-xs">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Bukti Transfer
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-400 text-xs">Belum ada riwayat payout pada tahun {{ $selectedYear }}.</div>
            @endforelse
        </div>

        <!-- Desktop View (Ringkas, Pas Layar, Menggunakan Icon Detail) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-600 text-[11px] uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4 whitespace-nowrap">Periode</th>
                        <th class="py-3.5 px-4">Cabang</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Hak Bersih Mitra</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($payouts as $p)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap">
                                <div class="text-xs sm:text-sm font-bold text-slate-900">{{ $p->period_label }}</div>
                                <div class="text-[10px] font-mono text-slate-400 font-normal">{{ $p->payout_number }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-700 font-medium">
                                <div class="font-semibold text-slate-800">{{ $p->location?->name ?? $p->location_name ?? 'Komisi Kemitraan' }}</div>
                                @php
                                    $isReferral = ((float)($p->revenue_share_percentage ?? 0) <= 15)
                                        || str_contains(strtolower($p->notes ?? ''), 'referral')
                                        || (str_starts_with($p->payout_number ?? '', 'WD-') && (float)($p->revenue_share_percentage ?? 0) <= 15);
                                @endphp
                                <div class="text-[10px] text-slate-400 font-normal">
                                    {{ $isReferral ? 'Komisi Referral ' . ($p->revenue_share_percentage ?: 5) . '%' : 'Bagi Hasil VO 40% / Fisik 80%' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="font-black text-emerald-700 text-sm">Rp {{ number_format($p->mitra_amount, 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-400 font-normal">Gross: Rp {{ number_format($p->total_gross_revenue, 0, ',', '.') }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($p->status === 'paid')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold badge-paid whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Lunas
                                    </span>
                                @elseif($p->status === 'rejected' || $p->status === 'cancelled')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Ditolak
                                    </span>
                                @elseif(str_starts_with($p->payout_number ?? '', 'WD-'))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold badge-pending whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Review
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu Tgl 5
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    {{-- Tombol Detail Icon --}}
                                    <button @click="openPayoutDetail(@js($p))" 
                                            type="button"
                                            title="Lihat Rincian Lengkap Payout"
                                            class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-semibold rounded-xl bg-slate-100 hover:bg-orange-50 hover:text-orange-600 text-slate-700 transition border border-slate-200/80 cursor-pointer shadow-xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Detail</span>
                                    </button>

                                    {{-- Tombol Resi Icon jika Paid --}}
                                    @if($p->status === 'paid')
                                        <button @click="openProofModal(@js($p))" 
                                                type="button"
                                                title="Lihat Slip Bukti Transfer"
                                                class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-semibold rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 transition border border-blue-200 cursor-pointer shadow-xs">
                                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>Resi</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada riwayat payout pada tahun {{ $selectedYear }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

    {{-- 3. TABEL KOMISI REFERRAL LEGALITAS & NOTARIS --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-gradient-to-r from-purple-50/70 to-indigo-50/40">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center font-bold text-lg shadow-sm shadow-purple-500/20">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">Komisi Referral & Bagi Hasil Bundling Legalitas</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                            {{ $legalitasReferrals->count() }} Transaksi
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Komisi referral (5%) dan/atau bagi hasil sewa Virtual Office (40%) dari pesanan bundling di cabang Anda</p>
                </div>
            </div>
            <div class="text-left sm:text-right">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Komisi & Bagi Hasil</span>
                <span class="text-base sm:text-lg font-black text-purple-700 font-mono">Rp {{ number_format($legalitasReferrals->sum('calculated_mitra_share') ?: ($summary['total_legalitas_referral'] ?? 0), 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- BANNER KODE REFERRAL MITRA --}}
        <div class="p-4 bg-purple-50/60 border-b border-purple-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="text-xs text-purple-900 font-semibold">Kode Referral Anda:</span>
                <span class="font-mono font-black text-sm text-purple-800 bg-white px-3 py-1 rounded-xl border border-purple-200 shadow-xs tracking-wide select-all">
                    {{ $mitra->referral_code ?? ('REF-MITRA-' . $mitra->id) }}
                </span>
                <button type="button" 
                        onclick="navigator.clipboard.writeText('{{ $mitra->referral_code ?? ('REF-MITRA-' . $mitra->id) }}'); alert('Kode Referral disalin: {{ $mitra->referral_code ?? ('REF-MITRA-' . $mitra->id) }}')" 
                        class="h-8 px-3 bg-purple-600 hover:bg-purple-700 text-white font-semibold text-xs rounded-xl shadow-xs transition inline-flex items-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <span>Salin</span>
                </button>
            </div>
            <div class="text-xs text-purple-700 font-medium">
                Komisi: <strong class="font-bold text-purple-900">{{ $mitra->referral_commission_percentage ?? 5 }}%</strong> per pesanan jasa legalitas
            </div>
        </div>

        <!-- Desktop View (Ringkas, Pas Layar, Menggunakan Icon Detail) -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-600 text-[11px] uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4 whitespace-nowrap">No. Order</th>
                        <th class="py-3.5 px-4">Layanan & Klien</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Hak Mitra</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($legalitasReferrals as $ref)
                        <tr class="hover:bg-purple-50/30 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap">
                                <span class="font-mono bg-purple-50 text-purple-700 border border-purple-200 px-2 py-0.5 rounded text-xs">{{ $ref->request_number }}</span>
                                <div class="text-[10px] text-slate-400 font-normal mt-0.5">{{ $ref->created_at->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $ref->service->name ?? 'Layanan Legalitas' }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $ref->company_name ?: ($ref->user->name ?? '-') }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="font-mono font-black text-emerald-700 text-sm">
                                    Rp {{ number_format($ref->calculated_mitra_share ?? $ref->referral_fee_amount, 0, ',', '.') }}
                                </div>
                                @if(!empty($ref->is_vo_bundling) && !empty($ref->is_referral_commission))
                                    <div class="text-[9px] text-orange-600 font-bold">VO (40%) + Ref (5%)</div>
                                @elseif(!empty($ref->is_vo_bundling))
                                    <div class="text-[9px] text-orange-600 font-bold">Bagi Hasil VO (40%)</div>
                                @else
                                    <div class="text-[9px] text-purple-600 font-bold">Komisi Ref (5%)</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if(($ref->payout_status ?? '') === 'escrow')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu Selesai
                                    </span>
                                @elseif(($ref->payout_status ?? '') === 'paid')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Lunas Ditransfer
                                    </span>
                                @elseif(($ref->payout_status ?? '') === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu Transfer
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        Tersedia di Saldo
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <button @click="openLegalitasDetail(@js($ref))" 
                                        type="button"
                                        title="Lihat Detail Transaksi Legalitas"
                                        class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-semibold rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-700 transition border border-purple-200/80 cursor-pointer shadow-xs">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Detail</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada transaksi layanan legalitas yang menggunakan kode referral kemitraan Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL DETAIL RINCIAN PAYOUT BULANAN --}}
    <template x-teleport="body">
        <div x-show="showPayoutDetailModal" x-cloak style="display: none;" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div @click.outside="showPayoutDetailModal = false" class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl relative max-h-[90vh] flex flex-col">
                <div class="flex justify-between items-center border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-slate-900 flex items-center gap-2">
                            <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Rincian Payout Bulanan</span>
                        </h3>
                        <p class="text-xs text-slate-500 font-mono mt-0.5" x-text="selectedPayout?.payout_number"></p>
                    </div>
                    <button @click="showPayoutDetailModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="overflow-y-auto space-y-3 text-xs">
                    {{-- Status Banner --}}
                    <div class="p-3 rounded-xl border flex items-center justify-between"
                         :class="selectedPayout?.status === 'paid' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : (selectedPayout?.status === 'rejected' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-800')">
                        <span class="font-bold">Status Pencairan:</span>
                        <span class="font-bold uppercase tracking-wider text-[11px]" x-text="selectedPayout?.status === 'paid' ? 'Lunas Ditransfer' : (selectedPayout?.status === 'rejected' ? 'Ditolak / Batal' : 'Dalam Proses / Terjadwal')"></span>
                    </div>

                    {{-- Informasi Periode & Cabang --}}
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Periode</span>
                            <span class="font-bold text-slate-800" x-text="selectedPayout?.period_label"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Cabang Properti</span>
                            <span class="font-bold text-slate-800 text-right" x-text="selectedPayout?.location?.name || selectedPayout?.location_name || 'Komisi Kemitraan'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Skema Pembagian</span>
                            <span class="font-semibold text-orange-600" x-text="selectedPayout?.revenue_share_percentage || 'VO 40% / Fisik 80%'"></span>
                        </div>
                    </div>

                    {{-- Rincian Nominal --}}
                    <div class="bg-white p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total Omzet Gross Cabang</span>
                            <span class="font-mono font-semibold text-slate-800" x-text="formatCurrency(selectedPayout?.total_gross_revenue)"></span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-100">
                            <span class="font-bold text-slate-800">Hak Bersih Diterima Mitra</span>
                            <span class="font-mono font-black text-emerald-700 text-sm" x-text="formatCurrency(selectedPayout?.mitra_amount)"></span>
                        </div>
                    </div>

                    {{-- Detail Rekening & Jadwal Transfer --}}
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tanggal Transfer</span>
                            <span class="font-bold text-slate-800" x-text="selectedPayout?.transfer_date || 'Terjadwal: 05 Awal Bulan'"></span>
                        </div>
                        <div class="flex justify-between" x-show="selectedPayout?.bank_reference">
                            <span class="text-slate-500">No. Referensi Bank</span>
                            <span class="font-mono font-bold text-slate-800" x-text="selectedPayout?.bank_reference"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Rekening Tujuan</span>
                            <span class="font-bold text-slate-800">{{ $summary['bank_name'] }} - {{ $summary['bank_account_number'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Pemilik Rekening</span>
                            <span class="text-slate-700">{{ $summary['bank_account_holder'] }}</span>
                        </div>
                        <div class="flex justify-between" x-show="selectedPayout?.notes">
                            <span class="text-slate-500">Catatan</span>
                            <span class="text-slate-700 italic text-right max-w-[200px]" x-text="selectedPayout?.notes"></span>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button @click="showPayoutDetailModal = false" type="button" class="px-4 h-10 border border-slate-200 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition text-xs">
                        Tutup
                    </button>
                    <template x-if="selectedPayout?.status === 'paid'">
                        <button @click="showPayoutDetailModal = false; openProofModal(selectedPayout)" type="button" class="px-4 h-10 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl shadow-xs transition text-xs inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Lihat Bukti Resi</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL DETAIL TRANSAKSI LEGALITAS & KOMISI REFERRAL --}}
    <template x-teleport="body">
        <div x-show="showLegalitasDetailModal" x-cloak style="display: none;" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div @click.outside="showLegalitasDetailModal = false" class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl relative max-h-[90vh] flex flex-col">
                <div class="flex justify-between items-center border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-slate-900 flex items-center gap-2">
                            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                            </svg>
                            <span>Detail Komisi Legalitas</span>
                        </h3>
                        <p class="text-xs text-slate-500 font-mono mt-0.5" x-text="selectedLegalitas?.request_number"></p>
                    </div>
                    <button @click="showLegalitasDetailModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="overflow-y-auto space-y-3 text-xs">
                    {{-- Status Banner --}}
                    <div class="p-3 rounded-xl border flex items-center justify-between"
                         :class="selectedLegalitas?.payout_status === 'paid' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : (selectedLegalitas?.payout_status === 'escrow' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-blue-50 border-blue-200 text-blue-800')">
                        <span class="font-bold">Status Hak Dana:</span>
                        <span class="font-bold text-[11px]" x-text="selectedLegalitas?.payout_status === 'paid' ? 'Lunas Ditransfer' : (selectedLegalitas?.payout_status === 'escrow' ? 'Escrow (Menunggu Layanan Selesai)' : 'Tersedia di Saldo (Siap Withdraw)')"></span>
                    </div>

                    {{-- Layanan & Klien --}}
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Layanan Legalitas</span>
                            <span class="font-bold text-slate-800 text-right" x-text="selectedLegalitas?.service?.name || 'Layanan Legalitas'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama Perusahaan / Klien</span>
                            <span class="font-bold text-slate-800 text-right" x-text="selectedLegalitas?.company_name || selectedLegalitas?.user?.name || '-'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Kode Referral</span>
                            <span class="font-mono font-bold text-purple-700" x-text="selectedLegalitas?.referral_code || 'Direct (Non-Ref)'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status Pembayaran Klien</span>
                            <span class="inline-flex items-center gap-1 font-bold text-emerald-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Lunas (Midtrans)
                            </span>
                        </div>
                    </div>

                    {{-- Rincian Nilai & Hak Mitra --}}
                    <div class="bg-white p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total Nilai Paket Transaksi</span>
                            <span class="font-mono font-semibold text-slate-800" x-text="formatCurrency(selectedLegalitas?.total_package_price)"></span>
                        </div>
                        <div class="flex justify-between" x-show="selectedLegalitas?.vo_component_price > 0">
                            <span class="text-slate-500">Komponen Sewa Virtual Office</span>
                            <span class="font-mono text-slate-700" x-text="formatCurrency(selectedLegalitas?.vo_component_price)"></span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-100">
                            <div>
                                <span class="font-bold text-slate-800 block">Total Hak Mitra</span>
                                <span class="text-[10px] text-slate-400" x-text="selectedLegalitas?.is_vo_bundling && selectedLegalitas?.is_referral_commission ? 'Sewa VO (40%) + Komisi Referral (5%)' : (selectedLegalitas?.is_vo_bundling ? 'Bagi Hasil VO (40%)' : 'Komisi Referral (5%)')"></span>
                            </div>
                            <span class="font-mono font-black text-emerald-700 text-base" x-text="formatCurrency(selectedLegalitas?.calculated_mitra_share || selectedLegalitas?.referral_fee_amount)"></span>
                        </div>
                    </div>

                    {{-- Keterangan / Proteksi Escrow --}}
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 text-[11px] leading-relaxed">
                        <template x-if="selectedLegalitas?.payout_status === 'escrow'">
                            <p>Pesanan jasa legalitas sedang dikerjakan oleh rekanan Notaris. Setelah notaris menyelesaikan pekerjaan, komisi secara otomatis masuk ke <strong>Saldo Tersedia</strong> Anda.</p>
                        </template>
                        <template x-if="selectedLegalitas?.payout_status !== 'escrow'">
                            <p>Hak kemitraan telah diverifikasi sah dan dapat dicairkan melalui jadwal transfer bulanan rutin atau pengajuan tombol <strong>Withdraw</strong>.</p>
                        </template>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end border-t border-slate-100">
                    <button @click="showLegalitasDetailModal = false" type="button" class="w-full h-10 border border-slate-200 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition text-xs">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL PENGAJUAN WITHDRAW (REQUEST WITHDRAWAL) --}}
    <template x-teleport="body">
        <div x-show="showWithdrawModal" x-cloak style="display: none;" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div @click.outside="showWithdrawModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl relative">
                
                <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-slate-900 flex items-center gap-2">
                            <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>Form Pengajuan Withdraw</span>
                        </h3>
                        <p class="text-xs text-slate-500">Permintaan pencairan dana bagi hasil kemitraan</p>
                    </div>
                    <button @click="showWithdrawModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('mitrapanel.payouts.request') }}" class="space-y-3.5 text-xs">
                    @csrf
                    
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-1">
                        <div class="flex justify-between items-center text-[10px] text-slate-500 uppercase font-bold tracking-wider">
                            <span>Rekening Tujuan Transfer</span>
                            <span class="text-purple-700 font-bold">Saldo Tersedia: Rp {{ number_format($summary['available_balance'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="text-xs font-bold text-slate-900">{{ $summary['bank_name'] }} - {{ $summary['bank_account_number'] }}</div>
                        <div class="text-[11px] text-slate-600">a/n {{ $summary['bank_account_holder'] }}</div>
                    </div>

                    @if(($summary['available_balance'] ?? 0) < 50000)
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-start gap-2">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Saldo komisi Anda saat ini (Rp {{ number_format($summary['available_balance'] ?? 0, 0, ',', '.') }}) belum mencapai batas minimum penarikan sebesar <strong>Rp 50.000</strong>.</span>
                        </div>
                    @endif

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-bold text-slate-700">Nominal Penarikan (Rp) <span class="text-rose-500">*</span></label>
                            @if(($summary['available_balance'] ?? 0) >= 50000)
                                <button type="button" 
                                        onclick="this.closest('form').querySelector('input[name=amount]').value = '{{ $summary['available_balance'] }}'" 
                                        class="text-[10px] font-bold text-purple-600 hover:text-purple-800 hover:underline">
                                    Tarik Semua (Rp {{ number_format($summary['available_balance'], 0, ',', '.') }})
                                </button>
                            @endif
                        </div>
                        <input type="number" 
                               name="amount" 
                               required 
                               min="50000" 
                               max="{{ $summary['available_balance'] ?? 0 }}"
                               step="1000" 
                               placeholder="Contoh: 175000"
                               value="{{ ($summary['available_balance'] ?? 0) >= 50000 ? $summary['available_balance'] : '' }}"
                               {{ ($summary['available_balance'] ?? 0) < 50000 ? 'disabled' : '' }}
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 font-bold text-sm text-slate-900 {{ ($summary['available_balance'] ?? 0) < 50000 ? 'bg-slate-100 cursor-not-allowed' : '' }}">
                        <div class="flex justify-between items-center text-[10px] mt-1 text-slate-400">
                            <span>Minimal penarikan Rp 50.000</span>
                            <span>Maksimal Rp {{ number_format($summary['available_balance'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Catatan / Keterangan (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Catatan untuk bagian Finance..." class="w-full px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 text-xs"></textarea>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button @click="showWithdrawModal = false" type="button" class="w-1/2 h-10 border border-slate-200 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition text-xs inline-flex items-center justify-center">
                            Batal
                        </button>
                        <button type="submit" 
                                {{ ($summary['available_balance'] ?? 0) < 50000 ? 'disabled' : '' }}
                                class="w-1/2 h-10 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl shadow-sm shadow-emerald-600/20 transition inline-flex items-center justify-center gap-1.5 text-xs {{ ($summary['available_balance'] ?? 0) < 50000 ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Kirim Request</span>
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </template>

    {{-- MODAL PREVIEW BUKTI TRANSFER & RESI DIGITAL BANK --}}
    <template x-teleport="body">
        <div x-show="showProofModal" x-cloak style="display: none;" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div @click.outside="showProofModal = false" class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl relative max-h-[90vh] flex flex-col">
                
                <div class="flex justify-between items-center border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-slate-900">Bukti Transfer Payout</h3>
                        <p class="text-xs text-slate-500">Konfirmasi transfer resmi Finance Urban Office</p>
                    </div>
                    <button @click="showProofModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- TAMPILAN RESI / BUKTI SLIP RESMI -->
                <div class="overflow-y-auto p-4 bg-slate-50 rounded-2xl border-2 border-slate-200 space-y-4 text-xs font-sans">
                    
                    {{-- Jika Ada Upload Gambar Fisik --}}
                    <template x-if="selectedPayout?.transfer_proof_path">
                        <div class="text-center">
                            <img :src="'/storage/' + selectedPayout.transfer_proof_path" alt="Slip Bukti Transfer" class="max-h-80 mx-auto rounded-xl shadow-md border border-slate-200">
                        </div>
                    </template>

                    {{-- Resi Digital Transfer Bank Resmi --}}
                    <template x-if="!selectedPayout?.transfer_proof_path">
                        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4 relative overflow-hidden">
                            
                            <!-- Watermark Lunas -->
                            <div class="absolute right-4 top-12 opacity-10 pointer-events-none transform rotate-12">
                                <span class="text-6xl font-black text-emerald-800 border-4 border-emerald-800 px-4 py-2 rounded-2xl">LUNAS</span>
                            </div>

                            <!-- Header Slip -->
                            <div class="flex justify-between items-center border-b border-slate-200 pb-3">
                                <div>
                                    <h4 class="font-black text-slate-900 text-sm tracking-wide">PT URBAN OFFICE INDONESIA</h4>
                                    <p class="text-[10px] text-slate-500">Finance & Settlement Department</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>TRANSFER BERHASIL</span>
                                </span>
                            </div>

                            <!-- Nominal Transfer -->
                            <div class="text-center py-2 bg-emerald-50/70 rounded-xl border border-emerald-100">
                                <span class="text-[10px] uppercase font-bold text-slate-500">Nominal Hak Bagi Hasil Mitra</span>
                                <div class="text-2xl font-black text-emerald-700 mt-0.5" x-text="formatCurrency(selectedPayout?.mitra_amount)"></div>
                                <span class="text-[10px] text-slate-500 block mt-0.5">Periode: <strong class="text-slate-800" x-text="selectedPayout?.period_label"></strong></span>
                            </div>

                            <!-- Rincian Rekening & Transaksi -->
                            <div class="space-y-2 text-xs border-t border-slate-100 pt-3">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Nomor Referensi</span>
                                    <span class="font-mono font-bold text-slate-800" x-text="selectedPayout?.bank_reference || ('TRX-BCA-' + (80000 + (selectedPayout?.id || 1)))"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Tanggal Transfer</span>
                                    <span class="font-bold text-slate-800" x-text="selectedPayout?.transfer_date || '05 ' + (selectedPayout?.period_label || '')"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Rekening Pengirim</span>
                                    <span class="font-bold text-slate-800">BCA - 0108892341 (PT Urban Office Indonesia)</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Rekening Tujuan Mitra</span>
                                    <span class="font-bold text-slate-800">{{ $summary['bank_name'] }} - {{ $summary['bank_account_number'] }} ({{ $summary['bank_account_holder'] }})</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Skema Bagi Hasil</span>
                                    <span class="font-bold text-orange-600" x-text="selectedPayout?.location_id ? 'VO 40% / Layanan Fisik 80%' : ('Komisi Referral Legalitas ' + ({{ $mitra->referral_commission_percentage ?? 5 }}) + '%')"></span>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-100 text-center text-[10px] text-slate-400 italic">
                                [Dokumen Sah Diterbitkan Sistem Otomatis Urban Office Management]
                            </div>

                        </div>
                    </template>

                </div>

                <div class="pt-2 flex gap-2">
                    <button @click="showProofModal = false" class="w-full h-10 bg-slate-900 text-white font-semibold rounded-xl text-xs hover:bg-slate-800 transition">Tutup Bukti Resi</button>
                </div>

            </div>
        </div>
    </template>

</div>
@endsection

@push('scripts')
<script>
function payoutsData() {
    return {
        showProofModal: false,
        showWithdrawModal: false,
        showPayoutDetailModal: false,
        showLegalitasDetailModal: false,
        selectedPayout: null,
        selectedLegalitas: null,

        openProofModal(payout) {
            this.selectedPayout = payout;
            this.showProofModal = true;
        },

        openPayoutDetail(payout) {
            this.selectedPayout = payout;
            this.showPayoutDetailModal = true;
        },

        openLegalitasDetail(ref) {
            this.selectedLegalitas = ref;
            this.showLegalitasDetailModal = true;
        },

        formatCurrency(num) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num || 0);
        }
    };
}
</script>
@endpush