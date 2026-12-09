@extends('layouts.superadmin')

@section('title', 'Manajemen Rekanan Notaris')

@section('content')
<div x-data="{ addModalOpen: false, editModalOpen: false, selectedNotaris: {} }" class="space-y-6">

    {{-- HEADER SECTION --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 font-heading">Manajemen Rekanan Notaris</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola kemitraan kantor notaris rekanan terpusat Urban Office</p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="addModalOpen = true"
                    type="button"
                    class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 shadow-sm shadow-orange-500/20 active:scale-95 h-9 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Rekanan Notaris</span>
            </button>
        </div>
    </div>

    {{-- METRICS SUMMARY --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 p-4">
            <p class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Total Rekanan</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($counts['all']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 p-4">
            <p class="text-[11px] text-emerald-600 font-bold uppercase tracking-wider">Rekanan Aktif</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($counts['approved']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 p-4">
            <p class="text-[11px] text-amber-600 font-bold uppercase tracking-wider">Menunggu Review</p>
            <p class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($counts['pending']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 p-4">
            <p class="text-[11px] text-rose-600 font-bold uppercase tracking-wider">Ditangguhkan</p>
            <p class="text-2xl font-bold text-rose-700 mt-1">{{ number_format($counts['suspended']) }}</p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-1.5 flex-wrap">
            <a href="{{ route('superadmin.notaris.all') }}" class="px-3.5 py-1.5 rounded-xl text-xs transition {{ empty($status) || $status === 'all' ? 'bg-orange-500 text-white font-bold shadow-sm shadow-orange-500/20' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }}">
                Semua ({{ $counts['all'] }})
            </a>
            <a href="{{ route('superadmin.notaris.all', ['status' => 'approved']) }}" class="px-3.5 py-1.5 rounded-xl text-xs transition {{ $status === 'approved' ? 'bg-orange-500 text-white font-bold shadow-sm shadow-orange-500/20' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }}">
                Aktif ({{ $counts['approved'] }})
            </a>
            <a href="{{ route('superadmin.notaris.all', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-xl text-xs transition {{ $status === 'pending' ? 'bg-orange-500 text-white font-bold shadow-sm shadow-orange-500/20' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }}">
                Menunggu ({{ $counts['pending'] }})
            </a>
            <a href="{{ route('superadmin.notaris.all', ['status' => 'suspended']) }}" class="px-3.5 py-1.5 rounded-xl text-xs transition {{ $status === 'suspended' ? 'bg-orange-500 text-white font-bold shadow-sm shadow-orange-500/20' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }}">
                Ditangguhkan ({{ $counts['suspended'] }})
            </a>
        </div>

        <form method="GET" action="{{ route('superadmin.notaris.all') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama / SK / kota..." class="text-xs rounded-xl border border-slate-200 bg-slate-50/70 py-2 px-3 focus:outline-none focus:border-orange-500 text-slate-700 w-52 sm:w-64">
            <button type="submit" class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition shadow-sm shadow-orange-500/20 active:scale-95 shrink-0 inline-flex items-center justify-center">Cari</button>
            @if(!empty($search) || (!empty($status) && $status !== 'all'))
                <a href="{{ route('superadmin.notaris.all') }}" class="text-xs text-slate-500 hover:text-orange-600 font-semibold px-1 py-1 transition">Reset</a>
            @endif
        </form>
    </div>

    {{-- TABLE --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 border-collapse">
                <thead class="bg-slate-50/90 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Kantor & Notaris</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">No. SK Kemenkumham</th>
                        <th class="px-5 py-3.5">Kota / Wilayah</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Bagi Hasil %</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Saldo Siap Cair</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-5 py-3.5 text-center whitespace-nowrap">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($notarisList as $item)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-4 align-middle">
                                <div class="font-bold text-slate-900 text-sm">{{ $item->office_name }}</div>
                                <div class="text-slate-500 text-xs">{{ $item->user->name ?? '-' }} ({{ $item->user->email ?? '-' }})</div>
                                <div class="text-slate-400 font-mono text-[11px] mt-0.5">Ref: <span class="font-bold text-slate-700">{{ $item->referral_code }}</span></div>
                            </td>
                            <td class="px-5 py-4 align-middle font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ $item->sk_number }}
                            </td>
                            <td class="px-5 py-4 align-middle font-medium text-slate-700">
                                {{ $item->city }}
                            </td>
                            <td class="px-5 py-4 align-middle font-bold text-orange-600 whitespace-nowrap">
                                {{ $item->commission_rate }}%
                            </td>
                            <td class="px-5 py-4 align-middle font-mono font-bold text-emerald-700 whitespace-nowrap">
                                Rp {{ number_format($item->available_balance, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 align-middle whitespace-nowrap">
                                @php
                                    $badge = match($item->status) {
                                        'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'suspended' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-50 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 align-middle text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5 flex-nowrap">
                                    {{-- TOMBOL EDIT PROFIL & KOMISI --}}
                                    <button type="button" 
                                            @click="selectedNotaris = {
                                                id: {{ $item->id }},
                                                office_name: '{{ addslashes($item->office_name) }}',
                                                sk_number: '{{ addslashes($item->sk_number) }}',
                                                phone: '{{ addslashes($item->phone ?? '') }}',
                                                city: '{{ addslashes($item->city ?? '') }}',
                                                commission_rate: '{{ $item->commission_rate }}',
                                                referral_commission_percentage: '{{ $item->referral_commission_percentage ?? 10 }}',
                                                office_address: '{{ addslashes($item->office_address ?? '') }}',
                                                bank_name: '{{ addslashes($item->bank_name ?? '') }}',
                                                bank_account_number: '{{ addslashes($item->bank_account_number ?? '') }}',
                                                bank_account_holder: '{{ addslashes($item->bank_account_holder ?? '') }}',
                                                status: '{{ $item->status }}'
                                            }; editModalOpen = true;"
                                            class="whitespace-nowrap px-3 py-1.5 bg-slate-100 hover:bg-orange-50 hover:text-orange-600 text-slate-700 rounded-lg text-xs font-bold transition active:scale-95 h-8 inline-flex items-center gap-1 shadow-2xs cursor-pointer"
                                            title="Ubah Data & Persentase Komisi">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit</span>
                                    </button>

                                    @if($item->status === 'pending')
                                        <form method="POST" action="{{ route('superadmin.notaris.status', $item->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="whitespace-nowrap px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-xs transition active:scale-95 h-8 inline-flex items-center">Setujui</button>
                                        </form>
                                    @endif

                                    @if($item->status === 'approved')
                                        <form method="POST" action="{{ route('superadmin.notaris.status', $item->id) }}" class="inline" onsubmit="return confirm('Tangguhkan akun notaris ini?')">
                                            @csrf
                                            <input type="hidden" name="status" value="suspended">
                                            <button type="submit" class="whitespace-nowrap px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold shadow-xs transition active:scale-95 h-8 inline-flex items-center">Suspend</button>
                                        </form>
                                    @elseif($item->status === 'suspended')
                                        <form method="POST" action="{{ route('superadmin.notaris.status', $item->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="whitespace-nowrap px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-xs transition active:scale-95 h-8 inline-flex items-center">Aktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400 font-medium">
                                Tidak ada data rekanan notaris.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            {{ $notarisList->withQueryString()->links() }}
        </div>
    </div>

    {{-- MODAL TAMBAH REKANAN NOTARIS --}}
    <template x-teleport="body">
        <div x-show="addModalOpen" x-cloak style="display: none;" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @keydown.escape.window="addModalOpen = false">
            <div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" @click.away="addModalOpen = false">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <h3 class="font-bold text-sm font-heading flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        Tambah Rekanan Notaris Baru
                    </h3>
                    <button @click="addModalOpen = false" class="text-slate-400 hover:text-white text-lg leading-none">&times;</button>
                </div>
                <form method="POST" action="{{ route('superadmin.notaris.store') }}" class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Notaris: *</label>
                            <input type="text" name="name" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email Akun: *</label>
                            <input type="email" name="email" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Password Awal: *</label>
                            <input type="password" name="password" required minlength="6" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kantor / Nama Resmi: *</label>
                            <input type="text" name="office_name" required placeholder="Contoh: Kantor Notaris & PPAT Ahmad, S.H., M.Kn." class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SK Kemenkumham: *</label>
                            <input type="text" name="sk_number" required placeholder="AHU-00123.AH.02.01" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp: *</label>
                            <input type="text" name="phone" required placeholder="08123456789" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah Kerja: *</label>
                            <input type="text" name="city" required placeholder="Contoh: Jakarta Selatan" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Kantor: *</label>
                        <textarea name="office_address" rows="2" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:outline-none focus:border-orange-500"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-3.5 bg-orange-50/60 rounded-xl border border-orange-200/80">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-bold text-orange-950">Komisi Jasa Berkas (%): *</label>
                                <span class="text-xs font-bold text-orange-600">Default: 70 - 80%</span>
                            </div>
                            <input type="number" step="0.5" min="0" max="100" name="commission_rate" value="80.00" required class="w-full text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-orange-500 font-bold text-slate-800">
                        </div>
                        <div class="p-3.5 bg-emerald-50/60 rounded-xl border border-emerald-200/80">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-bold text-emerald-950">Komisi Referral VO (%): *</label>
                                <span class="text-xs font-bold text-emerald-600">Default: 10%</span>
                            </div>
                            <input type="number" step="0.5" min="0" max="100" name="referral_commission_percentage" value="10.00" required class="w-full text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-emerald-500 font-bold text-slate-800">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bank Tujuan:</label>
                            <input type="text" name="bank_name" placeholder="BCA / Mandiri / BNI" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening:</label>
                            <input type="text" name="bank_account_number" placeholder="1234567890" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Atas Nama Rekening:</label>
                            <input type="text" name="bank_account_holder" placeholder="Nama Pemilik Rekening" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Kemitraan Awal: *</label>
                        <select name="status" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                            <option value="approved">Langsung Disetujui (Approved)</option>
                            <option value="pending">Menunggu Verifikasi (Pending)</option>
                        </select>
                    </div>

                    <div class="pt-3 flex justify-end gap-2">
                        <button @click="addModalOpen = false" type="button" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">Batal</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition shadow-sm shadow-orange-500/20 active:scale-95">Simpan Rekanan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL EDIT REKANAN NOTARIS & PENGATURAN KOMISI --}}
    <template x-teleport="body">
        <div x-show="editModalOpen" x-cloak style="display: none;" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @keydown.escape.window="editModalOpen = false">
            <div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" @click.away="editModalOpen = false">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <h3 class="font-bold text-sm font-heading flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit Profil Rekanan & Bagi Hasil Komisi</span>
                    </h3>
                    <button @click="editModalOpen = false" class="text-slate-400 hover:text-white text-lg leading-none">&times;</button>
                </div>
                <form method="POST" :action="'{{ url('/superadmin/notaris') }}/' + (selectedNotaris.id || '')" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kantor / Nama Notaris: *</label>
                            <input type="text" name="office_name" x-model="selectedNotaris.office_name" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SK Kemenkumham: *</label>
                            <input type="text" name="sk_number" x-model="selectedNotaris.sk_number" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp: *</label>
                            <input type="text" name="phone" x-model="selectedNotaris.phone" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah Kerja: *</label>
                            <input type="text" name="city" x-model="selectedNotaris.city" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Kantor: *</label>
                        <textarea name="office_address" x-model="selectedNotaris.office_address" rows="2" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:outline-none focus:border-orange-500"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-3.5 bg-orange-50/60 rounded-xl border border-orange-200/80">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-bold text-orange-950">Komisi Jasa Berkas (%): *</label>
                            </div>
                            <input type="number" step="0.5" min="0" max="100" name="commission_rate" x-model="selectedNotaris.commission_rate" required class="w-full text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-orange-500 font-bold text-slate-800">
                            <div class="mt-1.5 flex items-center justify-between text-[10px] text-orange-800">
                                <span>Urban Office:</span>
                                <span class="font-bold text-slate-700" x-text="(100 - (parseFloat(selectedNotaris.commission_rate) || 0)).toFixed(1) + '%'"></span>
                            </div>
                        </div>
                        <div class="p-3.5 bg-emerald-50/60 rounded-xl border border-emerald-200/80">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-bold text-emerald-950">Komisi Referral VO (%): *</label>
                            </div>
                            <input type="number" step="0.5" min="0" max="100" name="referral_commission_percentage" x-model="selectedNotaris.referral_commission_percentage" required class="w-full text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-emerald-500 font-bold text-slate-800">
                            <div class="mt-1.5 flex items-center justify-between text-[10px] text-emerald-800">
                                <span>Simulasi VO Rp 3,5jt:</span>
                                <span class="font-bold text-emerald-900" x-text="'Rp ' + (((parseFloat(selectedNotaris.referral_commission_percentage) || 0) / 100) * 3500000).toLocaleString('id-ID')"></span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bank Tujuan:</label>
                            <input type="text" name="bank_name" x-model="selectedNotaris.bank_name" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening:</label>
                            <input type="text" name="bank_account_number" x-model="selectedNotaris.bank_account_number" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Atas Nama:</label>
                            <input type="text" name="bank_account_holder" x-model="selectedNotaris.bank_account_holder" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Kemitraan: *</label>
                        <select name="status" x-model="selectedNotaris.status" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 focus:outline-none focus:border-orange-500">
                            <option value="approved">Disetujui / Aktif (Approved)</option>
                            <option value="pending">Menunggu Verifikasi (Pending)</option>
                            <option value="suspended">Ditangguhkan (Suspended)</option>
                            <option value="rejected">Ditolak (Rejected)</option>
                        </select>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button @click="editModalOpen = false" type="button" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">Batal</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition shadow-sm shadow-orange-500/20 active:scale-95">Perbarui Rekanan & Komisi</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection
