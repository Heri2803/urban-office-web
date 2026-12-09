@extends('layouts.admin')

@section('title', 'Monitoring Komisi Affiliate Cabang')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 text-xs font-semibold bg-orange-100 text-orange-700 rounded-full">Cabang: {{ auth()->user()->location->name ?? 'Semua Cabang' }}</span>
                <span class="text-xs text-gray-400">• Affiliate Leads Tracking</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mt-1">Monitoring Komisi Affiliate</h1>
            <p class="text-sm text-gray-500 mt-0.5">Daftar transaksi yang dihasilkan dari referral affiliate dan status invoice terkait di cabang Anda.</p>
        </div>
        @if(auth()->user() && in_array(auth()->user()->role, ['finance', 'superadmin'], true))
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.finance.affiliate.rules') }}" class="inline-flex items-center px-4 py-2.5 bg-gray-100 text-gray-700 text-sm font-medium rounded-xl hover:bg-gray-200 transition">
                <i class="fa-solid fa-sliders mr-2"></i> Master Aturan
            </a>
            <a href="{{ route('admin.finance.affiliate.payouts') }}" class="inline-flex items-center px-4 py-2.5 bg-orange-600 text-white text-sm font-medium rounded-xl hover:bg-orange-700 shadow-sm transition">
                <i class="fa-solid fa-money-bill-transfer mr-2"></i> Rekap Payout
            </a>
        </div>
        @endif
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Komisi Siap Cair (Earned)</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-2">Rp {{ number_format($totalEarned, 0, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-1">Transaksi terverifikasi & lunas</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Sudah Dibayar (Paid)</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-2">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-1">Telah ditransfer oleh Finance</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Pending Settlement</div>
            <div class="text-2xl font-extrabold text-gray-500 mt-2">Rp {{ number_format($totalPending, 0, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-1">Menunggu pembayaran klien</div>
        </div>
    </div>

    {{-- Table & Filter --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex flex-wrap justify-between items-center gap-4">
            <form action="{{ route('admin.affiliates.monitoring') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari invoice / nama..." class="px-3.5 py-1.5 border rounded-xl text-xs focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <select name="status" class="px-3 py-1.5 border rounded-xl text-xs text-gray-700 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    <option value="all">Semua Status</option>
                    <option value="earned" {{ request('status') === 'earned' ? 'selected' : '' }}>Siap Cair (Earned)</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Sudah Dibayar (Paid)</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                </select>
                <button type="submit" class="px-3.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-xl">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
            </form>
            <span class="text-xs text-gray-500 font-medium">Total: {{ $commissions->total() }} Data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3.5">Affiliate User</th>
                        <th class="px-5 py-3.5">Nomor Invoice</th>
                        <th class="px-5 py-3.5">Layanan Disewa</th>
                        <th class="px-5 py-3.5">Nilai Transaksi</th>
                        <th class="px-5 py-3.5">Hak Komisi</th>
                        <th class="px-5 py-3.5">Status Payout</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse($commissions as $comm)
                    <tr class="hover:bg-gray-50/70 transition">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-gray-900">{{ optional($comm->affiliateProfile->user)->name ?? 'User #'.$comm->affiliate_profile_id }}</div>
                            <div class="text-xs text-gray-400">{{ optional($comm->affiliateProfile->user)->email ?? '-' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            @if($comm->invoice)
                                <a href="{{ route('admin.invoices.show', $comm->invoice_id) }}" class="text-indigo-600 font-semibold hover:underline text-xs inline-flex items-center gap-1">
                                    <i class="fa-solid fa-file-invoice"></i> {{ $comm->invoice->invoice_number }}
                                </a>
                            @else
                                <span class="text-xs text-gray-400 font-mono">{{ $comm->transaction->order_id ?? '-' }}</span>
                            @endif
                            <div class="text-[11px] text-gray-400 mt-0.5">Penyewa: {{ $comm->transaction->nama_lengkap ?? 'Klien' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="text-xs font-medium text-gray-800">{{ $comm->transaction->room_type ?? 'Ruang' }}</span>
                            <div class="text-[11px] text-gray-400">{{ optional($comm->location)->name ?? '' }}</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="text-xs font-semibold text-gray-900">Rp {{ number_format($comm->gross_amount, 0, ',', '.') }}</div>
                            @if($comm->transaction && $comm->transaction->deposit > 0)
                                <div class="text-[10px] text-gray-400 font-normal">
                                    (Ekskl. Deposit Rp {{ number_format($comm->transaction->deposit, 0, ',', '.') }})
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="font-bold text-emerald-600 text-sm">Rp {{ number_format($comm->commission_amount, 0, ',', '.') }}</div>
                            <div class="text-[11px] text-gray-400">Rate: {{ number_format($comm->commission_percentage, 1) }}%</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($comm->status === 'earned')
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 whitespace-nowrap">Siap Cair</span>
                            @elseif($comm->status === 'paid')
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 whitespace-nowrap">Sudah Dibayar</span>
                            @elseif($comm->status === 'pending')
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600 whitespace-nowrap">Pending</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-100 text-rose-800 whitespace-nowrap">Batal</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-400">
                            Belum ada transaksi affiliate di cabang ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200">
            {{ $commissions->links() }}
        </div>
    </div>

</div>
@endsection
