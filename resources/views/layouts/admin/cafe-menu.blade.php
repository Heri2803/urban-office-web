@extends('layouts.admin')

@section('title', 'Manajemen Cafe & Menu F&B')

@section('content')
<div class="space-y-6" x-data="cafeMenuManager()" x-init="init()">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between text-sm shadow-xs animate-in fade-in">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                </div>
                <div>
                    <p class="font-bold text-emerald-900">Berhasil</p>
                    <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <button @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold p-1">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center justify-between text-sm shadow-xs animate-in fade-in">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                </div>
                <div>
                    <p class="font-bold text-rose-900">Perhatian</p>
                    <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
                </div>
            </div>
            <button @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold p-1">&times;</button>
        </div>
    @endif

    {{-- 1. HEADER SECTION --}}
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $isFinanceOrSuper ? 'bg-purple-50 text-purple-700 border border-purple-200/80' : 'bg-orange-50 text-orange-700 border border-orange-200/80' }}">
                    <span class="w-2 h-2 rounded-full {{ $isFinanceOrSuper ? 'bg-purple-500' : 'bg-orange-500' }}"></span>
                    <span>
                        @if($user->role === 'finance')
                            Role: Finance (Bypass Seluruh Cabang)
                        @elseif($user->role === 'superadmin' || in_array((int)$user->id, config('access.superadmin_user_ids', [])))
                            Role: Superadmin (Bypass Penuh)
                        @else
                            Role: Admin Cabang ({{ $locations->first()?->name ?? 'Cabang Terikat' }})
                        @endif
                    </span>
                </span>
                <span class="text-xs text-slate-400 font-medium">Urban Office Cafe Manager</span>
            </div>
            @if($activeTab === 'purchasing')
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Purchasing &amp; Stok Bahan Baku</h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-2xl">
                    Kelola master bahan baku, konversi kemasan, catat belanja masuk, serta pantau saldo stok dan harga modal bahan di cabang.
                </p>
            @elseif($activeTab === 'orders')
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Pesanan Cafe Masuk &amp; Rekap Pendapatan</h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-2xl">
                    Pantau pesanan pelanggan yang masuk, selesaikan antrean dapur, serta lihat estimasi pendapatan kotor, HPP, dan laba bersih.
                </p>
            @else
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Katalog Menu &amp; Sakelar Cafe</h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-2xl">
                    Kelola katalog makanan, minuman, dan snack, atur resep &amp; estimasi HPP, serta kendalikan sakelar operasional cafe cabang.
                </p>
            @endif
        </div>

        @if($activeTab === 'menu')
            <div class="flex items-center gap-3">
                <button @click="openCreateModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 active:scale-95 text-white font-bold text-xs sm:text-sm shadow-md shadow-orange-500/20 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Tambah Menu Baru</span>
                </button>
            </div>
        @endif
    </div>

    @if($activeTab === 'menu')
    {{-- 2. PANEL SAKELAR OPERASIONAL CAFE PER CABANG (is_cafe_enabled) --}}
    <div class="bg-gradient-to-br from-slate-50 via-white to-orange-50/30 rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    Sakelar Operasional Cafe Cabang
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Jika sakelar di-OFF, pelanggan tidak dapat memesan cafe dari katalog dan opsi add-on pada cabang tersebut otomatis disembunyikan.
                </p>
            </div>
            @if($isFinanceOrSuper)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    Finance Master Switch (Dapat toggle seluruh cabang)
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 pt-2">
            @forelse($locations as $loc)
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs flex items-center justify-between hover:border-orange-300 transition-colors">
                    <div class="min-w-0 pr-3">
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $loc->name }}</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5 truncate">{{ $loc->city?->name ?? 'Cabang Urban Office' }}</p>
                    </div>

                    {{-- Switch Operasional Cabang --}}
                    <div class="flex items-center gap-2.5 shrink-0">
                        <button type="button"
                                @click="toggleLocationCafe({{ $loc->id }}, '{{ addslashes($loc->name) }}')"
                                class="text-xs font-bold transition cursor-pointer px-1.5 py-0.5 rounded-md hover:bg-slate-100">
                            <span id="loc-status-{{ $loc->id }}" class="{{ $loc->is_cafe_enabled ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $loc->is_cafe_enabled ? 'AKTIF (Bisa Pesan)' : 'OFF (Read-Only)' }}
                            </span>
                        </button>

                        <button type="button"
                                @click="toggleLocationCafe({{ $loc->id }}, '{{ addslashes($loc->name) }}')"
                                id="btn-switch-loc-{{ $loc->id }}"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none shadow-inner {{ $loc->is_cafe_enabled ? 'bg-emerald-500' : 'bg-slate-300' }}"
                                style="width: 44px; height: 24px;"
                                role="switch"
                                aria-checked="{{ $loc->is_cafe_enabled ? 'true' : 'false' }}">
                            <span class="sr-only">Toggle Cafe Operasional</span>
                            <span aria-hidden="true" 
                                  id="knob-loc-{{ $loc->id }}"
                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out {{ $loc->is_cafe_enabled ? 'translate-x-5' : 'translate-x-0' }}"
                                  style="width: 20px; height: 20px;"></span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-4 bg-white rounded-2xl border border-gray-200 text-center text-xs text-slate-500">
                    Tidak ada cabang aktif yang terhubung.
                </div>
            @endforelse
        </div>
    </div>

    {{-- 3. FILTER & SEARCH BAR --}}
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.cafe-menu.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3.5">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                
                {{-- Search Input --}}
                <div class="relative flex-1">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama menu atau deskripsi..."
                           class="w-full pl-9 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>

                {{-- Filter Kategori --}}
                <select name="category" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-orange-500 transition">
                    <option value="all" {{ request('category') === 'all' || !request('category') ? 'selected' : '' }}>Semua Kategori</option>
                    <option value="minuman" {{ request('category') === 'minuman' ? 'selected' : '' }}>Kopi & Minuman</option>
                    <option value="makanan" {{ request('category') === 'makanan' ? 'selected' : '' }}>Makanan Berat</option>
                    <option value="snack" {{ request('category') === 'snack' ? 'selected' : '' }}>Snack & Pastry</option>
                    <option value="paket" {{ request('category') === 'paket' ? 'selected' : '' }}>Paket Bento / Box</option>
                </select>

                {{-- Filter Cabang (Hanya Muncul untuk Finance / Superadmin) --}}
                @if($isFinanceOrSuper)
                    <select name="branch" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-orange-500 transition">
                        <option value="">Semua Cakupan Cabang</option>
                        <option value="global" {{ request('branch') === 'global' ? 'selected' : '' }}>🌍 Menu Global (Semua Cabang)</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('branch') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} {{ $loc->is_cafe_enabled ? '' : '(Cafe Tutup / Read-Only)' }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if(request()->hasAny(['search', 'category', 'branch']))
                    <a href="{{ route('admin.cafe-menu.index') }}" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition text-center">
                        Reset Filter
                    </a>
                @endif
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Alert Warning jika Cabang yang Sedang Difilter Memiliki Status Cafe OFF --}}
    @php
        $filteredBranch = request('branch') ? $locations->firstWhere('id', request('branch')) : null;
    @endphp
    @if($filteredBranch && !$filteredBranch->is_cafe_enabled)
        <div class="bg-amber-50 border border-amber-200/90 rounded-2xl p-4 flex items-center gap-3 text-amber-900 shadow-2xs">
            <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div class="text-xs">
                <h4 class="font-bold text-amber-900">Perhatian: Sakelar Cafe Cabang {{ $filteredBranch->name }} sedang OFF (Nonaktif)</h4>
                <p class="text-amber-700 mt-0.5 leading-relaxed">
                    Katalog menu pada cabang ini saat ini berstatus <strong>Read-Only</strong> di sisi customer. Pelanggan dapat melihat menu namun tidak dapat memesan hingga sakelar operasional diaktifkan kembali.
                </p>
            </div>
        </div>
    @endif

    {{-- 4. MENU CATALOG GRID --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 sm:gap-7 items-stretch">
        @forelse($menus as $menu)
            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col justify-between h-full group">
                
                <div class="flex-1 flex flex-col">
                    {{-- Photo Container (Fixed exactly 180px across all cards) --}}
                    <div class="relative w-full bg-slate-100 overflow-hidden shrink-0" style="height: 180px; min-height: 180px; max-height: 180px;">
                        <img src="{{ $menu->image_url }}" 
                             alt="{{ $menu->name }}"
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1541167760496-1628856ab772?w=400&auto=format&fit=crop&q=80';"
                             class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-300"
                             style="height: 180px; width: 100%; object-fit: cover;">
                        
                        {{-- Overlay Nonaktif / Read-Only Customer --}}
                        <div id="overlay-avail-{{ $menu->id }}" class="absolute inset-0 bg-slate-950/40 backdrop-blur-[1px] flex items-center justify-center z-10 pointer-events-none {{ $menu->is_available ? 'hidden' : '' }}">
                            <span class="px-2.5 py-1 bg-rose-600 text-white rounded-full text-[10px] font-extrabold shadow-md flex items-center gap-1 tracking-wider uppercase">
                                🔒 Nonaktif / Read-Only
                            </span>
                        </div>

                        {{-- Category Badge --}}
                        <div class="absolute top-3 left-3 z-10">
                            @php
                                $badgeClass = match($menu->category) {
                                    'minuman' => 'bg-amber-500 text-white',
                                    'makanan' => 'bg-red-500 text-white',
                                    'snack'   => 'bg-yellow-500 text-white',
                                    default   => 'bg-orange-500 text-white',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $badgeClass }} shadow-sm">
                                {{ ucfirst($menu->category ?? 'Menu') }}
                            </span>
                        </div>

                        {{-- Branch Cafe Disabled Warning Pill --}}
                        @if($menu->location && !$menu->location->is_cafe_enabled)
                            <div class="absolute top-3 right-3 z-10">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-amber-500 text-white shadow-xs" title="Operasional cafe di cabang ini sedang OFF (Read-Only)">
                                    🔒 Cafe Tutup
                                </span>
                            </div>
                        @endif

                        {{-- Branch Location Pill --}}
                        <div class="absolute bottom-3 left-3 right-3 flex justify-between items-center z-10">
                            @if(empty($menu->location_id))
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-900/80 backdrop-blur text-purple-100 border border-purple-400/30">
                                    🌍 Semua Cabang (Global)
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-900/80 backdrop-blur text-slate-100 border border-slate-700/50 truncate max-w-[200px]">
                                    📍 {{ $menu->location?->name ?? 'Cabang Khusus' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Card Details --}}
                    <div class="p-4 space-y-2 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-1 group-hover:text-orange-600 transition">{{ $menu->name }}</h3>
                                <span class="font-extrabold text-orange-600 text-sm shrink-0">
                                    Rp {{ number_format($menu->price, 0, ',', '.') }}
                                </span>
                            </div>

                            <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed mt-1">
                                {{ $menu->description ?: 'Tidak ada deskripsi tambahan.' }}
                            </p>

                            {{-- Estimasi Sisa Porsi Berbasis Resep & Purchasing --}}
                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                @if($menu->has_recipe)
                                    @if($menu->is_sold_out)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200"
                                              title="Bahan penentu: {{ $menu->limiting_ingredient ?? '-' }} ({{ $stockLocation?->name ?? 'Cabang' }})">
                                            Stok Habis (0 porsi)
                                        </span>
                                    @elseif($menu->is_low_stock)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200"
                                              title="Bahan menipis: {{ $menu->limiting_ingredient ?? '-' }} ({{ $stockLocation?->name ?? 'Cabang' }})">
                                            Hampir Habis (Sisa {{ $menu->remaining_portions }} porsi)
                                        </span>
                                    @elseif($menu->remaining_portions !== null)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                              title="Estimasi di {{ $stockLocation?->name ?? 'Cabang' }}">
                                            Sisa {{ $menu->remaining_portions }} porsi
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">
                                        Belum ada resep (Manual)
                                    </span>
                                @endif
                                @if($menu->has_recipe && $menu->estimated_hpp !== null)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                                          title="{{ $menu->hpp_missing_count > 0 ? $menu->hpp_missing_count . ' bahan belum ada catatan biaya di Purchasing' : 'Estimasi HPP dari harga beli Purchasing terakhir' }}{{ ($menu->hpp_factor_percent ?? 0) > 0 ? ' (+Faktor ' . rtrim(rtrim(number_format((float) $menu->hpp_factor_percent, 2, '.', ''), '0'), '.') . '%)' : '' }}">
                                        HPP: Rp {{ number_format((float) $menu->estimated_hpp, 0, ',', '.') }}{{ $menu->hpp_missing_count > 0 ? '*' : '' }}{{ ($menu->hpp_factor_percent ?? 0) > 0 ? ' (+' . rtrim(rtrim(number_format((float) $menu->hpp_factor_percent, 2, '.', ''), '0'), '.') . '%)' : '' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card Footer & Actions --}}
                @php
                    $isGlobalReadOnlyForAdmin = !$isFinanceOrSuper && empty($menu->location_id);
                    $recipePayload = ($menu->relationLoaded('recipes') ? $menu->recipes : collect())->map(fn ($r) => [
                        'cafe_ingredient_id' => $r->cafe_ingredient_id,
                        'quantity_required'  => (float) $r->quantity_required,
                        'ingredient_name'    => $r->ingredient?->name ?? '',
                        'ingredient_unit'    => $r->ingredient?->unit ?? '',
                    ])->values();
                @endphp
                <div class="p-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 bg-slate-50/50">
                    @if($isGlobalReadOnlyForAdmin)
                        <div class="flex items-center gap-1.5">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold flex items-center gap-1.5 {{ $menu->is_available ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $menu->is_available ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span>{{ $menu->is_available ? 'Tersedia' : 'Habis' }}</span>
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click="openRecipeModal({{ $menu->id }}, '{{ addslashes($menu->name) }}', {{ json_encode($recipePayload) }}, true, {{ (float) $menu->price }}, {{ (float) ($menu->hpp_factor_percent ?? 0) }})"
                                    class="px-2 py-1 rounded-lg text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 transition cursor-pointer"
                                    title="Lihat Resep Global (Read-Only)">
                                Resep
                            </button>
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200" title="Menu Global dikelola oleh Finance / Pusat">
                                🔒 Global
                            </span>
                        </div>
                    @else
                        {{-- Toggle In Stock / Out of Stock --}}
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="toggleMenuAvailability({{ $menu->id }})"
                                    id="btn-avail-{{ $menu->id }}"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition-all shadow-2xs flex items-center gap-1.5 cursor-pointer {{ $menu->is_available ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $menu->is_available ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span id="text-avail-{{ $menu->id }}">{{ $menu->is_available ? 'Tersedia' : 'Habis' }}</span>
                            </button>
                        </div>

                        {{-- Recipe, Edit & Delete Buttons --}}
                        <div class="flex items-center gap-1">
                            <button type="button"
                                    @click="openRecipeModal({{ $menu->id }}, '{{ addslashes($menu->name) }}', {{ json_encode($recipePayload) }}, false, {{ (float) $menu->price }}, {{ (float) ($menu->hpp_factor_percent ?? 0) }})"
                                    class="px-2 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition cursor-pointer"
                                    title="Atur Resep Bahan Baku">
                                Resep
                            </button>
                            <button type="button"
                                    @click="openEditModal({{ json_encode($menu) }})"
                                    class="px-2 py-1 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition cursor-pointer"
                                    title="Edit Menu">
                                Edit
                            </button>

                            <form action="{{ route('admin.cafe-menu.destroy', $menu->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus menu {{ addslashes($menu->name) }}?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                        title="Hapus Menu">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200">
                <div class="w-14 h-14 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800">Belum ada menu cafe</h3>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">Mulai tambahkan hidangan makanan, racikan kopi, atau snack dengan menekan tombol Tambah Menu Baru.</p>
                <button @click="openCreateModal()" class="mt-4 px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-md transition cursor-pointer">
                    + Tambah Menu Sekarang
                </button>
            </div>
        @endforelse
    </div>

    {{-- Pagination & Summary --}}
    <div class="mt-8 pt-5 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <p class="text-xs text-slate-500 font-medium">
            Menampilkan <span class="font-bold text-slate-800">{{ $menus->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $menus->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $menus->total() }}</span> total menu
        </p>
        @if($menus->hasPages())
            <div class="shrink-0">
                {{ $menus->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>
    @elseif($activeTab === 'purchasing')
    {{-- TAB 2: PURCHASING & STOK BAHAN BAKU --}}
    <div class="space-y-6">
        {{-- Header, Pemilih Cabang & Tombol Tambah Bahan Baru --}}
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Purchasing &amp; Stok Bahan Baku</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Catat belanja harian di form atas untuk cabang <strong>{{ $stockLocation?->name ?? '-' }}</strong>, lalu pantau saldo stok di bawah.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                @if($isFinanceOrSuper)
                    <form method="GET" action="{{ route('admin.cafe-menu.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" value="purchasing">
                        <label class="text-xs sm:text-sm font-bold text-slate-600 shrink-0">Cabang:</label>
                        <select name="stock_branch" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-orange-500">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ (int) $stockLocationId === (int) $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <button type="button"
                        @click="isNewIngredientModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold transition cursor-pointer shrink-0">
                    + Tambah Bahan Baru
                </button>
            </div>
        </div>

        {{-- 2 Kolom Seimbang: Form Belanja Compact (Kiri) + Ringkasan & Rekap Stok Habis/Menipis (Kanan) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
            {{-- Kolom Kiri: Catat Belanja / Stok Masuk (Compact) --}}
            <div class="bg-white rounded-3xl p-5 border-2 border-orange-200 shadow-xs space-y-3.5">
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Catat Belanja / Stok Masuk</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Input stok masuk untuk <strong>{{ $stockLocation?->name ?? '-' }}</strong>.
                        </p>
                    </div>
                    <span class="text-[11px] font-bold text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full shrink-0">Tugas Harian</span>
                </div>

                <form method="POST" action="{{ route('admin.cafe-menu.purchases.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="location_id" value="{{ $stockLocationId }}">
                    <div class="relative" @click.away="purchaseDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">1. Cari &amp; Pilih Nama Bahan *</label>
                        <input type="hidden" name="cafe_ingredient_id" x-model="purchaseIngredientId" required>
                        <div class="relative">
                            <input type="text"
                                   x-model="purchaseSearch"
                                   @focus="purchaseDropdownOpen = true"
                                   @input="purchaseDropdownOpen = true; if (selectedPurchaseIngredient() && purchaseSearch !== selectedPurchaseIngredient().name) { purchaseIngredientId = ''; }"
                                   placeholder="Ketik nama bahan (misal: susu, lychee, kopi)..."
                                   autocomplete="off"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-orange-500">
                            <button type="button"
                                    x-show="purchaseSearch !== ''"
                                    @click="purchaseSearch = ''; purchaseIngredientId = ''; purchaseDropdownOpen = true"
                                    class="absolute right-2.5 top-2 text-xs font-bold text-slate-400 hover:text-slate-600 cursor-pointer">
                                &times;
                            </button>
                        </div>
                        <div x-show="purchaseDropdownOpen"
                             style="z-index: 60; max-height: 220px; overflow-y: auto;"
                             class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg divide-y divide-slate-100">
                            <template x-for="ing in filteredPurchaseIngredients()" :key="'pick-' + ing.id">
                                <button type="button"
                                        @click="selectPurchaseIngredient(ing)"
                                        class="w-full text-left px-3 py-2 hover:bg-orange-50 text-xs sm:text-sm flex items-center justify-between gap-2 cursor-pointer">
                                    <span class="font-bold text-slate-800" x-text="ing.name"></span>
                                    <span class="text-[11px] font-semibold text-slate-500 shrink-0"
                                          x-text="ing.unit + (ing.purchase_unit && ing.conversion_factor > 0 ? ' | 1 ' + ing.purchase_unit + ' = ' + formatNumber(ing.conversion_factor) + ' ' + ing.unit : '')"></span>
                                </button>
                            </template>
                            <div x-show="filteredPurchaseIngredients().length === 0" class="px-3 py-3 text-xs text-slate-500 text-center">
                                Bahan tidak ditemukan.
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                <span x-text="purchaseUnitMode === 'purchase' && selectedPurchaseIngredient()?.purchase_unit ? '2. Jumlah (' + selectedPurchaseIngredient().purchase_unit + ') *' : '2. Jumlah (' + (selectedPurchaseIngredient()?.unit || 'satuan') + ') *'"></span>
                            </label>
                            <div class="flex items-center gap-1.5">
                                <input id="purchaseQtyInput" type="number" step="0.01" min="0.01" name="quantity" x-model="purchaseQty" onwheel="this.blur()" required placeholder="Contoh: 2"
                                       class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-orange-500">
                                <template x-if="selectedPurchaseIngredient()?.purchase_unit">
                                    <select name="unit_mode" x-model="purchaseUnitMode" class="px-2.5 py-2 rounded-xl bg-orange-50 border border-orange-200 text-xs font-bold text-orange-700 focus:outline-none">
                                        <option value="purchase" x-text="selectedPurchaseIngredient().purchase_unit"></option>
                                        <option value="base" x-text="selectedPurchaseIngredient().unit"></option>
                                    </select>
                                </template>
                                <template x-if="!selectedPurchaseIngredient()?.purchase_unit">
                                    <input type="hidden" name="unit_mode" value="base">
                                </template>
                            </div>
                            <template x-if="selectedPurchaseIngredient()?.purchase_unit && purchaseUnitMode === 'purchase' && Number(purchaseQty) > 0">
                                <p class="text-[11px] font-bold text-emerald-600 mt-1" x-text="'= +' + formatNumber(Number(purchaseQty) * Number(selectedPurchaseIngredient().conversion_factor || 1)) + ' ' + selectedPurchaseIngredient().unit"></p>
                            </template>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">3. Total Harga Beli (Rp)</label>
                            <input type="number" min="0" name="total_cost" placeholder="Opsional"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Nota</label>
                            <input type="text" name="receipt_number" placeholder="Misal: #12 / INV-01"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Toko / Supplier</label>
                            <input type="text" name="supplier_name" placeholder="Opsional"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                            <input type="text" name="notes" placeholder="Catatan tambahan"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                    <template x-if="selectedPurchaseIngredient() && Number(purchaseQty) > 0">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800">
                            Akan menambah:
                            <span x-text="'+' + formatNumber(purchaseUnitMode === 'purchase' && selectedPurchaseIngredient()?.purchase_unit ? Number(purchaseQty) * Number(selectedPurchaseIngredient().conversion_factor || 1) : Number(purchaseQty)) + ' ' + selectedPurchaseIngredient().unit"></span>
                            <span x-show="purchaseUnitMode === 'purchase' && selectedPurchaseIngredient()?.purchase_unit"
                                  x-text="' (' + formatNumber(purchaseQty) + ' ' + selectedPurchaseIngredient().purchase_unit + ')'"></span>
                            ke stok <strong x-text="selectedPurchaseIngredient().name"></strong>.
                        </div>
                    </template>
                    <div class="pt-1 flex justify-end">
                        <button type="submit" {{ empty($stockLocationId) || $ingredients->isEmpty() ? 'disabled' : '' }}
                                :disabled="!purchaseIngredientId || Number(purchaseQty) <= 0"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                            + Simpan Stok Masuk
                        </button>
                    </div>
                </form>
            </div>

            {{-- Kolom Kanan: Section Rekap & Ringkasan Bahan Habis (0) / Menipis --}}
            <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-3.5">
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Rekap &amp; Ringkasan Perlu Beli</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar bahan yang stoknya sudah 0 atau hampir habis.</p>
                    </div>
                    <button type="button"
                            @click="copyShoppingList()"
                            class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer shrink-0">
                        <span x-text="waCopied ? 'Tersalin!' : 'Salin untuk WA'"></span>
                    </button>
                </div>

                {{-- 3 Kartu Rekap Angka (Klik memfilter Rekap & Saldo Stok) --}}
                <div class="grid grid-cols-3 gap-2.5">
                    <button type="button" @click="stockFilter = 'all'; urgentFilter = 'all'; stockPage = 1; urgentPage = 1"
                            :class="urgentFilter === 'all' ? 'ring-2 ring-slate-400 border-slate-400' : 'border-slate-200'"
                            class="text-left p-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border transition cursor-pointer">
                        <p class="text-[11px] font-bold text-slate-500">Total Bahan</p>
                        <p class="text-lg font-black text-slate-900 mt-0.5" x-text="stockItemsMeta.length"></p>
                    </button>
                    <button type="button" @click="stockFilter = 'low_only'; urgentFilter = 'low_only'; stockPage = 1; urgentPage = 1"
                            :class="urgentFilter === 'low_only' ? 'ring-2 ring-amber-400 border-amber-400' : 'border-amber-200'"
                            class="text-left p-3 rounded-2xl bg-amber-50 hover:bg-amber-100 border transition cursor-pointer">
                        <p class="text-[11px] font-bold text-amber-800">Stok Menipis</p>
                        <p class="text-lg font-black text-amber-700 mt-0.5" x-text="lowOnlyCount()"></p>
                    </button>
                    <button type="button" @click="stockFilter = 'empty_only'; urgentFilter = 'empty_only'; stockPage = 1; urgentPage = 1"
                            :class="urgentFilter === 'empty_only' ? 'ring-2 ring-rose-400 border-rose-400' : 'border-rose-200'"
                            class="text-left p-3 rounded-2xl bg-rose-50 hover:bg-rose-100 border transition cursor-pointer">
                        <p class="text-[11px] font-bold text-rose-700">Stok Habis (0)</p>
                        <p class="text-lg font-black text-rose-700 mt-0.5" x-text="emptyOnlyCount()"></p>
                    </button>
                </div>

                {{-- Daftar Ringkas Bahan Habis (0) & Menipis dengan Pagination Mini --}}
                <div class="border border-slate-100 rounded-2xl divide-y divide-slate-100">
                    <template x-if="urgentStockItems().length === 0">
                        <div class="p-5 text-center text-xs font-semibold text-emerald-700 bg-emerald-50/50 rounded-2xl">
                            Semua stok bahan baku dalam kondisi aman.
                        </div>
                    </template>
                    <template x-for="item in pagedUrgentStockItems()" :key="'urgent-' + item.id">
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50 transition">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-slate-900 truncate" x-text="item.raw_name"></span>
                                    <span x-show="item.is_empty" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 shrink-0">Habis (0)</span>
                                    <span x-show="!item.is_empty" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200 shrink-0">Menipis</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="'Sisa: ' + formatNumber(item.qty) + ' ' + item.unit + (item.threshold > 0 ? ' (Min: ' + formatNumber(item.threshold) + ' ' + item.unit + ')' : '')"></p>
                            </div>
                            <button type="button" @click="quickSelectPurchase(item.id)"
                                    class="px-3 py-1.5 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold transition cursor-pointer shrink-0">
                                Belanja
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Pagination Ringkasan Perlu Beli --}}
                <div x-show="urgentStockItems().length > urgentPerPage" class="flex items-center justify-between text-xs pt-0.5">
                    <span class="text-slate-500 font-medium" x-text="urgentStockItems().length + ' bahan perlu diperhatikan'"></span>
                    <div class="inline-flex items-center gap-1.5">
                        <button type="button" @click="if (urgentPage > 1) urgentPage--" :disabled="urgentPage <= 1"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 font-bold text-slate-700 cursor-pointer">
                            &lsaquo;
                        </button>
                        <span class="font-bold text-slate-700 px-1" x-text="urgentPage + ' / ' + urgentTotalPages()"></span>
                        <button type="button" @click="if (urgentPage < urgentTotalPages()) urgentPage++" :disabled="urgentPage >= urgentTotalPages()"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 font-bold text-slate-700 cursor-pointer">
                            &rsaquo;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel Saldo Stok Bahan Baku Cabang (Dengan Cari, Filter Menipis, & Pagination) --}}
        <div id="printableStockSection" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-base font-black text-slate-900">Saldo Stok Bahan Baku — {{ $stockLocation?->name ?? '-' }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Gunakan pencarian atau filter di bawah untuk langsung melihat bahan yang menipis atau habis.
                        </p>
                    </div>
                    <button type="button" onclick="window.print()"
                            class="no-print px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer shrink-0 self-start sm:self-auto">
                        Cetak Ceklist
                    </button>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <input type="text" x-model="stockSearch" @input="stockPage = 1" placeholder="Cari nama bahan..."
                           class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 w-full sm:w-64 focus:outline-none focus:border-orange-500">
                    <div class="inline-flex items-center rounded-xl bg-slate-100 p-1 gap-1 self-start sm:self-auto shrink-0">
                        <button type="button" @click="stockFilter = 'all'; stockPage = 1"
                                :class="stockFilter === 'all' ? 'bg-orange-500 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition cursor-pointer">
                            Semua ({{ $ingredients->count() }})
                        </button>
                        <button type="button" @click="stockFilter = 'low_only'; stockPage = 1"
                                :class="stockFilter === 'low_only' ? 'bg-amber-500 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition cursor-pointer">
                            Menipis (<span x-text="lowOnlyCount()"></span>)
                        </button>
                        <button type="button" @click="stockFilter = 'empty_only'; stockPage = 1"
                                :class="stockFilter === 'empty_only' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition cursor-pointer">
                            Habis 0 (<span x-text="emptyOnlyCount()"></span>)
                        </button>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase">Bahan Baku</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-right">Stok Awal</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-right">Masuk (Bln Ini)</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-right">Total Tersedia</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-right">Keluar (Bln Ini)</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-right">Saldo Saat Ini</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-center">Status</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-center">Link Beli</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase text-right no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse($ingredients as $ing)
                            @php
                                $st = $branchStocks->get($ing->id);
                                $qty = $st ? (float) $st->current_stock : 0.0;
                                $threshold = $st ? $st->effective_threshold : (float) $ing->low_stock_threshold;
                                $isEmpty = $qty <= 0;
                                $isLow = !$isEmpty && $threshold > 0 && $qty <= $threshold;
                                $mStat = $monthlyStockSummary[$ing->id] ?? ['opening' => 0.0, 'in' => 0.0, 'available' => 0.0, 'out' => 0.0];
                            @endphp
                            <tr x-show="isStockRowVisible({{ $ing->id }})" class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3.5 font-bold text-slate-900">
                                    {{ $ing->name }}
                                    <span class="ml-1 text-xs font-semibold text-slate-400">({{ $ing->unit }})</span>
                                    @if($ing->purchase_unit && $ing->conversion_factor > 0)
                                        <p class="text-[11px] font-medium text-slate-500 mt-0.5">
                                            1 {{ $ing->purchase_unit }} = {{ rtrim(rtrim(number_format($ing->conversion_factor, 2, '.', ''), '0'), '.') }} {{ $ing->unit }}
                                        </p>
                                    @endif
                                    @php $unitCost = $ingredientUnitCosts[$ing->id] ?? null; @endphp
                                    @if($unitCost !== null)
                                        <p class="text-[11px] font-semibold text-emerald-700 mt-0.5">
                                            Harga beli: Rp {{ number_format($unitCost, $unitCost < 100 ? 2 : 0, ',', '.') }}/{{ $ing->unit }}
                                        </p>
                                    @else
                                        <p class="text-[11px] font-medium text-slate-400 mt-0.5">Belum ada catatan harga beli</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-slate-600 whitespace-nowrap">
                                    {{ $mStat['opening'] > 0 ? rtrim(rtrim(number_format($mStat['opening'], 2, '.', ''), '0'), '.') . ' ' . $ing->unit : '0' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-bold text-emerald-600 whitespace-nowrap">
                                    {{ $mStat['in'] > 0 ? '+' . rtrim(rtrim(number_format($mStat['in'], 2, '.', ''), '0'), '.') . ' ' . $ing->unit : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-bold text-blue-700 whitespace-nowrap">
                                    {{ $mStat['available'] > 0 ? rtrim(rtrim(number_format($mStat['available'], 2, '.', ''), '0'), '.') . ' ' . $ing->unit : '0' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-bold text-rose-600 whitespace-nowrap">
                                    {{ $mStat['out'] > 0 ? '-' . rtrim(rtrim(number_format($mStat['out'], 2, '.', ''), '0'), '.') . ' ' . $ing->unit : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-extrabold {{ $isEmpty ? 'text-rose-600' : ($isLow ? 'text-amber-600' : 'text-slate-900') }}">
                                    <div>{{ rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') }} {{ $ing->unit }}</div>
                                    @if($ing->purchase_unit && $ing->conversion_factor > 1)
                                        <div class="text-[11px] font-sans font-semibold text-slate-400">
                                            ≈ {{ rtrim(rtrim(number_format($qty / $ing->conversion_factor, 2, '.', ''), '0'), '.') }} {{ $ing->purchase_unit }}
                                        </div>
                                    @endif
                                    @if($threshold > 0)
                                        <div class="text-[10px] font-sans font-semibold text-slate-400">
                                            Min: {{ rtrim(rtrim(number_format($threshold, 2, '.', ''), '0'), '.') }} {{ $ing->unit }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($isEmpty)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                            Habis (0)
                                        </span>
                                    @elseif($isLow)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                                            Hampir Habis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aman
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if(!empty($ing->purchase_url))
                                        <a href="{{ $ing->purchase_url }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold transition">
                                            Buka Link
                                        </a>
                                    @else
                                        <button type="button"
                                                @click="openEditIngredientModal({{ json_encode($ing) }})"
                                                class="text-[11px] font-semibold text-slate-400 hover:text-orange-600 cursor-pointer">
                                            + Tambah Link
                                        </button>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap no-print">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="openEditIngredientModal({{ json_encode($ing) }})"
                                                class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button"
                                                @click="openAdjustModal({{ json_encode($ing) }}, {{ $threshold }})"
                                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                                            Sesuaikan Stok
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-10 text-center text-slate-500">
                                    Belum ada bahan baku. Klik tombol <strong>+ Tambah Bahan Baru</strong> di kanan atas.
                                </td>
                            </tr>
                        @endforelse
                        <tr x-show="filteredStockIds().length === 0 && stockItemsMeta.length > 0" style="display: none;">
                            <td colspan="9" class="px-6 py-10 text-center text-slate-500 text-sm">
                                Tidak ada bahan baku yang cocok dengan pencarian atau filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            {{-- Pagination Saldo Stok Bahan Baku --}}
            <div x-show="filteredStockIds().length > stockPerPage" class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <p class="text-slate-500 font-medium">
                    Menampilkan <strong class="text-slate-800" x-text="((stockPage - 1) * stockPerPage) + 1"></strong>–<strong class="text-slate-800" x-text="Math.min(stockPage * stockPerPage, filteredStockIds().length)"></strong> dari <strong class="text-slate-800" x-text="filteredStockIds().length"></strong> bahan
                </p>
                <div class="inline-flex items-center gap-1.5">
                    <button type="button" @click="if (stockPage > 1) stockPage--" :disabled="stockPage <= 1"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 font-bold text-slate-700 cursor-pointer">
                        &lsaquo; Sebelumnya
                    </button>
                    <span class="px-3 py-1.5 font-bold text-slate-700" x-text="'Halaman ' + stockPage + ' / ' + stockTotalPages()"></span>
                    <button type="button" @click="if (stockPage < stockTotalPages()) stockPage++" :disabled="stockPage >= stockTotalPages()"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 font-bold text-slate-700 cursor-pointer">
                        Berikutnya &rsaquo;
                    </button>
                </div>
            </div>
        </div>

        {{-- Riwayat Mutasi & Purchasing Terbaru --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-black text-slate-900">Riwayat Purchasing &amp; Pemotongan Stok</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase">Tipe</th>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase">Bahan</th>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase text-right">Jumlah</th>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase text-right">Saldo Akhir</th>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase">Biaya / Catatan</th>
                            <th class="px-4 py-3 text-[11px] font-extrabold text-slate-500 uppercase text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($stockMovements as $mv)
                            @php
                                $isIn = in_array($mv->type, ['purchase', 'adjustment_in'], true);
                                $typeBadge = match($mv->type) {
                                    'purchase'        => ['Purchasing', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                    'adjustment_in'   => ['Opname (+)', 'bg-blue-50 text-blue-700 border-blue-200'],
                                    'adjustment_out'  => ['Opname (-)', 'bg-amber-50 text-amber-800 border-amber-200'],
                                    'order_deduction' => ['Pesanan Cafe', 'bg-purple-50 text-purple-700 border-purple-200'],
                                    default           => [$mv->type, 'bg-slate-100 text-slate-600 border-slate-200'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($mv->moved_at)->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $typeBadge[1] }}">{{ $typeBadge[0] }}</span>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-800">{{ $mv->ingredient?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-mono font-bold {{ $isIn ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $isIn ? '+' : '-' }}{{ rtrim(rtrim(number_format($mv->quantity, 2, '.', ''), '0'), '.') }} {{ $mv->ingredient?->unit ?? '' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-700">
                                    {{ rtrim(rtrim(number_format($mv->stock_after, 2, '.', ''), '0'), '.') }} {{ $mv->ingredient?->unit ?? '' }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    @if($mv->total_cost !== null && (float) $mv->total_cost > 0)
                                        <span class="font-bold text-slate-800">Rp {{ number_format((float) $mv->total_cost, 0, ',', '.') }}</span>
                                    @elseif($mv->type === 'purchase')
                                        <span class="text-[11px] text-amber-600 font-semibold">Biaya belum diisi</span>
                                    @endif
                                    @if($mv->supplier_name)
                                        <span class="text-slate-500">({{ $mv->supplier_name }})</span>
                                    @endif
                                    @if($mv->notes)
                                        <p class="text-[11px] text-slate-500">{{ $mv->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($mv->type === 'purchase')
                                        <button type="button"
                                                @click="openEditPurchaseModal({{ json_encode([
                                                    'id' => $mv->id,
                                                    'ingredient_name' => $mv->ingredient?->name ?? '-',
                                                    'unit' => $mv->ingredient?->unit ?? '',
                                                    'purchase_unit' => $mv->ingredient?->purchase_unit ?? '',
                                                    'conversion_factor' => (float) ($mv->ingredient?->conversion_factor ?? 1),
                                                    'quantity' => (float) $mv->quantity,
                                                    'total_cost' => $mv->total_cost,
                                                    'supplier_name' => $mv->supplier_name,
                                                    'notes' => $mv->notes,
                                                ]) }})"
                                                class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition cursor-pointer"
                                                title="Koreksi Jumlah, Biaya & Catatan Purchasing">
                                            Edit Nota
                                        </button>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-slate-500">
                                    Belum ada riwayat purchasing atau mutasi stok pada cabang ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($stockMovements, 'hasPages') && $stockMovements->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $stockMovements->links('vendor.pagination.custom') }}
                </div>
            @endif
        </div>
    </div>
    @else
    {{-- TAB 3: PESANAN CAFE MASUK & ANTREAN DAPUR --}}
    <div class="space-y-5">
        @if(session('open_receipt_url'))
            <div class="bg-emerald-50 border-2 border-emerald-300 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-extrabold text-emerald-900">{{ session('success') ?? 'Pesanan manual berhasil disimpan.' }}</p>
                    <p class="text-xs text-emerald-700 mt-0.5">Jika tab Struk PDF tidak otomatis terbuka (diblokir browser), klik tombol di kanan.</p>
                </div>
                <a href="{{ session('open_receipt_url') }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-extrabold shadow-xs transition text-center shrink-0">
                    Buka / Cetak Struk PDF (76mm)
                </a>
            </div>
        @endif

        {{-- 1. Paling Atas: 3 Kartu Antrean Dapur (Prioritas Harian, Bisa Diklik) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <a href="{{ route('admin.cafe-menu.index', ['tab' => 'orders', 'kitchen_filter' => 'processing', 'order_branch' => request('order_branch'), 'order_search' => request('order_search')]) }}"
               class="bg-white rounded-2xl p-4 border shadow-xs flex items-center justify-between transition {{ ($kitchenFilter ?? 'all') === 'processing' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200/80 hover:border-blue-300' }}">
                <div>
                    <p class="text-xs sm:text-sm font-bold text-blue-600">Sedang Diproses (Lunas)</p>
                    <p class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">{{ $ordersStats['processing'] ?? 0 }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Segera buat &amp; antar ke ruangan</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </a>
            <a href="{{ route('admin.cafe-menu.index', ['tab' => 'orders', 'kitchen_filter' => 'completed', 'order_branch' => request('order_branch'), 'order_search' => request('order_search')]) }}"
               class="bg-white rounded-2xl p-4 border shadow-xs flex items-center justify-between transition {{ ($kitchenFilter ?? 'all') === 'completed' ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-slate-200/80 hover:border-emerald-300' }}">
                <div>
                    <p class="text-xs sm:text-sm font-bold text-emerald-600">Selesai / Diantar</p>
                    <p class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">{{ $ordersStats['completed'] ?? 0 }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Sudah diterima customer</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
            </a>
            <a href="{{ route('admin.cafe-menu.index', ['tab' => 'orders', 'kitchen_filter' => 'pending', 'order_branch' => request('order_branch'), 'order_search' => request('order_search')]) }}"
               class="bg-white rounded-2xl p-4 border shadow-xs flex items-center justify-between transition {{ ($kitchenFilter ?? 'all') === 'pending' ? 'border-amber-500 ring-2 ring-amber-100' : 'border-slate-200/80 hover:border-amber-300' }}">
                <div>
                    <p class="text-xs sm:text-sm font-bold text-amber-600">Menunggu Bayar</p>
                    <p class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">{{ $ordersStats['pending'] ?? 0 }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Belum dibayar customer</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </a>
        </div>

        {{-- 2. Baris Kedua (2 Kolom Seimbang): Ringkasan Keuangan & Rekap Menu Terjual --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
            {{-- Kiri: Ringkasan Keuangan Pesanan Lunas --}}
            <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Ringkasan Keuangan (Lunas)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Dari {{ $ordersStats['settlement'] ?? 0 }} pesanan settlement</p>
                    </div>
                    @if(($ordersFinanceStats['margin_pct'] ?? null) !== null)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                            Margin {{ $ordersFinanceStats['margin_pct'] }}%
                        </span>
                    @endif
                </div>
                <div class="space-y-2.5">
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                        <span class="text-xs sm:text-sm font-bold text-slate-600">Pendapatan Kotor (Lunas)</span>
                        <span class="text-base sm:text-lg font-black text-slate-900">
                            Rp {{ number_format((float) ($ordersFinanceStats['gross_revenue'] ?? 0), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/80 flex items-center justify-between">
                        <div>
                            <span class="text-xs sm:text-sm font-bold text-amber-800">Estimasi Total HPP</span>
                            @if(($ordersFinanceStats['unconfigured_orders'] ?? 0) > 0)
                                <p class="text-[11px] text-amber-700">*{{ $ordersFinanceStats['unconfigured_orders'] }} order belum punya resep/biaya lengkap</p>
                            @endif
                        </div>
                        <span class="text-base sm:text-lg font-black text-amber-700">
                            Rp {{ number_format((float) ($ordersFinanceStats['estimated_hpp'] ?? 0), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                        <span class="text-xs sm:text-sm font-extrabold text-emerald-800">Estimasi Pendapatan Bersih</span>
                        <span class="text-lg sm:text-xl font-black text-emerald-700">
                            Rp {{ number_format((float) ($ordersFinanceStats['estimated_net'] ?? 0), 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Kanan: Rekap Menu Terjual (Stock Terjual per Menu + Pagination Mini) --}}
            <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Rekap Menu Terjual</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Total porsi/cup terjual dari pesanan Lunas.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-orange-50 text-orange-700 text-xs font-bold">
                        {{ ($soldMenusSummary ?? collect())->sum('qty') }} item terjual
                    </span>
                </div>

                <div class="border border-slate-100 rounded-2xl divide-y divide-slate-100">
                    <template x-if="soldMenusData.length === 0">
                        <div class="p-6 text-center text-xs text-slate-500">
                            Belum ada menu terjual pada cabang / filter ini.
                        </div>
                    </template>
                    <template x-for="(m, idx) in pagedSoldMenus()" :key="'sold-' + m.name">
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50 transition">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-full bg-orange-50 text-orange-700 text-xs font-extrabold flex items-center justify-center shrink-0"
                                      x-text="((soldMenuPage - 1) * soldMenuPerPage) + idx + 1"></span>
                                <span class="text-xs sm:text-sm font-bold text-slate-900 truncate" x-text="m.name"></span>
                            </div>
                            <div class="text-right shrink-0 whitespace-nowrap">
                                <span class="text-xs sm:text-sm font-black text-orange-600" x-text="m.qty + ' terjual'"></span>
                                <span class="text-[11px] text-slate-500 ml-2" x-text="formatRupiah(m.revenue)"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="soldMenusData.length > soldMenuPerPage" class="flex items-center justify-between text-xs pt-0.5">
                    <span class="text-slate-500 font-medium" x-text="soldMenusData.length + ' jenis menu terjual'"></span>
                    <div class="inline-flex items-center gap-1.5">
                        <button type="button" @click="if (soldMenuPage > 1) soldMenuPage--" :disabled="soldMenuPage <= 1"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 font-bold text-slate-700 cursor-pointer">
                            &lsaquo;
                        </button>
                        <span class="font-bold text-slate-700 px-1" x-text="soldMenuPage + ' / ' + soldMenuTotalPages()"></span>
                        <button type="button" @click="if (soldMenuPage < soldMenuTotalPages()) soldMenuPage++" :disabled="soldMenuPage >= soldMenuTotalPages()"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 font-bold text-slate-700 cursor-pointer">
                            &rsaquo;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Filter & Pencarian Pesanan Cafe --}}
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('admin.cafe-menu.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                <input type="hidden" name="tab" value="orders">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                    <input type="text" name="order_search" value="{{ request('order_search') }}"
                           placeholder="Cari kode order, nama customer, ruang..."
                           class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs sm:text-sm text-slate-800 w-full sm:w-64 focus:outline-none focus:border-orange-500">

                    <select name="kitchen_filter" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-orange-500">
                        <option value="all" {{ ($kitchenFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Antrean</option>
                        <option value="processing" {{ ($kitchenFilter ?? 'all') === 'processing' ? 'selected' : '' }}>Sedang Diproses (Lunas)</option>
                        <option value="completed" {{ ($kitchenFilter ?? 'all') === 'completed' ? 'selected' : '' }}>Selesai / Diantar</option>
                        <option value="pending" {{ ($kitchenFilter ?? 'all') === 'pending' ? 'selected' : '' }}>Menunggu Pembayaran (Pending)</option>
                    </select>

                    @if($isFinanceOrSuper)
                        <select name="order_branch" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-orange-500">
                            <option value="">Semua Cabang</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ request('order_branch') == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    @if(request()->hasAny(['kitchen_filter', 'order_status', 'order_branch', 'order_search']))
                        <a href="{{ route('admin.cafe-menu.index', ['tab' => 'orders']) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold text-center">
                            Reset
                        </a>
                    @endif
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold cursor-pointer">
                        Cari / Filter
                    </button>
                    <button type="button" @click="openManualOrderModal()"
                            class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer">
                        + Tambah Pesanan Manual
                    </button>
                </div>
            </form>
        </div>

        {{-- 4. Tabel Pesanan Cafe Masuk --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider">Order &amp; Waktu</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider">Customer</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider">Cabang &amp; Tujuan</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider">Item Pesanan</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider text-right">Omset &amp; Est. Bersih</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider text-center">Pembayaran</th>
                            <th class="px-4 py-3 text-xs font-extrabold text-slate-500 uppercase tracking-wider text-center">Proses Dapur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse($cafeOrders as $order)
                            @php
                                $statusBadge = match($order->status) {
                                    'settlement' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'pending'    => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default      => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                                $statusLabel = match($order->status) {
                                    'settlement' => 'Lunas',
                                    'pending'    => 'Pending',
                                    'expire'     => 'Kedaluwarsa',
                                    'cancel'     => 'Dibatalkan',
                                    default      => ucfirst((string) $order->status),
                                };
                                $kStatus = ($order->cafe_kitchen_status === 'completed') ? 'completed' : 'processing';
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <p class="font-mono font-bold text-slate-900">{{ $order->order_id }}</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ optional($order->created_at)->format('d M Y, H:i') }}</p>
                                    @if($order->payment_type === 'cafe_voucher' || (float) ($order->bonus_discount ?? 0) > 0)
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-purple-50 text-purple-700 border border-purple-200">
                                            {{ (float) $order->gross_amount <= 0 ? 'Klaim Voucher (Rp 0)' : 'Voucher -Rp ' . number_format((float) $order->bonus_discount, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-slate-800">{{ $order->nama_lengkap ?: ($order->user?->name ?? '-') }}</p>
                                    <p class="text-xs text-slate-500">{{ $order->phone ?: ($order->email ?: '-') }}</p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-slate-800">{{ $order->location?->name ?? '-' }}</p>
                                    @if($order->room)
                                        <span class="inline-flex items-center gap-1 mt-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                            Ruang {{ $order->room->room_number }}
                                        </span>
                                    @endif
                                    @if($order->notes)
                                        <p class="text-xs text-slate-500 mt-1 max-w-xs">{{ $order->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <ul class="space-y-1">
                                        @forelse($order->lunches as $item)
                                            <li class="text-slate-700">
                                                <span class="font-bold text-orange-600">{{ $item->quantity }}x</span>
                                                <span>{{ $item->lunchOption?->name ?? 'Menu #' . $item->lunch_option_id }}</span>
                                            </li>
                                        @empty
                                            <li class="text-slate-400 italic">Tidak ada rincian item</li>
                                        @endforelse
                                    </ul>
                                </td>
                                <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                    <p class="font-extrabold text-slate-900">Rp {{ number_format((float) $order->gross_amount, 0, ',', '.') }}</p>
                                    @if($order->status === 'settlement')
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            Est. HPP: Rp {{ number_format((float) ($order->estimated_hpp ?? 0), 0, ',', '.') }}{{ $order->has_incomplete_hpp ? '*' : '' }}
                                        </p>
                                        <p class="text-[11px] font-bold {{ ($order->estimated_net ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                            Bersih: Rp {{ number_format((float) ($order->estimated_net ?? 0), 0, ',', '.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $statusBadge }}">
                                        {{ $order->payment_type === 'cafe_voucher' && $order->status === 'settlement' ? 'Voucher (Lunas Rp 0)' : $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top text-center whitespace-nowrap">
                                    <div class="flex flex-col items-center gap-1.5">
                                        @if($order->status === 'settlement')
                                            @if($kStatus !== 'completed')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-blue-50 text-blue-700 border border-blue-200">Sedang Diproses</span>
                                                <form method="POST" action="{{ route('admin.cafe-menu.orders.kitchen-status', $order->id) }}">
                                                    @csrf
                                                    <input type="hidden" name="kitchen_status" value="completed">
                                                    <input type="hidden" name="kitchen_filter" value="{{ $kitchenFilter ?? 'all' }}">
                                                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                                        Tandai Selesai
                                                    </button>
                                                </form>
                                            @else
                                                <span class="px-3 py-1.5 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Selesai / Diantar</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400 italic">Menunggu bayar</span>
                                        @endif
                                        <a href="{{ route('admin.cafe-menu.orders.receipt', $order->id) }}" target="_blank"
                                           class="inline-flex items-center px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                                            Cetak Struk
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    Belum ada pesanan cafe masuk pada filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-slate-500 font-medium">
                Menampilkan <span class="font-bold text-slate-800">{{ $cafeOrders->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $cafeOrders->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $cafeOrders->total() }}</span> pesanan cafe
            </p>
            @if($cafeOrders->hasPages())
                <div class="shrink-0">
                    {{ $cafeOrders->links('vendor.pagination.custom') }}
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- 5. MODAL FORM TAMBAH / EDIT MENU (Interactive Alpine) --}}
    <div x-show="isModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        
        <div @click.away="closeModal()"
             class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-slate-200 space-y-4 animate-in zoom-in-95 duration-200">
            
            {{-- Modal Header --}}
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900" x-text="editMode ? 'Edit Menu Cafe' : 'Tambah Menu Cafe Baru'"></h3>
                </div>
                <button @click="closeModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            {{-- Form --}}
            <form :action="formAction" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs sm:text-sm">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Upload Foto Menu dengan Live Preview --}}
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Foto Menu (Storage)</label>
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 rounded-2xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0 flex items-center justify-center relative">
                            <img :src="previewImage" alt="Preview Foto" class="w-full h-full object-cover" x-show="previewImage">
                            <svg x-show="!previewImage" class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <div class="flex-1">
                            <input type="file"
                                   name="image"
                                   accept="image/jpeg,image/png,image/webp"
                                   @change="handleImageChange($event)"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-orange-600 hover:file:bg-orange-100 cursor-pointer">
                            <p class="text-[11px] text-slate-400 mt-1">Maks. 2MB (JPG, PNG, WebP). Rasio rekomendasi 1:1 atau 4:3.</p>
                        </div>
                    </div>
                </div>

                {{-- Nama & Kategori --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Menu <span class="text-rose-500">*</span></label>
                        <input type="text"
                               name="name"
                               x-model="formData.name"
                               required
                               placeholder="Contoh: Kopi Susu Aren"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                        <select name="category" x-model="formData.category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                            <option value="minuman">Kopi & Minuman</option>
                            <option value="makanan">Makanan Berat</option>
                            <option value="snack">Snack & Pastry</option>
                            <option value="paket">Paket Bento / Box</option>
                        </select>
                    </div>
                </div>

                {{-- Harga & Penugasan Cabang (Finance Bypass) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Harga Satuan (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number"
                               name="price"
                               x-model="formData.price"
                               required
                               min="0"
                               placeholder="25000"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                        <template x-if="editMode && editMenuRecipes.length > 0">
                            <div class="mt-2 p-2.5 rounded-xl border text-[11px] space-y-1"
                                 :class="editHppSummary().margin >= 0 ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-rose-50/70 border-rose-200 text-rose-900'">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold" x-text="'Estimasi HPP Resep' + (editMenuHppFactorPercent > 0 ? ' (+' + editMenuHppFactorPercent + '%)' : '') + ':'"></span>
                                    <span class="font-mono font-extrabold" x-text="formatRupiah(editHppSummary().total)"></span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold">Estimasi Margin:</span>
                                    <span class="font-mono font-extrabold"
                                          x-text="formatRupiah(editHppSummary().margin) + (editHppSummary().marginPct !== null ? ' (' + editHppSummary().marginPct + '%)' : '')"></span>
                                </div>
                                <template x-if="editHppSummary().missingCount > 0">
                                    <p class="text-[10px] text-amber-700 font-medium" x-text="'*' + editHppSummary().missingCount + ' bahan resep belum ada biaya beli di Purchasing.'"></p>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Cakupan Cabang</label>
                        @if($isFinanceOrSuper)
                            <select name="location_id" x-model="formData.location_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                                <option value="global">🌍 Semua Cabang (Global Menu)</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-purple-600 font-medium mt-1">⚡ Finance Bypass: Bebas tetapkan ke cabang tertentu atau semua cabang.</p>
                        @else
                            <input type="hidden" name="location_id" value="{{ $user->location_id }}">
                            <input type="text" readonly value="{{ $locations->first()?->name ?? 'Cabang Anda' }}" class="w-full bg-slate-100 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-500 cursor-not-allowed">
                            <p class="text-[10px] text-slate-400 font-medium mt-1">Otomatis terhubung ke cabang Anda.</p>
                        @endif
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <textarea name="description"
                              x-model="formData.description"
                              rows="2"
                              placeholder="Keterangan bahan utama, cita rasa, porsi..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:outline-none focus:border-orange-500"></textarea>
                </div>

                {{-- Checkbox Ketersediaan --}}
                <div class="flex items-center gap-2 pt-1">
                    <input type="hidden" name="is_available" value="0">
                    <input type="checkbox"
                           id="form-is-available"
                           name="is_available"
                           value="1"
                           x-model="formData.is_available"
                           class="rounded text-orange-500 focus:ring-orange-400">
                    <label for="form-is-available" class="text-xs font-semibold text-slate-700">Tersedia untuk dipesan (In Stock)</label>
                </div>

                {{-- Modal Footer --}}
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-bold shadow-md shadow-orange-500/20 transition cursor-pointer">
                        <span x-text="editMode ? 'Simpan Perubahan' : 'Tambahkan Menu'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 6. MODAL ATUR / LIHAT RESEP MENU --}}
    <div x-show="isRecipeModalOpen"
         x-cloak
         style="position: fixed; inset: 0; z-index: 9999; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="isRecipeModalOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900" x-text="recipeReadOnly ? 'Resep Menu Global (Read-Only)' : 'Atur Resep Menu'"></h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="recipeMenuName"></p>
                </div>
                <button type="button" @click="isRecipeModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">&times;</button>
            </div>

            <form method="POST" :action="recipeFormAction" class="space-y-4">
                @csrf
                <input type="hidden" name="stock_branch" value="{{ $stockLocationId }}">

                <div class="space-y-2.5 max-h-64 overflow-y-auto pr-1">
                    <template x-if="recipeRows.length === 0">
                        <p class="text-xs text-slate-400 italic py-3 text-center">Belum ada bahan baku di resep ini (menu berjalan manual tanpa batasan porsi).</p>
                    </template>
                    <template x-for="(row, idx) in recipeRows" :key="idx">
                        <div class="flex items-center gap-2">
                            <select :name="'recipes[' + idx + '][cafe_ingredient_id]'" x-model="row.cafe_ingredient_id" :disabled="recipeReadOnly" required
                                    class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                                <option value="">-- Pilih Bahan --</option>
                                @foreach($ingredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" min="0.01" :name="'recipes[' + idx + '][quantity_required]'" x-model="row.quantity_required" :readonly="recipeReadOnly" required placeholder="Takaran"
                                   class="w-20 px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono text-slate-800 shrink-0">
                            <div class="w-24 text-right shrink-0">
                                <template x-if="getRowHpp(row) !== null">
                                    <span class="text-[11px] font-mono font-bold text-slate-700" x-text="formatRupiah(getRowHpp(row))"></span>
                                </template>
                                <template x-if="getRowHpp(row) === null && row.cafe_ingredient_id && Number(row.quantity_required) > 0">
                                    <span class="text-[10px] font-medium text-amber-600">Belum ada harga</span>
                                </template>
                            </div>
                            <template x-if="!recipeReadOnly">
                                <button type="button" @click="removeRecipeRow(idx)" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 text-xs font-bold cursor-pointer shrink-0">&times;</button>
                            </template>
                        </div>
                    </template>
                </div>

                <template x-if="!recipeReadOnly">
                    <button type="button" @click="addRecipeRow()" class="w-full py-2 rounded-xl border border-dashed border-orange-300 text-orange-600 hover:bg-orange-50 text-xs font-bold transition cursor-pointer">
                        + Tambah Bahan ke Resep
                    </button>
                </template>

                {{-- Opsi Tambahan Faktor HPP (Default 5% Waste / Overhead) --}}
                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl bg-amber-50/70 border border-amber-200/90 text-xs">
                    <label class="flex items-center gap-2 font-bold text-amber-900 cursor-pointer select-none">
                        <input type="hidden" name="hpp_factor_enabled" value="0">
                        <input type="checkbox"
                               name="hpp_factor_enabled"
                               value="1"
                               x-model="recipeFactorEnabled"
                               :disabled="recipeReadOnly"
                               @change="if (recipeFactorEnabled && Number(recipeFactorPercent) <= 0) recipeFactorPercent = 5"
                               class="rounded text-orange-500 focus:ring-orange-400">
                        <span>Tambah Faktor HPP (Waste / Overhead)</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        <input type="number"
                               step="0.5"
                               min="0"
                               max="100"
                               name="hpp_factor_percent"
                               x-model="recipeFactorPercent"
                               :disabled="!recipeFactorEnabled || recipeReadOnly"
                               onwheel="this.blur()"
                               class="w-16 px-2 py-1 rounded-lg bg-white border border-amber-200 text-xs font-mono font-bold text-slate-800 text-right disabled:opacity-50">
                        <span class="font-bold text-amber-900">%</span>
                    </div>
                </div>

                {{-- Ringkasan HPP & Margin Resep (Live) --}}
                <div class="rounded-2xl p-3.5 border space-y-1.5 text-xs"
                     :class="recipeHppSummary().margin >= 0 ? 'bg-slate-50 border-slate-200' : 'bg-rose-50/70 border-rose-200'">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">HPP Bahan Baku</span>
                        <span class="font-mono font-bold text-slate-700" x-text="formatRupiah(recipeHppSummary().baseTotal)"></span>
                    </div>
                    <template x-if="recipeHppSummary().factorPct > 0">
                        <div class="flex items-center justify-between">
                            <span class="text-amber-700 font-semibold" x-text="'Faktor Tambahan (+' + recipeHppSummary().factorPct + '%)'"></span>
                            <span class="font-mono font-bold text-amber-700" x-text="'+ ' + formatRupiah(recipeHppSummary().factorAmount)"></span>
                        </div>
                    </template>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 font-semibold">Estimasi Total HPP / Porsi</span>
                        <span class="font-mono font-black text-slate-900" x-text="formatRupiah(recipeHppSummary().total)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Harga Jual Menu</span>
                        <span class="font-mono font-bold text-slate-700" x-text="formatRupiah(recipeMenuPrice)"></span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/80">
                        <span class="font-bold text-slate-700">Estimasi Gross Margin</span>
                        <span class="font-mono font-black"
                              :class="recipeHppSummary().margin >= 0 ? 'text-emerald-600' : 'text-rose-600'"
                              x-text="formatRupiah(recipeHppSummary().margin) + (recipeHppSummary().marginPct !== null ? ' (' + recipeHppSummary().marginPct + '%)' : '')"></span>
                    </div>
                    <template x-if="recipeHppSummary().missingCount > 0">
                        <p class="text-[10px] text-amber-700 font-medium pt-0.5"
                           x-text="'*' + recipeHppSummary().missingCount + ' bahan di resep belum memiliki catatan Total Biaya (Rp) di tab Purchasing.'"></p>
                    </template>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="isRecipeModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold cursor-pointer">
                        Tutup
                    </button>
                    <template x-if="!recipeReadOnly">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm cursor-pointer">
                            Simpan Resep
                        </button>
                    </template>
                </div>
            </form>
        </div>
    </div>

    {{-- 7. MODAL OPNAME / PENYESUAIAN STOK --}}
    <div x-show="isAdjustModalOpen"
         x-cloak
         style="position: fixed; inset: 0; z-index: 9999; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="isAdjustModalOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900">Opname / Penyesuaian Stok</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="adjustIngredientName + ' (' + adjustIngredientUnit + ')'"></p>
                </div>
                <button type="button" @click="isAdjustModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.cafe-menu.stocks.adjust') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="location_id" value="{{ $stockLocationId }}">
                <input type="hidden" name="cafe_ingredient_id" :value="adjustIngredientId">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Arah Penyesuaian</label>
                        <select name="direction" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800">
                            <option value="in">Tambah (+)</option>
                            <option value="out">Kurangi (-)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Jumlah *</label>
                        <input type="number" step="0.01" min="0.01" name="quantity" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1" x-text="'Batas Peringatan Menipis Cabang (' + (adjustPurchaseUnit && adjustThresholdUnitMode === 'purchase' ? adjustPurchaseUnit : adjustIngredientUnit) + ')'"></label>
                    <div class="flex items-center gap-1.5">
                        <input type="number" step="0.01" min="0" name="low_stock_threshold" x-model="adjustThreshold" class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                        <select name="threshold_unit_mode" x-model="adjustThresholdUnitMode" @change="onAdjustThresholdModeChange()"
                                class="px-2 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-800 focus:outline-none">
                            <option value="base" x-text="adjustIngredientUnit + ' (Resep)'"></option>
                            <option value="purchase" :disabled="!adjustPurchaseUnit" x-text="adjustPurchaseUnit ? (adjustPurchaseUnit + ' (Kemasan)') : 'Kemasan (tidak ada)'"></option>
                        </select>
                    </div>
                    <template x-if="adjustPurchaseUnit && adjustThresholdUnitMode === 'purchase' && Number(adjustThreshold) > 0 && Number(adjustConversionFactor) > 0">
                        <p class="text-[10px] font-semibold text-amber-700 mt-1" x-text="'= ' + formatNumber(Number(adjustThreshold) * Number(adjustConversionFactor)) + ' ' + adjustIngredientUnit"></p>
                    </template>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Catatan Opname</label>
                    <input type="text" name="notes" placeholder="Misal: Susu basi / koreksi fisik" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="isAdjustModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Simpan Opname</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 7.5. MODAL TAMBAH MASTER BAHAN BAKU --}}
    <div x-show="isNewIngredientModalOpen"
         x-cloak
         style="position: fixed; inset: 0; z-index: 9999; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="isNewIngredientModalOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900">Tambah Bahan Baku Baru</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Hanya dipakai jika nama bahan belum ada di daftar.</p>
                </div>
                <button type="button" @click="isNewIngredientModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.cafe-menu.ingredients.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="stock_branch" value="{{ $stockLocationId }}">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Bahan Baku *</label>
                        <input type="text" name="name" required placeholder="Misal: Fresh Milk, Espresso Beans"
                               class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Satuan Resep *</label>
                        <select name="unit" x-model="newIngUnit" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-orange-500">
                            <option value="gram">gram</option>
                            <option value="ml">ml</option>
                            <option value="pcs">pcs</option>
                            <option value="porsi">porsi</option>
                            <option value="lembar">lembar</option>
                            <option value="sachet">sachet</option>
                            <option value="cup">cup</option>
                            <option value="slice">slice</option>
                            <option value="pax">pax</option>
                            <option value="butir">butir</option>
                            <option value="pack">pack</option>
                            <option value="roll">roll</option>
                            <option value="botol">botol</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Satuan Beli / Kemasan</label>
                        <select name="purchase_unit" x-model="newIngPurchaseUnit" @change="newIngThresholdUnitMode = newIngPurchaseUnit ? 'purchase' : 'base'" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-orange-500">
                            <option value="">-- Tanpa Kemasan --</option>
                            <option value="botol">botol</option>
                            <option value="pack">pack</option>
                            <option value="dus">dus</option>
                            <option value="karton">karton</option>
                            <option value="kg">kg</option>
                            <option value="liter">liter</option>
                            <option value="kaleng">kaleng</option>
                            <option value="galon">galon</option>
                            <option value="sachet">sachet</option>
                            <option value="pcs">pcs</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Isi per Kemasan</label>
                        <input type="number" step="0.01" min="0.01" name="conversion_factor" x-model="newIngConversion" onwheel="this.blur()" placeholder="Misal: 900"
                               class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1" x-text="'Batas Menipis (' + (newIngPurchaseUnit && newIngThresholdUnitMode === 'purchase' ? newIngPurchaseUnit : newIngUnit) + ')'"></label>
                    <div class="flex items-center gap-2">
                        <input type="number" step="0.01" min="0" name="low_stock_threshold" x-model="newIngThreshold" onwheel="this.blur()"
                               class="w-28 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                        <select name="threshold_unit_mode" x-model="newIngThresholdUnitMode"
                                class="shrink-0 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-800 focus:outline-none">
                            <option value="base" x-text="newIngUnit + ' (Resep)'"></option>
                            <option value="purchase" :disabled="!newIngPurchaseUnit" x-text="newIngPurchaseUnit ? (newIngPurchaseUnit + ' (Kemasan)') : 'Kemasan (pilih dulu)'"></option>
                        </select>
                    </div>
                    <template x-if="newIngPurchaseUnit && newIngThresholdUnitMode === 'purchase' && Number(newIngThreshold) > 0 && Number(newIngConversion) > 0">
                        <p class="text-xs font-semibold text-amber-700 mt-1" x-text="'= ' + formatNumber(Number(newIngThreshold) * Number(newIngConversion)) + ' ' + newIngUnit"></p>
                    </template>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Link Pembelian / Toko (Opsional)</label>
                    <input type="url" name="purchase_url" placeholder="https://shopee.co.id/... atau link supplier"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                </div>
                <p class="text-xs text-slate-400">Contoh: Satuan Resep <strong>ml</strong>, Kemasan <strong>botol</strong>, Isi <strong>900</strong> → 1 botol = 900 ml.</p>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="isNewIngredientModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-bold cursor-pointer">+ Simpan Bahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 8. MODAL EDIT MASTER BAHAN BAKU (KONVERSI KEMASAN) --}}
    <div x-show="isEditIngredientModalOpen"
         x-cloak
         style="position: fixed; inset: 0; z-index: 9999; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="isEditIngredientModalOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900">Edit Master Bahan Baku</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Atur satuan resep, kemasan beli, dan konversi isi.</p>
                </div>
                <button type="button" @click="isEditIngredientModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">&times;</button>
            </div>

            <form method="POST" :action="editIngredientAction" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="stock_branch" value="{{ $stockLocationId }}">

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Bahan Baku *</label>
                    <input type="text" name="name" x-model="editIngredientForm.name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Satuan Resep *</label>
                        <select name="unit" x-model="editIngredientForm.unit" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800">
                            <option value="gram">gram</option>
                            <option value="ml">ml</option>
                            <option value="pcs">pcs</option>
                            <option value="porsi">porsi</option>
                            <option value="lembar">lembar</option>
                            <option value="sachet">sachet</option>
                            <option value="cup">cup</option>
                            <option value="slice">slice</option>
                            <option value="pax">pax</option>
                            <option value="butir">butir</option>
                            <option value="pack">pack</option>
                            <option value="roll">roll</option>
                            <option value="botol">botol</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Satuan Beli / Kemasan</label>
                        <select name="purchase_unit" x-model="editIngredientForm.purchase_unit" @change="editIngredientForm.threshold_unit_mode = editIngredientForm.purchase_unit ? 'purchase' : 'base'" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 focus:outline-none focus:border-orange-500">
                            <option value="">-- Tanpa Kemasan --</option>
                            <option value="botol">botol</option>
                            <option value="pack">pack</option>
                            <option value="dus">dus</option>
                            <option value="karton">karton</option>
                            <option value="kg">kg</option>
                            <option value="liter">liter</option>
                            <option value="kaleng">kaleng</option>
                            <option value="galon">galon</option>
                            <option value="sachet">sachet</option>
                            <option value="pcs">pcs</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Isi per Kemasan</label>
                        <input type="number" step="0.01" min="0.01" name="conversion_factor" x-model="editIngredientForm.conversion_factor" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1" x-text="'Batas Menipis (' + (editIngredientForm.purchase_unit && editIngredientForm.threshold_unit_mode === 'purchase' ? editIngredientForm.purchase_unit : editIngredientForm.unit) + ')'"></label>
                    <div class="flex items-center gap-2">
                        <input type="number" step="0.01" min="0" name="low_stock_threshold" x-model="editIngredientForm.low_stock_threshold" class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800">
                        <select name="threshold_unit_mode" x-model="editIngredientForm.threshold_unit_mode" @change="onEditThresholdModeChange()" class="shrink-0 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-800 focus:outline-none">
                            <option value="base" x-text="editIngredientForm.unit + ' (Resep)'"></option>
                            <option value="purchase" :disabled="!editIngredientForm.purchase_unit" x-text="editIngredientForm.purchase_unit ? (editIngredientForm.purchase_unit + ' (Kemasan)') : 'Kemasan (pilih dulu)'"></option>
                        </select>
                    </div>
                    <template x-if="editIngredientForm.purchase_unit && editIngredientForm.threshold_unit_mode === 'purchase' && Number(editIngredientForm.low_stock_threshold) > 0 && Number(editIngredientForm.conversion_factor) > 0">
                        <p class="text-[10px] font-semibold text-amber-700 mt-1" x-text="'= ' + formatNumber(Number(editIngredientForm.low_stock_threshold) * Number(editIngredientForm.conversion_factor)) + ' ' + editIngredientForm.unit"></p>
                    </template>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Link Pembelian / Toko (Opsional)</label>
                    <input type="url" name="purchase_url" x-model="editIngredientForm.purchase_url" placeholder="https://shopee.co.id/... atau link supplier"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="isEditIngredientModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 9. MODAL EDIT NOTA PURCHASING (JUMLAH, BIAYA & CATATAN) --}}
    <div x-show="isEditPurchaseModalOpen"
         x-cloak
         style="position: fixed; inset: 0; z-index: 9999; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="isEditPurchaseModalOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900">Edit Nota Purchasing</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="editPurchaseForm.ingredient_name"></p>
                </div>
                <button type="button" @click="isEditPurchaseModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">&times;</button>
            </div>

            <form method="POST" :action="editPurchaseAction" class="space-y-3">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1" x-text="'Jumlah Masuk (' + (editPurchaseForm.purchase_unit && editPurchaseForm.unit_mode === 'purchase' ? editPurchaseForm.purchase_unit : editPurchaseForm.unit) + ') *'"></label>
                    <div class="flex items-center gap-2">
                        <input type="number" min="0.01" step="0.01" name="quantity" x-model="editPurchaseForm.quantity" onwheel="this.blur()" required
                               class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                        <template x-if="editPurchaseForm.purchase_unit">
                            <select name="unit_mode" x-model="editPurchaseForm.unit_mode" @change="onEditPurchaseUnitModeChange()"
                                    class="shrink-0 px-3 py-2 rounded-xl bg-orange-50 border border-orange-200 text-[11px] font-bold text-orange-700 focus:outline-none">
                                <option value="base" x-text="editPurchaseForm.unit"></option>
                                <option value="purchase" x-text="editPurchaseForm.purchase_unit"></option>
                            </select>
                        </template>
                        <template x-if="!editPurchaseForm.purchase_unit">
                            <input type="hidden" name="unit_mode" value="base">
                        </template>
                    </div>
                    <template x-if="editPurchaseForm.purchase_unit && editPurchaseForm.unit_mode === 'purchase' && Number(editPurchaseForm.quantity) > 0">
                        <p class="text-[11px] font-bold text-emerald-600 mt-1" x-text="'= ' + formatNumber(Number(editPurchaseForm.quantity) * Number(editPurchaseForm.conversion_factor || 1)) + ' ' + editPurchaseForm.unit"></p>
                    </template>
                    <p class="text-[10px] text-slate-400 mt-1">Mengubah jumlah otomatis menyesuaikan saldo stok cabang saat ini.</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Total Biaya Pembelian (Rp)</label>
                    <input type="number" min="0" step="1" name="total_cost" x-model="editPurchaseForm.total_cost" onwheel="this.blur()" placeholder="Contoh: 100000"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Supplier / Toko</label>
                    <input type="text" name="supplier_name" x-model="editPurchaseForm.supplier_name" placeholder="Opsional"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Catatan</label>
                    <input type="text" name="notes" x-model="editPurchaseForm.notes" placeholder="Catatan pembelian..."
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-orange-500">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="isEditPurchaseModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 10. MODAL INPUT PESANAN CAFE MANUAL (KASIR / WALK-IN) --}}
    <div x-show="isManualOrderModalOpen"
         x-cloak
         style="position: fixed; inset: 0; z-index: 99999; background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         class="flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="isManualOrderModalOpen = false"
             class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 space-y-4 my-8">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900">Input Pesanan Cafe Manual</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Catat pesanan kasir/walk-in atau antar ke ruangan, lalu cetak struk 76mm.</p>
                </div>
                <button type="button" @click="isManualOrderModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.cafe-menu.orders.manual') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Cabang *</label>
                        @if($isFinanceOrSuper)
                            <select name="location_id" x-model="manualOrderForm.location_id" @change="manualOrderForm.room_id = ''" required
                                    class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-orange-500">
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="location_id" value="{{ $user->location_id }}">
                            <input type="text" value="{{ $stockLocation?->name ?? 'Cabang Anda' }}" readonly
                                   class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs sm:text-sm font-bold text-slate-700">
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Customer</label>
                        <input type="text" name="customer_name" x-model="manualOrderForm.customer_name" placeholder="Tamu / Walk-in"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. HP (Opsional)</label>
                        <input type="text" name="customer_phone" x-model="manualOrderForm.customer_phone" placeholder="08..."
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Antar ke Ruangan (Opsional)</label>
                        <select name="room_id" x-model="manualOrderForm.room_id"
                                class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500">
                            <option value="">-- Ambil di Kasir / Takeaway --</option>
                            <template x-for="rm in filteredManualRooms()" :key="'rm-' + rm.id">
                                <option :value="rm.id" x-text="'Ruang ' + rm.room_number"></option>
                            </template>
                        </select>
                    </div>
                </div>

                {{-- Daftar Item Menu --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-700">Pilih Item Menu *</label>
                        <button type="button" @click="addManualOrderRow()"
                                class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold cursor-pointer">
                            + Tambah Item
                        </button>
                    </div>
                    <div class="space-y-2" style="max-height: 220px; overflow-y: auto;">
                        <template x-for="(row, idx) in manualOrderForm.items" :key="'mo-row-' + idx">
                            <div class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                                <select :name="'items[' + idx + '][lunch_option_id]'" x-model="row.lunch_option_id" required
                                        class="flex-1 min-w-0 px-3 py-2 rounded-lg bg-white border border-slate-200 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-orange-500">
                                    <option value="">-- Pilih Menu --</option>
                                    @foreach($manualOrderMenus as $m)
                                        <option value="{{ $m->id }}"
                                                @if(!empty($m->location_id))
                                                    x-show="Number(manualOrderForm.location_id) === {{ (int) $m->location_id }}"
                                                @endif>
                                            {{ $m->name }} — Rp {{ number_format((float) $m->price, 0, ',', '.') }}{{ $m->remaining_portions !== null ? ' (Sisa ' . $m->remaining_portions . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="number" min="1" max="100" :name="'items[' + idx + '][quantity]'" x-model.number="row.quantity" required
                                       class="w-16 px-2.5 py-2 rounded-lg bg-white border border-slate-200 text-xs sm:text-sm font-bold text-center text-slate-800">
                                <span class="text-xs font-extrabold text-slate-700 w-24 text-right shrink-0"
                                      x-text="formatRupiah(manualRowSubtotal(row))"></span>
                                <button type="button" x-show="manualOrderForm.items.length > 1" @click="manualOrderForm.items.splice(idx, 1)"
                                        class="px-2 py-1 rounded-lg text-rose-600 hover:bg-rose-50 font-bold text-sm cursor-pointer">&times;</button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Bayar *</label>
                        <select name="payment_status" x-model="manualOrderForm.payment_status" required
                                class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800">
                            <option value="settlement">Lunas (Langsung Proses)</option>
                            <option value="pending">Pending (Bayar Nanti)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Metode Bayar</label>
                        <select name="payment_method" x-model="manualOrderForm.payment_method"
                                class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800">
                            <option value="cash">Tunai (Cash)</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                        <input type="text" name="notes" x-model="manualOrderForm.notes" placeholder="Misal: Es sedikit"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800">
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-orange-50 border border-orange-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="auto_print_receipt" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        Langsung buka Struk PDF (76mm) setelah simpan
                    </label>
                    <div class="text-right">
                        <span class="text-xs font-bold text-slate-600 mr-1">Total:</span>
                        <span class="text-lg font-black text-orange-600" x-text="formatRupiah(manualOrderTotal())"></span>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="isManualOrderModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-extrabold shadow-xs cursor-pointer">
                        Simpan Pesanan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

{{-- Alpine.js Logic for AJAX toggles & Modal handling --}}
@php
    $stockItemsMeta = ($ingredients ?? collect())->map(function ($ing) use ($branchStocks) {
        $st = ($branchStocks ?? collect())->get($ing->id);
        $qty = $st ? (float) $st->current_stock : 0.0;
        $threshold = $st ? (float) $st->effective_threshold : (float) $ing->low_stock_threshold;
        $isEmpty = $qty <= 0;
        $isLow = !$isEmpty && $threshold > 0 && $qty <= $threshold;
        return [
            'id' => (int) $ing->id,
            'raw_name' => (string) $ing->name,
            'name' => strtolower((string) $ing->name),
            'unit' => (string) $ing->unit,
            'qty' => $qty,
            'threshold' => $threshold,
            'is_empty' => $isEmpty,
            'is_low' => $isLow,
            'purchase_url' => (string) ($ing->purchase_url ?? ''),
        ];
    })->values();
@endphp
<script>
function cafeMenuManager() {
    return {
        isModalOpen: false,
        editMode: false,
        formAction: '{{ route("admin.cafe-menu.store") }}',
        previewImage: null,
        formData: {
            name: '',
            category: 'minuman',
            price: '',
            description: '',
            location_id: 'global',
            is_available: true,
        },
        ingredientsList: @json($ingredients ?? []),
        ingredientUnitCosts: @json($ingredientUnitCosts ?? []),
        editMenuRecipes: [],
        editMenuHppFactorPercent: 0,
        newIngUnit: 'ml',
        newIngPurchaseUnit: '',
        newIngConversion: 1,
        newIngThreshold: 2,
        newIngThresholdUnitMode: 'base',
        isNewIngredientModalOpen: false,
        stockSearch: '',
        stockFilter: 'all',
        urgentFilter: 'all',
        stockPage: 1,
        stockPerPage: 10,
        urgentPage: 1,
        urgentPerPage: 5,
        soldMenuPage: 1,
        soldMenuPerPage: 5,
        soldMenusData: @json($soldMenusSummary ?? []),
        isManualOrderModalOpen: false,
        manualOrderMenusData: @json($manualOrderMenus ?? []),
        branchRoomsData: @json($branchRooms ?? []),
        manualOrderForm: {
            location_id: '{{ (int) ($stockLocationId ?: ($user->location_id ?? 0)) }}',
            customer_name: 'Tamu / Walk-in',
            customer_phone: '',
            room_id: '',
            payment_status: 'settlement',
            payment_method: 'cash',
            notes: '',
            items: [{ lunch_option_id: '', quantity: 1 }],
        },
        stockItemsMeta: @json($stockItemsMeta),
        purchaseIngredientId: '',
        purchaseSearch: '',
        purchaseDropdownOpen: false,
        waCopied: false,
        purchaseUnitMode: 'base',
        purchaseQty: '',
        isEditIngredientModalOpen: false,
        editIngredientAction: '',
        editIngredientForm: {
            name: '',
            unit: 'ml',
            purchase_unit: '',
            conversion_factor: 1,
            low_stock_threshold: 0,
            threshold_unit_mode: 'base',
            purchase_url: '',
        },
        isEditPurchaseModalOpen: false,
        editPurchaseAction: '',
        editPurchaseForm: {
            ingredient_name: '',
            unit: '',
            purchase_unit: '',
            conversion_factor: 1,
            unit_mode: 'base',
            quantity: '',
            total_cost: '',
            supplier_name: '',
            notes: '',
        },
        isRecipeModalOpen: false,
        recipeMenuName: '',
        recipeMenuPrice: 0,
        recipeFactorEnabled: false,
        recipeFactorPercent: 5,
        recipeFormAction: '',
        recipeReadOnly: false,
        recipeRows: [],
        isAdjustModalOpen: false,
        adjustIngredientId: '',
        adjustIngredientName: '',
        adjustIngredientUnit: '',
        adjustPurchaseUnit: '',
        adjustConversionFactor: 1,
        adjustThresholdUnitMode: 'base',
        adjustThreshold: 0,

        init() {
            @if(session('open_receipt_url'))
                window.open(@json(session('open_receipt_url')), '_blank');
            @endif
        },

        openManualOrderModal() {
            this.manualOrderForm = {
                location_id: '{{ (int) ($stockLocationId ?: ($user->location_id ?? 0)) }}',
                customer_name: 'Tamu / Walk-in',
                customer_phone: '',
                room_id: '',
                payment_status: 'settlement',
                payment_method: 'cash',
                notes: '',
                items: [{ lunch_option_id: '', quantity: 1 }],
            };
            this.isManualOrderModalOpen = true;
        },

        addManualOrderRow() {
            this.manualOrderForm.items.push({ lunch_option_id: '', quantity: 1 });
        },

        availableManualMenus() {
            const locId = Number(this.manualOrderForm.location_id || 0);
            return (this.manualOrderMenusData || []).filter(m => !m.location_id || Number(m.location_id) === locId);
        },

        filteredManualRooms() {
            const locId = Number(this.manualOrderForm.location_id || 0);
            return (this.branchRoomsData || []).filter(r => Number(r.location_id) === locId);
        },

        manualRowSubtotal(row) {
            const m = (this.manualOrderMenusData || []).find(x => String(x.id) === String(row.lunch_option_id));
            if (!m) return 0;
            return Number(m.price || 0) * Math.max(0, Number(row.quantity || 0));
        },

        manualOrderTotal() {
            return (this.manualOrderForm.items || []).reduce((sum, r) => sum + this.manualRowSubtotal(r), 0);
        },

        selectedPurchaseIngredient() {
            if (!this.purchaseIngredientId) return null;
            return this.ingredientsList.find(i => String(i.id) === String(this.purchaseIngredientId)) || null;
        },

        onPurchaseIngredientChange() {
            const ing = this.selectedPurchaseIngredient();
            this.purchaseUnitMode = (ing && ing.purchase_unit) ? 'purchase' : 'base';
        },

        lowOnlyCount() {
            return this.stockItemsMeta.filter(i => i.is_low).length;
        },

        emptyOnlyCount() {
            return this.stockItemsMeta.filter(i => i.is_empty).length;
        },

        urgentStockItems() {
            return this.stockItemsMeta
                .filter(i => {
                    if (this.urgentFilter === 'low_only') return i.is_low;
                    if (this.urgentFilter === 'empty_only') return i.is_empty;
                    return i.is_empty || i.is_low;
                })
                .sort((a, b) => (a.is_empty === b.is_empty ? 0 : (a.is_empty ? -1 : 1)));
        },

        urgentTotalPages() {
            return Math.max(1, Math.ceil(this.urgentStockItems().length / this.urgentPerPage));
        },

        pagedUrgentStockItems() {
            const start = (this.urgentPage - 1) * this.urgentPerPage;
            return this.urgentStockItems().slice(start, start + this.urgentPerPage);
        },

        soldMenuTotalPages() {
            return Math.max(1, Math.ceil((this.soldMenusData || []).length / this.soldMenuPerPage));
        },

        pagedSoldMenus() {
            const start = (this.soldMenuPage - 1) * this.soldMenuPerPage;
            return (this.soldMenusData || []).slice(start, start + this.soldMenuPerPage);
        },

        filteredPurchaseIngredients() {
            const q = (this.purchaseSearch || '').trim().toLowerCase();
            const list = this.ingredientsList || [];
            if (!q) return list.slice(0, 30);
            return list.filter(i => String(i.name || '').toLowerCase().includes(q)).slice(0, 30);
        },

        selectPurchaseIngredient(ing) {
            if (!ing) return;
            this.purchaseIngredientId = String(ing.id);
            this.purchaseSearch = ing.name || '';
            this.purchaseDropdownOpen = false;
            this.onPurchaseIngredientChange();
            this.$nextTick(() => {
                const el = document.getElementById('purchaseQtyInput');
                if (el) el.focus();
            });
        },

        copyShoppingList() {
            const items = this.urgentStockItems();
            const branchName = @json($stockLocation?->name ?? 'Cabang');
            if (!items.length) {
                alert('Semua stok bahan baku saat ini aman.');
                return;
            }
            const lines = [
                `*Daftar Belanja Stok Cafe (${branchName})*`,
                ''
            ];
            items.forEach((item, idx) => {
                const status = item.is_empty ? 'HABIS (0)' : 'MENIPIS';
                let line = `${idx + 1}. ${item.raw_name} [${status}] - Sisa: ${this.formatNumber(item.qty)} ${item.unit}`;
                if (item.threshold > 0) {
                    line += ` (Min: ${this.formatNumber(item.threshold)} ${item.unit})`;
                }
                if (item.purchase_url) {
                    line += `\n   Link: ${item.purchase_url}`;
                }
                lines.push(line);
            });
            const text = lines.join('\n');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    this.waCopied = true;
                    setTimeout(() => { this.waCopied = false; }, 2500);
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                this.waCopied = true;
                setTimeout(() => { this.waCopied = false; }, 2500);
            }
        },

        quickSelectPurchase(id) {
            this.purchaseIngredientId = String(id);
            const ing = this.selectedPurchaseIngredient();
            this.purchaseSearch = ing ? (ing.name || '') : '';
            this.purchaseDropdownOpen = false;
            this.onPurchaseIngredientChange();
            this.$nextTick(() => {
                const el = document.getElementById('purchaseQtyInput');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        filteredStockIds() {
            const q = (this.stockSearch || '').trim().toLowerCase();
            return this.stockItemsMeta
                .filter(item => {
                    if (q && !item.name.includes(q)) return false;
                    if (this.stockFilter === 'low_only' && !item.is_low) return false;
                    if (this.stockFilter === 'empty_only' && !item.is_empty) return false;
                    if (this.stockFilter === 'low' && !item.is_empty && !item.is_low) return false;
                    return true;
                })
                .map(item => item.id);
        },

        stockTotalPages() {
            return Math.max(1, Math.ceil(this.filteredStockIds().length / this.stockPerPage));
        },

        isStockRowVisible(id) {
            const ids = this.filteredStockIds();
            const start = (this.stockPage - 1) * this.stockPerPage;
            return ids.slice(start, start + this.stockPerPage).includes(Number(id));
        },

        formatNumber(val) {
            return Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },

        formatRupiah(val) {
            return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
        },

        getRowHpp(row) {
            if (!row || !row.cafe_ingredient_id) return null;
            const qty = Number(row.quantity_required || 0);
            if (qty <= 0) return null;
            const unitCost = this.ingredientUnitCosts[String(row.cafe_ingredient_id)];
            if (unitCost === undefined || unitCost === null) return null;
            return qty * Number(unitCost);
        },

        calcHppSummary(rows, sellingPrice, factorPercent = 0) {
            let baseTotal = 0;
            let missingCount = 0;
            (rows || []).forEach(r => {
                if (!r || !r.cafe_ingredient_id || Number(r.quantity_required || 0) <= 0) return;
                const rowCost = this.getRowHpp(r);
                if (rowCost === null) {
                    missingCount++;
                } else {
                    baseTotal += rowCost;
                }
            });
            const factorPct = Math.max(0, Number(factorPercent || 0));
            const factorAmount = Math.round(baseTotal * (factorPct / 100));
            baseTotal = Math.round(baseTotal);
            const total = Math.round(baseTotal + (baseTotal * (factorPct / 100)));
            const price = Number(sellingPrice || 0);
            const margin = price - total;
            const marginPct = price > 0 ? Math.round((margin / price) * 1000) / 10 : null;
            return { baseTotal, factorPct, factorAmount, total, missingCount, price, margin, marginPct };
        },

        recipeHppSummary() {
            const pct = this.recipeFactorEnabled ? Number(this.recipeFactorPercent || 0) : 0;
            return this.calcHppSummary(this.recipeRows, this.recipeMenuPrice, pct);
        },

        editHppSummary() {
            return this.calcHppSummary(this.editMenuRecipes, this.formData.price, this.editMenuHppFactorPercent);
        },

        openEditIngredientModal(ing) {
            this.editIngredientAction = '/admin/cafe-menu/ingredients/' + ing.id;
            const factor = Number(ing.conversion_factor || 1);
            const rawThreshold = Number(ing.low_stock_threshold || 0);
            const hasPurchase = Boolean(ing.purchase_unit && factor > 0);
            const displayThreshold = hasPurchase
                ? Number((rawThreshold / factor).toFixed(2))
                : rawThreshold;
            this.editIngredientForm = {
                name: ing.name || '',
                unit: ing.unit || 'ml',
                purchase_unit: ing.purchase_unit || '',
                conversion_factor: factor,
                low_stock_threshold: displayThreshold,
                threshold_unit_mode: hasPurchase ? 'purchase' : 'base',
                purchase_url: ing.purchase_url || '',
            };
            this.isEditIngredientModalOpen = true;
        },

        onEditThresholdModeChange() {
            const factor = Number(this.editIngredientForm.conversion_factor || 1);
            const val = Number(this.editIngredientForm.low_stock_threshold || 0);
            if (factor <= 0 || val <= 0) return;
            if (this.editIngredientForm.threshold_unit_mode === 'base') {
                this.editIngredientForm.low_stock_threshold = Number((val * factor).toFixed(2));
            } else {
                this.editIngredientForm.low_stock_threshold = Number((val / factor).toFixed(2));
            }
        },

        openEditPurchaseModal(mv) {
            this.editPurchaseAction = '/admin/cafe-menu/purchases/' + mv.id;
            this.editPurchaseForm = {
                ingredient_name: mv.ingredient_name || '',
                unit: mv.unit || '',
                purchase_unit: mv.purchase_unit || '',
                conversion_factor: Number(mv.conversion_factor || 1),
                unit_mode: 'base',
                quantity: Number(mv.quantity || 0),
                total_cost: mv.total_cost !== null && mv.total_cost !== undefined ? Math.round(Number(mv.total_cost)) : '',
                supplier_name: mv.supplier_name || '',
                notes: mv.notes || '',
            };
            this.isEditPurchaseModalOpen = true;
        },

        onEditPurchaseUnitModeChange() {
            const factor = Number(this.editPurchaseForm.conversion_factor || 1);
            const val = Number(this.editPurchaseForm.quantity || 0);
            if (factor <= 0 || val <= 0) return;
            if (this.editPurchaseForm.unit_mode === 'base') {
                this.editPurchaseForm.quantity = Number((val * factor).toFixed(2));
            } else {
                this.editPurchaseForm.quantity = Number((val / factor).toFixed(2));
            }
        },

        openRecipeModal(menuId, menuName, existingRows, readOnly, menuPrice = 0, hppFactorPercent = 0) {
            this.recipeMenuName = menuName;
            this.recipeMenuPrice = Number(menuPrice || 0);
            const savedFactor = Number(hppFactorPercent || 0);
            this.recipeFactorEnabled = savedFactor > 0;
            this.recipeFactorPercent = savedFactor > 0 ? savedFactor : 5;
            this.recipeFormAction = '/admin/cafe-menu/' + menuId + '/recipes';
            this.recipeReadOnly = Boolean(readOnly);
            this.recipeRows = Array.isArray(existingRows)
                ? existingRows.map(r => ({
                    cafe_ingredient_id: String(r.cafe_ingredient_id || ''),
                    quantity_required: r.quantity_required || ''
                }))
                : [];
            if (this.recipeRows.length === 0 && !this.recipeReadOnly) {
                this.recipeRows.push({ cafe_ingredient_id: '', quantity_required: '' });
            }
            this.isRecipeModalOpen = true;
        },

        addRecipeRow() {
            this.recipeRows.push({ cafe_ingredient_id: '', quantity_required: '' });
        },

        removeRecipeRow(idx) {
            this.recipeRows.splice(idx, 1);
        },

        openAdjustModal(ing, threshold) {
            const factor = Number(ing.conversion_factor || 1);
            const rawThreshold = Number(threshold || 0);
            const hasPurchase = Boolean(ing.purchase_unit && factor > 0);
            this.adjustIngredientId = ing.id;
            this.adjustIngredientName = ing.name || '';
            this.adjustIngredientUnit = ing.unit || 'ml';
            this.adjustPurchaseUnit = ing.purchase_unit || '';
            this.adjustConversionFactor = factor;
            this.adjustThresholdUnitMode = hasPurchase ? 'purchase' : 'base';
            this.adjustThreshold = hasPurchase ? Number((rawThreshold / factor).toFixed(2)) : rawThreshold;
            this.isAdjustModalOpen = true;
        },

        onAdjustThresholdModeChange() {
            const factor = Number(this.adjustConversionFactor || 1);
            const val = Number(this.adjustThreshold || 0);
            if (factor <= 0 || val <= 0) return;
            if (this.adjustThresholdUnitMode === 'base') {
                this.adjustThreshold = Number((val * factor).toFixed(2));
            } else {
                this.adjustThreshold = Number((val / factor).toFixed(2));
            }
        },

        openCreateModal() {
            this.editMode = false;
            this.editMenuRecipes = [];
            this.editMenuHppFactorPercent = 0;
            this.formAction = '{{ route("admin.cafe-menu.store", [], false) }}';
            this.previewImage = null;
            this.formData = {
                name: '',
                category: 'minuman',
                price: '',
                description: '',
                location_id: '{{ $isFinanceOrSuper ? "global" : ($user->location_id ?? "") }}',
                is_available: true,
            };
            this.isModalOpen = true;
        },

        openEditModal(menu) {
            this.editMode = true;
            this.editMenuRecipes = Array.isArray(menu.recipes) ? menu.recipes : [];
            this.editMenuHppFactorPercent = Number(menu.hpp_factor_percent || 0);
            this.formAction = '/admin/cafe-menu/' + menu.id;
            this.previewImage = menu.image_url || null;
            this.formData = {
                name: menu.name || '',
                category: menu.category || 'minuman',
                price: parseInt(menu.price) || 0,
                description: menu.description || '',
                location_id: menu.location_id ? menu.location_id.toString() : 'global',
                is_available: Boolean(menu.is_available),
            };
            this.isModalOpen = true;
        },

        closeModal() {
            this.isModalOpen = false;
        },

        handleImageChange(event) {
            const file = event.target.files[0];
            if (file) {
                this.previewImage = URL.createObjectURL(file);
            }
        },

        async toggleLocationCafe(locationId, locationName) {
            const btn = document.getElementById(`btn-switch-loc-${locationId}`);
            const knob = document.getElementById(`knob-loc-${locationId}`);
            const statusLabel = document.getElementById(`loc-status-${locationId}`);

            try {
                const response = await fetch(`/admin/cafe-menu/branch/${locationId}/toggle-cafe`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    if (statusLabel) {
                        statusLabel.innerText = data.is_cafe_enabled ? 'AKTIF (Bisa Pesan)' : 'OFF (Read-Only)';
                        statusLabel.className = data.is_cafe_enabled ? 'text-emerald-600' : 'text-slate-400';
                    }
                    if (btn && knob) {
                        btn.setAttribute('aria-checked', data.is_cafe_enabled ? 'true' : 'false');
                        if (data.is_cafe_enabled) {
                            btn.classList.remove('bg-slate-300');
                            btn.classList.add('bg-emerald-500');
                            knob.classList.remove('translate-x-0');
                            knob.classList.add('translate-x-5');
                        } else {
                            btn.classList.remove('bg-emerald-500');
                            btn.classList.add('bg-slate-300');
                            knob.classList.remove('translate-x-5');
                            knob.classList.add('translate-x-0');
                        }
                    }
                    if (typeof window.showToast === 'function') {
                        window.showToast({ type: 'success', message: data.message || `Status cafe ${locationName} berhasil diperbarui.` });
                    }
                } else if (typeof window.showToast === 'function') {
                    window.showToast({ type: 'error', message: data.message || 'Gagal mengubah status cafe cabang.' });
                }
            } catch (err) {
                console.error(err);
                if (typeof window.showToast === 'function') {
                    window.showToast({ type: 'error', message: 'Terjadi kesalahan koneksi server saat mengubah status.' });
                }
            }
        },

        async toggleMenuAvailability(menuId) {
            try {
                const response = await fetch(`/admin/cafe-menu/${menuId}/toggle-availability`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    const btn = document.getElementById(`btn-avail-${menuId}`);
                    const overlay = document.getElementById(`overlay-avail-${menuId}`);
                    
                    if (overlay) {
                        if (data.is_available) {
                            overlay.classList.add('hidden');
                        } else {
                            overlay.classList.remove('hidden');
                        }
                    }

                    if (btn) {
                        btn.className = data.is_available
                            ? 'px-3 py-1 rounded-full text-[11px] font-bold transition-all shadow-2xs flex items-center gap-1.5 cursor-pointer bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100'
                            : 'px-3 py-1 rounded-full text-[11px] font-bold transition-all shadow-2xs flex items-center gap-1.5 cursor-pointer bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200';
                        btn.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${data.is_available ? 'bg-emerald-500' : 'bg-slate-400'}"></span><span id="text-avail-${menuId}">${data.is_available ? 'Tersedia' : 'Habis'}</span>`;
                    }
                    if (typeof window.showToast === 'function') {
                        window.showToast({ type: 'success', message: data.message || 'Status ketersediaan menu berhasil diperbarui.' });
                    }
                } else if (typeof window.showToast === 'function') {
                    window.showToast({ type: 'error', message: data.message || 'Gagal mengubah ketersediaan menu.' });
                }
            } catch (err) {
                console.error(err);
                if (typeof window.showToast === 'function') {
                    window.showToast({ type: 'error', message: 'Terjadi kesalahan koneksi saat mengubah status menu.' });
                }
            }
        }
    }
}
</script>
<style>
@media print {
    .no-print, nav, aside, header, form, button { display: none !important; }
    #printableStockSection { border: none !important; box-shadow: none !important; }
    #printableStockSection tr[x-show] { display: table-row !important; }
}
</style>
@endsection
