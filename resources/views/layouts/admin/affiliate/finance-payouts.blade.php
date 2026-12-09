@extends('layouts.admin')

@section('title', 'Rekap & Payout Komisi Affiliate')

@section('content')
<div class="space-y-6" x-data="{ openPayoutModal: false, selectedAffiliate: null, selectedCommissions: [] }">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 text-xs font-semibold bg-emerald-100 text-emerald-700 rounded-full">Finance Access</span>
                <span class="text-xs text-gray-400">• Multi-Branch Payout Center</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mt-1">Rekapitulasi & Payout Komisi Affiliate</h1>
            <p class="text-sm text-gray-500 mt-0.5">Konfirmasi transfer hak komisi affiliate dengan upload bukti transfer resmi perbankan.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.finance.affiliate.rules') }}" class="inline-flex items-center px-4 py-2.5 bg-gray-100 text-gray-700 text-sm font-medium rounded-xl hover:bg-gray-200 transition">
                <i class="fa-solid fa-sliders mr-2"></i> Master Aturan Komisi
            </a>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white p-5 rounded-2xl border border-amber-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-amber-700 uppercase tracking-wider">Siap Dicairkan (Earned)</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-hourglass-half text-sm"></i>
                </div>
            </div>
            <div class="text-2xl font-extrabold text-gray-900 mt-3">Rp {{ number_format($totalEarned, 0, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-1">Transaksi telah settlement</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-emerald-700 uppercase tracking-wider">Total Sudah Dibayar (Paid)</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-check text-sm"></i>
                </div>
            </div>
            <div class="text-2xl font-extrabold text-gray-900 mt-3">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-1">Telah ditransfer & ada bukti bayar</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Menunggu Lunas (Pending)</span>
                <div class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 flex items-center justify-center">
                    <i class="fa-solid fa-clock text-sm"></i>
                </div>
            </div>
            <div class="text-2xl font-extrabold text-gray-900 mt-3">Rp {{ number_format($totalPending, 0, ',', '.') }}</div>
            <div class="text-xs text-gray-400 mt-1">Belum settlement di Midtrans</div>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="bg-white p-4 rounded-2xl border border-gray-200 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-gray-500">Filter Status:</span>
            <a href="{{ route('admin.finance.affiliate.payouts', ['status' => 'earned']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium {{ $status === 'earned' ? 'bg-amber-100 text-amber-800 font-bold' : 'text-gray-600 hover:bg-gray-100' }}">
                Siap Cair (Earned)
            </a>
            <a href="{{ route('admin.finance.affiliate.payouts', ['status' => 'paid']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium {{ $status === 'paid' ? 'bg-emerald-100 text-emerald-800 font-bold' : 'text-gray-600 hover:bg-gray-100' }}">
                Sudah Dibayar (Paid)
            </a>
            <a href="{{ route('admin.finance.affiliate.payouts', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium {{ $status === 'pending' ? 'bg-blue-100 text-blue-800 font-bold' : 'text-gray-600 hover:bg-gray-100' }}">
                Pending
            </a>
            <a href="{{ route('admin.finance.affiliate.payouts', ['status' => 'all']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium {{ $status === 'all' ? 'bg-gray-200 text-gray-900 font-bold' : 'text-gray-600 hover:bg-gray-100' }}">
                Semua
            </a>
        </div>
    </div>

    {{-- Table Data --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3.5">Affiliate User</th>
                        <th class="px-5 py-3.5">Invoice / Transaksi</th>
                        <th class="px-5 py-3.5">Cabang</th>
                        <th class="px-5 py-3.5">Nominal Transaksi</th>
                        <th class="px-5 py-3.5">Komisi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse($commissions as $comm)
                    <tr class="hover:bg-gray-50/70 transition">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-gray-900">{{ optional($comm->affiliateProfile->user)->name ?? 'User #'.$comm->affiliate_profile_id }}</div>
                            <div class="text-xs text-gray-500 font-mono mt-0.5">
                                {{ $comm->affiliateProfile->bank_name }}: {{ $comm->affiliateProfile->bank_account_number }}
                            </div>
                            <div class="text-[11px] text-gray-400">a.n. {{ $comm->affiliateProfile->bank_account_holder }}</div>
                        </td>
                        <td class="px-5 py-4">
                            @if($comm->invoice)
                                <a href="{{ route('admin.invoices.show', $comm->invoice_id) }}" class="text-indigo-600 font-medium hover:underline text-xs block">
                                    {{ $comm->invoice->invoice_number }}
                                </a>
                            @else
                                <span class="text-xs text-gray-400 font-mono">{{ $comm->transaction->order_id ?? '-' }}</span>
                            @endif
                            <div class="text-xs text-gray-500 mt-0.5">Sewa: {{ $comm->transaction->room_type ?? 'Ruang' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="text-xs font-medium text-gray-700">{{ optional($comm->location)->name ?? '-' }}</span>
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
                            <div class="text-[11px] text-gray-400">({{ number_format($comm->commission_percentage, 1) }}%)</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($comm->status === 'earned')
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 whitespace-nowrap">Siap Cair</span>
                            @elseif($comm->status === 'paid')
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 whitespace-nowrap">Sudah Dibayar</span>
                                @if($comm->paid_at)
                                    <div class="text-[10px] text-gray-400 mt-1">{{ $comm->paid_at->format('d/m/Y') }}</div>
                                @endif
                            @elseif($comm->status === 'pending')
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600 whitespace-nowrap">Pending Settlement</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-100 text-rose-800 whitespace-nowrap">Cancelled</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if($comm->status === 'earned')
                                <button @click="selectedAffiliate = {{ json_encode($comm->affiliateProfile) }}; selectedCommissions = [{{ $comm->id }}]; openPayoutModal = true"
                                    class="inline-flex items-center px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                                    <i class="fa-solid fa-money-bill-transfer mr-1.5"></i> Bayar
                                </button>
                            @elseif($comm->status === 'paid' && $comm->payout_proof_file)
                                <a href="{{ route('admin.finance.affiliate.payouts.proof', $comm->id) }}" target="_blank"
                                   class="inline-flex items-center px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium rounded-lg transition" title="Lihat Bukti Bayar">
                                    <i class="fa-solid fa-file-invoice text-emerald-600 mr-1.5"></i> Bukti Transfer
                                </a>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-400">
                            Tidak ada data komisi pada filter ini.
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

    {{-- MODAL PROSES BAYAR & UPLOAD BUKTI TRANSFER --}}
    <div x-show="openPayoutModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="openPayoutModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-bold text-gray-900">Proses Pembayaran Komisi Affiliate</h3>
                <button @click="openPayoutModal = false" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>

            {{-- Rekening Tujuan --}}
            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 text-xs space-y-1" x-if="selectedAffiliate">
                <div class="font-bold text-gray-700 uppercase tracking-wider mb-1">Rekening Tujuan Transfer:</div>
                <div class="text-gray-900 font-semibold" x-text="selectedAffiliate?.bank_name + ' - ' + selectedAffiliate?.bank_account_number"></div>
                <div class="text-gray-600" x-text="'Atas Nama: ' + selectedAffiliate?.bank_account_holder"></div>
            </div>

            <form action="{{ route('admin.finance.affiliate.payouts.process') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <template x-for="id in selectedCommissions">
                    <input type="hidden" name="commission_ids[]" :value="id">
                </template>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nomor Referensi Transfer / Ref ID *</label>
                    <input type="text" name="payment_reference" required placeholder="Contoh: TRF-20261002-8891" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Upload Bukti Transfer (Resmi Bank) *</label>
                    <input type="file" name="payout_proof" required accept="image/*,.pdf" class="w-full px-3 py-2 border rounded-xl text-xs text-gray-600 file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                    <p class="text-[11px] text-gray-400 mt-1">Format: JPG, PNG, atau PDF (Maks 5MB). Bukti ini akan dapat dilihat dan diunduh oleh affiliate.</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Catatan pembayaran..." class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="openPayoutModal = false" class="px-4 py-2 border rounded-xl text-sm text-gray-600 hover:bg-gray-50">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold hover:bg-emerald-700">Konfirmasi & Simpan Bukti</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
