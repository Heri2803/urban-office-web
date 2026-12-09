@extends('layouts.notarispanel')

@section('title', 'Daftar Berkas & Pesanan')
@section('page-title', 'Berkas & Pesanan Legalitas')
@section('page-subtitle', 'Kelola seluruh permohonan akta, sertifikasi, dan perizinan yang ditugaskan ke kantor Anda')

@section('content')
<div class="space-y-5">

    {{-- FILTER TABS & SEARCH BAR --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-3">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            
            {{-- Horizontal Filter Tabs --}}
            <div class="inline-flex items-center p-1 bg-slate-100/80 rounded-xl gap-1 overflow-x-auto max-w-full">
                <a href="{{ route('notarispanel.orders.index') }}"
                   class="h-8 px-3.5 inline-flex items-center justify-center rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ empty($filters['status']) || $filters['status'] === 'all' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua ({{ $statusCounts['all'] ?? 0 }})
                </a>
                <a href="{{ route('notarispanel.orders.index', ['status' => 'assigned']) }}"
                   class="h-8 px-3.5 inline-flex items-center justify-center rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ ($filters['status'] ?? '') === 'assigned' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Ditugaskan ({{ $statusCounts['assigned'] ?? 0 }})
                </a>
                <a href="{{ route('notarispanel.orders.index', ['status' => 'in_progress']) }}"
                   class="h-8 px-3.5 inline-flex items-center justify-center rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ ($filters['status'] ?? '') === 'in_progress' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Diproses ({{ $statusCounts['in_progress'] ?? 0 }})
                </a>
                <a href="{{ route('notarispanel.orders.index', ['status' => 'review']) }}"
                   class="h-8 px-3.5 inline-flex items-center justify-center rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ in_array(($filters['status'] ?? ''), ['review', 'waiting_approval']) ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Review ({{ $statusCounts['review'] ?? 0 }})
                </a>
                <a href="{{ route('notarispanel.orders.index', ['status' => 'completed']) }}"
                   class="h-8 px-3.5 inline-flex items-center justify-center rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ ($filters['status'] ?? '') === 'completed' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Selesai ({{ $statusCounts['completed'] ?? 0 }})
                </a>
            </div>

            {{-- Search Bar --}}
            <form method="GET" action="{{ route('notarispanel.orders.index') }}" class="flex items-center gap-2">
                @if(!empty($filters['status']))
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari no. order atau nama..."
                           class="w-full h-8 pl-8 pr-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 text-slate-800 transition">
                </div>
                <button type="submit" class="h-8 px-3.5 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 inline-flex items-center justify-center gap-1 whitespace-nowrap">
                    <span>Cari</span>
                </button>
            </form>

        </div>

    </div>

    {{-- ORDERS TABLE --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        @if($orders->isEmpty())
            <div class="p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 mx-auto flex items-center justify-center mb-3 border border-orange-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h4 class="text-sm font-bold text-slate-700 font-heading">Tidak Ada Berkas Ditemukan</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    Tidak ada berkas permohonan yang sesuai dengan filter atau kata kunci pencarian Anda.
                </p>
                @if(!empty($filters['search']) || !empty($filters['status']))
                    <a href="{{ route('notarispanel.orders.index') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-orange-600 hover:text-orange-700">
                        <span>Reset Filter</span> &rarr;
                    </a>
                @endif
            </div>
        @else
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600 border-collapse table-fixed min-w-[850px]">
                    <colgroup>
                        <col style="width: 18%;">
                        <col style="width: 17%;">
                        <col style="width: 20%;">
                        <col style="width: 12%;">
                        <col style="width: 15%;">
                        <col style="width: 11%;">
                        <col style="width: 85px;">
                    </colgroup>
                    <thead class="bg-slate-50/90 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-3.5 py-3 whitespace-nowrap">No. Order & Tanggal</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Layanan</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Pelanggan / Perusahaan</th>
                            <th class="px-3.5 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Dokumen</th>
                            <th class="px-3.5 py-3 text-right whitespace-nowrap">Fee Notaris</th>
                            <th class="px-3.5 py-3 text-center whitespace-nowrap">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($orders as $order)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-3.5 py-3 align-middle">
                                    <span class="font-mono font-bold text-slate-900 text-xs block truncate" title="{{ $order->order_number }}">{{ $order->order_number }}</span>
                                    <div class="text-[10px] text-slate-400 mt-0.5 whitespace-nowrap">
                                        {{ $order->created_at->format('d M Y, H:i') }}
                                    </div>
                                </td>
                                <td class="px-3.5 py-3 align-middle">
                                    <div class="font-bold text-slate-800 truncate" title="{{ $order->service->name ?? 'Layanan' }}">{{ $order->service->name ?? 'Layanan' }}</div>
                                    <span class="inline-block mt-0.5 text-[10px] px-1.5 py-0.2 rounded bg-orange-50 text-orange-700 font-semibold border border-orange-200/60 truncate max-w-full">
                                        {{ ucfirst(str_replace('_', ' ', $order->service->category ?? 'legalitas')) }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-3 align-middle">
                                    <div class="font-semibold text-slate-800 truncate" title="{{ $order->company_name ?: ($order->user->name ?? 'Client') }}">{{ $order->company_name ?: ($order->user->name ?? 'Client') }}</div>
                                    <div class="text-slate-400 text-[10px] truncate" title="{{ $order->user->email ?? '-' }}">{{ $order->user->email ?? '-' }}</div>
                                </td>
                                <td class="px-3.5 py-3 align-middle text-center whitespace-nowrap">
                                    @php
                                        $badgeClass = match($order->status) {
                                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'waiting_approval', 'review' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            'paid', 'assigned' => 'bg-orange-50 text-orange-700 border-orange-200',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                        $statusLabel = match($order->status) {
                                            'assigned' => 'Ditugaskan',
                                            'in_progress' => 'Diproses',
                                            'waiting_approval', 'review' => 'Review',
                                            'completed' => 'Selesai',
                                            'cancelled' => 'Batal',
                                            'paid' => 'Lunas',
                                            default => ucfirst(str_replace('_', ' ', $order->status)),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border whitespace-nowrap {{ $badgeClass }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-3 align-middle whitespace-nowrap">
                                    @php
                                        $inCount = $order->documents->where('document_type', 'input')->count();
                                        $outCount = $order->documents->where('document_type', 'output')->count();
                                    @endphp
                                    <div class="flex items-center gap-1.5 text-[10px]">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-medium" title="Dokumen Syarat Client">
                                            <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                                            </svg>
                                            {{ $inCount }} Syarat
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded {{ $outCount > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60' : 'bg-slate-50 text-slate-400' }} font-medium" title="Dokumen Hasil Legalitas">
                                            <svg class="w-3 h-3 {{ $outCount > 0 ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            {{ $outCount }} Hasil
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3.5 py-3 align-middle text-right whitespace-nowrap">
                                    @php
                                        $user = auth()->user();
                                        $isMyReferral = ($order->referral_user_id == $user->id) || (!empty($profile->referral_code) && $order->referral_code === $profile->referral_code);
                                        $refBonus = ($isMyReferral && $order->referral_fee_amount > 0) ? (float) $order->referral_fee_amount : 0;
                                        $totalNotarisFee = (float) $order->fee_notaris + $refBonus;
                                    @endphp
                                    <div class="font-mono font-bold text-slate-800 text-xs">
                                        Rp {{ number_format($totalNotarisFee, 0, ',', '.') }}
                                    </div>
                                    @if($refBonus > 0)
                                        <div class="text-[10px] text-emerald-600 font-semibold flex items-center justify-end gap-1">
                                            <span>+ Bonus Ref: Rp {{ number_format($refBonus, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3.5 py-3 align-middle text-center whitespace-nowrap">
                                    <a href="{{ route('notarispanel.orders.show', $order->id) }}"
                                       class="h-7 px-2.5 rounded-lg border border-orange-200/80 bg-orange-50 hover:bg-orange-500 text-orange-700 hover:text-white font-bold text-xs transition-all inline-flex items-center gap-1 shadow-xs active:scale-95 whitespace-nowrap">
                                        <span>Detail</span>
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination Links --}}
            <div class="p-3.5 border-t border-slate-100 flex items-center justify-between text-xs bg-slate-50/50">
                {{ $orders->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
