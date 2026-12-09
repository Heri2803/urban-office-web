@extends('layouts.app')

@section('title', 'Riwayat Pemesanan')

@section('content')
<div class="flex min-h-screen bg-gray-50">
    <!-- Main Content Area -->
    <div class="flex-1 ml-0 md:ml-60 lg:ml-64 xl:ml-64 p-4 md:p-6 mb-8 transition-all duration-300">
        <!-- User Status -->
        @include('layouts.components.userstatus', [
            'name' => Auth::user()->name ?? 'Customer', 
            'status' => 'Member Customer'
        ])

        <div class="max-w-7xl mx-auto mt-4" x-data="historyPage()">
            <!-- Page Title Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800 tracking-tight">Riwayat Pemesanan</h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Pantau status pemesanan, perpanjang masa sewa, ubah jadwal, dan tambah peserta acara Anda secara mandiri.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('dashboard.booking') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#FF9D23] hover:bg-[#e08819] text-white text-sm font-semibold rounded-xl shadow-sm transition-all hover:scale-105">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Buat Pemesanan Baru
                    </a>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <a href="{{ route('dashboard.history', ['status' => 'all']) }}" 
                   class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm hover:border-[#FF9D23] transition-all group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Pesanan</span>
                        <div class="w-8 h-8 rounded-xl bg-orange-50 text-[#FF9D23] flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline">
                        <span class="text-2xl font-extrabold text-gray-800">{{ $stats['total'] }}</span>
                    </div>
                </a>

                <a href="{{ route('dashboard.history', ['status' => 'active']) }}" 
                   class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm hover:border-emerald-500 transition-all group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Aktif / Lunas</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline">
                        <span class="text-2xl font-extrabold text-emerald-600">{{ $stats['active'] }}</span>
                    </div>
                </a>

                <a href="{{ route('dashboard.history', ['status' => 'pending']) }}" 
                   class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm hover:border-amber-500 transition-all group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Menunggu Bayar</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline">
                        <span class="text-2xl font-extrabold text-amber-600">{{ $stats['pending'] }}</span>
                    </div>
                </a>

                <a href="{{ route('dashboard.history', ['status' => 'completed']) }}" 
                   class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm hover:border-gray-400 transition-all group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Selesai / Expired</span>
                        <div class="w-8 h-8 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline">
                        <span class="text-2xl font-extrabold text-gray-700">{{ $stats['completed'] }}</span>
                    </div>
                </a>
            </div>

            <!-- Filters & Search Toolbar -->
            <div class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Status Filter Tabs -->
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('dashboard.history', ['status' => 'all', 'search' => $searchQuery]) }}" 
                       class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'all' ? 'bg-[#FF9D23] text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Semua Status ({{ $stats['total'] }})
                    </a>
                    <a href="{{ route('dashboard.history', ['status' => 'active', 'search' => $searchQuery]) }}" 
                       class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'active' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Aktif / Lunas ({{ $stats['active'] }})
                    </a>
                    <a href="{{ route('dashboard.history', ['status' => 'pending', 'search' => $searchQuery]) }}" 
                       class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'pending' ? 'bg-amber-500 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Menunggu Bayar ({{ $stats['pending'] }})
                    </a>
                    <a href="{{ route('dashboard.history', ['status' => 'completed', 'search' => $searchQuery]) }}" 
                       class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'completed' ? 'bg-gray-700 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Selesai ({{ $stats['completed'] }})
                    </a>
                </div>

                <!-- Search Form -->
                <form method="GET" action="{{ route('dashboard.history') }}" class="relative min-w-[240px]">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Cari Order ID, Lokasi..." 
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#FF9D23] focus:border-transparent outline-none">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </form>
            </div>

            <!-- Booking List -->
            @if($transactions->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center shadow-sm">
                    <div class="w-16 h-16 bg-orange-50 text-[#FF9D23] rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-800">Tidak ada riwayat pemesanan</h3>
                    <p class="text-xs text-gray-500 mt-1 max-w-md mx-auto">
                        Belum ada data pemesanan yang sesuai dengan filter. Silakan lakukan pemesanan baru atau sesuaikan pencarian Anda.
                    </p>
                    <div class="mt-6">
                        <a href="{{ route('dashboard.booking') }}" class="px-5 py-2.5 bg-[#FF9D23] hover:bg-[#e08819] text-white text-xs font-semibold rounded-xl inline-block transition-all shadow-sm">
                            Sewa Ruangan Sekarang
                        </a>
                    </div>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($transactions as $tx)
                        @php
                            $isSettlement = in_array($tx->status, ['settlement', 'capture', 'paid', 'success']);
                            $isPending    = $tx->status === 'pending';
                            $isMeetingRoom = $tx->room_type === 'Meeting Room';
                            $isEventSpace  = $tx->room_type === 'Event Space';

                            // Cek apakah waktu booking sudah berakhir
                            $isPast = false;
                            if ($tx->booking_date) {
                                $dateStr = $tx->booking_date->format('Y-m-d');
                                $timeStr = $tx->start_time ?: '23:59:59';
                                $isPast  = \Carbon\Carbon::parse("{$dateStr} {$timeStr}", 'Asia/Jakarta')->isPast();
                            }

                            // Reschedule hanya untuk ruangan (bukan Virtual Office), belum lewat, dan status aktif
                            $canReschedule = $isSettlement && !$isPast && $tx->room_type !== 'Virtual Office';
                            
                            // Perpanjang sewa hanya untuk transaksi aktif dan belum lewat
                            $canExtend = $isSettlement && !$isPast;

                            // Tambah peserta hanya untuk Meeting Room & Event Space aktif dan belum lewat
                            $canAddPeople  = ($isMeetingRoom || $isEventSpace) && $isSettlement && !$isPast;

                            $modalTxData = [
                                'id'            => $tx->id,
                                'order_id'      => $tx->order_id,
                                'room_type'     => $tx->room_type,
                                'duration_text' => $tx->duration_text,
                                'paket'         => $tx->paket,
                                'gross_amount'  => (float) $tx->gross_amount,
                                'jam'           => (int) ($tx->jam ?? 0),
                                'hari'          => (int) ($tx->hari ?? 0),
                                'minggu'        => (int) ($tx->minggu ?? 0),
                                'bulan'         => (int) ($tx->bulan ?? 0),
                                'tahun'         => (int) ($tx->tahun ?? 0),
                                'jumlah_orang'  => (int) ($tx->jumlah_orang ?? 1),
                                'booking_date'  => $tx->booking_date ? $tx->booking_date->format('Y-m-d') : '',
                                'start_time'    => $tx->start_time ?? '09:00',
                                'capacity'      => $tx->room ? (int) $tx->room->capacity : null,
                            ];
                        @endphp

                        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm hover:shadow-md transition-all overflow-hidden">
                            <!-- Card Header -->
                            <div class="bg-gray-50/70 px-5 py-3.5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-3">
                                    <span class="font-mono font-bold text-gray-800">{{ $tx->order_id }}</span>
                                    <span class="text-gray-400">•</span>
                                    <span class="text-gray-500">{{ $tx->created_at ? $tx->created_at->format('d M Y, H:i') : '-' }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($isSettlement)
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif / Lunas
                                        </span>
                                    @elseif($tx->status === 'pending')
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Menunggu Pembayaran
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            {{ ucfirst($tx->status) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="p-5">
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <!-- Service & Room Details -->
                                    <div class="md:col-span-2 flex items-start gap-3">
                                        <div class="w-12 h-12 rounded-2xl bg-orange-50 text-[#FF9D23] flex items-center justify-center flex-shrink-0">
                                            @if($tx->room_type === 'Meeting Room')
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            @elseif($tx->room_type === 'Event Space')
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                            @elseif($tx->room_type === 'Virtual Office')
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                            @else
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-gray-800 text-sm">
                                                {{ $tx->room_type }}
                                                @if($tx->room && !empty($tx->room->room_number))
                                                    <span class="text-xs text-gray-500 font-normal">(Ruang {{ $tx->room->room_number }})</span>
                                                @endif
                                            </h4>
                                            <p class="text-xs text-gray-500 mt-0.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                {{ $tx->location->name ?? $tx->city ?? 'Urban Office Location' }}
                                            </p>
                                            <div class="flex flex-wrap gap-2 mt-2">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-medium bg-gray-100 text-gray-700">
                                                    Paket: {{ ucfirst($tx->paket ?? 'Standard') }}
                                                </span>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-medium bg-gray-100 text-gray-700">
                                                    Durasi: {{ $tx->duration_text }}
                                                </span>
                                                @if($tx->jumlah_orang)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-medium bg-blue-50 text-blue-700">
                                                        👥 {{ $tx->participants_text }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Time & Schedule -->
                                    <div class="text-xs text-gray-600 space-y-1">
                                        <div>
                                            <span class="text-gray-400 block text-[10px] uppercase font-semibold">Tgl & Jam Booking</span>
                                            <span class="font-semibold text-gray-800">
                                                {{ $tx->booking_date ? $tx->booking_date->format('d M Y') : '-' }}
                                                @if($tx->start_time)
                                                    <span class="text-orange-600">({{ $tx->start_time }})</span>
                                                @endif
                                            </span>
                                        </div>
                                        @if(!empty($tx->additional_notes))
                                            <div class="mt-2 bg-amber-50/80 border border-amber-100 p-2 rounded-lg text-[11px] text-amber-800">
                                                <strong>Catatan:</strong> {{ $tx->additional_notes }}
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Price & Actions -->
                                    <div class="flex flex-col justify-between items-start md:items-end">
                                        <div>
                                            <span class="text-gray-400 block text-[10px] uppercase font-semibold text-left md:text-right">Total Pembayaran</span>
                                            <span class="text-lg font-extrabold text-[#FF9D23]">
                                                Rp {{ number_format($tx->gross_amount, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <!-- Direct Payment button if pending -->
                                        @if($isPending && !empty($tx->snap_token))
                                            @php
                                                [, $paymentRevCount] = \App\Http\Controllers\Booking\BookingHistoryController::parsePaymentRevision((string) $tx->order_id);
                                                $paymentChangesRemaining = max(0, \App\Http\Controllers\Booking\BookingHistoryController::MAX_PAYMENT_METHOD_CHANGES - $paymentRevCount);
                                            @endphp
                                            <div class="mt-2 flex flex-wrap items-center justify-start md:justify-end gap-2 w-full md:w-auto">
                                                <button type="button"
                                                        @click="paySnap(liveTokens[{{ $tx->id }}] || '{{ $tx->snap_token }}')"
                                                        :disabled="changingMethodId === {{ $tx->id }}"
                                                        class="px-4 py-2 bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-white text-xs font-semibold rounded-xl shadow-sm transition-all cursor-pointer">
                                                    💳 Bayar Sekarang
                                                </button>

                                                <template x-if="(liveRemainingChanges[{{ $tx->id }}] ?? {{ $paymentChangesRemaining }}) > 0">
                                                    <button type="button"
                                                            @click="changePaymentMethod({{ $tx->id }})"
                                                            :disabled="changingMethodId !== null"
                                                            class="px-3.5 py-2 bg-white hover:bg-orange-50 border border-orange-200 text-orange-700 disabled:opacity-50 text-xs font-semibold rounded-xl transition-all inline-flex items-center gap-1.5 cursor-pointer"
                                                            title="Reset metode pembayaran Midtrans agar bisa memilih channel lain">
                                                        <svg class="w-3.5 h-3.5" :class="changingMethodId === {{ $tx->id }} ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                        </svg>
                                                        <span x-text="changingMethodId === {{ $tx->id }} ? 'Memproses...' : 'Ganti Metode'"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Action Toolbar for Modifications -->
                                <div class="mt-5 pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                                    <!-- Child Modifications History Badge -->
                                    <div>
                                        @if($tx->children && $tx->children->count() > 0)
                                            <div class="text-[11px] text-gray-500 flex items-center gap-1.5">
                                                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                                <span>{{ $tx->children->count() }} kali penyesuaian sewa / peserta</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Quick Action Buttons -->
                                    <div class="flex flex-wrap items-center gap-2">
                                        <!-- Invoice Link -->
                                        <a href="{{ route('invoice.generate', $tx->order_id) }}" target="_blank" 
                                           class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium rounded-xl transition-all flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            Invoice
                                        </a>

                                        @if($canReschedule && $tx->room_type !== 'Cafe Order')
                                            <!-- Reschedule Button -->
                                            <button @click="openRescheduleModal({{ json_encode($modalTxData) }})" 
                                                    class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-xl transition-all flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                Ubah Jadwal
                                            </button>
                                        @endif

                                        @if($canExtend && $tx->room_type !== 'Cafe Order')
                                            <!-- Extend Duration Button -->
                                            <button @click="openExtendModal({{ json_encode($modalTxData) }})" 
                                                    class="px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-[#FF9D23] text-xs font-semibold rounded-xl transition-all flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                Perpanjang Sewa
                                            </button>
                                        @endif

                                        @if($canAddPeople && $tx->room_type !== 'Cafe Order')
                                            <!-- Add Participants Button (Meeting Room & Event Space) -->
                                            <button @click="openAddParticipantsModal({{ json_encode($modalTxData) }})" 
                                                    class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-xl transition-all flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                                Tambah Peserta
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <!-- Pagination Links -->
                    <div class="mt-6">
                        {{ $transactions->links() }}
                    </div>
                </div>
            @endif

            <!-- ========================================================= -->
            <!-- MODAL PERPANJANG MASA SEWA (TAMBAH DURASI) -->
            <!-- ========================================================= -->
            <div x-show="showExtendModal" x-cloak style="display: none;" 
                 class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">
                
                <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl relative" @click.outside="showExtendModal = false">
                    <button @click="showExtendModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>

                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-orange-50 text-[#FF9D23] flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800 text-base">Perpanjang Masa Sewa</h3>
                            <p class="text-xs text-gray-500" x-text="selectedTx?.order_id"></p>
                        </div>
                    </div>

                    <form @submit.prevent="submitExtend()">
                        <div class="space-y-4">
                            <div class="bg-gray-50 p-3 rounded-xl text-xs space-y-1 text-gray-600">
                                <div><span class="text-gray-400">Layanan:</span> <span class="font-semibold text-gray-800" x-text="selectedTx?.room_type"></span></div>
                                <div><span class="text-gray-400">Durasi Saat Ini:</span> <span class="font-semibold text-gray-800" x-text="selectedTx?.duration_text"></span></div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Tambah Durasi (<span x-text="selectedTx?.paket || 'durasi'"></span>)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" min="1" x-model.number="extendForm.additional_duration" required 
                                           class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-[#FF9D23] outline-none">
                                    <span class="text-xs font-medium text-gray-600" x-text="getPaketLabel(selectedTx?.paket)"></span>
                                </div>
                            </div>

                            <div class="bg-orange-50/60 border border-orange-100 p-3 rounded-xl text-xs flex justify-between items-center">
                                <span class="text-gray-600 font-medium">Estimasi Biaya Tambahan</span>
                                <span class="font-extrabold text-[#FF9D23] text-sm" x-text="formatRupiah(calculateEstimatedExtendPrice())"></span>
                            </div>

                            <div x-show="errorMessage" class="text-xs text-red-600 bg-red-50 p-2.5 rounded-xl" x-text="errorMessage"></div>

                            <div class="flex gap-2 pt-2">
                                <button type="button" @click="showExtendModal = false" 
                                        class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-xl">
                                    Batal
                                </button>
                                <button type="submit" :disabled="isSubmitting" 
                                        class="flex-1 py-2.5 bg-[#FF9D23] hover:bg-[#e08819] text-white text-xs font-semibold rounded-xl shadow-sm flex items-center justify-center gap-2">
                                    <span x-show="!isSubmitting">Lanjut Pembayaran</span>
                                    <span x-show="isSubmitting" class="animate-spin text-white">⌛</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- MODAL RESCHEDULE (PERUBAHAN JADWAL) -->
            <!-- ========================================================= -->
            <div x-show="showRescheduleModal" x-cloak style="display: none;" 
                 class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                
                <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl relative" @click.outside="showRescheduleModal = false">
                    <button @click="showRescheduleModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>

                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800 text-base">Ubah Jadwal Booking</h3>
                            <p class="text-xs text-gray-500" x-text="selectedTx?.order_id"></p>
                        </div>
                    </div>

                    <form @submit.prevent="submitReschedule()">
                        <div class="space-y-4">
                            <div class="bg-blue-50/60 border border-blue-100 p-3 rounded-xl text-xs text-blue-800">
                                ℹ️ Reschedule bebas biaya tambahan jika ruangan masih tersedia pada tanggal & jam yang baru.
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Booking Baru</label>
                                <input type="date" x-model="rescheduleForm.new_booking_date" required min="{{ date('Y-m-d') }}"
                                       class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Jam Mulai Baru</label>
                                <input type="time" x-model="rescheduleForm.new_start_time" required
                                       class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>

                            <div x-show="errorMessage" class="text-xs text-red-600 bg-red-50 p-2.5 rounded-xl" x-text="errorMessage"></div>

                            <div class="flex gap-2 pt-2">
                                <button type="button" @click="showRescheduleModal = false" 
                                        class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-xl">
                                    Batal
                                </button>
                                <button type="submit" :disabled="isSubmitting" 
                                        class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm flex items-center justify-center gap-2">
                                    <span x-show="!isSubmitting">Simpan Jadwal Baru</span>
                                    <span x-show="isSubmitting" class="animate-spin text-white">⌛</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- MODAL PENAMBAHAN PESERTA (MEETING & EVENT SPACE) -->
            <!-- ========================================================= -->
            <div x-show="showAddParticipantsModal" x-cloak style="display: none;" 
                 class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                
                <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl relative" @click.outside="showAddParticipantsModal = false">
                    <button @click="showAddParticipantsModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>

                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800 text-base">Tambah Peserta Acara</h3>
                            <p class="text-xs text-gray-500" x-text="selectedTx?.order_id"></p>
                        </div>
                    </div>

                    <form @submit.prevent="submitAddParticipants()">
                        <div class="space-y-4">
                            <div class="bg-gray-50 p-3 rounded-xl text-xs space-y-1 text-gray-600">
                                <div><span class="text-gray-400">Jumlah Peserta Saat Ini:</span> <span class="font-semibold text-gray-800" x-text="selectedTx?.jumlah_orang + ' orang'"></span></div>
                                <div x-show="selectedTx?.capacity"><span class="text-gray-400">Kapasitas Maks Ruangan:</span> <span class="font-semibold text-emerald-600" x-text="selectedTx?.capacity + ' orang'"></span></div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Jumlah Peserta Tambahan</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" min="1" x-model.number="addPaxForm.additional_people" required 
                                           class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                                    <span class="text-xs font-medium text-gray-600">Orang</span>
                                </div>
                            </div>

                            <div class="bg-emerald-50/60 border border-emerald-100 p-3 rounded-xl text-xs flex justify-between items-center">
                                <span class="text-gray-600 font-medium">Estimasi Biaya Tambahan</span>
                                <span class="font-extrabold text-emerald-600 text-sm" x-text="formatRupiah(calculateEstimatedPaxPrice())"></span>
                            </div>

                            <div x-show="errorMessage" class="text-xs text-red-600 bg-red-50 p-2.5 rounded-xl" x-text="errorMessage"></div>

                            <div class="flex gap-2 pt-2">
                                <button type="button" @click="showAddParticipantsModal = false" 
                                        class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-xl">
                                    Batal
                                </button>
                                <button type="submit" :disabled="isSubmitting" 
                                        class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-sm flex items-center justify-center gap-2">
                                    <span x-show="!isSubmitting">Lanjut Pembayaran</span>
                                    <span x-show="isSubmitting" class="animate-spin text-white">⌛</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Floating Toast Notification -->
            <div x-show="toast.show" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 style="position: fixed; top: 1.5rem; right: 1.5rem; z-index: 9999999; max-width: 360px; display: none;"
                 class="rounded-2xl shadow-xl border px-4 py-3 flex items-start gap-2.5 text-xs font-semibold"
                 :class="toast.type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : (toast.type === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-rose-50 border-rose-200 text-rose-800')">
                <span class="flex-1 leading-relaxed" x-text="toast.message"></span>
                <button type="button" @click="toast.show = false" class="opacity-60 hover:opacity-100 font-bold leading-none">&times;</button>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Midtrans Snap Script --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" 
        data-client-key="{{ config('midtrans.client_key') }}"></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('historyPage', () => ({
            selectedTx: null,
            showExtendModal: false,
            showRescheduleModal: false,
            showAddParticipantsModal: false,
            isSubmitting: false,
            changingMethodId: null,
            liveTokens: {},
            liveRemainingChanges: {},
            toast: { show: false, type: 'success', message: '' },
            toastTimer: null,
            errorMessage: '',

            extendForm: {
                additional_duration: 1,
            },

            rescheduleForm: {
                new_booking_date: '',
                new_start_time: '',
            },

            addPaxForm: {
                additional_people: 1,
            },

            getCsrfToken() {
                return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            },

            openExtendModal(tx) {
                this.selectedTx = tx;
                this.extendForm.additional_duration = 1;
                this.errorMessage = '';
                this.showExtendModal = true;
            },

            openRescheduleModal(tx) {
                this.selectedTx = tx;
                this.rescheduleForm.new_booking_date = tx.booking_date ? tx.booking_date.split('T')[0] : '';
                this.rescheduleForm.new_start_time = tx.start_time || '09:00';
                this.errorMessage = '';
                this.showRescheduleModal = true;
            },

            openAddParticipantsModal(tx) {
                this.selectedTx = tx;
                this.addPaxForm.additional_people = 1;
                this.errorMessage = '';
                this.showAddParticipantsModal = true;
            },

            getPaketLabel(paket) {
                switch((paket || '').toLowerCase()) {
                    case 'hourly': return 'Jam';
                    case 'daily': return 'Hari';
                    case 'weekly': return 'Minggu';
                    case 'monthly': return 'Bulan';
                    case 'yearly': return 'Tahun';
                    default: return 'Jam';
                }
            },

            formatRupiah(amount) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount || 0);
            },

            calculateEstimatedExtendPrice() {
                if (!this.selectedTx || !this.extendForm.additional_duration) return 0;
                const paket = (this.selectedTx.paket || 'hourly').toLowerCase();
                let dur = 1;
                if (paket === 'hourly') dur = this.selectedTx.jam || 1;
                else if (paket === 'daily') dur = this.selectedTx.hari || 1;
                else if (paket === 'weekly') dur = this.selectedTx.minggu || 1;
                else if (paket === 'monthly') dur = this.selectedTx.bulan || 1;
                else if (paket === 'yearly') dur = this.selectedTx.tahun || 1;
                else dur = this.selectedTx.jam || this.selectedTx.hari || 1;

                const unitRate = (this.selectedTx.gross_amount || 0) / Math.max(1, dur);
                return Math.round(unitRate * this.extendForm.additional_duration);
            },

            calculateEstimatedPaxPrice() {
                if (!this.selectedTx || !this.addPaxForm.additional_people) return 0;
                const pax = this.selectedTx.jumlah_orang || 1;
                const hours = this.selectedTx.jam || 1;
                if (this.selectedTx.room_type === 'Event Space') {
                    const unitRate = (this.selectedTx.gross_amount || 0) / Math.max(1, pax);
                    return Math.round(unitRate * this.addPaxForm.additional_people);
                } else {
                    const unitRatePerHour = (this.selectedTx.gross_amount || 0) / Math.max(1, pax * hours);
                    return Math.round((unitRatePerHour || 50000) * hours * this.addPaxForm.additional_people);
                }
            },

            async submitExtend() {
                this.isSubmitting = true;
                this.errorMessage = '';

                try {
                    const response = await fetch(`/dashboard/history/${this.selectedTx.id}/extend`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.getCsrfToken(),
                        },
                        body: JSON.stringify(this.extendForm),
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memproses perpanjangan durasi.');
                    }

                    this.showExtendModal = false;
                    this.paySnap(data.snap_token);

                } catch (error) {
                    this.errorMessage = error.message;
                } finally {
                    this.isSubmitting = false;
                }
            },

            async submitReschedule() {
                this.isSubmitting = true;
                this.errorMessage = '';

                try {
                    const response = await fetch(`/dashboard/history/${this.selectedTx.id}/reschedule`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.getCsrfToken(),
                        },
                        body: JSON.stringify(this.rescheduleForm),
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memperbarui jadwal.');
                    }

                    this.showRescheduleModal = false;
                    alert(data.message);
                    window.location.reload();

                } catch (error) {
                    this.errorMessage = error.message;
                } finally {
                    this.isSubmitting = false;
                }
            },

            async submitAddParticipants() {
                this.isSubmitting = true;
                this.errorMessage = '';

                try {
                    const response = await fetch(`/dashboard/history/${this.selectedTx.id}/add-participants`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.getCsrfToken(),
                        },
                        body: JSON.stringify(this.addPaxForm),
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memproses penambahan peserta.');
                    }

                    this.showAddParticipantsModal = false;
                    this.paySnap(data.snap_token);

                } catch (error) {
                    this.errorMessage = error.message;
                } finally {
                    this.isSubmitting = false;
                }
            },

            notify(type, message) {
                if (typeof window.showToast === 'function') {
                    window.showToast(message, type);
                    return;
                }
                clearTimeout(this.toastTimer);
                this.toast = { show: true, type, message };
                this.toastTimer = setTimeout(() => {
                    this.toast.show = false;
                }, 4500);
            },

            async changePaymentMethod(txId) {
                if (this.changingMethodId !== null) return;
                this.changingMethodId = txId;

                try {
                    const response = await fetch(`/dashboard/history/${txId}/change-payment-method`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.getCsrfToken(),
                        },
                        body: JSON.stringify({}),
                    });

                    let data = {};
                    try {
                        data = await response.json();
                    } catch (_) {
                        data = {};
                    }

                    if (response.status === 409 && data.already_settled) {
                        this.notify('success', data.message || 'Pembayaran sudah diterima! Memuat ulang...');
                        setTimeout(() => window.location.reload(), 1200);
                        return;
                    }

                    if (!response.ok || !data.success) {
                        this.notify('error', data.message || 'Gagal mengganti metode pembayaran.');
                        return;
                    }

                    if (data.snap_token) {
                        this.liveTokens[txId] = data.snap_token;
                    }
                    if (typeof data.changes_remaining === 'number') {
                        this.liveRemainingChanges[txId] = data.changes_remaining;
                    }

                    this.notify('success', data.message || 'Silakan pilih metode pembayaran baru.');
                    this.paySnap(data.snap_token);
                } catch (error) {
                    this.notify('error', error.message || 'Terjadi gangguan koneksi saat mengganti metode pembayaran.');
                } finally {
                    this.changingMethodId = null;
                }
            },

            paySnap(snapToken) {
                const self = this;
                if (window.snap && typeof window.snap.pay === 'function') {
                    window.snap.pay(snapToken, {
                        onSuccess: function(result) {
                            self.notify('success', 'Pembayaran berhasil dikonfirmasi!');
                            setTimeout(() => window.location.reload(), 800);
                        },
                        onPending: function(result) {
                            self.notify('warning', 'Pembayaran menunggu penyelesaian. Anda bisa mengganti metode jika salah pilih.');
                            setTimeout(() => window.location.reload(), 1000);
                        },
                        onError: function(result) {
                            self.notify('error', 'Pembayaran gagal diproses. Silakan coba lagi atau ganti metode.');
                        },
                        onClose: function() {
                            window.location.reload();
                        }
                    });
                } else {
                    self.notify('error', 'Sistem pembayaran belum siap. Silakan refresh halaman.');
                }
            }
        }));
    });
</script>
@endpush
