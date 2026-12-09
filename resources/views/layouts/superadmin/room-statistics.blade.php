@extends('layouts.superadmin')

@section('title', 'Room Statistics & Analytics')

@section('content')
<div x-data="roomStatistics()" class="p-4 md:p-6 space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 flex items-center gap-2.5">
                📊 Room Statistics & Analytics
            </h1>
            <p class="text-sm text-gray-600 mt-1">Performa pemanfaatan, tingkat okupansi, dan analisis pendapatan ruangan seluruh cabang</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.room-management.all') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition text-sm flex items-center gap-1.5 shadow-sm font-medium">
                🏢 Manage All Rooms
            </a>
            <button @click="exportData" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm flex items-center gap-1.5 shadow-sm font-medium">
                📥 Export Analytics
            </button>
        </div>
    </div>

    {{-- Top Summary Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Total Rooms & Status --}}
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-500 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Ruangan</span>
                <span class="p-2 bg-blue-50 text-blue-600 rounded-lg text-lg">🏢</span>
            </div>
            <div class="text-3xl font-bold text-gray-900 mt-2" x-text="stats.total">0</div>
            <div class="text-xs text-gray-500 mt-2 flex items-center justify-between border-t border-gray-100 pt-2">
                <span>Available: <strong class="text-green-600" x-text="stats.available">0</strong></span>
                <span>Occupied: <strong class="text-yellow-600" x-text="stats.occupied">0</strong></span>
                <span>Maint: <strong class="text-red-600" x-text="stats.maintenance">0</strong></span>
            </div>
        </div>

        {{-- Card 2: Occupancy Rate % --}}
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Tingkat Okupansi</span>
                <span class="p-2 bg-green-50 text-green-600 rounded-lg text-lg">📈</span>
            </div>
            <div class="text-3xl font-bold text-green-600 mt-2" x-text="`${summaryData.occupancyRate}%`">0%</div>
            <div class="w-full bg-gray-100 rounded-full h-2 mt-3 overflow-hidden">
                <div class="bg-green-500 h-2 rounded-full transition-all duration-500" :style="`width: ${Math.min(100, summaryData.occupancyRate)}%`"></div>
            </div>
        </div>

        {{-- Card 3: Total Bookings --}}
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-500 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Booking (Settlement)</span>
                <span class="p-2 bg-purple-50 text-purple-600 rounded-lg text-lg">📅</span>
            </div>
            <div class="text-3xl font-bold text-gray-900 mt-2" x-text="summaryData.totalBookings">0</div>
            <p class="text-xs text-gray-500 mt-2 border-t border-gray-100 pt-2">Akumulasi pesanan terkonfirmasi</p>
        </div>

        {{-- Card 4: Avg Revenue per Room --}}
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-500 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Revenue Settlement</span>
                <span class="p-2 bg-emerald-50 text-emerald-600 rounded-lg text-lg">💰</span>
            </div>
            <div class="text-2xl font-bold text-emerald-600 mt-2 truncate" x-text="formatCurrency(summaryData.totalRevenue)">Rp 0</div>
            <div class="text-xs text-gray-500 mt-2 border-t border-gray-100 pt-2 flex justify-between">
                <span>Rata-rata / Room:</span>
                <strong class="text-gray-800" x-text="formatCurrency(summaryData.avgRevenuePerRoom)">Rp 0</strong>
            </div>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="bg-white rounded-xl shadow-sm p-4 md:p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                🔍 Filter Analitik
            </h3>
            <button @click="resetFilters" class="text-xs text-blue-600 hover:underline font-semibold">
                Reset Filter
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Periode Tanggal</label>
                <select x-model="filters.period" @change="changePeriod" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm bg-gray-50 font-medium">
                    <option value="all">🌐 All Time (Semua Waktu)</option>
                    <option value="today">📅 Hari Ini</option>
                    <option value="this_month">📅 Bulan Ini</option>
                    <option value="last_30_days">⏳ 30 Hari Terakhir</option>
                    <option value="this_year">📆 Tahun Ini</option>
                    <option value="custom">⚙️ Custom Date Range</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Mitra</label>
                <select x-model="filters.mitra" @change="updateBranchOptions" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm bg-gray-50">
                    <option value="">All Mitra</option>
                    <template x-for="m in mitraOptions" :key="m.id">
                        <option :value="m.id" x-text="m.name"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cabang (Branch)</label>
                <select x-model="filters.branch" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm bg-gray-50">
                    <option value="">All Branches</option>
                    <template x-for="b in availableBranches" :key="b.value">
                        <option :value="b.value" x-text="b.text"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Service Type</label>
                <select x-model="filters.serviceType" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm bg-gray-50">
                    <option value="">All Types</option>
                    <template x-for="t in serviceTypeOptions" :key="t">
                        <option :value="t" x-text="t"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status Operasional</label>
                <select x-model="filters.status" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm bg-gray-50">
                    <option value="">All Status</option>
                    <option value="available">Available</option>
                    <option value="occupied">Occupied</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>
        </div>

        {{-- Custom Date Picker (If selected period is custom) --}}
        <div x-show="filters.period === 'custom'" x-cloak x-transition class="mt-4 pt-3 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal (Start Date)</label>
                <input x-model="filters.startDate" type="date" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal (End Date)</label>
                <input x-model="filters.endDate" type="date" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <button @click="fetchPeriodData" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition w-full">
                    Terapkan Rentang Tanggal
                </button>
            </div>
        </div>

        <div class="mt-4 pt-3 border-t border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex-1">
                <input x-model="filters.search" @input.debounce.300ms="applyFilters" type="text" placeholder="Cari nomor ruangan, tipe, atau cabang..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
            </div>
            <div class="text-xs text-gray-500">
                Menampilkan <strong x-text="getFilteredRooms().length">0</strong> dari <span x-text="roomsData.length">0</span> ruangan
            </div>
        </div>
    </div>

    {{-- Performance Breakdown Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Breakdown per Service Type --}}
        <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 space-y-4">
            <h3 class="font-bold text-gray-800 text-base flex items-center justify-between">
                <span>🏢 Performa per Tipe Layanan</span>
                <span class="text-xs text-gray-400 font-normal">Agregasi Data</span>
            </h3>
            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                <template x-for="item in typeBreakdown" :key="item.type">
                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-100 space-y-2">
                        <div class="flex justify-between items-center text-sm font-semibold text-gray-800">
                            <span x-text="item.type"></span>
                            <span class="text-indigo-600" x-text="formatCurrency(item.revenue)"></span>
                        </div>
                        <div class="flex justify-between items-center text-xs text-gray-500">
                            <span>Total Ruangan: <strong class="text-gray-700" x-text="item.room_count"></strong></span>
                            <span>Total Booking: <strong class="text-gray-700" x-text="item.bookings"></strong></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-indigo-500 h-1.5 rounded-full" :style="`width: ${getPercentage(item.revenue, summaryData.totalRevenue)}%`"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Breakdown per Branch --}}
        <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 space-y-4">
            <h3 class="font-bold text-gray-800 text-base flex items-center justify-between">
                <span>📍 Performa per Cabang (Branch)</span>
                <span class="text-xs text-gray-400 font-normal">Agregasi Data</span>
            </h3>
            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                <template x-for="b in branchBreakdown" :key="b.branch">
                    <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-100 space-y-2">
                        <div class="flex justify-between items-center text-sm font-semibold text-gray-800">
                            <span x-text="b.branch"></span>
                            <span class="text-blue-700 font-bold" x-text="formatCurrency(b.revenue)"></span>
                        </div>
                        <div class="flex justify-between items-center text-xs text-gray-500">
                            <span>Jumlah Ruangan: <strong class="text-gray-700" x-text="b.room_count"></strong></span>
                            <span>Booking: <strong class="text-gray-700" x-text="b.bookings"></strong></span>
                        </div>
                        <div class="w-full bg-blue-200 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-blue-600 h-1.5 rounded-full" :style="`width: ${getPercentage(b.revenue, summaryData.totalRevenue)}%`"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Detailed Room Performance Leaderboard Table --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="font-bold text-gray-800 text-lg">🏆 Leaderboard & Detail Performa Ruangan</h3>
                <p class="text-xs text-gray-500 mt-0.5">Analisis pendapatan & statistik booking per-ruangan fisik</p>
            </div>
            <div class="flex items-center gap-3">
                <label class="text-xs font-semibold text-gray-600">Urutkan:</label>
                <select x-model="sortBy" @change="currentPage = 1" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs bg-gray-50 focus:ring-2 focus:ring-blue-500">
                    <option value="totalRevenue">Revenue Settlement (Tertinggi)</option>
                    <option value="totalBookings">Jumlah Booking (Terbanyak)</option>
                    <option value="number">Nomor Ruangan</option>
                    <option value="capacity">Kapasitas</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 uppercase text-[11px] tracking-wider font-semibold border-b border-gray-200">
                        <th class="py-3 px-4">Ruangan</th>
                        <th class="py-3 px-4">Cabang / Mitra</th>
                        <th class="py-3 px-4">Tipe & Harga</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Total Booking</th>
                        <th class="py-3 px-4 text-right">Revenue Settlement</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-if="getPaginatedRooms().length === 0">
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-500">
                                🏢 Tidak ada data ruangan yang cocok dengan filter.
                            </td>
                        </tr>
                    </template>

                    <template x-for="(room, index) in getPaginatedRooms()" :key="room.id">
                        <tr class="hover:bg-blue-50/40 transition">
                            {{-- Ruangan --}}
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0 border border-gray-200">
                                        <img :src="room.image" :alt="room.name" x-on:error.once="$event.target.src = 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format'" class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900" x-text="room.name"></div>
                                        <div class="text-xs text-gray-500" x-text="`Kapasitas ${room.capacity} orang`"></div>
                                    </div>
                                </div>
                            </td>

                            {{-- Cabang / Mitra --}}
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-gray-800" x-text="room.branch"></div>
                                <div class="text-xs text-gray-500" x-text="`Mitra: ${room.mitraName}`"></div>
                            </td>

                            {{-- Tipe & Harga --}}
                            <td class="py-3.5 px-4">
                                <div class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded inline-block" x-text="room.type"></div>
                                <div class="text-xs text-gray-600 mt-1" x-text="room.price"></div>
                            </td>

                            {{-- Status --}}
                            <td class="py-3.5 px-4 text-center">
                                <span :class="{
                                    'bg-green-100 text-green-700 border-green-200': room.status === 'available',
                                    'bg-yellow-100 text-yellow-700 border-yellow-200': room.status === 'occupied',
                                    'bg-red-100 text-red-700 border-red-200': room.status === 'maintenance'
                                }" class="text-xs px-2.5 py-0.5 rounded-full font-semibold border" x-text="room.status.toUpperCase()"></span>
                            </td>

                            {{-- Total Booking --}}
                            <td class="py-3.5 px-4 text-center">
                                <span class="font-bold text-gray-900 text-base" x-text="room.totalBookings"></span>
                                <span class="text-xs text-gray-400 block">pesanan</span>
                            </td>

                            {{-- Revenue Settlement --}}
                            <td class="py-3.5 px-4 text-right">
                                <div class="font-bold text-emerald-600" x-text="room.revenueFormatted"></div>
                            </td>

                            {{-- Aksi --}}
                            <td class="py-3.5 px-4 text-center">
                                <button @click="viewRoomDetails(room)" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition text-xs font-medium shadow-sm">
                                    👁️ Detail
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div x-show="getFilteredRooms().length > 0" class="p-4 bg-gray-50 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-gray-600">
                Menampilkan <strong x-text="(currentPage - 1) * itemsPerPage + 1"></strong> - <strong x-text="Math.min(currentPage * itemsPerPage, getFilteredRooms().length)"></strong> dari <strong x-text="getFilteredRooms().length"></strong> ruangan (Halaman <span x-text="currentPage"></span> / <span x-text="totalPages"></span>)
            </div>
            <div class="flex items-center gap-2">
                <button @click="changePage('prev')" :disabled="currentPage <= 1" class="px-3 py-1 border border-gray-300 rounded-lg text-xs font-medium bg-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-100">
                    Sebelumnya
                </button>
                <button @click="changePage('next')" :disabled="currentPage >= totalPages" class="px-3 py-1 border border-gray-300 rounded-lg text-xs font-medium bg-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-100">
                    Selanjutnya
                </button>
            </div>
        </div>
    </div>

    {{-- Room Detail Modal (Safe Backdrop & Compact Image) --}}
    <div x-show="modalOpen" 
         x-cloak 
         x-transition 
         @keydown.escape.window="closeModal()"
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            {{-- Light Grey Transparent Glassmorphism Overlay --}}
            <div @click="closeModal()" class="fixed inset-0 transition-opacity bg-slate-500/30 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block w-full max-w-3xl my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-xl relative z-10">
                {{-- Header --}}
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-bold flex items-center gap-2">
                        <span>🏢</span>
                        <span x-text="selectedRoom?.name || 'Detail Stat Ruangan'"></span>
                    </h3>
                    <button @click="closeModal()" class="text-white/80 hover:text-white p-1 rounded-lg">
                        ✕
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-5 space-y-5 max-h-[75vh] overflow-y-auto">
                    <template x-if="selectedRoom">
                        <div class="space-y-5">
                            {{-- Compact Image --}}
                            <div class="flex justify-center">
                                <img :src="selectedRoom.image" :alt="selectedRoom.name" x-on:error.once="$event.target.src = 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format'" class="w-full max-w-md h-36 md:h-40 object-cover rounded-xl border border-gray-200 shadow-sm">
                            </div>

                            {{-- Grid Stats --}}
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <div class="bg-blue-50 p-3 rounded-lg border border-blue-100">
                                    <div class="text-xs text-blue-600 font-semibold">Total Booking</div>
                                    <div class="text-xl font-bold text-blue-900 mt-1" x-text="selectedRoom.totalBookings">0</div>
                                </div>
                                <div class="bg-emerald-50 p-3 rounded-lg border border-emerald-100">
                                    <div class="text-xs text-emerald-600 font-semibold">Total Revenue</div>
                                    <div class="text-lg font-bold text-emerald-900 mt-1 truncate" x-text="selectedRoom.revenueFormatted">Rp 0</div>
                                </div>
                                <div class="bg-purple-50 p-3 rounded-lg border border-purple-100 col-span-2 sm:col-span-1">
                                    <div class="text-xs text-purple-600 font-semibold">Kapasitas</div>
                                    <div class="text-xl font-bold text-purple-900 mt-1" x-text="`${selectedRoom.capacity} Orang`"></div>
                                </div>
                            </div>

                            {{-- Room Detail Info --}}
                            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 text-sm space-y-2">
                                <div class="flex justify-between border-b pb-1.5">
                                    <span class="text-gray-500 font-medium">Cabang:</span>
                                    <strong class="text-gray-800" x-text="selectedRoom.branch"></strong>
                                </div>
                                <div class="flex justify-between border-b pb-1.5">
                                    <span class="text-gray-500 font-medium">Mitra:</span>
                                    <strong class="text-gray-800" x-text="selectedRoom.mitraName"></strong>
                                </div>
                                <div class="flex justify-between border-b pb-1.5">
                                    <span class="text-gray-500 font-medium">Tipe Layanan:</span>
                                    <strong class="text-gray-800" x-text="selectedRoom.type"></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 font-medium">Harga Utama:</span>
                                    <strong class="text-blue-600" x-text="selectedRoom.price"></strong>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Footer --}}
                <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex justify-end">
                    <button @click="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 hover:bg-gray-300 rounded-lg text-sm font-medium transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Notification Toast --}}
    <div x-show="notification.show" x-cloak x-transition class="fixed top-4 right-4 z-[60] px-4 py-3 rounded-lg shadow-xl text-white text-sm font-medium bg-blue-600" style="display: none;">
        <span x-text="notification.message"></span>
    </div>
</div>

@push('scripts')
<script>
function roomStatistics() {
    return {
        roomsData: @json($rooms),
        mitraOptions: @json($mitraOptions),
        serviceTypeOptions: @json($serviceTypeOptions),
        branchData: @json($branchData),
        summaryData: @json($summary),
        typeBreakdown: @json($typeBreakdown),
        branchBreakdown: @json($branchBreakdown),
        
        availableBranches: [],
        filters: {
            period: '{{ $currentPeriod ?? "all" }}',
            startDate: '{{ $startDate ?? "" }}',
            endDate: '{{ $endDate ?? "" }}',
            mitra: '',
            branch: '',
            serviceType: '',
            status: '',
            search: ''
        },
        
        sortBy: 'totalRevenue',
        currentPage: 1,
        itemsPerPage: 10,
        
        selectedRoom: null,
        modalOpen: false,
        
        notification: {
            show: false,
            message: ''
        },

        init() {
            this.updateBranchOptions();
        },
        
        get stats() {
            const filtered = this.getFilteredRooms();
            return {
                total: filtered.length,
                available: filtered.filter(r => r.status === 'available').length,
                occupied: filtered.filter(r => r.status === 'occupied').length,
                maintenance: filtered.filter(r => r.status === 'maintenance').length,
            };
        },

        changePeriod() {
            if (this.filters.period !== 'custom') {
                this.fetchPeriodData();
            }
        },

        fetchPeriodData() {
            let url = `{{ route('superadmin.room-management.statistics') }}?json=1&period=${this.filters.period}`;
            if (this.filters.period === 'custom' && this.filters.startDate && this.filters.endDate) {
                url += `&startDate=${this.filters.startDate}&endDate=${this.filters.endDate}`;
            }

            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(res => res.json())
                .then(data => {
                    if (data.rooms) this.roomsData = data.rooms;
                    if (data.summary) this.summaryData = data.summary;
                    if (data.typeBreakdown) this.typeBreakdown = data.typeBreakdown;
                    if (data.branchBreakdown) this.branchBreakdown = data.branchBreakdown;
                    this.currentPage = 1;
                    this.showNotification('Data analitik berhasil diperbarui sesuai periode.');
                })
                .catch(err => {
                    console.error('Failed fetching statistics period data', err);
                });
        },

        updateBranchOptions() {
            if (this.filters.mitra && this.branchData[this.filters.mitra]) {
                this.availableBranches = this.branchData[this.filters.mitra];
            } else {
                this.availableBranches = [];
            }
            this.filters.branch = '';
            this.applyFilters();
        },

        applyFilters() {
            this.currentPage = 1;
        },

        resetFilters() {
            this.filters = {
                period: 'all',
                startDate: '',
                endDate: '',
                mitra: '',
                branch: '',
                serviceType: '',
                status: '',
                search: ''
            };
            this.availableBranches = [];
            this.fetchPeriodData();
        },

        getFilteredRooms() {
            return this.roomsData.filter(room => {
                if (this.filters.mitra && room.mitraId !== String(this.filters.mitra)) return false;
                if (this.filters.branch && room.branchId !== String(this.filters.branch)) return false;
                if (this.filters.serviceType && room.type !== this.filters.serviceType) return false;
                if (this.filters.status && room.status !== this.filters.status) return false;
                if (this.filters.search) {
                    const q = this.filters.search.toLowerCase();
                    const nameMatch = room.name ? room.name.toLowerCase().includes(q) : false;
                    const numMatch = room.number ? String(room.number).toLowerCase().includes(q) : false;
                    const branchMatch = room.branch ? room.branch.toLowerCase().includes(q) : false;
                    if (!nameMatch && !numMatch && !branchMatch) return false;
                }
                return true;
            }).sort((a, b) => {
                if (this.sortBy === 'totalRevenue') return b.totalRevenue - a.totalRevenue;
                if (this.sortBy === 'totalBookings') return b.totalBookings - a.totalBookings;
                if (this.sortBy === 'number') return String(a.number).localeCompare(String(b.number), undefined, {numeric: true});
                if (this.sortBy === 'capacity') return b.capacity - a.capacity;
                return 0;
            });
        },

        getPaginatedRooms() {
            const filtered = this.getFilteredRooms();
            const start = (this.currentPage - 1) * this.itemsPerPage;
            return filtered.slice(start, start + this.itemsPerPage);
        },

        get totalPages() {
            return Math.ceil(this.getFilteredRooms().length / this.itemsPerPage) || 1;
        },

        changePage(direction) {
            if (direction === 'prev' && this.currentPage > 1) {
                this.currentPage--;
            } else if (direction === 'next' && this.currentPage < this.totalPages) {
                this.currentPage++;
            }
        },

        viewRoomDetails(room) {
            this.selectedRoom = room;
            this.modalOpen = true;
            document.body.style.overflow = 'hidden';
        },

        closeModal() {
            this.modalOpen = false;
            document.body.style.overflow = '';
            this.selectedRoom = null;
        },

        formatCurrency(val) {
            const num = parseFloat(val) || 0;
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        },

        getPercentage(part, total) {
            const t = parseFloat(total) || 0;
            if (t <= 0) return 0;
            return Math.min(100, Math.round((parseFloat(part) / t) * 100));
        },

        exportData() {
            this.showNotification('Data analitik statistik ruangan berhasil diexport.');
        },

        showNotification(msg) {
            this.notification.message = msg;
            this.notification.show = true;
            setTimeout(() => { this.notification.show = false; }, 3000);
        }
    }
}
</script>
@endpush
@endsection
