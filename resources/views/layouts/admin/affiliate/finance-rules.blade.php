@extends('layouts.admin')

@section('title', 'Kelola Aturan Komisi Affiliate')

@section('content')
<div class="space-y-6" x-data="{ openAddModal: false, editModal: false, selectedRule: null }">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 text-xs font-semibold bg-emerald-100 text-emerald-700 rounded-full">Finance Access</span>
                <span class="text-xs text-gray-400">• Multi-Branch Bypass</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mt-1">Master Aturan Komisi Affiliate</h1>
            <p class="text-sm text-gray-500 mt-0.5">Tentukan persentase komisi affiliate berdasarkan tipe produk / layanan dan lokasi cabang.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.finance.affiliate.payouts') }}" class="inline-flex items-center px-4 py-2.5 bg-gray-100 text-gray-700 text-sm font-medium rounded-xl hover:bg-gray-200 transition">
                <i class="fa-solid fa-money-bill-transfer mr-2"></i> Rekap Payout Komisi
            </a>
            <button @click="openAddModal = true" class="inline-flex items-center px-4 py-2.5 bg-orange-600 text-white text-sm font-medium rounded-xl hover:bg-orange-700 shadow-sm transition">
                <i class="fa-solid fa-plus mr-2"></i> Tambah Aturan Komisi
            </button>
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

    {{-- Rules Table --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800">Daftar Aturan Komisi Aktif</h3>
            <span class="text-xs text-gray-500">Total: {{ $rules->count() }} Aturan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3.5">Nama Aturan</th>
                        <th class="px-6 py-3.5">Persentase</th>
                        <th class="px-6 py-3.5">Cakupan Layanan</th>
                        <th class="px-6 py-3.5">Cakupan Cabang</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse($rules as $rule)
                    <tr class="hover:bg-gray-50/70 transition">
                        <td class="px-6 py-4 font-medium text-gray-900">
                            <div>{{ $rule->name }}</div>
                            @if($rule->notes)
                                <div class="text-xs text-gray-400 font-normal mt-0.5">{{ $rule->notes }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-sm font-bold bg-orange-50 text-orange-600 border border-orange-200">
                                {{ number_format($rule->commission_percentage, 1) }}%
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            @if($rule->roomType)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                    {{ $rule->roomType->name }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                    Semua Layanan (Global)
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($rule->location)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-50 text-purple-700">
                                    {{ $rule->location->name }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                    Semua Cabang (Global)
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <form action="{{ route('admin.finance.affiliate.rules.toggle', $rule->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-semibold cursor-pointer transition {{ $rule->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-rose-100 text-rose-800 hover:bg-rose-200' }}">
                                    {{ $rule->is_active ? 'Aktif' : 'Non-Aktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-6 py-4 text-right space-x-2">
                            <button @click="selectedRule = {{ json_encode($rule) }}; editModal = true" class="text-indigo-600 hover:text-indigo-800 text-xs font-medium p-1">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                            </button>
                            <form action="{{ route('admin.finance.affiliate.rules.destroy', $rule->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus aturan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-medium p-1">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-400">
                            Belum ada aturan komisi. Sistem saat ini menggunakan fallback default 5.0%.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL TAMBAH ATURAN --}}
    <div x-show="openAddModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="openAddModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-bold text-gray-900">Tambah Aturan Komisi Affiliate</h3>
                <button @click="openAddModal = false" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form action="{{ route('admin.finance.affiliate.rules.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nama Aturan *</label>
                    <input type="text" name="name" required placeholder="Contoh: Komisi VO Surabaya Q4" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Persentase Komisi (%) *</label>
                    <input type="number" step="0.1" min="0.1" max="100" name="commission_percentage" required placeholder="Contoh: 10.0" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Layanan / Tipe Ruang</label>
                        <select name="room_type_id" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                            <option value="">Semua Layanan (Global)</option>
                            @foreach($roomTypes as $rt)
                                <option value="{{ $rt->id }}">{{ $rt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Cabang / Lokasi</label>
                        <select name="location_id" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                            <option value="">Semua Cabang (Global)</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Catatan Internal (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Catatan atau dasar kebijakan promo..." class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="openAddModal = false" class="px-4 py-2 border rounded-xl text-sm text-gray-600 hover:bg-gray-50">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-xl text-sm font-semibold hover:bg-orange-700">Simpan Aturan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL EDIT ATURAN --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="editModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4" x-if="selectedRule">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-lg font-bold text-gray-900">Edit Aturan Komisi Affiliate</h3>
                <button @click="editModal = false" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form :action="'/admin/finance/affiliates/rules/' + selectedRule?.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nama Aturan *</label>
                    <input type="text" name="name" :value="selectedRule?.name" required class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Persentase Komisi (%) *</label>
                    <input type="number" step="0.1" min="0.1" max="100" name="commission_percentage" :value="selectedRule?.commission_percentage" required class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Layanan / Tipe Ruang</label>
                        <select name="room_type_id" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                            <option value="">Semua Layanan (Global)</option>
                            @foreach($roomTypes as $rt)
                                <option value="{{ $rt->id }}" :selected="selectedRule?.room_type_id == {{ $rt->id }}">{{ $rt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Cabang / Lokasi</label>
                        <select name="location_id" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none">
                            <option value="">Semua Cabang (Global)</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" :selected="selectedRule?.location_id == {{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Catatan Internal</label>
                    <textarea name="notes" rows="2" x-text="selectedRule?.notes" class="w-full px-3.5 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" @click="editModal = false" class="px-4 py-2 border rounded-xl text-sm text-gray-600 hover:bg-gray-50">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-indigo-700">Update Aturan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
