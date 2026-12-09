{{-- resources/views/layouts/admin/surat-domisili-index.blade.php --}}
@extends('layouts.admin')

@section('title', 'Manajemen Surat Domisili')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-6" x-data="suratDomisiliManager()" x-init="init()">

    {{-- Loading Overlay --}}
    <div x-show="loading" x-cloak
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center gap-4 shadow-2xl">
            <div class="w-12 h-12 border-4 border-orange-100 border-t-orange-600 rounded-full animate-spin"></div>
            <p class="text-slate-600 font-medium text-sm">Memproses surat domisili...</p>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <i class="fas fa-check-circle text-emerald-500 text-lg"></i>
                <span class="text-sm font-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-400 hover:text-emerald-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-red-500 text-lg"></i>
                <span class="text-sm font-semibold">{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-red-400 hover:text-red-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    {{-- Page Header Banner --}}
    <div class="relative bg-gradient-to-br from-slate-900 via-orange-950 to-slate-800 rounded-2xl p-6 md:p-8 mb-6 overflow-hidden shadow-md">
        <div class="absolute top-0 right-0 w-64 h-64 bg-orange-500/10 rounded-full -translate-y-1/2 translate-x-1/4 blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-0 left-1/3 w-48 h-48 bg-emerald-500/10 rounded-full translate-y-1/2 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-2 bg-orange-500/20 border border-orange-400/30 text-orange-300 text-xs font-semibold tracking-widest uppercase px-3 py-1.5 rounded-full">
                        <i class="fas fa-stamp text-xs"></i> Virtual Office
                    </span>
                    @if($canBypass ?? false)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/20 border border-emerald-400/30 text-emerald-300"
                          style="background-color: rgba(16, 185, 129, 0.2); border-color: rgba(52, 211, 153, 0.35); color: #6ee7b7;">
                        <i class="fas fa-globe text-xs" style="color: #34d399;"></i> Akses Semua Cabang ({{ strtoupper(auth()->user()->role) }})
                    </span>
                    @endif
                </div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">Surat Keterangan Domisili</h1>
                <p class="text-slate-400 text-sm mt-1">Penerbitan surat domisili gedung untuk keperluan legalitas & administrasi tenant VO</p>
            </div>

            <div class="flex items-center gap-3">
                <button type="button"
                        @click="openCreateModal()"
                        class="inline-flex items-center gap-2 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-semibold px-5 py-3 rounded-xl shadow-lg shadow-orange-500/25 transition-all duration-200 transform hover:-translate-y-0.5">
                    <i class="fas fa-plus"></i>
                    <span>Buat Surat Domisili</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all duration-200">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-orange-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-file-invoice text-orange-600 text-sm"></i>
                </div>
                <span class="text-xs font-medium text-orange-600 bg-orange-50 px-2 py-0.5 rounded-full">Total</span>
            </div>
            <p class="text-2xl font-bold text-slate-800">{{ number_format($stats['total']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5 font-medium">Total Surat Diterbitkan</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all duration-200">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-emerald-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-calendar-check text-emerald-600 text-sm"></i>
                </div>
                <span class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">Bulan Ini</span>
            </div>
            <p class="text-2xl font-bold text-slate-800">{{ number_format($stats['this_month']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5 font-medium">Diterbitkan Bulan {{ now()->translatedFormat('F') }}</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all duration-200">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-sky-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-sky-600 text-sm"></i>
                </div>
                <span class="text-xs font-medium text-sky-600 bg-sky-50 px-2 py-0.5 rounded-full">Tahun {{ now()->year }}</span>
            </div>
            <p class="text-2xl font-bold text-slate-800">{{ number_format($stats['this_year']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5 font-medium">Total Akumulasi Tahun Ini</p>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm mb-6">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-filter text-slate-500 text-xs"></i>
                </div>
                <h5 class="font-semibold text-slate-700 text-sm">Pencarian & Filter</h5>
            </div>
            <a href="{{ route('admin.surat-domisili.index') }}"
               class="text-xs text-slate-400 hover:text-slate-600 flex items-center gap-1.5 transition-colors">
                <i class="fas fa-undo text-xs"></i> Reset Filter
            </a>
        </div>
        <div class="p-6">
            <form method="GET" action="{{ route('admin.surat-domisili.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 {{ ($canBypass ?? false) ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }} gap-4">

                <div class="{{ ($canBypass ?? false) ? 'lg:col-span-2' : 'lg:col-span-2' }}">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5 uppercase tracking-wide">Pencarian</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Cari nomor surat, nama perusahaan, atau direktur..."
                               class="w-full pl-9 pr-4 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all">
                    </div>
                </div>

                @if($canBypass ?? false)
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5 uppercase tracking-wide">Cabang (Bypass)</label>
                    <select name="location_id" onchange="this.form.submit()"
                            class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 text-slate-700 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all">
                        <option value="">Semua Cabang (Global)</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5 uppercase tracking-wide">Dari Tanggal Terbit</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                           class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 text-slate-700 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5 uppercase tracking-wide">Sampai Tanggal</label>
                    <div class="flex gap-2">
                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                               class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 text-slate-700 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all">
                        <button type="submit"
                                class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-sm font-semibold transition-colors">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

    {{-- Main Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-4 px-6">Nomor Surat</th>
                        <th class="py-4 px-6">Perusahaan & Penyewa</th>
                        <th class="py-4 px-6">Lokasi Cabang</th>
                        <th class="py-4 px-6">Tanggal Terbit</th>
                        <th class="py-4 px-6">Masa Berlaku</th>
                        <th class="py-4 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($suratDomisilis as $item)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        {{-- Nomor Surat --}}
                        <td class="py-4 px-6 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-800 bg-slate-100 px-2.5 py-1 rounded-md text-xs border border-slate-200">
                                    {{ $item->nomor_surat }}
                                </span>
                            </div>
                            @if($item->contract)
                                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1 font-mono" title="{{ $item->contract->contract_number }}">
                                    <i class="fas fa-file-contract text-orange-500 text-[10px]"></i>
                                    <span class="truncate max-w-[200px]">{{ $item->contract->contract_number ?? ('Kontrak #' . $item->contract->id) }}</span>
                                </div>
                            @elseif($item->transaction)
                                <div class="text-[11px] text-slate-400 mt-1 flex items-center gap-1">
                                    <i class="fas fa-link text-[10px]"></i> Order: {{ $item->transaction->order_id }}
                                </div>
                            @endif
                        </td>

                        {{-- Perusahaan & Penyewa --}}
                        <td class="py-4 px-6">
                            <div class="font-bold text-slate-800">{{ $item->company_name }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                <i class="fas fa-user-tie text-[10px] text-slate-400 mr-1"></i>{{ $item->tenant_name }}
                                <span class="text-slate-300 mx-1">•</span>
                                <span class="text-slate-400">{{ $item->position }}</span>
                            </div>
                            @if($item->npwp || $item->nik)
                                <div class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                    @if($item->npwp) NPWP: {{ $item->npwp }} @endif
                                    @if($item->npwp && $item->nik) | @endif
                                    @if($item->nik) {{ strtoupper($item->identity_type) }}: {{ $item->nik }} @endif
                                </div>
                            @endif
                        </td>

                        {{-- Lokasi Cabang --}}
                        <td class="py-4 px-6 whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-full">
                                <i class="fas fa-map-marker-alt text-orange-500 text-[10px]"></i>
                                {{ $item->location->name ?? '-' }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-1 max-w-xs truncate" title="{{ $item->building_address }}">
                                {{ $item->building_address }}
                            </div>
                        </td>

                        {{-- Tanggal Terbit --}}
                        <td class="py-4 px-6 whitespace-nowrap text-xs text-slate-600">
                            <div><i class="far fa-calendar text-slate-400 mr-1"></i> {{ \Carbon\Carbon::parse($item->issued_date)->translatedFormat('d M Y') }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Oleh: {{ $item->creator->name ?? 'Admin' }}</div>
                        </td>

                        {{-- Masa Berlaku --}}
                        <td class="py-4 px-6 whitespace-nowrap text-xs">
                            @php
                                $validUntil = \Carbon\Carbon::parse($item->valid_until);
                                $isExpired = now()->startOfDay()->gt($validUntil);
                            @endphp
                            <div class="font-semibold {{ $isExpired ? 'text-red-600' : 'text-slate-700' }}">
                                {{ $validUntil->translatedFormat('d M Y') }}
                            </div>
                            <span class="inline-block mt-0.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $isExpired ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' }}">
                                {{ $isExpired ? 'Kedaluwarsa' : 'Aktif' }}
                            </span>
                        </td>

                        {{-- Aksi --}}
                        <td class="py-4 px-6 whitespace-nowrap text-center">
                            <div class="flex items-center justify-center gap-2">
                                {{-- Cetak / Preview PDF --}}
                                <a href="{{ route('admin.surat-domisili.download', $item) }}"
                                   target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-600 font-semibold text-xs rounded-lg transition-colors border border-orange-200 shadow-sm"
                                   title="Buka / Unduh PDF">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>Cetak PDF</span>
                                </a>

                                {{-- Hapus --}}
                                <form method="POST"
                                      action="{{ route('admin.surat-domisili.destroy', $item) }}"
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus surat domisili {{ $item->nomor_surat }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="w-8 h-8 inline-flex items-center justify-center text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                            title="Hapus Surat">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center">
                            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-file-alt text-slate-400 text-2xl"></i>
                            </div>
                            <h3 class="text-base font-bold text-slate-700">Belum Ada Surat Domisili</h3>
                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                                Belum ada surat keterangan domisili yang diterbitkan. Klik tombol di bawah untuk membuat surat domisili baru bagi penyewa VO.
                            </p>
                            <button type="button"
                                    @click="openCreateModal()"
                                    class="mt-4 inline-flex items-center gap-2 bg-orange-600 hover:bg-orange-500 text-white font-semibold text-xs px-4 py-2 rounded-xl transition-all shadow-md">
                                <i class="fas fa-plus"></i> Buat Surat Domisili
                            </button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($suratDomisilis->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
            <span class="text-xs text-slate-500">
                Menampilkan {{ $suratDomisilis->firstItem() ?? 0 }} - {{ $suratDomisilis->lastItem() ?? 0 }} dari {{ $suratDomisilis->total() }} data
            </span>
            <div>
                {{ $suratDomisilis->links() }}
            </div>
        </div>
        @endif
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL BUAT SURAT DOMISILI --}}
    {{-- ======================================================== --}}
    <div x-show="showModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">

        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
             @click="closeModal()"></div>

        {{-- Modal Alignment Wrapper (Mencegah terpotong di atas saat mobile / layar kecil) --}}
        <div class="flex min-h-full items-start sm:items-center justify-center p-2 sm:p-4 text-center">

            {{-- Modal Dialog --}}
            <div class="relative w-full max-w-3xl bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden z-10 my-4 sm:my-8 text-left max-h-[92vh] sm:max-h-[88vh] flex flex-col"
                 @click.stop>

                {{-- Header (Selalu terlihat di atas & tombol X) --}}
                <div class="px-5 sm:px-6 py-4 bg-gradient-to-r from-orange-50 via-white to-slate-50 border-b border-slate-200 flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-orange-100 flex items-center justify-center text-orange-600 shadow-sm flex-shrink-0">
                            <i class="fas fa-stamp text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800" id="modal-title">Penerbitan Surat Keterangan Domisili</h3>
                            <p class="text-xs text-slate-500">Pilih penyewa Virtual Office aktif atau input data legalitas secara manual</p>
                        </div>
                    </div>
                    <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 p-2 rounded-lg hover:bg-slate-100 transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                {{-- Form Content Wrapper (Flex column with scrollable body) --}}
                <form @submit.prevent="submitForm()" class="flex flex-col flex-1 overflow-hidden">
                    <div class="p-4 sm:p-6 space-y-5 overflow-y-auto flex-1">

                        {{-- Opsi Cepat: Pilih dari Penyewa / Kontrak VO --}}
                        <div class="bg-orange-50/70 border border-orange-200 rounded-xl p-4">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs font-bold text-orange-900 uppercase tracking-wide">
                                    <i class="fas fa-magic text-orange-500 mr-1"></i> Auto-fill dari Penyewa / Kontrak VO (Opsional)
                                </label>
                                <span class="text-[11px] font-semibold text-orange-700 bg-orange-100/80 px-2 py-0.5 rounded-full" x-show="candidates.length > 0">
                                    <span x-text="candidates.length"></span> data ditemukan
                                </span>
                            </div>

                            {{-- Live Search Filter Box (Flex Input Group - 100% Anti-Nabrak) --}}
                            <div class="mb-2 flex items-center bg-white border border-orange-300 rounded-lg overflow-hidden shadow-sm" style="background-color: #ffffff; border: 1px solid #fdba74; border-radius: 8px;">
                                <div class="flex items-center justify-center flex-shrink-0" style="padding-left: 12px; padding-right: 10px; color: #f97316;">
                                    <i class="fas text-xs" :class="searchingCandidates ? 'fa-spinner fa-spin text-orange-500' : 'fa-search'"></i>
                                </div>
                                <input type="text"
                                       x-model="candidateSearch"
                                       @input.debounce.300ms="searchCandidates()"
                                       placeholder="Ketik no. kontrak (misal: 116 / 117), nama PT, atau penyewa..."
                                       class="w-full text-xs text-slate-800 placeholder-slate-400 bg-transparent"
                                       style="border: none !important; outline: none !important; box-shadow: none !important; padding-top: 8px; padding-bottom: 8px; padding-left: 0 !important; padding-right: 8px; font-size: 12px; width: 100%;">
                                <button type="button"
                                        x-show="candidateSearch"
                                        @click="candidateSearch = ''; searchCandidates()"
                                        class="flex items-center justify-center flex-shrink-0 text-slate-400 hover:text-red-500 transition-colors"
                                        style="padding-right: 12px; padding-left: 6px; cursor: pointer;">
                                    <i class="fas fa-times-circle text-xs"></i>
                                </button>
                            </div>

                            {{-- Pesan Hasil Pencarian Kosong --}}
                            <div x-show="candidateSearch && !searchingCandidates && candidates.length === 0" class="mb-2 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2.5 flex items-center gap-1.5" x-cloak>
                                <i class="fas fa-info-circle text-amber-500 flex-shrink-0"></i>
                                <span>Tidak ditemukan kontrak / penyewa yang cocok dengan "<strong><span x-text="candidateSearch"></span></strong>".</span>
                            </div>

                            {{-- Dropdown Pilih Kandidat --}}
                            <div class="relative">
                                <select x-model="selectedCandidateIndex"
                                        @change="applyCandidate()"
                                        class="w-full text-xs font-medium border border-orange-300 rounded-lg p-2.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-orange-400"
                                        style="min-height: 38px;">
                                    <option value="">-- Pilih Penyewa / Kontrak Virtual Office --</option>
                                    <template x-for="(cand, idx) in candidates" :key="cand.transaction_id + '-' + (cand.contract_id || idx)">
                                        <option :value="idx"
                                                x-text="(cand.contract_number ? '[' + (cand.contract_status ? cand.contract_status.toUpperCase() : 'KONTRAK') + '] ' + cand.contract_number + ' • ' : '') + cand.company_name + ' (' + cand.tenant_name + ')' + (cand.location_name ? ' • Cabang: ' + cand.location_name : '') + (!cand.contract_number ? ' • Order: ' + cand.order_id : '')">
                                        </option>
                                    </template>
                                </select>
                            </div>

                            {{-- Info Badge Jika Terpilih --}}
                            <div x-show="selectedCandidateDetail" class="mt-2.5 p-2.5 bg-white rounded-lg border border-orange-200 text-xs flex items-center justify-between shadow-sm" x-cloak>
                                <div class="flex items-center gap-2 overflow-hidden flex-wrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold"
                                          :class="selectedCandidateDetail && selectedCandidateDetail.contract_id ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800'">
                                        <i class="fas mr-1" :class="selectedCandidateDetail && selectedCandidateDetail.contract_id ? 'fa-file-contract' : 'fa-receipt'"></i>
                                        <span x-text="selectedCandidateDetail && selectedCandidateDetail.contract_id ? 'Kontrak Terhubung' : 'Order Terhubung'"></span>
                                    </span>
                                    <span class="font-mono text-slate-700 font-semibold truncate text-[11px]"
                                          x-text="selectedCandidateDetail ? (selectedCandidateDetail.contract_number || ('Order #' + selectedCandidateDetail.order_id)) : ''">
                                    </span>
                                    <span class="text-[11px] text-slate-500 font-medium" x-show="selectedCandidateDetail && selectedCandidateDetail.location_name">
                                        • Cabang: <span class="font-bold text-orange-600" x-text="selectedCandidateDetail.location_name"></span>
                                    </span>
                                </div>
                                <button type="button" @click="resetCandidateSelection()" class="text-slate-400 hover:text-red-500 text-xs px-1.5 py-0.5 rounded hover:bg-slate-50 transition-colors ml-2 whitespace-nowrap">
                                    <i class="fas fa-times mr-1"></i> Batal Pilih
                                </button>
                            </div>

                            <p class="text-[11px] text-orange-700/80 mt-1.5">
                                Memilih opsi di atas akan otomatis mengisi nama perusahaan, direktur, NIK/NPWP, alamat gedung cabang, dan tanggal akhir sewa kontrak.
                            </p>
                        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    {{-- Nomor Surat --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex items-center justify-between">
                            <span>Nomor Surat <span class="text-red-500">*</span></span>
                            <span class="text-[10px] font-semibold text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded flex items-center gap-1">
                                <i class="fas fa-lock text-[9px] text-slate-400"></i> Read Only (Otomatis)
                            </span>
                        </label>
                        <div class="relative">
                            <input type="text"
                                   x-model="form.nomor_surat"
                                   placeholder="Nomor surat otomatis terisi..."
                                   readonly
                                   tabindex="-1"
                                   class="w-full text-sm font-mono font-bold border border-slate-200 rounded-lg p-2.5 bg-slate-100 text-slate-700 cursor-not-allowed select-none focus:outline-none focus:ring-0">
                            <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-slate-400">
                                <i class="fas fa-lock text-xs"></i>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Nomor surat di-generate otomatis oleh sistem: <code>{Nomor Urut}/UO/SKD/{Kode Cabang}/{Bulan Romawi}/{Tahun}</code>.</p>
                    </div>

                    {{-- Lokasi Cabang --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Cabang / Lokasi Gedung <span class="text-red-500">*</span>
                        </label>
                        <select x-model="form.location_id"
                                @change="onLocationChange()"
                                required
                                class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 bg-white">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" data-address="{{ $loc->address }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Nama Perusahaan --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Perusahaan / Badan Usaha <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               x-model="form.company_name"
                               placeholder="Contoh: PT. MAJU JAYA KREASI"
                               required
                               class="w-full text-sm font-bold border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
                    </div>

                    {{-- Nama Penyewa / Direktur --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Penyewa / Direktur <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               x-model="form.tenant_name"
                               placeholder="Nama lengkap penanggung jawab"
                               required
                               class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
                    </div>

                    {{-- Jabatan --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Jabatan <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               x-model="form.position"
                               placeholder="Direktur/Penyewa"
                               required
                               class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
                    </div>

                    {{-- Tipe Identitas & NIK --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nomor NIK / KTP
                        </label>
                        <div class="flex gap-2">
                            <select x-model="form.identity_type" class="w-24 text-xs border border-slate-300 rounded-lg p-2 bg-slate-50">
                                <option value="ktp">KTP</option>
                                <option value="sim">SIM</option>
                                <option value="passport">Paspor</option>
                            </select>
                            <input type="text"
                                   x-model="form.nik"
                                   placeholder="Nomor identitas (opsional)"
                                   class="flex-1 text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500">
                        </div>
                    </div>

                    {{-- NPWP --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nomor NPWP
                        </label>
                        <input type="text"
                               x-model="form.npwp"
                               placeholder="Nomor NPWP badan/pribadi (opsional)"
                               class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
                    </div>

                    {{-- Tanggal Terbit --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Tanggal Terbit / Tanda Tangan <span class="text-red-500">*</span>
                        </label>
                        <input type="date"
                               x-model="form.issued_date"
                               required
                               class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500">
                    </div>

                    {{-- Masa Berlaku --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Masa Berlaku Sampai Dengan <span class="text-red-500">*</span>
                        </label>
                        <input type="date"
                               x-model="form.valid_until"
                               required
                               class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500">
                    </div>

                    {{-- Alamat Gedung Cabang --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Alamat Gedung Cabang (Klausul Pernyataan) <span class="text-red-500">*</span>
                        </label>
                        <textarea x-model="form.building_address"
                                  rows="2"
                                  required
                                  placeholder="Jl. Dr. Ir. H. Soekarno No. 470, Kedung Baruk, Kec. Rungkut, Surabaya..."
                                  class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-200"></textarea>
                    </div>

                    {{-- Catatan Internal --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Catatan Tambahan (Opsional)
                        </label>
                        <input type="text"
                               x-model="form.notes"
                               placeholder="Catatan keperluan administrasi internal..."
                               class="w-full text-sm border border-slate-300 rounded-lg p-2.5 text-slate-800 focus:border-orange-500">
                    </div>

                    </div>{{-- End scrollable inner form --}}

                    {{-- Footer Buttons (Tetap terlihat di bawah / Sticky) --}}
                    <div class="border-t border-slate-200 px-5 sm:px-6 py-3.5 bg-slate-50 flex items-center justify-end gap-3 flex-shrink-0">
                        <button type="button"
                                @click="closeModal()"
                                class="px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="submitting"
                                class="inline-flex items-center gap-2 bg-orange-600 hover:bg-orange-500 disabled:opacity-50 text-white font-semibold px-6 py-2.5 rounded-xl shadow-lg shadow-orange-500/25 transition-all">
                            <i class="fas fa-file-pdf" x-show="!submitting"></i>
                            <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                            <span x-text="submitting ? 'Menerbitkan...' : 'Terbitkan & Cetak PDF'"></span>
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('suratDomisiliManager', () => ({
            loading: false,
            showModal: false,
            submitting: false,
            selectedCandidateIndex: '',
            candidateSearch: '',
            searchingCandidates: false,
            selectedCandidateDetail: null,
            candidates: [],

            form: {
                nomor_surat: '{{ $suggestedNomorSurat }}',
                location_id: '{{ $defaultLocation->id ?? "" }}',
                transaction_id: null,
                contract_id: null,
                company_name: '',
                tenant_name: '',
                position: 'Direktur/Penyewa',
                identity_type: 'ktp',
                nik: '',
                npwp: '',
                building_address: '{{ addslashes($defaultLocation->address ?? config("company.full_address")) }}',
                issued_date: '{{ now()->toDateString() }}',
                valid_until: '{{ now()->addYear()->toDateString() }}',
                notes: '',
            },

            init() {
                this.loadCandidates();

                // Cek apakah ada query param untuk shortcut pembuatan
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('create_for_trx')) {
                    this.loadSpecificTrx(urlParams.get('create_for_trx'));
                }
            },

            openCreateModal() {
                this.showModal = true;
                if (this.candidates.length === 0) {
                    this.loadCandidates();
                }
            },

            closeModal() {
                this.showModal = false;
            },

            searchCandidates() {
                this.searchingCandidates = true;
                const params = new URLSearchParams();
                if (this.candidateSearch && this.candidateSearch.trim()) {
                    params.set('search', this.candidateSearch.trim());
                }

                // Jangan batasi location_id agar pencarian mencakup seluruh cabang
                const url = `{{ route("admin.surat-domisili.api.vo-candidates") }}?` + params.toString();
                fetch(url)
                    .then(res => res.json())
                    .then(res => {
                        this.searchingCandidates = false;
                        if (res.success) {
                            this.candidates = res.data;
                            this.selectedCandidateIndex = '';
                        }
                    })
                    .catch(err => {
                        this.searchingCandidates = false;
                        console.error('Gagal memuat kandidat VO:', err);
                    });
            },

            loadCandidates() {
                this.searchCandidates();
            },

            loadSpecificTrx(trxId) {
                fetch(`{{ route("admin.surat-domisili.api.vo-candidates") }}?search=${trxId}`)
                    .then(res => res.json())
                    .then(res => {
                        if (res.success && res.data.length > 0) {
                            const found = res.data.find(c => String(c.transaction_id) === String(trxId)) || res.data[0];
                            this.selectedCandidateDetail = found;
                            this.fillFromCandidate(found);
                            this.showModal = true;
                        }
                    });
            },

            applyCandidate() {
                if (this.selectedCandidateIndex === '' || !this.candidates[this.selectedCandidateIndex]) {
                    return;
                }
                const cand = this.candidates[this.selectedCandidateIndex];
                this.selectedCandidateDetail = cand;
                this.fillFromCandidate(cand);
            },

            resetCandidateSelection() {
                this.selectedCandidateIndex = '';
                this.selectedCandidateDetail = null;
                this.form.transaction_id = null;
                this.form.contract_id = null;
            },

            fillFromCandidate(cand) {
                this.form.transaction_id   = cand.transaction_id;
                this.form.contract_id      = cand.contract_id;
                this.form.company_name     = cand.company_name;
                this.form.tenant_name      = cand.tenant_name;
                this.form.nik              = cand.nik || '';
                this.form.npwp             = cand.npwp || '';
                this.form.identity_type    = cand.identity_type || 'ktp';
                this.form.location_id      = cand.location_id;
                this.form.building_address = cand.building_address;
                if (cand.valid_until) {
                    this.form.valid_until = cand.valid_until;
                }
                this.refreshSuggestedNumber();
            },

            onLocationChange() {
                const sel = document.querySelector('select[x-model="form.location_id"]');
                if (sel && sel.selectedOptions[0]) {
                    const addr = sel.selectedOptions[0].getAttribute('data-address');
                    if (addr) {
                        this.form.building_address = addr;
                    }
                }
                this.refreshSuggestedNumber();
            },

            refreshSuggestedNumber() {
                fetch(`{{ route("admin.surat-domisili.api.suggested-number") }}?location_id=${this.form.location_id}`)
                    .then(res => res.json())
                    .then(res => {
                        if (res.success && res.suggested_nomor_surat) {
                            this.form.nomor_surat = res.suggested_nomor_surat;
                        }
                    });
            },

            submitForm() {
                this.submitting = true;

                fetch('{{ route("admin.surat-domisili.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.form)
                })
                .then(res => res.json())
                .then(data => {
                    this.submitting = false;
                    if (data.success) {
                        this.showModal = false;
                        // Buka PDF di tab baru
                        if (data.download_url) {
                            window.open(data.download_url, '_blank');
                        }
                        // Reload halaman agar data terbaru tampil
                        window.location.reload();
                    } else {
                        alert(data.message || 'Gagal menerbitkan surat domisili.');
                    }
                })
                .catch(err => {
                    this.submitting = false;
                    alert('Terjadi kesalahan jaringan atau server saat menyimpan data.');
                    console.error(err);
                });
            }
        }));
    });
</script>
@endpush
