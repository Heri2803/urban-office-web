{{-- resources/views/layouts/admin/notaris/orders.blade.php --}}
@extends('layouts.admin')

@section('title', 'Pesanan Layanan Legalitas - Finance Panel')

@section('content')
<div class="space-y-5 pb-12">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between text-xs font-medium shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold px-1 text-base leading-none">&times;</button>
        </div>
    @endif

    @if(session('info'))
        <div class="p-3.5 bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl flex items-center justify-between text-xs font-medium shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('info') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-blue-500 hover:text-blue-700 font-bold px-1 text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- Shared Header & Route Subnav --}}
    @include('layouts.admin.notaris.header')

    {{-- Metric Stat Cards (Compact & Refined) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        {{-- Total Kas Masuk Lunas --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kas Masuk (Lunas)</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-1.5 font-mono">Rp {{ number_format($metrics['total_revenue'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-emerald-600 font-medium mt-0.5">{{ $counts['paid'] ?? 0 }} transaksi terverifikasi</p>
        </div>

        {{-- Piutang Tertahan (Menunggu Bayar) --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Menunggu Bayar</span>
                <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-amber-600 mt-1.5 font-mono">Rp {{ number_format($metrics['total_pending'] ?? 0, 0, ',', '.') }}</p>
            <p class="text-[11px] text-amber-700/80 mt-0.5">{{ $counts['unpaid'] ?? 0 }} pesanan belum bayar</p>
        </div>

        {{-- Fee Notaris --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">Komisi Notaris</span>
                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-blue-600 mt-1.5 font-mono">Rp {{ number_format($metrics['total_notaris_fee'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-blue-700/80 mt-0.5">Hak bayar mitra notaris</p>
        </div>

        {{-- Fee Urban Office --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-orange-600 uppercase tracking-wider">Platform Margin Urban</span>
                <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-orange-600 mt-1.5 font-mono">Rp {{ number_format($metrics['total_platform_fee'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-orange-700/80 mt-0.5">Pendapatan bersih platform</p>
        </div>
    </div>

    {{-- Filter Bar & Search --}}
    <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        {{-- Status Filter Chips --}}
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="{{ route('admin.notaris.orders') }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ empty($status) || $status === 'all' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Semua ({{ $counts['all'] }})
            </a>
            <a href="{{ route('admin.notaris.orders', ['status' => 'unpaid']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'unpaid' ? 'bg-amber-50 text-amber-700 font-bold border border-amber-300' : 'text-amber-700 hover:bg-amber-50' }}">
                Menunggu Bayar ({{ $counts['unpaid'] ?? 0 }})
            </a>
            <a href="{{ route('admin.notaris.orders', ['status' => 'paid']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'paid' ? 'bg-emerald-50 text-emerald-700 font-bold border border-emerald-300' : 'text-emerald-700 hover:bg-emerald-50' }}">
                Lunas ({{ $counts['paid'] ?? 0 }})
            </a>
            <a href="{{ route('admin.notaris.orders', ['status' => 'in_progress']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'in_progress' ? 'bg-blue-50 text-blue-600 font-bold border border-blue-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Diproses ({{ $counts['in_progress'] }})
            </a>
            <a href="{{ route('admin.notaris.orders', ['status' => 'completed']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'completed' ? 'bg-emerald-50 text-emerald-600 font-bold border border-emerald-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Selesai ({{ $counts['completed'] }})
            </a>
            <a href="{{ route('admin.notaris.orders', ['status' => 'cancelled']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'cancelled' ? 'bg-rose-50 text-rose-600 font-bold border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Dibatalkan ({{ $counts['cancelled'] }})
            </a>
        </div>

        {{-- Search Input Form --}}
        <form method="GET" action="{{ route('admin.notaris.orders') }}" class="flex items-center gap-2">
            @if(!empty($status) && $status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative">
                <input 
                    type="text" 
                    name="search" 
                    value="{{ $search ?? '' }}" 
                    placeholder="Cari order / klien / notaris..." 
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
                <a href="{{ route('admin.notaris.orders') }}" class="text-xs text-slate-400 hover:text-orange-600 px-1 py-1 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- STREAMLINED TABLE (NO HORIZONTAL SCROLL OVERFLOW, 100% RESPONSIVE) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="w-full">
            <table class="w-full text-left text-xs text-slate-600 border-collapse table-fixed">
                <colgroup>
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                    <col style="width: 22%;">
                    <col style="width: 11%;">
                    <col style="width: 10%;">
                    <col style="width: 7%;">
                </colgroup>
                <thead class="bg-slate-50 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">No. Order & Klien</th>
                        <th class="py-3.5 px-4">Layanan & Lokasi</th>
                        <th class="py-3.5 px-4">Nilai & Alokasi Fee</th>
                        <th class="py-3.5 px-4 text-center">Pembayaran</th>
                        <th class="py-3.5 px-4 text-center">Penugasan</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        @php
                            $isPaid = ($order->payment_status === \App\Constants\NotarisConstants::PAYMENT_PAID);
                            $isCancelled = ($order->status === \App\Constants\NotarisConstants::STATUS_CANCELLED);

                            $orderJson = [
                                'id'                  => $order->id,
                                'request_number'      => $order->request_number,
                                'order_number'        => $order->order_number,
                                'created_at_fmt'      => $order->created_at ? $order->created_at->format('d M Y, H:i') : '-',
                                'paid_at_fmt'         => $order->paid_at ? $order->paid_at->format('d M Y, H:i') : null,
                                'service_name'        => $order->service->name ?? 'Layanan Legalitas',
                                'category_label'      => ucfirst(str_replace('_', ' ', $order->service->category ?? 'legalitas')),
                                'is_bundling'         => $order->isBundling(),
                                'contract_id'         => $order->contract_id,
                                'company_name'        => $order->company_name ?: ($order->applicant_name ?: ($order->user->name ?? 'Client')),
                                'client_name'         => $order->applicant_name ?: ($order->user->name ?? '-'),
                                'client_email'        => $order->user->email ?? '-',
                                'client_phone'        => $order->user->telephone ?? ($order->user->phone ?? '-'),
                                'branch_name'         => $order->branchLocation->name ?? 'Semua Lokasi / Mandiri',
                                'notes'               => $order->service_details ?? '-',
                                'gross_amount'        => (float) $order->gross_amount,
                                'notaris_fee'         => (float) $order->fee_notaris,
                                'urban_fee'           => (float) $order->urban_fee,
                                'official_fee'        => (float) ($order->official_fee_passthrough ?? 0),
                                'referral_code'       => $order->referral_code,
                                'referral_fee_amount' => (float) $order->referral_fee_amount,
                                'payment_status'      => $order->payment_status,
                                'payment_type'        => $order->payment_type ?? 'midtrans',
                                'midtrans_order_id'   => $order->midtrans_order_id,
                                'status'              => $order->status,
                                'notaris_profile_id'  => $order->notaris_profile_id,
                                'notaris_office_name' => $order->notarisProfile->office_name ?? null,
                                'notaris_pic_name'    => $order->notarisProfile->nama_lengkap ?? null,
                                'notaris_city'        => $order->notarisProfile->city ?? null,
                                'notaris_phone'       => $order->notarisProfile->no_hp ?? ($order->notarisProfile->user?->telephone ?? '-'),
                                'documents'           => $order->documents->map(fn($d) => [
                                    'id'            => $d->id,
                                    'name'          => $d->document_name,
                                    'status'        => $d->status,
                                    'type'          => $d->document_type,
                                    'download_url'  => route('customer.legalitas.documents.download', $d->id),
                                ]),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            {{-- Col 1: Order & Klien --}}
                            <td class="py-3.5 px-4 align-middle">
                                <span class="font-mono font-bold text-xs text-slate-900 block truncate" title="{{ $order->order_number }}">
                                    {{ $order->order_number }}
                                </span>
                                <div class="font-semibold text-slate-800 text-xs truncate mt-0.5" title="{{ $order->company_name ?: ($order->applicant_name ?: ($order->user->name ?? 'Klien')) }}">
                                    {{ $order->company_name ?: ($order->applicant_name ?: ($order->user->name ?? 'Klien')) }}
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5 truncate">
                                    {{ $order->created_at ? $order->created_at->format('d M Y, H:i') : '-' }} • {{ $order->user->email ?? '-' }}
                                </div>
                            </td>

                            {{-- Col 2: Layanan & Lokasi --}}
                            <td class="py-3.5 px-4 align-middle">
                                <p class="font-semibold text-slate-900 text-xs truncate" title="{{ $order->service->name ?? 'Layanan Legalitas' }}">
                                    {{ $order->service->name ?? 'Layanan Legalitas' }}
                                </p>
                                <div class="flex items-center gap-1 mt-1 flex-wrap">
                                    <span class="inline-block text-[9px] px-1.5 py-0.5 rounded-md bg-orange-50 text-orange-700 font-semibold border border-orange-200/60 truncate">
                                        {{ ucfirst(str_replace('_', ' ', $order->service->category ?? 'legalitas')) }}
                                    </span>
                                    <span class="inline-block text-[9px] px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium truncate max-w-[120px]" title="{{ $order->branchLocation->name ?? 'Mandiri' }}">
                                        {{ $order->branchLocation->name ?? 'Mandiri' }}
                                    </span>
                                </div>
                            </td>

                            {{-- Col 3: Nilai & Alokasi Fee --}}
                            <td class="py-3.5 px-4 align-middle">
                                <div class="font-mono font-bold text-slate-900 text-xs">
                                    Rp {{ number_format($order->total_package_price, 0, ',', '.') }}
                                </div>
                                <div class="flex items-center gap-2 mt-0.5 text-[10px] font-mono">
                                    <span class="text-blue-600 font-semibold" title="Hak Fee Notaris">
                                        Notaris: {{ number_format($order->notaris_fee / 1000, 0) }}k
                                    </span>
                                    <span class="text-slate-300">•</span>
                                    <span class="text-orange-600 font-semibold" title="Margin Urban Platform">
                                        Urban: {{ number_format($order->urban_fee / 1000, 0) }}k
                                    </span>
                                </div>
                            </td>

                            {{-- Col 4: Status Pembayaran --}}
                            <td class="py-3.5 px-4 text-center align-middle whitespace-nowrap">
                                @if($isPaid)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Lunas</span>
                                    </span>
                                @elseif($isCancelled)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span>Batal</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        <svg class="w-3 h-3 text-amber-600 shrink-0 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Menunggu</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Col 5: Status Penugasan --}}
                            <td class="py-3.5 px-4 text-center align-middle whitespace-nowrap">
                                @if(!$isPaid && !$isCancelled)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                        Belum Siap
                                    </span>
                                @elseif($isPaid && empty($order->notaris_profile_id) && !$isCancelled)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-800 border border-orange-200">
                                        Siap Ditugaskan
                                    </span>
                                @elseif($order->status === 'completed')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Selesai
                                    </span>
                                @elseif($order->status === 'in_progress')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        Diproses
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 truncate max-w-[100px]" title="{{ $order->notarisProfile->office_name ?? 'Ditugaskan' }}">
                                        {{ $order->notarisProfile ? Str::limit($order->notarisProfile->office_name, 12) : ucfirst($order->status ?? 'Draft') }}
                                    </span>
                                @endif
                            </td>

                            {{-- Col 6: Aksi (Icon-Only) --}}
                            <td class="py-3.5 px-4 text-center align-middle whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    {{-- Detail Modal Button --}}
                                    <button @click="$dispatch('open-legal-detail', {{ json_encode($orderJson) }})" 
                                            type="button" 
                                            title="Lihat Detail Lengkap Pesanan"
                                            class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 transition flex items-center justify-center shadow-2xs active:scale-95">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    {{-- Konfirmasi Bayar Manual (Jika Unpaid) --}}
                                    @if(!$isPaid && !$isCancelled)
                                        <button @click="$dispatch('open-legal-confirm-pay', {{ json_encode($orderJson) }})" 
                                                type="button" 
                                                title="Verifikasi Pembayaran Manual"
                                                class="w-8 h-8 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-500 text-emerald-700 hover:text-white transition flex items-center justify-center shadow-2xs active:scale-95">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada data pesanan legalitas yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 bg-slate-50/50">
            <div class="text-xs text-slate-500">
                Menampilkan <span class="font-semibold text-slate-700">{{ $orders->firstItem() ?? ($orders->count() > 0 ? 1 : 0) }}</span> - <span class="font-semibold text-slate-700">{{ $orders->lastItem() ?? $orders->count() }}</span> dari <span class="font-semibold text-slate-700">{{ $orders->total() }}</span> pesanan legalitas
            </div>
            @if($orders->hasPages())
                <div>
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('modals')
    {{-- ======================================================== --}}
    {{-- MODAL DETAIL LENGKAP PESANAN (PUSHED DIRECTLY TO BODY)   --}}
    {{-- ======================================================== --}}
    <div x-data="{
             detailModalOpen: false,
             selectedDetailOrder: null
         }"
         @open-legal-detail.window="selectedDetailOrder = $event.detail; detailModalOpen = true"
         x-show="detailModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70"
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="detailModalOpen = false">
        
        <div class="w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden"
             @click.away="detailModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-orange-500/20 text-orange-400 flex items-center justify-center border border-orange-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-sm text-white font-mono" x-text="selectedDetailOrder?.order_number || selectedDetailOrder?.request_number || '-'"></h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                  :class="selectedDetailOrder?.payment_status === 'paid' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'"
                                  x-text="selectedDetailOrder?.payment_status === 'paid' ? 'Lunas' : 'Menunggu Bayar'"></span>
                        </div>
                        <p class="text-[11px] text-slate-400" x-text="'Dibuat pada ' + (selectedDetailOrder?.created_at_fmt || '-')"></p>
                    </div>
                </div>
                <button @click="detailModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center text-sm transition">&times;</button>
            </div>

            <div class="p-6 space-y-5 overflow-y-auto flex-1 text-xs">
                {{-- Data Layanan & Usaha --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-orange-600 block" x-text="selectedDetailOrder?.category_label || 'Legalitas'"></span>
                            <h4 class="text-sm font-bold text-slate-900 mt-0.5" x-text="selectedDetailOrder?.service_name || '-'"></h4>
                        </div>
                        <template x-if="selectedDetailOrder?.contract_id">
                            <span class="inline-flex items-center gap-1 text-[10px] px-2 py-1 rounded-lg bg-blue-50 text-blue-700 font-semibold border border-blue-200">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span x-text="'Bundling VO #' + selectedDetailOrder?.contract_id"></span>
                            </span>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200/60">
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Nama Perusahaan / Merek Usaha</span>
                            <span class="font-bold text-slate-800 text-xs" x-text="selectedDetailOrder?.company_name || '-'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Afiliasi Cabang VO</span>
                            <span class="font-medium text-slate-800 text-xs" x-text="selectedDetailOrder?.branch_name || 'Mandiri'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Nama Pemohon (Sesuai KTP)</span>
                            <span class="font-bold text-slate-800 text-xs" x-text="selectedDetailOrder?.client_name || '-'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Email Akun</span>
                            <span class="font-medium text-slate-800 text-xs" x-text="selectedDetailOrder?.client_email || '-'"></span>
                        </div>
                    </div>

                    <template x-if="selectedDetailOrder?.notes && selectedDetailOrder?.notes !== '-'">
                        <div class="pt-2 border-t border-slate-200/60">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Catatan Tambahan / KBLI</span>
                            <p class="text-[11px] text-slate-700 italic mt-0.5" x-text="selectedDetailOrder?.notes"></p>
                        </div>
                    </template>
                </div>

                {{-- Card Finansial & Fee Breakdown --}}
                <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-3">
                    <h5 class="text-[11px] font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Rincian Pembayaran & Finansial</span>
                    </h5>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-[11px]">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 block font-semibold">Total Tagihan Klien</span>
                            <span class="font-mono font-bold text-slate-900 text-xs mt-0.5 block" x-text="'Rp ' + (selectedDetailOrder?.gross_amount || 0).toLocaleString('id-ID')"></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-blue-50 border border-blue-100">
                            <span class="text-[10px] text-blue-600 block font-semibold">Hak Fee Notaris</span>
                            <span class="font-mono font-bold text-blue-700 text-xs mt-0.5 block" x-text="'Rp ' + (selectedDetailOrder?.notaris_fee || 0).toLocaleString('id-ID')"></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-orange-50 border border-orange-100">
                            <span class="text-[10px] text-orange-600 block font-semibold">Margin Platform Urban</span>
                            <span class="font-mono font-bold text-orange-700 text-xs mt-0.5 block" x-text="'Rp ' + (selectedDetailOrder?.urban_fee || 0).toLocaleString('id-ID')"></span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Metode / Gateway:</span>
                        <span class="font-medium text-slate-800 uppercase" x-text="selectedDetailOrder?.payment_type || 'Midtrans Snap'"></span>
                    </div>
                    <template x-if="selectedDetailOrder?.paid_at_fmt">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500">Waktu Pembayaran Lunas:</span>
                            <span class="font-semibold text-emerald-700" x-text="selectedDetailOrder?.paid_at_fmt"></span>
                        </div>
                    </template>
                </div>

                {{-- Card Berkas Dokumen Persyaratan --}}
                <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <h5 class="text-[11px] font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span>Dokumen Persyaratan Pengajuan</span>
                        </h5>
                        <span class="text-[10px] text-slate-400" x-text="(selectedDetailOrder?.documents?.length || 0) + ' Berkas'"></span>
                    </div>

                    <template x-if="selectedDetailOrder?.documents && selectedDetailOrder?.documents?.length > 0">
                        <div class="space-y-2">
                            <template x-for="(doc, idx) in selectedDetailOrder?.documents" :key="doc.id">
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-800 text-xs truncate" x-text="doc.name"></p>
                                            <span class="text-[10px] font-medium"
                                                  :class="doc.status === 'approved' ? 'text-emerald-600' : (doc.status === 'rejected' ? 'text-rose-600' : 'text-amber-600')"
                                                  x-text="doc.status === 'approved' ? 'Terverifikasi' : (doc.status === 'rejected' ? 'Ditolak' : 'Menunggu Verifikasi')"></span>
                                        </div>
                                    </div>
                                    <a :href="doc.download_url" 
                                       target="_blank"
                                       class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 hover:border-orange-300 text-slate-700 hover:text-orange-600 font-semibold text-[11px] inline-flex items-center gap-1 shadow-2xs transition shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!selectedDetailOrder?.documents || selectedDetailOrder?.documents?.length === 0">
                        <p class="text-[11px] text-slate-400 italic text-center py-2">Belum ada berkas dokumen yang diunggah untuk order ini.</p>
                    </template>
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between shrink-0">
                <span class="text-[11px] text-slate-400">Urban Office Finance Management</span>
                <button @click="detailModalOpen = false" 
                        type="button" 
                        class="h-9 px-4 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition active:scale-95">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL KONFIRMASI PEMBAYARAN MANUAL (PUSHED DIRECTLY)     --}}
    {{-- ======================================================== --}}
    <div x-data="{
             confirmPayModalOpen: false,
             confirmPayOrder: null,
             confirmPaymentType: 'manual_transfer'
         }"
         @open-legal-confirm-pay.window="confirmPayOrder = $event.detail; confirmPaymentType = 'manual_transfer'; confirmPayModalOpen = true"
         x-show="confirmPayModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70"
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="confirmPayModalOpen = false">
        
        <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden"
             @click.away="confirmPayModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 bg-orange-50/70 border-b border-orange-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-orange-500/15 text-orange-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-sm text-orange-600">Verifikasi Bayar Lunas</h3>
                        <p class="text-[11px] text-slate-500">Catat pelunasan order legalitas</p>
                    </div>
                </div>
                <button @click="confirmPayModalOpen = false" class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm transition">&times;</button>
            </div>

            <form :action="'{{ url('/admin/notaris/orders') }}/' + (confirmPayOrder?.id || '') + '/confirm-payment'" 
                  method="POST" 
                  class="p-6 space-y-4 text-xs">
                @csrf

                <div class="p-3.5 rounded-2xl bg-orange-50/60 border border-orange-200/80 space-y-1.5">
                    <div class="flex justify-between items-center text-slate-600">
                        <span>No. Order:</span>
                        <span class="font-mono font-bold text-slate-900" x-text="confirmPayOrder?.order_number || confirmPayOrder?.request_number || '-'"></span>
                    </div>
                    <div class="flex justify-between items-center text-slate-600">
                        <span>Layanan:</span>
                        <span class="font-semibold text-slate-800 truncate max-w-[200px]" x-text="confirmPayOrder?.service_name || '-'"></span>
                    </div>
                    <div class="pt-1.5 border-t border-orange-200 flex justify-between items-center">
                        <span class="font-bold text-slate-700">Total Harus Dibayar:</span>
                        <span class="font-mono font-bold text-orange-600 text-sm" x-text="'Rp ' + (confirmPayOrder?.gross_amount || 0).toLocaleString('id-ID')"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Metode Penerimaan Dana:</label>
                    <select name="payment_type" x-model="confirmPaymentType" class="w-full h-10 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-orange-500">
                        <option value="manual_transfer">Transfer Bank (BCA / Mandiri / BRI Urban Office)</option>
                        <option value="cash">Kas Tunai / Cash di Kantor Cabang</option>
                        <option value="qris_manual">QRIS Statis / EDC Offline</option>
                    </select>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button @click="confirmPayModalOpen = false" type="button" class="h-9 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">Batal</button>
                    <button type="submit" class="h-9 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-sm shadow-orange-500/20 transition active:scale-95 inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Konfirmasi Lunas</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endpush
