@extends('layouts.superadmin')

@section('title', 'All Rooms Management')

@section('content')
<div x-data="roomManagement()" class="p-4 md:p-6 space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">🏢 All Rooms Management</h1>
            <p class="text-sm text-gray-600 mt-1">Manage and monitor all rooms across all branches and mitra</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="openStatusDashboard" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm flex items-center gap-1.5 shadow-sm">
                📊 Room Status Dashboard
            </button>
            <button @click="openAddRoomNotice" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm flex items-center gap-1.5 shadow-sm">
                ➕ Add New Room
            </button>
        </div>
    </div>

    {{-- Statistics Cards (Dynamic from Real Data) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-blue-500">
            <div class="text-sm text-gray-600 font-medium">Total Rooms</div>
            <div class="text-2xl font-bold text-gray-800 mt-1" x-text="stats.total">0</div>
            <div class="text-xs text-gray-500 mt-1">Across all active branches</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-green-500">
            <div class="text-sm text-gray-600 font-medium">Available</div>
            <div class="text-2xl font-bold text-green-600 mt-1" x-text="stats.available">0</div>
            <div class="text-xs text-gray-500 mt-1" x-text="stats.total > 0 ? Math.round((stats.available / stats.total) * 100) + '% available' : '0%'"></div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-yellow-500">
            <div class="text-sm text-gray-600 font-medium">Occupied</div>
            <div class="text-2xl font-bold text-yellow-600 mt-1" x-text="stats.occupied">0</div>
            <div class="text-xs text-gray-500 mt-1" x-text="stats.total > 0 ? Math.round((stats.occupied / stats.total) * 100) + '% of total' : '0%'"></div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-red-500">
            <div class="text-sm text-gray-600 font-medium">Maintenance</div>
            <div class="text-2xl font-bold text-red-600 mt-1" x-text="stats.maintenance">0</div>
            <div class="text-xs text-gray-500 mt-1" x-text="stats.total > 0 ? Math.round((stats.maintenance / stats.total) * 100) + '% unavailable' : '0%'"></div>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="bg-white rounded-lg shadow-md p-4 md:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                🔍 Filter & Search
            </h3>
            <button @click="filterExpanded = !filterExpanded" class="md:hidden text-blue-600 text-sm font-medium">
                <span x-text="filterExpanded ? 'Hide Filters' : 'Show Filters'"></span>
            </button>
        </div>

        <div x-show="filterExpanded" x-transition class="space-y-4">
            {{-- First Row --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mitra</label>
                    <select x-model="filters.mitra" @change="updateBranchOptions" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                        <option value="">All Mitra</option>
                        <template x-for="m in mitraOptions" :key="m.id">
                            <option :value="m.id" x-text="m.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Branch</label>
                    <select x-model="filters.branch" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                        <option value="">All Branches</option>
                        <template x-for="branch in availableBranches" :key="branch.value">
                            <option :value="branch.value" x-text="branch.text"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Service Type</label>
                    <select x-model="filters.serviceType" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                        <option value="">All Types</option>
                        <template x-for="t in serviceTypeOptions" :key="t">
                            <option :value="t" x-text="t"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select x-model="filters.status" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                        <option value="">All Status</option>
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
            </div>

            {{-- Second Row --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input x-model="filters.search" @input.debounce.300ms="applyFilters" type="text" placeholder="Room number, name, or branch..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                </div>

                <div class="flex items-end gap-2">
                    <button @click="applyFilters" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                        Apply Filters
                    </button>
                    <button @click="resetFilters" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                        Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- View Options --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white rounded-lg shadow p-4">
        <div class="flex flex-col sm:flex-row gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Group By</label>
                <select x-model="groupBy" @change="notifyChange('Grouping changed')" class="px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                    <option value="mitra">Mitra</option>
                    <option value="branch">Branch</option>
                    <option value="service_type">Service Type</option>
                    <option value="status">Status</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Sort By</label>
                <select x-model="sortBy" @change="notifyChange('Sorting changed')" class="px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                    <option value="room_number">Room Number</option>
                    <option value="name">Room Name</option>
                    <option value="capacity">Capacity</option>
                    <option value="price">Price</option>
                    <option value="status">Status</option>
                </select>
            </div>
        </div>

        <div class="text-sm text-gray-600">
            Showing <span class="font-semibold" x-text="getFilteredRooms().length > 0 ? (currentPage - 1) * itemsPerPage + 1 : 0"></span>
            to <span class="font-semibold" x-text="Math.min(currentPage * itemsPerPage, getFilteredRooms().length)"></span>
            of <span class="font-semibold" x-text="getFilteredRooms().length"></span> rooms
        </div>
    </div>

    {{-- Room Groups --}}
    <div class="space-y-4">
        <template x-if="roomGroups.length === 0">
            <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                🏢 Tidak ada room yang sesuai dengan filter.
            </div>
        </template>

        <template x-for="(group, index) in roomGroups" :key="group.id">
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                {{-- Group Header --}}
                <div @click="toggleGroup(group.id)" class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-4 cursor-pointer hover:from-blue-700 hover:to-indigo-700 transition">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <svg :class="{'rotate-0': group.expanded, '-rotate-90': !group.expanded}" class="w-5 h-5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                            <h3 class="text-base md:text-lg font-semibold" x-text="group.name"></h3>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-xs md:text-sm bg-white/20 px-3 py-1 rounded-full font-medium" x-text="`${group.rooms.length} room`"></span>
                        </div>
                    </div>
                </div>

                {{-- Group Content --}}
                <div x-show="group.expanded" x-transition class="divide-y divide-gray-200">
                    <template x-for="room in group.rooms" :key="room.id">
                        <div class="p-4 hover:bg-blue-50/50 transition">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                {{-- Room Info --}}
                                <div class="flex-1">
                                    <div class="flex items-start gap-4">
                                        {{-- Room Image --}}
                                        <div class="w-20 h-20 rounded-lg flex-shrink-0 overflow-hidden bg-gray-100 border border-gray-200 shadow-sm">
                                            <img :src="room.image" :alt="room.name" x-on:error.once="$event.target.src = 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format'" class="w-full h-full object-cover">
                                        </div>

                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h4 class="font-semibold text-gray-900 text-base" x-text="room.name"></h4>
                                                <span :class="{
                                                    'bg-green-100 text-green-700 border-green-200': room.status === 'available',
                                                    'bg-yellow-100 text-yellow-700 border-yellow-200': room.status === 'occupied',
                                                    'bg-red-100 text-red-700 border-red-200': room.status === 'maintenance'
                                                }" class="text-xs px-2.5 py-0.5 rounded-full font-medium border" x-text="room.status.toUpperCase()"></span>
                                            </div>
                                            <div class="text-sm text-gray-600 mt-1.5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-y-1 gap-x-4">
                                                <div><span class="text-gray-400">Nomor:</span> <span class="font-medium text-gray-800" x-text="room.number"></span></div>
                                                <div><span class="text-gray-400">Tipe:</span> <span class="font-medium text-gray-800" x-text="room.type"></span></div>
                                                <div><span class="text-gray-400">Kapasitas:</span> <span class="font-medium text-gray-800" x-text="`${room.capacity} Orang`"></span></div>
                                                <div><span class="text-gray-400">Harga:</span> <span class="text-blue-600 font-semibold" x-text="room.price"></span></div>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-1 flex items-center gap-3">
                                                <span>🏢 Cabang: <strong class="text-gray-700" x-text="room.branch"></strong></span>
                                                <span>🤝 Mitra: <strong class="text-gray-700" x-text="room.mitraName"></strong></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Actions --}}
                                <div class="flex flex-wrap items-center gap-2 pt-2 lg:pt-0 border-t lg:border-t-0 border-gray-100">
                                    <button @click="viewRoomDetails(room)" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition text-xs font-medium flex items-center gap-1.5 shadow-sm">
                                        👁️ View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Pagination --}}
    <div x-show="getFilteredRooms().length > 0" class="flex flex-col sm:flex-row items-center justify-between bg-white rounded-lg shadow p-4 gap-3">
        <div class="text-sm text-gray-600">
            Showing <span class="font-semibold" x-text="(currentPage - 1) * itemsPerPage + 1"></span>
            to <span class="font-semibold" x-text="Math.min(currentPage * itemsPerPage, getFilteredRooms().length)"></span>
            of <span class="font-semibold" x-text="getFilteredRooms().length"></span> rooms (Page <span class="font-semibold" x-text="currentPage"></span> of <span class="font-semibold" x-text="totalPages"></span>)
        </div>
        <div class="flex items-center gap-2">
            <button @click="changePage('prev')" 
                    :disabled="parseInt(currentPage) <= 1"
                    class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium bg-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50">
                Previous
            </button>
            <span class="text-xs font-medium text-gray-700 px-2">
                <span x-text="currentPage"></span> / <span x-text="totalPages"></span>
            </span>
            <button @click="changePage('next')" 
                    :disabled="parseInt(currentPage) >= totalPages"
                    class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium bg-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50">
                Next
            </button>
        </div>
    </div>

    {{-- Room Detail Modal (Safe Backdrop & Clean Scroll Restore) --}}
    <div x-show="modalOpen" 
         x-cloak 
         x-transition 
         @keydown.escape.window="closeModal()"
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            {{-- Background overlay (Light Grey Transparent Glassmorphism) --}}
            <div @click="closeModal()" class="fixed inset-0 transition-opacity bg-slate-500/30 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            {{-- Modal panel --}}
            <div class="inline-block w-full max-w-3xl my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-xl relative z-10">
                {{-- Modal Header --}}
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-xl">🏢</span>
                            <h3 class="text-lg md:text-xl font-bold" x-text="selectedRoom?.name || 'Room Details'"></h3>
                        </div>
                        <button @click="closeModal()" class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-5 max-h-[75vh] overflow-y-auto">
                    <template x-if="selectedRoom">
                        <div class="space-y-6">
                            {{-- Room Image (Compact & Centered) --}}
                            <div class="flex justify-center">
                                <img :src="selectedRoom.image" :alt="selectedRoom.name" x-on:error.once="$event.target.src = 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format'" class="w-full max-w-md h-36 md:h-40 object-cover rounded-xl border border-gray-200 shadow-sm">
                            </div>

                            {{-- Room Info Grid --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-200">
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex justify-between border-b border-gray-200 pb-1.5">
                                        <span class="font-semibold text-gray-600">Nomor Ruangan:</span>
                                        <span class="font-medium text-gray-900" x-text="selectedRoom.number"></span>
                                    </div>
                                    <div class="flex justify-between border-b border-gray-200 pb-1.5">
                                        <span class="font-semibold text-gray-600">Tipe Layanan:</span>
                                        <span class="font-medium text-gray-900" x-text="selectedRoom.type"></span>
                                    </div>
                                    <div class="flex justify-between border-b border-gray-200 pb-1.5">
                                        <span class="font-semibold text-gray-600">Kapasitas:</span>
                                        <span class="font-medium text-gray-900" x-text="`${selectedRoom.capacity} Orang`"></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-semibold text-gray-600">Harga Aktif:</span>
                                        <span class="text-blue-600 font-bold" x-text="selectedRoom.price"></span>
                                    </div>
                                </div>
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex justify-between border-b border-gray-200 pb-1.5">
                                        <span class="font-semibold text-gray-600">Cabang:</span>
                                        <span class="font-medium text-gray-900" x-text="selectedRoom.branch"></span>
                                    </div>
                                    <div class="flex justify-between border-b border-gray-200 pb-1.5">
                                        <span class="font-semibold text-gray-600">Mitra:</span>
                                        <span class="font-medium text-gray-900" x-text="selectedRoom.mitraName"></span>
                                    </div>
                                    <div class="flex justify-between border-b border-gray-200 pb-1.5">
                                        <span class="font-semibold text-gray-600">Lantai & Ukuran:</span>
                                        <span class="font-medium text-gray-900" x-text="`Lantai ${selectedRoom.floor || 1} (${selectedRoom.size || '-'} m²)`"></span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="font-semibold text-gray-600">Status Operasional:</span>
                                        <span :class="{
                                            'bg-green-100 text-green-700 border-green-200': selectedRoom.status === 'available',
                                            'bg-yellow-100 text-yellow-700 border-yellow-200': selectedRoom.status === 'occupied',
                                            'bg-red-100 text-red-700 border-red-200': selectedRoom.status === 'maintenance'
                                        }" class="px-2.5 py-0.5 rounded-full text-xs font-semibold border" x-text="selectedRoom.status.toUpperCase()"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Price Packages --}}
                            <template x-if="selectedRoom.pricePackages && selectedRoom.pricePackages.length > 0">
                                <div>
                                    <h4 class="font-semibold text-gray-800 text-sm mb-2 flex items-center justify-between">
                                        <span>💰 Opsi Paket Harga Aktif (Tabel `service_prices`)</span>
                                        <span class="text-xs text-gray-500 font-normal" x-text="`${selectedRoom.pricePackages.length} opsi paket`"></span>
                                    </h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-36 overflow-y-auto pr-1">
                                        <template x-for="pkg in selectedRoom.pricePackages" :key="pkg.id">
                                            <div class="p-2.5 bg-blue-50/70 border border-blue-200 rounded-lg flex items-center justify-between text-xs shadow-sm">
                                                <span class="text-gray-600 font-medium" x-text="pkg.duration_display"></span>
                                                <span class="font-bold text-blue-700" x-text="pkg.price_formatted"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            {{-- Facilities --}}
                            <div>
                                <h4 class="font-semibold text-gray-800 text-sm mb-2">Fasilitas Standar</h4>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="facility in selectedRoom.facilities" :key="facility">
                                        <span class="px-3 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-xs font-medium" x-text="facility"></span>
                                    </template>
                                </div>
                            </div>

                        </div>
                    </template>
                </div>

                {{-- Modal Footer --}}
                <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3 border-t border-gray-200">
                    <button @click="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 hover:bg-gray-300 rounded-lg transition text-sm font-medium">
                        Tutup Modal
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div x-show="notification.show" 
         x-transition 
         x-cloak 
         class="fixed top-4 right-4 z-[60] px-5 py-3 rounded-lg shadow-xl flex items-center gap-3 border text-sm font-medium" 
         :class="{
             'bg-green-600 text-white border-green-700': notification.type === 'success',
             'bg-red-600 text-white border-red-700': notification.type === 'error',
             'bg-orange-500 text-white border-orange-600': notification.type === 'warning',
             'bg-blue-600 text-white border-blue-700': notification.type === 'info'
         }" 
         style="display: none;">
        <span x-text="notification.message"></span>
    </div>
</div>

@push('scripts')
<script>
function roomManagement() {
    return {
        // Filter state
        filterExpanded: true,
        filters: {
            mitra: '',
            branch: '',
            serviceType: '',
            status: '',
            search: ''
        },
        
        // View options
        groupBy: 'mitra',
        sortBy: 'room_number',
        
        // Pagination
        currentPage: 1,
        itemsPerPage: 20,

        get totalPages() {
            const filtered = this.getFilteredRooms();
            const perPage = parseInt(this.itemsPerPage) || 20;
            return Math.max(1, Math.ceil(filtered.length / perPage));
        },
        
        // Modal state
        modalOpen: false,
        selectedRoom: null,
        
        // Notification state
        notification: {
            show: false,
            message: '',
            type: 'info'
        },
        
        // Referensi dropdown (dari server)
        mitraOptions: @json($mitraOptions),
        serviceTypeOptions: @json($serviceTypeOptions),

        // Branch data: { mitraId: [ {value, text} ] }
        branchData: @json($branchData),
        availableBranches: [],
        
        // Data room nyata dari server (read-only monitor)
        allRooms: @json($rooms),

        // Room groups (di-generate dari paginated rooms)
        roomGroups: [],
        
        // Stats
        stats: {
            total: 0,
            available: 0,
            occupied: 0,
            maintenance: 0
        },
        
        // Initialization
        init() {
            this.calculateStats();
            this.updateRoomGroups();
        },
        
        // Calculate statistics
        calculateStats() {
            const filtered = this.getFilteredRooms();
            this.stats.total = filtered.length;
            this.stats.available = filtered.filter(r => r.status === 'available').length;
            this.stats.occupied = filtered.filter(r => r.status === 'occupied').length;
            this.stats.maintenance = filtered.filter(r => r.status === 'maintenance').length;
        },
        
        // Get filtered rooms
        getFilteredRooms() {
            let filtered = [...this.allRooms];
            
            if (this.filters.mitra) {
                filtered = filtered.filter(r => String(r.mitraId) === String(this.filters.mitra));
            }
            if (this.filters.branch) {
                filtered = filtered.filter(r => String(r.branchId) === String(this.filters.branch));
            }
            if (this.filters.serviceType) {
                filtered = filtered.filter(r => r.type === this.filters.serviceType);
            }
            if (this.filters.status) {
                filtered = filtered.filter(r => r.status === this.filters.status);
            }
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(r => 
                    (r.name && r.name.toLowerCase().includes(search)) ||
                    (r.number && r.number.toLowerCase().includes(search)) ||
                    (r.branch && r.branch.toLowerCase().includes(search)) ||
                    (r.mitraName && r.mitraName.toLowerCase().includes(search))
                );
            }
            
            return filtered;
        },

        // Get rooms for active page
        getPaginatedFilteredRooms() {
            const filtered = this.getFilteredRooms();
            const perPage = parseInt(this.itemsPerPage) || 20;
            const start = (this.currentPage - 1) * perPage;
            return filtered.slice(start, start + perPage);
        },
        
        // Sort rooms
        sortRooms(rooms) {
            const sorted = [...rooms];
            
            switch(this.sortBy) {
                case 'room_number':
                    return sorted.sort((a, b) => String(a.number).localeCompare(String(b.number)));
                case 'name':
                    return sorted.sort((a, b) => String(a.name).localeCompare(String(b.name)));
                case 'capacity':
                    return sorted.sort((a, b) => b.capacity - a.capacity);
                case 'price':
                    return sorted.sort((a, b) => b.priceValue - a.priceValue);
                case 'status':
                    return sorted.sort((a, b) => String(a.status).localeCompare(String(b.status)));
                default:
                    return sorted;
            }
        },
        
        // Update room groups based on groupBy & paginated rooms
        updateRoomGroups() {
            const paginated = this.getPaginatedFilteredRooms();
            const sorted = this.sortRooms(paginated);
            
            let groups = {};
            
            switch(this.groupBy) {
                case 'mitra':
                    sorted.forEach(room => {
                        const mId = room.mitraId || 'none';
                        if (!groups[mId]) {
                            groups[mId] = {
                                id: `mitra-${mId}`,
                                name: `🤝 ${room.mitraName || 'Tanpa Mitra'}`,
                                expanded: true,
                                rooms: []
                            };
                        }
                        groups[mId].rooms.push(room);
                    });
                    break;
                    
                case 'branch':
                    sorted.forEach(room => {
                        const bId = room.branchId || 'none';
                        if (!groups[bId]) {
                            groups[bId] = {
                                id: `branch-${bId}`,
                                name: `🏢 ${room.branch || 'Tanpa Cabang'}`,
                                expanded: true,
                                rooms: []
                            };
                        }
                        groups[bId].rooms.push(room);
                    });
                    break;
                    
                case 'service_type':
                    sorted.forEach(room => {
                        const typeKey = room.type || 'Lainnya';
                        if (!groups[typeKey]) {
                            groups[typeKey] = {
                                id: `type-${typeKey.replace(/\s+/g, '-')}`,
                                name: `📦 ${typeKey}`,
                                expanded: true,
                                rooms: []
                            };
                        }
                        groups[typeKey].rooms.push(room);
                    });
                    break;
                    
                case 'status':
                    sorted.forEach(room => {
                        const st = room.status || 'available';
                        if (!groups[st]) {
                            const icons = { 'available': '✅', 'occupied': '🔒', 'maintenance': '🔧' };
                            const names = { 'available': 'Available', 'occupied': 'Occupied', 'maintenance': 'Maintenance' };
                            groups[st] = {
                                id: `status-${st}`,
                                name: `${icons[st] || '📌'} ${names[st] || st}`,
                                expanded: true,
                                rooms: []
                            };
                        }
                        groups[st].rooms.push(room);
                    });
                    break;
            }
            
            this.roomGroups = Object.values(groups);
        },
        
        // Methods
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
            this.calculateStats();
            this.updateRoomGroups();
        },
        
        resetFilters() {
            this.filters = {
                mitra: '',
                branch: '',
                serviceType: '',
                status: '',
                search: ''
            };
            this.availableBranches = [];
            this.currentPage = 1;
            this.calculateStats();
            this.updateRoomGroups();
            this.showNotification('Filter telah di-reset.', 'info');
        },
        
        toggleGroup(groupId) {
            const group = this.roomGroups.find(g => g.id === groupId);
            if (group) {
                group.expanded = !group.expanded;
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
        
        openAddRoomNotice() {
            this.showNotification('Penambahan room baru dilakukan oleh Admin Cabang pada panel cabang masing-masing.', 'info');
        },

        setMaintenance() {
            this.showNotification('Halaman ini read-only untuk Super Admin. Perubahan status maintenance dikelola oleh Admin Cabang.', 'warning');
        },
        
        viewCalendar(room = null) {
            const roomName = room ? room.name : 'Ruangan';
            this.showNotification(`Kalender booking untuk ${roomName} tersedia di modul Booking Management.`, 'info');
        },
        
        editDetails(room = null) {
            this.showNotification('Manajemen harga & spesifikasi detail ruangan dapat diakses melalui menu Pricing Management.', 'info');
        },
        
        openStatusDashboard() {
            this.showNotification('Status okupansi & statistik ruangan lengkap dapat dilihat pada menu Reports -> Occupancy Report.', 'info');
        },
        
        changePage(page) {
            let targetPage = parseInt(this.currentPage) || 1;
            const total = this.totalPages;
            
            if (page === 'prev' && targetPage > 1) {
                targetPage = targetPage - 1;
            } else if (page === 'next' && targetPage < total) {
                targetPage = targetPage + 1;
            } else if (!isNaN(parseInt(page, 10))) {
                targetPage = parseInt(page, 10);
            }
            
            if (targetPage >= 1 && targetPage <= total) {
                this.currentPage = targetPage;
                this.updateRoomGroups();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        
        notifyChange(message) {
            this.updateRoomGroups();
            this.showNotification(message, 'info');
        },
        
        showNotification(message, type = 'info') {
            this.notification = {
                show: true,
                message: message,
                type: type
            };
            
            setTimeout(() => {
                this.notification.show = false;
            }, 3000);
        }
    }
}
</script>
@endpush

@push('styles')
<style>
    [x-cloak] { 
        display: none !important; 
    }
    
    .max-h-\[75vh\]::-webkit-scrollbar {
        width: 6px;
    }
    .max-h-\[75vh\]::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 10px;
    }
    .max-h-\[75vh\]::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
    .max-h-\[75vh\]::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
</style>
@endpush
@endsection