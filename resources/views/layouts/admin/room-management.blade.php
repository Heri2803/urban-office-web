{{-- resources/views/admin/rooms.blade.php --}}
@extends('layouts.admin')

@section('title', 'Room & Space Management')

@section('content')
<div x-data="roomManagement()" x-init="init()" class="space-y-4 md:space-y-6 pb-20 md:pb-6 max-w-full overflow-hidden">

    {{-- Page Header dengan Refresh Button --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-800 truncate">🏢 Room & Space Management</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">Kelola ketersediaan ruangan kamar dan status operasional area kerja cabang</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {{-- Branch Selector for Bypass Users (Finance & Superadmin) --}}
            <template x-if="canBypass">
                <div class="flex items-center gap-1.5 bg-white px-3 py-1.5 rounded-lg border shadow-sm transition-all"
                     :class="!selectedBranchId ? 'border-amber-400 bg-amber-50/50 ring-2 ring-amber-200' : 'border-gray-200'">
                    <span class="text-sm">🏢</span>
                    <label class="text-xs font-semibold text-gray-600 hidden sm:inline">Cabang:</label>
                    <select x-model="selectedBranchId" @change="onBranchChange()" class="text-xs font-semibold text-gray-800 bg-transparent border-0 focus:ring-0 cursor-pointer pr-5 py-0.5">
                        <option value="">-- Pilih Cabang --</option>
                        @foreach($locations ?? [] as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </template>
            @if(auth()->user() && auth()->user()->location_id && auth()->user()->role !== 'finance' && auth()->user()->role !== 'superadmin')
                <div class="flex items-center gap-1.5 bg-blue-50 text-blue-700 border border-blue-200 px-3 py-1.5 rounded-lg text-xs font-semibold">
                    <span>🏢</span>
                    <span>{{ auth()->user()->location->name ?? 'Cabang Terdaftar' }}</span>
                </div>
            @endif

            {{-- Refresh Button --}}
            <button
                @click="manualRefresh()"
                :disabled="isLoading"
                :class="isLoading ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-600'"
                class="px-3.5 py-2 bg-gray-500 text-white rounded-lg transition text-xs sm:text-sm font-medium flex items-center justify-center gap-2 whitespace-nowrap"
            >
                <svg x-show="!isLoading" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <svg x-show="isLoading" class="animate-spin w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span class="hidden sm:inline" x-text="isLoading ? 'Loading...' : 'Refresh'"></span>
            </button>

            {{-- Add Room Button (Hanya untuk ruangan dedicated, disembunyikan saat di tab komunal) --}}
            <button
                x-show="!isCommunalTabActive()"
                @click="openAddModal()"
                class="px-3.5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs sm:text-sm font-medium flex items-center justify-center gap-1.5 whitespace-nowrap"
            >
                <span>➕</span>
                <span class="hidden sm:inline">Add New Room</span>
                <span class="sm:hidden">Add Room</span>
            </button>
        </div>
    </div>

    {{-- Loading State --}}
    <div x-show="isLoading" class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
        <div class="flex flex-col items-center justify-center space-y-3">
            <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="text-gray-600 font-medium">Loading room data...</p>
            <p class="text-sm text-gray-500">Fetching real-time status from bookings</p>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div x-show="!isLoading" class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 mb-1">Total Rooms</p>
                    <p class="text-xl sm:text-2xl font-bold text-gray-800" x-text="stats.total"></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-lg flex items-center justify-center text-xl sm:text-2xl flex-shrink-0">
                    🏢
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 mb-1">Available</p>
                    <p class="text-xl sm:text-2xl font-bold text-green-600" x-text="stats.available"></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-100 rounded-lg flex items-center justify-center text-xl sm:text-2xl flex-shrink-0">
                    ✅
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 mb-1">Occupied</p>
                    <p class="text-xl sm:text-2xl font-bold text-red-600" x-text="stats.occupied"></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-red-100 rounded-lg flex items-center justify-center text-xl sm:text-2xl flex-shrink-0">
                    🔴
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 mb-1">Booked</p>
                    <p class="text-xl sm:text-2xl font-bold text-purple-600" x-text="stats.booked"></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-purple-100 rounded-lg flex items-center justify-center text-xl sm:text-2xl flex-shrink-0">
                    📅
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 mb-1">Maintenance</p>
                    <p class="text-xl sm:text-2xl font-bold text-yellow-600" x-text="stats.maintenance"></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-yellow-100 rounded-lg flex items-center justify-center text-xl sm:text-2xl flex-shrink-0">
                    🔧
                </div>
            </div>
        </div>
    </div>

    {{-- Callout untuk Role Bypass jika belum memilih cabang --}}
    <div x-show="canBypass && !selectedBranchId" class="p-4 sm:p-5 bg-amber-50 border-2 border-dashed border-amber-300 rounded-xl text-center shadow-sm">
        <div class="flex flex-col items-center justify-center">
            <span class="text-3xl mb-1.5">🏢</span>
            <h3 class="text-sm sm:text-base font-bold text-amber-900">Silakan Pilih Lokasi Cabang Terlebih Dahulu</h3>
            <p class="text-xs text-amber-700 mt-1 max-w-lg">
                Gunakan dropdown <strong>"Cabang"</strong> di sudut kanan atas untuk melihat daftar kamar, jadwal pesanan, dan mengaktifkan / menonaktifkan status operasional layanan di cabang tersebut.
            </p>
        </div>
    </div>

    {{-- Service Tabs --}}
    <div x-show="!isLoading" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        {{-- Tab Headers with Slider Navigation Controls --}}
        <div class="relative border-b border-gray-200 bg-gray-50/70 flex items-center">
            {{-- Left Scroll Arrow Button --}}
            <button
                type="button"
                @click="scrollTabs('left')"
                x-show="showLeftScroll"
                x-transition
                class="absolute left-0 z-10 h-full px-2 bg-gradient-to-r from-white via-white/90 to-transparent text-gray-600 hover:text-blue-600 flex items-center justify-center transition focus:outline-none"
                aria-label="Geser ke kiri"
            >
                <div class="w-7 h-7 rounded-full bg-white shadow-md border border-gray-200 flex items-center justify-center text-xs hover:bg-blue-50 hover:border-blue-400">
                    ◀
                </div>
            </button>

            {{-- Tabs Scrollable Container --}}
            <div
                x-ref="tabContainer"
                @scroll.passive="checkTabScroll()"
                class="overflow-x-auto scrollbar-hide scroll-smooth w-full px-1 py-1.5"
            >
                <nav class="flex items-center space-x-1.5 sm:space-x-2 min-w-max px-2">
                    {{-- 0. Tab Master "Semua Jadwal" --}}
                    <button
                        @click="activeTab = 'all'; scrollActiveTabIntoView($event.currentTarget)"
                        :class="activeTab === 'all' 
                            ? 'bg-blue-600 text-white shadow-sm font-semibold' 
                            : 'bg-white text-gray-700 hover:bg-gray-100 hover:text-gray-900 border border-gray-200/80 font-medium'"
                        class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition-all flex items-center gap-2 flex-shrink-0"
                    >
                        <span>📋</span>
                        <span>Semua Jadwal</span>
                        <span
                            class="px-2 py-0.5 text-xs rounded-full font-bold transition-all"
                            :class="activeTab === 'all' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-700 border border-gray-200'"
                            x-text="allOrders.length"
                        ></span>
                    </button>

                    <template x-for="service in services" :key="service.id">
                        <button
                            @click="activeTab = service.id; scrollActiveTabIntoView($event.currentTarget)"
                            :class="activeTab === service.id 
                                ? 'bg-blue-600 text-white shadow-sm font-semibold' 
                                : 'bg-white text-gray-700 hover:bg-gray-100 hover:text-gray-900 border border-gray-200/80 font-medium'"
                            class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition-all flex items-center gap-2 flex-shrink-0"
                        >
                            <span x-text="service.icon"></span>
                            <span x-text="service.name"></span>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full font-bold transition-all"
                                :class="activeTab === service.id 
                                    ? 'bg-white/20 text-white' 
                                    : (service.isCommunal 
                                        ? (getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-100 text-green-700 border border-green-300' : 'bg-red-100 text-red-700 border border-red-300')
                                        : (getServiceStatus(service.roomTypeId)?.is_active === false ? 'bg-red-100 text-red-700 border border-red-300' : 'bg-gray-100 text-gray-700 border border-gray-200'))"
                                x-text="service.isCommunal ? (getServiceStatus(service.roomTypeId)?.is_active ? 'ON' : 'OFF') : (getServiceStatus(service.roomTypeId)?.is_active === false ? `${getRoomCount(service.id)} (OFF)` : getRoomCount(service.id))"
                            ></span>
                        </button>
                    </template>
                </nav>
            </div>

            {{-- Right Scroll Arrow Button --}}
            <button
                type="button"
                @click="scrollTabs('right')"
                x-show="showRightScroll"
                x-transition
                class="absolute right-0 z-10 h-full px-2 bg-gradient-to-l from-white via-white/90 to-transparent text-gray-600 hover:text-blue-600 flex items-center justify-center transition focus:outline-none"
                aria-label="Geser ke kanan"
            >
                <div class="w-7 h-7 rounded-full bg-white shadow-md border border-gray-200 flex items-center justify-center text-xs hover:bg-blue-50 hover:border-blue-400">
                    ▶
                </div>
            </button>
        </div>

        {{-- Tab Content --}}
        <div class="p-3 sm:p-4 md:p-6">

            {{-- 0. MASTER VIEW: TAB "SEMUA JADWAL" (HANYA INFORMASI JADWAL CABANG) --}}
            <div x-show="activeTab === 'all'" x-transition>
                <div class="space-y-6">

                    {{-- 3 Ringkasan Stat Cards Global Cabang --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-5">
                        {{-- 1. Total Tamu / Sewa Aktif --}}
                        <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between">
                                    <p class="text-xs text-gray-500 font-medium">Total Tamu / Sewa Aktif</p>
                                    <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                                          :class="allActiveNowCount > 0 ? 'bg-red-100 text-red-700 animate-pulse' : 'bg-gray-100 text-gray-600'"
                                          x-text="allActiveNowCount > 0 ? 'Sedang Berjalan' : 'Kosong'">
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <p class="text-2xl font-bold text-gray-800" x-text="allActiveNowCount"></p>
                                    <span class="text-xs text-gray-500">tamu / ruangan aktif saat ini</span>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-500">
                                <template x-if="allActiveNowCount > 0">
                                    <p class="text-red-600 font-medium">🔴 Ada aktivitas sewa berjalan di cabang saat ini</p>
                                </template>
                                <template x-if="allActiveNowCount === 0">
                                    <p class="text-gray-400">Tidak ada sewa aktif saat ini</p>
                                </template>
                            </div>
                        </div>

                        {{-- 2. Total Reservasi Hari Ini --}}
                        <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between">
                                    <p class="text-xs text-gray-500 font-medium">Total Reservasi Hari Ini</p>
                                    <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                                          :class="allTodayBookingsCount > 0 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'"
                                          x-text="allTodayBookingsCount > 0 ? 'Ada Jadwal' : 'Kosong'">
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <p class="text-2xl font-bold text-blue-600" x-text="allTodayBookingsCount"></p>
                                    <span class="text-xs text-gray-500">booking di seluruh layanan</span>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-500">
                                <template x-if="allTodayBookingsCount > 0">
                                    <p class="text-green-600 font-medium">👥 Terjadwal untuk hari ini di cabang ini</p>
                                </template>
                                <template x-if="allTodayBookingsCount === 0">
                                    <p class="text-gray-400">Tidak ada jadwal hari ini</p>
                                </template>
                            </div>
                        </div>

                        {{-- 3. Total Booking Mendatang --}}
                        <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between">
                                    <p class="text-xs text-gray-500 font-medium">Total Booking Mendatang</p>
                                    <span class="text-xs px-2 py-0.5 rounded-full font-bold bg-purple-100 text-purple-700"
                                          x-text="`+${allUpcomingBookingsCount} Order`">
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <p class="text-2xl font-bold text-purple-700" x-text="allUpcomingBookingsCount"></p>
                                    <span class="text-xs text-gray-500">reservasi mendatang</span>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-400">
                                Gabungan seluruh layanan di cabang ini
                            </div>
                        </div>
                    </div>

                    {{-- Panel Tabel Master Seluruh Jadwal & Antrean di Cabang Ini --}}
                    <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-3 border-b border-gray-100 gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xl">📋</span>
                                <div>
                                    <h3 class="text-sm sm:text-base font-bold text-gray-800">
                                        Jadwal & Antrean Booking Terjadwal di Cabang Ini (Semua Layanan)
                                    </h3>
                                    <p class="text-xs text-gray-500 hidden sm:block">
                                        Daftar seluruh transaksi aktif dan reservasi mendatang yang terdaftar di lokasi cabang ini
                                    </p>
                                </div>
                            </div>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 self-start sm:self-auto"
                                  x-text="`${allOrders.length} pesanan aktif/mendatang`">
                            </span>
                        </div>

                        {{-- Table Master Pesanan --}}
                        <template x-if="allOrders.length > 0">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="bg-gray-50 text-gray-600 font-semibold border-b border-gray-200">
                                            <th class="py-2.5 px-3 rounded-l-lg">Layanan & Ruangan</th>
                                            <th class="py-2.5 px-3">Tanggal & Jam</th>
                                            <th class="py-2.5 px-3">Nama Pemesan</th>
                                            <th class="py-2.5 px-3">Paket & Durasi</th>
                                            <th class="py-2.5 px-3 text-center">Pax</th>
                                            <th class="py-2.5 px-3 text-center rounded-r-lg">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <template x-for="order in allOrders" :key="order.service_id + '-' + order.id">
                                            <tr class="hover:bg-gray-50/70 transition-colors">
                                                {{-- Layanan & Ruangan --}}
                                                <td class="py-3 px-3">
                                                    <div class="flex items-center gap-1.5">
                                                        <span x-text="order.service_icon"></span>
                                                        <span class="font-bold text-gray-900" x-text="order.service_name"></span>
                                                    </div>
                                                    <template x-if="order.room_number">
                                                        <p class="text-[11px] font-semibold text-blue-600 mt-0.5" x-text="'Room ' + order.room_number"></p>
                                                    </template>
                                                    <template x-if="!order.room_number && !order.is_communal && order.room_id">
                                                        <p class="text-[11px] font-semibold text-blue-600 mt-0.5" x-text="'Unit #' + order.room_id"></p>
                                                    </template>
                                                    <template x-if="order.is_communal">
                                                        <p class="text-[10px] text-gray-400 mt-0.5">Layanan Komunal</p>
                                                    </template>
                                                </td>

                                                {{-- Tanggal & Waktu --}}
                                                <td class="py-3 px-3">
                                                    <div class="flex items-center gap-1.5">
                                                        <template x-if="order.is_active_now">
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700 border border-red-200">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1 animate-pulse"></span>
                                                                Aktif
                                                            </span>
                                                        </template>
                                                        <template x-if="!order.is_active_now && order.is_today">
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 border border-green-200">
                                                                Hari Ini
                                                            </span>
                                                        </template>
                                                        <template x-if="!order.is_active_now && !order.is_today">
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200">
                                                                Mendatang
                                                            </span>
                                                        </template>
                                                        <span class="font-semibold text-gray-800" x-text="order.booking_date"></span>
                                                    </div>
                                                    <p class="text-[11px] text-gray-500 mt-0.5" x-text="`${order.start_time} - ${order.end_time}`"></p>
                                                </td>

                                                {{-- Nama Pemesan --}}
                                                <td class="py-3 px-3">
                                                    <p class="font-semibold text-gray-800" x-text="order.customer_name"></p>
                                                    <p class="text-[11px] text-gray-400 mt-0.5" x-text="order.phone || order.order_id"></p>
                                                </td>

                                                {{-- Paket & Durasi --}}
                                                <td class="py-3 px-3">
                                                    <span class="inline-block font-medium text-gray-800 bg-gray-100 px-2 py-0.5 rounded text-[11px]" x-text="order.duration_text"></span>
                                                    <p class="text-[11px] text-gray-500 mt-0.5 truncate max-w-[180px]" x-text="order.period_text" :title="order.period_text"></p>
                                                </td>

                                                {{-- Pax --}}
                                                <td class="py-3 px-3 text-center">
                                                    <span class="font-bold text-gray-700" x-text="order.pax"></span>
                                                    <span class="text-[10px] text-gray-400">org</span>
                                                </td>

                                                {{-- Status --}}
                                                <td class="py-3 px-3 text-center">
                                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                                          :class="order.status === 'settlement' ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                                                          x-text="order.status">
                                                    </span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>

                        {{-- Empty State jika belum ada booking sama sekali --}}
                        <template x-if="allOrders.length === 0">
                            <div class="py-10 text-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                <span class="text-3xl block mb-2">📅</span>
                                <p class="text-xs sm:text-sm font-semibold text-gray-600">
                                    Belum Ada Antrean / Booking Terjadwal di Cabang Ini
                                </p>
                                <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">
                                    Tidak ada pesanan aktif atau reservasi mendatang untuk seluruh layanan di cabang ini.
                                </p>
                            </div>
                        </template>
                    </div>

                </div>
            </div>

            <template x-for="service in services" :key="service.id">
                <div x-show="activeTab === service.id" x-transition>

                    {{-- 1. COMMUNAL & EVENT SERVICES (COWORKING SPACE & EVENT SPACE) --}}
                    <template x-if="service.isCommunal">
                        <div class="py-4">
                            <div class="max-w-3xl mx-auto bg-white rounded-2xl border-2 p-5 sm:p-8 shadow-sm transition-all"
                                 :class="getServiceStatus(service.roomTypeId)?.is_active ? 'border-green-300 bg-gradient-to-br from-white to-green-50/40' : 'border-red-300 bg-gradient-to-br from-white to-red-50/40'">
                                
                                {{-- Header Status & Toggle Switch --}}
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-gray-200">
                                    <div class="flex items-center gap-4">
                                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-3xl shadow-sm"
                                             :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                                             x-text="service.icon">
                                        </div>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2.5">
                                                <h2 class="text-xl sm:text-2xl font-bold text-gray-800" x-text="service.name"></h2>
                                                
                                                {{-- Status Badge --}}
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold tracking-wide uppercase shadow-sm"
                                                      :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-red-100 text-red-800 border border-red-300'">
                                                    <span class="w-2 h-2 rounded-full mr-1.5"
                                                          :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-500 animate-pulse' : 'bg-red-500'"></span>
                                                    <span x-text="getServiceStatus(service.roomTypeId)?.is_active ? 'Menerima Booking (ON)' : 'Tutup Sementara (OFF)'"></span>
                                                </span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                                                Atur ketersediaan akses dan booking pelanggan untuk <span class="font-semibold text-gray-700" x-text="service.name"></span> di cabang ini.
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Switch Button Control --}}
                                    <div class="flex items-center gap-3 self-end sm:self-center bg-gray-50 px-4 py-2 rounded-xl border border-gray-200">
                                        <div class="text-right">
                                            <p class="text-xs text-gray-500">Status Cabang</p>
                                            <p class="text-sm font-bold"
                                               :class="getServiceStatus(service.roomTypeId)?.is_active ? 'text-green-600' : 'text-red-600'"
                                               x-text="getServiceStatus(service.roomTypeId)?.is_active ? 'AKTIF (ON)' : 'NON-AKTIF (OFF)'">
                                            </p>
                                        </div>
                                        <button type="button"
                                                @click="toggleCommunalService(service)"
                                                :disabled="isTogglingService"
                                                class="relative inline-flex h-8 w-16 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2"
                                                :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-600' : 'bg-gray-300'">
                                            <span class="sr-only">Toggle Status</span>
                                            <span aria-hidden="true" 
                                                  class="pointer-events-none inline-block h-7 w-7 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                                                  :class="getServiceStatus(service.roomTypeId)?.is_active ? 'translate-x-8' : 'translate-x-0'">
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Ringkasan Info & Statistik Tamu Cabang --}}
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 my-6">
                                    {{-- Tamu Aktif Saat Ini --}}
                                    <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs text-gray-500 font-medium">Tamu Aktif Sekarang</p>
                                                <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                                                      :class="(getServiceStatus(service.roomTypeId)?.active_now_count ?? 0) > 0 ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600'"
                                                      x-text="(getServiceStatus(service.roomTypeId)?.active_now_count ?? 0) > 0 ? 'Sedang Digunakan' : 'Kosong'">
                                                </span>
                                            </div>
                                            <div class="flex items-baseline gap-2 mt-1">
                                                <p class="text-2xl font-bold text-gray-800" x-text="getServiceStatus(service.roomTypeId)?.active_now_count ?? 0"></p>
                                                <span class="text-xs text-gray-500">tamu / sesi</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 text-xs">
                                            <template x-if="(getServiceStatus(service.roomTypeId)?.active_now_count ?? 0) > 0">
                                                <p class="text-red-600 font-medium flex items-center gap-1">
                                                    <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> Tamu sedang berada di lokasi
                                                </p>
                                            </template>
                                            <template x-if="(getServiceStatus(service.roomTypeId)?.active_now_count ?? 0) === 0">
                                                <p class="text-gray-400">Tidak ada tamu komunal aktif saat ini</p>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Booking Hari Ini --}}
                                    <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs text-gray-500 font-medium">Reservasi Hari Ini</p>
                                                <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                                                      :class="(getServiceStatus(service.roomTypeId)?.today_bookings_count ?? 0) > 0 ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                                                      x-text="(getServiceStatus(service.roomTypeId)?.today_bookings_count ?? 0) > 0 ? 'Ada Jadwal' : 'Kosong'">
                                                </span>
                                            </div>
                                            <div class="flex items-baseline gap-2 mt-1">
                                                <p class="text-2xl font-bold text-blue-600" x-text="getServiceStatus(service.roomTypeId)?.today_bookings_count ?? 0"></p>
                                                <span class="text-xs text-gray-500">booking</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-500">
                                            <template x-if="(getServiceStatus(service.roomTypeId)?.today_bookings_count ?? 0) > 0">
                                                <p class="text-green-600 font-medium">👥 Terjadwal untuk hari ini</p>
                                            </template>
                                            <template x-if="(getServiceStatus(service.roomTypeId)?.today_bookings_count ?? 0) === 0">
                                                <p class="text-gray-400">Tidak ada jadwal hari ini</p>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Booking Mendatang --}}
                                    <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs text-gray-500 font-medium">Booking Mendatang</p>
                                                <span class="text-xs px-2 py-0.5 rounded-full font-bold bg-purple-100 text-purple-700"
                                                      x-text="`+${getServiceStatus(service.roomTypeId)?.upcoming_bookings_count ?? 0} Order`">
                                                </span>
                                            </div>
                                            <div class="flex items-baseline gap-2 mt-1">
                                                <p class="text-2xl font-bold text-purple-700" x-text="getServiceStatus(service.roomTypeId)?.upcoming_bookings_count ?? 0"></p>
                                                <span class="text-xs text-gray-500">reservasi mendatang</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-400">
                                            Update: <span x-text="getServiceStatus(service.roomTypeId)?.last_updated ?? '-'"></span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Daftar Order / Booking Terjadwal di Cabang Ini --}}
                                <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm mb-6">
                                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100">
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg">📋</span>
                                            <h3 class="text-sm sm:text-base font-bold text-gray-800">
                                                Jadwal & Antrean Booking Terjadwal di Cabang Ini
                                            </h3>
                                        </div>
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200"
                                              x-text="`${getServiceStatus(service.roomTypeId)?.orders?.length ?? 0} pesanan aktif/mendatang`">
                                        </span>
                                    </div>

                                    {{-- List / Table Pesanan --}}
                                    <template x-if="(getServiceStatus(service.roomTypeId)?.orders?.length ?? 0) > 0">
                                        <div class="overflow-x-auto">
                                            <table class="w-full text-left text-xs">
                                                <thead>
                                                    <tr class="bg-gray-50 text-gray-600 font-semibold border-b border-gray-200">
                                                        <th class="py-2.5 px-3 rounded-l-lg">Tanggal & Jam</th>
                                                        <th class="py-2.5 px-3">Nama Pemesan</th>
                                                        <th class="py-2.5 px-3">Paket & Durasi</th>
                                                        <th class="py-2.5 px-3 text-center">Pax</th>
                                                        <th class="py-2.5 px-3 text-center rounded-r-lg">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    <template x-for="order in getServiceStatus(service.roomTypeId)?.orders" :key="order.id">
                                                        <tr class="hover:bg-gray-50/70 transition-colors">
                                                            {{-- Tanggal & Waktu --}}
                                                            <td class="py-3 px-3">
                                                                <div class="flex items-center gap-1.5">
                                                                    <template x-if="order.is_active_now">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700 border border-red-200">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1 animate-pulse"></span>
                                                                            Aktif
                                                                        </span>
                                                                    </template>
                                                                    <template x-if="!order.is_active_now && order.is_today">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 border border-green-200">
                                                                            Hari Ini
                                                                        </span>
                                                                    </template>
                                                                    <template x-if="!order.is_active_now && !order.is_today">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200">
                                                                            Mendatang
                                                                        </span>
                                                                    </template>
                                                                    <span class="font-semibold text-gray-800" x-text="order.booking_date"></span>
                                                                </div>
                                                                <p class="text-[11px] text-gray-500 mt-0.5" x-text="`${order.start_time} - ${order.end_time}`"></p>
                                                            </td>

                                                            {{-- Nama Pemesan --}}
                                                            <td class="py-3 px-3">
                                                                <p class="font-semibold text-gray-800" x-text="order.customer_name"></p>
                                                                <p class="text-[11px] text-gray-400 mt-0.5" x-text="order.phone || order.order_id"></p>
                                                            </td>

                                                            {{-- Paket & Durasi --}}
                                                            <td class="py-3 px-3">
                                                                <span class="inline-block font-medium text-gray-800 bg-gray-100 px-2 py-0.5 rounded text-[11px]" x-text="order.duration_text"></span>
                                                                <p class="text-[11px] text-gray-500 mt-0.5 truncate max-w-[180px]" x-text="order.period_text" :title="order.period_text"></p>
                                                            </td>

                                                            {{-- Pax --}}
                                                            <td class="py-3 px-3 text-center">
                                                                <span class="font-bold text-gray-700" x-text="order.pax"></span>
                                                                <span class="text-[10px] text-gray-400">org</span>
                                                            </td>

                                                            {{-- Status --}}
                                                            <td class="py-3 px-3 text-center">
                                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                                                      :class="order.status === 'settlement' ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                                                                      x-text="order.status">
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </template>

                                    {{-- Empty State jika tidak ada booking --}}
                                    <template x-if="(getServiceStatus(service.roomTypeId)?.orders?.length ?? 0) === 0">
                                        <div class="py-8 text-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                            <span class="text-3xl block mb-2">📅</span>
                                            <p class="text-xs sm:text-sm font-semibold text-gray-600">
                                                Belum Ada Antrean / Booking Terjadwal
                                            </p>
                                            <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">
                                                Tidak ada pesanan aktif atau reservasi mendatang untuk <span x-text="service.name"></span> di cabang ini.
                                            </p>
                                        </div>
                                    </template>
                                </div>

                                {{-- Alert box jika NON-AKTIF --}}
                                <div x-show="!getServiceStatus(service.roomTypeId)?.is_active" class="p-4 bg-red-100/70 border border-red-200 rounded-xl">
                                    <div class="flex items-start gap-3">
                                        <span class="text-red-600 text-xl">⚠️</span>
                                        <div>
                                            <p class="text-xs font-bold text-red-800 uppercase tracking-wider">Layanan Sedang Ditutup / Non-Aktif:</p>
                                            <p class="text-sm font-medium text-red-700 mt-0.5" x-text="getServiceStatus(service.roomTypeId)?.reason || 'Tidak ada alasan spesifik'"></p>
                                            <p class="text-xs text-red-600 mt-1.5">
                                                * Pelanggan tidak akan dapat memilih atau memesan layanan ini pada form booking online maupun walk-in sampai status diaktifkan kembali.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {{-- Alert box jika AKTIF --}}
                                <div x-show="getServiceStatus(service.roomTypeId)?.is_active" class="p-4 bg-green-100/70 border border-green-200 rounded-xl">
                                    <div class="flex items-start gap-3">
                                        <span class="text-green-600 text-xl">✅</span>
                                        <div>
                                            <p class="text-xs font-bold text-green-800 uppercase tracking-wider">Layanan Terbuka & Menerima Pemesanan</p>
                                            <p class="text-xs text-green-700 mt-0.5">
                                                Pelanggan dapat memesan layanan <strong x-text="service.name"></strong> secara normal di lokasi cabang ini.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </template>

                    {{-- 2. DEDICATED ROOMS (MEETING ROOM, PRIVATE OFFICE, SHARING ROOM) - HYBRID / BERTINGKAT LAYOUT --}}
                    <template x-if="!service.isCommunal">
                        <div class="space-y-6">

                            {{-- MASTER SERVICE STATUS BAR (TOGGLE ON/OFF UNTUK SELURUH CABANG) --}}
                            <div class="bg-white rounded-xl border-2 p-4 sm:p-5 shadow-sm transition-all"
                                 :class="getServiceStatus(service.roomTypeId)?.is_active ? 'border-green-200 bg-gradient-to-r from-white via-green-50/20 to-white' : 'border-red-300 bg-gradient-to-r from-white via-red-50/30 to-white'">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shadow-sm flex-shrink-0"
                                             :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                                             x-text="service.icon">
                                        </div>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-base sm:text-lg font-bold text-gray-800">
                                                    Status Layanan <span x-text="service.name"></span> Cabang
                                                </h3>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wide shadow-sm"
                                                      :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-red-100 text-red-800 border border-red-300'">
                                                    <span class="w-2 h-2 rounded-full mr-1.5" :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-500 animate-pulse' : 'bg-red-500'"></span>
                                                    <span x-text="getServiceStatus(service.roomTypeId)?.is_active ? 'Buka / Menerima Booking (ON)' : 'Tutup Sementara (OFF)'"></span>
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <template x-if="getServiceStatus(service.roomTypeId)?.is_active">
                                                    <span>Layanan ini aktif menerima booking di cabang ini. Ketersediaan per-unit dapat diatur di bawah.</span>
                                                </template>
                                                <template x-if="!getServiceStatus(service.roomTypeId)?.is_active">
                                                    <span class="text-red-600 font-semibold" x-text="`Layanan ditutup di cabang: ${getServiceStatus(service.roomTypeId)?.reason || 'Tutup sementara oleh admin'}`"></span>
                                                </template>
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Switch Button Control --}}
                                    <div class="flex items-center gap-3 self-end sm:self-center bg-gray-50 px-3.5 py-2 rounded-xl border border-gray-200">
                                        <div class="text-right">
                                            <p class="text-[11px] text-gray-500">Master Toggle</p>
                                            <p class="text-xs font-bold"
                                               :class="getServiceStatus(service.roomTypeId)?.is_active ? 'text-green-600' : 'text-red-600'"
                                               x-text="getServiceStatus(service.roomTypeId)?.is_active ? 'AKTIF (ON)' : 'NON-AKTIF (OFF)'">
                                            </p>
                                        </div>
                                        <button type="button"
                                                @click="toggleService(service)"
                                                :disabled="isTogglingService"
                                                class="relative inline-flex h-7 w-14 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                                :class="getServiceStatus(service.roomTypeId)?.is_active ? 'bg-green-600' : 'bg-gray-300'">
                                            <span class="sr-only">Toggle Status</span>
                                            <span aria-hidden="true" 
                                                  class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                                                  :class="getServiceStatus(service.roomTypeId)?.is_active ? 'translate-x-7' : 'translate-x-0'">
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- SECTION 1 (ATAS): STATISTIK & JADWAL ANTREAN BOOKING TERJADWAL --}}
                            <div>
                                {{-- 3 Stat Cards Ringkasan --}}
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-5">
                                    {{-- Sewa Aktif Sekarang --}}
                                    <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs text-gray-500 font-medium">Sewa Aktif Sekarang</p>
                                                <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                                                      :class="(getServiceStatus(service.id)?.active_now_count ?? 0) > 0 ? 'bg-red-100 text-red-700 animate-pulse' : 'bg-gray-100 text-gray-600'"
                                                      x-text="(getServiceStatus(service.id)?.active_now_count ?? 0) > 0 ? 'Sedang Digunakan' : 'Kosong'">
                                                </span>
                                            </div>
                                            <div class="flex items-baseline gap-2 mt-1">
                                                <p class="text-2xl font-bold text-gray-800" x-text="getServiceStatus(service.id)?.active_now_count ?? 0"></p>
                                                <span class="text-xs text-gray-500">ruangan aktif</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-500">
                                            <template x-if="(getServiceStatus(service.id)?.active_now_count ?? 0) > 0">
                                                <p class="text-red-600 font-medium">🔴 Ada ruangan sedang disewa saat ini</p>
                                            </template>
                                            <template x-if="(getServiceStatus(service.id)?.active_now_count ?? 0) === 0">
                                                <p class="text-gray-400">Tidak ada sewa aktif saat ini</p>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Reservasi Hari Ini --}}
                                    <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs text-gray-500 font-medium">Reservasi Hari Ini</p>
                                                <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                                                      :class="(getServiceStatus(service.id)?.today_bookings_count ?? 0) > 0 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'"
                                                      x-text="(getServiceStatus(service.id)?.today_bookings_count ?? 0) > 0 ? 'Ada Jadwal' : 'Kosong'">
                                                </span>
                                            </div>
                                            <div class="flex items-baseline gap-2 mt-1">
                                                <p class="text-2xl font-bold text-blue-600" x-text="getServiceStatus(service.id)?.today_bookings_count ?? 0"></p>
                                                <span class="text-xs text-gray-500">booking</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-500">
                                            <template x-if="(getServiceStatus(service.id)?.today_bookings_count ?? 0) > 0">
                                                <p class="text-green-600 font-medium">👥 Terjadwal untuk hari ini</p>
                                            </template>
                                            <template x-if="(getServiceStatus(service.id)?.today_bookings_count ?? 0) === 0">
                                                <p class="text-gray-400">Tidak ada jadwal hari ini</p>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Booking Mendatang --}}
                                    <div class="bg-white/90 rounded-xl p-4 border border-gray-200 shadow-sm flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs text-gray-500 font-medium">Booking Mendatang</p>
                                                <span class="text-xs px-2 py-0.5 rounded-full font-bold bg-purple-100 text-purple-700"
                                                      x-text="`+${getServiceStatus(service.id)?.upcoming_bookings_count ?? 0} Order`">
                                                </span>
                                            </div>
                                            <div class="flex items-baseline gap-2 mt-1">
                                                <p class="text-2xl font-bold text-purple-700" x-text="getServiceStatus(service.id)?.upcoming_bookings_count ?? 0"></p>
                                                <span class="text-xs text-gray-500">reservasi mendatang</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-400">
                                            Update: <span x-text="getServiceStatus(service.id)?.last_updated ?? '-'"></span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Daftar Order / Booking Terjadwal di Cabang Ini --}}
                                <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm">
                                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100">
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg">📋</span>
                                            <div>
                                                <h3 class="text-sm sm:text-base font-bold text-gray-800">
                                                    Jadwal & Antrean Booking Terjadwal di Cabang Ini
                                                </h3>
                                                <p class="text-xs text-gray-500 hidden sm:block">
                                                    Daftar transaksi aktif dan reservasi mendatang untuk layanan <span class="font-semibold text-gray-700" x-text="service.name"></span>
                                                </p>
                                            </div>
                                        </div>
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200"
                                              x-text="`${getServiceStatus(service.id)?.orders?.length ?? 0} pesanan aktif/mendatang`">
                                        </span>
                                    </div>

                                    {{-- List / Table Pesanan --}}
                                    <template x-if="(getServiceStatus(service.id)?.orders?.length ?? 0) > 0">
                                        <div class="overflow-x-auto">
                                            <table class="w-full text-left text-xs">
                                                <thead>
                                                    <tr class="bg-gray-50 text-gray-600 font-semibold border-b border-gray-200">
                                                        <th class="py-2.5 px-3 rounded-l-lg">Ruangan</th>
                                                        <th class="py-2.5 px-3">Tanggal & Jam</th>
                                                        <th class="py-2.5 px-3">Nama Pemesan</th>
                                                        <th class="py-2.5 px-3">Paket & Durasi</th>
                                                        <th class="py-2.5 px-3 text-center">Pax</th>
                                                        <th class="py-2.5 px-3 text-center rounded-r-lg">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    <template x-for="order in getServiceStatus(service.id)?.orders" :key="order.id">
                                                        <tr class="hover:bg-gray-50/70 transition-colors">
                                                            {{-- Ruangan / Unit --}}
                                                            <td class="py-3 px-3 font-bold text-gray-900">
                                                                <div class="flex items-center gap-1.5">
                                                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                                                    <span x-text="order.room_number ? 'Room ' + order.room_number : 'Unit #' + (order.room_id || '-')"></span>
                                                                </div>
                                                            </td>

                                                            {{-- Tanggal & Waktu --}}
                                                            <td class="py-3 px-3">
                                                                <div class="flex items-center gap-1.5">
                                                                    <template x-if="order.is_active_now">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700 border border-red-200">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1 animate-pulse"></span>
                                                                            Aktif
                                                                        </span>
                                                                    </template>
                                                                    <template x-if="!order.is_active_now && order.is_today">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 border border-green-200">
                                                                            Hari Ini
                                                                        </span>
                                                                    </template>
                                                                    <template x-if="!order.is_active_now && !order.is_today">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200">
                                                                            Mendatang
                                                                        </span>
                                                                    </template>
                                                                    <span class="font-semibold text-gray-800" x-text="order.booking_date"></span>
                                                                </div>
                                                                <p class="text-[11px] text-gray-500 mt-0.5" x-text="`${order.start_time} - ${order.end_time}`"></p>
                                                            </td>

                                                            {{-- Nama Pemesan --}}
                                                            <td class="py-3 px-3">
                                                                <p class="font-semibold text-gray-800" x-text="order.customer_name"></p>
                                                                <p class="text-[11px] text-gray-400 mt-0.5" x-text="order.phone || order.order_id"></p>
                                                            </td>

                                                            {{-- Paket & Durasi --}}
                                                            <td class="py-3 px-3">
                                                                <span class="inline-block font-medium text-gray-800 bg-gray-100 px-2 py-0.5 rounded text-[11px]" x-text="order.duration_text"></span>
                                                                <p class="text-[11px] text-gray-500 mt-0.5 truncate max-w-[180px]" x-text="order.period_text" :title="order.period_text"></p>
                                                            </td>

                                                            {{-- Pax --}}
                                                            <td class="py-3 px-3 text-center">
                                                                <span class="font-bold text-gray-700" x-text="order.pax"></span>
                                                                <span class="text-[10px] text-gray-400">org</span>
                                                            </td>

                                                            {{-- Status --}}
                                                            <td class="py-3 px-3 text-center">
                                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                                                      :class="order.status === 'settlement' ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                                                                      x-text="order.status">
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </template>

                                    {{-- Empty State jika tidak ada booking --}}
                                    <template x-if="(getServiceStatus(service.id)?.orders?.length ?? 0) === 0">
                                        <div class="py-8 text-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                            <span class="text-3xl block mb-2">📅</span>
                                            <p class="text-xs sm:text-sm font-semibold text-gray-600">
                                                Belum Ada Antrean / Booking Terjadwal
                                            </p>
                                            <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">
                                                Tidak ada pesanan aktif atau reservasi mendatang untuk <span x-text="service.name"></span> di cabang ini.
                                            </p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- SECTION 2 (BAWAH): DAFTAR UNIT FISIK & MANAJEMEN RUANGAN --}}
                            <div class="pt-6 border-t-2 border-gray-100">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 mb-4 gap-3 border-b border-gray-100">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xl">🏢</span>
                                            <h3 class="text-base sm:text-lg font-bold text-gray-900">
                                                Daftar Unit Fisik & Manajemen Ruangan
                                            </h3>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Kelola ketersediaan, set mode maintenance, atau edit kapasitas unit fisik <span class="font-semibold text-gray-700" x-text="service.name"></span>.
                                        </p>
                                    </div>
                                    <div>
                                        <button
                                            @click="openAddModal(service)"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition"
                                        >
                                            <span>➕</span>
                                            <span>Tambah Unit <span x-text="service.name"></span></span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Alert Warning jika Master Service NON-AKTIF --}}
                                <div x-show="!getServiceStatus(service.roomTypeId)?.is_active" class="mb-4 p-4 bg-red-100/70 border border-red-200 rounded-xl">
                                    <div class="flex items-start gap-3">
                                        <span class="text-red-600 text-xl">⚠️</span>
                                        <div>
                                            <p class="text-xs font-bold text-red-800 uppercase tracking-wider">Master Layanan Ditutup / Non-Aktif:</p>
                                            <p class="text-sm font-medium text-red-700 mt-0.5" x-text="getServiceStatus(service.roomTypeId)?.reason || 'Tidak ada alasan spesifik'"></p>
                                            <p class="text-xs text-red-600 mt-1.5">
                                                * Seluruh pemesanan baru untuk <strong x-text="service.name"></strong> di cabang ini dinonaktifkan di form booking customer (online & walk-in) meskipun unit ruangan di bawah berstatus "Available".
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {{-- Room Grid - FIXED: Gunakan currentServiceRooms --}}
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
                                    <template x-for="room in currentServiceRooms" :key="room.id">
                                        <div
                                            class="bg-white rounded-lg border-2 transition-all hover:shadow-lg p-3 sm:p-4"
                                            :class="getRoomCardClasses(room)"
                                        >
                                            {{-- Room Number & Type --}}
                                            <div class="text-center mb-3">
                                                <p class="text-2xl sm:text-3xl font-bold text-gray-800" x-text="room.number"></p>
                                                <p class="text-xs text-gray-500 mt-1 capitalize" x-text="room.room_type?.replace('_', ' ')"></p>


                                                <template x-if="room.is_dual">
                                                    <div class="flex justify-center mt-1.5">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                            <span>🔄</span>
                                                            <span>Dual (PO & Meeting)</span>
                                                        </span>
                                                    </div>
                                                </template>
                                            </div>

                                            {{-- Status Badge --}}
                                            <div class="flex justify-center mb-3">
                                                <span
                                                    class="px-2 sm:px-3 py-1 rounded-full text-xs font-semibold capitalize"
                                                    :class="getStatusBadgeClasses(room)"
                                                    x-text="getStatusDisplayText(room)"
                                                ></span>
                                            </div>

                                            {{-- 1. Info Occupied dari Transaksi Pelanggan --}}
                                            <template x-if="room.effectiveStatus === 'occupied' && room.statusSource === 'transaction'">
                                                <div class="mb-3 p-2 bg-red-100/90 rounded-lg border border-red-300 text-left">
                                                    <div class="flex items-center gap-1.5 text-red-800 font-bold text-[11px] mb-1">
                                                        <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                                                        <span>Sewa Aktif (Transaksi)</span>
                                                    </div>
                                                    <p class="text-xs font-semibold text-gray-900 truncate" x-text="room.customerName" :title="room.customerName"></p>
                                                    <div class="flex flex-wrap items-center gap-1 mt-1">
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-200 text-red-800" x-text="room.durationText || 'Sewa Berjalan'"></span>
                                                        <span class="text-[10px] text-red-700 uppercase font-bold" x-text="room.paymentStatus"></span>
                                                    </div>
                                                    <p class="text-[10px] text-red-800 mt-1 font-medium leading-tight" x-text="room.periodText"></p>
                                                    <p class="text-[10px] text-gray-500 mt-0.5" x-text="'Selesai: ' + (room.bookingUntil || '-')"></p>
                                                </div>
                                            </template>

                                            {{-- 2. Info Occupied Manual Admin (tanpa transaksi aktif) --}}
                                            <template x-if="room.effectiveStatus === 'occupied' && room.statusSource !== 'transaction'">
                                                <div class="mb-3 p-2 bg-amber-50 rounded-lg border border-amber-300 text-left">
                                                    <div class="flex items-center gap-1 text-amber-800 font-bold text-[11px] mb-1">
                                                        <span>👤</span>
                                                        <span>Diset Manual Admin</span>
                                                    </div>
                                                    <p class="text-[10px] text-amber-700 leading-tight">
                                                        Ruangan ditandai terisi oleh admin secara manual.
                                                    </p>
                                                    <template x-if="room.upcomingBooking">
                                                        <div class="mt-1.5 pt-1.5 border-t border-amber-200 text-[10px] text-blue-700">
                                                            <p class="font-semibold">📅 Segera Masuk:</p>
                                                            <p x-text="`${room.upcomingBooking.customer_name} (${room.upcomingBooking.starts})`"></p>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            {{-- 3. Info Booked (Ada jadwal hari ini atau mendatang) --}}
                                            <template x-if="room.effectiveStatus === 'booked'">
                                                <div class="mb-3 p-2 rounded-lg border text-left"
                                                     :class="room.statusType === 'today' ? 'bg-blue-50 border-blue-300' : 'bg-purple-50 border-purple-300'">
                                                    <div class="flex items-center gap-1 font-bold text-[11px] mb-1"
                                                         :class="room.statusType === 'today' ? 'text-blue-800' : 'text-purple-800'">
                                                        <span>📅</span>
                                                        <span x-text="room.statusType === 'today' ? 'Reservasi Hari Ini' : 'Reservasi Mendatang'"></span>
                                                    </div>
                                                    <p class="text-xs font-semibold text-gray-900 truncate" x-text="room.customerName"></p>
                                                    <div class="flex items-center gap-1 mt-1">
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                                              :class="room.statusType === 'today' ? 'bg-blue-200 text-blue-800' : 'bg-purple-200 text-purple-800'"
                                                              x-text="room.durationText">
                                                        </span>
                                                    </div>
                                                    <p class="text-[10px] mt-1 font-medium leading-tight"
                                                       :class="room.statusType === 'today' ? 'text-blue-700' : 'text-purple-700'"
                                                       x-text="room.periodText">
                                                    </p>
                                                </div>
                                            </template>

                                            {{-- Maintenance Info --}}
                                            <div x-show="room.baseStatus === 'maintenance'" class="mb-3 p-2 bg-yellow-100 rounded border border-yellow-300">
                                                <p class="text-xs text-yellow-700 mb-1">Maintenance</p>
                                                <p class="text-xs font-semibold text-yellow-800" x-text="room.maintenanceReason"></p>
                                                <p class="text-xs text-yellow-600 mt-1" x-text="'Until: ' + (room.maintenanceEnd || 'Indefinite')"></p>
                                            </div>

                                            {{-- Last Updated --}}
                                            <div class="text-center mb-3">
                                                <p class="text-xs text-gray-500">Last updated</p>
                                                <p class="text-xs font-medium text-gray-700" x-text="room.updatedAt"></p>
                                            </div>

                                            {{-- Actions - FIXED: Tambahkan .stop modifier --}}
                                            <div class="space-y-1.5">
                                                <button
                                                    @click.stop="editRoom(room)"
                                                    :disabled="!canEditRoom(room)"
                                                    :class="canEditRoom(room) ? 'hover:bg-blue-200' : 'opacity-50 cursor-not-allowed'"
                                                    class="w-full px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg text-xs font-medium transition"
                                                >
                                                    ✏️ Edit
                                                </button>
                                                <button
                                                    @click.stop="openMaintenanceModal(room)"
                                                    :disabled="!canSetMaintenance(room)"
                                                    :class="canSetMaintenance(room) ? 'hover:bg-yellow-200' : 'opacity-50 cursor-not-allowed'"
                                                    class="w-full px-3 py-1.5 bg-yellow-100 text-yellow-700 rounded-lg text-xs font-medium transition"
                                                >
                                                    🔧 Maintenance
                                                </button>
                                                <button
                                                    @click.stop="deleteRoom(room)"
                                                    :disabled="!canDeleteRoom(room)"
                                                    :class="canDeleteRoom(room) ? 'hover:bg-red-200' : 'opacity-50 cursor-not-allowed'"
                                                    class="w-full px-3 py-1.5 bg-red-100 text-red-700 rounded-lg text-xs font-medium transition"
                                                >
                                                    🗑️ Delete
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Empty State untuk Service --}}
                                <div
                                    x-show="currentServiceRooms.length === 0"
                                    class="text-center py-12 sm:py-16 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300 mt-4"
                                >
                                    <div class="text-gray-400">
                                        <div class="text-4xl sm:text-5xl mb-3" x-text="service.icon"></div>
                                        <template x-if="canBypass && !selectedBranchId">
                                            <div>
                                                <p class="text-base sm:text-lg font-bold text-gray-700 mb-1">Silakan Pilih Cabang Terlebih Dahulu</p>
                                                <p class="text-xs sm:text-sm text-gray-500">Pilih cabang dari dropdown di sudut kanan atas untuk menampilkan unit fisik ruangan.</p>
                                            </div>
                                        </template>
                                        <template x-if="!canBypass || selectedBranchId">
                                            <div>
                                                <p class="text-base sm:text-lg font-medium text-gray-600 mb-2">Belum ada unit <span x-text="service.name"></span></p>
                                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Belum ada data unit fisik ruangan untuk tipe ini di cabang terkait.</p>
                                                <button
                                                    @click="openAddModal(service)"
                                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 text-white rounded-lg text-xs font-semibold hover:bg-blue-700 transition"
                                                >
                                                    <span>➕</span>
                                                    <span>Tambah Unit Ruangan Sekarang</span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </template>

                </div>
            </template>
        </div>
    </div>



    {{-- Add/Edit Room Modal --}}
    <div x-show="showRoomModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
                x-show="showRoomModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"></div>

            <!-- Modal panel -->
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full sm:p-6"
                x-show="showRoomModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">

                <!-- Header -->
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900" x-text="editingRoom ? 'Edit Room' : 'Add New Room'"></h3>
                    <button @click="showRoomModal = false" class="text-gray-400 hover:text-gray-600 text-xl">
                        ✕
                    </button>
                </div>

                <!-- Form -->
                <form @submit.prevent="saveRoom()">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Service Selection / Peruntukan Ruangan -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Peruntukan Layanan / Ruangan *</label>
                            <select x-model="roomForm.service" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white" required>
                                <option value="dual">🔄 Keduanya (Private Office & Meeting Room - Fleksibel)</option>
                                <option value="meeting-room">🏢 Meeting Room Saja</option>
                                <option value="private-office">🚪 Private Office Saja</option>
                                <option value="sharing-room">👥 Sharing Room Saja</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                Pilih <strong>"Keduanya"</strong> jika ruangan dapat difungsikan untuk Meeting Room maupun Private Office (akan tampil di kedua tab).
                            </p>
                        </div>

                        <!-- Room Number -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Room Number *</label>
                            <input type="text" x-model="roomForm.number"
                                class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Enter room number" required>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                            <select x-model="roomForm.status" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="booked">Booked</option>
                            </select>
                        </div>

                        <!-- Floor -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Floor</label>
                            <input type="number" x-model="roomForm.floor"
                                class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Floor number" min="1" max="50">
                        </div>

                        <!-- Capacity -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Capacity</label>
                            <input type="number" x-model="roomForm.capacity"
                                class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Number of people" min="1" max="100">
                        </div>

                        <!-- Size (m²) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Size (m²)</label>
                            <input type="number" x-model="roomForm.size_m2"
                                class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Room size in m²" step="0.01" min="0">
                        </div>

                        <!-- Location Selection -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Cabang / Lokasi *</label>
                            @if(auth()->user() && (auth()->user()->role === 'superadmin' || auth()->user()->role === 'finance'))
                                <select x-model="roomForm.location_id" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                    <option value="">Pilih Cabang</option>
                                    @foreach($locations ?? [] as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" x-model="roomForm.location_id">
                                <div class="w-full border border-gray-200 bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm">
                                    🏢 {{ auth()->user()->location->name ?? ('Cabang ' . (auth()->user()->location_id ?? '-')) }}
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Terkunci otomatis sesuai cabang akun Anda.</p>
                            @endif
                        </div>

                        <!-- Notes -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                            <textarea x-model="roomForm.notes"
                                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    rows="3" placeholder="Optional notes about the room"></textarea>
                        </div>
                    </div>

                    <!-- Footer Buttons -->
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" @click="showRoomModal = false"
                                class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span x-text="editingRoom ? 'Update Room' : 'Add Room'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Maintenance Modal --}}
    <div x-show="showMaintenanceModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">

                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900" x-text="maintenanceForm.action === 'set' ? 'Set Maintenance' : 'Release Maintenance'"></h3>
                    <button @click="showMaintenanceModal = false" class="text-gray-400 hover:text-gray-600 text-xl">
                        ✕
                    </button>
                </div>

                <!-- Di dalam modal maintenance -->
                <form @submit.prevent="submitMaintenance()">
                    <div class="space-y-4">
                        <template x-if="maintenanceForm.action === 'set'">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
                                    <input type="date" x-model="maintenanceForm.startDate"
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        required>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date (Optional)</label>
                                    <input type="date" x-model="maintenanceForm.endDate"
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Reason *</label>
                                    <textarea x-model="maintenanceForm.reason"
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            rows="3" placeholder="Reason for maintenance" required></textarea>
                                </div>

                                <div class="flex items-center">
                                    <input type="checkbox" x-model="maintenanceForm.autoRelease"
                                        id="autoRelease" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="autoRelease" class="ml-2 block text-sm text-gray-700">
                                        Auto-release after end date
                                    </label>
                                </div>
                            </div>
                        </template>

                        <template x-if="maintenanceForm.action === 'release'">
                            <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-yellow-800">
                                            Release Maintenance
                                        </h3>
                                        <div class="mt-2 text-sm text-yellow-700">
                                            <p>Are you sure you want to release <span x-text="selectedRoom ? selectedRoom.number : ''" class="font-semibold"></span> from maintenance?</p>
                                            <p class="mt-1">This will make the room available for bookings.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" @click="showMaintenanceModal = false"
                                class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500"
                                :class="{'bg-green-600 hover:bg-green-700 focus:ring-green-500': maintenanceForm.action === 'release'}">
                            <span x-text="maintenanceForm.action === 'set' ? 'Set Maintenance' : 'Release Maintenance'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full sm:p-6">

                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Delete Room</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500">
                                Are you sure you want to delete room
                                <span x-text="deletingRoom ? deletingRoom.number : ''" class="font-semibold"></span>?
                                This action cannot be undone.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button @click="confirmDelete()"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Delete
                    </button>
                    <button @click="showDeleteModal = false"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:w-auto sm:text-sm">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Service Disable Reason Modal --}}
    <div x-show="showReasonModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="showReasonModal = false"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-2xl px-5 pt-5 pb-5 text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full sm:p-6 border border-gray-100">
                <div class="flex items-start gap-4">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-lg font-bold text-gray-900">
                            Nonaktifkan <span x-text="pendingToggleService?.name"></span>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">
                            Layanan ini akan dinonaktifkan di cabang ini sehingga pelanggan tidak dapat memilihnya di form pemesanan.
                        </p>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Alasan Penonaktifan (Opsional)
                    </label>
                    <input type="text"
                           x-model="toggleReason"
                           placeholder="Contoh: Sedang renovasi area, kapasitas penuh, perbaikan"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                           @keydown.enter.prevent="confirmDisableService()">
                    <p class="text-xs text-gray-400 mt-1">Catatan ini akan ditampilkan sebagai informasi operasional cabang.</p>
                </div>

                <div class="mt-6 sm:flex sm:flex-row-reverse gap-3">
                    <button type="button"
                            @click="confirmDisableService()"
                            class="w-full sm:w-auto px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-semibold hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition shadow-sm">
                        Ya, Nonaktifkan
                    </button>
                    <button type="button"
                            @click="showReasonModal = false"
                            class="mt-3 sm:mt-0 w-full sm:w-auto px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div
        x-show="showToast"
        x-transition
        class="fixed top-4 right-4 z-50 max-w-xs sm:max-w-sm"
        :class="toastType === 'success' ? 'bg-green-500' : toastType === 'error' ? 'bg-red-500' : 'bg-blue-500'"
    >
        <div class="text-white px-4 sm:px-6 py-3 sm:py-4 rounded-lg shadow-xl flex items-start gap-2 sm:gap-3">
            <span class="text-xl sm:text-2xl flex-shrink-0">
                <span x-show="toastType === 'success'">✅</span>
                <span x-show="toastType === 'error'">❌</span>
                <span x-show="toastType === 'info'">ℹ️</span>
            </span>
            <div class="min-w-0">
                <p class="font-semibold text-sm break-words" x-text="toastMessage"></p>
            </div>
        </div>
    </div>

</div>


@push('scripts')
<script>
function roomManagement() {
    return {
        canBypass: {{ auth()->user() && (auth()->user()->role === 'finance' || auth()->user()->role === 'superadmin' || in_array((int)auth()->id(), config('access.superadmin_user_ids', []), true)) ? 'true' : 'false' }},
        activeTab: 'all',
        showRoomModal: false,
        showMaintenanceModal: false,
        showDeleteModal: false,
        showLeftScroll: false,
        showRightScroll: false,
        showToast: false,
        toastMessage: '',
        toastType: 'success',
        editingRoom: null,
        selectedRoom: null,
        deletingRoom: null,
        isLoading: true,

        stats: {
            total: 0,
            available: 0,
            occupied: 0,
            maintenance: 0,
            booked: 0
        },

        @php
            $dynamicRtIds = [
                'private-office'  => 1,
                'meeting-room'    => 2,
                'coworking-space' => 3,
                'event-space'     => 4,
                'sharing-room'    => 6,
            ];
            if (\Illuminate\Support\Facades\Schema::hasTable('room_types')) {
                foreach (\Illuminate\Support\Facades\DB::table('room_types')->get(['id', 'name']) as $rtRow) {
                    $rtLower = strtolower(trim((string) $rtRow->name));
                    if (str_contains($rtLower, 'private office')) $dynamicRtIds['private-office'] = (int) $rtRow->id;
                    elseif (str_contains($rtLower, 'meeting room')) $dynamicRtIds['meeting-room'] = (int) $rtRow->id;
                    elseif (str_contains($rtLower, 'coworking')) $dynamicRtIds['coworking-space'] = (int) $rtRow->id;
                    elseif (str_contains($rtLower, 'event space')) $dynamicRtIds['event-space'] = (int) $rtRow->id;
                    elseif (str_contains($rtLower, 'sharing room')) $dynamicRtIds['sharing-room'] = (int) $rtRow->id;
                }
            }
        @endphp

        roomTypeIdMap: @json($dynamicRtIds),

        services: [
            { id: 'meeting-room', name: 'Meeting Room', icon: '🏢', isCommunal: false, roomTypeId: {{ $dynamicRtIds['meeting-room'] }} },
            { id: 'private-office', name: 'Private Office', icon: '🚪', isCommunal: false, roomTypeId: {{ $dynamicRtIds['private-office'] }} },
            { id: 'sharing-room', name: 'Sharing Room', icon: '👥', isCommunal: false, roomTypeId: {{ $dynamicRtIds['sharing-room'] }} },
            { id: 'coworking-space', name: 'Coworking Space', icon: '💻', isCommunal: true, roomTypeId: {{ $dynamicRtIds['coworking-space'] }} },
            { id: 'event-space', name: 'Event Space', icon: '🎉', isCommunal: true, roomTypeId: {{ $dynamicRtIds['event-space'] }} }
        ],

        selectedBranchId: '{{ auth()->user() && auth()->user()->location_id ? auth()->user()->location_id : '' }}',
        currentLocation: null,
        serviceStatuses: [],
        showReasonModal: false,
        isTogglingService: false,
        pendingToggleService: null,
        toggleReason: '',

        rooms: [],

        roomForm: {
            service: '',
            number: '',
            status: 'available',
            notes: '',
            floor: '',
            capacity: '',
            size_m2: '',
        },

        maintenanceForm: {
            action: 'set',
            startDate: '',
            endDate: '',
            reason: '',
            autoRelease: false
        },

        async init() {
            await this.loadRoomsFromDatabase();
            if (this.selectedBranchId) {
                await this.loadServiceStatuses(this.selectedBranchId);
            }
            this.calculateStats();
            this.startAutoRefresh();
            this.$nextTick(() => {
                this.checkTabScroll();
            });
            window.addEventListener('resize', () => {
                this.checkTabScroll();
            });
        },

        async onBranchChange() {
            if (!this.selectedBranchId) {
                this.serviceStatuses = [];
                this.currentLocation = null;
                this.calculateStats();
                return;
            }
            this.showToastMessage('Memuat data cabang...', 'info');
            await this.loadServiceStatuses(this.selectedBranchId);
            this.calculateStats();
        },

        scrollTabs(direction) {
            const container = this.$refs.tabContainer;
            if (!container) return;
            const scrollAmount = 250;
            container.scrollBy({
                left: direction === 'left' ? -scrollAmount : scrollAmount,
                behavior: 'smooth'
            });
            setTimeout(() => this.checkTabScroll(), 300);
        },

        checkTabScroll() {
            const container = this.$refs.tabContainer;
            if (!container) return;
            this.showLeftScroll = container.scrollLeft > 10;
            this.showRightScroll = container.scrollLeft < (container.scrollWidth - container.clientWidth - 10);
        },

        scrollActiveTabIntoView(element) {
            if (!element) return;
            element.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            setTimeout(() => this.checkTabScroll(), 300);
        },

        isCommunalTabActive() {
            const activeService = this.services.find(s => s.id === this.activeTab);
            return !!activeService?.isCommunal;
        },

        async loadServiceStatuses(locationId = null) {
            const targetLoc = locationId || this.selectedBranchId;
            if (!targetLoc) {
                this.serviceStatuses = [];
                this.currentLocation = null;
                return;
            }
            try {
                const response = await fetch(`/admin/room-management/service-statuses?location_id=${encodeURIComponent(targetLoc)}`);
                const result = await response.json();
                if (result.success) {
                    this.serviceStatuses = result.data;
                    // Sinkronkan roomTypeId pada tab services dengan ID aktual dari server
                    if (Array.isArray(result.data)) {
                        this.services = this.services.map(svc => {
                            const matched = result.data.find(item => item.slug === svc.id || item.id === svc.id);
                            return matched && matched.room_type_id ? { ...svc, roomTypeId: Number(matched.room_type_id) } : svc;
                        });
                    }
                    if (result.location) {
                        this.currentLocation = result.location;
                    }
                } else {
                    this.serviceStatuses = [];
                    this.currentLocation = null;
                }
            } catch (e) {
                console.error('Failed to load service statuses:', e);
            }
        },

        getServiceStatus(identifier) {
            if (!identifier) return null;
            return this.serviceStatuses.find(s => s.id === identifier || s.room_type_id === identifier || s.slug === identifier) || null;
        },

        async toggleService(service) {
            if (this.canBypass && !this.selectedBranchId) {
                this.showToastMessage('Silakan pilih lokasi cabang terlebih dahulu pada dropdown.', 'error');
                return;
            }
            const current = this.getServiceStatus(service.roomTypeId);
            const willBeActive = !current?.is_active;

            if (!willBeActive) {
                // Mau dinonaktifkan -> buka modal konfirmasi alasan
                this.pendingToggleService = service;
                this.toggleReason = '';
                this.showReasonModal = true;
            } else {
                // Mau diaktifkan -> langsung jalankan
                await this.executeToggle(service.roomTypeId, true, null);
            }
        },

        toggleCommunalService(service) {
            return this.toggleService(service);
        },

        async confirmDisableService() {
            if (!this.pendingToggleService) return;
            const roomTypeId = this.pendingToggleService.roomTypeId;
            const reason = this.toggleReason.trim() || 'Tutup sementara oleh admin';
            this.showReasonModal = false;
            await this.executeToggle(roomTypeId, false, reason);
            this.pendingToggleService = null;
        },

        async executeToggle(roomTypeId, isActive, reason) {
            const locationId = this.selectedBranchId || this.currentLocation?.id || null;
            if (this.canBypass && !locationId) {
                this.showToastMessage('Silakan pilih cabang terlebih dahulu dari dropdown.', 'error');
                return;
            }

            this.isTogglingService = true;
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch('/admin/room-management/service-statuses/toggle', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        room_type_id: roomTypeId,
                        is_active: isActive,
                        reason: reason,
                        location_id: locationId
                    })
                });

                const result = await response.json();
                if (result.success) {
                    this.showToastMessage(result.message, 'success');
                    const svc = this.serviceStatuses.find(s => s.room_type_id === roomTypeId || s.id === roomTypeId);
                    if (svc) {
                        svc.is_active = isActive;
                        svc.reason = reason;
                    }
                    await this.loadServiceStatuses(this.selectedBranchId);
                } else {
                    this.showToastMessage(result.message || 'Gagal mengubah status', 'error');
                }
            } catch (error) {
                console.error('Error toggling service status:', error);
                this.showToastMessage('Terjadi kesalahan koneksi', 'error');
            } finally {
                this.isTogglingService = false;
            }
        },

        // Tambahkan di dalam roomManagement() function, setelah init()
        mapServiceToRoomTypeId(service) {
            if (service === 'dual') {
                return null;
            }
            const mapping = this.roomTypeIdMap || {
                'private-office': 1,
                'meeting-room': 2,
                'coworking-space': 3,
                'event-space': 4,
                'sharing-room': 6,
            };
            return Object.prototype.hasOwnProperty.call(mapping, service) ? mapping[service] : null;
        },

        getRoomTypeName(service) {
            const mapping = {
                'dual': 'Private Office & Meeting Room',
                'private-office': 'Private Office',
                'meeting-room': 'Meeting Room',
                'sharing-room': 'Sharing Room',
                'event-space': 'Event Space',
                'coworking-space': 'Coworking Space',
            };
            return mapping[service] ?? 'Meeting Room';
        },

        // ✅ FIXED: Load rooms dengan service yang benar dan dukungan Dual Room
        async loadRoomsFromDatabase() {
            this.isLoading = true;

            try {
                console.log('🔄 Loading rooms from API...');
                const roomsResponse = await fetch('/admin/room-management/unique-rooms');

                if (!roomsResponse.ok) {
                    throw new Error(`HTTP error! status: ${roomsResponse.status}`);
                }

                const roomsData = await roomsResponse.json();
                console.log('📊 API Response:', roomsData);

                if (roomsData.success) {
                    if (roomsData.can_bypass !== undefined) {
                        this.canBypass = !!roomsData.can_bypass;
                    }
                    // ✅ FIX: Simpan supported_services dan flag is_dual dari API
                    this.rooms = roomsData.data.map(room => {
                        const isDual = !!room.is_dual;
                        const supportedServices = room.supported_services || (isDual ? ['meeting-room', 'private-office'] : [room.service]);
                        console.log(`📝 Processing room: ${room.number} → service: ${room.service}, is_dual: ${isDual}, loc: ${room.location_name}`);

                        return {
                            id: room.id,
                            service: room.service,
                            supported_services: supportedServices,
                            is_dual: isDual,
                            number: room.number,
                            room_type: room.room_type,
                            room_type_id: room.room_type_id,
                            floor: room.floor,
                            capacity: room.capacity,
                            size_m2: room.size_m2,
                            location_id: room.location_id,
                            location_name: room.location_name || '',
                            baseStatus: room.base_status || 'available',
                            effectiveStatus: 'available',
                            statusType: 'free',
                            statusSource: 'admin_manual',
                            customerName: null,
                            customerPhone: null,
                            durationText: null,
                            periodText: null,
                            paymentStatus: null,
                            upcomingBooking: null,
                            notes: '',
                            updatedAt: 'Loading...',
                            maintenanceStart: null,
                            maintenanceEnd: null,
                            maintenanceReason: null,
                            currentBooking: null,
                            bookingUntil: null,
                            bookingStarts: null,
                            bookingDate: null,
                            originalData: room
                        };
                    });

                    // Debug service distribution
                    this.debugServiceDistribution();

                    await this.refreshAllRoomStatuses();
                    this.showToastMessage(`Loaded ${this.rooms.length} rooms`, 'success');
                } else {
                    throw new Error('API returned unsuccessful response');
                }

            } catch (error) {
                console.error('Error loading rooms:', error);
                await this.generateFallbackRooms();
            } finally {
                this.isLoading = false;
            }
        },

        // ✅ ADD MISSING FUNCTIONS
        openAddModal(service = null) {
            this.editingRoom = null; // Pastikan ini null
            let defaultService = 'dual';
            if (service?.id && service.id !== 'all') {
                defaultService = service.id;
            } else if (this.activeTab && this.activeTab !== 'all') {
                defaultService = this.activeTab;
            }
            this.roomForm = {
                service: defaultService,
                number: '',
                status: 'available',
                notes: '',
                floor: '',
                capacity: '',
                size_m2: '',
                location_id: this.selectedBranchId || '{{ Auth::user()->location_id ?? '' }}',
            };
            console.log('🔄 Opening add modal for service:', this.roomForm.service);
            this.showRoomModal = true;
        },

        editRoom(room) {
            console.log('🔄 Edit room clicked:', room);

            if (!this.canEditRoom(room)) {
                this.showToastMessage('Cannot edit occupied room', 'error');
                return;
            }

            try {
                this.editingRoom = room;

                // Tentukan service terpilih di dropdown:
                let currentService = 'dual';
                if (room.is_dual || room.room_type_id === null) {
                    currentService = 'dual';
                } else if (room.room_type_id == 1) {
                    currentService = 'private-office';
                } else if (room.room_type_id == 2) {
                    currentService = 'meeting-room';
                } else if (room.room_type_id == 6) {
                    currentService = 'sharing-room';
                } else if (room.service) {
                    currentService = room.service;
                }

                this.roomForm = {
                    service: currentService,
                    number: room.number,
                    status: room.baseStatus,
                    floor: room.floor || '',
                    capacity: room.capacity || '',
                    size_m2: room.size_m2 || '',
                    location_id: room.location_id || '{{ Auth::user()->location_id ?? '' }}',
                    notes: room.notes || ''
                };

                console.log('✅ Opening edit modal for room:', room.number, 'service:', currentService);
                this.showRoomModal = true;

            } catch (error) {
                console.error('❌ Error in editRoom:', error);
                this.showToastMessage('Error opening edit form', 'error');
            }
        },

        async saveRoom() {
            if (!this.roomForm.service || !this.roomForm.number) {
                this.showToastMessage('Please fill all required fields', 'error');
                return;
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                console.log('🔄 Saving room...', this.roomForm);
                console.log('📝 Room ID:', this.editingRoom?.id);
                console.log('📝 Is editing:', !!this.editingRoom);

                if (this.editingRoom) {
                    // Update existing room
                    const payload = {
                        room_number: this.roomForm.number,
                        status: this.roomForm.status,
                        service: this.roomForm.service,
                        floor: this.roomForm.floor ? parseInt(this.roomForm.floor) : null,
                        capacity: this.roomForm.capacity ? parseInt(this.roomForm.capacity) : null,
                        size_m2: this.roomForm.size_m2 ? parseFloat(this.roomForm.size_m2) : null,
                        location_id: parseInt(this.roomForm.location_id) || {{ Auth::user()->location_id ?? '1' }},
                        notes: this.roomForm.notes || ''
                    };

                    console.log('📤 Update payload:', payload);

                    const response = await fetch('/admin/room-management/rooms/' + this.editingRoom.id, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(payload)
                    });

                    console.log('📡 Update response status:', response.status);

                    let result;
                    try {
                        result = await response.json();
                        console.log('📡 Update response data:', result);
                    } catch (jsonError) {
                        console.error('❌ JSON parse error:', jsonError);
                        const text = await response.text();
                        console.error('❌ Raw response:', text);
                        throw new Error('Invalid JSON response from server: ' + text);
                    }

                    if (!response.ok) {
                        throw new Error(result.message || `HTTP error! status: ${response.status}`);
                    }

                    if (!result.success) {
                        throw new Error(result.message || 'Failed to update room');
                    }

                    // Update local data
                    const index = this.rooms.findIndex(r => r.id === this.editingRoom.id);
                    if (index !== -1) {
                        const updatedData = result.data || {};
                        const isDual = updatedData.is_dual ?? (this.roomForm.service === 'dual');
                        const supportedServices = updatedData.supported_services ?? (isDual ? ['meeting-room', 'private-office'] : [this.roomForm.service]);

                        this.rooms[index] = {
                            ...this.rooms[index],
                            number: this.roomForm.number,
                            service: updatedData.service || this.roomForm.service,
                            supported_services: supportedServices,
                            is_dual: isDual,
                            room_type: updatedData.room_type || (isDual ? 'Private Office & Meeting Room' : this.getRoomTypeName(this.roomForm.service)),
                            room_type_id: updatedData.room_type_id ?? this.mapServiceToRoomTypeId(this.roomForm.service),
                            baseStatus: this.roomForm.status,
                            effectiveStatus: this.roomForm.status,
                            floor: this.roomForm.floor ? parseInt(this.roomForm.floor) : null,
                            capacity: this.roomForm.capacity ? parseInt(this.roomForm.capacity) : null,
                            size_m2: this.roomForm.size_m2 ? parseFloat(this.roomForm.size_m2) : null,
                            location_id: updatedData.location_id || parseInt(this.roomForm.location_id) || this.rooms[index].location_id,
                            location_name: updatedData.location_name || this.rooms[index].location_name || '',
                            notes: this.roomForm.notes,
                            updatedAt: 'Just now'
                        };

                        await this.refreshRoomStatus(this.editingRoom.id);
                    }

                    this.showToastMessage(result.message || 'Room updated successfully!', 'success');

                } else {
                    // Add new room
                    console.log('🔄 RAW FORM DATA:', this.roomForm);

                    // Extract data dari Proxy object
                    const formData = JSON.parse(JSON.stringify(this.roomForm));
                    console.log('🔄 EXTRACTED FORM DATA:', formData);

                    const payload = {
                        room_number: formData.number,
                        status: formData.status,
                        service: formData.service,
                        location_id: parseInt(formData.location_id) || {{ Auth::user()->location_id ?? '1' }},
                        notes: formData.notes || '',
                        floor: formData.floor ? parseInt(formData.floor) : null,
                        capacity: formData.capacity ? parseInt(formData.capacity) : null,
                        size_m2: formData.size_m2 ? parseFloat(formData.size_m2) : null
                    };

                    console.log('📤 Create payload (FIXED):', payload);

                    const response = await fetch('/admin/room-management/rooms', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(payload)
                    });

                    console.log('📡 Create response status:', response.status);

                    let result;
                    try {
                        result = await response.json();
                        console.log('📡 Create response data:', result);
                    } catch (jsonError) {
                        console.error('❌ JSON parse error:', jsonError);
                        const text = await response.text();
                        console.error('❌ Raw response:', text);
                        throw new Error('Invalid JSON response from server: ' + text);
                    }

                    if (!response.ok) {
                        throw new Error(result.message || `HTTP error! status: ${response.status}`);
                    }

                    if (!result.success) {
                        throw new Error(result.message || 'Failed to create room');
                    }

                    const updatedData = result.data || {};
                    const isDual = updatedData.is_dual ?? (formData.service === 'dual');
                    const supportedServices = updatedData.supported_services ?? (isDual ? ['meeting-room', 'private-office'] : [formData.service]);

                    const newRoom = {
                        id: updatedData.id,
                        service: updatedData.service || formData.service,
                        supported_services: supportedServices,
                        is_dual: isDual,
                        number: formData.number,
                        room_type: updatedData.room_type || (isDual ? 'Private Office & Meeting Room' : this.getRoomTypeName(formData.service)),
                        room_type_id: updatedData.room_type_id ?? this.mapServiceToRoomTypeId(formData.service),
                        baseStatus: formData.status,
                        effectiveStatus: formData.status,
                        statusType: 'free',
                        statusSource: 'admin_manual',
                        customerName: null,
                        customerPhone: null,
                        durationText: null,
                        periodText: null,
                        paymentStatus: null,
                        upcomingBooking: null,
                        floor: formData.floor ? parseInt(formData.floor) : null,
                        capacity: formData.capacity ? parseInt(formData.capacity) : null,
                        size_m2: formData.size_m2 ? parseFloat(formData.size_m2) : null,
                        location_id: updatedData.location_id || parseInt(formData.location_id) || {{ Auth::user()->location_id ?? '1' }},
                        location_name: updatedData.location_name || '',
                        notes: formData.notes,
                        updatedAt: 'Just now',
                        maintenanceStart: null,
                        maintenanceEnd: null,
                        maintenanceReason: null,
                        currentBooking: null,
                        bookingUntil: null,
                        bookingStarts: null,
                        bookingDate: null,
                        originalData: updatedData
                    };

                    this.rooms.push(newRoom);
                    this.calculateStats();
                    this.showToastMessage(result.message || 'Room added successfully!', 'success');

                    // Refresh status untuk room baru
                    await this.refreshRoomStatus(result.data.id);
                }

                this.showRoomModal = false;
                this.calculateStats();

            } catch (error) {
                console.error('❌ Error saving room:', error);
                this.showToastMessage('Error: ' + error.message, 'error');
            }
        },

        deleteRoom(room) {
            if (!this.canDeleteRoom(room)) {
                this.showToastMessage('Cannot delete room with active or future bookings', 'error');
                return;
            }
            this.deletingRoom = room;
            this.showDeleteModal = true;
        },

        async confirmDelete() {
            try {
                const response = await fetch('/admin/room-management/rooms/' + this.deletingRoom.id, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Failed to delete room');
                }

                // Remove from local data
                const index = this.rooms.findIndex(r => r.id === this.deletingRoom.id);
                if (index !== -1) {
                    this.rooms.splice(index, 1);
                    this.showToastMessage(result.message, 'success');
                    this.calculateStats();
                }

            } catch (error) {
                console.error('Error deleting room:', error);
                this.showToastMessage(error.message, 'error');
            }

            this.showDeleteModal = false;
        },

        openMaintenanceModal(room) {
            if (!this.canSetMaintenance(room)) {
                this.showToastMessage('Cannot set maintenance for this room', 'error');
                return;
            }

            this.selectedRoom = room;

            // Reset form based on current room status
            if (room.baseStatus === 'maintenance') {
                // Release maintenance mode
                this.maintenanceForm = {
                    action: 'release',
                    startDate: '',
                    endDate: '',
                    reason: '',
                    autoRelease: false
                };
            } else {
                // Set maintenance mode
                this.maintenanceForm = {
                    action: 'set',
                    startDate: this.getCurrentDate(),
                    endDate: '',
                    reason: '',
                    autoRelease: false
                };
            }

            console.log('🔄 Opening maintenance modal for room:', room.number);
            console.log('📝 Maintenance form:', this.maintenanceForm);
            this.showMaintenanceModal = true;
        },

        async submitMaintenance() {
            const index = this.rooms.findIndex(r => r.id === this.selectedRoom.id);
            if (index === -1) {
                this.showMaintenanceModal = false; // Tutup modal jika room tidak ditemukan
                return;
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                console.log('🔄 Submitting maintenance action:', this.maintenanceForm.action);

                // Prepare payload based on action
                let payload = {
                    status: this.maintenanceForm.action === 'set' ? 'maintenance' : 'available'
                };

                // Only send maintenance data when setting maintenance
                if (this.maintenanceForm.action === 'set') {
                    // Extract data dari Proxy
                    const formData = JSON.parse(JSON.stringify(this.maintenanceForm));

                    payload = {
                        ...payload,
                        maintenance_start: formData.startDate,
                        maintenance_end: formData.endDate || null,
                        maintenance_reason: formData.reason
                    };
                }

                console.log('📤 Maintenance payload:', payload);

                const response = await fetch('/admin/room-management/rooms/' + this.selectedRoom.id + '/maintenance', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });

                console.log('📡 Response status:', response.status);

                // Clone response untuk backup
                const responseClone = response.clone();

                let result;
                try {
                    result = await response.json();
                    console.log('📡 Response data:', result);

                } catch (jsonError) {
                    console.error('❌ JSON parse error:', jsonError);
                    const text = await responseClone.text();
                    console.error('❌ Raw response:', text);
                    throw new Error('Invalid response from server');
                }

                if (!response.ok) {
                    if (result && result.errors) {
                        console.error('❌ VALIDATION ERRORS:', result.errors);
                        const errorMessages = Object.values(result.errors).flat().join(', ');
                        throw new Error('Validation: ' + errorMessages);
                    }
                    throw new Error(result?.message || `Server error: ${response.status}`);
                }

                if (!result.success) {
                    throw new Error(result.message || 'Failed to update maintenance status');
                }

                // ✅ UPDATE LOCAL DATA - Pastikan ini dieksekusi
                if (this.maintenanceForm.action === 'set') {
                    this.rooms[index].baseStatus = 'maintenance';
                    this.rooms[index].maintenanceStart = this.maintenanceForm.startDate;
                    this.rooms[index].maintenanceEnd = this.maintenanceForm.endDate || null;
                    this.rooms[index].maintenanceReason = this.maintenanceForm.reason;
                } else {
                    this.rooms[index].baseStatus = 'available';
                    this.rooms[index].maintenanceStart = null;
                    this.rooms[index].maintenanceEnd = null;
                    this.rooms[index].maintenanceReason = null;
                }

                this.rooms[index].updatedAt = 'Just now';

                // Refresh status
                await this.refreshRoomStatus(this.selectedRoom.id);

                // ✅ TUTUP MODAL SETELAH SUKSES
                this.showMaintenanceModal = false;
                this.calculateStats();

                this.showToastMessage(result.message, 'success');

            } catch (error) {
                console.error('❌ Error in maintenance action:', error);
                this.showToastMessage('Error: ' + error.message, 'error');

                // ✅ TUTUP MODAL MESKIPUN ADA ERROR (opsional)
                // this.showMaintenanceModal = false;
            }
        },

        // ✅ UTILITY FUNCTIONS
        getCurrentDate() {
            return new Date().toISOString().split('T')[0];
        },

        // ✅ Debug function untuk lihat service distribution
        debugServiceDistribution() {
            const serviceGroups = {};
            this.rooms.forEach(room => {
                if (!serviceGroups[room.service]) {
                    serviceGroups[room.service] = [];
                }
                serviceGroups[room.service].push(room.number);
            });
            console.log('🎯 SERVICE DISTRIBUTION:', serviceGroups);

            // Check jika ada masalah
            const uniqueServices = Object.keys(serviceGroups);
            console.log('🔍 UNIQUE SERVICES:', uniqueServices);

            if (uniqueServices.length === 1) {
                console.warn('⚠️ WARNING: All rooms have the same service:', uniqueServices[0]);
            }
        },

        // ✅ SINGLE refreshRoomStatus function (hapus duplikat)
        async refreshRoomStatus(roomId) {
            try {
                const room = this.rooms.find(r => r.id === roomId);
                if (!room) {
                    console.warn(`Room ${roomId} not found`);
                    return;
                }

                console.log(`🔄 Refreshing status for room ${room.number} (ID: ${roomId})`);
                const response = await fetch(`/admin/room-management/${roomId}/status`);

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();

                if (data.status !== 'error') {
                    room.effectiveStatus = data.status;
                    room.statusType = data.type;
                    room.statusSource = data.source || (data.booking ? 'transaction' : 'admin_manual');
                    room.customerName = data.customer_name || data.booking?.nama_lengkap || null;
                    room.customerPhone = data.customer_phone || data.booking?.phone || null;
                    room.durationText = data.duration_text || null;
                    room.periodText = data.period_text || null;
                    room.paymentStatus = data.payment_status || null;
                    room.currentBooking = data.booking || null;
                    room.upcomingBooking = data.upcoming_booking || null;
                    room.updatedAt = new Date().toLocaleTimeString();

                    if (data.status === 'occupied') {
                        room.bookingUntil = data.until;
                    } else if (data.status === 'booked' && data.type === 'today') {
                        room.bookingStarts = data.starts;
                    } else if (data.status === 'booked' && data.type === 'future') {
                        room.bookingDate = data.on_date;
                    }

                    // Sinkronkan status manual (maintenance / available) agar konsisten
                    if (data.status === 'maintenance') {
                        room.baseStatus = 'maintenance';
                        room.maintenanceStart = data.maintenance_start ?? null;
                        room.maintenanceEnd = data.maintenance_end ?? null;
                        room.maintenanceReason = data.maintenance_reason ?? null;
                    } else if (room.baseStatus === 'maintenance') {
                        // Maintenance sudah dilepas di backend → reset info lokal
                        room.baseStatus = 'available';
                        room.maintenanceStart = null;
                        room.maintenanceEnd = null;
                        room.maintenanceReason = null;
                    }

                    console.log(`✅ Room ${room.number} status: ${data.status} (${room.statusSource})`);
                }
            } catch (error) {
                console.error(`Error refreshing status for room ${roomId}:`, error);
            }
        },

        async refreshAllRoomStatuses() {
            try {
                console.log('🔄 Refreshing all room statuses...');
                const promises = this.rooms.map(room => this.refreshRoomStatus(room.id));
                await Promise.all(promises);
                this.calculateStats();
            } catch (error) {
                console.error('Error refreshing room statuses:', error);
            }
        },

        // ✅ Enhanced getServiceRooms dengan dukungan Dual / Fleksibel & filter cabang
        getServiceRooms(serviceId) {
            if (this.canBypass && !this.selectedBranchId) {
                return [];
            }
            const filteredRooms = this.rooms.filter(r => {
                if (this.selectedBranchId && r.location_id != this.selectedBranchId) {
                    return false;
                }
                const services = r.supported_services || [r.service];
                return services.includes(serviceId);
            }).sort((a, b) => a.number.localeCompare(b.number));

            return filteredRooms;
        },

        getRoomCount(serviceId) {
            if (this.canBypass && !this.selectedBranchId) {
                return '-';
            }
            const service = this.services.find(s => s.id === serviceId);
            if (service && service.isCommunal) {
                const status = this.getServiceStatus(service.roomTypeId);
                return status?.is_active ? 'ON' : 'OFF';
            }
            const count = this.rooms.filter(r => {
                if (this.selectedBranchId && r.location_id != this.selectedBranchId) {
                    return false;
                }
                const services = r.supported_services || [r.service];
                return services.includes(serviceId);
            }).length;
            return count;
        },

        // ✅ Fallback function (pastikan ada)
        async generateFallbackRooms() {
            console.log('🔄 Using fallback demo data');

            const demoRooms = [
                { id: 201, number: '201', service: 'meeting-room', room_type: 'Meeting Room' },
                { id: 202, number: '202', service: 'meeting-room', room_type: 'Meeting Room' },
                { id: 301, number: '301', service: 'private-office', room_type: 'Private Office' },
                { id: 302, number: '302', service: 'private-office', room_type: 'Private Office' },
                { id: 306, number: '306', service: 'sharing-room', room_type: 'Sharing Room' },
            ];

            this.rooms = demoRooms.map(room => ({
                id: room.id,
                service: room.service,
                number: room.number,
                room_type: room.room_type,
                baseStatus: 'available',
                effectiveStatus: 'available',
                statusType: 'free',
                notes: '',
                updatedAt: new Date().toLocaleTimeString(),
                maintenanceStart: null,
                maintenanceEnd: null,
                maintenanceReason: null,
                currentBooking: null,
                bookingUntil: null,
                bookingStarts: null,
                bookingDate: null,
                originalData: room
            }));

            this.calculateStats();
            this.showToastMessage('Demo data loaded', 'info');
        },

        startAutoRefresh() {
            setInterval(() => {
                this.refreshAllRoomStatuses();
            }, 30000);
        },

        async manualRefresh() {
            this.showToastMessage('Refreshing room & service data...', 'info');
            await Promise.all([
                this.loadRoomsFromDatabase(),
                this.loadServiceStatuses(this.selectedBranchId)
            ]);
        },

        // ... (functions lainnya tetap sama)
        getStatusDisplayText(room) {
            const statusMap = {
                'occupied': 'Occupied',
                'booked': room.statusType === 'today' ? 'Booked Today' : 'Booked Future',
                'available': 'Available',
                'maintenance': 'Maintenance'
            };
            return statusMap[room.effectiveStatus] || room.effectiveStatus;
        },

        getStatusBadgeClasses(room) {
            const baseClasses = 'px-2 sm:px-3 py-1 rounded-full text-xs font-semibold capitalize';
            const variantClasses = {
                'occupied': 'bg-red-200 text-red-800',
                'booked': room.statusType === 'today' ? 'bg-blue-200 text-blue-800' : 'bg-purple-200 text-purple-800',
                'available': 'bg-green-200 text-green-800',
                'maintenance': 'bg-yellow-200 text-yellow-800'
            };
            return `${baseClasses} ${variantClasses[room.effectiveStatus] || 'bg-gray-200 text-gray-800'}`;
        },

        getRoomCardClasses(room) {
            const baseClasses = 'bg-white rounded-lg border-2 transition-all hover:shadow-lg p-3 sm:p-4';
            const variantClasses = {
                'occupied': 'border-red-300 bg-red-50',
                'booked': room.statusType === 'today' ? 'border-blue-300 bg-blue-50' : 'border-purple-300 bg-purple-50',
                'available': 'border-green-300 bg-green-50',
                'maintenance': 'border-yellow-300 bg-yellow-50'
            };
            return `${baseClasses} ${variantClasses[room.effectiveStatus] || 'border-gray-300'}`;
        },

        // Occupied karena transaksi pelanggan asli (statusSource === 'transaction') → dikunci.
        // Occupied yang di-set manual oleh admin (statusSource !== 'transaction') → tetap bisa diedit / diubah maintenance.
        isRealBookingOccupied(room) {
            return room.effectiveStatus === 'occupied' && (room.statusSource === 'transaction' || !!room.currentBooking);
        },

        canSetMaintenance(room) {
            return room.effectiveStatus === 'available'
                || room.effectiveStatus === 'maintenance'
                || (room.effectiveStatus === 'occupied' && room.statusSource !== 'transaction');
        },

        canDeleteRoom(room) {
            return room.effectiveStatus === 'available' && room.baseStatus !== 'maintenance';
        },

        canEditRoom(room) {
            // Boleh edit kecuali sedang occupied oleh booking asli
            return !this.isRealBookingOccupied(room);
        },

        calculateStats() {
            const branchRooms = (this.canBypass && !this.selectedBranchId)
                ? []
                : (this.selectedBranchId 
                    ? this.rooms.filter(r => r.location_id == this.selectedBranchId)
                    : this.rooms);

            this.stats.total = branchRooms.length;
            this.stats.available = branchRooms.filter(r => r.effectiveStatus === 'available').length;
            this.stats.occupied = branchRooms.filter(r => r.effectiveStatus === 'occupied').length;
            this.stats.maintenance = branchRooms.filter(r => r.effectiveStatus === 'maintenance').length;
            this.stats.booked = branchRooms.filter(r => r.effectiveStatus === 'booked').length;
        },
        // Di Alpine.js roomManagement(), tambahkan:
        get currentServiceRooms() {
            const rooms = this.getServiceRooms(this.activeTab);
            console.log(`📊 Current service (${this.activeTab}): ${rooms.length} rooms`);
            return rooms;
        },

        get allOrders() {
            if (this.canBypass && !this.selectedBranchId) {
                return [];
            }
            let combined = [];
            const seenIds = new Set();
            this.serviceStatuses.forEach(svc => {
                if (Array.isArray(svc.orders)) {
                    svc.orders.forEach(order => {
                        if (!seenIds.has(order.id)) {
                            seenIds.add(order.id);
                            combined.push({
                                ...order,
                                service_id: svc.id,
                                service_name: svc.name,
                                service_icon: svc.icon || '🏢',
                                is_communal: !!svc.is_communal,
                            });
                        }
                    });
                }
            });
            return combined.sort((a, b) => {
                const dateA = a.booking_date || '';
                const dateB = b.booking_date || '';
                if (dateA !== dateB) return dateA.localeCompare(dateB);
                return (a.start_time || '').localeCompare(b.start_time || '');
            });
        },

        get allActiveNowCount() {
            return this.allOrders.filter(o => o.is_active_now).length;
        },

        get allTodayBookingsCount() {
            return this.allOrders.filter(o => !o.is_active_now && o.is_today).length;
        },

        get allUpcomingBookingsCount() {
            return this.allOrders.filter(o => !o.is_active_now && !o.is_today && o.is_future).length;
        },

        showToastMessage(message, type = 'success') {
            this.toastMessage = message;
            this.toastType = type;
            this.showToast = true;
            setTimeout(() => {
                this.showToast = false;
            }, 3000);
        }
    }
}
</script>
@endpush

<style>
[x-cloak] { display: none !important; }

.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
@endsection
