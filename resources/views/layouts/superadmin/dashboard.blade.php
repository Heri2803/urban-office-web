@extends('layouts.superadmin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Super Admin')

@section('content')
<div class="space-y-6">

    {{-- ============ PERIODE FILTER BAR ============ --}}
    <form method="GET" action="{{ route('superadmin.dashboard') }}" x-data="{ period: '{{ $periodType }}' }" class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="p-2 bg-indigo-50 text-indigo-600 rounded-lg text-xl">🗓️</span>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Filter Periode Dashboard</h2>
                    <p class="text-xs text-gray-500">Statistik aktif untuk: <strong class="text-indigo-600 font-semibold">{{ $periodLabel }}</strong></p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Quick Period Dropdown --}}
                <select name="period" x-model="period" class="rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 py-1.5 px-3 bg-gray-50 font-medium text-gray-700">
                    <option value="all_time">Semua Periode (All-Time)</option>
                    <option value="this_month">Bulan Ini ({{ \Illuminate\Support\Carbon::now()->translatedFormat('F Y') }})</option>
                    <option value="last_month">Bulan Lalu ({{ \Illuminate\Support\Carbon::now()->subMonth()->translatedFormat('F Y') }})</option>
                    <option value="this_year">Tahun Ini ({{ \Illuminate\Support\Carbon::now()->year }})</option>
                    <option value="custom">Pilih Bulan & Tahun...</option>
                </select>

                {{-- Custom Month/Year Inputs --}}
                <div x-show="period === 'custom'" x-cloak class="flex items-center gap-2">
                    <select name="month" class="rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 py-1.5 px-2 bg-gray-50">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
                                {{ \Illuminate\Support\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>

                    <select name="year" class="rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 py-1.5 px-2 bg-gray-50">
                        @foreach(range(\Illuminate\Support\Carbon::now()->year, 2023) as $y)
                            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Submit & Reset Buttons --}}
                <button type="submit" class="px-4 py-1.5 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 transition shadow-sm">
                    Terapkan Filter
                </button>

                @if(request()->has('period') && request('period') !== 'all_time')
                    <a href="{{ route('superadmin.dashboard') }}" class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50 transition">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- ============ STAT CARDS (ALL-TIME + PERIODE AKTIF) ============ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        {{-- Total Revenue --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-gray-700">Revenue (Settlement)</span>
                <span class="w-9 h-9 flex items-center justify-center rounded-lg bg-green-50 text-green-600">💰</span>
            </div>
            <p class="mt-3 text-2xl font-bold text-gray-900">Rp {{ number_format($stats['filteredRevenue'], 0, ',', '.') }}</p>
            <div class="mt-2 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-400">All-Time:</span>
                <span class="font-semibold text-green-700 bg-green-50 px-2 py-0.5 rounded">Rp {{ number_format($stats['totalRevenueAllTime'], 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Total Bookings --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-gray-700">Booking (All Time)</span>
                <span class="w-9 h-9 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600">📅</span>
            </div>
            <p class="mt-3 text-2xl font-bold text-gray-900">{{ number_format($stats['totalAllBookingsCount'], 0, ',', '.') }}</p>
            <div class="mt-2 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-blue-600 font-semibold">{{ $stats['totalBookingsAllTime'] }} settlement</span>
                <span class="text-amber-600 font-medium">{{ $stats['totalPendingAllTime'] }} pending</span>
            </div>
        </div>

        {{-- Active Admins --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-500">Admin Receptionist</span>
                <span class="w-9 h-9 flex items-center justify-center rounded-lg bg-purple-50 text-purple-600">👥</span>
            </div>
            <p class="mt-3 text-2xl font-bold text-gray-900">{{ $stats['activeAdmins'] }} <span class="text-sm font-normal text-gray-500">/ {{ $stats['totalAdmins'] }}</span></p>
            <div class="mt-2 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-purple-700 bg-purple-50 px-2 py-0.5 rounded font-medium">● {{ $stats['activeAdmins'] }} Akun Aktif</span>
                <span class="text-gray-400">Receptionist</span>
            </div>
        </div>

        {{-- Branches --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-500">Total Cabang</span>
                <span class="w-9 h-9 flex items-center justify-center rounded-lg bg-amber-50 text-amber-600">🏢</span>
            </div>
            <p class="mt-3 text-2xl font-bold text-gray-900">{{ $stats['totalBranches'] }}</p>
            <div class="mt-2 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded font-medium">{{ $stats['activeBranches'] }} Operasional</span>
                <span class="text-gray-400">Lokasi</span>
            </div>
        </div>
    </div>

    {{-- ============ CHARTS (SIDE BY SIDE 2 KOLOM) ============ --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Chart 1: Revenue per Cabang --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Revenue per Cabang</h3>
            <div class="h-64"><canvas id="revenuePerBranchChart"></canvas></div>
        </div>

        {{-- Chart 2: Tren Booking (6 Bulan Terakhir) --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Tren Booking (6 Bulan Terakhir)</h3>
            <div class="h-64"><canvas id="bookingTrendChart"></canvas></div>
        </div>
    </div>

    {{-- ============ TOP BRANCHES + QUICK STATS ============ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Top Performing Branches --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">🏆 Top Cabang (Revenue)</h3>
            <ul class="space-y-3">
                @forelse($topBranches as $i => $b)
                    <li class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-6 flex items-center justify-center rounded-full text-xs font-bold
                                {{ $i === 0 ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-500' }}">{{ $i + 1 }}</span>
                            <span class="text-sm text-gray-700">{{ $b['name'] }}</span>
                        </div>
                        <span class="text-sm font-semibold text-gray-900">Rp {{ number_format($b['revenue'], 0, ',', '.') }}</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-400">Belum ada data.</li>
                @endforelse
            </ul>
        </div>

        {{-- Branch Quick Stats (tabel) --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-5 shadow-sm overflow-x-auto">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Statistik per Cabang</h3>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-400 border-b border-gray-100">
                        <th class="pb-2 font-medium">Cabang</th>
                        <th class="pb-2 font-medium">Kota</th>
                        <th class="pb-2 font-medium text-center">Room</th>
                        <th class="pb-2 font-medium text-center">Booking</th>
                        <th class="pb-2 font-medium text-center">Okupansi</th>
                        <th class="pb-2 font-medium text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($branchStats as $b)
                        <tr>
                            <td class="py-2.5 font-medium text-gray-800">{{ $b['name'] }}</td>
                            <td class="py-2.5 text-gray-500">{{ $b['city'] ?? '-' }}</td>
                            <td class="py-2.5 text-center text-gray-600">{{ $b['rooms'] }}</td>
                            <td class="py-2.5 text-center text-gray-600">{{ $b['bookings'] }}</td>
                            <td class="py-2.5 text-center">
                                <span class="inline-block px-2 py-0.5 rounded-full text-xs
                                    {{ $b['occupancy'] >= 60 ? 'bg-green-50 text-green-600' : ($b['occupancy'] > 0 ? 'bg-amber-50 text-amber-600' : 'bg-gray-50 text-gray-400') }}">
                                    {{ $b['occupancy'] }}%
                                </span>
                            </td>
                            <td class="py-2.5 text-right font-semibold text-gray-900">Rp {{ number_format($b['revenue'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-center text-gray-400">Belum ada cabang.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="mt-3 text-xs text-gray-400">Okupansi = room unik yang dibooking bulan ini ÷ total room.</p>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rupiah = (v) => 'Rp ' + Number(v).toLocaleString('id-ID');

    // Revenue per Branch (bar)
    new Chart(document.getElementById('revenuePerBranchChart'), {
        type: 'bar',
        data: {
            labels: @json($revenuePerBranch['labels']),
            datasets: [{
                label: 'Revenue',
                data: @json($revenuePerBranch['data']),
                backgroundColor: '#3b82f6',
                borderRadius: 6,
                maxBarThickness: 48,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => rupiah(c.parsed.y) } }
            },
            scales: { y: { beginAtZero: true, ticks: { callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID') } } }
        }
    });

    // Booking Trend (line)
    new Chart(document.getElementById('bookingTrendChart'), {
        type: 'line',
        data: {
            labels: @json($bookingTrends['labels']),
            datasets: [{
                label: 'Booking',
                data: @json($bookingTrends['data']),
                borderColor: '#8b5cf6',
                backgroundColor: 'rgba(139,92,246,0.1)',
                fill: true, tension: 0.35, pointRadius: 3,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>
@endpush
