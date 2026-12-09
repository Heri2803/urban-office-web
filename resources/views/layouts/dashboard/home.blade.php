@extends('layouts.app')

@section('content')
    <div class="flex min-h-screen bg-gray-50">
        <!-- Sidebar Component -->
        @include('layouts.components.sidebar')

        <!-- Main Content -->
        <div class="flex-1 min-w-0 max-w-full overflow-x-hidden ml-0 md:ml-60 lg:ml-64 xl:ml-64 p-4 md:p-6 mb-8" style="min-width: 0; max-width: 100%; overflow-x: hidden;">
            <!-- User Status -->
            @include('layouts.components.userstatus', ['name' => 'Georgius Mario', 'status' => 'Virtual Office'])

            @if(auth()->check() && auth()->user()->role === 'customer' && !auth()->user()->hasVerifiedEmail())
                <div class="mx-2 sm:mx-4 md:mx-6 lg:mx-8 mt-4 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs sm:text-sm text-amber-800">
                        <strong class="font-semibold">Verifikasi Email Anda:</strong>
                        Silakan klik tautan verifikasi yang dikirim dari <strong>info@urbanoffice.id</strong> ke <strong>{{ auth()->user()->email }}</strong> agar seluruh invoice dan kontrak manual Anda otomatis tersinkronisasi.
                        @if (session('status') === 'verification-link-sent')
                            <span class="block mt-1 text-emerald-700 font-semibold">Tautan verifikasi baru berhasil dikirim ke email Anda!</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('verification.send') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg transition">
                            Kirim Ulang Email
                        </button>
                    </form>
                </div>
            @endif
            <!-- Hero Section -->
            @php
                $defaultHeroTemplates = [
                    ['src' => asset('assets/banner.jpg'), 'alt' => 'Urban Office'],
                    ['src' => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80', 'alt' => 'Urban Office'],
                    ['src' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=1926&q=80', 'alt' => 'Urban Office'],
                ];
                $dynamicHeroSlides = (isset($heroBanners) && $heroBanners->count() > 0)
                    ? $heroBanners->map(fn ($b) => [
                        'src' => $b->image_url ?: asset('assets/banner.jpg'),
                        'alt' => $b->name,
                    ])->all()
                    : [];
                $heroSlides = count($dynamicHeroSlides) >= 3
                    ? $dynamicHeroSlides
                    : array_merge($dynamicHeroSlides, array_slice($defaultHeroTemplates, 0, 3 - count($dynamicHeroSlides)));
            @endphp
            <div id="hero-section"
                class="relative rounded-lg mx-2 sm:mx-4 md:mx-6 lg:mx-8 mt-6 overflow-hidden transition-all duration-800 ease-out opacity-0 translate-y-6">
                <!-- Background Slider Wrapper -->
                <div class="absolute inset-0">
                    @foreach($heroSlides as $idx => $slide)
                        <div class="absolute inset-0 bg-cover bg-center hero-slide {{ $idx === 0 ? 'opacity-100' : 'opacity-0' }} transition-opacity duration-1000"
                             style="background-image: url('{{ $slide['src'] }}')"
                             aria-label="{{ $slide['alt'] }}"></div>
                    @endforeach
                </div>
                <!-- Proporsi 2.22:1 (1600x720 px) menjaga margins original agar tidak kepotong atas-bawah maupun melebar penuh -->
                <div class="relative w-full" style="padding-bottom: 45%;"></div>
            </div>

            <!-- Services Grid -->
            <div id="services-grid" class="w-full py-8 transition-all duration-800 ease-out">
                <!-- Slider Container -->
                <div class="relative w-full max-w-7xl mx-auto px-0 md:px-4 lg:px-8">
                    <!-- Services Slider -->
                    <div id="slider" class="overflow-x-auto snap-x scroll-smooth hide-scrollbar touch-pan-x px-4 md:px-0">
                        <div class="inline-flex gap-2.5 sm:gap-3 md:gap-3.5 lg:gap-4 lg:justify-center min-w-full lg:w-full">
                            <!-- Booking -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.booking') }}" class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Booking
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Call -->
                            <div class="snap-start">
                                <div onclick="openComingSoonModal()" class="block group cursor-pointer">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Call
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Mails -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.mails') }}" @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="relative text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            @if(isset($unreadTransactions) && $unreadTransactions > 0)
                                                <span class="absolute -top-1.5 -right-2.5 z-10 bg-red-600 text-white text-[10px] font-bold min-w-[16px] h-4 px-1 rounded-full flex items-center justify-center border-2 border-white shadow-sm">
                                                    {{ $unreadTransactions > 99 ? '99+' : $unreadTransactions }}
                                                </span>
                                            @endif
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Mails
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Invoice -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.invoice') }}" @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="relative text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            @if(isset($unreadTransactions) && $unreadTransactions > 0)
                                                <span class="absolute -top-1.5 -right-2.5 z-10 bg-red-600 text-white text-[10px] font-bold min-w-[16px] h-4 px-1 rounded-full flex items-center justify-center border-2 border-white shadow-sm">
                                                    {{ $unreadTransactions > 99 ? '99+' : $unreadTransactions }}
                                                </span>
                                            @endif
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Invoice
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Kontrak & Addendum -->
                            <div class="snap-start">
                                <a href="{{ route('customer.contracts.index') }}" @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Kontrak
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Riwayat Pemesanan -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.history') }}" @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Riwayat
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Deals & Voucher -->
                            <div class="snap-start">
                                <a href="{{ route('deals') }}" class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Voucher
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Reward -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.reward') }}" @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Reward
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Legalitas (Katalog Layanan Legalitas & Notaris) -->
                            <div class="snap-start">
                                <a href="{{ route('notaris.catalog') }}" class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Legalitas
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Mitra Properti (Kemitraan Ruang & Kantor) -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.mitra') }}" @guest onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: this.getAttribute('href') } }))" @endguest class="block group">
                                    <div class="service-card-container flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Mitra
                                        </span>
                                    </div>
                                </a>
                            </div>

                            <!-- Urban Cafe (Pesan Kopi & F&B - Guest Friendly) -->
                            <div class="snap-start">
                                <a href="{{ route('dashboard.cafe', (!empty($activeCafeVouchers) && $activeCafeVouchers->isNotEmpty() && !empty($cafePoolSummary['location_id'])) ? ['location_id' => $cafePoolSummary['location_id'], 'voucher_id' => $activeCafeVouchers->first()['id']] : []) }}" class="block group">
                                    <div class="service-card-container relative flex flex-col items-center justify-center p-1.5 rounded-2xl hover:bg-orange-50/80 transition-all duration-200 cursor-pointer">
                                        @if(!empty($activeCafeVouchers) && $activeCafeVouchers->isNotEmpty())
                                            <span class="absolute top-0.5 right-0.5 px-1.5 py-0.5 rounded-full bg-emerald-500 text-white text-xs font-extrabold leading-none shadow-xs">
                                                Free!
                                            </span>
                                        @endif
                                        <div class="text-orange-500 group-hover:text-orange-600 group-hover:scale-110 transition-transform duration-200 flex items-center justify-center">
                                            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zm4-6v3m4-3v3m4-3v3" />
                                            </svg>
                                        </div>
                                        <span class="font-semibold text-xs sm:text-[13px] text-slate-700 group-hover:text-orange-600 text-center leading-tight mt-1.5 transition-colors">
                                            Cafe
                                        </span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Dots -->
                    <div id="dots" class="flex justify-center gap-2 mt-4 lg:hidden">
                        <button class="dot w-2 h-2 rounded-full bg-gray-400 transition-all duration-300" data-index="0"></button>
                        <button class="dot w-2 h-2 rounded-full bg-gray-400 transition-all duration-300" data-index="1"></button>
                    </div>
                </div>
            </div>

            @php
                $hasOwnedCafeVouchers = !empty($activeCafeVouchers) && $activeCafeVouchers->isNotEmpty();
                $hasPublicCafeRules = !empty($publicCafeVoucherRules) && $publicCafeVoucherRules->isNotEmpty();
            @endphp
            @if($hasOwnedCafeVouchers || $hasPublicCafeRules)
                @php
                    $homeGroupedVouchers = $hasOwnedCafeVouchers
                        ? $activeCafeVouchers
                            ->groupBy(fn ($item) => ($item['source_label'] ?? 'Voucher') . '|' . ($item['voucher_type'] ?? '') . '|' . ($item['quota_unit'] ?? 'cup'))
                            ->map(function ($group) {
                                $first = $group->first();
                                $count = $group->count();
                                $totalUserAvailable = (int) $group->sum('user_available');
                                $poolRemaining = $first['pool_remaining'] ?? null;
                                $effectiveAvailable = $poolRemaining !== null
                                    ? min($totalUserAvailable, max(0, (int) $poolRemaining))
                                    : $totalUserAvailable;
                                $isCup = ($first['quota_unit'] ?? 'cup') === 'cup';
                                $availableLabel = $isCup
                                    ? $effectiveAvailable . ' Cup'
                                    : 'Rp ' . number_format($effectiveAvailable, 0, ',', '.');

                                return array_merge($first, [
                                    'stack_count' => $count,
                                    'user_available' => $totalUserAvailable,
                                    'available_now' => $effectiveAvailable,
                                    'available_label' => $availableLabel,
                                    'can_claim' => $effectiveAvailable > 0 && !empty($first['can_claim']),
                                ]);
                            })
                            ->values()
                        : collect();
                    $poolLocName = $cafePoolSummary['location_name'] ?? 'Urban Office - Merr';
                    $triggerLabels = [
                        'virtual_office' => 'Virtual Office',
                        'private_office' => 'Private Office',
                        'coworking' => 'Coworking',
                        'sharing_room' => 'Sharing Room',
                        'meeting_room' => 'Meeting Room',
                        'event_space' => 'Event Space',
                    ];
                @endphp
                <style>
                    .uo-voucher-rail {
                        scrollbar-width: none;
                        -ms-overflow-style: none;
                    }
                    .uo-voucher-rail::-webkit-scrollbar {
                        display: none;
                    }
                    .uo-ticket-card {
                        min-width: 292px;
                        max-width: 336px;
                        position: relative;
                        display: flex;
                        border-radius: 14px;
                        background: #ffffff;
                        border: 1px solid #fed7aa;
                        box-shadow: 0 2px 10px rgba(249, 115, 22, 0.08);
                        overflow: hidden;
                        transition: transform 0.2s ease, box-shadow 0.2s ease;
                    }
                    .uo-ticket-card:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 8px 20px rgba(249, 115, 22, 0.14);
                    }
                    .uo-ticket-card.is-full {
                        border-color: #e2e8f0;
                        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
                    }
                    .uo-ticket-stub {
                        width: 102px;
                        flex-shrink: 0;
                        position: relative;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                        padding: 12px 8px;
                        text-align: center;
                        color: #ffffff;
                        background: linear-gradient(145deg, #f97316 0%, #ea580c 100%);
                        border-right: 2px dashed rgba(255, 255, 255, 0.72);
                    }
                    .uo-ticket-card.is-full .uo-ticket-stub {
                        background: linear-gradient(145deg, #94a3b8 0%, #64748b 100%);
                    }
                    .uo-ticket-notch {
                        position: absolute;
                        right: -8px;
                        width: 14px;
                        height: 14px;
                        border-radius: 9999px;
                        background: #ffffff;
                        z-index: 2;
                    }
                    .uo-ticket-notch-top {
                        top: -7px;
                        box-shadow: inset 0 -1px 0 #fed7aa;
                    }
                    .uo-ticket-notch-bottom {
                        bottom: -7px;
                        box-shadow: inset 0 1px 0 #fed7aa;
                    }
                    .uo-ticket-card.is-full .uo-ticket-notch-top {
                        box-shadow: inset 0 -1px 0 #e2e8f0;
                    }
                    .uo-ticket-card.is-full .uo-ticket-notch-bottom {
                        box-shadow: inset 0 1px 0 #e2e8f0;
                    }
                </style>

                <div class="px-4 md:px-8 mt-6 min-w-0 max-w-full">
                    <div class="bg-white border border-orange-100 rounded-2xl p-4 sm:p-5 shadow-sm min-w-0 max-w-full overflow-hidden">
                        <!-- Header Shelf ala Shopee / Tokopedia -->
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-orange-500 text-white shadow-xs shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                                    </svg>
                                </span>
                                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                                    Voucher Minuman Spesial
                                </h2>
                                @if($hasOwnedCafeVouchers)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-700">
                                        {{ $activeCafeVouchers->count() }} Aktif
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-700">
                                        Benefit Tenant
                                    </span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                    Khusus {{ $poolLocName }}
                                </span>
                            </div>

                            @if($hasOwnedCafeVouchers)
                                <a href="{{ route('dashboard.my-vouchers') }}"
                                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-bold text-orange-600 hover:text-orange-700 transition">
                                    <span>Lihat Semua</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            @elseif(!auth()->check())
                                <button type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: '{{ route('dashboard.my-vouchers') }}' } }))"
                                        class="inline-flex items-center gap-1 text-xs sm:text-sm font-bold text-orange-600 hover:text-orange-700 transition cursor-pointer">
                                    <span>Login & Cek Voucher</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </button>
                            @else
                                <a href="{{ route('dashboard.booking') }}"
                                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-bold text-orange-600 hover:text-orange-700 transition">
                                    <span>Sewa Layanan</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            @endif
                        </div>

                        <!-- Horizontal Voucher Ticket Rail -->
                        <div class="relative w-full min-w-0">
                            <div id="home-voucher-rail" class="uo-voucher-rail w-full flex items-stretch gap-3.5 overflow-x-auto pb-1.5 snap-x snap-mandatory scroll-smooth">
                                @if($hasOwnedCafeVouchers)
                                    @foreach($homeGroupedVouchers as $v)
                                        @php
                                            $vCanClaim = !empty($v['can_claim']);
                                            $isCup = ($v['quota_unit'] ?? 'cup') === 'cup';
                                            $stackCount = (int) ($v['stack_count'] ?? 1);
                                            $displayValue = $vCanClaim ? $v['available_now'] : $v['user_available'];
                                            $amountShort = !$isCup
                                                ? ($displayValue >= 1000 ? 'Rp ' . rtrim(rtrim(number_format($displayValue / 1000, 1, ',', '.'), '0'), ',') . 'rb' : 'Rp ' . number_format($displayValue, 0, ',', '.'))
                                                : null;
                                            $isPoolCapped = ($v['user_available'] ?? 0) > ($v['available_now'] ?? 0) && ($v['available_now'] ?? 0) > 0;
                                        @endphp
                                        <div class="uo-ticket-card shrink-0 snap-start {{ $vCanClaim ? '' : 'is-full' }}">
                                            <!-- Ticket Left Stub -->
                                            <div class="uo-ticket-stub">
                                                <span class="uo-ticket-notch uo-ticket-notch-top"></span>
                                                <span class="uo-ticket-notch uo-ticket-notch-bottom"></span>

                                                <svg class="w-5 h-5 mb-1 opacity-95" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zm4-6v3m4-3v3m4-3v3"/>
                                                </svg>
                                                <span class="text-[10px] font-bold uppercase tracking-wider opacity-90 leading-none">
                                                    {{ $vCanClaim ? ($isCup ? 'GRATIS' : 'DISKON') : 'PENUH' }}
                                                </span>
                                                <span class="text-lg font-black leading-tight mt-0.5">
                                                    {{ $isCup ? $displayValue . ' Cup' : $amountShort }}
                                                </span>
                                                <span class="mt-1 px-1.5 py-0.5 rounded bg-white/20 text-[9px] font-bold uppercase tracking-wide">
                                                    Urban Cafe
                                                </span>
                                            </div>

                                            <!-- Ticket Right Body -->
                                            <div class="flex-1 p-3 flex flex-col justify-between min-w-0 bg-white">
                                                <div>
                                                    <div class="flex items-center justify-between gap-1.5">
                                                        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" title="{{ $v['source_label'] }}">
                                                            {{ $v['source_label'] }}
                                                        </h3>
                                                        @if($stackCount > 1)
                                                            <span class="shrink-0 px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-orange-500 text-white leading-none">
                                                                x{{ $stackCount }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-100">
                                                            {{ ($v['voucher_type'] ?? '') === 'monthly' ? 'Reset Bulanan' : 'Sekali Pakai' }}
                                                        </span>
                                                        <span class="text-[11px] text-slate-500">
                                                            {{ $stackCount > 1 ? 'Exp terdekat ' : 's/d ' }}{{ $v['valid_until'] }}
                                                        </span>
                                                    </div>

                                                    @if($isPoolCapped)
                                                        <p class="mt-1.5 text-[11px] font-semibold text-amber-700 leading-snug">
                                                            {{ $stackCount > 1 ? 'Total saldo' : 'Saldo' }} {{ $isCup ? $v['user_available'] . ' cup' : 'Rp ' . number_format($v['user_available'], 0, ',', '.') }} • Bisa klaim {{ $v['available_label'] }} bln ini
                                                        </p>
                                                    @elseif(!$vCanClaim)
                                                        <p class="mt-1.5 text-[11px] font-semibold text-rose-600 leading-snug">
                                                            Kuota bulan ini habis • Reset bulan depan
                                                        </p>
                                                    @else
                                                        <p class="mt-1.5 text-[11px] font-medium text-emerald-700 leading-snug">
                                                            Siap ditukar langsung di Cafe MERR
                                                        </p>
                                                    @endif
                                                </div>

                                                <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-slate-100">
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold {{ $vCanClaim ? 'text-emerald-700' : 'text-slate-400' }}">
                                                        <span class="w-1.5 h-1.5 rounded-full {{ $vCanClaim ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                        {{ $vCanClaim ? 'Tersedia' : 'Menunggu Reset' }}
                                                    </span>

                                                    @if($vCanClaim)
                                                        <a href="{{ route('dashboard.cafe', array_filter(['location_id' => $cafePoolSummary['location_id'] ?? null, 'voucher_id' => $v['id']])) }}"
                                                           class="px-3.5 py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-extrabold shadow-xs transition shrink-0">
                                                            Klaim
                                                        </a>
                                                    @else
                                                        <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 text-xs font-bold cursor-not-allowed shrink-0">
                                                            Penuh
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    @foreach($publicCafeVoucherRules as $rule)
                                        @php
                                            $isCupRule = ($rule->quota_unit ?? 'cup') === 'cup';
                                            $isMonthlyRule = ($rule->voucher_type ?? '') === 'monthly';
                                            $ruleQuota = $isMonthlyRule ? (int) ($rule->monthly_quota_value ?: $rule->quota_value) : (int) $rule->quota_value;
                                            $ruleAmountShort = !$isCupRule
                                                ? ($ruleQuota >= 1000 ? 'Rp ' . rtrim(rtrim(number_format($ruleQuota / 1000, 1, ',', '.'), '0'), ',') . 'rb' : 'Rp ' . number_format($ruleQuota, 0, ',', '.'))
                                                : null;
                                            $serviceLabel = $triggerLabels[$rule->room_type_trigger] ?? 'Tenant Aktif';
                                        @endphp
                                        <div class="uo-ticket-card shrink-0 snap-start">
                                            <!-- Ticket Left Stub (Preview Benefit) -->
                                            <div class="uo-ticket-stub">
                                                <span class="uo-ticket-notch uo-ticket-notch-top"></span>
                                                <span class="uo-ticket-notch uo-ticket-notch-bottom"></span>

                                                <svg class="w-5 h-5 mb-1 opacity-95" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zm4-6v3m4-3v3m4-3v3"/>
                                                </svg>
                                                <span class="text-[10px] font-bold uppercase tracking-wider opacity-90 leading-none">
                                                    {{ $isCupRule ? 'GRATIS' : 'DISKON' }}
                                                </span>
                                                <span class="text-lg font-black leading-tight mt-0.5">
                                                    {{ $isCupRule ? $ruleQuota . ' Cup' : $ruleAmountShort }}
                                                </span>
                                                <span class="mt-1 px-1.5 py-0.5 rounded bg-white/20 text-[9px] font-bold uppercase tracking-wide">
                                                    {{ $isMonthlyRule ? 'Per Bulan' : 'Urban Cafe' }}
                                                </span>
                                            </div>

                                            <!-- Ticket Right Body -->
                                            <div class="flex-1 p-3 flex flex-col justify-between min-w-0 bg-white">
                                                <div>
                                                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" title="{{ $rule->name }}">
                                                        {{ $rule->name }}
                                                    </h3>
                                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-100">
                                                            {{ $isMonthlyRule ? 'Reset Bulanan' : 'Sekali Pakai' }}
                                                        </span>
                                                        <span class="text-[11px] font-medium text-slate-500">
                                                            Khusus {{ $serviceLabel }}
                                                        </span>
                                                    </div>
                                                    <p class="mt-1.5 text-[11px] text-slate-600 leading-snug">
                                                        Otomatis aktif setelah sewa {{ $serviceLabel }} lunas.
                                                    </p>
                                                </div>

                                                <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-slate-100">
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-orange-600">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                                                        Benefit Member
                                                    </span>

                                                    @guest
                                                        <button type="button"
                                                                onclick="window.dispatchEvent(new CustomEvent('open-google-modal', { detail: { redirectTo: '{{ route('dashboard.my-vouchers') }}' } }))"
                                                                class="px-3 py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-extrabold shadow-xs transition shrink-0 cursor-pointer">
                                                            Login & Klaim
                                                        </button>
                                                    @else
                                                        <a href="{{ route('dashboard.booking') }}"
                                                           class="px-3 py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-extrabold shadow-xs transition shrink-0">
                                                            Sewa Sekarang
                                                        </a>
                                                    @endguest
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif


            <!-- Why Choose Urban Office Section -->
            <div id="why-choose-section" class="px-4 md:px-8 pt-8 pb-2">
              <h2 class="text-xl md:text-2xl lg:text-3xl font-bold text-gray-900 mb-4 md:mb-4">
                Kenapa Pilih Urban Office?
              </h2>

              <div class="relative flex items-center">
                <!-- Tombol Kiri -->
                <button id="why-prev-btn"
                  class="group absolute left-0 top-1/2 -translate-y-1/2 -translate-x-1/2 z-10 inline-flex items-center justify-center w-10 h-10 md:w-11 md:h-11 bg-orange-500 hover:bg-orange-600 hover:scale-110 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 ease-out">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 md:w-5 md:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>

                <!-- Area Slider -->
                <div id="why-slider" class="w-full transition-opacity duration-300"></div>

                <!-- Tombol Kanan -->
                <button id="why-next-btn"
                  class="group absolute right-0 top-1/2 -translate-y-1/2 translate-x-1/2 z-10 inline-flex items-center justify-center w-10 h-10 md:w-11 md:h-11 bg-orange-500 hover:bg-orange-600 hover:scale-110 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 ease-out">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 md:w-5 md:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                  </svg>
                </button>
              </div>


            <!-- YouTube Popup Modal -->
            <div id="youtube-popup"
                    class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4"
                    aria-hidden="true" style="display: none;">
                <div id="popup-content"
                    class="bg-white rounded-2xl shadow-2xl max-w-md w-full transform transition-all duration-200 scale-90 opacity-0">
                    <!-- Header -->
                    <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-6 rounded-t-2xl">
                    <div class="flex items-center justify-center mb-2">
                        <svg class="w-12 h-12 text-white" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                        </svg>
                    </div>

                    </div>

                    <!-- Body -->
                    <div class="p-6 space-y-4">
                    <p class="text-gray-600 text-center text-sm md:text-base leading-relaxed">
                        Ingin melihat lebih detail tentang ruangan ini? Tonton video tour lengkap kami di YouTube!
                    </p>

                    <!-- Buttons -->
                    <div class="flex flex-col sm:flex-row gap-3">
                        <button type="button" id="youtube-open-btn"
                                class="flex-1 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white font-semibold py-3 px-6 rounded-lg transition-all duration-200 transform hover:scale-105 shadow-lg flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M10 16.5l6-4.5-6-4.5v9zM12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/>
                        </svg>
                        Tonton di YouTube
                        </button>

                        <button type="button" id="youtube-close-btn"
                                class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 px-6 rounded-lg transition-all duration-200 transform hover:scale-105">
                        Tutup
                        </button>
                    </div>
                    </div>
                </div>
                </div>

                <h2 class="text-xl md:text-2xl lg:text-3xl font-bold text-gray-900 mb-4 md:mb-4 mt-4 md:mt-4">
                    Pilih Ruang Kerja Anda
                </h2>

                <!-- Room Type Buttons -->
                <div class="flex flex-wrap gap-2 sm:gap-3 lg:gap-4 mb-4 sm:mb-6">
                    <button class="filter-btn active px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 lg:py-3 rounded-lg text-xs sm:text-sm lg:text-base font-medium transition-all duration-300 hover:scale-105 transform bg-orange-500 text-white hover:bg-orange-600" data-filter="all">
                        All Rooms
                    </button>
                    <button class="filter-btn px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 lg:py-3 rounded-lg text-xs sm:text-sm lg:text-base font-medium transition-all duration-300 hover:scale-105 transform bg-gray-200 text-gray-700 hover:bg-orange-500 hover:text-white" data-filter="Virtual Office">
                        Virtual Office
                    </button>
                    <button class="filter-btn px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 lg:py-3 rounded-lg text-xs sm:text-sm lg:text-base font-medium transition-all duration-300 hover:scale-105 transform bg-gray-200 text-gray-700 hover:bg-orange-500 hover:text-white" data-filter="Meeting Room">
                        Meeting Room
                    </button>
                    <button class="filter-btn px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 lg:py-3 rounded-lg text-xs sm:text-sm lg:text-base font-medium transition-all duration-300 hover:scale-105 transform bg-gray-200 text-gray-700 hover:bg-orange-500 hover:text-white" data-filter="Event Space">
                        Event Space
                    </button>
                    <button class="filter-btn px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 lg:py-3 rounded-lg text-xs sm:text-sm lg:text-base font-medium transition-all duration-300 hover:scale-105 transform bg-gray-200 text-gray-700 hover:bg-orange-500 hover:text-white" data-filter="Private Office">
                        Private Office
                    </button>
                    <button class="filter-btn px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 lg:py-3 rounded-lg text-xs sm:text-sm lg:text-base font-medium transition-all duration-300 hover:scale-105 transform bg-gray-200 text-gray-700 hover:bg-orange-500 hover:text-white" data-filter="Coworking Space">
                        Coworking Space
                    </button>
                </div>


                <!-- Image Gallery Container -->
                <div class="gallery-container relative flex items-center">
                    <!-- Previous Button -->
                    <button id="gallery-prev-btn"
                        class="group absolute left-0 top-1/2 -translate-y-1/2 -translate-x-1/2 z-10 inline-flex items-center justify-center w-10 h-10 md:w-11 md:h-11 bg-orange-500 hover:bg-orange-600 hover:scale-110 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 ease-out">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 transition-transform duration-300 group-hover:-translate-x-0.5"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>

                    <!-- Hidden counters (biarkan tetap) -->
                                    <div class="hidden">
                                        <span id="gallery-current-slide">1</span>
                                        <span id="gallery-total-slides">1</span>
                                    </div>

                    <!-- Gallery Slides Viewport (overflow-hidden hanya membungkus track slider agar tombol tidak terpotong) -->
                    <div class="w-full overflow-hidden">
                        <div id="gallery-slider" class="flex transition-transform duration-300 ease-in-out"></div>
                    </div>

                    <!-- Next Button -->
                    <button id="gallery-next-btn"
                        class="group absolute right-0 top-1/2 -translate-y-1/2 translate-x-1/2 z-10 inline-flex items-center justify-center w-10 h-10 md:w-11 md:h-11 bg-orange-500 hover:bg-orange-600 hover:scale-110 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 ease-out">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 transition-transform duration-300 group-hover:translate-x-0.5"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Promo Section Banner -->
            @if(isset($sectionBanners) && $sectionBanners->count() > 0)
                <div class="w-full pt-2 md:pt-4 pb-2">
                    <div class="max-w-full mx-auto px-4">
                        <h2 class="text-xl md:text-2xl lg:text-3xl font-bold text-gray-900 mb-4 md:mb-6">
                            Promo Terbatas
                        </h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 lg:gap-4">
                            @foreach($sectionBanners as $banner)
                                <div class="w-full bg-white rounded-lg overflow-hidden shadow-sm hover:shadow-md group cursor-pointer transition-all duration-300 hover:scale-[1.02]">
                                    <div class="relative w-full overflow-hidden" style="padding-bottom: 56.25%;">
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->name }}" class="absolute inset-0 w-full h-full object-cover">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Latest Information -->
            <div class="w-full pt-2 md:pt-4 pb-8">
                <div class="max-w-full mx-auto px-4">

                    <!-- Title -->
                    <h2 class="text-xl md:text-2xl lg:text-3xl font-bold text-gray-900 mb-4 md:mb-6">
                        Informasi Terkait
                    </h2>
                </div>

                <!-- Info Slider Container with Buttons -->
                <div class="relative px-4">
                    <!-- Cards Container -->
                    <div class="info-container relative overflow-hidden">
                        <div id="info-slider" class="transition-opacity duration-500 ease-in-out">
                            <!-- Slides will be generated by JavaScript -->
                        </div>
                    </div>

                    <!-- Previous Button - Left Side (Outside Container) -->
                    <button id="info-prev-btn" class="group absolute left-0 top-1/2 -translate-y-1/2 -translate-x-1/2 z-10 inline-flex items-center justify-center w-10 h-10 md:w-11 md:h-11 bg-orange-500 hover:bg-orange-600 hover:scale-110 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 ease-out">
                        <svg class="w-5 h-5 md:w-6 md:h-6 transition-transform duration-300 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>

                    <!-- Next Button - Right Side (Outside Container) -->
                    <button id="info-next-btn" class="group absolute right-0 top-1/2 -translate-y-1/2 translate-x-1/2 z-10 inline-flex items-center justify-center w-10 h-10 md:w-11 md:h-11 bg-orange-500 hover:bg-orange-600 hover:scale-110 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 ease-out">
                        <svg class="w-5 h-5 md:w-6 md:h-6 transition-transform duration-300 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
    </div>

    <script>
        // Animation timers
        let isVisible = false;
        let heroVisible = false;
        let servicesVisible = false;
        let whyChooseVisible = false;
        let infoVisible = false;
        let showAll = false;
        let selectedRoomType = null;

        // Slider variables
        let currentSlide = 0;
        let totalSlides = 0;

        // Store original room cards data
        let originalRoomCards = [];

        let currentYouTubeURL = '';

        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                isVisible = true;
                const userStatus = document.getElementById('user-status');
                if (userStatus) {
                    userStatus.classList.remove('opacity-0', '-translate-y-4');
                    userStatus.classList.add('opacity-100', 'translate-y-0');
                }
            }, 100);

            setTimeout(() => {
                heroVisible = true;
                const heroSection = document.getElementById('hero-section');
                if (heroSection) {
                    heroSection.classList.remove('opacity-0', 'translate-y-6');
                    heroSection.classList.add('opacity-100', 'translate-y-0');
                }
            }, 300);

            setTimeout(() => {
                servicesVisible = true;
                const servicesGrid = document.getElementById('services-grid');
                if (servicesGrid) {
                    servicesGrid.classList.remove('opacity-0', 'translate-y-6');
                    servicesGrid.classList.add('opacity-100', 'translate-y-0');
                }
            }, 500);

            setTimeout(() => {
                whyChooseVisible = true;
                const whyChooseSection = document.getElementById('why-choose-section');
                if (whyChooseSection) {
                    whyChooseSection.classList.remove('opacity-0', 'translate-y-6');
                    whyChooseSection.classList.add('opacity-100', 'translate-y-0');
                }
            }, 700);

            setTimeout(() => {
                infoVisible = true;
                const infoSection = document.getElementById('info-section');
                if (infoSection) {
                    infoSection.classList.remove('opacity-0', 'translate-y-6');
                    infoSection.classList.add('opacity-100', 'translate-y-0');
                }
            }, 900);

            // Initialize room filtering and slider
            initializeRoomFiltering();
            initializeSlider();
        });

        // Slider functionality
        function initializeSlider() {
            const slider = document.getElementById('gallery-slider');
            const prevBtn = document.getElementById('gallery-prev-btn');
            const nextBtn = document.getElementById('gallery-next-btn');
            const currentSlideSpan = document.getElementById('gallery-current-slide');
            const totalSlidesSpan = document.getElementById('gallery-total-slides');

            if (!slider || !prevBtn || !nextBtn || !currentSlideSpan || !totalSlidesSpan) {
                return;
            }

            // Event listeners for navigation buttons
            prevBtn.addEventListener('click', () => {
                if (currentSlide > 0) {
                    currentSlide--;
                    updateSlider();
                    updateNavigationButtons();
                }
            });

            nextBtn.addEventListener('click', () => {
                if (currentSlide < totalSlides - 1) {
                    currentSlide++;
                    updateSlider();
                    updateNavigationButtons();
                }
            });

            // Touch/swipe support
            let startX = 0;
            let endX = 0;

            slider.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
            });

            slider.addEventListener('touchend', (e) => {
                endX = e.changedTouches[0].clientX;
                handleSwipe();
            });

            function handleSwipe() {
                const swipeThreshold = 50;
                const diff = startX - endX;

                if (Math.abs(diff) > swipeThreshold) {
                    if (diff > 0 && currentSlide < totalSlides - 1) {
                        currentSlide++;
                    } else if (diff < 0 && currentSlide > 0) {
                        currentSlide--;
                    }
                    updateSlider();
                    updateNavigationButtons();
                }
            }
        }

        const workspaceShowcaseItems = @json($workspaceShowcase ?? []);
        const defaultWorkspaceFallback = "{{ asset('assets/thumbnail_new.jpg') }}";
        const defaultBookingUrl = "{{ route('dashboard.booking') }}";

        function safeWorkspaceUrl(rawUrl, fallback) {
            if (typeof rawUrl !== 'string') return fallback;
            const trimmed = rawUrl.trim();
            if (/^https?:\/\//i.test(trimmed) || (trimmed.startsWith('/') && !trimmed.startsWith('//'))) {
                return trimmed;
            }
            return fallback;
        }

        function createWorkspaceCardElement(card) {
            const wrapper = document.createElement('div');
            wrapper.className = 'room-card';
            wrapper.setAttribute('data-room-type', card?.room_type || '');

            const link = document.createElement('a');
            link.href = safeWorkspaceUrl(card?.url, defaultBookingUrl);
            link.className = 'bg-white rounded-lg overflow-hidden shadow-md hover:shadow-lg border border-gray-200 group hover:scale-[1.02] transition-all duration-300 ease-out h-full flex flex-col cursor-pointer';

            const mediaBox = document.createElement('div');
            mediaBox.className = 'relative aspect-[4/3] overflow-hidden';

            const img = document.createElement('img');
            img.src = safeWorkspaceUrl(card?.image, defaultWorkspaceFallback);
            img.alt = (card?.room_type ? card.room_type + ' - ' : '') + (card?.title || 'Urban Office');
            img.className = 'w-full h-full object-cover transition-transform duration-300 group-hover:scale-105';
            img.loading = 'lazy';
            img.onerror = function() {
                this.onerror = null;
                this.src = safeWorkspaceUrl(card?.fallback_image, defaultWorkspaceFallback);
            };

            const overlay = document.createElement('div');
            overlay.className = 'absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity duration-200';

            mediaBox.appendChild(img);
            mediaBox.appendChild(overlay);

            const body = document.createElement('div');
            body.className = 'p-2 sm:p-3 lg:p-4 space-y-1.5 sm:space-y-2 flex-grow flex flex-col';

            const badge = document.createElement('div');
            badge.className = 'inline-block bg-orange-500 text-white px-1.5 sm:px-2 py-0.5 sm:py-1 rounded text-xs font-medium shadow-sm';
            badge.style.width = 'fit-content';
            badge.textContent = card?.room_type || 'Ruang Kerja';

            const title = document.createElement('h3');
            title.className = 'font-semibold text-xs sm:text-sm lg:text-base text-gray-900 leading-tight line-clamp-2';
            title.textContent = card?.title || '';

            const desc = document.createElement('p');
            desc.className = 'text-xs sm:text-sm lg:text-base text-gray-600 leading-relaxed line-clamp-2 flex-grow';
            desc.textContent = card?.description || '';

            body.appendChild(badge);
            body.appendChild(title);
            body.appendChild(desc);

            if (card?.starting_price) {
                const price = document.createElement('div');
                price.className = 'text-xs sm:text-sm font-semibold text-orange-500';
                price.textContent = card.starting_price;
                body.appendChild(price);
            }

            link.appendChild(mediaBox);
            link.appendChild(body);
            wrapper.appendChild(link);

            return wrapper;
        }

        function calculateSlides() {
            const slider = document.getElementById('gallery-slider');
            if (!slider) return;

            const allItems = Array.isArray(workspaceShowcaseItems) ? workspaceShowcaseItems : [];

            // Filter cards based on selected room type
            const visibleCards = allItems.filter(cardData => {
                if (!selectedRoomType) {
                    return true; // Show all
                }
                return cardData.room_type === selectedRoomType;
            });

            // Clear existing slides
            slider.innerHTML = '';

            if (visibleCards.length === 0) {
                totalSlides = 1;
                const emptySlide = document.createElement('div');
                emptySlide.className = 'slide flex-shrink-0 w-full';
                emptySlide.innerHTML = `
                    <div class="flex items-center justify-center h-64 text-gray-500">
                        <p class="text-sm md:text-base">Tidak ada ruangan yang tersedia untuk kategori ini.</p>
                    </div>
                `;
                slider.appendChild(emptySlide);
                currentSlide = 0;
                return;
            }

            // Calculate items per slide based on screen width
            const getItemsPerSlide = () => {
                if (window.innerWidth >= 1280) return 5; // xl
                if (window.innerWidth >= 1024) return 4; // lg
                if (window.innerWidth >= 640) return 3;  // sm
                return 2; // mobile
            };

            const itemsPerSlide = getItemsPerSlide();
            totalSlides = Math.ceil(visibleCards.length / itemsPerSlide);

            // Create slides
            for (let i = 0; i < totalSlides; i++) {
                const slideDiv = document.createElement('div');
                slideDiv.className = 'slide flex-shrink-0 w-full py-2 px-1';

                const gridDiv = document.createElement('div');
                gridDiv.className = 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2 sm:gap-3 lg:gap-4';

                // Clamp slide terakhir agar kolom kanan selalu terisi penuh tanpa ruang kosong
                const startIdx = (visibleCards.length > itemsPerSlide && i === totalSlides - 1)
                    ? Math.max(0, visibleCards.length - itemsPerSlide)
                    : i * itemsPerSlide;
                const endIdx = Math.min(startIdx + itemsPerSlide, visibleCards.length);
                const slideCards = visibleCards.slice(startIdx, endIdx);

                slideCards.forEach(cardData => {
                    gridDiv.appendChild(createWorkspaceCardElement(cardData));
                });

                slideDiv.appendChild(gridDiv);
                slider.appendChild(slideDiv);
            }

            // Reset to first slide
            currentSlide = 0;
        }

        function updateSlider() {
            const slider = document.getElementById('gallery-slider');
            const currentSlideSpan = document.getElementById('gallery-current-slide');
            const totalSlidesSpan = document.getElementById('gallery-total-slides');

            if (slider && currentSlideSpan && totalSlidesSpan) {
                const translateX = -currentSlide * 100;
                slider.style.transform = `translateX(${translateX}%)`;

                currentSlideSpan.textContent = currentSlide + 1;
                totalSlidesSpan.textContent = totalSlides;
            }
        }

        function updateNavigationButtons() {
          const prevBtn = document.getElementById('gallery-prev-btn');
          const nextBtn = document.getElementById('gallery-next-btn');

          if (!prevBtn || !nextBtn) return;

          // Sembunyikan tombol prev di slide pertama
          if (currentSlide === 0) {
            prevBtn.classList.add('opacity-0', 'pointer-events-none');
          } else {
            prevBtn.classList.remove('opacity-0', 'pointer-events-none');
          }

          // Sembunyikan tombol next di slide terakhir
          if (currentSlide === totalSlides - 1) {
            nextBtn.classList.add('opacity-0', 'pointer-events-none');
          } else {
            nextBtn.classList.remove('opacity-0', 'pointer-events-none');
          }
        }


        // Room filtering functionality
        function initializeRoomFiltering() {
            const filterButtons = document.querySelectorAll('.filter-btn');

            // Filter button functionality
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const filter = this.getAttribute('data-filter');

                    // Update button states
                    filterButtons.forEach(btn => {
                        btn.classList.remove('bg-orange-500', 'text-white', 'active');
                        btn.classList.add('bg-gray-200', 'text-gray-700');

                        // Remove pulse indicator
                        const pulse = btn.querySelector('.animate-pulse');
                        if (pulse) {
                            pulse.remove();
                        }
                    });

                    // Set active button
                    this.classList.remove('bg-gray-200', 'text-gray-700');
                    this.classList.add('bg-orange-500', 'text-white', 'active');

                    // Add pulse indicator for specific filters
                    if (filter !== 'all') {
                        const pulse = document.createElement('span');
                        pulse.className = 'ml-2 inline-block w-2 h-2 bg-white rounded-full animate-pulse';
                        this.appendChild(pulse);
                    }

                    selectedRoomType = filter === 'all' ? null : filter;

                    // Rebuild slides based on filter
                    calculateSlides();
                    updateSlider();
                    updateNavigationButtons();
                });
            });

            // Initial setup
            calculateSlides();
            updateSlider();
            updateNavigationButtons();
        }

        // Responsive handling
        window.addEventListener('resize', () => {
            calculateSlides();
            updateSlider();
            updateNavigationButtons();
        });

        // Hero slider
        document.addEventListener("DOMContentLoaded", function () {
            const slides = document.querySelectorAll("#hero-section .hero-slide");
            if (slides.length <= 1) return;

            let current = 0;

            setInterval(() => {
                slides[current].classList.remove("opacity-100");
                slides[current].classList.add("opacity-0");

                current = (current + 1) % slides.length;

                slides[current].classList.remove("opacity-0");
                slides[current].classList.add("opacity-100");
            }, 4500);
        });

        //slider latest info
        // Menggunakan logika yang sama dengan kode JavaScript Anda
        document.addEventListener("DOMContentLoaded", () => {
        const slider = document.getElementById("info-slider");
        const prevBtn = document.getElementById("info-prev-btn");
        const nextBtn = document.getElementById("info-next-btn");

        if (!slider || !prevBtn || !nextBtn) return;

        // Data cards (4 artikel terbaru dari website urbanoffice.co.id, dengan fallback aman)
        const fallbackCardImage = "{{ asset('assets/SEO-URBAN-21-2.jpg') }}";
        const defaultCardsData = [
            {
                title: "Tren Investasi 2025",
                description: "Investor global semakin memprioritaskan perusahaan yang berkomitmen pada praktik bisnis berkelanjutan.",
                image: "{{ asset('assets/SEO-URBAN-21-2.jpg') }}",
                url: "https://urbanoffice.co.id/tren-investasi-2025-apa-yang-harus-diperhatikan-pebisnis/"
            },
            {
                title: "Cash Flow Sehat Kunci Utama Manajemen Keuangan",
                description: "Untuk menjaga cash flow sehat, Anda harus selalu memantau angka ini secara rutin.",
                image: "{{ asset('assets/SEO-URBAN-20.jpg') }}",
                url: "https://urbanoffice.co.id/cash-flow-sehat-kunci-utama-manajemen-keuangan/"
            },
            {
                title: "Perbandingan Sistem Kerja",
                description: "Pelajari sistem kerja terbaru untuk membantu produktivitas pekerjaan Anda",
                image: "{{ asset('assets/SEO-URBAN-18.jpg') }}",
                url: "https://urbanoffice.co.id/perbandingan-sistem-kerja-remote-vs-hybrid-vs-kantor/"
            },
            {
                title: "Tips Manajemen Keuangan",
                description: "Kelola keuangan bisnis dengan lebih efektif dan efisien.",
                image: "{{ asset('assets/SEO-URBAN-16.jpg') }}",
                url: "https://urbanoffice.co.id/sri-mulyani-mundur-dan-ihsg-anjlok-apa-dampaknya/"
            }
        ];
        const serverCardsData = @json($latestArticles ?? []);
        const cardsData = (Array.isArray(serverCardsData) && serverCardsData.length > 0 ? serverCardsData : defaultCardsData).slice(0, 4);

        let currentIndex = 0;

        function getCardsPerView() {
            const w = window.innerWidth;
            if (w >= 1024) return 4;
            if (w >= 768) return 3;
            return 2;
        }

        function safeCardUrl(rawUrl, fallback) {
            if (typeof rawUrl !== 'string') return fallback;
            const trimmed = rawUrl.trim();
            if (/^https?:\/\//i.test(trimmed) || (trimmed.startsWith('/') && !trimmed.startsWith('//'))) {
                return trimmed;
            }
            return fallback;
        }

        function createCardElement(card) {
            const wrapper = document.createElement('div');
            wrapper.className = 'w-full';

            const link = document.createElement('a');
            link.href = safeCardUrl(card?.url, 'https://urbanoffice.co.id/blog/');
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'bg-white rounded-lg overflow-hidden shadow-md hover:shadow-lg border border-gray-200 transition-all duration-300 hover:scale-105 cursor-pointer h-full flex flex-col';

            const mediaBox = document.createElement('div');
            mediaBox.className = 'relative w-full overflow-hidden bg-gray-100';
            mediaBox.style.paddingBottom = '50%';

            const img = document.createElement('img');
            img.src = safeCardUrl(card?.image, fallbackCardImage);
            img.alt = typeof card?.title === 'string' && card.title.trim() !== '' ? card.title : 'Artikel Urban Office';
            img.loading = 'lazy';
            img.className = 'absolute inset-0 w-full h-full object-cover';
            img.onerror = function() {
                this.onerror = null;
                this.src = fallbackCardImage;
            };

            const overlay = document.createElement('div');
            overlay.className = 'absolute inset-0 bg-gradient-to-t from-black/30 to-transparent';

            mediaBox.appendChild(img);
            mediaBox.appendChild(overlay);

            const body = document.createElement('div');
            body.className = 'p-3 flex-grow';

            const titleEl = document.createElement('h3');
            titleEl.className = 'font-semibold text-sm text-gray-900 mb-2 overflow-hidden';
            titleEl.style.display = '-webkit-box';
            titleEl.style.webkitLineClamp = '2';
            titleEl.style.webkitBoxOrient = 'vertical';
            titleEl.textContent = typeof card?.title === 'string' ? card.title : '';

            const descEl = document.createElement('p');
            descEl.className = 'text-xs text-gray-600 hidden md:block overflow-hidden';
            descEl.style.display = '-webkit-box';
            descEl.style.webkitLineClamp = '2';
            descEl.style.webkitBoxOrient = 'vertical';
            descEl.textContent = typeof card?.description === 'string' ? card.description : '';

            body.appendChild(titleEl);
            body.appendChild(descEl);

            link.appendChild(mediaBox);
            link.appendChild(body);
            wrapper.appendChild(link);

            return wrapper;
        }

        function renderCards() {
            const cardsPerView = getCardsPerView();
            const visibleCards = cardsData.slice(currentIndex, currentIndex + cardsPerView);

            // Add fade out effect
            slider.style.opacity = '0.5';

            setTimeout(() => {
                slider.innerHTML = '';
                const gridDiv = document.createElement('div');

                gridDiv.className = 'grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 md:gap-3 lg:gap-4 py-2 px-1';

                visibleCards.forEach(card => {
                    gridDiv.appendChild(createCardElement(card));
                });

                slider.appendChild(gridDiv);

                // Fade back in
                requestAnimationFrame(() => {
                    slider.style.opacity = '1';
                });

                updateButtons();
            }, 200);
        }

        function updateButtons() {
            const cardsPerView = getCardsPerView();
            const isAtStart = currentIndex === 0;
            const isAtEnd = currentIndex + cardsPerView >= cardsData.length;

            // Hide all buttons first if all cards fit in one view
            if (cardsData.length <= cardsPerView) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'none';
                return;
            }

            // Show/hide buttons based on position
            // At start: show only next button
            prevBtn.style.display = isAtStart ? 'none' : 'flex';

            // At end: show only prev button
            nextBtn.style.display = isAtEnd ? 'none' : 'flex';
        }

        function nextSlide() {
            const cardsPerView = getCardsPerView();
            if (currentIndex + cardsPerView < cardsData.length) {
                currentIndex++;
                renderCards();
            }
        }

        function prevSlide() {
            if (currentIndex > 0) {
                currentIndex--;
                renderCards();
            }
        }

        nextBtn.addEventListener("click", nextSlide);
        prevBtn.addEventListener("click", prevSlide);

        let resizeTimer;
        window.addEventListener("resize", () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                const cardsPerView = getCardsPerView();
                if (currentIndex + cardsPerView > cardsData.length) {
                    currentIndex = Math.max(0, cardsData.length - cardsPerView);
                }
                renderCards();
            }, 150);
        });

        renderCards();
    });

    //why choose urban section slider
    document.addEventListener("DOMContentLoaded", () => {
      const slider = document.getElementById("why-slider");
      const prevBtn = document.getElementById("why-prev-btn");
      const nextBtn = document.getElementById("why-next-btn");

      if (!slider || !prevBtn || !nextBtn) return;

      const cardsData = [
        {
          title: "Fleksibel dan Eksklusif",
          description: "Sekarang makin banyak bisnis beralih ke Virtual Office. Alasannya sederhana fleksibel, efisien, dan tetap terlihat profesional. Urban Office hadir sebagai solusi lengkap dengan cabang di Jakarta, Surabaya, Gresik, Jogja, dan kota lainnya.",
          image: "{{ asset('assets/thumbnail_new.jpg') }}",
          label: "Beralih ke Virtual Office",
          videoUrl: "https://youtube.com/shorts/cYG2XRJ1T_w?si=oiSn9_tT0h67kqBL"
        },
        {
          title: "Member Blip",
          description: "Temui Tri, Talent Development @blip dan anggota Urban Office!",
          image: "{{ asset('assets/thumbnail-5.jpg') }}",
          label: "Testimoni Member",
          videoUrl: "https://youtu.be/hrQ_nhjL0F4?si=dHSPcMTYdbxGhJcz"
        },
        {
          title: "Lokasi Strategis",
          description: "Meeting aman, rahasia terjaga, lebih enjoy dengan coffee break.",
          image: "{{ asset('assets/thumbnail-3.jpg') }}",
          label: "Privasi Terjamin",
          videoUrl: "https://youtu.be/me5pVm_R34o?si=OhNMcMQMFX47Xvyz"
        },
        {
          title: "Investasi Cuma Rp 800.000",
          description: "Dengan fasilitas lengkap, Urban Office terasa seperti kantor pribadi.",
          image: "{{ asset('assets/thumbnail-4.jpg') }}",
          label: "Paling Murah",
          videoUrl: "https://youtu.be/GObyygmSjYc?si=IkWR2tj0Woe0ds1z"
        }
      ];

      let currentIndex = 0;

      function getCardsPerView() {
        const w = window.innerWidth;
        if (w >= 1024) return 4;
        if (w >= 768) return 3;
        return 2;
      }

      function createCardHTML(card) {
        return `
          <div class="bg-white rounded-lg overflow-hidden shadow-sm hover:shadow-md group hover:scale-[1.02] transition-all duration-300 ease-out cursor-pointer"
               onclick="openYouTubePopup('${card.label}', '${card.videoUrl}')">
            <div class="relative aspect-[4/3] overflow-hidden">
              <img src="${card.image}" alt="${card.title}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
              <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity duration-200"></div>
            </div>
            <div class="p-2 md:p-3 space-y-1.5">
              <div class="inline-block bg-orange-500 text-white px-1.5 py-0.5 rounded text-xs font-medium shadow-sm">${card.label}</div>
              <h3 class="font-semibold text-xs md:text-sm text-gray-900 leading-tight line-clamp-2">${card.title}</h3>
              <p class="text-xs text-gray-600 leading-relaxed line-clamp-2">${card.description}</p>
            </div>
            <div class="absolute inset-0 border border-orange-400 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity duration-200"></div>
          </div>
        `;
      }

      function renderCards() {
        const cardsPerView = getCardsPerView();
        const visibleCards = cardsData.slice(currentIndex, currentIndex + cardsPerView);

        slider.style.opacity = "0.5";

        setTimeout(() => {
          slider.innerHTML = "";
          const gridDiv = document.createElement("div");
          gridDiv.className = "grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 md:gap-3 lg:gap-4";
          visibleCards.forEach(card => gridDiv.insertAdjacentHTML("beforeend", createCardHTML(card)));
          slider.appendChild(gridDiv);
          requestAnimationFrame(() => (slider.style.opacity = "1"));
          updateButtons();
        }, 200);
      }

      function updateButtons() {
        const cardsPerView = getCardsPerView();
        const atStart = currentIndex === 0;
        const atEnd = currentIndex + cardsPerView >= cardsData.length;

        // Kondisi tombol
        if (cardsData.length <= cardsPerView) {
          prevBtn.classList.add("hidden");
          nextBtn.classList.add("hidden");
        } else if (atStart) {
          prevBtn.classList.add("hidden");
          nextBtn.classList.remove("hidden");
        } else if (atEnd) {
          nextBtn.classList.add("hidden");
          prevBtn.classList.remove("hidden");
        } else {
          prevBtn.classList.remove("hidden");
          nextBtn.classList.remove("hidden");
        }
      }

      function nextSlide() {
        const cardsPerView = getCardsPerView();
        if (currentIndex + cardsPerView < cardsData.length) {
          currentIndex++;
          renderCards();
        }
      }

      function prevSlide() {
        if (currentIndex > 0) {
          currentIndex--;
          renderCards();
        }
      }

      nextBtn.addEventListener("click", nextSlide);
      prevBtn.addEventListener("click", prevSlide);

      window.addEventListener("resize", () => {
        clearTimeout(window._resizeTimer);
        window._resizeTimer = setTimeout(() => {
          const cardsPerView = getCardsPerView();
          if (currentIndex + cardsPerView > cardsData.length) {
            currentIndex = Math.max(0, cardsData.length - cardsPerView);
          }
          renderCards();
        }, 200);
      });

      renderCards();
    });

    //why chose urban section
    (function () {
    // simpan url yg akan dibuka
    window._youtubePopupUrl = null;
    window._youtubePopupTitle = null; // TAMBAHAN: simpan title juga

    function ensureInBody(popupEl) {
      if (!popupEl) return;
      if (popupEl.parentElement !== document.body) {
        document.body.appendChild(popupEl);
      }
    }

    window.openYouTubePopup = function(title, url) {
      const popup = document.getElementById('youtube-popup');
      const content = document.getElementById('popup-content');

      if (!popup || !content) return console.warn('Popup elements missing');

      // PENTING: Simpan URL saja (title tidak dipakai)
      window._youtubePopupUrl = url || null;

      // pindahkan popup ke body supaya fixed berfungsi ke viewport
      ensureInBody(popup);

      // RESET state sebelum buka popup baru (penting untuk mobile)
      content.classList.remove('scale-100', 'opacity-100');
      content.classList.add('scale-90', 'opacity-0');
      popup.classList.add('hidden');
      popup.style.display = 'none';

      // Tampilkan popup dengan animasi
      requestAnimationFrame(() => {
        // Tampilkan overlay
        popup.classList.remove('hidden');
        popup.style.display = 'flex';

        // Animasi masuk di frame berikutnya
        requestAnimationFrame(() => {
          content.classList.remove('scale-90', 'opacity-0');
          content.classList.add('scale-100', 'opacity-100');
        });
      });

      // lock scroll halaman
      document.documentElement.style.overflow = 'hidden';
      document.body.style.overflow = 'hidden';
    };

    window.closeYouTubePopup = function() {
      const popup = document.getElementById('youtube-popup');
      const content = document.getElementById('popup-content');
      if (!popup || !content) return;

      // reverse animation
      content.classList.remove('scale-100', 'opacity-100');
      content.classList.add('scale-90', 'opacity-0');

      // after animation hide overlay
      setTimeout(() => {
        popup.classList.add('hidden');
        popup.style.display = 'none';

        // RESET data setelah popup ditutup
        window._youtubePopupUrl = null;
        window._youtubePopupTitle = null;

        // unlock scroll
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
      }, 200); // cocokkan dengan duration-200
    };

    // tombol "Tonton di YouTube"
    document.addEventListener('click', function (e) {
      if (e.target && (e.target.id === 'youtube-open-btn' || e.target.closest('#youtube-open-btn'))) {
        if (window._youtubePopupUrl) {
          window.open(window._youtubePopupUrl, '_blank');
        }
        closeYouTubePopup();
      }
      if (e.target && (e.target.id === 'youtube-close-btn' || e.target.closest('#youtube-close-btn'))) {
        closeYouTubePopup();
      }
    });

    // close when click on overlay background
    document.addEventListener('click', function (e) {
      const popup = document.getElementById('youtube-popup');
      if (!popup || popup.classList.contains('hidden')) return;
      // if clicked directly on overlay (not the content)
      if (e.target === popup) closeYouTubePopup();
    });

    // close on ESC
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        const popup = document.getElementById('youtube-popup');
        if (popup && !popup.classList.contains('hidden')) closeYouTubePopup();
      }
    });
})();

    //slider services grid
    document.addEventListener('DOMContentLoaded', function() {
    const slider = document.getElementById('slider');
    const dots = document.querySelectorAll('.dot');

    if (!slider || dots.length === 0) {
        return;
    }

    let currentPage = 0;
    const totalPages = dots.length;

    // Update active dot
    function updateDots(pageIndex) {

        dots.forEach((dot, index) => {
            if (index === pageIndex) {
                dot.classList.remove('bg-gray-400', 'w-2');
                dot.classList.add('bg-orange-500', 'w-4');
            } else {
                dot.classList.remove('bg-orange-500', 'w-4');
                dot.classList.add('bg-gray-400', 'w-2');
            }
        });
    }

    // Get items in slider
    function getSliderItems() {
        return slider.querySelectorAll('.snap-start');
    }

    // Calculate items per page based on viewport
    function getItemsPerPage() {
        const sliderWidth = slider.offsetWidth;
        const items = getSliderItems();

        if (items.length === 0) return 1;

        const itemWidth = items[0].offsetWidth;
        const gap = 12; // gap-3 = 12px

        // Hitung berapa item yang muat per halaman
        let itemsPerPage = Math.floor(sliderWidth / (itemWidth + gap));
        return Math.max(1, itemsPerPage);
    }

    // Go to specific page
    function goToPage(pageIndex) {
        if (pageIndex < 0 || pageIndex >= totalPages) return;
        const items = getSliderItems();
        const itemsPerPage = getItemsPerPage();

        // Hitung item pertama pada halaman ini
        const firstItemIndex = pageIndex * itemsPerPage;

        if (firstItemIndex < items.length) {
            const targetItem = items[firstItemIndex];

            // Scroll ke item
            const scrollLeft = targetItem.offsetLeft - slider.offsetLeft;
            slider.scrollTo({
                left: scrollLeft,
                behavior: 'smooth'
            });

            currentPage = pageIndex;
            updateDots(pageIndex);
        }
    }

    // Touch/Swipe handling
    let touchStartX = 0;
    let touchEndX = 0;
    let scrollStart = 0;

    slider.addEventListener('touchstart', function(e) {
        touchStartX = e.touches[0].clientX;
        scrollStart = slider.scrollLeft;

    });

    slider.addEventListener('touchend', function(e) {
        touchEndX = e.changedTouches[0].clientX;
        const diff = touchStartX - touchEndX;
        // Threshold untuk swipe (30% dari lebar slider)
        const threshold = slider.offsetWidth * 0.3;

        if (Math.abs(diff) > threshold) {
            if (diff > 0) {
                // Swipe left - next

                if (currentPage < totalPages - 1) {
                    goToPage(currentPage + 1);
                } else {
                    // Sudah di halaman terakhir, snap kembali
                    goToPage(currentPage);
                }
            } else {
                // Swipe right - prev

                if (currentPage > 0) {
                    goToPage(currentPage - 1);
                } else {
                    // Sudah di halaman pertama, snap kembali
                    goToPage(currentPage);
                }
            }
        } else {
            // Kembali ke posisi semula jika swipe terlalu pendek

            goToPage(currentPage);
        }
    });

    // Click dots navigation
    dots.forEach((dot, index) => {
        dot.addEventListener('click', function() {

            goToPage(index);
        });
    });

    // Monitor scroll untuk auto-detect page
    let scrollTimeout;
    slider.addEventListener('scroll', function() {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(function() {
            const items = getSliderItems();
            const itemsPerPage = getItemsPerPage();

            // Cari item yang paling dekat dengan posisi scroll
            let closestPage = 0;
            let closestDistance = Infinity;

            for (let i = 0; i < totalPages; i++) {
                const firstItemIndex = i * itemsPerPage;
                if (firstItemIndex < items.length) {
                    const item = items[firstItemIndex];
                    const distance = Math.abs(slider.scrollLeft - (item.offsetLeft - slider.offsetLeft));

                    if (distance < closestDistance) {
                        closestDistance = distance;
                        closestPage = i;
                    }
                }
            }

            if (closestPage !== currentPage) {

                currentPage = closestPage;
                updateDots(closestPage);
            }
        }, 150);
    });

    // Handle resize
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {

            goToPage(currentPage);
        }, 250);
    });

    // Initialize
    updateDots(0);
    // Debug info setelah load
    setTimeout(function() {
    }, 100);
});

    </script>

    <style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .transition-all {
        transition-property: all;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    }

    .duration-300 {
        transition-duration: 300ms;
    }

    .duration-800 {
        transition-duration: 800ms;
    }

    .ease-out {
        transition-timing-function: cubic-bezier(0, 0, 0.2, 1);
    }

    /* Base styles */
    #services-grid {
        overflow-x: hidden;
    }

    #slider {
        scrollbar-width: none;
        -ms-overflow-style: none;
        max-width: 100%;
    }

    #slider::-webkit-scrollbar {
        display: none;
    }

    /* Clean Icon-Only Menu - Mobile First */
    .service-card-container {
        width: 76px !important;
        height: 74px !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    /* MOBILE ONLY (max-width: 767px) */
    @media (max-width: 767px) {
        #services-grid {
            max-width: 90vw;
            padding-left: 0 !important;
            padding-right: 0 !important;
            overflow: hidden; /* pindahkan clipping ke sini */
        }

        #services-grid > div {
            padding-left: 0.5rem;
            padding-right: 0.5rem;
            overflow: visible; /* pastikan wrapper tidak clip */
        }

        #slider {
            overflow-x: auto;
            /* overflow-y dihapus — biarkan browser handle sendiri */
            max-width: 100%;
            padding-top: 10px;  /* ruang untuk badge di atas */
            margin-top: -10px;  /* kompensasi supaya layout tidak geser */
        }

        #slider > div {
            width: max-content;
            overflow: visible; /* penting! pastikan inline-flex container tidak clip */
        }
    }

    /* Tablet specific fixes */
    @media (min-width: 768px) and (max-width: 1023px) {
        .service-card-container {
            width: 90px !important;
            height: 78px !important;
        }

        /* Fix overflow di tablet */
        #services-grid {
            max-width: 100vw;
            overflow: hidden;
        }

        #services-grid > .relative {
            max-width: 100%;
            padding-left: 1rem;
            padding-right: 1rem;
        }

        #slider {
            margin-left: 0;
            margin-right: 0;
            padding-left: 0;
            padding-right: 0;
        }

        #slider > div {
            gap: 0.85rem;
        }
    }

    /* DESKTOP (1024px ke atas) - Ramping, Modern, Tidak Gendut */
    @media (min-width: 1024px) {
        .service-card-container {
            width: 100% !important;
            height: 82px !important;
        }

        #services-grid {
            max-width: 100vw;
        }

        #slider {
            overflow-x: auto;
            padding-top: 16px;
            max-width: 880px;
            margin: -16px auto 0;
        }

        #slider > div {
            width: 100%;
            min-width: 0;
            display: flex;
            gap: 16px;
            justify-content: flex-start;
            margin: 0;
        }

        #slider > div > .snap-start {
            flex: 0 0 calc((100% - 5 * 16px) / 6);
            min-width: 0;
        }
    }
</style>

@if(isset($popupBanners) && $popupBanners->count() > 0)
    @include('layouts.components.promo-modal', ['banners' => $popupBanners])
@endif
@endsection
