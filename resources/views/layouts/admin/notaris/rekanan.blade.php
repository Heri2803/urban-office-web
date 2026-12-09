{{-- resources/views/layouts/admin/notaris/rekanan.blade.php --}}
@extends('layouts.admin')

@section('title', 'Rekanan & Komisi Notaris - Finance Panel')

@section('content')
<div class="space-y-5 pb-12" x-data="rekananNotarisManager()">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs font-medium shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold px-1 text-base leading-none">&times;</button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center justify-between text-xs font-medium shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold px-1 text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- Shared Header & Route Subnav --}}
    @include('layouts.admin.notaris.header')

    {{-- Metric Stat Cards (Modern, Compact, Refined) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        {{-- Total Rekanan --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Rekanan</span>
                <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-1.5">{{ number_format($counts['all']) }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Kantor notaris terdaftar</p>
        </div>

        {{-- Rekanan Aktif --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Rekanan Aktif</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-emerald-600 mt-1.5">{{ number_format($counts['approved']) }}</p>
            <p class="text-[11px] text-emerald-700/80 mt-0.5">Siap menerima penugasan</p>
        </div>

        {{-- Rata-Rata Komisi --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rata-rata Komisi</span>
                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-1.5">{{ $avgCommission }}%</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Standar bagi hasil notaris</p>
        </div>

        {{-- Pending Review --}}
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Menunggu Review</span>
                <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-xl font-bold text-amber-600 mt-1.5">{{ number_format($counts['pending']) }}</p>
            <p class="text-[11px] text-amber-700/80 mt-0.5">Perlu konfirmasi status</p>
        </div>
    </div>

    {{-- Filter Bar & Search --}}
    <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        {{-- Status Filter Chips --}}
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="{{ route('admin.notaris.rekanan') }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ empty($status) || $status === 'all' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Semua ({{ $counts['all'] }})
            </a>
            <a href="{{ route('admin.notaris.rekanan', ['status' => 'approved']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'approved' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Aktif ({{ $counts['approved'] }})
            </a>
            <a href="{{ route('admin.notaris.rekanan', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'pending' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Menunggu ({{ $counts['pending'] }})
            </a>
            <a href="{{ route('admin.notaris.rekanan', ['status' => 'suspended']) }}" class="px-3 py-1.5 rounded-xl font-semibold transition {{ $status === 'suspended' ? 'bg-orange-50 text-orange-600 font-bold border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                Ditangguhkan ({{ $counts['suspended'] }})
            </a>
        </div>

        {{-- Search Input Form --}}
        <form method="GET" action="{{ route('admin.notaris.rekanan') }}" class="flex items-center gap-2">
            @if(!empty($status) && $status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative">
                <input 
                    type="text" 
                    name="search" 
                    value="{{ $search ?? '' }}" 
                    placeholder="Cari notaris / SK / kota..." 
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
                <a href="{{ route('admin.notaris.rekanan') }}" class="text-xs text-slate-400 hover:text-orange-600 px-1 py-1 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 border-collapse">
                <thead class="bg-slate-50 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Nama Rekanan / Kantor</th>
                        <th class="py-3 px-4">SK & Wilayah Kerja</th>
                        <th class="py-3 px-4 text-center">Bagi Hasil Komisi</th>
                        <th class="py-3 px-4">Rekening Penampung</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($notarisList as $item)
                        @php
                            $feeShareFormatted = rtrim(rtrim(number_format((float)$item->fee_share, 2), '0'), '.');
                            $urbanShareFormatted = rtrim(rtrim(number_format(100 - (float)$item->fee_share, 2), '0'), '.');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($item->nama_lengkap, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-800 text-xs truncate">{{ $item->nama_lengkap }}</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">{{ $item->user->email ?? $item->email }} • {{ $item->phone }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-mono text-xs font-semibold text-slate-700">{{ $item->nomor_sk ?: '-' }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $item->wilayah_kerja ?: 'Nasional' }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex flex-col items-center">
                                    <span class="px-2.5 py-0.5 bg-orange-50 text-orange-700 border border-orange-200/80 rounded-lg font-bold text-xs">
                                        Notaris {{ $feeShareFormatted }}%
                                    </span>
                                    <span class="text-[10px] text-slate-400 mt-0.5">Urban {{ $urbanShareFormatted }}%</span>
                                    <span class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/70 mt-1">Ref VO: {{ rtrim(rtrim(number_format((float)($item->referral_commission_percentage ?? 10), 2), '0'), '.') }}%</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($item->bank_name && $item->bank_account_number)
                                    <p class="font-semibold text-slate-800 text-xs">{{ $item->bank_name }} <span class="font-mono text-slate-500 font-normal">({{ $item->bank_account_number }})</span></p>
                                    <p class="text-[11px] text-slate-400">a.n {{ $item->bank_account_holder }}</p>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Belum diatur</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($item->status === 'approved')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @elseif($item->status === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Ditangguhkan
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <button 
                                    @click="openEditModal({
                                        id: {{ $item->id }},
                                        fee_share: {{ (float)$item->fee_share }},
                                        referral_commission_percentage: {{ (float)($item->referral_commission_percentage ?? 10) }},
                                        nama_lengkap: '{{ addslashes($item->nama_lengkap) }}',
                                        phone: '{{ addslashes($item->phone ?? '') }}',
                                        wilayah_kerja: '{{ addslashes($item->wilayah_kerja ?? '') }}',
                                        bank_name: '{{ addslashes($item->bank_name ?? '') }}',
                                        bank_account_number: '{{ addslashes($item->bank_account_number ?? '') }}',
                                        bank_account_holder: '{{ addslashes($item->bank_account_holder ?? '') }}',
                                        status: '{{ $item->status }}'
                                    })"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-600 rounded-lg font-semibold text-xs transition border border-orange-200/80 cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                    <span>Ubah Komisi & Rekening</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data rekanan notaris yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($notarisList->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $notarisList->links() }}
            </div>
        @endif
    </div>

    {{-- ================================================================= --}}
    {{-- MODAL 1: UBAH KOMISI & REKENING (TELEPORTED TO BODY, FULL BLUR)   --}}
    {{-- ================================================================= --}}
    <template x-teleport="body">
        <div 
            x-show="editModalOpen" 
            x-cloak 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
            style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; margin: 0;"
        >
            <div 
                @click.away="editModalOpen = false"
                class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-100 space-y-4 my-auto max-h-[90vh] overflow-y-auto no-scrollbar"
            >
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-xs">
                            %
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Ubah Komisi & Rekening Notaris</h3>
                            <p class="text-[11px] text-slate-500" x-text="editForm.nama_lengkap"></p>
                        </div>
                    </div>
                    <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none p-1">&times;</button>
                </div>

                <form :action="editFormUrl" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    {{-- Highlight Persentase Komisi --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-orange-50/70 border border-orange-200">
                            <label class="block text-[11px] font-bold text-orange-900 uppercase tracking-wider mb-1">
                                Komisi Jasa Berkas (%) <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-2 mt-1">
                                <div class="relative flex-1">
                                    <input 
                                        type="number" 
                                        step="0.5" 
                                        min="0" 
                                        max="100" 
                                        name="fee_share" 
                                        x-model="editForm.fee_share" 
                                        required
                                        class="w-full text-base font-bold text-orange-600 px-3 py-1.5 rounded-lg border border-orange-300 focus:outline-none focus:ring-2 focus:ring-orange-400 bg-white"
                                    >
                                    <span class="absolute right-3 top-2 font-bold text-xs text-orange-400">%</span>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-t border-orange-200/60 flex items-center justify-between text-[11px] text-orange-800">
                                <span>Urban Office:</span>
                                <span class="font-bold text-slate-700" x-text="(100 - (parseFloat(editForm.fee_share) || 0)).toFixed(1) + '%'"></span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                            <label class="block text-[11px] font-bold text-emerald-900 uppercase tracking-wider mb-1">
                                Komisi Referral VO (%) <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-2 mt-1">
                                <div class="relative flex-1">
                                    <input 
                                        type="number" 
                                        step="0.5" 
                                        min="0" 
                                        max="100" 
                                        name="referral_commission_percentage" 
                                        x-model="editForm.referral_commission_percentage" 
                                        required
                                        class="w-full text-base font-bold text-emerald-600 px-3 py-1.5 rounded-lg border border-emerald-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 bg-white"
                                    >
                                    <span class="absolute right-3 top-2 font-bold text-xs text-emerald-400">%</span>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-t border-emerald-200/60 flex items-center justify-between text-[11px] text-emerald-800">
                                <span>Simulasi VO Rp 3,5jt:</span>
                                <span class="font-bold text-emerald-900" x-text="'Rp ' + (((parseFloat(editForm.referral_commission_percentage) || 0) / 100) * 3500000).toLocaleString('id-ID')"></span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama Rekanan / Kantor</label>
                            <input type="text" name="nama_lengkap" x-model="editForm.nama_lengkap" required class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Wilayah Kerja</label>
                            <input type="text" name="wilayah_kerja" x-model="editForm.wilayah_kerja" required class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">No. Handphone / Telepon</label>
                            <input type="text" name="phone" x-model="editForm.phone" required class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Status Kemitraan</label>
                            <select name="status" x-model="editForm.status" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400 font-medium">
                                <option value="approved">Aktif (Approved)</option>
                                <option value="pending">Pending Review</option>
                                <option value="suspended">Ditangguhkan (Suspended)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Rekening Penampung --}}
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                        <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Rekening Penampung Payout</p>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-0.5">Nama Bank</label>
                                <input type="text" name="bank_name" x-model="editForm.bank_name" placeholder="BCA / Mandiri" class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] text-slate-500 mb-0.5">Nomor Rekening</label>
                                <input type="text" name="bank_account_number" x-model="editForm.bank_account_number" placeholder="Contoh: 1234567890" class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-0.5">Nama Pemilik Rekening</label>
                            <input type="text" name="bank_account_holder" x-model="editForm.bank_account_holder" placeholder="Sesuai buku tabungan" class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>

                    {{-- Buttons Size MD --}}
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button 
                            type="button" 
                            @click="editModalOpen = false" 
                            class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-lg cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white font-semibold text-xs rounded-xl shadow-xs transition active:scale-95 cursor-pointer"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ================================================================= --}}
    {{-- MODAL 2: TAMBAH REKANAN NOTARIS BARU                             --}}
    {{-- ================================================================= --}}
    <template x-teleport="body">
        <div 
            x-show="createModalOpen" 
            x-cloak 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
            style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; margin: 0;"
        >
            <div 
                @click.away="createModalOpen = false"
                class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-100 space-y-4 my-auto max-h-[90vh] overflow-y-auto no-scrollbar"
            >
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Tambah Rekanan Notaris Baru</h3>
                        <p class="text-[11px] text-slate-500">Registrasi akun notaris dan tetapkan bagi hasil komisi.</p>
                    </div>
                    <button @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg leading-none p-1">&times;</button>
                </div>

                <form action="{{ route('admin.notaris.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama Lengkap & Gelar *</label>
                        <input type="text" name="name" required placeholder="Contoh: Ahmad Dahlan, S.H., M.Kn." class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Email Login *</label>
                            <input type="email" name="email" required placeholder="notaris@example.com" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Password Awal *</label>
                            <input type="password" name="password" required placeholder="Min. 6 karakter" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">No. SK Kemenkumham *</label>
                            <input type="text" name="sk_number" required placeholder="AHU-00xxx.AH.02.01" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                            <input type="text" name="phone" required placeholder="08xxxxxxxxxx" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Kota / Wilayah Kerja *</label>
                            <input type="text" name="city" required placeholder="Contoh: Kota Jakarta Selatan" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Komisi Jasa (%) *</label>
                            <input type="number" step="0.5" min="0" max="100" name="commission_rate" value="70" required class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400 font-bold text-orange-600">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Komisi Ref VO (%) *</label>
                            <input type="number" step="0.5" min="0" max="100" name="referral_commission_percentage" value="10" required class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-emerald-400 font-bold text-emerald-600">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Alamat Kantor *</label>
                        <textarea name="office_address" rows="2" required placeholder="Alamat lengkap kantor notaris..." class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400"></textarea>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                        <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Rekening Penampung Payout</p>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-0.5">Nama Bank</label>
                                <input type="text" name="bank_name" placeholder="BCA" class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-0.5">No. Rekening</label>
                                <input type="text" name="bank_account_number" placeholder="1234567890" class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-0.5">Atas Nama</label>
                                <input type="text" name="bank_account_holder" placeholder="Nama di Rekening" class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Status Kemitraan Awal *</label>
                        <select name="status" class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 focus:ring-2 focus:ring-orange-400 bg-white">
                            <option value="approved">Aktif (Approved)</option>
                            <option value="pending">Menunggu Verifikasi (Pending)</option>
                        </select>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button @click="createModalOpen = false" type="button" class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700 font-medium transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-1.5 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-bold text-xs transition shadow-sm cursor-pointer">Simpan Rekanan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>

<script>
function rekananNotarisManager() {
    return {
        editModalOpen: false,
        createModalOpen: false,
        editFormUrl: '',
        editForm: {
            id: null,
            fee_share: 70,
            referral_commission_percentage: 10,
            nama_lengkap: '',
            phone: '',
            wilayah_kerja: '',
            bank_name: '',
            bank_account_number: '',
            bank_account_holder: '',
            status: 'approved'
        },
        init() {
            this.$watch('editModalOpen', () => this.syncBodyScroll());
            this.$watch('createModalOpen', () => this.syncBodyScroll());
        },
        syncBodyScroll() {
            const isOpen = this.editModalOpen || this.createModalOpen;
            document.body.style.overflow = isOpen ? 'hidden' : '';
        },
        openEditModal(item) {
            this.editForm = {
                id: item.id,
                fee_share: (item.fee_share !== undefined && item.fee_share !== null && !isNaN(parseFloat(item.fee_share))) 
                    ? parseFloat(item.fee_share) 
                    : 70,
                referral_commission_percentage: (item.referral_commission_percentage !== undefined && item.referral_commission_percentage !== null && !isNaN(parseFloat(item.referral_commission_percentage))) 
                    ? parseFloat(item.referral_commission_percentage) 
                    : 10,
                nama_lengkap: item.nama_lengkap || '',
                phone: item.phone || '',
                wilayah_kerja: item.wilayah_kerja || '',
                bank_name: item.bank_name || '',
                bank_account_number: item.bank_account_number || '',
                bank_account_holder: item.bank_account_holder || '',
                status: item.status || 'approved'
            };
            this.editFormUrl = '{{ url("admin/notaris/commission") }}/' + item.id;
            this.editModalOpen = true;
        }
    }
}
</script>
@endsection
