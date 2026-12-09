{{-- resources/views/layouts/admin/financial-monitoring.blade.php --}}
@extends('layouts.admin')

@section('title', 'Monitoring Keuangan & Uang Jaminan')

@section('content')
<div class="space-y-6" x-data="financialMonitoringManager()" x-init="init()">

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
            <button @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold p-1">&times;</button>
        </div>
    @endif

    {{-- 1. HEADER SECTION (Spacious & Clean) --}}
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $isFinanceOrSuper ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60' : 'bg-orange-50 text-orange-700 border border-orange-200/60' }}">
                    <span class="w-2 h-2 rounded-full {{ $isFinanceOrSuper ? 'bg-indigo-500' : 'bg-orange-500' }}"></span>
                    <span>
                        @if(auth()->user()->role === 'finance')
                            Role: Finance Global
                        @elseif(auth()->user()->role === 'superadmin' || in_array(auth()->id(), config('access.superadmin_user_ids', [5])))
                            Role: Superadmin
                        @else
                            Role: Admin Cabang
                        @endif
                    </span>
                </span>
                <span class="text-slate-300">•</span>
                <span class="text-xs text-slate-500 font-medium flex items-center gap-1.5 bg-slate-50 px-2.5 py-1 rounded-full border border-slate-200/60">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    <span>Cabang: <strong class="text-slate-700">{{ auth()->user()->location->name ?? 'Pusat' }}</strong></span>
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Monitoring Keuangan & Uang Jaminan</h1>
            <p class="text-xs sm:text-sm text-slate-500 max-w-2xl">Pusat pemantauan omset transaksi real-time seluruh layanan dan pergerakan saldo titipan uang jaminan klien.</p>
        </div>

        {{-- Global Controls & Export --}}
        <form method="GET" action="{{ route('admin.financial-monitoring.index') }}" class="flex flex-wrap items-center gap-2.5 pt-2 xl:pt-0">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <input type="hidden" name="product" value="{{ $selectedProduct }}">

            {{-- Branch Selector (Finance / Superadmin only) --}}
            @if($isFinanceOrSuper)
                <div class="flex items-center bg-slate-50/90 border border-slate-200 rounded-2xl px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:border-slate-300 transition">
                    <span class="text-slate-400 mr-2 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Cabang:
                    </span>
                    <select name="location_id" onchange="this.form.submit()" class="bg-transparent border-none text-slate-900 font-bold focus:outline-none cursor-pointer pr-1">
                        <option value="all" {{ !$selectedLocationId ? 'selected' : '' }}>🌐 Semua Cabang (Global)</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ $selectedLocationId == $loc->id ? 'selected' : '' }}>
                                🏢 {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{-- Period Filter --}}
            <div class="flex items-center bg-slate-50/90 border border-slate-200 rounded-2xl px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:border-slate-300 transition">
                <span class="text-slate-400 mr-2 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Periode:
                </span>
                <select name="period" onchange="this.form.submit()" class="bg-transparent border-none text-slate-900 font-bold focus:outline-none cursor-pointer pr-1">
                    <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>Bulan Ini ({{ now()->translatedFormat('F Y') }})</option>
                    <option value="last_month" {{ $period === 'last_month' ? 'selected' : '' }}>Bulan Lalu ({{ now()->subMonth()->translatedFormat('F Y') }})</option>
                    <option value="this_year" {{ $period === 'this_year' ? 'selected' : '' }}>Tahun {{ now()->year }}</option>
                </select>
            </div>

            {{-- PDF Export Button --}}
            <a href="{{ route('admin.financial-monitoring.export.pdf', request()->query()) }}" 
               class="group inline-flex items-center gap-2 bg-red-600 hover:bg-white text-white hover:text-red-600 border-2 border-red-600 px-4 py-2 rounded-2xl text-xs font-bold transition-all duration-200 shadow-sm hover:shadow-md hover:shadow-red-600/10 cursor-pointer" 
               title="Unduh Laporan PDF">
                <svg class="w-4 h-4 text-white group-hover:text-red-600 transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="text-white group-hover:text-red-600 transition-colors duration-200">Export PDF</span>
            </a>
        </form>
    </div>

    {{-- 2. TOP EXECUTIVE SUMMARY (3 Spacious Cards + Interactive Breakdown Bar) --}}
    <div class="space-y-4">
        {{-- 3 Primary Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
            
            {{-- Card 1: Total Omset Pendapatan --}}
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between hover:border-orange-300 transition">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200/60 uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                            Pendapatan Bersih
                        </span>
                        <p class="text-xs font-medium text-slate-500 mt-2">Total Omset Transaksi (Settled)</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1 tracking-tight">
                            Rp {{ number_format($stats['grand_total'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-orange-50 border border-orange-100 text-orange-600 flex items-center justify-center text-xl shadow-inner">
                        💰
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Volume Transaksi:</span>
                    <span class="font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded-lg">{{ number_format($stats['total_count']) }} Lunas</span>
                </div>
            </div>

            {{-- Card 2: Uang Jaminan Ditahan (Liability Titipan) --}}
            <div class="bg-white rounded-3xl p-6 border border-indigo-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between hover:border-indigo-300 transition ring-1 ring-indigo-500/10">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/60 uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                            Liability / Titipan
                        </span>
                        <p class="text-xs font-medium text-slate-500 mt-2">Uang Jaminan Ditahan (Holding)</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-indigo-950 mt-1 tracking-tight">
                            Rp {{ number_format($stats['dep_holding_amount'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shadow-inner">
                        🛡️
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Akun Jaminan Aktif:</span>
                    <span class="font-bold text-indigo-900 bg-indigo-50 px-2 py-0.5 rounded-lg">{{ number_format($stats['dep_holding_count']) }} Klien</span>
                </div>
            </div>

            {{-- Card 3: Pendapatan Tambahan (Add-on & Lunch) --}}
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between hover:border-amber-300 transition">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/60 uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Add-on & Catering
                        </span>
                        <p class="text-xs font-medium text-slate-500 mt-2">Pendapatan Fasilitas Ekstra</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1 tracking-tight">
                            Rp {{ number_format($stats['total_addons_lunch'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center text-xl shadow-inner">
                        🍱
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Kontribusi ke Omset:</span>
                    <span class="font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded-lg">
                        {{ $stats['grand_total'] > 0 ? round(($stats['total_addons_lunch'] / $stats['grand_total']) * 100, 1) : 0 }}% Total
                    </span>
                </div>
            </div>

        </div>

        {{-- Interactive Proportional Service Breakdown Bar --}}
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                <span class="font-bold text-slate-700 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path></svg>
                    Proporsi Omset per Layanan (Klik untuk Filter Cepat):
                </span>
                <span class="text-slate-400 text-[11px]">Periode: {{ $periodLabel }}</span>
            </div>

            {{-- Multi-colored proportional bar --}}
            <div class="h-3.5 w-full bg-slate-100 rounded-full overflow-hidden flex shadow-inner">
                @if($stats['grand_total'] > 0)
                    <div style="width: {{ $stats['vo_percent'] }}%" class="bg-amber-500 hover:opacity-90 transition" title="Virtual Office: {{ $stats['vo_percent'] }}%"></div>
                    <div style="width: {{ $stats['po_percent'] }}%" class="bg-orange-500 hover:opacity-90 transition" title="Private Office: {{ $stats['po_percent'] }}%"></div>
                    <div style="width: {{ $stats['mr_percent'] }}%" class="bg-blue-500 hover:opacity-90 transition" title="Meeting Room: {{ $stats['mr_percent'] }}%"></div>
                    <div style="width: {{ $stats['es_percent'] }}%" class="bg-purple-500 hover:opacity-90 transition" title="Event Space: {{ $stats['es_percent'] }}%"></div>
                    <div style="width: {{ $stats['cw_percent'] }}%" class="bg-emerald-500 hover:opacity-90 transition" title="Coworking Space: {{ $stats['cw_percent'] }}%"></div>
                    <div style="width: {{ $stats['sr_percent'] }}%" class="bg-teal-500 hover:opacity-90 transition" title="Sharing Room: {{ $stats['sr_percent'] }}%"></div>
                @else
                    <div class="w-full bg-slate-200 text-[10px] text-center text-slate-400 font-semibold leading-3.5">Belum ada transaksi</div>
                @endif
            </div>

            {{-- Interactive Service Pills --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 pt-1">
                @php
                    $servicesList = [
                        ['code' => 'VO', 'name' => 'Virtual Office', 'icon' => '💼', 'color' => 'bg-amber-50 text-amber-900 border-amber-200', 'dot' => 'bg-amber-500', 'amount' => $stats['vo_revenue'], 'percent' => $stats['vo_percent']],
                        ['code' => 'PO', 'name' => 'Private Office', 'icon' => '🚪', 'color' => 'bg-orange-50 text-orange-900 border-orange-200', 'dot' => 'bg-orange-500', 'amount' => $stats['po_revenue'], 'percent' => $stats['po_percent']],
                        ['code' => 'MR', 'name' => 'Meeting Room', 'icon' => '👥', 'color' => 'bg-blue-50 text-blue-900 border-blue-200', 'dot' => 'bg-blue-500', 'amount' => $stats['mr_revenue'], 'percent' => $stats['mr_percent']],
                        ['code' => 'ES', 'name' => 'Event Space', 'icon' => '🎤', 'color' => 'bg-purple-50 text-purple-900 border-purple-200', 'dot' => 'bg-purple-500', 'amount' => $stats['es_revenue'], 'percent' => $stats['es_percent']],
                        ['code' => 'CW', 'name' => 'Coworking Pass', 'icon' => '💻', 'color' => 'bg-emerald-50 text-emerald-900 border-emerald-200', 'dot' => 'bg-emerald-500', 'amount' => $stats['cw_revenue'], 'percent' => $stats['cw_percent']],
                        ['code' => 'SR', 'name' => 'Sharing Desk', 'icon' => '🪑', 'color' => 'bg-teal-50 text-teal-900 border-teal-200', 'dot' => 'bg-teal-500', 'amount' => $stats['sr_revenue'], 'percent' => $stats['sr_percent']],
                    ];
                @endphp

                @foreach($servicesList as $srv)
                    <a href="{{ request()->fullUrlWithQuery(['product' => ($selectedProduct === $srv['code'] ? 'ALL' : $srv['code']), 'tab' => $activeTab]) }}" 
                       class="p-2.5 rounded-2xl border transition flex flex-col justify-between {{ $selectedProduct === $srv['code'] ? 'ring-2 ring-orange-500 ' . $srv['color'] : 'bg-slate-50/70 border-slate-200 hover:bg-slate-100/80 text-slate-700' }}">
                        <div class="flex items-center justify-between text-[11px] font-semibold">
                            <span class="flex items-center gap-1.5 truncate">
                                <span class="w-2 h-2 rounded-full {{ $srv['dot'] }}"></span>
                                <span class="truncate">{{ $srv['name'] }}</span>
                            </span>
                            <span class="text-[10px] font-bold text-slate-500">{{ $srv['percent'] }}%</span>
                        </div>
                        <div class="mt-1 font-bold text-xs text-slate-900">
                            Rp {{ number_format($srv['amount'], 0, ',', '.') }}
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 3. MAIN CONTENT CONTAINER WITH SPACIOUS TABS --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        
        {{-- Clean Tab Headers --}}
        <div class="border-b border-slate-200/80 bg-slate-50/60 px-6 pt-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'revenue']) }}" 
                   class="px-4 py-3 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition {{ $activeTab === 'revenue' ? 'border-orange-500 text-orange-600 bg-white/70 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                    <span>📊 Transaksi Pendapatan</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $activeTab === 'revenue' ? 'bg-orange-100 text-orange-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $revenueTransactions->total() }}
                    </span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'deposit']) }}" 
                   class="px-4 py-3 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition {{ $activeTab === 'deposit' ? 'border-indigo-500 text-indigo-600 bg-white/70 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                    <span>🛡️ Ledger Uang Jaminan (Deposit)</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $activeTab === 'deposit' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $depositTransactions->total() }}
                    </span>
                </a>
                @if($isFinanceOrSuper)
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'recap']) }}" 
                   class="px-4 py-3 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition {{ $activeTab === 'recap' ? 'border-orange-500 text-orange-600 bg-white/70 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                    <span>🏢 Rekapitulasi Global Cabang</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-700">Multi-Branch</span>
                </a>
                @endif
            </div>

            {{-- Right Controls / Search Filter Bar --}}
            <form method="GET" action="{{ route('admin.financial-monitoring.index') }}" class="flex items-center gap-2 pb-2">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="hidden" name="product" value="{{ $selectedProduct }}">
                @if($selectedLocationId)
                    <input type="hidden" name="location_id" value="{{ $selectedLocationId }}">
                @endif

                <div class="relative w-full sm:w-64">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Order ID / Klien / PT..." 
                           class="w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-300/80 rounded-2xl focus:ring-2 focus:ring-orange-500 focus:outline-none shadow-sm placeholder:text-slate-400 font-medium">
                    @if(request('search'))
                        <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 font-bold">&times;</a>
                    @endif
                </div>

                <button type="submit" class="px-3.5 py-2 bg-slate-900 hover:bg-black text-white rounded-2xl text-xs font-bold transition shadow-sm">
                    Cari
                </button>
            </form>
        </div>

        {{-- TAB 1: REVENUE TRANSACTIONS TABLE --}}
        @if($activeTab === 'revenue')
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider">
                            <th class="py-4 px-5">Order ID & Waktu</th>
                            <th class="py-4 px-5">Klien & Perusahaan</th>
                            <th class="py-4 px-5">Layanan & Cabang</th>
                            <th class="py-4 px-5">Durasi</th>
                            <th class="py-4 px-5 text-right">Biaya Dasar</th>
                            <th class="py-4 px-5 text-right">Add-on/Lunch</th>
                            <th class="py-4 px-5 text-right">Uang Jaminan</th>
                            <th class="py-4 px-5 text-right">Total (Gross)</th>
                            <th class="py-4 px-5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($revenueTransactions as $trx)
                        <tr class="hover:bg-orange-50/30 transition">
                            <td class="py-4 px-5">
                                <span class="font-bold text-slate-900 text-xs">{{ $trx->order_id }}</span>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $trx->booking_date ? $trx->booking_date->format('d M Y') : ($trx->created_at ? $trx->created_at->format('d M Y, H:i') : '-') }}
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <div class="font-bold text-slate-800">{{ $trx->company_name ?: ($trx->nama_lengkap ?: 'Guest') }}</div>
                                <div class="text-[11px] text-slate-500 font-normal mt-0.5">
                                    {{ $trx->nama_lengkap ?: '-' }} • <span class="text-slate-400">{{ $trx->phone ?: '-' }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[10px] font-bold 
                                    {{ $trx->room_type === 'Virtual Office' ? 'bg-amber-100 text-amber-800' : ($trx->room_type === 'Private Office' ? 'bg-orange-100 text-orange-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ $trx->room_type ?: ($trx->room->roomType->name ?? 'Layanan') }}
                                </span>
                                <div class="text-[11px] text-slate-500 mt-1 font-semibold flex items-center gap-1">
                                    <span>🏢</span> {{ $trx->location->name ?? 'Pusat' }}
                                </div>
                            </td>
                            <td class="py-4 px-5 text-slate-600">
                                {{ $trx->duration_text ?: '-' }}
                            </td>
                            <td class="py-4 px-5 text-right font-semibold text-slate-700">
                                Rp {{ number_format(max(0, (float) $trx->gross_amount - (float) $trx->deposit - (float) $trx->lunch_total), 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-5 text-right font-medium {{ (float)$trx->lunch_total > 0 ? 'text-amber-700 font-bold' : 'text-slate-400' }}">
                                {{ (float)$trx->lunch_total > 0 ? 'Rp ' . number_format($trx->lunch_total, 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-4 px-5 text-right font-semibold {{ (float)$trx->deposit > 0 ? 'text-indigo-700 font-bold' : 'text-slate-400' }}">
                                {{ (float)$trx->deposit > 0 ? 'Rp ' . number_format($trx->deposit, 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-4 px-5 text-right font-black text-slate-900 text-sm">
                                Rp {{ number_format($trx->gross_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($trx->status === 'settlement')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        ✓ Lunas
                                    </span>
                                @elseif($trx->status === 'pending')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        ⏳ Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ ucfirst($trx->status) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-12 text-slate-400 font-medium">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <span class="text-3xl">🔍</span>
                                    <span>Tidak ada transaksi pendapatan yang sesuai dengan filter.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Table Pagination --}}
            <div class="px-6 py-4 bg-slate-50/60 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
                <div class="flex items-center gap-3">
                    <span>Menampilkan <strong class="text-slate-900">{{ $revenueTransactions->firstItem() ?? 0 }}</strong> s/d <strong class="text-slate-900">{{ $revenueTransactions->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-900">{{ $revenueTransactions->total() }}</strong> data</span>
                    <div class="flex items-center gap-1.5 pl-3 border-l border-slate-300">
                        <span class="text-slate-400">Tampilkan:</span>
                        <select onchange="window.location.href = this.value" class="bg-white border border-slate-300 rounded-xl px-2 py-1 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-orange-500 cursor-pointer">
                            @foreach([5, 10, 20, 50] as $size)
                                <option value="{{ request()->fullUrlWithQuery(['per_page' => $size, 'revenue_page' => 1]) }}" {{ $perPage == $size ? 'selected' : '' }}>{{ $size }} / hal</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    @if($revenueTransactions->hasPages())
                        {{ $revenueTransactions->links() }}
                    @else
                        <span class="inline-flex items-center px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-400 text-xs font-medium">Halaman 1 dari 1</span>
                    @endif
                </div>
            </div>
        @endif

        {{-- TAB 2: DEPOSIT LEDGER --}}
        @if($activeTab === 'deposit')
            <div class="px-6 py-3.5 bg-slate-50/50 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <form method="GET" action="{{ route('admin.financial-monitoring.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="deposit">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <input type="hidden" name="product" value="{{ $selectedProduct }}">
                    @if($selectedLocationId)
                        <input type="hidden" name="location_id" value="{{ $selectedLocationId }}">
                    @endif
                    <span class="text-slate-500 font-semibold">Filter Status Jaminan:</span>
                    <select name="deposit_status" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-orange-500 cursor-pointer shadow-sm">
                        <option value="ALL" {{ $selectedDepositStatus === 'ALL' ? 'selected' : '' }}>Semua Status</option>
                        <option value="holding" {{ $selectedDepositStatus === 'holding' ? 'selected' : '' }}>🔒 Ditahan (Holding / Aktif)</option>
                        <option value="refund_pending" {{ $selectedDepositStatus === 'refund_pending' ? 'selected' : '' }}>⏳ Menunggu Refund</option>
                        <option value="refunded" {{ $selectedDepositStatus === 'refunded' ? 'selected' : '' }}>✅ Sudah Dikembalikan (Refunded)</option>
                        <option value="deducted" {{ $selectedDepositStatus === 'deducted' ? 'selected' : '' }}>✂️ Dipotong Denda</option>
                    </select>
                </form>
                <span class="text-slate-400 text-xs">Total: <strong class="text-slate-700">{{ $depositTransactions->total() }}</strong> akun uang jaminan</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider">
                            <th class="py-4 px-5">Order ID & Tanggal</th>
                            <th class="py-4 px-5">Klien & Perusahaan</th>
                            <th class="py-4 px-5">Layanan & Cabang</th>
                            <th class="py-4 px-5 text-right">Nominal Jaminan</th>
                            <th class="py-4 px-5 text-center">Status Jaminan</th>
                            <th class="py-4 px-5">Catatan / Ref Mutasi</th>
                            <th class="py-4 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($depositTransactions as $trx)
                        <tr class="hover:bg-indigo-50/30 transition">
                            <td class="py-4 px-5">
                                <span class="font-bold text-slate-900 text-xs">{{ $trx->order_id }}</span>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $trx->booking_date ? $trx->booking_date->format('d M Y') : ($trx->created_at ? $trx->created_at->format('d M Y') : '-') }}
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <div class="font-bold text-slate-800">{{ $trx->company_name ?: ($trx->nama_lengkap ?: 'Guest') }}</div>
                                <div class="text-[11px] text-slate-500 font-normal mt-0.5">
                                    {{ $trx->nama_lengkap ?: '-' }} • <span class="text-slate-400">{{ $trx->phone ?: '-' }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[10px] font-bold 
                                    {{ $trx->room_type === 'Virtual Office' ? 'bg-amber-100 text-amber-800' : 'bg-orange-100 text-orange-800' }}">
                                    {{ $trx->room_type ?: ($trx->room->roomType->name ?? 'Layanan') }}
                                </span>
                                <div class="text-[11px] text-slate-500 mt-1 font-semibold">
                                    🏢 {{ $trx->location->name ?? '-' }}
                                </div>
                            </td>
                            <td class="py-4 px-5 text-right">
                                <span class="font-black text-indigo-900 text-sm">Rp {{ number_format($trx->deposit, 0, ',', '.') }}</span>
                            </td>
                            <td class="py-4 px-5 text-center">
                                @php
                                    $dStatus = $trx->deposit_status ?: 'holding';
                                    $badgeMap = [
                                        'holding' => ['label' => '🔒 Ditahan (Aktif)', 'class' => 'bg-indigo-100 text-indigo-800 border-indigo-200'],
                                        'refund_pending' => ['label' => '⏳ Menunggu Refund', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                                        'refunded' => ['label' => '✅ Sudah Dikembalikan', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
                                        'deducted' => ['label' => '✂️ Dipotong Denda', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'],
                                    ];
                                    $currBadge = $badgeMap[$dStatus] ?? $badgeMap['holding'];
                                @endphp
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold border {{ $currBadge['class'] }}">
                                    {{ $currBadge['label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-5 max-w-[220px] truncate text-[11px] text-slate-600">
                                {{ $trx->deposit_notes ?: '-' }}
                            </td>
                            <td class="py-4 px-5 text-center">
                                <button @click="openDepositModal({{ json_encode([
                                    'id' => $trx->id,
                                    'order_id' => $trx->order_id,
                                    'client_name' => $trx->nama_lengkap ?? '-',
                                    'company_name' => $trx->company_name ?? '-',
                                    'product_name' => $trx->room_type ?? 'Layanan',
                                    'location_name' => $trx->location->name ?? '-',
                                    'deposit' => (float)$trx->deposit,
                                    'deposit_status' => $trx->deposit_status ?: 'holding',
                                    'deposit_notes' => $trx->deposit_notes ?? '',
                                ]) }})" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold transition shadow-sm">
                                    <span>Kelola</span>
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-slate-400 font-medium">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <span class="text-3xl">🛡️</span>
                                    <span>Tidak ada data uang jaminan yang sesuai dengan filter.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Table Pagination --}}
            <div class="px-6 py-4 bg-slate-50/60 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
                <div class="flex items-center gap-3">
                    <span>Menampilkan <strong class="text-slate-900">{{ $depositTransactions->firstItem() ?? 0 }}</strong> s/d <strong class="text-slate-900">{{ $depositTransactions->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-900">{{ $depositTransactions->total() }}</strong> data</span>
                    <div class="flex items-center gap-1.5 pl-3 border-l border-slate-300">
                        <span class="text-slate-400">Tampilkan:</span>
                        <select onchange="window.location.href = this.value" class="bg-white border border-slate-300 rounded-xl px-2 py-1 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-orange-500 cursor-pointer">
                            @foreach([5, 10, 20, 50] as $size)
                                <option value="{{ request()->fullUrlWithQuery(['per_page' => $size, 'deposit_page' => 1]) }}" {{ $perPage == $size ? 'selected' : '' }}>{{ $size }} / hal</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    @if($depositTransactions->hasPages())
                        {{ $depositTransactions->links() }}
                    @else
                        <span class="inline-flex items-center px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-400 text-xs font-medium">Halaman 1 dari 1</span>
                    @endif
                </div>
            </div>
        @endif

        {{-- TAB 3: REKAPITULASI GLOBAL CABANG (MULTI-BRANCH MATRIX - FINANCE & SUPERADMIN ONLY) --}}
        @if($activeTab === 'recap' && $isFinanceOrSuper)
            <div class="p-6 sm:p-7 space-y-6">
                
                {{-- Executive KPI Banner: Top & Lowest Performing Branches (2 Cards Only) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- 1. Cabang Performa Tertinggi --}}
                    <div class="bg-gradient-to-br from-emerald-50/80 to-teal-50/50 rounded-2xl p-5 border border-emerald-200/80 space-y-2 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-900 uppercase tracking-wider">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                🏆 Cabang Performa Tertinggi
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-200 text-emerald-900 border border-emerald-300/60">
                                {{ $globalRecapSummary['top_branch_percent'] }}% Kontribusi
                            </span>
                        </div>
                        <h4 class="text-xl sm:text-2xl font-black text-emerald-950 truncate">
                            {{ $globalRecapSummary['top_branch'] ?: 'Belum Ada Data' }}
                        </h4>
                        <div class="pt-2 border-t border-emerald-200/60 flex items-center justify-between text-xs text-emerald-800">
                            <span>Omset Periode Ini:</span>
                            <span class="font-bold text-emerald-950 text-sm">Rp {{ number_format($globalRecapSummary['top_branch_omset'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- 2. Cabang Performa Terendah --}}
                    <div class="bg-gradient-to-br from-amber-50/80 to-orange-50/50 rounded-2xl p-5 border border-amber-200/80 space-y-2 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-900 uppercase tracking-wider">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                ⚠️ Cabang Performa Terendah
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-200 text-amber-900 border border-amber-300/60">
                                {{ $globalRecapSummary['lowest_branch_percent'] }}% Kontribusi
                            </span>
                        </div>
                        <h4 class="text-xl sm:text-2xl font-black text-amber-950 truncate">
                            {{ $globalRecapSummary['lowest_branch'] ?: 'Belum Ada Data' }}
                        </h4>
                        <div class="pt-2 border-t border-amber-200/60 flex items-center justify-between text-xs text-amber-800">
                            <span>Omset Periode Ini:</span>
                            <span class="font-bold text-amber-950 text-sm">Rp {{ number_format($globalRecapSummary['lowest_branch_omset'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Clean Matrix Comparison Table --}}
                <div class="border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm">
                    <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-base">🏢</span>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Matriks Komparasi Pendapatan Antar-Cabang</h4>
                        </div>
                        <span class="text-xs text-slate-400 font-medium">Periode: {{ $periodLabel }}</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-100/70 text-slate-700 font-bold uppercase tracking-wider">
                                    <th class="py-3.5 px-4">Nama Cabang & Kota</th>
                                    <th class="py-3.5 px-4 text-right">Virtual Office</th>
                                    <th class="py-3.5 px-4 text-right">Private Office</th>
                                    <th class="py-3.5 px-4 text-right">Meeting Room</th>
                                    <th class="py-3.5 px-4 text-right">Event Space</th>
                                    <th class="py-3.5 px-4 text-right">Coworking & Sharing</th>
                                    <th class="py-3.5 px-4 text-right text-indigo-900 bg-indigo-50/50">Deposit Holding</th>
                                    <th class="py-3.5 px-4 text-right font-black text-slate-900 bg-orange-50/50">Total Omset Cabang</th>
                                    <th class="py-3.5 px-4 text-center">Kontribusi %</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @forelse($branchRecap as $recap)
                                <tr class="hover:bg-slate-50 transition {{ $recap['name'] === $globalRecapSummary['top_branch'] && $recap['total_omset'] > 0 ? 'bg-emerald-50/20' : '' }}">
                                    <td class="py-3.5 px-4">
                                        <span class="font-bold text-slate-900 text-sm">{{ $recap['name'] }}</span>
                                        @if(!empty($recap['city']))
                                            <div class="text-[11px] text-slate-400">{{ $recap['city'] }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-slate-700">
                                        Rp {{ number_format($recap['vo_revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-slate-700">
                                        Rp {{ number_format($recap['po_revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-slate-700">
                                        Rp {{ number_format($recap['mr_revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-slate-700">
                                        Rp {{ number_format($recap['es_revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-slate-700">
                                        Rp {{ number_format($recap['cw_sr_revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-bold text-indigo-900 bg-indigo-50/30">
                                        Rp {{ number_format($recap['deposit_holding'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-black text-slate-900 text-sm bg-orange-50/30">
                                        Rp {{ number_format($recap['total_omset'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $recap['contribution_percent'] > 30 ? 'bg-orange-100 text-orange-800' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $recap['contribution_percent'] }}%
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-8 text-slate-400">
                                        Tidak ada cabang terdaftar.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-slate-300 bg-slate-900 text-white font-black text-xs">
                                    <td class="py-4 px-4 uppercase tracking-wider text-orange-400 font-bold">
                                        GRAND TOTAL
                                    </td>
                                    <td class="py-4 px-4 text-right">Rp {{ number_format($globalRecapSummary['total_vo'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-right">Rp {{ number_format($globalRecapSummary['total_po'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-right">Rp {{ number_format($globalRecapSummary['total_mr'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-right">Rp {{ number_format($globalRecapSummary['total_es'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-right">Rp {{ number_format($globalRecapSummary['total_cw_sr'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-right text-indigo-300">Rp {{ number_format($globalRecapSummary['total_deposit_holding'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-right text-orange-400 text-sm">Rp {{ number_format($globalRecapSummary['total_omset'], 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 text-center">100.0%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

            </div>
        @endif

    </div>

    {{-- 4. MODAL POPUP COMPONENT: KELOLA STATUS UANG JAMINAN --}}
    @include('layouts.admin.components.modal-deposit-manage')

</div>

<script>
function financialMonitoringManager() {
    return {
        showDepositModal: false,
        activeDeposit: {},

        init() {
            // Initializer
        },

        openDepositModal(data) {
            this.activeDeposit = Object.assign({}, data);
            this.showDepositModal = true;
        }
    };
}
</script>
@endsection

