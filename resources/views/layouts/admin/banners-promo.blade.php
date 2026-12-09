@extends('layouts.admin')

@section('title', 'Banner Promo Management')

@section('content')
{{-- Toast Notification Container --}}
<div id="toast-container"
     style="position:fixed;top:1.25rem;right:1.25rem;z-index:9999;display:flex;flex-direction:column;gap:0.5rem;pointer-events:none;min-width:320px;">
</div>

<div class="container-fluid px-4 py-6" x-data="bannerManagement()" x-init="init()">
    <!-- Include Modals dari file asli -->
    @include('layouts.admin.components.banners-modals')
    <!-- Header Section -->
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Banner Promo Management</h1>
                <p class="text-gray-600">Upload and manage promotional banners for customer pages</p>
            </div>
            <button @click="openCreateModal()"
                    class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Generate Promo
            </button>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="-mb-px flex space-x-12" aria-label="Tabs">
            <button @click="activeTypeTab = 1" class="whitespace-nowrap py-4 px-4 border-b-2 font-semibold text-base tracking-wide transition-colors"
                    :class="activeTypeTab === 1 ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'">
                Banner
            </button>
            <button @click="activeTypeTab = 2" class="whitespace-nowrap py-4 px-4 border-b-2 font-semibold text-base tracking-wide transition-colors"
                    :class="activeTypeTab === 2 ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'">
                Discount
            </button>
            <button @click="activeTypeTab = 3" class="whitespace-nowrap py-4 px-4 border-b-2 font-semibold text-base tracking-wide transition-colors"
                    :class="activeTypeTab === 3 ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'">
                Voucher
            </button>
        </nav>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Banners</p>
                    <p class="text-2xl font-bold text-gray-900" x-text="stats.total"></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Active</p>
                    <p class="text-2xl font-bold text-green-600" x-text="stats.active"></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Inactive</p>
                    <p class="text-2xl font-bold text-gray-600" x-text="stats.inactive"></p>
                </div>
                <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Expired</p>
                    <p class="text-2xl font-bold text-red-600" x-text="stats.expired"></p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Section -->
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Search -->
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Search Banner</label>
                <div class="relative">
                    <input type="text"
                           x-model="filters.search"
                           @input.debounce.300ms="applyFilters()"
                           placeholder="Search by title..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <svg class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 transform -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </div>
            <!-- Category filter removed as Tabs handle it conceptually -->

            <!-- Filter by Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select x-model="filters.status"
                        @change="applyFilters()"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="ended">Expired</option>
                    <option value="upcoming">Upcoming</option>
                </select>
            </div>
        </div>

        <!-- Filter Buttons -->
        <div class="flex flex-wrap gap-3 mt-4">
            <button @click="applyFilters()"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                Apply Filter
            </button>
            <button @click="resetFilters()"
                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                Reset Filter
            </button>
        </div>
    </div>

    <!-- Loading State -->
    <template x-if="loading">
        <div class="text-center py-12">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
            <p class="text-gray-600 mt-4">Loading banners...</p>
        </div>
    </template>

    <!-- Banner Grid -->
    <template x-if="!loading && filteredBanners.length > 0">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="banner in filteredBanners" :key="banner.id">
            <div class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow"
                 :class="{
                     'opacity-75': banner.status === 'inactive',
                     'opacity-60': banner.status === 'ended'
                 }">

                <!-- Banner Image (Only for Banner type) -->
                <div x-show="banner.promo_type_id == 1" class="relative h-48 bg-gray-200">
                    <img :src="getBannerImageUrl(banner)" :alt="banner.name" class="w-full h-full object-cover">
                    <div class="absolute top-3 right-3">
                        <span class="px-3 py-1 text-white text-xs font-semibold rounded-full"
                              :class="{
                                  'bg-green-500': banner.status === 'active',
                                  'bg-gray-500': banner.status === 'inactive',
                                  'bg-red-500': banner.status === 'ended',
                                  'bg-blue-500': banner.status === 'upcoming'
                              }"
                              x-text="getStatusText(banner.status)">
                        </span>
                    </div>
                    <div class="absolute top-3 left-3">
                        <span class="px-3 py-1 bg-white text-gray-700 text-xs font-semibold rounded-full"
                              x-text="banner.category.name">
                        </span>
                    </div>
                    <!-- Discount Badge -->
                    <div class="absolute bottom-3 right-3" x-show="banner.discount_amount > 0">
                        <span class="px-3 py-1 bg-blue-600 bg-opacity-90 backdrop-blur-sm text-white text-xs font-bold rounded-lg shadow"
                              x-text="banner.discount_type === 'percentage' ? (banner.discount_amount + '% OFF') : ('Rp ' + new Intl.NumberFormat('id-ID').format(banner.discount_amount))">
                        </span>
                    </div>
                </div>

                <!-- Ticket Style Header (For Discount / Voucher) -->
                <div x-show="banner.promo_type_id != 1" class="relative p-6 bg-gradient-to-r from-blue-500 to-blue-700 text-white text-center border-b-2 border-dashed border-gray-300">
                    <div class="absolute top-3 right-3">
                        <span class="px-2 py-1 text-blue-700 bg-white text-xs font-bold rounded-full"
                              x-text="banner.discount_type === 'percentage' ? (banner.discount_amount + '% OFF') : ('Rp ' + new Intl.NumberFormat('id-ID').format(banner.discount_amount))">
                        </span>
                    </div>
                    <div class="absolute top-3 left-3">
                        <span class="px-2 py-1 text-white text-xs font-semibold rounded bg-black bg-opacity-30"
                              :class="{
                                  'bg-green-500': banner.status === 'active',
                                  'bg-gray-500': banner.status === 'inactive',
                                  'bg-red-500': banner.status === 'ended',
                                  'bg-blue-400': banner.status === 'upcoming'
                              }"
                              x-text="getStatusText(banner.status)">
                        </span>
                    </div>
                    <h3 class="text-2xl font-bold mt-4 tracking-wider" x-text="banner.code || 'NO-CODE'"></h3>
                    <p class="text-blue-100 text-sm mt-1" x-text="banner.category ? banner.category.name : 'Voucher'"></p>

                    <!-- Ticket cutouts -->
                    <div class="absolute -bottom-3 -left-3 w-6 h-6 bg-gray-100 rounded-full"></div>
                    <div class="absolute -bottom-3 -right-3 w-6 h-6 bg-gray-100 rounded-full"></div>
                </div>

                <!-- Banner Info -->
                <div class="p-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2" x-text="banner.name"></h3>

                    <!-- Kode Banner (Show only if Banner type) -->
                    <div class="mb-2" x-show="banner.promo_type_id == 1">
                        <span class="inline-block px-2 py-1 bg-gray-100 text-gray-800 text-xs font-mono rounded border"
                              x-text="'Kode: ' + (banner.code || '-')">
                        </span>
                    </div>

                    <p class="text-sm text-gray-600 mb-3 line-clamp-2" x-text="banner.description || 'No description'"></p>

                    <div class="space-y-2 mb-4">
                        <div class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span x-text="formatLocations(banner.locations)"></span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <!-- Format tanggal tanpa waktu -->
                            <span x-text="`${formatDateOnly(banner.start_date)} - ${formatDateOnly(banner.end_date)}`"></span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-2">
                        <button @click="previewBanner(banner)"
                                class="flex-1 px-3 py-2 bg-blue-100 text-blue-700 text-sm rounded-lg hover:bg-blue-200 transition-colors font-medium flex items-center justify-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            Preview
                        </button>
                        <button @click="openEditModal(banner)"
                                class="flex-1 px-3 py-2 bg-gray-100 text-gray-700 text-sm rounded-lg hover:bg-gray-200 transition-colors font-medium flex items-center justify-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                            Edit
                        </button>
                        <button @click="confirmDelete(banner)"
                                class="px-3 py-2 bg-red-100 text-red-700 text-sm rounded-lg hover:bg-red-200 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

    <!-- Empty State -->
    <template x-if="!loading && filteredBanners.length === 0">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No banners found</h3>
            <p class="text-sm text-gray-500 mb-4" x-text="hasActiveFilters ? 'Try adjusting your filters or search terms' : 'Get started by uploading your first banner'"></p>
            <template x-if="!hasActiveFilters">
                <button @click="openCreateModal()"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                    Upload First Banner
                </button>
            </template>
        </div>
    </template>

    <!-- Pagination -->
    <template x-if="!loading && filteredBanners.length > 0">
        <div class="mt-6 flex flex-col sm:flex-row justify-between items-center gap-4">
            <p class="text-sm text-gray-600" x-text="`Showing 1 to ${filteredBanners.length} of ${banners.length} banners`"></p>
            <!-- Pagination akan diimplement nanti -->
        </div>
    </template>
</div>

@push('scripts')
<script>
function bannerManagement() {
    return {
        // State
        loading: false,
        banners: [],
        activeTypeTab: 1, // 1 = Banner, 2 = Discount, 3 = Voucher

        // Data yang diperlukan untuk template
        categories: [],
        availableLocations: [],
        promoTypes: [],
        service_types: [],
        serviceTypes: [],

        roomTypes: [],
        customerFilter: '',
        customerSearch: '',
        targetCustomersList: [],

        // Filters
        filters: {
            search: '',
            status: '',
            category: '',
            location: ''
        },
        
        get filteredTargetCustomers() {
            if (!this.customerSearch) return this.targetCustomersList;
            const term = this.customerSearch.toLowerCase();
            return this.targetCustomersList.filter(c =>
                (c.name && c.name.toLowerCase().includes(term)) ||
                (c.email && c.email.toLowerCase().includes(term))
            );
        },

        get isAllCustomersSelected() {
            return this.filteredTargetCustomers.length > 0 &&
                   this.filteredTargetCustomers.every(c => this.form.target_users.includes(c.id));
        },

        // Computed property untuk cek active filters
        get hasActiveFilters() {
            return Object.values(this.filters).some(value =>
                value !== '' && value !== null && value !== undefined
            );
        },

        // Stats - akan dihitung secara real-time
        get stats() {
            const total = this.filteredBanners.length;
            const active = this.filteredBanners.filter(b => b.status === 'active').length;
            const inactive = this.filteredBanners.filter(b => b.status === 'inactive').length;
            const expired = this.filteredBanners.filter(b => b.status === 'expired' || b.status === 'ended').length;

            return {
                total,
                active,
                inactive,
                expired
            };
        },

        // Filtered banners berdasarkan criteria
        get filteredBanners() {
            let filtered = this.banners;

            if (this.filters.search) {
                const searchTerm = this.filters.search.toLowerCase();
                filtered = filtered.filter(banner =>
                    banner.name.toLowerCase().includes(searchTerm) ||
                    (banner.description && banner.description.toLowerCase().includes(searchTerm))
                );
            }

            if (this.filters.status) {
                filtered = filtered.filter(banner => banner.status === this.filters.status);
            }

            // Filter berdasarkan Tab yang aktif (Banner / Discount / Voucher)
            filtered = filtered.filter(banner => banner.promo_type_id == this.activeTypeTab);

            if (this.filters.location) {
                filtered = filtered.filter(banner =>
                    banner.locations && banner.locations.includes(this.filters.location)
                );
            }

            return filtered;
        },

        // Modals
        modals: {
            createEdit: {
                open: false,
                isEdit: false,
                loading: false
            },
            delete: {
                open: false,
                banner: null,
                loading: false
            },
            preview: {
                open: false,
                banner: null
            }
        },

        // Form
        form: {
            name: '',
            code: '',
            description: '',
            promo_type_id: null,
            promo_category_id: null,
            locations: [],
            start_date: '',
            end_date: '',
            priority: 1,
            status: 'draft',

            // New fields
            service_types: [],
            discount_type: 'percentage',
            discount_sponsor: 'urban',
            discount_amount: 0,
            min_transaction: 0,
            usage_limit: null,
            usage_per_user: 1,
            target_users: [],

            imagePreview: null,
            imageFile: null,
            imageMeta: null,
            loading: false,
            fieldErrors: {
                name: '',
                description: '',
                promo_type_id: '',
                promo_category_id: '',
                locations: '',
                start_date: '',
                end_date: '',
                priority: '',
                status: '',
                service_types: '',
                discount_type: '',
                discount_amount: '',
                min_transaction: '',
                usage_limit: '',
                usage_per_user: '',
                image: ''
            }
        },

        // Initialize
        async init() {
            console.log('✅ Banner Management Initialized');
            this.service_types = [];
            await this.loadInitialData();
            await this.loadBanners();
            await this.loadCategories();
            await this.loadServiceTypes();
        },

        // Load initial data (categories & locations)
        async loadInitialData() {
            try {
                // Load promo types
                await this.loadPromoTypes();

                // Load locations dari API
                await this.loadLocations();

                // Load categories berdasarkan promo type pertama
                if (this.promoTypes.length > 0) {
                    await this.loadCategories(this.promoTypes[0].id);
                }

            } catch (error) {
                console.error('Error loading initial data:', error);
            }
        },

        async loadPromoTypes() {
            try {
                console.log('🔄 Loading promo types...');

                const response = await fetch('/admin/banners/api/types');

                if (response.ok) {
                    const result = await response.json();

                    if (Array.isArray(result)) {
                        this.promoTypes = result;
                        console.log(`✅ ${this.promoTypes.length} promo types loaded`);
                    } else {
                        console.warn('Unexpected response format:', result);
                        this.promoTypes = [];
                    }
                }
            } catch (error) {
                console.error('Error loading promo types:', error);
                this.promoTypes = [];
            }
        },

        async loadLocations() {
            try {
                console.log('📍 Loading locations from API...');

                const response = await fetch('/admin/banners/api/locations');

                if (response.ok) {
                    const locations = await response.json();

                    if (Array.isArray(locations)) {
                        this.availableLocations = locations.map(loc => ({
                            id: loc.id,
                            name: loc.name,
                            code: loc.code || loc.id.toString()
                        }));
                        console.log(`✅ ${this.availableLocations.length} locations loaded`);
                    } else {
                        throw new Error('Invalid locations data format');
                    }
                } else {
                    throw new Error(`API returned ${response.status}`);
                }

            } catch (error) {
                console.warn('⚠️ Error loading locations:', error);

                // Fallback hanya jika API gagal
                this.availableLocations = this.getFallbackLocations();
                console.log('🔄 Using fallback locations');
            }
        },

        // Fallback hanya untuk emergency
        getFallbackLocations() {
            return [
                { id: 1, name: 'Urban Office - Merr', code: '1' },
                { id: 2, name: 'Urban Office - Grand Sungkono', code: '2' },
                { id: 3, name: 'Urban Office - Gorebiz', code: '3' }
            ];
        },

        async loadServiceTypes() {
            try {
                const response = await fetch('/admin/banners/api/service-types');
                if (response.ok) {
                    const result = await response.json();
                    if (result.success && Array.isArray(result.data)) {
                        this.roomTypes = result.data;
                    } else {
                        this.roomTypes = [];
                    }
                } else {
                    throw new Error(`API returned ${response.status}`);
                }
            } catch (error) {
                console.warn('⚠️ Error loading service types:', error);
                this.roomTypes = [];
            }
        },

        async loadTargetCustomers() {
            try {
                let apiUrl = '/admin/banners/api/customers';
                if (this.customerFilter) {
                    apiUrl += `?room_type=${encodeURIComponent(this.customerFilter)}`;
                }
                const response = await fetch(apiUrl);
                if (response.ok) {
                    const result = await response.json();
                    this.targetCustomersList = (result.success && Array.isArray(result.data)) ? result.data : [];
                } else {
                    throw new Error(`API returned ${response.status}`);
                }
            } catch (error) {
                console.warn('⚠️ Error loading target customers:', error);
                this.targetCustomersList = [];
            }
        },

        toggleSelectAllCustomers() {
            const visibleIds = this.filteredTargetCustomers.map(c => c.id);
            if (this.isAllCustomersSelected) {
                this.form.target_users = this.form.target_users.filter(id => !visibleIds.includes(id));
            } else {
                this.form.target_users = [...new Set([...this.form.target_users, ...visibleIds])];
            }
        },

        // Helper untuk toggle "All Services"
        toggleAllServices(event) {
            if (event.target.checked) {
                this.form.service_types = ['all-services'];
            } else {
                this.form.service_types = [];
            }
        },

        // Helper untuk get selected service names
        getSelectedServiceNames() {
            if (this.form.service_types.includes('all-services')) {
                return 'All Services';
            }

            return this.form.service_types
                .map(serviceId => {
                    const service = this.serviceTypes.find(s => s.id == serviceId);
                    return service ? service.name : `Service ${serviceId}`;
                })
                .join(', ');
        },

        // Update validation untuk handle 'all-services'
        validateServiceTypes() {
            if (this.form.promo_type_id != 2) return null;

            if (!this.form.service_types || this.form.service_types.length === 0) {
                return 'Please select at least one service type';
            }

            return null;
        },

        // Load categories berdasarkan promo type
        async loadCategories(promoTypeId = null) {
            if (this.form.promo_type_id == 3) {
                this.loadTargetCustomers();
            }
            try {
                console.log('📥 Loading categories...', promoTypeId ? `for type: ${promoTypeId}` : 'all categories');

                let apiUrl = '/admin/banners/api/categories';

                if (promoTypeId) {
                    apiUrl += `?type_id=${promoTypeId}`;
                }

                const response = await fetch(apiUrl);

                if (response.ok) {
                    const categoriesData = await response.json();

                    let processedCategories = [];

                    if (Array.isArray(categoriesData)) {
                        processedCategories = categoriesData;
                    } else if (categoriesData.data && Array.isArray(categoriesData.data)) {
                        processedCategories = categoriesData.data;
                    } else if (categoriesData.categories && Array.isArray(categoriesData.categories)) {
                        processedCategories = categoriesData.categories;
                    }

                    if (processedCategories.length > 0) {
                        this.categories = processedCategories;
                        console.log(`✅ ${this.categories.length} categories loaded`);
                        return processedCategories;
                    } else {
                        throw new Error('No categories data received');
                    }
                } else {
                    throw new Error(`API returned ${response.status}`);
                }

            } catch (error) {
                console.warn('⚠️ Error loading categories from API:', error);

                const fallbackCategories = this.getFallbackCategories(promoTypeId);
                this.categories = fallbackCategories;
                console.log(`🔄 Using ${fallbackCategories.length} fallback categories`);

                return fallbackCategories;
            }
        },

        // Helper function untuk fallback categories
        getFallbackCategories(promoTypeId = null) {
            const allCategories = [
                { id: 1, name: 'Hero Banner', promo_type_id: 1 },
                { id: 2, name: 'Section Banner', promo_type_id: 1 },
                { id: 3, name: 'Sidebar Banner', promo_type_id: 1 },
                { id: 4, name: 'Popup Banner', promo_type_id: 1 },
                { id: 5, name: 'Percentage Discount', promo_type_id: 2 },
                { id: 6, name: 'Fixed Amount Discount', promo_type_id: 2 },
                { id: 7, name: 'Special Offer', promo_type_id: 2 },
                { id: 8, name: 'Seasonal Promotion', promo_type_id: 2 }
            ];

            if (promoTypeId) {
                return allCategories.filter(cat => cat.promo_type_id == promoTypeId);
            }

            return allCategories;
        },

        async loadBanners() {
            try {
                this.loading = true;

                const response = await fetch('/admin/banners/api/data');

                console.log('🔗 Loading banners from:', response.url);

                if (response.ok) {
                    const result = await response.json();
                    if (result.success) {
                        this.banners = result.data || [];
                        console.log('✅ Banners loaded from API:', this.banners.length);
                    } else {
                        console.error('❌ API returned error:', result.message);
                    }
                } else {
                    console.error('❌ HTTP Error:', response.status, response.statusText);

                    const altResponse = await fetch('/admin/banners/api/data');
                    if (altResponse.ok) {
                        const result = await altResponse.json();
                        this.banners = result.data || [];
                        console.log('✅ Banners loaded from alt endpoint:', this.banners.length);
                    }
                }
            } catch (error) {
                console.error('❌ Error loading banners:', error);
            } finally {
                this.loading = false;
            }
        },

        // Filter Methods
        applyFilters() {
            console.log('🔍 Applying filters:', this.filters);
        },

        resetFilters() {
            this.filters = {
                search: '',
                status: '',
                category: '',
                location: ''
            };
            console.log('🔄 Filters reset');
        },

        // Modal Methods
        openCreateModal() {
            console.log('📝 Opening create modal');
            this.resetForm();
            this.form.promo_type_id = this.activeTypeTab;
            this.loadCategories(this.activeTypeTab);
            this.modals.createEdit.isEdit = false;
            this.modals.createEdit.open = true;
        },

        openEditModal(banner) {
            console.log('✏️ Opening edit modal for:', banner.name);

            this.editingBannerId = banner.id;

            this.form.name = banner.name;
            this.form.code = banner.code || '';
            this.form.description = banner.description || '';
            this.form.promo_type_id = banner.promo_type_id;
            this.form.promo_category_id = banner.promo_category_id;
            this.form.status = banner.status;
            this.form.start_date = this.formatDateForInput(banner.start_date);
            this.form.end_date = this.formatDateForInput(banner.end_date);
            this.form.priority = banner.priority || 1;
            this.form.locations = banner.locations || [];

            this.form.service_types = banner.service_types || [];
            this.form.discount_type = banner.discount_type || 'percentage';
            this.form.discount_sponsor = banner.discount_sponsor || 'urban';
            this.form.discount_amount = banner.discount_amount || 0;
            this.form.min_transaction = banner.min_transaction || 0;
            this.form.usage_limit = banner.usage_limit;
            this.form.usage_per_user = banner.usage_per_user || 1;

            this.form.target_users = banner.users ? banner.users.map(u => u.id) : [];
            this.form.imagePreview = banner.image_url ? this.getBannerImageUrl(banner) : null;
            this.form.imageFile = null;
            this.form.imageMeta = null;
            this.customerFilter = '';
            if (banner.promo_type_id == 3) {
                this.loadTargetCustomers();
            }

            this.loadCategories(banner.promo_type_id);

            this.modals.createEdit.isEdit = true;
            this.modals.createEdit.open = true;
        },

        closeCreateEditModal() {
            console.log('❌ Closing modal');
            this.modals.createEdit.open = false;
            this.resetForm();
        },

        previewBanner(banner) {
            console.log('👀 Previewing banner:', banner.name);
            this.modals.preview.banner = banner;
            this.modals.preview.open = true;
        },

        closePreviewModal() {
            this.modals.preview.open = false;
            this.modals.preview.banner = null;
        },

        confirmDelete(banner) {
            console.log('🗑️ Confirm delete:', banner.name);

            if (banner.image_url && !banner.image_url.startsWith('http')) {
                if (!banner.image_url.startsWith('/storage/')) {
                    banner.image_url = '/storage/' + banner.image_url;
                }
            }

            this.modals.delete.banner = banner;
            this.modals.delete.open = true;
        },

        closeDeleteModal() {
            this.modals.delete.open = false;
            this.modals.delete.banner = null;
        },

        // Form Methods
        resetForm() {
            this.form = {
                name: '',
                code: '',
                description: '',
                promo_type_id: null,
                promo_category_id: null,
                locations: [],
                start_date: '',
                end_date: '',
                priority: 1,
                status: 'draft',

                service_types: [],
                discount_type: 'percentage',
                discount_sponsor: 'urban',
                discount_amount: 0,
                min_transaction: 0,
                usage_limit: null,
                usage_per_user: 1,
                target_users: [],

                imagePreview: null,
                imageFile: null,
                imageMeta: null,
                loading: false,
                fieldErrors: {
                    name: '',
                    description: '',
                    promo_type_id: '',
                    promo_category_id: '',
                    locations: '',
                    start_date: '',
                    end_date: '',
                    priority: '',
                    status: '',
                    service_types: '',
                    discount_type: '',
                    discount_amount: '',
                    min_transaction: '',
                    usage_limit: '',
                    usage_per_user: '',
                    image: ''
                }
            };
            this.customerFilter = '';
            this.targetCustomersList = [];
        },

        async submitForm() {
            console.log('📤 Submitting form to backend...');
            this.form.loading = true;

            try {
                if (!this.form.name || this.form.name.trim() === '') {
                    this.showNotification('Banner name is required', 'error');
                    return;
                }

                if (!this.form.promo_type_id) {
                    this.showNotification('Please select a promo type', 'error');
                    return;
                }

                if (this.form.promo_type_id == 1 && !this.form.promo_category_id) {
                    this.showNotification('Please select a category', 'error');
                    return;
                }

                if (this.form.promo_type_id != 1 && (!this.form.locations || !Array.isArray(this.form.locations) || this.form.locations.length === 0)) {
                    this.showNotification('Please select at least one branch location', 'error');
                    return;
                }

                const locationIds = this.form.locations.map(loc => loc.toString());

                if (!this.form.start_date) {
                    this.showNotification('Start date is required', 'error');
                    return;
                }

                if (!this.form.end_date) {
                    this.showNotification('End date is required', 'error');
                    return;
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                let endpoint, method;

                if (this.modals.createEdit.isEdit && this.editingBannerId) {
                    endpoint = '{{ route("admin.banners.update", ["banner" => ":id"]) }}'.replace(':id', this.editingBannerId);
                    method = 'POST';
                } else {
                    endpoint = '{{ route("admin.banners.store") }}';
                    method = 'POST';
                }

                console.log('🔗 Endpoint:', endpoint);
                console.log('⚡ Method:', method);

                const formData = new FormData();

                formData.append('name', this.form.name.trim());
                if (this.form.code && this.form.code.trim() !== '') {
                    formData.append('code', this.form.code.trim());
                }
                formData.append('description', this.form.description || '');
                formData.append('promo_type_id', this.form.promo_type_id.toString());
                if (this.form.promo_type_id == 1 && this.form.promo_category_id) {
                    formData.append('category_id', this.form.promo_category_id.toString());
                }
                formData.append('status', this.form.status);
                formData.append('start_date', this.form.start_date);
                formData.append('end_date', this.form.end_date);
                formData.append('priority', this.form.priority.toString());

                locationIds.forEach(locationId => {
                    formData.append('locations[]', locationId);
                });

                if (this.form.service_types && this.form.service_types.length > 0) {
                    this.form.service_types.forEach(serviceType => {
                        formData.append('service_types[]', serviceType);
                    });
                }

                if (this.form.discount_type) {
                    formData.append('discount_type', this.form.discount_type);
                }

                if (this.form.discount_sponsor) {
                    formData.append('discount_sponsor', this.form.discount_sponsor);
                }

                if (this.form.discount_amount !== null && this.form.discount_amount !== '') {
                    formData.append('discount_amount', this.form.discount_amount.toString());
                }

                if (this.form.min_transaction !== null && this.form.min_transaction !== '') {
                    formData.append('min_transaction', this.form.min_transaction.toString());
                }

                if (this.form.usage_limit !== null && this.form.usage_limit !== '') {
                    formData.append('usage_limit', this.form.usage_limit.toString());
                }

                if (this.form.usage_per_user !== null && this.form.usage_per_user !== '') {
                    formData.append('usage_per_user', this.form.usage_per_user.toString());
                }

                // Target Customer Air-Drop (Voucher) — sibling, bukan nested di blok di atas
                if (this.form.promo_type_id == 3 && this.form.target_users.length > 0) {
                    this.form.target_users.forEach(userId => {
                        formData.append('target_users[]', userId);
                    });
                }

                if (this.modals.createEdit.isEdit) {
                    formData.append('_method', 'PUT');
                }

                if (this.form.imageFile) {
                    formData.append('image', this.form.imageFile);
                }

                console.log('📦 FormData contents:');
                for (let [key, value] of formData.entries()) {
                    console.log(`${key}:`, value instanceof File ? `File: ${value.name}` : value);
                }

                const response = await fetch(endpoint, {
                    method: method,
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                console.log('📡 Response status:', response.status);

                const contentType = response.headers.get('content-type');

                if (!contentType || !contentType.includes('application/json')) {
                    const textResponse = await response.text();
                    console.log('📄 Non-JSON response:', textResponse.substring(0, 500));

                    if (response.ok) {
                        this.showNotification(
                            this.modals.createEdit.isEdit ? 'Banner updated successfully!' : 'Banner created successfully!',
                            'success'
                        );
                        this.closeCreateEditModal();
                        await this.loadBanners();
                        return;
                    }

                    throw new Error(`Server returned ${response.status}: ${textResponse.substring(0, 100)}`);
                }

                const result = await response.json();
                console.log('📦 JSON Response:', result);

                if (response.ok && result.success) {
                    const successMessage = this.modals.createEdit.isEdit
                        ? 'Banner updated successfully!'
                        : 'Banner created successfully!';

                    this.showNotification(successMessage, 'success');
                    this.closeCreateEditModal();
                    this.resetForm();
                    await this.loadBanners();
                } else {
                    let errorMessage = result.message || 'Operation failed';
                    if (result.errors) {
                        const errorDetails = Object.values(result.errors).flat().join(', ');
                        errorMessage += ': ' + errorDetails;
                    }

                    this.showNotification(errorMessage, 'error');
                }

            } catch (error) {
                console.error('❌ Network error:', error);

                if (error.name === 'TypeError' && error.message.includes('Unexpected token')) {
                    this.showNotification('Server returned invalid response. Please check if the endpoint exists.', 'error');
                } else {
                    this.showNotification('Error: ' + error.message, 'error');
                }
            } finally {
                this.form.loading = false;
            }
        },

        showNotification(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) { alert(`${type.toUpperCase()}: ${message}`); return; }

            const styles = {
                success: { bg: '#16a34a', icon: '✅', label: 'Sukses' },
                error:   { bg: '#dc2626', icon: '❌', label: 'Error'  },
                warning: { bg: '#d97706', icon: '⚠️', label: 'Peringatan' },
                info:    { bg: '#2563eb', icon: 'ℹ️', label: 'Info'  },
            };
            const s = styles[type] ?? styles.info;

            const toast = document.createElement('div');
            toast.setAttribute('role', 'alert');
            toast.style.cssText = [
                'pointer-events:auto',
                'display:flex',
                'align-items:flex-start',
                'gap:0.75rem',
                'padding:0.875rem 1rem',
                `background:${s.bg}`,
                'color:#fff',
                'border-radius:0.5rem',
                'box-shadow:0 4px 12px rgba(0,0,0,0.25)',
                'font-size:0.875rem',
                'line-height:1.4',
                'max-width:360px',
                'width:100%',
                'transform:translateX(120%)',
                'transition:transform 0.3s ease, opacity 0.3s ease',
                'opacity:0',
            ].join(';');

            toast.innerHTML = `
                <span style="font-size:1.1rem;flex-shrink:0;margin-top:1px">${s.icon}</span>
                <div style="flex:1">
                    <p style="font-weight:600;margin:0 0 2px">${s.label}</p>
                    <p class="toast-msg" style="margin:0;opacity:0.9"></p>
                </div>
                <button onclick="this.parentElement.remove()"
                        style="background:none;border:none;color:#fff;cursor:pointer;font-size:1.1rem;opacity:0.8;padding:0;line-height:1;flex-shrink:0;margin-top:1px"
                        aria-label="Tutup">&times;</button>
            `;
            toast.querySelector('.toast-msg').textContent = String(message ?? '');

            container.appendChild(toast);

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    toast.style.transform = 'translateX(0)';
                    toast.style.opacity   = '1';
                });
            });

            setTimeout(() => {
                toast.style.transform = 'translateX(120%)';
                toast.style.opacity   = '0';
                setTimeout(() => toast.remove(), 320);
            }, 4000);
        },

        handleImageUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                event.target.value = '';
                this.showNotification('Ukuran gambar maksimal 2MB agar loading tetap cepat.', 'error');
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                const dataUrl = e.target.result;
                const img = new Image();
                img.onload = () => {
                    const ratio = img.height > 0 ? (img.width / img.height) : 0;
                    const isHeroBanner = Number(this.form.promo_type_id) === 1 && Number(this.form.promo_category_id) === 1;
                    const targetRatio = isHeroBanner ? (1600 / 720) : (16 / 9);
                    const isRatioOk = ratio > 0 && Math.abs(ratio - targetRatio) / targetRatio <= 0.10;
                    if (!isRatioOk) {
                        event.target.value = '';
                        const hint = isHeroBanner
                            ? 'Hero Banner wajib berasio 1600×720 px.'
                            : 'Section/Popup wajib rasio 16:9 (1600×900 px).';
                        this.showNotification(`Rasio gambar (${img.width}×${img.height} px) tidak sesuai. ${hint}`, 'error');
                        return;
                    }
                    this.form.imageFile = file;
                    this.form.imagePreview = dataUrl;
                    this.form.imageMeta = {
                        width: img.width,
                        height: img.height,
                        sizeKb: Math.max(1, Math.round(file.size / 1024)),
                        label: isHeroBanner ? 'Rasio 1600×720 Valid' : 'Rasio 16:9 Valid',
                        isRatioOk: true,
                    };
                };
                img.src = dataUrl;
            };
            reader.readAsDataURL(file);
        },

        async deleteBanner() {
            console.log('🔥 Deleting banner:', this.modals.delete.banner?.name);
            this.modals.delete.loading = true;

            try {
                const bannerId = this.modals.delete.banner.id;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                const endpoint = '/admin/banners/' + bannerId;

                console.log('🗑️ Deleting via:', endpoint);

                const formData = new FormData();
                formData.append('_method', 'DELETE');

                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                console.log('📡 Delete response status:', response.status);

                if (response.redirected || response.ok) {
                    console.log('✅ Delete successful');
                    this.banners = this.banners.filter(b => b.id !== bannerId);
                    this.showNotification('Banner deleted successfully!', 'success');
                    this.closeDeleteModal();
                    await this.loadBanners();
                } else {
                    const result = await response.json().catch(() => null);
                    console.error('❌ Delete failed:', result);
                    this.showNotification(result?.message || 'Failed to delete banner', 'error');
                }

            } catch (error) {
                console.error('❌ Delete error:', error);
                this.showNotification('Error during delete: ' + error.message, 'error');
            } finally {
                this.modals.delete.loading = false;
            }
        },

        // Utility Methods
        getStatusText(status) {
            const statusMap = {
                'active': 'Active',
                'inactive': 'Inactive',
                'ended': 'Expired',
                'draft': 'Draft',
                'upcoming': 'Upcoming'
            };
            return statusMap[status] || status;
        },

        getStatusClass(status) {
            const classMap = {
                'active': 'bg-green-100 text-green-800',
                'inactive': 'bg-gray-100 text-gray-800',
                'ended': 'bg-red-100 text-red-800',
                'draft': 'bg-yellow-100 text-yellow-800',
                'upcoming': 'bg-blue-100 text-blue-800'
            };
            return classMap[status] || 'bg-gray-100 text-gray-800';
        },

        formatLocations(locations) {
            if (!locations || locations.length === 0) return 'No location';

            return locations.map(loc => {
                const locationObj = this.availableLocations.find(al => al.code === loc || al.id === loc);
                return locationObj ? locationObj.name : loc;
            }).join(', ');
        },

        formatDateForInput(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            return date.toISOString().split('T')[0];
        },

        handleImageError(event) {
            console.log('🖼️ Image failed to load, using placeholder');
            event.target.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KICA8cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZGRkIi8+CiAgPHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkJhbm5lciBJbWFnZTwvdGV4dD4KPC9zdmc+';
        },

        getSelectedLocationNames() {
            if (!this.form.locations || this.form.locations.length === 0) return 'None';

            return this.form.locations.map(locId => {
                const location = this.availableLocations.find(l => l.id == locId);
                return location ? location.name : `Location ${locId}`;
            }).join(', ');
        },

        removeImage() {
            this.form.imagePreview = null;
            this.form.imageFile = null;
            this.form.imageMeta = null;
            document.getElementById('bannerImage').value = '';
        },

        formatDateOnly(dateString) {
            if (!dateString) return '-';

            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit'
                });
            } catch (error) {
                return dateString;
            }
        },

        getBannerImageUrl(banner) {
            if (!banner?.image_url) {
                return 'https://placehold.co/100x50/3B82F6/ffffff?text=Banner';
            }

            if (banner.image_url.startsWith('/storage/') || banner.image_url.startsWith('http')) {
                return banner.image_url;
            }

            return '/storage/' + banner.image_url;
        }
    }
}
</script>
@endpush
@endsection
