@extends('layouts.notarispanel')

@section('title', 'Dashboard')
@section('page-title', 'Ringkasan Kemitraan')
@section('page-subtitle', 'Pantau aktivitas pengerjaan berkas akta, perizinan, dan bagi hasil komisi Anda')

@section('content')
<div class="space-y-5" x-data="dashboardAnalytics()">

    {{-- TOP METRICS CARDS --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        
        {{-- Card 1: Pesanan Baru / Berjalan --}}
        <div class="rounded-2xl bg-white p-4 border border-slate-200/80 shadow-xs hover:shadow-sm transition group">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Berkas Berjalan</p>
                    <h3 class="text-2xl font-bold text-slate-900 font-heading mt-0.5">
                        {{ number_format($metrics['active_requests'] ?? 0) }}
                    </h3>
                    <p class="text-[11px] text-orange-600 mt-1 flex items-center gap-1 font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                        Perlu diproses / review
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 border border-orange-200/80 flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Total penugasan:</span>
                <span class="font-bold text-slate-700">{{ number_format($metrics['total_requests'] ?? 0) }} berkas</span>
            </div>
        </div>

        {{-- Card 2: Berkas Selesai --}}
        <div class="rounded-2xl bg-white p-4 border border-slate-200/80 shadow-xs hover:shadow-sm transition group">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Akta & Izin Selesai</p>
                    <h3 class="text-2xl font-bold text-slate-900 font-heading mt-0.5">
                        {{ number_format($metrics['completed_requests'] ?? 0) }}
                    </h3>
                    <p class="text-[11px] text-emerald-600 mt-1 flex items-center gap-1 font-semibold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        Legalitas disahkan
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200/80 flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Tingkat penyelesaian:</span>
                <span class="font-bold text-slate-700">
                    {{ ($metrics['total_requests'] ?? 0) > 0 ? round((($metrics['completed_requests'] ?? 0) / $metrics['total_requests']) * 100) : 100 }}%
                </span>
            </div>
        </div>

        {{-- Card 3: Saldo Siap Dicairkan (Orange Gradient) --}}
        <div class="rounded-2xl bg-gradient-to-br from-orange-500 via-orange-600 to-orange-700 text-white p-4 shadow-sm shadow-orange-500/20 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-orange-100">Saldo Komisi Siap Cair</p>
                    <h3 class="text-xl font-bold font-heading mt-0.5 tracking-tight text-white">
                        Rp {{ number_format($metrics['available_balance'] ?? 0, 0, ',', '.') }}
                    </h3>
                    <p class="text-[10px] text-orange-100 mt-1">
                        Skema: {{ $profile->commission_rate }}% bagi hasil bersih
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-white/20 text-white flex items-center justify-center backdrop-blur-xs shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-white/20 flex items-center justify-between">
                <span class="text-[10px] text-orange-100">Min. penarikan Rp 100rb</span>
                <a href="{{ route('notarispanel.payouts.index') }}" class="h-6 px-2.5 rounded-lg bg-white hover:bg-orange-50 text-orange-600 font-bold text-[11px] transition inline-flex items-center gap-1 active:scale-95 shadow-2xs">
                    <span>Tarik Dana</span> &rarr;
                </a>
            </div>
        </div>

        {{-- Card 4: Total Pendapatan Komisi --}}
        <div class="rounded-2xl bg-white p-4 border border-slate-200/80 shadow-xs hover:shadow-sm transition group">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Komisi Diterima</p>
                    <h3 class="text-xl font-bold text-slate-900 font-heading mt-0.5 tracking-tight">
                        Rp {{ number_format($metrics['total_earned'] ?? 0, 0, ',', '.') }}
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Sepanjang kemitraan
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-200/80 flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Sudah dicairkan:</span>
                <span class="font-bold text-emerald-600">Rp {{ number_format($metrics['paid_payouts'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>

    </div>

    {{-- SECTION: CHART & NOTARIS GUIDELINES --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        
        {{-- Chart Earnings (2 Columns) --}}
        <div class="lg:col-span-2 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 font-heading">Statistik Bagi Hasil Bulanan</h3>
                    <p class="text-xs text-slate-500">Performa penyelesaian berkas dan komisi tahun {{ date('Y') }}</p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700">
                    Tahun {{ date('Y') }}
                </span>
            </div>

            {{-- Dynamic Mini Bar Chart (Alpine powered) --}}
            <div class="space-y-3">
                <div class="grid grid-cols-12 gap-1.5 h-40 items-end pt-4 pb-2 border-b border-slate-100">
                    <template x-for="(amt, idx) in chartData.earnings" :key="idx">
                        <div class="flex flex-col items-center gap-1 group relative h-full justify-end">
                            {{-- Tooltip --}}
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity absolute -top-8 bg-slate-800 text-white text-[10px] rounded px-2 py-1 pointer-events-none whitespace-nowrap z-20 shadow-md">
                                <span x-text="formatRupiah(amt)"></span>
                            </div>
                            {{-- Bar --}}
                            <div class="w-full max-w-[24px] rounded-t-md transition-all duration-500 group-hover:brightness-110"
                                 :class="amt > 0 ? 'bg-gradient-to-t from-orange-500 to-orange-400' : 'bg-slate-100'"
                                 :style="`height: ${Math.max(8, (amt / maxEarning) * 100)}%`">
                            </div>
                            <span class="text-[9px] text-slate-400 font-medium truncate" x-text="chartData.months[idx]"></span>
                        </div>
                    </template>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded bg-orange-500"></span>
                        <span class="text-[11px]">Nominal komisi terselesaikan</span>
                    </div>
                    <span class="text-[11px] text-slate-400">*Diperbarui otomatis saat pesanan selesai</span>
                </div>
            </div>
        </div>

        {{-- Legal SLA & Workflow Guidelines (1 Column) --}}
        <div class="bg-slate-900 text-white rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-3.5">
                    <div class="p-1.5 rounded-lg bg-orange-500/20 border border-orange-500/30 text-orange-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold font-heading text-white uppercase tracking-wider">Standar Layanan (SLA)</h3>
                </div>

                <ul class="space-y-2.5 text-xs text-slate-300 leading-relaxed">
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 mt-1.5 shrink-0"></span>
                        <span><strong>Verifikasi Berkas:</strong> Periksa syarat KTP/NPWP pemohon dalam 1x24 jam.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 mt-1.5 shrink-0"></span>
                        <span><strong>Draft Akta:</strong> Unggah draf review untuk persetujuan Superadmin & Client.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 mt-1.5 shrink-0"></span>
                        <span><strong>Pengesahan Resmi:</strong> Unggah SK Kemenkumham / dokumen asli hasil legalitas.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 mt-1.5 shrink-0"></span>
                        <span><strong>Bagi Hasil Komisi:</strong> Komisi otomatis siap ditarik setelah berkas selesai.</span>
                    </li>
                </ul>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400">
                <span>Butuh bantuan tim legal?</span>
                <a href="mailto:legal@urbanoffice.co.id" class="text-orange-400 hover:text-orange-300 font-semibold">Hubungi Helpdesk</a>
            </div>
        </div>

    </div>

    {{-- SECTION: RECENT ASSIGNED ORDERS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading">Daftar Berkas Terbaru Ditugaskan</h3>
                <p class="text-xs text-slate-500">Berkas permohonan yang perlu Anda tangani</p>
            </div>
            <a href="{{ route('notarispanel.orders.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-orange-600 hover:text-orange-700">
                <span>Lihat Semua Berkas</span> &rarr;
            </a>
        </div>

        @if($recentOrders->isEmpty())
            <div class="p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 mx-auto flex items-center justify-center mb-2.5 border border-orange-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h4 class="text-sm font-bold text-slate-700 font-heading">Belum Ada Berkas Ditugaskan</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    Saat pesanan legalitas dialokasikan ke kantor notaris Anda, berkas akan muncul di sini.
                </p>
            </div>
        @else
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600 border-collapse table-fixed">
                    <colgroup>
                        <col style="width: 20%;">
                        <col style="width: 22%;">
                        <col style="width: 24%;">
                        <col style="width: 14%;">
                        <col style="width: 12%;">
                        <col style="width: 85px;">
                    </colgroup>
                    <thead class="bg-slate-50/90 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-3 py-3 whitespace-nowrap">No. Pesanan</th>
                            <th class="px-3 py-3 whitespace-nowrap">Layanan</th>
                            <th class="px-3 py-3 whitespace-nowrap">Pelanggan / Perusahaan</th>
                            <th class="px-3 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">Fee Notaris</th>
                            <th class="px-3 py-3 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($recentOrders as $order)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-3 py-2.5 align-middle">
                                    <span class="font-mono font-bold text-slate-900 text-xs block truncate" title="{{ $order->order_number }}">{{ $order->order_number }}</span>
                                    <div class="text-[10px] text-slate-400 font-sans font-normal mt-0.5">{{ $order->created_at->format('d M Y, H:i') }}</div>
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <div class="font-bold text-slate-800 truncate" title="{{ $order->service->name ?? 'Layanan Legalitas' }}">{{ $order->service->name ?? 'Layanan Legalitas' }}</div>
                                    <span class="inline-block mt-0.5 text-[10px] px-1.5 py-0.2 rounded bg-orange-50 text-orange-700 font-semibold border border-orange-200/60 truncate max-w-full">
                                        {{ ucfirst(str_replace('_', ' ', $order->service->category ?? 'legalitas')) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <div class="font-semibold text-slate-800 truncate" title="{{ $order->company_name ?: ($order->user->name ?? 'Client') }}">{{ $order->company_name ?: ($order->user->name ?? 'Client') }}</div>
                                    <div class="text-slate-400 text-[10px] truncate" title="{{ $order->user->email ?? '-' }}">{{ $order->user->email ?? '-' }}</div>
                                </td>
                                <td class="px-3 py-2.5 align-middle text-center">
                                    @php
                                        $badgeClass = match($order->status) {
                                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'waiting_approval', 'review' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            'paid', 'assigned' => 'bg-orange-50 text-orange-700 border-orange-200',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                        $statusLabel = \App\Constants\NotarisConstants::formatStatusLabel($order->status);
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border whitespace-nowrap {{ $badgeClass }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 align-middle text-right whitespace-nowrap">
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
                                <td class="px-3 py-2.5 align-middle text-center whitespace-nowrap">
                                    <a href="{{ route('notarispanel.orders.show', $order->id) }}"
                                       class="h-7 px-2.5 rounded-lg border border-orange-200/80 bg-orange-50 hover:bg-orange-500 text-orange-700 hover:text-white font-bold text-xs transition-all inline-flex items-center gap-1 shadow-xs active:scale-95 whitespace-nowrap">
                                        <span>Buka</span>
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
        @endif

    </div>

</div>
@endsection

@push('scripts')
<script>
    function dashboardAnalytics() {
        return {
            chartData: {
                months: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                earnings: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
            },
            maxEarning: 1000000,
            init() {
                fetch('{{ route("notarispanel.chart_data") }}')
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.earnings) {
                            this.chartData.earnings = data.earnings;
                            this.maxEarning = Math.max(...data.earnings, 1000000);
                        }
                    })
                    .catch(err => console.error('Error fetching chart data:', err));
            },
            formatRupiah(num) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
            }
        }
    }
</script>
@endpush
