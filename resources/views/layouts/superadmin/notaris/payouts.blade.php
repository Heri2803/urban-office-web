@extends('layouts.superadmin')

@section('title', 'Pencairan Komisi Rekanan Notaris')

@section('content')
<div x-data="{ paidModalOpen: false, selectedPayout: {} }" class="space-y-6 pb-12">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-800 tracking-tight">Pencairan Komisi Notaris</h1>
            <p class="text-sm text-slate-500 mt-1">Verifikasi, input bukti transfer, dan pemantauan bagi hasil rekanan notaris</p>
        </div>
    </div>


    {{-- METRIC STAT CARDS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Total Komisi Dicairkan Lunas --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Komisi Dicairkan</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-emerald-600 mt-2 font-mono">Rp {{ number_format($metrics['total_paid'] ?? 0, 0, ',', '.') }}</p>
            <p class="text-[11px] text-emerald-700/80 mt-0.5">Total payout lunas ditransfer</p>
        </div>

        {{-- Permohonan Pending --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Perlu Ditransfer</span>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-amber-600 mt-2 font-mono">{{ number_format($counts['pending'] ?? 0) }}</p>
            <p class="text-[11px] text-amber-700/80 mt-0.5">Menunggu input bukti transfer</p>
        </div>

        {{-- Total Nominal Pending --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-orange-600 uppercase tracking-wider">Nominal Pending</span>
                <div class="w-8 h-8 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-2 font-mono">Rp {{ number_format($metrics['total_pending'] ?? 0, 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Antrean dana komisi notaris</p>
        </div>

        {{-- Total Riwayat Payout --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Riwayat</span>
                <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-2 font-mono">{{ number_format($counts['all'] ?? 0) }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Semua pengajuan payout</p>
        </div>
    </div>

    {{-- FILTER TABS & SEARCH BAR --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        {{-- Status Filter Chips --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('superadmin.notaris.payouts', array_filter(['search' => $search])) }}" 
               class="h-8 px-3.5 inline-flex items-center gap-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ empty($status) || $status === 'all' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 border border-slate-200/60' }}">
                <span>Semua Status</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ empty($status) || $status === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">{{ $counts['all'] ?? 0 }}</span>
            </a>
            <a href="{{ route('superadmin.notaris.payouts', array_filter(['status' => 'pending', 'search' => $search])) }}" 
               class="h-8 px-3.5 inline-flex items-center gap-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ $status === 'pending' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 border border-slate-200/60' }}">
                <span>Perlu Ditransfer</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700' }}">{{ $counts['pending'] ?? 0 }}</span>
            </a>
            <a href="{{ route('superadmin.notaris.payouts', array_filter(['status' => 'paid', 'search' => $search])) }}" 
               class="h-8 px-3.5 inline-flex items-center gap-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ $status === 'paid' ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 border border-slate-200/60' }}">
                <span>Selesai / Lunas</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'paid' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700' }}">{{ $counts['paid'] ?? 0 }}</span>
            </a>
        </div>

        {{-- Search Input --}}
        <form method="GET" action="{{ route('superadmin.notaris.payouts') }}" class="flex items-center gap-2">
            @if(!empty($status) && $status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative w-full sm:w-64">
                <input type="text" 
                       name="search" 
                       value="{{ $search ?? '' }}" 
                       placeholder="Cari no. payout, notaris, order..." 
                       class="w-full h-8 pl-8 pr-3 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <button type="submit" class="h-8 px-3 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-semibold transition">
                Cari
            </button>
            @if(!empty($search))
                <a href="{{ route('superadmin.notaris.payouts', array_filter(['status' => $status])) }}" class="h-8 px-2.5 text-slate-400 hover:text-slate-600 inline-flex items-center text-xs font-semibold">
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
                        <th class="px-5 py-3.5 whitespace-nowrap">No. Pengajuan & Order</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kantor Notaris</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nominal Penarikan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Rekening Tujuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Waktu Pengajuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-5 py-3.5 text-center whitespace-nowrap">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payouts as $item)
                        @php
                            $profile = $item->notarisProfile;
                            $bankName = $item->bank_name ?: ($profile->bank_name ?? null);
                            $accNo = $item->bank_account_number ?: ($profile->bank_account_number ?? null);
                            $holder = $item->bank_account_holder ?: ($profile->bank_account_holder ?? null);
                            $notarisName = $profile->nama_lengkap ?? $profile->office_name ?? 'Kantor Notaris';
                            $serviceName = $item->serviceRequest->service->name ?? $item->notes ?? 'Pencairan Komisi';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            {{-- No. Pengajuan & Order --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                <div class="font-mono font-bold text-orange-600">{{ $item->payout_number }}</div>
                                @if($item->serviceRequest)
                                    <div class="text-[11px] text-slate-700 font-medium mt-0.5 flex items-center gap-1 font-mono">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">Order</span>
                                        <span>{{ $item->serviceRequest->request_number }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 truncate max-w-xs mt-0.5 font-sans">{{ $serviceName }}</div>
                                @else
                                    <div class="text-[10px] text-slate-400 mt-0.5 font-sans italic">Penarikan Saldo Mandiri</div>
                                @endif
                            </td>

                            {{-- Kantor Notaris --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                <div class="font-bold text-slate-800">{{ $notarisName }}</div>
                                <div class="text-slate-400 text-[11px] flex items-center gap-1 mt-0.5">
                                    <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $profile->wilayah_kerja ?? $profile->city ?? '-' }}</span>
                                </div>
                                @if(!empty($profile->phone))
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $profile->phone }}</div>
                                @endif
                            </td>

                            {{-- Nominal Penarikan --}}
                            <td class="px-5 py-4 font-mono font-bold text-slate-900 text-sm whitespace-nowrap align-middle">
                                Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </td>

                            {{-- Rekening Tujuan --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                @if($bankName || $accNo || $holder)
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-bold text-[10px] border border-blue-200 uppercase">
                                            {{ $bankName ?: 'BANK' }}
                                        </span>
                                        <span class="text-xs text-slate-800 font-mono font-bold">{{ $accNo ?: '-' }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1">a.n <strong class="text-slate-700">{{ $holder ?: '-' }}</strong></div>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-rose-50 text-rose-600 font-medium text-[11px] border border-rose-200 italic">
                                        Belum Diisi Rekening
                                    </span>
                                @endif
                            </td>

                            {{-- Tanggal Pengajuan & Selesai --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle text-slate-600">
                                <div>{{ $item->created_at->format('d/m/Y H:i') }}</div>
                                @if($item->status === 'paid' && $item->payout_date)
                                    <div class="text-[10px] text-emerald-600 font-medium mt-0.5 flex items-center gap-1">
                                        <svg class="w-3 h-3 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Trf: {{ $item->payout_date->format('d/m/Y H:i') }}</span>
                                    </div>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4 whitespace-nowrap align-middle">
                                @php
                                    $badge = match($item->status) {
                                        'paid'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default    => 'bg-amber-50 text-amber-700 border-amber-200',
                                    };
                                    $statusLabel = match($item->status) {
                                        'paid'     => 'Lunas Ditransfer',
                                        'rejected' => 'Ditolak',
                                        default    => 'Menunggu Transfer',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            {{-- Tindakan --}}
                            <td class="px-5 py-4 text-center whitespace-nowrap align-middle">
                                @if($item->status !== 'paid')
                                    @php
                                        $payloadJson = json_encode([
                                            'id'                  => $item->id,
                                            'payout_number'       => $item->payout_number,
                                            'amount'              => (float) $item->amount,
                                            'bank_name'           => $bankName,
                                            'bank_account_number' => $accNo,
                                            'bank_account_holder' => $holder,
                                            'notaris_name'        => $notarisName,
                                            'order_number'        => $item->serviceRequest->request_number ?? null,
                                            'service_name'        => $serviceName,
                                        ]);
                                    @endphp
                                    <button @click="selectedPayout = {{ $payloadJson }}; paidModalOpen = true"
                                            type="button"
                                            class="h-8 whitespace-nowrap shrink-0 inline-flex items-center justify-center px-3.5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-lg text-xs transition shadow-sm shadow-orange-500/20">
                                        Input Bukti Transfer
                                    </button>
                                @else
                                    @if($item->transfer_proof)
                                        <a href="{{ asset('storage/' . $item->transfer_proof) }}" target="_blank" 
                                           class="h-8 whitespace-nowrap shrink-0 inline-flex items-center gap-1.5 px-3 bg-orange-50 hover:bg-orange-100 text-orange-700 font-bold rounded-lg text-xs border border-orange-200 transition">
                                            <span>Bukti Transfer</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-emerald-600 text-xs font-semibold">
                                            <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Lunas</span>
                                        </span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                Tidak ada pengajuan pencairan komisi notaris yang sesuai filter.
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
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" @click.away="paidModalOpen = false">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                        <h3 class="font-bold text-sm">Konfirmasi Transfer & Bukti Payout</h3>
                    </div>
                    <button @click="paidModalOpen = false" class="text-slate-400 hover:text-white transition">&times;</button>
                </div>
                <form :action="'{{ url('/superadmin/notaris/payouts') }}/' + selectedPayout.id + '/paid'" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div class="p-4 rounded-xl bg-orange-50/60 border border-orange-200/80 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-orange-700" x-text="selectedPayout.payout_number"></span>
                            <template x-if="selectedPayout.order_number">
                                <span class="px-1.5 py-0.5 rounded bg-orange-100 text-orange-800 font-mono text-[10px] font-bold" x-text="'Order: ' + selectedPayout.order_number"></span>
                            </template>
                        </div>
                        <p class="text-xs font-semibold text-slate-700" x-text="selectedPayout.notaris_name"></p>
                        <p class="text-base font-bold text-slate-900 font-mono mt-1">
                            Nominal: Rp <span x-text="new Intl.NumberFormat('id-ID').format(selectedPayout.amount || 0)"></span>
                        </p>
                        <div class="text-slate-600 pt-1 border-t border-orange-200/60 mt-1">
                            <span>Rekening Tujuan: </span>
                            <strong x-text="selectedPayout.bank_name || 'BANK'"></strong> - 
                            <span class="font-mono font-bold" x-text="selectedPayout.bank_account_number || '-'"></span> 
                            (a.n <span class="font-medium" x-text="selectedPayout.bank_account_holder || '-'"></span>)
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Transfer Bank: *</label>
                        <input type="datetime-local" name="transfer_date" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full text-xs rounded-xl border-slate-300 py-2 focus:ring-orange-500 focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Upload Bukti Transfer Bank: (Opsional)</label>
                        <input type="file" name="transfer_proof" accept="image/*,.pdf" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-600 hover:file:bg-orange-100">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Tambahan (Opsional):</label>
                        <input type="text" name="notes" placeholder="Contoh: No. Ref BCA 8921820" class="w-full text-xs rounded-xl border-slate-300 py-2 focus:ring-orange-500 focus:border-orange-500">
                    </div>

                    <div class="pt-2 flex justify-end items-center gap-2">
                        <button @click="paidModalOpen = false" type="button" class="h-8 px-4 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">Batal</button>
                        <button type="submit" class="h-8 px-5 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold shadow-sm shadow-orange-500/20 transition inline-flex items-center justify-center">Tandai Lunas</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection
