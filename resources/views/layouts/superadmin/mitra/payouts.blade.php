@extends('layouts.superadmin')

@section('title', 'Pencairan Payout Mitra')

@section('content')
<div x-data="{ paidModalOpen: false, rejectModalOpen: false, selectedPayout: {} }" class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-800 tracking-tight">Pencairan Payout Mitra</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola dan proses transfer pencairan bagi hasil & komisi referral mitra</p>
        </div>
    </div>

    {{-- FLASH NOTIFICATIONS --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium flex items-center gap-2.5">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm font-medium flex items-center gap-2.5">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- SUMMARY METRICS --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-orange-50 border border-orange-200/80 flex items-center justify-center text-orange-600 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500 truncate">Menunggu Ditransfer</p>
                <h3 class="text-lg font-bold text-slate-800 font-mono mt-0.5">Rp {{ number_format($totalPending, 0, ',', '.') }}</h3>
                <span class="text-[11px] text-orange-600 font-semibold">{{ $countPending }} pengajuan</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-center text-emerald-600 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500 truncate">Total Telah Ditransfer</p>
                <h3 class="text-lg font-bold text-slate-800 font-mono mt-0.5">Rp {{ number_format($totalPaid, 0, ',', '.') }}</h3>
                <span class="text-[11px] text-emerald-600 font-semibold">{{ $countPaid }} transaksi selesai</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-purple-50 border border-purple-200/80 flex items-center justify-center text-purple-600 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500 truncate">Total Pengajuan</p>
                <h3 class="text-lg font-bold text-slate-800 mt-0.5">{{ $payouts->total() }}</h3>
                <span class="text-[11px] text-purple-600 font-semibold">Tercatat di sistem</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-200/80 flex items-center justify-center text-blue-600 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500 truncate">Metode Pembayaran</p>
                <h3 class="text-sm font-bold text-slate-800 mt-0.5">Transfer Bank Langsung</h3>
                <span class="text-[11px] text-blue-600 font-medium">BCA, Mandiri, BNI, BRI</span>
            </div>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('superadmin.mitra.payouts', ['search' => request('search')]) }}" 
               class="h-9 px-4 inline-flex items-center justify-center rounded-xl text-xs font-semibold transition whitespace-nowrap {{ empty($status) || $status === 'all' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 border border-slate-200/60' }}">
                Semua Status
            </a>
            <a href="{{ route('superadmin.mitra.payouts', ['status' => 'pending', 'search' => request('search')]) }}" 
               class="h-9 px-4 inline-flex items-center justify-center rounded-xl text-xs font-semibold transition whitespace-nowrap {{ $status === 'pending' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 border border-slate-200/60' }}">
                Menunggu Transfer
                @if($countPending > 0)
                    <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'pending' ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-700' }} font-bold">{{ $countPending }}</span>
                @endif
            </a>
            <a href="{{ route('superadmin.mitra.payouts', ['status' => 'paid', 'search' => request('search')]) }}" 
               class="h-9 px-4 inline-flex items-center justify-center rounded-xl text-xs font-semibold transition whitespace-nowrap {{ $status === 'paid' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 border border-slate-200/60' }}">
                Selesai / Lunas
            </a>
        </div>

        <form method="GET" action="{{ route('superadmin.mitra.payouts') }}" class="flex items-center gap-2">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative w-full md:w-64">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. Payout / Mitra..." 
                       class="w-full h-9 pl-9 pr-3 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <button type="submit" class="h-9 px-4 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl transition shrink-0">
                Cari
            </button>
            @if(request('search'))
                <a href="{{ route('superadmin.mitra.payouts', ['status' => request('status')]) }}" class="h-9 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-xl transition inline-flex items-center shrink-0">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- TABLE --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5 whitespace-nowrap">No. Pengajuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nama Mitra</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Jenis / Keterangan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nominal Penarikan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Rekening Tujuan Mitra</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Tanggal Diajukan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-5 py-3.5 text-center whitespace-nowrap">Aksi / Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payouts as $item)
                        <tr class="hover:bg-slate-50/70 transition">
                            {{-- No. Pengajuan --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                <span class="font-mono font-bold text-orange-600">{{ $item->payout_number }}</span>
                                @if(str_starts_with($item->payout_number, 'WD-'))
                                    <span class="block text-[10px] text-slate-500 font-medium">Tarik Saldo Mandiri</span>
                                @else
                                    <span class="block text-[10px] text-slate-400 font-medium">Bagi Hasil Rutin</span>
                                @endif
                            </td>

                            {{-- Nama Mitra --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                <div class="font-bold text-slate-800">{{ $item->mitra->nama_lengkap_ktp ?? ('Mitra #' . $item->mitra_id) }}</div>
                                <div class="text-slate-400 text-[11px]">{{ $item->mitra->alamat_email ?? '-' }}</div>
                            </td>

                            {{-- Jenis / Keterangan --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                @if(empty($item->location_id) || str_contains(strtolower($item->notes ?? ''), 'referral') || str_contains(strtolower($item->notes ?? ''), 'legalitas') || (float)($item->revenue_share_percentage ?? 0) <= 15)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                                        </svg>
                                        Komisi Referral Legalitas ({{ $item->mitra->referral_commission_percentage ?? 5 }}%)
                                    </span>
                                @elseif($item->location_id && $item->location)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16" />
                                        </svg>
                                        Bagi Hasil Sewa Properti
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-50 text-slate-700 border border-slate-200">
                                        Bagi Hasil Rutin Properti
                                    </span>
                                @endif

                                {{-- Informasi Cabang / Lokasi Mitra --}}
                                @php
                                    $branchName = $item->location?->name ?? $item->mitra?->locations?->first()?->name;
                                @endphp
                                @if($branchName)
                                    <div class="text-[11px] font-semibold text-slate-700 mt-1.5 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m-4-8h.01M9 13h.01M9 17h.01M9 9h.01M15 13h.01M15 17h.01M15 9h.01" />
                                        </svg>
                                        <span class="truncate max-w-[220px]" title="{{ $branchName }}">{{ $branchName }}</span>
                                    </div>
                                @endif

                                <div class="text-[10px] text-slate-400 mt-0.5">Periode: {{ $item->period_label }}</div>
                            </td>

                            {{-- Nominal Penarikan --}}
                            <td class="px-5 py-4 font-mono font-bold text-slate-900 text-sm whitespace-nowrap align-middle">
                                Rp {{ number_format($item->mitra_amount, 0, ',', '.') }}
                            </td>

                            {{-- Rekening Tujuan Mitra --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                    <span>{{ $item->mitra->bank_name ?: 'Bank Belum Diisi' }}</span>
                                </div>
                                <div class="text-[11px] text-slate-700 font-mono font-semibold">{{ $item->mitra->bank_account_number ?: '-' }}</div>
                                <div class="text-[10px] text-slate-400">a.n {{ $item->mitra->bank_account_holder ?: '-' }}</div>
                            </td>

                            {{-- Tanggal Diajukan --}}
                            <td class="px-5 py-4 text-slate-600 whitespace-nowrap align-middle">
                                <div class="font-medium text-slate-700">{{ $item->created_at->format('d M Y') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $item->created_at->format('H:i') }} WIB</div>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                @if($item->status === 'paid')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        Lunas Ditransfer
                                    </span>
                                @elseif($item->status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border bg-rose-50 text-rose-700 border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border bg-amber-50 text-amber-700 border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                        Menunggu Transfer
                                    </span>
                                @endif
                            </td>

                            {{-- Tindakan --}}
                            <td class="px-5 py-4 text-center whitespace-nowrap align-middle">
                                @if($item->status !== 'paid' && $item->status !== 'rejected')
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="selectedPayout = {{ json_encode([
                                                    'id' => $item->id,
                                                    'payout_number' => $item->payout_number,
                                                    'mitra_amount' => $item->mitra_amount,
                                                    'mitra_name' => $item->mitra->nama_lengkap_ktp ?? ('Mitra #' . $item->mitra_id),
                                                    'bank_name' => $item->mitra->bank_name ?: '-',
                                                    'bank_account_number' => $item->mitra->bank_account_number ?: '-',
                                                    'bank_account_holder' => $item->mitra->bank_account_holder ?: '-',
                                                ]) }}; paidModalOpen = true"
                                                type="button"
                                                class="h-9 px-4 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded-xl text-xs transition shadow-sm shadow-orange-500/20 inline-flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                            </svg>
                                            <span>Input Bukti Transfer</span>
                                        </button>
                                        <button @click="selectedPayout = {{ json_encode(['id' => $item->id, 'payout_number' => $item->payout_number]) }}; rejectModalOpen = true"
                                                type="button"
                                                class="w-9 h-9 inline-flex items-center justify-center bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 font-semibold rounded-xl text-xs border border-slate-200 hover:border-rose-200 transition"
                                                title="Tolak Pengajuan">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                @elseif($item->status === 'paid')
                                    <div class="flex items-center justify-center">
                                        @if($item->transfer_proof_path)
                                            <a href="{{ asset('storage/' . $item->transfer_proof_path) }}" target="_blank" 
                                               class="w-9 h-9 inline-flex items-center justify-center bg-blue-50 hover:bg-blue-100 text-blue-600 hover:text-blue-700 font-semibold rounded-xl border border-blue-200/80 transition shadow-xs"
                                               title="Lihat Bukti Transfer (Slip)"
                                               aria-label="Lihat Bukti Transfer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                        @else
                                            <span class="text-slate-400 text-xs italic">Tanpa Slip</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-rose-500 text-xs font-semibold">Pengajuan Ditolak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-10 h-10 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="font-medium text-slate-500 text-sm">Belum ada data pengajuan pencairan dana mitra.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $payouts->withQueryString()->links() }}
        </div>
    </div>

    {{-- MODAL INPUT BUKTI TRANSFER --}}
    <template x-teleport="body">
        <div x-show="paidModalOpen" x-cloak style="display: none;" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @keydown.escape.window="paidModalOpen = false">
            <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" @click.away="paidModalOpen = false">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                        <h3 class="font-bold text-sm">Konfirmasi Transfer & Bukti Payout Mitra</h3>
                    </div>
                    <button @click="paidModalOpen = false" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <form :action="'{{ url('/superadmin/mitra/payouts') }}/' + selectedPayout.id + '/paid'" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    
                    {{-- Detail Tujuan Transfer --}}
                    <div class="p-4 rounded-xl bg-orange-50/70 border border-orange-200/80 text-xs">
                        <div class="flex justify-between items-start mb-1.5">
                            <span class="font-mono font-bold text-orange-700" x-text="selectedPayout.payout_number"></span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-orange-200/80 text-orange-900">Perlu Ditransfer</span>
                        </div>
                        <div class="text-lg font-black text-slate-900 font-mono">
                            Rp <span x-text="new Intl.NumberFormat('id-ID').format(selectedPayout.mitra_amount || 0)"></span>
                        </div>
                        <div class="text-slate-700 mt-2 pt-2 border-t border-orange-200/60 space-y-0.5">
                            <div>Mitra: <strong x-text="selectedPayout.mitra_name"></strong></div>
                            <div>Bank Tujuan: <strong x-text="selectedPayout.bank_name"></strong> - <span class="font-mono font-bold" x-text="selectedPayout.bank_account_number"></span></div>
                            <div>Atas Nama: <strong x-text="selectedPayout.bank_account_holder"></strong></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Transfer Bank <span class="text-rose-500">*</span></label>
                            <input type="datetime-local" name="transfer_date" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full text-xs rounded-xl border border-slate-300 py-2.5 px-3 focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Referensi Bank</label>
                            <input type="text" name="bank_reference" placeholder="Contoh: TRX-BCA-20260901" class="w-full text-xs rounded-xl border border-slate-300 py-2.5 px-3 focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Upload Bukti Transfer / Resi (Opsional)</label>
                        <input type="file" name="transfer_proof" accept="image/*,.pdf" class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-600 hover:file:bg-orange-100 border border-slate-200 rounded-xl p-1">
                        <p class="text-[11px] text-slate-400 mt-1">Format: JPG, PNG, atau PDF (Maks. 5 MB)</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Tambahan untuk Mitra (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Catatan atau rincian tambahan terkait transfer ini..." class="w-full text-xs rounded-xl border border-slate-300 py-2 px-3 focus:ring-2 focus:ring-orange-500 focus:border-orange-500"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end items-center gap-2">
                        <button @click="paidModalOpen = false" type="button" class="h-9 px-4 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">
                            Batal
                        </button>
                        <button type="submit" class="h-9 px-5 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold shadow-sm shadow-orange-500/20 transition inline-flex items-center gap-1.5 justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan & Tandai Lunas</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL REJECT PENGAJUAN --}}
    <template x-teleport="body">
        <div x-show="rejectModalOpen" x-cloak style="display: none;" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @keydown.escape.window="rejectModalOpen = false">
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" @click.away="rejectModalOpen = false">
                <div class="px-6 py-4 bg-rose-600 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <h3 class="font-bold text-sm">Tolak Pengajuan Payout</h3>
                    </div>
                    <button @click="rejectModalOpen = false" class="text-white/80 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <form :action="'{{ url('/superadmin/mitra/payouts') }}/' + selectedPayout.id + '/reject'" method="POST" class="p-6 space-y-4">
                    @csrf
                    <p class="text-xs text-slate-600">
                        Apakah Anda yakin ingin menolak pengajuan <strong class="font-mono text-slate-900" x-text="selectedPayout.payout_number"></strong>?
                    </p>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Penolakan <span class="text-rose-500">*</span></label>
                        <textarea name="notes" rows="3" required placeholder="Contoh: Nomor rekening tidak valid / saldo tidak mencukupi..." class="w-full text-xs rounded-xl border border-slate-300 py-2 px-3 focus:ring-2 focus:ring-rose-500 focus:border-rose-500"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end items-center gap-2">
                        <button @click="rejectModalOpen = false" type="button" class="h-9 px-4 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">
                            Batal
                        </button>
                        <button type="submit" class="h-9 px-5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm shadow-rose-600/20 transition inline-flex items-center gap-1.5 justify-center">
                            <span>Tolak Pengajuan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection
