@extends('layouts.admin')

@section('title', 'Setup Harga Layanan')

@section('content')
@php
    $durationLabels = [
        'hour'  => 'Jam',
        'hours' => 'Jam',
        'day'   => 'Hari',
        'week'  => 'Minggu',
        'month' => 'Bulan',
        'year'  => 'Tahun',
    ];

    $roomsJson = [];
    foreach ($rooms as $r) {
        $roomsJson[] = [
            'id'           => (int) $r->id,
            'location_id'  => (int) $r->location_id,
            'room_type_id' => $r->room_type_id !== null ? (int) $r->room_type_id : null,
            'room_number'  => (string) $r->room_number,
        ];
    }

    $roomTypesJson = [];
    foreach ($roomTypes as $rt) {
        $rtLower = strtolower(trim((string) $rt->name));
        $usesRoom = str_contains($rtLower, 'private office')
            || str_contains($rtLower, 'meeting room')
            || str_contains($rtLower, 'sharing room');
        $usesCoffeeBreak = str_contains($rtLower, 'meeting room')
            || str_contains($rtLower, 'event space');
        $roomTypesJson[] = [
            'id'                => (int) $rt->id,
            'name'              => (string) $rt->name,
            'uses_room'         => $usesRoom,
            'uses_coffee_break' => $usesCoffeeBreak,
        ];
    }

    $activePricePayloads = [];
    foreach ($activePrices as $p) {
        $resolvedLocName = $p->location->name
            ?? $p->room?->location?->name
            ?? ($p->location_id ? ('Cabang #' . $p->location_id) : 'Global / Semua Cabang');
        $rtName = $p->roomType->name ?? ('Tipe #' . $p->room_type_id);
        $rtNameLower = strtolower(trim((string) $rtName));
        $pUsesCoffeeBreak = str_contains($rtNameLower, 'meeting room')
            || str_contains($rtNameLower, 'event space');

        $activePricePayloads[$p->id] = [
            'id'                  => (int) $p->id,
            'location_name'       => $resolvedLocName,
            'room_type_name'      => $rtName,
            'uses_coffee_break'   => $pUsesCoffeeBreak,
            'category_name'       => $p->category->name ?? 'Default / Umum',
            'room_label'          => $p->room ? ('Ruang ' . $p->room->room_number) : 'Tarif Umum (Semua Ruang)',
            'duration_type'       => (string) $p->duration_type,
            'duration_label'      => $p->duration . ' ' . ($durationLabels[$p->duration_type] ?? ucfirst((string) $p->duration_type)),
            'base_price'          => (float) $p->base_price,
            'deposit'             => (float) ($p->deposit ?? 0),
            'coffee_break_option' => (string) ($p->coffee_break_option ?? ''),
            'coffee_break_price'  => (float) ($p->coffee_break_price ?? 0),
            'update_url'          => route('admin.finance.service-prices.update', $p->id),
            'destroy_url'         => route('admin.finance.service-prices.destroy', $p->id),
        ];
    }

    $deletedPricePayloads = [];
    foreach ($deletedPrices as $dp) {
        $resolvedDeletedLoc = $dp->location->name
            ?? $dp->room?->location?->name
            ?? ($dp->location_id ? ('Cabang #' . $dp->location_id) : 'Global / Semua Cabang');

        $deletedPricePayloads[$dp->id] = [
            'id'             => (int) $dp->id,
            'location_name'  => $resolvedDeletedLoc,
            'room_type_name' => $dp->roomType->name ?? ('Tipe #' . $dp->room_type_id),
            'category_name'  => $dp->category->name ?? 'Default / Umum',
            'room_label'     => $dp->room ? ('Ruang ' . $dp->room->room_number) : 'Tarif Umum',
            'duration_label' => $dp->duration . ' ' . ($durationLabels[$dp->duration_type] ?? ucfirst((string) $dp->duration_type)),
            'base_price'     => (float) $dp->base_price,
            'restore_url'    => route('admin.finance.service-prices.restore', $dp->id),
        ];
    }
@endphp

<div class="space-y-6" x-data="financeServicePriceManager()">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between text-sm shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                </div>
                <div>
                    <p class="font-bold text-emerald-900">Berhasil</p>
                    <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold p-1 cursor-pointer">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center justify-between text-sm shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                </div>
                <div>
                    <p class="font-bold text-rose-900">Perhatian</p>
                    <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold p-1 cursor-pointer">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-sm shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-bold text-rose-900">Validasi Gagal</p>
                    <ul class="list-disc list-inside text-xs text-rose-700 mt-1 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="$el.closest('.p-4').remove()" class="text-rose-500 hover:text-rose-700 font-bold p-1 cursor-pointer">&times;</button>
            </div>
        </div>
    @endif

    {{-- 1. HEADER SECTION --}}
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="space-y-1.5">
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                Setup Harga Layanan (Master Tarif)
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 max-w-2xl leading-relaxed">
                Kelola tarif dasar layanan, deposit, dan coffee break per cabang. Perubahan harga hanya berlaku pada booking checkout baru dan tidak mengubah transaksi maupun kontrak yang sudah berjalan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button type="button"
                    @click="openCreateModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Tarif Baru</span>
            </button>
        </div>
    </div>

    {{-- Info Fallback Harga Multi-Cabang --}}
    <div class="p-4 bg-blue-50 border border-blue-200 text-blue-900 rounded-2xl flex items-start gap-3 text-xs sm:text-sm shadow-sm">
        <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center flex-shrink-0 mt-0.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="space-y-0.5 leading-relaxed">
            <p class="font-bold text-blue-900">Info Fallback Harga Multi-Cabang</p>
            <p class="text-xs text-blue-800">
                Halaman booking memprioritaskan <strong>tarif khusus cabang yang dipilih</strong>. Jika suatu cabang belum memiliki tarif untuk layanan/durasi tertentu, sistem otomatis menggunakan <strong>tarif Global</strong> atau <strong>tarif default Urban Office - Merr</strong>.
            </p>
        </div>
    </div>

    {{-- 2. SUMMARY CARDS --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Tarif Aktif</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($activeCount) }}</p>
                <p class="text-xs text-emerald-600 font-medium mt-1">Berlaku di checkout terbaru</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Tarif Nonaktif (Soft Delete)</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($deletedCount) }}</p>
                <p class="text-xs text-slate-500 font-medium mt-1">Dapat diaktifkan kembali</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Perubahan Bulan Ini</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($monthlyChangesCount) }}</p>
                <p class="text-xs text-indigo-600 font-medium mt-1">Tercatat di riwayat audit</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
    </div>

    {{-- 3. MAIN CARD WITH TABS --}}
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">

        {{-- Tabs Navigation --}}
        <div class="border-b border-slate-200 px-5 pt-4 flex flex-wrap items-center gap-2 bg-slate-50">
            <a href="{{ route('admin.finance.service-prices.index', array_merge(request()->except(['page', 'deleted_page', 'history_page', 'tab']), ['tab' => 'active'])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold rounded-t-xl border-b-2 transition {{ $activeTab === 'active' ? 'bg-white text-orange-600 border-orange-500' : 'text-slate-600 border-transparent hover:text-orange-600' }}">
                <span>Tarif Aktif</span>
                <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'active' ? 'bg-orange-100 text-orange-700' : 'bg-slate-200 text-slate-600' }}">{{ $activeCount }}</span>
            </a>

            <a href="{{ route('admin.finance.service-prices.index', ['tab' => 'deleted']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold rounded-t-xl border-b-2 transition {{ $activeTab === 'deleted' ? 'bg-white text-orange-600 border-orange-500' : 'text-slate-600 border-transparent hover:text-orange-600' }}">
                <span>Tarif Nonaktif (Soft Delete)</span>
                <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'deleted' ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600' }}">{{ $deletedCount }}</span>
            </a>

            <a href="{{ route('admin.finance.service-prices.index', ['tab' => 'history']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold rounded-t-xl border-b-2 transition {{ $activeTab === 'history' ? 'bg-white text-orange-600 border-orange-500' : 'text-slate-600 border-transparent hover:text-orange-600' }}">
                <span>Riwayat Perubahan Harga</span>
                <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'history' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-600' }}">{{ $monthlyChangesCount }}</span>
            </a>
        </div>

        {{-- ==================== TAB 1: TARIF AKTIF ==================== --}}
        @if($activeTab === 'active')
            <div class="p-5 border-b border-slate-100 bg-white">
                <form method="GET" action="{{ route('admin.finance.service-prices.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <input type="hidden" name="tab" value="active">

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Cabang</label>
                        <select name="location_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-orange-500 focus:outline-none">
                            <option value="">Semua Cabang</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ (string) request('location_id') === (string) $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe Ruang / Layanan</label>
                        <select name="room_type_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-orange-500 focus:outline-none">
                            <option value="">Semua Layanan</option>
                            @foreach($roomTypes as $rt)
                                <option value="{{ $rt->id }}" {{ (string) request('room_type_id') === (string) $rt->id ? 'selected' : '' }}>
                                    {{ $rt->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori / Paket</label>
                        <select name="service_category_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-orange-500 focus:outline-none">
                            <option value="">Semua Kategori</option>
                            @foreach($serviceCategories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) request('service_category_id') === (string) $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Satuan Durasi</label>
                        <select name="duration_type" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-orange-500 focus:outline-none">
                            <option value="">Semua Durasi</option>
                            <option value="hour" {{ request('duration_type') === 'hour' ? 'selected' : '' }}>Jam (hour)</option>
                            <option value="day" {{ request('duration_type') === 'day' ? 'selected' : '' }}>Hari (day)</option>
                            <option value="week" {{ request('duration_type') === 'week' ? 'selected' : '' }}>Minggu (week)</option>
                            <option value="month" {{ request('duration_type') === 'month' ? 'selected' : '' }}>Bulan (month)</option>
                            <option value="year" {{ request('duration_type') === 'year' ? 'selected' : '' }}>Tahun (year)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Ruangan / Kata Kunci</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: 202, Priority, Merr..."
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-orange-500 focus:outline-none">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                            Filter
                        </button>
                        <a href="{{ route('admin.finance.service-prices.index', ['tab' => 'active']) }}"
                           class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3.5">Cabang & Ruangan</th>
                            <th class="px-5 py-3.5">Layanan & Durasi</th>
                            <th class="px-5 py-3.5 text-right">Harga Dasar</th>
                            <th class="px-5 py-3.5 text-right">Deposit</th>
                            <th class="px-5 py-3.5">Paket + Coffee Break</th>
                            <th class="px-5 py-3.5">Terakhir Diubah</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse($activePrices as $price)
                            <tr class="hover:bg-orange-50/40 transition">
                                <td class="px-5 py-4 align-top">
                                    <p class="font-bold text-slate-900">{{ $price->location->name ?? $price->room?->location?->name ?? ($price->location_id ? ('Cabang #' . $price->location_id) : 'Global / Semua Cabang') }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        @if($price->room)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold">Ruang {{ $price->room->room_number }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium">Tarif Umum</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <p class="font-bold text-slate-800">{{ $price->roomType->name ?? ('Tipe #' . $price->room_type_id) }}</p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        @if($price->category)
                                            <span class="px-2 py-0.5 rounded-md bg-orange-50 text-orange-700 text-xs font-semibold">{{ $price->category->name }}</span>
                                        @endif
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-semibold">
                                            {{ $price->duration }} {{ $durationLabels[$price->duration_type] ?? ucfirst((string) $price->duration_type) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                    <p class="font-extrabold text-slate-900">Rp {{ number_format((float) $price->base_price, 0, ',', '.') }}</p>
                                    @if($price->previous_price !== null && (float) $price->previous_price !== (float) $price->base_price)
                                        <p class="text-xs text-slate-400 line-through mt-0.5">Rp {{ number_format((float) $price->previous_price, 0, ',', '.') }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                    @if((float) ($price->deposit ?? 0) > 0)
                                        <span class="font-semibold text-slate-800">Rp {{ number_format((float) $price->deposit, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-slate-400 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    @php
                                        $cbRaw = trim((string) ($price->coffee_break_option ?? ''));
                                        $cbLabel = match(strtolower($cbRaw)) {
                                            '1', '1x' => '1x Coffee Break',
                                            '2', '2x' => '2x Coffee Break',
                                            '', '0'   => null,
                                            default   => $cbRaw,
                                        };
                                    @endphp
                                    @if($cbLabel || (float) ($price->coffee_break_price ?? 0) > 0)
                                        <p class="text-xs font-semibold text-slate-700">{{ $cbLabel ?: 'Coffee Break' }}</p>
                                        <p class="text-xs text-slate-500">Rp {{ number_format((float) ($price->coffee_break_price ?? 0), 0, ',', '.') }}</p>
                                    @else
                                        <span class="text-slate-400 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    @if($price->reviewed_at)
                                        <p class="text-xs font-semibold text-slate-700">{{ $price->reviewed_by ?: 'Finance' }}</p>
                                        <p class="text-xs text-slate-400">{{ $price->reviewed_at->format('d M Y H:i') }}</p>
                                    @else
                                        <p class="text-xs text-slate-400">{{ $price->updated_at ? $price->updated_at->format('d M Y H:i') : '—' }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="openEditModal({{ $price->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold transition cursor-pointer">
                                            Edit Harga
                                        </button>
                                        <button type="button"
                                                @click="openDeleteModal({{ $price->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer">
                                            Nonaktifkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-slate-500 text-sm">
                                    Belum ada tarif layanan yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($activePrices->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50">
                    {{ $activePrices->links('vendor.pagination.custom') }}
                </div>
            @endif
        @endif

        {{-- ==================== TAB 2: TARIF NONAKTIF (SOFT DELETE) ==================== --}}
        @if($activeTab === 'deleted')
            <div class="p-4 bg-amber-50 border-b border-amber-200 text-xs text-amber-800 flex items-center gap-2.5">
                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Tarif yang dinonaktifkan (soft delete) disembunyikan dari form booking baru, namun tetap aman untuk histori transaksi lama dan dapat diaktifkan kembali kapan saja.</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3.5">Cabang & Ruangan</th>
                            <th class="px-5 py-3.5">Layanan & Durasi</th>
                            <th class="px-5 py-3.5 text-right">Harga Terakhir</th>
                            <th class="px-5 py-3.5">Alasan Nonaktif</th>
                            <th class="px-5 py-3.5">Waktu Nonaktif</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse($deletedPrices as $dp)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-4 align-top">
                                    <p class="font-bold text-slate-800">{{ $dp->location->name ?? $dp->room?->location?->name ?? ($dp->location_id ? ('Cabang #' . $dp->location_id) : 'Global / Semua Cabang') }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $dp->room ? ('Ruang ' . $dp->room->room_number) : 'Tarif Umum' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <p class="font-bold text-slate-700">{{ $dp->roomType->name ?? ('Tipe #' . $dp->room_type_id) }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $dp->category->name ?? 'Default' }} • {{ $dp->duration }} {{ $durationLabels[$dp->duration_type] ?? ucfirst((string) $dp->duration_type) }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                    <span class="font-bold text-slate-700">Rp {{ number_format((float) $dp->base_price, 0, ',', '.') }}</span>
                                </td>
                                <td class="px-5 py-4 align-top max-w-xs">
                                    <p class="text-xs text-slate-600">{{ $dp->deletion_reason ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <p class="text-xs text-slate-500">{{ $dp->deleted_at ? $dp->deleted_at->format('d M Y H:i') : '—' }}</p>
                                </td>
                                <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                    <button type="button"
                                            @click="openRestoreModal({{ $dp->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                                        Aktifkan Kembali
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-500 text-sm">
                                    Tidak ada tarif nonaktif (soft delete) saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($deletedPrices->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50">
                    {{ $deletedPrices->links('vendor.pagination.custom') }}
                </div>
            @endif
        @endif

        {{-- ==================== TAB 3: RIWAYAT PERUBAHAN HARGA ==================== --}}
        @if($activeTab === 'history')
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3.5">Waktu & User</th>
                            <th class="px-5 py-3.5">Aksi</th>
                            <th class="px-5 py-3.5">Item Tarif</th>
                            <th class="px-5 py-3.5">Perubahan Harga</th>
                            <th class="px-5 py-3.5">Alasan / Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse($priceHistories as $h)
                            @php
                                $actionMeta = match($h->action) {
                                    'created'      => ['label' => 'Tarif Baru', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                    'updated'      => ['label' => 'Ubah Harga', 'class' => 'bg-blue-50 text-blue-700 border-blue-200'],
                                    'soft_deleted' => ['label' => 'Dinonaktifkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
                                    'restored'     => ['label' => 'Diaktifkan Kembali', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                    default        => ['label' => ucfirst((string) $h->action), 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
                                };
                                $sp = $h->servicePrice;
                                $deltaBase = ($h->old_base_price !== null && $h->new_base_price !== null)
                                    ? ((float) $h->new_base_price - (float) $h->old_base_price)
                                    : null;
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <p class="font-bold text-slate-800">{{ $h->changed_by_name ?: 'Finance' }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">{{ $h->created_at ? $h->created_at->format('d M Y H:i') : '—' }}</p>
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $actionMeta['class'] }}">
                                        {{ $actionMeta['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <p class="font-bold text-slate-800">{{ $h->location->name ?? $sp?->room?->location?->name ?? ($h->location_id ? ('Cabang #' . $h->location_id) : 'Global / Semua Cabang') }}</p>
                                    @if($sp)
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            {{ $sp->roomType->name ?? ('Tipe #' . $sp->room_type_id) }}
                                            @if($sp->category) • {{ $sp->category->name }} @endif
                                            @if($sp->room) • Ruang {{ $sp->room->room_number }} @endif
                                            • {{ $sp->duration }} {{ $durationLabels[$sp->duration_type] ?? $sp->duration_type }}
                                        </p>
                                    @else
                                        <p class="text-xs text-slate-400 mt-0.5">Tarif ID #{{ $h->service_price_id }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    @if($h->action === 'created')
                                        <p class="font-bold text-emerald-700">Rp {{ number_format((float) $h->new_base_price, 0, ',', '.') }}</p>
                                    @elseif($h->action === 'updated')
                                        <p class="text-xs text-slate-400 line-through">Rp {{ number_format((float) $h->old_base_price, 0, ',', '.') }}</p>
                                        <p class="font-bold text-slate-900">
                                            Rp {{ number_format((float) $h->new_base_price, 0, ',', '.') }}
                                            @if($deltaBase !== null && $deltaBase != 0)
                                                <span class="ml-1 text-xs font-bold {{ $deltaBase > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                                    ({{ $deltaBase > 0 ? '+' : '' }}Rp {{ number_format($deltaBase, 0, ',', '.') }})
                                                </span>
                                            @endif
                                        </p>
                                    @else
                                        <p class="font-semibold text-slate-700">Rp {{ number_format((float) ($h->new_base_price ?? $h->old_base_price ?? 0), 0, ',', '.') }}</p>
                                    @endif

                                    @if((float) ($h->old_deposit ?? 0) !== (float) ($h->new_deposit ?? 0))
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Deposit: Rp {{ number_format((float) ($h->old_deposit ?? 0), 0, ',', '.') }} &rarr; Rp {{ number_format((float) ($h->new_deposit ?? 0), 0, ',', '.') }}
                                        </p>
                                    @endif
                                    @if((float) ($h->old_coffee_break_price ?? 0) !== (float) ($h->new_coffee_break_price ?? 0))
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Coffee Break: Rp {{ number_format((float) ($h->old_coffee_break_price ?? 0), 0, ',', '.') }} &rarr; Rp {{ number_format((float) ($h->new_coffee_break_price ?? 0), 0, ',', '.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top max-w-sm">
                                    <p class="text-xs text-slate-600 leading-relaxed">{{ $h->reason ?: '—' }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-500 text-sm">
                                    Belum ada riwayat perubahan harga yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($priceHistories, 'hasPages') && $priceHistories->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50">
                    {{ $priceHistories->links('vendor.pagination.custom') }}
                </div>
            @endif
        @endif

    </div>

    {{-- ==================== MODAL 1: TAMBAH TARIF BARU ==================== --}}
    <div x-show="showCreateModal" x-cloak
         style="position: fixed; inset: 0; z-index: 99999; background-color: rgba(255, 255, 255, 0.55); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showCreateModal = false">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden my-auto"
             @click.away="showCreateModal = false">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Tambah Tarif Layanan Baru</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Tarif baru akan langsung aktif untuk booking checkout terbaru.</p>
                </div>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-2 cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.finance.service-prices.store') }}" @submit="isSubmitting = true" class="p-6 space-y-4 max-h-screen overflow-y-auto">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Cabang <span class="text-rose-500">*</span></label>
                        <select name="location_id" x-model="createForm.location_id" @change="createForm.room_id = ''" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none">
                            <option value="">-- Pilih Cabang --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Ruang / Layanan <span class="text-rose-500">*</span></label>
                        <select name="room_type_id" x-model="createForm.room_type_id"
                                @change="if (!selectedRoomTypeUsesRoom()) { createForm.room_id = ''; } if (!selectedRoomTypeUsesCoffeeBreak()) { createForm.coffee_break_option = ''; createForm.coffee_break_price = 0; }" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none">
                            <option value="">-- Pilih Layanan --</option>
                            @foreach($roomTypes as $rt)
                                <option value="{{ $rt->id }}">{{ $rt->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kategori / Paket (Opsional)</label>
                        <select name="service_category_id" x-model="createForm.service_category_id"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none">
                            <option value="">Tanpa Kategori / Default</option>
                            @foreach($serviceCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Ruangan Spesifik (Opsional)
                            <span x-show="createForm.room_type_id && !selectedRoomTypeUsesRoom()" x-cloak class="font-normal text-slate-400">(Tidak perlu ruangan)</span>
                        </label>
                        <select name="room_id" x-model="createForm.room_id"
                                :disabled="createForm.room_type_id && !selectedRoomTypeUsesRoom()"
                                :class="(createForm.room_type_id && !selectedRoomTypeUsesRoom()) ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-800'"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                            <option value="">Tarif Umum (Semua Ruangan)</option>
                            <template x-if="!createForm.location_id || !createForm.room_type_id">
                                <option value="" disabled>— Pilih cabang &amp; layanan dulu untuk melihat ruangan —</option>
                            </template>
                            <template x-if="createForm.location_id && selectedRoomTypeUsesRoom() && filteredRooms().length === 0">
                                <option value="" disabled>— Belum ada ruangan di cabang ini (tambahkan di Room &amp; Space) —</option>
                            </template>
                            <template x-for="room in filteredRooms()" :key="room.id">
                                <option :value="room.id" x-text="'Ruang ' + room.room_number"></option>
                            </template>
                        </select>
                        <p x-show="createForm.location_id && selectedRoomTypeUsesRoom() && filteredRooms().length === 0" x-cloak
                           class="mt-1.5 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5 leading-snug">
                            Belum ada ruangan terdaftar di cabang ini. Tambahkan ruangan terlebih dahulu di halaman
                            <a href="{{ route('admin.room-management') }}" target="_blank" rel="noopener"
                               class="font-bold underline text-orange-600 hover:text-orange-700">Room &amp; Space</a>
                            (atau biarkan <strong>Tarif Umum</strong>).
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Durasi <span class="text-rose-500">*</span></label>
                        <input type="number" name="duration" x-model="createForm.duration" min="1" max="120" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Satuan Durasi <span class="text-rose-500">*</span></label>
                        <select name="duration_type" x-model="createForm.duration_type"
                                @change="if (!isDepositAllowed(createForm.duration_type)) { createForm.deposit = 0; }" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none">
                            <option value="hour">Jam (hour)</option>
                            <option value="day">Hari (day)</option>
                            <option value="week">Minggu (week)</option>
                            <option value="month">Bulan (month)</option>
                            <option value="year">Tahun (year)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Dasar (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number" name="base_price" x-model="createForm.base_price" min="0" step="1" required placeholder="Contoh: 3500000"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Deposit (Rp)
                            <span x-show="!isDepositAllowed(createForm.duration_type)" class="font-normal text-slate-400">(Khusus Bulan / Tahun)</span>
                        </label>
                        <input type="number" name="deposit" x-model="createForm.deposit" min="0" step="1" placeholder="0"
                               :readonly="!isDepositAllowed(createForm.duration_type)"
                               :class="!isDepositAllowed(createForm.duration_type) ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-800'"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                            <label class="block text-xs font-bold text-slate-700">Opsi Coffee Break</label>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                Khusus Meeting Room &amp; Event Space
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-bold transition"
                                   :class="createForm.coffee_break_option === '' ? 'bg-orange-50 border-orange-500 text-orange-700 cursor-pointer' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer'">
                                <input type="radio" name="coffee_break_option" value="" x-model="createForm.coffee_break_option" @change="createForm.coffee_break_price = 0" class="text-orange-500 focus:ring-orange-500">
                                <span>Tanpa</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-bold transition"
                                   :class="!selectedRoomTypeUsesCoffeeBreak() ? 'bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : (createForm.coffee_break_option === '1' ? 'bg-orange-50 border-orange-500 text-orange-700 cursor-pointer' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer')">
                                <input type="radio" name="coffee_break_option" value="1" x-model="createForm.coffee_break_option" :disabled="!selectedRoomTypeUsesCoffeeBreak()" class="text-orange-500 focus:ring-orange-500">
                                <span>1x</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-bold transition"
                                   :class="!selectedRoomTypeUsesCoffeeBreak() ? 'bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : (createForm.coffee_break_option === '2' ? 'bg-orange-50 border-orange-500 text-orange-700 cursor-pointer' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer')">
                                <input type="radio" name="coffee_break_option" value="2" x-model="createForm.coffee_break_option" :disabled="!selectedRoomTypeUsesCoffeeBreak()" class="text-orange-500 focus:ring-orange-500">
                                <span>2x</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Harga Paket + Coffee Break (Rp)</label>
                        <input type="number" name="coffee_break_price" x-model="createForm.coffee_break_price" min="0" step="1" placeholder="Contoh: 800000"
                               :readonly="!selectedRoomTypeUsesCoffeeBreak() || createForm.coffee_break_option === ''"
                               :class="(!selectedRoomTypeUsesCoffeeBreak() || createForm.coffee_break_option === '') ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-800'"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                        <p x-show="selectedRoomTypeUsesCoffeeBreak() && createForm.coffee_break_option !== ''" x-cloak class="mt-1 text-xs text-slate-500">
                            Isi <strong>total harga sewa + CB</strong> (bukan selisih biaya CB-nya saja).
                        </p>
                        <p x-show="selectedRoomTypeUsesCoffeeBreak() && createForm.coffee_break_option !== '' && Number(createForm.base_price || 0) > 0 && Number(createForm.coffee_break_price || 0) < Number(createForm.base_price || 0)" x-cloak
                           class="mt-1 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1">
                            Perhatian: Nominal lebih kecil dari Harga Dasar. Pastikan sudah memasukkan total harga sewa termasuk Coffee Break.
                        </p>
                    </div>
                </div>

                {{-- Real-time Duplicate Guard Alert --}}
                <div x-show="duplicateMatch()" x-cloak
                     class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-2">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <div class="space-y-1">
                            <p class="font-bold text-rose-900">Kombinasi tarif ini sudah terdaftar aktif!</p>
                            <p class="leading-relaxed">
                                Harga dasar yang sedang berlaku: <strong x-text="duplicateMatch() ? formatRupiah(duplicateMatch().base_price) : ''"></strong>.
                                Silakan gunakan <strong>Edit Harga</strong> pada tarif yang sudah ada untuk mengubah nominalnya.
                            </p>
                            <template x-if="duplicateMatch() && activePayloads[duplicateMatch().id]">
                                <button type="button"
                                        @click="const dupId = duplicateMatch().id; showCreateModal = false; openEditModal(dupId);"
                                        class="mt-1 inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                                    <span>Buka Edit Harga Tarif Ini</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Alasan Penambahan</label>
                    <textarea name="reason" x-model="createForm.reason" rows="2" placeholder="Contoh: Tarif paket baru Q4 2026"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                    <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="Boolean(duplicateMatch()) || isSubmitting"
                            :class="(duplicateMatch() || isSubmitting) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-orange-600 cursor-pointer'"
                            class="px-5 py-2 rounded-xl bg-orange-500 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                        <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Tarif Baru'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================== MODAL 2: EDIT HARGA (WITH LIVE DELTA & CONFIRMATION) ==================== --}}
    <div x-show="showEditModal" x-cloak
         style="position: fixed; inset: 0; z-index: 99999; background-color: rgba(255, 255, 255, 0.55); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showEditModal = false">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-auto"
             @click.away="showEditModal = false">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Edit Harga Layanan</h2>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="editForm.location_name + ' • ' + editForm.room_type_name + ' (' + editForm.duration_label + ')'"></p>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-2 cursor-pointer">&times;</button>
            </div>

            <form method="POST" :action="editForm.update_url" @submit="isSubmitting = true" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                @foreach(['location_id', 'room_type_id', 'service_category_id', 'duration_type', 'search'] as $filterKey)
                    @if(request()->filled($filterKey))
                        <input type="hidden" name="{{ $filterKey }}" value="{{ request($filterKey) }}">
                    @endif
                @endforeach

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Cabang & Ruangan</span>
                        <span class="font-bold text-slate-800" x-text="editForm.location_name + ' — ' + editForm.room_label"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Layanan / Kategori</span>
                        <span class="font-bold text-slate-800" x-text="editForm.room_type_name + ' • ' + editForm.category_name + ' (' + editForm.duration_label + ')'"></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Dasar Baru (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number" name="base_price" x-model="editForm.base_price" min="0" step="1" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-900 focus:border-orange-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Deposit (Rp)
                            <span x-show="!isDepositAllowed(editForm.duration_type)" class="font-normal text-slate-400">(Khusus Bulan / Tahun)</span>
                        </label>
                        <input type="number" name="deposit" x-model="editForm.deposit" min="0" step="1"
                               :readonly="!isDepositAllowed(editForm.duration_type)"
                               :class="!isDepositAllowed(editForm.duration_type) ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-800'"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                            <label class="block text-xs font-bold text-slate-700">Opsi Coffee Break</label>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                Khusus Meeting Room &amp; Event Space
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-bold transition"
                                   :class="!editForm.uses_coffee_break ? 'bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : (editForm.coffee_break_option === '' ? 'bg-orange-50 border-orange-500 text-orange-700 cursor-pointer' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer')">
                                <input type="radio" name="coffee_break_option" value="" x-model="editForm.coffee_break_option" :disabled="!editForm.uses_coffee_break" @change="editForm.coffee_break_price = 0" class="text-orange-500 focus:ring-orange-500">
                                <span>Tanpa</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-bold transition"
                                   :class="!editForm.uses_coffee_break ? 'bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : (editForm.coffee_break_option === '1' ? 'bg-orange-50 border-orange-500 text-orange-700 cursor-pointer' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer')">
                                <input type="radio" name="coffee_break_option" value="1" x-model="editForm.coffee_break_option" :disabled="!editForm.uses_coffee_break" class="text-orange-500 focus:ring-orange-500">
                                <span>1x</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-bold transition"
                                   :class="!editForm.uses_coffee_break ? 'bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : (editForm.coffee_break_option === '2' ? 'bg-orange-50 border-orange-500 text-orange-700 cursor-pointer' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer')">
                                <input type="radio" name="coffee_break_option" value="2" x-model="editForm.coffee_break_option" :disabled="!editForm.uses_coffee_break" class="text-orange-500 focus:ring-orange-500">
                                <span>2x</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Harga Paket + Coffee Break (Rp)</label>
                        <input type="number" name="coffee_break_price" x-model="editForm.coffee_break_price" min="0" step="1"
                               :readonly="!editForm.uses_coffee_break || editForm.coffee_break_option === ''"
                               :class="(!editForm.uses_coffee_break || editForm.coffee_break_option === '') ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-800'"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                        <p x-show="editForm.uses_coffee_break && editForm.coffee_break_option !== ''" x-cloak class="mt-1 text-xs text-slate-500">
                            Isi <strong>total harga sewa + CB</strong> (bukan selisih biaya CB-nya saja).
                        </p>
                        <p x-show="editForm.uses_coffee_break && editForm.coffee_break_option !== '' && Number(editForm.base_price || 0) > 0 && Number(editForm.coffee_break_price || 0) < Number(editForm.base_price || 0)" x-cloak
                           class="mt-1 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1">
                            Perhatian: Nominal lebih kecil dari Harga Dasar. Pastikan sudah memasukkan total harga sewa termasuk Coffee Break.
                        </p>
                    </div>
                </div>

                {{-- Live Price Delta Preview --}}
                <div class="p-4 rounded-2xl border"
                     :class="priceDelta() > 0 ? 'bg-emerald-50 border-emerald-200' : (priceDelta() < 0 ? 'bg-rose-50 border-rose-200' : 'bg-slate-50 border-slate-200')">
                    <p class="text-xs font-bold text-slate-700 mb-2">Simulasi Perubahan Harga Dasar</p>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-500 line-through" x-text="formatRupiah(editForm.old_base_price)"></span>
                            <span class="text-slate-400">&rarr;</span>
                            <span class="font-extrabold text-slate-900" x-text="formatRupiah(editForm.base_price)"></span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold"
                              :class="priceDelta() > 0 ? 'bg-emerald-100 text-emerald-700' : (priceDelta() < 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600')"
                              x-text="priceDeltaLabel()"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Perubahan Harga <span class="text-rose-500">*</span></label>
                    <textarea name="reason" x-model="editForm.reason" rows="2" minlength="3" required
                              placeholder="Wajib diisi, misal: Penyesuaian tarif operasional cabang Q4 2026"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-500 focus:outline-none"></textarea>
                </div>

                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                    <input type="checkbox" x-model="editForm.confirmed" class="mt-0.5 rounded border-amber-400 text-orange-600 focus:ring-orange-500">
                    <span class="text-xs text-amber-900 leading-relaxed">
                        Saya memastikan nominal harga baru sudah benar dan memahami bahwa perubahan ini hanya berlaku untuk booking checkout terbaru serta akan dicatat permanen di riwayat audit.
                    </span>
                </label>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                    <button type="button" @click="showEditModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="!editForm.confirmed || (editForm.reason || '').trim().length < 3 || isSubmitting"
                            :class="(!editForm.confirmed || (editForm.reason || '').trim().length < 3 || isSubmitting) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-orange-600 cursor-pointer'"
                            class="px-5 py-2 rounded-xl bg-orange-500 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                        <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan Harga'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================== MODAL 3: NONAKTIFKAN TARIF (SOFT DELETE) ==================== --}}
    <div x-show="showDeleteModal" x-cloak
         style="position: fixed; inset: 0; z-index: 99999; background-color: rgba(255, 255, 255, 0.55); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showDeleteModal = false">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden my-auto"
             @click.away="showDeleteModal = false">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-rose-50">
                <div>
                    <h2 class="text-base font-extrabold text-rose-900">Nonaktifkan Tarif (Soft Delete)</h2>
                    <p class="text-xs text-rose-700 mt-0.5">Tarif disembunyikan dari booking baru dan dapat diaktifkan kembali.</p>
                </div>
                <button type="button" @click="showDeleteModal = false" class="text-rose-400 hover:text-rose-700 text-xl font-bold px-2 cursor-pointer">&times;</button>
            </div>

            <form method="POST" :action="deleteForm.destroy_url" @submit="isSubmitting = true" class="p-6 space-y-4">
                @csrf
                @method('DELETE')

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <p class="font-bold text-slate-900" x-text="deleteForm.location_name + ' — ' + deleteForm.room_label"></p>
                    <p class="text-slate-600" x-text="deleteForm.room_type_name + ' • ' + deleteForm.category_name + ' (' + deleteForm.duration_label + ')'"></p>
                    <p class="font-extrabold text-slate-900 pt-1" x-text="'Harga saat ini: ' + formatRupiah(deleteForm.base_price)"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Penonaktifan <span class="text-rose-500">*</span></label>
                    <textarea name="reason" x-model="deleteForm.reason" rows="3" minlength="3" required
                              placeholder="Wajib diisi, misal: Paket durasi ini sudah tidak ditawarkan lagi"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-rose-500 focus:outline-none"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                    <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="(deleteForm.reason || '').trim().length < 3 || isSubmitting"
                            :class="((deleteForm.reason || '').trim().length < 3 || isSubmitting) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-rose-700 cursor-pointer'"
                            class="px-5 py-2 rounded-xl bg-rose-600 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                        <span x-text="isSubmitting ? 'Memproses...' : 'Ya, Nonaktifkan Tarif'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================== MODAL 4: AKTIFKAN KEMBALI (RESTORE) ==================== --}}
    <div x-show="showRestoreModal" x-cloak
         style="position: fixed; inset: 0; z-index: 99999; background-color: rgba(255, 255, 255, 0.55); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showRestoreModal = false">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden my-auto"
             @click.away="showRestoreModal = false">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-emerald-50">
                <div>
                    <h2 class="text-base font-extrabold text-emerald-900">Aktifkan Kembali Tarif</h2>
                    <p class="text-xs text-emerald-700 mt-0.5">Tarif akan kembali aktif pada form booking terbaru.</p>
                </div>
                <button type="button" @click="showRestoreModal = false" class="text-emerald-500 hover:text-emerald-700 text-xl font-bold px-2 cursor-pointer">&times;</button>
            </div>

            <form method="POST" :action="restoreForm.restore_url" @submit="isSubmitting = true" class="p-6 space-y-4">
                @csrf

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <p class="font-bold text-slate-900" x-text="restoreForm.location_name + ' — ' + restoreForm.room_label"></p>
                    <p class="text-slate-600" x-text="restoreForm.room_type_name + ' • ' + restoreForm.category_name + ' (' + restoreForm.duration_label + ')'"></p>
                    <p class="font-extrabold text-slate-900 pt-1" x-text="'Harga: ' + formatRupiah(restoreForm.base_price)"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Pengaktifan Kembali (Opsional)</label>
                    <textarea name="reason" x-model="restoreForm.reason" rows="2"
                              placeholder="Contoh: Paket dibuka kembali untuk promo akhir tahun"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                    <button type="button" @click="showRestoreModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="isSubmitting"
                            :class="isSubmitting ? 'opacity-50 cursor-not-allowed' : 'hover:bg-emerald-700 cursor-pointer'"
                            class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                        <span x-text="isSubmitting ? 'Memproses...' : 'Aktifkan Kembali'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
function financeServicePriceManager() {
    return {
        allRooms: @json($roomsJson),
        roomTypes: @json($roomTypesJson),
        activeSignatures: @json($activeSignatureIndex),
        activePayloads: @json($activePricePayloads),
        deletedPayloads: @json($deletedPricePayloads),

        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        showRestoreModal: false,
        isSubmitting: false,

        createForm: {
            location_id: '',
            room_type_id: '',
            service_category_id: '',
            room_id: '',
            duration: 1,
            duration_type: 'month',
            base_price: '',
            deposit: 0,
            coffee_break_option: '',
            coffee_break_price: 0,
            reason: '',
        },

        editForm: {
            id: null,
            location_name: '',
            room_type_name: '',
            uses_coffee_break: false,
            category_name: '',
            room_label: '',
            duration_type: '',
            duration_label: '',
            old_base_price: 0,
            base_price: 0,
            deposit: 0,
            coffee_break_option: '',
            coffee_break_price: 0,
            reason: '',
            confirmed: false,
            update_url: '',
        },

        deleteForm: {
            id: null,
            location_name: '',
            room_type_name: '',
            category_name: '',
            room_label: '',
            duration_label: '',
            base_price: 0,
            reason: '',
            destroy_url: '',
        },

        restoreForm: {
            id: null,
            location_name: '',
            room_type_name: '',
            category_name: '',
            room_label: '',
            duration_label: '',
            base_price: 0,
            reason: '',
            restore_url: '',
        },

        selectedRoomTypeUsesRoom() {
            if (!this.createForm.room_type_id) {
                return false;
            }
            const rtId = Number(this.createForm.room_type_id);
            const rt = this.roomTypes.find(item => Number(item.id) === rtId);
            return Boolean(rt && rt.uses_room);
        },

        selectedRoomTypeUsesCoffeeBreak() {
            if (!this.createForm.room_type_id) {
                return false;
            }
            const rtId = Number(this.createForm.room_type_id);
            const rt = this.roomTypes.find(item => Number(item.id) === rtId);
            return Boolean(rt && rt.uses_coffee_break);
        },

        filteredRooms() {
            if (!this.createForm.location_id || !this.selectedRoomTypeUsesRoom()) {
                return [];
            }
            const locId = Number(this.createForm.location_id);
            return this.allRooms.filter(r => Number(r.location_id) === locId);
        },

        duplicateMatch() {
            if (!this.createForm.location_id || !this.createForm.room_type_id || !this.createForm.duration_type || !this.createForm.duration) {
                return null;
            }
            const locId = Number(this.createForm.location_id);
            const rtId = Number(this.createForm.room_type_id);
            const catId = this.createForm.service_category_id ? Number(this.createForm.service_category_id) : null;
            const roomId = this.selectedRoomTypeUsesRoom() && this.createForm.room_id ? Number(this.createForm.room_id) : null;
            const durType = String(this.createForm.duration_type).toLowerCase() === 'hours' ? 'hour' : String(this.createForm.duration_type).toLowerCase();
            const dur = Number(this.createForm.duration);
            const cb = this.normalizeCoffeeOption(this.createForm.coffee_break_option);

            return this.activeSignatures.find(item =>
                Number(item.location_id) === locId &&
                Number(item.room_type_id) === rtId &&
                (item.service_category_id === null ? catId === null : Number(item.service_category_id) === catId) &&
                (item.room_id === null ? roomId === null : Number(item.room_id) === roomId) &&
                item.duration_type === durType &&
                Number(item.duration) === dur &&
                item.coffee_break_option === cb
            ) || null;
        },

        openCreateModal() {
            this.createForm = {
                location_id: '',
                room_type_id: '',
                service_category_id: '',
                room_id: '',
                duration: 1,
                duration_type: 'month',
                base_price: '',
                deposit: 0,
                coffee_break_option: '',
                coffee_break_price: 0,
                reason: '',
            };
            this.showCreateModal = true;
        },

        isDepositAllowed(durationType) {
            return durationType === 'month' || durationType === 'year';
        },

        normalizeCoffeeOption(raw) {
            const val = String(raw || '').trim().toLowerCase();
            if (val === '1' || val === '1x') return '1';
            if (val === '2' || val === '2x') return '2';
            return '';
        },

        openEditModal(id) {
            const p = this.activePayloads[id];
            if (!p) return;
            const normalizedCoffee = this.normalizeCoffeeOption(p.coffee_break_option);
            this.editForm = {
                id: p.id,
                location_name: p.location_name,
                room_type_name: p.room_type_name,
                uses_coffee_break: Boolean(p.uses_coffee_break),
                category_name: p.category_name,
                room_label: p.room_label,
                duration_type: p.duration_type || '',
                duration_label: p.duration_label,
                old_base_price: Number(p.base_price || 0),
                base_price: Number(p.base_price || 0),
                deposit: Number(p.deposit || 0),
                coffee_break_option: normalizedCoffee,
                coffee_break_price: normalizedCoffee === '' ? 0 : Number(p.coffee_break_price || 0),
                reason: '',
                confirmed: false,
                update_url: p.update_url,
            };
            this.showEditModal = true;
        },

        openDeleteModal(id) {
            const p = this.activePayloads[id];
            if (!p) return;
            this.deleteForm = {
                id: p.id,
                location_name: p.location_name,
                room_type_name: p.room_type_name,
                category_name: p.category_name,
                room_label: p.room_label,
                duration_label: p.duration_label,
                base_price: Number(p.base_price || 0),
                reason: '',
                destroy_url: p.destroy_url,
            };
            this.showDeleteModal = true;
        },

        openRestoreModal(id) {
            const p = this.deletedPayloads[id];
            if (!p) return;
            this.restoreForm = {
                id: p.id,
                location_name: p.location_name,
                room_type_name: p.room_type_name,
                category_name: p.category_name,
                room_label: p.room_label,
                duration_label: p.duration_label,
                base_price: Number(p.base_price || 0),
                reason: '',
                restore_url: p.restore_url,
            };
            this.showRestoreModal = true;
        },

        priceDelta() {
            const oldVal = Number(this.editForm.old_base_price || 0);
            const newVal = Number(this.editForm.base_price || 0);
            return newVal - oldVal;
        },

        priceDeltaLabel() {
            const oldVal = Number(this.editForm.old_base_price || 0);
            const delta = this.priceDelta();
            if (delta === 0) {
                return 'Tidak ada perubahan nominal';
            }
            const sign = delta > 0 ? '+' : '-';
            const absFormatted = this.formatRupiah(Math.abs(delta));
            if (oldVal > 0) {
                const pct = ((delta / oldVal) * 100).toFixed(1);
                return `${sign}${absFormatted} (${delta > 0 ? '+' : ''}${pct}%)`;
            }
            return `${sign}${absFormatted}`;
        },

        formatRupiah(value) {
            const num = Number(value || 0);
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        },
    };
}
</script>
@endsection
