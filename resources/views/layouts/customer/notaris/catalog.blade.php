@extends('layouts.app')

@section('content')
<div class="flex min-h-screen bg-slate-50/70 text-slate-800">
    
    <!-- Sidebar Component -->
    @include('layouts.components.sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 ml-0 md:ml-60 lg:ml-64 xl:ml-64 p-4 md:p-6 lg:p-8 mb-16">
        
        {{-- TOP BAR / BREADCRUMB & ACTION BUTTONS HUB --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-1">
                    <a href="{{ route('dashboard.home') }}" class="hover:text-orange-600 transition">Beranda</a>
                    <span>/</span>
                    <span class="text-orange-600 font-semibold">Layanan Legalitas & Notaris</span>
                </div>
                <h1 class="text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 font-heading">
                    Katalog Legalitas & Perizinan Usaha
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Pendirian PT/CV, Notaris Resmi, Sertifikasi Halal BPJPH, PIRT, BPOM & NIB OSS Resmi
                </p>
            </div>

            {{-- ACTION BUTTONS GROUP: LEGALITAS SAYA, REKANAN NOTARIS, & LINK KE PAGE MITRA --}}
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                @auth
                    {{-- Button: Layanan Legalitas Saya --}}
                    <a href="{{ route('notaris.customer.my_services') }}"
                       class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-white border border-orange-200 text-orange-600 hover:bg-orange-50 font-bold text-xs transition shadow-sm hover:shadow active:scale-95">
                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span>Layanan Legalitas Saya</span>
                    </a>
                @endauth

                {{-- Button: Daftar Rekanan Notaris --}}
                <a href="{{ route('notaris.register') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 hover:border-orange-300 hover:text-orange-600 hover:bg-slate-50 font-bold text-xs transition shadow-sm hover:shadow active:scale-95">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Daftar Rekanan Notaris</span>
                </a>

                {{-- Button Penghubung: Menuju Halaman Program Mitra --}}
                <a href="{{ route('dashboard.mitra') }}"
                   @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest
                   class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-xs transition shadow-sm hover:shadow-md shadow-orange-500/20 active:scale-95 group">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Program Kemitraan (Mitra)</span>
                    <svg class="w-3.5 h-3.5 text-white/80 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        {{-- HERO HIGHLIGHT BANNER (Urban Gradient Orange) --}}
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white p-6 sm:p-8 lg:p-10 mb-8 shadow-xl shadow-orange-500/10">
            <div class="relative z-10 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-white border border-white/30 backdrop-blur-sm">
                        <svg class="w-3.5 h-3.5 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        Jaringan Rekanan Notaris & Konsultan Resmi Se-Indonesia
                    </span>
                    <a href="{{ route('dashboard.mitra') }}"
                   @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-black/15 hover:bg-black/25 text-white transition backdrop-blur-sm border border-white/10 group">
                        <span>🏢 Punya Properti Kosong? Info Kemitraan</span>
                        <svg class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                <h2 class="text-xl sm:text-2xl lg:text-3xl font-extrabold font-heading text-white tracking-tight leading-tight">
                    Legalitas Bisnis Lebih Cepat, Tuntas, dan 100% Sah di Hadapan Hukum
                </h2>
                <p class="text-xs sm:text-sm text-orange-50 mt-2 leading-relaxed max-w-2xl">
                    Dikerjakan langsung oleh pejabat notaris rekanan tersumpah dan konsultan perizinan terverifikasi. Pembayaran resmi terjamin aman via Midtrans Snap.
                </p>

                {{-- Action buttons inside banner --}}
                <div class="flex flex-wrap items-center gap-2.5 mt-5 pt-4 border-t border-white/15">
                    <a href="{{ route('notaris.register') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-orange-600 hover:bg-orange-50 font-bold text-xs shadow-md transition transform hover:scale-105 active:scale-95">
                        <svg class="w-3.5 h-3.5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>Pendaftaran Rekanan Notaris</span>
                    </a>
                    <a href="{{ route('dashboard.mitra') }}"
                   @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-black/20 hover:bg-black/30 border border-white/15 text-white font-medium text-xs transition group">
                        <svg class="w-3.5 h-3.5 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Halaman Program Mitra</span>
                        <svg class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
            {{-- Decorative circles --}}
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            {{-- Decorative circles --}}
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute right-1/4 -top-10 w-40 h-40 bg-amber-400/20 rounded-full blur-xl pointer-events-none"></div>
        </div>

        {{-- SHADCN UI TOOLBAR: SEARCH INPUT, SELECT DROPDOWN, & ACTION BUTTONS --}}
        <div class="mb-8">
            <style>
                [x-cloak] { display: none !important; }
                .catalog-toolbar-form {
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                    width: 100%;
                }
                @media (min-width: 768px) {
                    .catalog-toolbar-form {
                        flex-direction: row;
                        align-items: center;
                    }
                }
                .catalog-search-col {
                    flex: 1 1 auto;
                    min-width: 0;
                    width: 100%;
                }
                .catalog-select-col {
                    width: 100%;
                    flex-shrink: 0;
                }
                @media (min-width: 768px) {
                    .catalog-select-col {
                        width: 280px;
                    }
                }
                .catalog-btn-col {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    flex-shrink: 0;
                }
            </style>
            <form id="catalogFilterForm" method="GET" action="{{ route('notaris.catalog') }}" class="catalog-toolbar-form">
                <input type="hidden" name="category" id="selectedCategoryInput" value="{{ $selectedCategory }}">

                {{-- 1. SHADCN INPUT: Search Box with Lucide Search Icon --}}
                <div class="catalog-search-col relative">
                    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 flex items-center pointer-events-none text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" 
                           name="search" 
                           value="{{ $search ?? '' }}" 
                           placeholder="Cari layanan legalitas, PT, CV, Halal, BPOM, NIB OSS..." 
                           class="flex h-10 w-full rounded-md border border-slate-200 bg-white pl-10 pr-4 py-2 text-sm text-slate-900 shadow-sm ring-offset-white placeholder:text-slate-400 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-all">
                </div>

                {{-- 2. SHADCN SELECT: Custom Radix/Shadcn Popover via Alpine --}}
                <div x-data="{ 
                        open: false, 
                        value: '{{ $selectedCategory }}',
                        label: '{{ $categoryOptions[$selectedCategory]['label'] ?? 'Semua Kategori Layanan' }}' 
                     }" 
                     class="catalog-select-col relative" 
                     @click.outside="open = false" 
                     @keydown.escape.window="open = false">
                    
                    {{-- SelectTrigger (Shadcn UI button trigger) --}}
                    <button type="button" 
                            @click="open = !open" 
                            class="flex h-10 w-full items-center justify-between rounded-md border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm ring-offset-white placeholder:text-slate-500 hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors text-left">
                        <span class="truncate pr-2 font-normal text-slate-800" x-text="label"></span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400 opacity-60 transition-transform duration-200" :class="open ? 'rotate-180 opacity-100 text-orange-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    {{-- SelectContent (Shadcn UI floating dropdown card) --}}
                    <div x-show="open" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-100" 
                         x-transition:enter-start="opacity-0 scale-95" 
                         x-transition:enter-end="opacity-100 scale-100" 
                         x-transition:leave="transition ease-in duration-75" 
                         x-transition:leave-start="opacity-100 scale-100" 
                         x-transition:leave-end="opacity-0 scale-95" 
                         class="absolute left-0 right-0 top-full z-50 mt-1 max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white p-1 text-slate-950 shadow-md ring-1 ring-black/5 focus:outline-none">
                        
                        <div class="px-2 py-1.5 text-xs font-semibold text-slate-400">Pilih Kategori Layanan</div>

                        @foreach($categoryOptions as $catKey => $catInfo)
                            <div @click="
                                    value = '{{ $catKey }}'; 
                                    label = '{{ $catInfo['label'] }}'; 
                                    open = false; 
                                    document.getElementById('selectedCategoryInput').value = '{{ $catKey }}';
                                    document.getElementById('catalogFilterForm').submit();
                                 "
                                 class="relative flex w-full cursor-pointer select-none items-center rounded-sm py-1.5 pl-8 pr-2 text-sm outline-none transition-colors hover:bg-slate-100 hover:text-slate-900"
                                 :class="value === '{{ $catKey }}' ? 'bg-slate-100 font-medium text-slate-900' : 'text-slate-700'">
                                
                                {{-- Shadcn Checkmark Indicator --}}
                                <span class="absolute left-2.5 flex h-3.5 w-3.5 items-center justify-center text-orange-600"
                                      x-show="value === '{{ $catKey }}'">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4 12 5 5L20 7"/>
                                    </svg>
                                </span>

                                <span class="truncate">{{ $catInfo['label'] }}</span>
                                <span class="ml-auto text-xs text-slate-400 pl-2">({{ $catInfo['count'] }})</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 3. SHADCN BUTTONS: Cari & Reset --}}
                <div class="catalog-btn-col">
                    <button type="submit" 
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-md bg-orange-500 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-orange-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2 transition-colors active:scale-[0.98]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Cari</span>
                    </button>

                    @if(!empty($search) || ($selectedCategory && $selectedCategory !== 'all'))
                        <a href="{{ route('notaris.catalog') }}" 
                           class="inline-flex h-10 items-center justify-center gap-1.5 rounded-md border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 shadow-sm hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 transition-colors"
                           title="Reset filter & pencarian">
                            <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>

            </form>

            {{-- ACTIVE FILTERS PILL DISPLAY (Shadcn Badge Style) --}}
            @if(!empty($search) || ($selectedCategory && $selectedCategory !== 'all'))
                <div class="flex items-center gap-2 mt-3 flex-wrap text-xs">
                    <span class="text-slate-500 font-medium">Filter aktif:</span>
                    @if($selectedCategory && $selectedCategory !== 'all')
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-orange-50 border border-orange-200/80 px-2.5 py-1 text-xs font-medium text-orange-800">
                            <span>Kategori: {{ $categoryOptions[$selectedCategory]['label'] ?? $selectedCategory }}</span>
                            <a href="{{ route('notaris.catalog', array_merge(request()->except('category'), ['page' => 1])) }}" class="text-orange-500 hover:text-orange-800 transition" title="Hapus filter kategori">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        </span>
                    @endif
                    @if(!empty($search))
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-800">
                            <span>Kata kunci: "{{ $search }}"</span>
                            <a href="{{ route('notaris.catalog', array_merge(request()->except('search'), ['page' => 1])) }}" class="text-slate-500 hover:text-slate-800 transition" title="Hapus kata kunci pencarian">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        </span>
                    @endif
                    <a href="{{ route('notaris.catalog') }}" class="text-xs text-orange-600 hover:text-orange-700 font-semibold hover:underline ml-1 transition">
                        Reset semua filter
                    </a>
                </div>
            @endif
        </div>

        {{-- SERVICES GRID & EMPTY STATE --}}
        @if($services->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border-2 border-slate-200 shadow-sm max-w-lg mx-auto">
                <div class="w-16 h-16 rounded-2xl bg-orange-50 text-orange-500 mx-auto flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-800 font-heading">Tidak Ada Layanan Ditemukan</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto leading-relaxed">
                    Tidak ditemukan layanan untuk filter kategori atau kata kunci yang Anda pilih.
                </p>
                <div class="mt-6">
                    <a href="{{ route('notaris.catalog') }}" class="px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-md transition inline-block">
                        Reset Filter & Tampilkan Semua
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                @foreach($services as $item)
                    <div class="bg-white rounded-2xl border-2 border-slate-200/90 shadow-sm hover:shadow-md hover:border-orange-300 transition flex flex-col justify-between overflow-hidden group">
                        
                        <div class="p-5 sm:p-6 space-y-4">
                            {{-- Badge & SLA --}}
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-orange-50 text-orange-600 border border-orange-200">
                                    {{ ucfirst(str_replace('_', ' ', $item->category)) }}
                                </span>
                                @if($item->estimated_days)
                                    <span class="text-[11px] text-slate-400 font-medium flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Est. {{ $item->estimated_days }} Hari
                                    </span>
                                @endif
                            </div>

                            {{-- Service Title & Description --}}
                            <div>
                                <h3 class="text-base font-bold text-slate-900 group-hover:text-orange-600 transition font-heading">
                                    {{ $item->name }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                                    {{ $item->description }}
                                </p>
                            </div>

                            {{-- Required Documents Preview --}}
                            @if(!empty($item->required_docs))
                                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Syarat Berkas Utama:</p>
                                    <ul class="text-[11px] text-slate-600 list-disc list-inside space-y-0.5">
                                        @foreach(array_slice($item->required_docs, 0, 3) as $doc)
                                            <li class="truncate">{{ $doc }}</li>
                                        @endforeach
                                        @if(count($item->required_docs) > 3)
                                            <li class="text-orange-600 font-medium text-[10px] list-none">
                                                + {{ count($item->required_docs) - 3 }} berkas pendukung lainnya
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            @endif
                        </div>

                        {{-- Footer: Price & CTA --}}
                        <div class="p-5 sm:p-6 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-medium uppercase text-slate-400">Total Biaya:</span>
                                <div class="font-mono text-base sm:text-lg font-bold text-slate-900">
                                    Rp {{ number_format($item->base_price, 0, ',', '.') }}
                                </div>
                                @if($item->passthrough_fee > 0)
                                    <span class="text-[10px] text-amber-700 block">
                                        Termasuk PNBP/Resmi Rp {{ number_format($item->passthrough_fee, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>

                            <a href="{{ route('notaris.order_form', $item->id) }}"
                               @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest
                               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white hover:text-white text-xs font-bold transition shadow-md shadow-orange-500/20 active:scale-95">
                                <span>Pesan Layanan</span>
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>

                    </div>
                @endforeach
            </div>

            {{-- BACKEND PAGINATION --}}
            <div class="mt-8 pt-4 border-t border-slate-200">
                {{ $services->links() }}
            </div>
        @endif

        {{-- Rekanan Notaris Banner Callout --}}
        <div class="mt-10 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Anda Pejabat Notaris atau Konsultan Legalitas?</h4>
                    <p class="text-xs text-slate-500 mt-0.5">Gabung menjadi rekanan notaris terverifikasi kami untuk melayani ribuan pelaku usaha.</p>
                </div>
            </div>
            <a href="{{ route('notaris.register') }}"
               class="shrink-0 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition shadow-sm active:scale-95">
                <span>Daftar Rekanan Notaris</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>

    </div>

</div>
@endsection
