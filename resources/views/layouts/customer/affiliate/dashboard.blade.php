@extends('layouts.app')

@section('content')
<div class="flex min-h-screen bg-gray-50 mb-12">
    <div class="flex-1 ml-0 md:ml-52 lg:ml-64 xl:ml-64 transition-all duration-300 p-4 sm:p-6 lg:p-8">
        <div class="max-w-6xl mx-auto space-y-6" x-data="{ copySuccess: false, openEditBank: {{ $errors->any() ? 'true' : 'false' }} }">

    {{-- Banner Link Referral --}}
    <div class="bg-gradient-to-r from-orange-600 to-amber-600 rounded-3xl p-6 md:p-8 text-white shadow-xl flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="space-y-2 max-w-xl text-center md:text-left">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/20 backdrop-blur-md text-white">
                <i class="fa-solid fa-circle-check text-emerald-300 mr-1.5"></i> Affiliate Aktif
            </span>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">Link Referral Affiliate Anda</h1>
            <p class="text-orange-100 text-xs md:text-sm">
                Bagikan link berikut. Calon penyewa yang mengklik link ini akan langsung dibawa ke formulir booking tanpa login di awal, dan komisi sewa otomatis menjadi milik Anda!
            </p>
        </div>

        {{-- Copy Link Box --}}
        <div class="w-full md:w-auto bg-white/10 backdrop-blur-md p-3.5 rounded-2xl border border-white/20 flex flex-col sm:flex-row items-center gap-2">
            <input type="text" readonly value="{{ $affiliate->referral_url }}" id="referralUrlInput" class="w-full sm:w-80 px-3.5 py-2 bg-white text-gray-800 text-xs font-mono font-medium rounded-xl border-none focus:outline-none shadow-inner">
            <button @click="navigator.clipboard.writeText('{{ $affiliate->referral_url }}'); copySuccess = true; setTimeout(() => copySuccess = false, 2500)"
                    class="w-full sm:w-auto px-4 py-2 bg-white text-orange-600 hover:bg-orange-50 font-bold text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                <i class="fa-solid" :class="copySuccess ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                <span x-text="copySuccess ? 'Tersalin!' : 'Salin Link'"></span>
            </button>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center gap-2 text-sm">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('info'))
        <div class="p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl flex items-center gap-2 text-sm">
            <i class="fa-solid fa-circle-info text-blue-600"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="flex items-center justify-between text-gray-400">
                <span class="text-xs font-semibold uppercase tracking-wider">Total Kunjungan</span>
                <i class="fa-solid fa-mouse-pointer text-sm"></i>
            </div>
            <div class="text-2xl font-extrabold text-gray-900 mt-2">{{ number_format($affiliate->total_clicks) }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Klik pada link referral Anda</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="flex items-center justify-between text-amber-500">
                <span class="text-xs font-semibold uppercase tracking-wider">Siap Cair (Earned)</span>
                <i class="fa-solid fa-wallet text-sm"></i>
            </div>
            <div class="text-2xl font-extrabold text-amber-600 mt-2">Rp {{ number_format($available, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Menunggu transfer dari Finance</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="flex items-center justify-between text-emerald-500">
                <span class="text-xs font-semibold uppercase tracking-wider">Sudah Diterima (Paid)</span>
                <i class="fa-solid fa-circle-check text-sm"></i>
            </div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-2">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Telah ditransfer ke rekening</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
            <div class="flex items-center justify-between text-gray-400">
                <span class="text-xs font-semibold uppercase tracking-wider">Pending Settlement</span>
                <i class="fa-solid fa-clock text-sm"></i>
            </div>
            <div class="text-2xl font-extrabold text-gray-600 mt-2">Rp {{ number_format($totalPending, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Menunggu pembayaran klien</div>
        </div>
    </div>

    {{-- Rekening Info & Table --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Info Rekening Bank --}}
        <div class="lg:col-span-1 bg-white p-6 rounded-3xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                <h3 class="font-bold text-gray-900 text-sm">Rekening Pencairan</h3>
                <button @click="openEditBank = true" class="text-orange-600 hover:text-orange-700 text-xs font-semibold">
                    <i class="fa-solid fa-pen-to-square"></i> Ubah
                </button>
            </div>
            <div class="space-y-2 text-xs">
                <div>
                    <div class="text-gray-400">Nama Bank:</div>
                    <div class="font-bold text-gray-900 text-sm mt-0.5">{{ $affiliate->bank_name }}</div>
                </div>
                <div>
                    <div class="text-gray-400">Nomor Rekening:</div>
                    <div class="font-mono font-bold text-gray-900 text-sm mt-0.5">{{ $affiliate->bank_account_number }}</div>
                </div>
                <div>
                    <div class="text-gray-400">Atas Nama:</div>
                    <div class="font-semibold text-gray-800 text-sm mt-0.5">{{ $affiliate->bank_account_holder }}</div>
                </div>
            </div>
            <div class="p-3 bg-gray-50 rounded-xl text-[11px] text-gray-500 leading-relaxed border border-gray-100">
                Finance akan mentransfer komisi yang berstatus <strong>Earned</strong> secara berkala ke rekening ini dan menyertakan bukti transfer digital.
            </div>
        </div>

        {{-- Riwayat Transaksi Referral --}}
        <div class="lg:col-span-2 bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-gray-200 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 text-sm">Riwayat Transaksi Referral</h3>
                <span class="text-xs text-gray-400">Total: {{ $commissions->total() }} Transaksi</span>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full min-w-[560px] text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 text-[11px] uppercase tracking-wider border-b border-gray-200">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">Layanan</th>
                            <th class="px-5 py-3 whitespace-nowrap">Cabang</th>
                            <th class="px-5 py-3 whitespace-nowrap">Komisi Anda</th>
                            <th class="px-5 py-3 whitespace-nowrap text-center">Status</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">Bukti Transfer</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700 text-xs">
                        @forelse($commissions as $comm)
                        <tr class="hover:bg-gray-50/70 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-gray-900">{{ $comm->transaction->room_type ?? 'Sewa Ruangan' }}</div>
                                <div class="text-[11px] text-gray-400">{{ $comm->created_at ? $comm->created_at->format('d M Y') : '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-medium text-gray-700">{{ optional($comm->location)->name ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-emerald-600 text-sm">Rp {{ number_format($comm->commission_amount, 0, ',', '.') }}</div>
                                <div class="text-[10px] text-gray-400">({{ number_format($comm->commission_percentage, 1) }}%)</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                @if($comm->status === 'earned')
                                    <span class="inline-flex items-center justify-center px-3 py-1 text-[11px] font-bold rounded-full bg-amber-100 text-amber-800 whitespace-nowrap tracking-wide">
                                        Siap Cair
                                    </span>
                                @elseif($comm->status === 'paid')
                                    <span class="inline-flex items-center justify-center px-3 py-1 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-800 whitespace-nowrap tracking-wide">
                                        Sudah Ditransfer
                                    </span>
                                @elseif($comm->status === 'pending')
                                    <span class="inline-flex items-center justify-center px-3 py-1 text-[11px] font-bold rounded-full bg-gray-100 text-gray-600 whitespace-nowrap tracking-wide">
                                        Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center px-3 py-1 text-[11px] font-bold rounded-full bg-rose-100 text-rose-800 whitespace-nowrap tracking-wide">
                                        Batal
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($comm->status === 'paid' && $comm->payout_proof_file)
                                    <a href="{{ route('customer.affiliate.proof', $comm->id) }}" target="_blank"
                                       class="inline-flex items-center px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold rounded-lg text-xs transition">
                                        <i class="fa-solid fa-file-invoice mr-1 text-emerald-600"></i> Bukti Bayar
                                    </a>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400 text-xs">
                                Belum ada transaksi dari link referral Anda. Bagikan link Anda untuk mulai mendapatkan komisi!
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-gray-100">
                {{ $commissions->links() }}
            </div>
        </div>

    </div>

    {{-- MODAL UBAH REKENING --}}
    <div x-show="openEditBank" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="openEditBank = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-base font-bold text-gray-900">Ubah Rekening Pencairan</h3>
                <button @click="openEditBank = false" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form action="{{ route('customer.affiliate.update-bank') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Bank *</label>
                    <input type="text" name="bank_name" required value="{{ old('bank_name', $affiliate->bank_name) }}" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    @error('bank_name')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nomor Rekening *</label>
                    <input type="text" 
                           name="bank_account_number" 
                           required 
                           inputmode="numeric" 
                           pattern="[0-9]+"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                           value="{{ old('bank_account_number', $affiliate->bank_account_number) }}" 
                           placeholder="Contoh: 1234567890" 
                           class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none font-mono">
                    <p class="text-[11px] text-gray-500 mt-1">Hanya masukkan angka tanpa spasi atau huruf.</p>
                    @error('bank_account_number')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Pemilik Rekening *</label>
                    <input type="text" name="bank_account_holder" required value="{{ old('bank_account_holder', $affiliate->bank_account_holder) }}" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    @error('bank_account_holder')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="openEditBank = false" class="px-4 py-2 border rounded-xl text-xs text-gray-600 hover:bg-gray-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-xl text-xs font-bold hover:bg-orange-700 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

        </div>
    </div>
</div>
@endsection
