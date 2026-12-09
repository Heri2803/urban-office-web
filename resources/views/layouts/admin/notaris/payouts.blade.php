{{-- resources/views/layouts/admin/notaris/payouts.blade.php --}}
@extends('layouts.admin')

@section('title', 'Pencairan Komisi Notaris (Payouts) - Finance Panel')

@section('content')
<div class="space-y-5 pb-12" x-data="payoutsNotarisManager()">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs font-medium shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold px-1 text-base leading-none">&times;</button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center justify-between text-xs font-medium shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold px-1 text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- Shared Header & Route Subnav --}}
    @include('layouts.admin.notaris.header')

    {{-- Metric Stat Cards (Modern, Compact, Refined) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        {{-- Total Dicairkan Lunas --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Komisi Dicairkan</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-emerald-600 mt-1.5">Rp {{ number_format($metrics['total_paid'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-emerald-700/80 mt-0.5">Total payout lunas</p>
        </div>

        {{-- Permohonan Pending --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Permohonan Pending</span>
                <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-amber-600 mt-1.5">{{ number_format($counts['pending']) }}</p>
            <p class="text-[11px] text-amber-700/80 mt-0.5">Menunggu transfer</p>
        </div>

        {{-- Total Nominal Pending --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Nominal Pending</span>
                <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-1.5">Rp {{ number_format($metrics['total_pending'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Antrean pembayaran</p>
        </div>

        {{-- Total Riwayat Payout --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Riwayat</span>
                <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-1.5">{{ number_format($counts['all']) }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Semua pengajuan payout</p>
        </div>
    </div>

    {{-- Filter Bar & Search --}}
    <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        {{-- Status Filter Chips --}}
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="{{ route('admin.notaris.payouts') }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ empty($status) || $status === 'all' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Semua ({{ $counts['all'] }})
            </a>
            <a href="{{ route('admin.notaris.payouts', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'pending' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Pending ({{ $counts['pending'] }})
            </a>
            <a href="{{ route('admin.notaris.payouts', ['status' => 'paid']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'paid' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Lunas ({{ $counts['paid'] }})
            </a>
            <a href="{{ route('admin.notaris.payouts', ['status' => 'rejected']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'rejected' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Ditolak ({{ $counts['rejected'] }})
            </a>
        </div>

        {{-- Search Input Form --}}
        <form method="GET" action="{{ route('admin.notaris.payouts') }}" class="flex items-center gap-2">
            @if(!empty($status) && $status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative">
                <input 
                    type="text" 
                    name="search" 
                    value="{{ $search ?? '' }}" 
                    placeholder="Cari no. payout / notaris..." 
                    class="w-52 sm:w-60 pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition"
                >
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <button type="submit" class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition cursor-pointer">
                Cari
            </button>
            @if(!empty($search) || (!empty($status) && $status !== 'all'))
                <a href="{{ route('admin.notaris.payouts') }}" class="text-xs text-slate-400 hover:text-orange-600 px-1 py-1 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 border-collapse">
                <thead class="bg-slate-50 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">No. Payout & Tanggal</th>
                        <th class="py-3 px-4">Rekanan Notaris</th>
                        <th class="py-3 px-4">Rekening Tujuan</th>
                        <th class="py-3 px-4 text-right">Nominal Pencairan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payouts as $payout)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-mono font-bold text-xs text-slate-900">{{ $payout->payout_number }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $payout->created_at ? $payout->created_at->format('d M Y H:i') : '-' }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-slate-800 text-xs">{{ $payout->notarisProfile->nama_lengkap ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $payout->notarisProfile->user->email ?? '' }}</p>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-semibold text-slate-800 text-xs">
                                    {{ $payout->bank_name ?: ($payout->notarisProfile->bank_name ?? '-') }}
                                    <span class="font-mono text-slate-500 font-normal">({{ $payout->bank_account_number ?: ($payout->notarisProfile->bank_account_number ?? '-') }})</span>
                                </p>
                                <p class="text-[11px] text-slate-400">a.n {{ $payout->bank_account_holder ?: ($payout->notarisProfile->bank_account_holder ?? '-') }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($payout->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($payout->status === 'paid')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Lunas
                                    </span>
                                @elseif($payout->status === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Pending
                                    </span>
                                @elseif($payout->status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ ucfirst($payout->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($payout->status === 'pending')
                                    <div class="inline-flex items-center gap-1.5">
                                        <button 
                                            @click="openApproveModal(@js($payout))"
                                            type="button"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold text-xs transition shadow-2xs active:scale-95 cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Bayar</span>
                                        </button>
                                        <button 
                                            @click="openRejectModal(@js($payout))"
                                            type="button"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg font-semibold text-xs transition active:scale-95 cursor-pointer"
                                        >
                                            <span>Tolak</span>
                                        </button>
                                    </div>
                                @elseif($payout->status === 'paid')
                                    @if($payout->payment_proof_path)
                                        <a 
                                            href="{{ asset('storage/' . $payout->payment_proof_path) }}" 
                                            target="_blank" 
                                            class="inline-flex items-center gap-1 text-xs text-blue-600 hover:text-blue-800 font-semibold"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Bukti Transfer</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400 font-medium">Lunas</span>
                                    @endif
                                @else
                                    <span class="text-xs text-rose-500 font-medium italic">Ditolak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data permohonan payout yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payouts->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $payouts->links() }}
            </div>
        @endif
    </div>

    {{-- ================================================================= --}}
    {{-- MODAL 1: PROSES BAYAR (APPROVE) PAYOUT                           --}}
    {{-- ================================================================= --}}
    <template x-teleport="body">
        <div 
            x-show="approveModalOpen" 
            x-cloak 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
            style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; margin: 0;"
        >
            <div 
                @click.away="approveModalOpen = false"
                class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 space-y-4 my-auto max-h-[90vh] overflow-y-auto no-scrollbar"
            >
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Konfirmasi Pembayaran Komisi</h3>
                        <p class="text-[11px] text-slate-500 font-mono" x-text="selectedPayout.payout_number"></p>
                    </div>
                    <button @click="approveModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none p-1">&times;</button>
                </div>

                <form :action="'{{ url('admin/notaris/payout') }}/' + selectedPayout.id + '/approve'" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                        <span class="text-[11px] text-emerald-800 font-semibold">Nominal Transfer:</span>
                        <p class="text-lg font-bold text-emerald-700 mt-0.5" x-text="'Rp ' + (selectedPayout.amount ? Number(selectedPayout.amount).toLocaleString('id-ID') : '0')"></p>
                        <p class="text-xs text-emerald-900 mt-1.5 font-medium" x-text="(selectedPayout.bank_name || selectedPayout.notaris_profile?.bank_name || '-') + ' • ' + (selectedPayout.bank_account_number || selectedPayout.notaris_profile?.bank_account_number || '-')"></p>
                        <p class="text-[11px] text-emerald-700" x-text="'a.n ' + (selectedPayout.bank_account_holder || selectedPayout.notaris_profile?.bank_account_holder || '-')"></p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Tanggal Transfer *</label>
                        <input type="date" name="payout_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-emerald-400">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Unggah Bukti Transfer (Opsional)</label>
                        <input type="file" name="payment_proof" accept="image/*,application/pdf" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-emerald-400 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[11px] file:bg-emerald-50 file:text-emerald-700">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Catatan / No. Referensi Transfer</label>
                        <input type="text" name="notes" placeholder="Contoh: TRF-BCA-981248" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-emerald-400">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button" @click="approveModalOpen = false" class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-lg cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-xs transition active:scale-95 cursor-pointer">Tandai Lunas Transfer</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ================================================================= --}}
    {{-- MODAL 2: TOLAK PERMOHONAN PAYOUT                                 --}}
    {{-- ================================================================= --}}
    <template x-teleport="body">
        <div 
            x-show="rejectModalOpen" 
            x-cloak 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
            style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; margin: 0;"
        >
            <div 
                @click.away="rejectModalOpen = false"
                class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 space-y-4 my-auto max-h-[90vh] overflow-y-auto no-scrollbar"
            >
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-rose-700">Tolak Permohonan Payout</h3>
                        <p class="text-[11px] text-slate-500 font-mono" x-text="selectedPayout.payout_number"></p>
                    </div>
                    <button @click="rejectModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none p-1">&times;</button>
                </div>

                <form :action="'{{ url('admin/notaris/payout') }}/' + selectedPayout.id + '/reject'" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Alasan Penolakan *</label>
                        <textarea name="rejection_notes" rows="3" required placeholder="Contoh: Nomor rekening bank tidak valid atau nama tidak sesuai..." class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-rose-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button" @click="rejectModalOpen = false" class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-lg cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-xl shadow-xs transition active:scale-95 cursor-pointer">Tolak Permohonan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>

<script>
function payoutsNotarisManager() {
    return {
        approveModalOpen: false,
        rejectModalOpen: false,
        selectedPayout: {},
        init() {
            this.$watch('approveModalOpen', () => this.syncBodyScroll());
            this.$watch('rejectModalOpen', () => this.syncBodyScroll());
        },
        syncBodyScroll() {
            const isOpen = this.approveModalOpen || this.rejectModalOpen;
            document.body.style.overflow = isOpen ? 'hidden' : '';
        },
        openApproveModal(payout) {
            this.selectedPayout = payout;
            this.approveModalOpen = true;
        },
        openRejectModal(payout) {
            this.selectedPayout = payout;
            this.rejectModalOpen = true;
        }
    }
}
</script>
@endsection
