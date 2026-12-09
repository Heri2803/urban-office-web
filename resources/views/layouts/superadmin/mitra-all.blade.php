@extends('layouts.superadmin')

@section('title', 'All Mitra')

@section('content')
<div x-data="mitraManagementData()" x-init="init()" class="space-y-4 md:space-y-6">
    
    {{-- Header Section --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-gray-800">Mitra Management</h1>
            <p class="text-sm text-gray-600 mt-1">Manage all partners and their branches</p>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
            <button @click="exportData()" class="px-3 sm:px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center gap-2 text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span class="hidden sm:inline">Export</span>
            </button>
            <button @click="showAddMitraModal = true" class="px-3 sm:px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2 text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span class="hidden sm:inline">Add New Mitra</span>
                <span class="sm:hidden">Add</span>
            </button>
        </div>
    </div>

    {{-- Summary Statistics Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-600 truncate">Total Mitra</p>
                    <h3 class="text-xl md:text-2xl font-bold text-gray-800" x-text="stats.totalMitra">0</h3>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-600 truncate">Active Mitra</p>
                    <h3 class="text-xl md:text-2xl font-bold text-gray-800" x-text="stats.activeMitra">0</h3>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-600 truncate">Total Branches</p>
                    <h3 class="text-xl md:text-2xl font-bold text-gray-800" x-text="stats.totalBranches">0</h3>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-600 truncate">Total Revenue</p>
                    <h3 class="text-base md:text-xl font-bold text-gray-800" x-text="formatCurrency(stats.totalRevenue)">Rp 0</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter & Search Section --}}
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 md:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base md:text-lg font-semibold text-gray-800">Filters</h2>
            <button @click="resetFilters()" class="text-sm text-blue-600 hover:text-blue-700 font-medium">
                Reset All
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select x-model="filters.status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="pending">Pending</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Sort By</label>
                <select x-model="filters.sortBy" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="name">Name (A-Z)</option>
                    <option value="revenue">Revenue (High to Low)</option>
                    <option value="branches">Branches (Most to Least)</option>
                    <option value="newest">Newest First</option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <div class="relative">
                    <input type="text" x-model="filters.search" placeholder="Search by company name or contact..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-200">
            <p class="text-sm text-gray-600">
                Showing <span class="font-semibold" x-text="filteredMitra.length"></span> of <span class="font-semibold" x-text="allMitra.length"></span> mitra
            </p>
        </div>
    </div>

    {{-- Desktop Table View --}}
    <div class="hidden lg:block bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Mitra</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Contact Person</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Branches</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Bagi Hasil & Referral</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Revenue/Month</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <template x-for="mitra in paginatedMitra" :key="mitra.id">
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-4">
                                <div>
                                    <p class="text-sm font-semibold text-gray-800" x-text="mitra.companyName"></p>
                                    <p class="text-xs text-gray-500" x-text="'Since ' + mitra.joinDate"></p>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div>
                                    <p class="text-sm font-medium text-gray-800" x-text="mitra.picName"></p>
                                    <p class="text-xs text-gray-500" x-text="mitra.picPhone"></p>
                                    <p class="text-xs text-gray-500" x-text="mitra.picEmail"></p>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div>
                                    <p class="text-sm font-semibold text-gray-800" x-text="mitra.branches.length + ' Branches'"></p>
                                    <p class="text-xs text-gray-500" x-text="mitra.branches.map(b => b.city).join(', ')"></p>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="space-y-1">
                                    <div class="text-xs text-slate-600">
                                        Hak Ruangan: <strong class="text-emerald-700 font-bold" x-text="mitra.revenueShareMitra + '%'"></strong>
                                    </div>
                                    <div class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold text-orange-700 bg-orange-50 px-2 py-0.5 rounded-md border border-orange-200">
                                        <svg class="w-3 h-3 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                                        </svg>
                                        <span x-text="mitra.referralCode"></span> • <span x-text="mitra.referralCommission + '%'"></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-sm font-semibold text-gray-800" x-text="formatCurrency(mitra.revenue)"></p>
                            </td>
                            <td class="px-4 py-4">
                                <span x-show="mitra.status === 'active'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Active
                                </span>
                                <span x-show="mitra.status === 'inactive'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    Inactive
                                </span>
                                <span x-show="mitra.status === 'pending'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    Pending
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-2">
                                    <button @click="viewMitraDetail(mitra)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="View Detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>
                                    <button @click="editMitra(mitra)" class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    <button @click="manageBranches(mitra)" class="p-2 text-purple-600 hover:bg-purple-50 rounded-lg transition" title="Manage Branches">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination Bar --}}
        <div x-show="filteredMitra.length > 0" class="px-4 py-3 bg-gray-50 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-gray-600">
                Showing <span class="font-medium" x-text="filteredMitra.length > 0 ? (currentPage - 1) * perPage + 1 : 0"></span>
                to <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredMitra.length)"></span>
                of <span class="font-medium" x-text="filteredMitra.length"></span> Mitra
            </div>
            <div class="flex items-center space-x-2">
                <button @click="changePage(parseInt(currentPage) - 1)" 
                        :disabled="parseInt(currentPage) <= 1"
                        class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium bg-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50">
                    Previous
                </button>
                <span class="text-xs font-medium text-gray-700">
                    <span x-text="currentPage"></span> / <span x-text="totalPages"></span>
                </span>
                <button @click="changePage(parseInt(currentPage) + 1)" 
                        :disabled="parseInt(currentPage) >= totalPages"
                        class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium bg-white disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50">
                    Next
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile & Tablet Card View --}}
    <div class="lg:hidden space-y-3">
        <template x-for="mitra in paginatedMitra" :key="mitra.id">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                <div class="flex items-start justify-between mb-3 pb-3 border-b border-gray-200">
                    <div class="flex-1 min-w-0">
                        <h3 class="text-base font-semibold text-gray-800 truncate" x-text="mitra.companyName"></h3>
                        <p class="text-xs text-gray-500 mt-1" x-text="'Since ' + mitra.joinDate"></p>
                    </div>
                    <div class="ml-3">
                        <span x-show="mitra.status === 'active'" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            Active
                        </span>
                        <span x-show="mitra.status === 'inactive'" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            Inactive
                        </span>
                        <span x-show="mitra.status === 'pending'" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            Pending
                        </span>
                    </div>
                </div>

                <div class="space-y-2 text-sm mb-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Contact Person:</span>
                        <div class="text-right">
                            <p class="font-medium text-gray-800" x-text="mitra.picName"></p>
                            <p class="text-xs text-gray-500" x-text="mitra.picPhone"></p>
                        </div>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600">Branches:</span>
                        <div class="text-right">
                            <p class="font-medium text-gray-800" x-text="mitra.branches.length + ' Branches'"></p>
                            <p class="text-xs text-gray-500" x-text="mitra.branches.map(b => b.city).join(', ')"></p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-gray-600">Kode Referral:</span>
                        <div class="text-right">
                            <span class="font-mono font-bold text-orange-700" x-text="mitra.referralCode"></span>
                            <span class="text-xs text-orange-600 font-semibold" x-text="' (' + mitra.referralCommission + '%)'"></span>
                        </div>
                    </div>

                    <div class="flex justify-between pt-2 border-t border-gray-200">
                        <span class="text-gray-600 font-medium">Revenue/Month:</span>
                        <span class="font-bold text-gray-800" x-text="formatCurrency(mitra.revenue)"></span>
                    </div>
                </div>

                <div class="flex gap-2 pt-3 border-t border-gray-200">
                    <button @click="viewMitraDetail(mitra)" class="flex-1 h-9 px-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition text-xs font-semibold inline-flex items-center justify-center">
                        View Detail
                    </button>
                    <button @click="editMitra(mitra)" class="h-9 px-3.5 bg-green-600 text-white rounded-xl hover:bg-green-700 transition text-xs font-semibold inline-flex items-center justify-center">
                        Edit
                    </button>
                    <button @click="manageBranches(mitra)" class="h-9 px-3.5 bg-purple-600 text-white rounded-xl hover:bg-purple-700 transition text-xs font-semibold inline-flex items-center justify-center">
                        Branches
                    </button>
                </div>
            </div>
        </template>
    </div>

    {{-- Add/Edit Mitra Modal --}}
    <div x-show="showAddMitraModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 md:p-8 lg:p-12 overflow-y-auto" style="display: none;">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="closeAddMitraModal()"></div>
        
        {{-- Modal Dialog --}}
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-4xl w-full flex flex-col max-h-[82vh] overflow-hidden z-10 border border-slate-200/90 my-auto">
            
            {{-- Header (Fixed at top) --}}
            <div class="px-6 py-3.5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-orange-50 border border-orange-200/80 flex items-center justify-center text-orange-600 shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-800 leading-tight">
                            <span x-show="!editMode">Add New Mitra</span>
                            <span x-show="editMode">Edit Mitra</span>
                        </h3>
                        <p class="text-[11px] text-slate-500">Kelola data mitra, bagi hasil ruangan, dan kode referral notaris.</p>
                    </div>
                </div>
                <button type="button" @click="closeAddMitraModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Form container --}}
            <form :action="editMode ? '{{ url('/superadmin/mitra') }}/' + selectedMitra.id : '{{ route('superadmin.mitra.store') }}'" method="POST" id="mitraFormElement" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Modal Body: 2-Column Responsive Grid --}}
                <div class="p-5 sm:p-6 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                        
                        {{-- Kolom Kiri: Profil & Rekening Mitra --}}
                        <div class="space-y-3">
                            <div class="flex items-center gap-1.5 pb-1 border-b border-slate-100">
                                <svg class="w-3.5 h-3.5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">Profil Mitra</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap / Nama Mitra <span class="text-rose-500">*</span></label>
                                <input type="text" name="nama_lengkap_ktp" x-model="mitraForm.nama_lengkap_ktp" placeholder="e.g., PT Maju Jaya / Ahmad" required class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email <span class="text-rose-500">*</span></label>
                                <input type="email" name="alamat_email" x-model="mitraForm.alamat_email" placeholder="mitra@company.com" required class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIK</label>
                                    <input type="text" name="nik" x-model="mitraForm.nik" placeholder="3578..." class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                                    <select name="status" x-model="mitraForm.status" class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                        <option value="approved">Active / Approved</option>
                                        <option value="active">Active</option>
                                        <option value="pending">Pending</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Properti</label>
                                <input type="text" name="alamat_properti" x-model="mitraForm.alamat_properti" placeholder="Alamat lengkap properti..." class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                            </div>

                            {{-- Rekening Bank Mitra (Settlement) --}}
                            <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-3 space-y-2">
                                <span class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Rekening Bank (Settlement)</span>
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="block text-[10px] text-slate-500 mb-0.5">Bank</label>
                                        <input type="text" name="bank_name" x-model="mitraForm.bank_name" placeholder="BCA / Mandiri" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] text-slate-500 mb-0.5">No Rekening</label>
                                        <input type="text" name="bank_account_number" x-model="mitraForm.bank_account_number" placeholder="12345678" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] text-slate-500 mb-0.5">Atas Nama</label>
                                        <input type="text" name="bank_account_holder" x-model="mitraForm.bank_account_holder" placeholder="Nama Pemilik" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Kolom Kanan: Bagi Hasil Ruangan & Referral Legalitas --}}
                        <div class="space-y-3">
                            {{-- Skema Bagi Hasil Ruangan Mitra --}}
                            <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="block text-xs font-bold text-slate-800 uppercase tracking-wider">Bagi Hasil Ruangan (%)</span>
                                    <div class="flex items-center gap-2.5 text-xs">
                                        <label class="flex items-center gap-1 cursor-pointer font-medium text-slate-700">
                                            <input type="radio" name="share_mode" value="flat" x-model="mitraForm.shareMode" class="text-orange-600 focus:ring-orange-500">
                                            <span class="text-[11px]">Flat</span>
                                        </label>
                                        <label class="flex items-center gap-1 cursor-pointer font-medium text-slate-700">
                                            <input type="radio" name="share_mode" value="custom" x-model="mitraForm.shareMode" class="text-orange-600 focus:ring-orange-500">
                                            <span class="text-[11px]">Custom</span>
                                        </label>
                                    </div>
                                </div>

                                {{-- Mode Flat --}}
                                <div x-show="mitraForm.shareMode === 'flat'">
                                    <label class="block text-[11px] text-slate-500 mb-1">Persentase Bagi Hasil Mitra</label>
                                    <div class="flex items-center gap-2">
                                        <div class="w-24 shrink-0">
                                            <input type="number" name="revenue_share" x-model="mitraForm.revenue_share" min="0" max="100" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-bold text-emerald-600 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                        </div>
                                        <div class="text-[11px] text-slate-600 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 flex-1 truncate">
                                            Mitra: <strong class="text-emerald-600" x-text="mitraForm.revenue_share + '%'"></strong>
                                            <span class="text-slate-300 mx-1">|</span>
                                            Urban: <strong class="text-orange-600" x-text="(100 - mitraForm.revenue_share) + '%'"></strong>
                                        </div>
                                    </div>
                                </div>

                                {{-- Mode Custom Per Tipe Room --}}
                                <div x-show="mitraForm.shareMode === 'custom'" x-cloak class="space-y-1.5">
                                    <p class="text-[10px] text-slate-500">Bagi hasil per tipe room (% Hak Mitra):</p>
                                    <div class="grid grid-cols-2 gap-1.5 max-h-36 overflow-y-auto pr-1">
                                        <template x-for="(shareVal, typeName) in mitraForm.roomTypeShares" :key="typeName">
                                            <div class="flex items-center justify-between p-1.5 bg-white border border-slate-200 rounded-lg text-xs">
                                                <span class="text-[11px] font-medium text-slate-700 truncate" x-text="typeName"></span>
                                                <div class="flex items-center gap-0.5 shrink-0 ml-1">
                                                    <input type="number" min="0" max="100" x-model="mitraForm.roomTypeShares[typeName]" class="w-12 px-1.5 py-0.5 border border-slate-300 rounded text-[11px] text-right font-bold text-emerald-600 focus:ring-1 focus:ring-orange-500 focus:border-orange-500">
                                                    <span class="text-[10px] text-slate-400">%</span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Pengaturan Referral Legalitas Mitra (Warm Orange Branding) --}}
                            <div class="bg-gradient-to-br from-orange-50/80 via-amber-50/40 to-orange-50/30 border border-orange-200/90 rounded-xl p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-5 h-5 rounded-md bg-orange-100 flex items-center justify-center text-orange-600 shrink-0">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                                            </svg>
                                        </div>
                                        <span class="block text-xs font-bold text-orange-950 uppercase tracking-wider">Referral Legalitas Mitra</span>
                                    </div>
                                    <span class="text-[10px] text-orange-700 bg-orange-100/90 border border-orange-200 font-bold px-2 py-0.5 rounded-full">Komisi Notaris</span>
                                </div>

                                <div class="space-y-2">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Referral Mitra</label>
                                        <input type="text" name="referral_code" x-model="mitraForm.referral_code" placeholder="Contoh: REF-MITRA-BSD" class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs font-mono font-bold uppercase focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                        <p class="text-[10px] text-slate-500 mt-0.5">Kosongkan untuk otomatis digenerate</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Persentase Komisi Referral (%) <span class="text-rose-500">*</span></label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" step="0.1" min="0" max="100" name="referral_commission_percentage" x-model="mitraForm.referral_commission_percentage" required class="w-full px-3 py-1.5 border border-slate-300 rounded-xl text-xs font-bold text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                            <span class="text-xs font-bold text-slate-500">%</span>
                                        </div>
                                        <p class="text-[10px] text-slate-500 mt-0.5">Komisi mitra atas transaksi notaris dengan kode ini</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Footer (Fixed at bottom) --}}
                <div class="px-6 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                    <button type="button" @click="closeAddMitraModal()" class="h-9 px-4 border border-slate-300 text-slate-700 rounded-xl hover:bg-slate-100 transition text-xs font-semibold inline-flex items-center justify-center">
                        Cancel
                    </button>
                    <button type="submit" class="h-9 px-5 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-xl font-bold text-xs shadow-md shadow-orange-500/25 transition inline-flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span x-show="!editMode">Save Mitra</span>
                        <span x-show="editMode">Update Mitra</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Mitra Detail Modal --}}
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 md:p-8 lg:p-12 overflow-y-auto" style="display: none;">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showDetailModal = false"></div>
        
        {{-- Modal Dialog --}}
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-4xl w-full flex flex-col max-h-[82vh] overflow-hidden z-10 border border-slate-200/90 my-auto">
            
            {{-- Header (Fixed at top) --}}
            <div class="px-6 py-3.5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-orange-50 border border-orange-200/80 flex items-center justify-center text-orange-600 shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-800 leading-tight" x-text="selectedMitra?.companyName"></h3>
                        <p class="text-[11px] text-slate-500">Detail Informasi Mitra & Skema Referral Notaris</p>
                    </div>
                </div>
                <button type="button" @click="showDetailModal = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            {{-- Detail Body: 2-Column Responsive Grid --}}
            <div class="p-5 sm:p-6 overflow-y-auto flex-1">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                    
                    {{-- Kolom Kiri: Company & Contact Information --}}
                    <div class="space-y-3.5">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Company Information</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3">
                                <div>
                                    <p class="text-[11px] text-slate-500">Company Name</p>
                                    <p class="text-xs font-semibold text-slate-800 mt-0.5" x-text="selectedMitra?.companyName"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500">NPWP / NIK</p>
                                    <p class="text-xs font-semibold text-slate-800 mt-0.5" x-text="selectedMitra?.npwp || '-'"></p>
                                </div>
                                <div class="sm:col-span-2">
                                    <p class="text-[11px] text-slate-500">Address</p>
                                    <p class="text-xs font-medium text-slate-800 mt-0.5" x-text="selectedMitra?.address || '-'"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500">Join Date</p>
                                    <p class="text-xs font-medium text-slate-800 mt-0.5" x-text="selectedMitra?.joinDate"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500">Status</p>
                                    <span x-show="selectedMitra?.status === 'active'" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 mt-0.5">
                                        Active
                                    </span>
                                    <span x-show="selectedMitra?.status === 'inactive'" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-800 mt-0.5">
                                        Inactive
                                    </span>
                                    <span x-show="selectedMitra?.status === 'pending'" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 mt-0.5">
                                        Pending
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Contact Person</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3">
                                <div>
                                    <p class="text-[11px] text-slate-500">Name</p>
                                    <p class="text-xs font-semibold text-slate-800 mt-0.5" x-text="selectedMitra?.picName"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500">Phone</p>
                                    <p class="text-xs font-semibold text-slate-800 mt-0.5" x-text="selectedMitra?.picPhone"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500">Email</p>
                                    <p class="text-xs font-semibold text-slate-800 mt-0.5 truncate" x-text="selectedMitra?.picEmail"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Revenue Summary --}}
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Revenue Summary (This Month)</h4>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5">
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-600">Total Revenue:</span>
                                    <span class="font-bold text-slate-800" x-text="formatCurrency(selectedMitra?.revenue)"></span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-600">Super Admin (<span x-text="selectedMitra?.revenueShareAdmin + '%'"></span>):</span>
                                    <span class="font-bold text-blue-600" x-text="formatCurrency(calculateShare(selectedMitra?.revenue, selectedMitra?.revenueShareAdmin))"></span>
                                </div>
                                <div class="flex justify-between text-xs pt-1.5 border-t border-slate-200">
                                    <span class="text-slate-600">Mitra (<span x-text="selectedMitra?.revenueShareMitra + '%'"></span>):</span>
                                    <span class="font-bold text-emerald-600" x-text="formatCurrency(calculateShare(selectedMitra?.revenue, selectedMitra?.revenueShareMitra))"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: Revenue Share, Referral, Branches --}}
                    <div class="space-y-3.5">
                        {{-- Revenue Share Agreement (Properti) --}}
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Bagi Hasil Properti</h4>
                            <div class="bg-blue-50/70 border border-blue-200/80 rounded-xl p-3">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-[11px] text-slate-600 mb-0.5">Super Admin</p>
                                        <p class="text-lg font-bold text-blue-600" x-text="selectedMitra?.revenueShareAdmin + '%'"></p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] text-slate-600 mb-0.5">Mitra</p>
                                        <p class="text-lg font-bold text-emerald-600" x-text="selectedMitra?.revenueShareMitra + '%'"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Referral Legalitas Agreement (Orange Theme) --}}
                        <div class="bg-gradient-to-br from-orange-50/80 via-amber-50/40 to-orange-50/30 border border-orange-200/90 rounded-xl p-3 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-5 h-5 rounded-md bg-orange-100 flex items-center justify-center text-orange-600 shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101" />
                                        </svg>
                                    </div>
                                    <h4 class="text-xs font-bold text-orange-950 uppercase tracking-wider">Referral & Komisi Notaris</h4>
                                </div>
                                <span class="text-[10px] text-orange-700 bg-orange-100 border border-orange-200 font-bold px-2 py-0.5 rounded-full">Komisi Notaris</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <p class="text-[11px] text-slate-600 mb-0.5">Kode Referral</p>
                                    <p class="text-base font-mono font-bold text-orange-700" x-text="selectedMitra?.referralCode || '-'"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-600 mb-0.5">Komisi Notaris</p>
                                    <p class="text-lg font-bold text-orange-600" x-text="(selectedMitra?.referralCommission || 5) + '%'"></p>
                                </div>
                            </div>
                            <p class="text-[10px] text-orange-700 pt-1.5 border-t border-orange-200/70">
                                Diberikan otomatis kepada mitra setiap pemesanan layanan notaris menggunakan kode ini.
                            </p>
                        </div>

                        {{-- Branches List --}}
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                                Branches (<span x-text="selectedMitra?.branches?.length"></span>)
                            </h4>
                            <div class="space-y-1.5 max-h-32 overflow-y-auto pr-1">
                                <template x-for="branch in selectedMitra?.branches" :key="branch.id">
                                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2 flex items-center justify-between text-xs">
                                        <div>
                                            <p class="font-semibold text-slate-800" x-text="branch.name"></p>
                                            <p class="text-[10px] text-slate-500" x-text="branch.city + ' - ' + branch.rooms + ' rooms'"></p>
                                        </div>
                                        <span class="text-[10px] px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full font-medium">Active</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Footer (Fixed at bottom) --}}
            <div class="px-6 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                <button @click="editMitra(selectedMitra)" class="h-9 px-4 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 shadow-md shadow-orange-500/25">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Edit Mitra</span>
                </button>
                <button @click="manageBranches(selectedMitra)" class="h-9 px-4 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-semibold transition inline-flex items-center gap-1.5 shadow-sm shadow-purple-500/20">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <span>Manage Branches</span>
                </button>
                <button @click="showDetailModal = false" class="h-9 px-4 border border-slate-300 text-slate-700 rounded-xl hover:bg-slate-100 transition text-xs font-semibold">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>

{{-- Alpine.js Data & Logic --}}
@push('scripts')
<script>
function mitraManagementData() {
    return {
        // Stats
        stats: {
            totalMitra: 5,
            activeMitra: 4,
            totalBranches: 8,
            totalRevenue: 450000000
        },

        // Pagination
        currentPage: 1,
        perPage: 10,

        // Filters
        filters: {
            status: '',
            sortBy: 'name',
            search: ''
        },

        // Modals
        showAddMitraModal: false,
        showDetailModal: false,
        editMode: false,

        // Selected Mitra
        selectedMitra: null,

        // Mitra Form
        mitraForm: {
            nama_lengkap_ktp: '',
            alamat_email: '',
            nik: '',
            alamat_properti: '',
            status: 'active',
            revenue_share: 70,
            referral_code: '',
            referral_commission_percentage: 5.00,
            shareMode: 'flat',
            roomTypeShares: {
                'Private Office': 70,
                'Dedicated Desk': 70,
                'Coworking Space': 75,
                'Meeting Room': 65,
                'Event Space': 60,
                'Virtual Office': 80
            },
            bank_name: '',
            bank_account_number: '',
            bank_account_holder: ''
        },

        // All Mitra Data
        allMitra: @json($mitras ?? []),

        // Initialize
        init() {
            this.mapMitraFields();
            this.calculateStats();
            this.$watch('showAddMitraModal', val => {
                document.body.style.overflow = val ? 'hidden' : '';
            });
            this.$watch('showDetailModal', val => {
                document.body.style.overflow = val ? 'hidden' : '';
            });
        },

        mapMitraFields() {
            if (!Array.isArray(this.allMitra)) {
                this.allMitra = [];
                return;
            }

            this.allMitra = this.allMitra.map(m => {
                const rev = parseFloat(m.total_revenue) || 0;
                const revShareMitra = parseFloat(m.revenue_share) || 70;
                const company = m.nama_lengkap_ktp || m.name || m.companyName || 'Mitra #' + m.id;
                const pic = m.nama_lengkap_ktp || m.picName || 'PIC';
                const email = m.alamat_email || m.picEmail || '-';
                const phone = m.nik || m.picPhone || '-';
                const rawStatus = m.status ? String(m.status).toLowerCase() : 'pending';
                const status = (rawStatus === 'approved' || rawStatus === 'active') ? 'active' : rawStatus;
                const locCount = parseInt(m.locations_count || (m.branches ? m.branches.length : 0)) || 0;

                return {
                    id: m.id,
                    companyName: company,
                    picName: pic,
                    picPhone: phone,
                    picEmail: email,
                    address: m.alamat_properti || m.address || '-',
                    npwp: m.nik || m.npwp || '-',
                    status: status,
                    joinDate: m.created_at || '-',
                    revenue: rev,
                    revenueShareMitra: revShareMitra,
                    revenueShareAdmin: 100 - revShareMitra,
                    referralCode: m.referral_code || ('REF-MITRA-' + m.id),
                    referralCommission: parseFloat(m.referral_commission_percentage !== undefined ? m.referral_commission_percentage : 5.00),
                    bankName: m.bank_name || m.bankName || '-',
                    bankNumber: m.bank_account_number || m.bankNumber || '-',
                    bankHolder: m.bank_account_holder || m.bankHolder || '-',
                    branches: Array.from({ length: locCount }, (_, i) => ({ city: `Cabang ${i+1}` }))
                };
            });
        },

        // Computed
        get filteredMitra() {
            let filtered = Array.isArray(this.allMitra) ? [...this.allMitra] : [];

            // Filter by status
            if (this.filters.status) {
                filtered = filtered.filter(m => m.status === this.filters.status);
            }

            // Search
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(m => 
                    (m.companyName && String(m.companyName).toLowerCase().includes(search)) ||
                    (m.picName && String(m.picName).toLowerCase().includes(search)) ||
                    (m.picPhone && String(m.picPhone).includes(search)) ||
                    (m.picEmail && String(m.picEmail).toLowerCase().includes(search)) ||
                    (m.referralCode && String(m.referralCode).toLowerCase().includes(search))
                );
            }

            // Sort
            if (this.filters.sortBy === 'name') {
                filtered.sort((a, b) => String(a.companyName || '').localeCompare(String(b.companyName || '')));
            } else if (this.filters.sortBy === 'revenue') {
                filtered.sort((a, b) => (b.revenue || 0) - (a.revenue || 0));
            } else if (this.filters.sortBy === 'branches') {
                filtered.sort((a, b) => (b.branches ? b.branches.length : 0) - (a.branches ? a.branches.length : 0));
            } else if (this.filters.sortBy === 'newest') {
                filtered.sort((a, b) => b.id - a.id);
            }

            return filtered;
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredMitra.length / parseInt(this.perPage)));
        },

        get paginatedMitra() {
            const start = (parseInt(this.currentPage) - 1) * parseInt(this.perPage);
            const end = start + parseInt(this.perPage);
            return this.filteredMitra.slice(start, end);
        },

        changePage(page) {
            const p = parseInt(page, 10);
            if (!isNaN(p) && p >= 1 && p <= this.totalPages) {
                this.currentPage = p;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        get canSubmitMitra() {
            return this.mitraForm.companyName && 
                   this.mitraForm.picName && 
                   this.mitraForm.picPhone && 
                   this.mitraForm.picEmail &&
                   (parseInt(this.mitraForm.revenueShareAdmin) + parseInt(this.mitraForm.revenueShareMitra) === 100);
        },

        // Methods
        calculateStats() {
            this.stats.totalMitra = this.allMitra.length;
            this.stats.activeMitra = this.allMitra.filter(m => m.status === 'active').length;
            this.stats.totalBranches = this.allMitra.reduce((sum, m) => sum + (m.branches ? m.branches.length : 0), 0);
            this.stats.totalRevenue = this.allMitra.reduce((sum, m) => sum + (parseFloat(m.revenue) || 0), 0);
        },

        formatCurrency(value) {
            const num = parseFloat(value) || 0;
            return 'Rp ' + num.toLocaleString('id-ID');
        },

        calculateShare(revenue, percentage) {
            const rev = parseFloat(revenue) || 0;
            const pct = parseFloat(percentage) || 0;
            return (rev * pct) / 100;
        },

        resetFilters() {
            this.filters = {
                status: '',
                sortBy: 'name',
                search: ''
            };
        },

        viewMitraDetail(mitra) {
            this.selectedMitra = mitra;
            this.showDetailModal = true;
        },

        editMitra(mitra) {
            this.editMode = true;
            this.selectedMitra = mitra;
            this.mitraForm = {
                nama_lengkap_ktp: mitra.companyName,
                alamat_email: mitra.picEmail,
                nik: mitra.npwp || '',
                alamat_properti: mitra.address || '',
                status: mitra.status,
                revenue_share: mitra.revenueShareMitra || 70,
                referral_code: mitra.referralCode || '',
                referral_commission_percentage: mitra.referralCommission || 5.00,
                shareMode: mitra.shareMode || 'flat',
                roomTypeShares: mitra.roomTypeShares || {
                    'Private Office': 70,
                    'Dedicated Desk': 70,
                    'Coworking Space': 75,
                    'Meeting Room': 65,
                    'Event Space': 60,
                    'Virtual Office': 80
                },
                bank_name: mitra.bankName || '',
                bank_account_number: mitra.bankNumber || '',
                bank_account_holder: mitra.bankHolder || '',
            };
            this.showDetailModal = false;
            this.showAddMitraModal = true;
        },

        closeAddMitraModal() {
            this.showAddMitraModal = false;
            this.editMode = false;
            this.selectedMitra = null;
            this.mitraForm = {
                nama_lengkap_ktp: '',
                alamat_email: '',
                nik: '',
                alamat_properti: '',
                status: 'active',
                revenue_share: 70,
                referral_code: '',
                referral_commission_percentage: 5.00,
                shareMode: 'flat',
                roomTypeShares: {
                    'Private Office': 70,
                    'Dedicated Desk': 70,
                    'Coworking Space': 75,
                    'Meeting Room': 65,
                    'Event Space': 60,
                    'Virtual Office': 80
                },
                bank_name: '',
                bank_account_number: '',
                bank_account_holder: '',
            };
        },

        submitMitraForm() {
            if (this.editMode) {
                alert('Updating mitra: ' + this.mitraForm.companyName);
                // Update logic here
            } else {
                alert('Adding new mitra: ' + this.mitraForm.companyName);
                // Add logic here
            }
            this.closeAddMitraModal();
        },

        manageBranches(mitra) {
            alert('Redirecting to branch management for: ' + mitra.companyName);
            // Redirect to branch management page
            // window.location.href = '/superadmin/mitra/' + mitra.id + '/branches';
        },

        exportData() {
            const data = this.filteredMitra;
            if (!data || data.length === 0) {
                alert('Tidak ada data mitra untuk diexport.');
                return;
            }

            const headers = ['ID', 'Nama Mitra', 'PIC Name', 'Email', 'NIK / NPWP', 'Status', 'Jumlah Cabang', 'Hak Mitra (%)', 'Hak Urban (%)', 'Kode Referral', 'Komisi Referral (%)', 'Nama Bank', 'No Rekening', 'Atas Nama', 'Total Revenue (Rp)'];

            const rows = data.map(m => [
                m.id,
                `"${String(m.companyName || '').replace(/"/g, '""')}"`,
                `"${String(m.picName || '').replace(/"/g, '""')}"`,
                `"${String(m.picEmail || '').replace(/"/g, '""')}"`,
                `"${String(m.npwp || '').replace(/"/g, '""')}"`,
                m.status,
                m.branches ? m.branches.length : 0,
                m.revenueShareMitra || 70,
                m.revenueShareAdmin || 30,
                `"${String(m.referralCode || '').replace(/"/g, '""')}"`,
                m.referralCommission || 5,
                `"${String(m.bankName || '').replace(/"/g, '""')}"`,
                `"${String(m.bankNumber || '').replace(/"/g, '""')}"`,
                `"${String(m.bankHolder || '').replace(/"/g, '""')}"`,
                m.revenue || 0
            ]);

            const csvContent = "\uFEFF" + [headers.join(","), ...rows.map(r => r.join(","))].join("\n");
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement("a");
            link.setAttribute("href", url);
            link.setAttribute("download", `Laporan_Data_Mitra_${new Date().toISOString().slice(0,10)}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }
}
</script>
@endpush

@push('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush
@endsection