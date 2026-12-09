{{-- resources/views/layouts/admin/service-photos.blade.php --}}
@extends('layouts.admin')

@section('title', 'Service Photos')

@section('content')
<div x-data="servicePhotos()" x-init="init()" class="space-y-6 pb-20 md:pb-6">
    
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">📸 Service Photos</h1>
            <p class="text-sm text-gray-500 mt-1">Upload and manage photos for each room type</p>
        </div>
        <button 
            @click="openUploadModal()" 
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium flex items-center gap-2"
        >
            <span>➕</span>
            <span>Upload New Photo</span>
        </button>
    </div>

    {{-- Filter Section --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 md:p-6 mb-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Filter Photos</h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- Location Filter --}}
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-2">📍 Location</label>
                <select
                    x-model="selectedLocationId"
                    @change="onLocationChange()"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    :disabled="locations.length <= 1" {{-- 🔥 DISABLE jika hanya 1 location --}}
                >
                    {{-- 🔥 LOGIC: Tampilkan "All Locations" hanya jika user punya lebih dari 1 location --}}
                    <template x-if="locations.length > 1">
                        <option value="">All Locations</option>
                    </template>
                    <template x-if="locations.length === 1">
                        {{-- 🔥 AUTO-SELECT jika hanya 1 location --}}
                        <option :value="locations[0].id" x-text="locations[0].name" selected></option>
                    </template>
                    <template x-if="locations.length > 1">
                        <template x-for="location in locations" :key="location.id">
                            <option :value="location.id" x-text="location.name"></option>
                        </template>
                    </template>
                    <template x-if="locations.length === 0">
                        <option value="" disabled>No locations available</option>
                    </template>
                </select>

                {{-- 🔥 INFO TEXT untuk user dengan 1 location --}}
                <template x-if="locations.length === 1">
                    <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                        <span class="text-blue-500">ℹ️</span>
                        <span>You can only view photos from <span x-text="locations[0].name" class="font-semibold"></span></span>
                    </p>
                </template>

                {{-- 🔥 INFO TEXT untuk admin (semua location) --}}
                <template x-if="locations.length > 1">
                    <p class="text-xs text-gray-500 mt-1">
                        Showing <span x-text="locations.length" class="font-semibold"></span> locations
                    </p>
                </template>
            </div>

            {{-- Room Type Filter --}}
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-2">🚪 Room Type</label>
                <select
                    x-model="selectedRoomTypeId"
                    @change="onRoomTypeChange()"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    :disabled="selectedLocationId === null || roomTypes.length === 0"
                >
                    <option value="">All Room Types</option>
                    <template x-for="roomType in roomTypes" :key="roomType.id">
                        <option :value="roomType.id" x-text="roomType.name"></option>
                    </template>
                    <template x-if="roomTypes.length === 0 && selectedLocationId">
                        <option value="" disabled>No room types available</option>
                    </template>
                </select>

                {{-- 🔥 INFO TEXT untuk room types --}}
                <template x-if="selectedLocationId && roomTypes.length > 0">
                    <p class="text-xs text-gray-500 mt-1">
                        <span x-text="roomTypes.length" class="font-semibold"></span> room types available
                    </p>
                </template>
                <template x-if="selectedLocationId && roomTypes.length === 0">
                    <p class="text-xs text-yellow-600 mt-1 flex items-center gap-1">
                        <span class="text-yellow-500">⚠️</span>
                        <span>No room types found for this location</span>
                    </p>
                </template>
            </div>

            {{-- Room Filter (Optional) --}}
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-2">🏠 Room (Optional)</label>
                <select
                    x-model="selectedRoomId"
                    @change="onRoomChange()"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    :disabled="!selectedRoomTypeId || rooms.length === 0"
                >
                    <option value="">All Rooms / General</option>
                    <template x-for="room in rooms" :key="room.id">
                        <option :value="room.id" x-text="room.display_name || room.room_number"></option>
                    </template>
                    <template x-if="rooms.length === 0 && selectedRoomTypeId">
                        <option value="" disabled>No rooms available</option>
                    </template>
                </select>

                {{-- 🔥 INFO TEXT untuk rooms --}}
                <template x-if="selectedRoomTypeId && rooms.length > 0">
                    <p class="text-xs text-gray-500 mt-1">
                        <span x-text="rooms.length" class="font-semibold"></span> rooms available
                        <template x-if="rooms.some(r => r.service_photos_count > 0)">
                            • <span class="text-green-600">Has photos</span>
                        </template>
                    </p>
                </template>
                <template x-if="selectedRoomTypeId && rooms.length === 0">
                    <p class="text-xs text-gray-500 mt-1">
                        No specific rooms available. Photos will be marked as "General"
                    </p>
                </template>
            </div>
        </div>

        {{-- 🔥 ENHANCED: Active Filters Display dengan counts --}}
        <div x-show="selectedLocationId || selectedRoomTypeId || selectedRoomId"
             class="mt-4 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-between mb-2">
                <p class="text-xs font-medium text-gray-700">Active Filters</p>
                <button
                    @click="selectedLocationId = null; selectedRoomTypeId = null; selectedRoomId = null; onLocationChange();"
                    class="text-xs text-gray-500 hover:text-gray-700 flex items-center gap-1"
                >
                    <span>🔄</span>
                    <span>Clear All</span>
                </button>
            </div>

            <div class="flex flex-wrap gap-2">
                {{-- Location Filter Badge --}}
                <template x-if="selectedLocationId">
                    <span class="px-3 py-1.5 bg-blue-50 text-blue-700 rounded-lg text-xs flex items-center gap-2 border border-blue-200">
                        <span class="text-blue-600">📍</span>
                        <span x-text="locations.find(l => l.id == selectedLocationId).name"></span>
                        <template x-if="locations.find(l => l.id == selectedLocationId)?.service_photos_count">
                            <span class="bg-blue-100 text-blue-800 px-1.5 py-0.5 rounded text-xs">
                                <span x-text="locations.find(l => l.id == selectedLocationId)?.service_photos_count"></span> photos
                            </span>
                        </template>
                        <button
                            @click="selectedLocationId = null; onLocationChange();"
                            class="ml-1 text-blue-500 hover:text-blue-700 transition"
                            title="Remove location filter"
                        >
                            ×
                        </button>
                    </span>
                </template>

                {{-- Room Type Filter Badge --}}
                <template x-if="selectedRoomTypeId">
                    <span class="px-3 py-1.5 bg-green-50 text-green-700 rounded-lg text-xs flex items-center gap-2 border border-green-200">
                        <span class="text-green-600">🚪</span>
                        <span x-text="roomTypes.find(rt => rt.id == selectedRoomTypeId)?.name"></span>
                        <template x-if="getPhotoCount(selectedRoomTypeId) > 0">
                            <span class="bg-green-100 text-green-800 px-1.5 py-0.5 rounded text-xs">
                                <span x-text="getPhotoCount(selectedRoomTypeId)"></span> photos
                            </span>
                        </template>
                        <button
                            @click="selectedRoomTypeId = null; onRoomTypeChange();"
                            class="ml-1 text-green-500 hover:text-green-700 transition"
                            title="Remove room type filter"
                        >
                            ×
                        </button>
                    </span>
                </template>

                {{-- Room Filter Badge --}}
                <template x-if="selectedRoomId">
                    <span class="px-3 py-1.5 bg-purple-50 text-purple-700 rounded-lg text-xs flex items-center gap-2 border border-purple-200">
                        <span class="text-purple-600">🏠</span>
                        <span x-text="rooms.find(r => r.id == selectedRoomId)?.display_name"></span>
                        <template x-if="rooms.find(r => r.id == selectedRoomId)?.service_photos_count > 0">
                            <span class="bg-purple-100 text-purple-800 px-1.5 py-0.5 rounded text-xs">
                                <span x-text="rooms.find(r => r.id == selectedRoomId)?.service_photos_count"></span> photos
                            </span>
                        </template>
                        <button
                            @click="selectedRoomId = null; onRoomChange();"
                            class="ml-1 text-purple-500 hover:text-purple-700 transition"
                            title="Remove room filter"
                        >
                            ×
                        </button>
                    </span>
                </template>
            </div>

            {{-- 🔥 PHOTO COUNT SUMMARY --}}
            <div x-show="photos.length > 0" class="mt-3 pt-3 border-t border-gray-100">

            </div>
        </div>

    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        <template x-for="roomType in roomTypes" :key="roomType.id">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xl" x-text="getRoomIcon(roomType.name)"></span>
                    <span class="text-xs font-semibold text-gray-500" x-text="getPhotoCount(roomType.id)"></span>
                </div>
                <p class="text-xs font-medium text-gray-700" x-text="roomType.name"></p>
            </div>
        </template>
    </div>

    {{-- Room Type Tabs --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 ">
        {{-- Tab Headers --}}
        <div class="border-b border-gray-200 overflow-x-auto">
            <nav class="flex min-w-max md:min-w-0">
                <template x-for="roomType in roomTypes" :key="roomType.id">
                    <button 
                        @click="activeTab = roomType.id"
                        :class="{
                            'border-blue-600 text-blue-600 bg-blue-50': activeTab === roomType.id,
                            'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== roomType.id,
                            'opacity-80': roomType.is_extracted  // 🔥 Style berbeda untuk extracted
                        }"
                        class="px-1 md:px-6 py-3 md:py-4 border-b-2 font-medium text-sm whitespace-nowrap transition relative"
                        :title="roomType.is_extracted ? 'Extracted from photos' : ''"
                    >
                        <span x-text="getRoomIcon(roomType.name)"></span>
                        <span x-text="roomType.name"></span>

                        {{-- 🔥 Indikator untuk extracted room types --}}
                        <template x-if="roomType.is_extracted">
                            <span class="ml-1 text-xs text-gray-400">*</span>
                        </template>

                        <span 
                            class="px-1.5 py-0.5 text-xs rounded-full ml-2"
                            :class="{
                                'bg-blue-600 text-white': activeTab === roomType.id,
                                'bg-gray-200 text-gray-600': activeTab !== roomType.id,
                                'bg-yellow-100 text-yellow-800': roomType.is_extracted
                            }"
                            x-text="getPhotoCount(roomType.id)"
                        ></span>
                    </button>
                </template>
            </nav>
        </div>

        {{-- Tab Content --}}
        <div class="p-4 md:p-6">
            {{-- Skeleton Loading --}}
            <div x-show="loadingPhotos" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <template x-for="n in 8" :key="n">
                    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden animate-pulse">
                        <div class="aspect-video bg-gray-200"></div>
                        <div class="p-3 space-y-2">
                            <div class="h-4 bg-gray-200 rounded w-3/4"></div>
                            <div class="h-3 bg-gray-100 rounded w-1/2"></div>
                            <div class="h-8 bg-gray-200 rounded mt-3"></div>
                        </div>
                    </div>
                </template>
            </div>

            <template x-if="!loadingPhotos">
                <div>
                    <template x-for="roomType in roomTypes" :key="roomType.id">
                        <template x-if="activeTab === roomType.id">
                            <div>
                                {{-- Photo Gallery --}}
                                <div>
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-800">
                                            <span x-text="getRoomIcon(roomType.name)"></span>
                                            <span x-text="roomType.name + ' Gallery'"></span>
                                            <span class="text-sm text-gray-500 ml-2" x-text="'(' + getRoomTypePhotos(roomType.id).length + ' photos)'"></span>
                                        </h3>
                                    </div>

                                    {{-- Empty State --}}
                                    <div x-show="getRoomTypePhotos(roomType.id).length === 0" class="text-center py-10 text-gray-500 border border-dashed border-gray-200 rounded-lg">
                                        <p class="text-sm">Belum ada foto untuk kategori ini.</p>
                                    </div>

                                    {{-- Photo Grid --}}
                                    <div x-show="getRoomTypePhotos(roomType.id).length > 0" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                        <template x-for="photo in getRoomTypePhotos(roomType.id)" :key="photo.id">
                                            <div class="group relative bg-white rounded-lg border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-300">
                                                {{-- Primary Badge --}}
                                                <div 
                                                    x-show="photo.is_primary"
                                                    class="absolute top-2 left-2 z-10 px-2 py-1 bg-yellow-400 text-yellow-900 text-xs font-bold rounded-full flex items-center gap-1"
                                                >
                                                    <span>⭐</span>
                                                    <span>Primary</span>
                                                </div>

                                                {{-- Image --}}
                                                <div class="aspect-video bg-gray-100 overflow-hidden">
                                                    <img 
                                                        :src="photo.url" 
                                                        :alt="photo.filename"
                                                        loading="lazy"
                                                        decoding="async"
                                                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                                                    >
                                                </div>

                                                {{-- Info & Actions --}}
                                                <div class="p-3">
                                                    <p class="text-sm font-medium text-gray-800 truncate mb-1" x-text="photo.filename"></p>
                                                    <div class="flex items-center justify-between text-xs text-gray-500 mb-3">
                                                        <span x-text="formatFileSize(photo.size)"></span>
                                                        <span x-text="photo.uploaded_at"></span>
                                                    </div>

                                                    {{-- Action Buttons --}}
                                                    <div class="flex gap-2">
                                                        <button 
                                                            @click="setPrimaryPhoto(photo)"
                                                            :class="photo.is_primary ? 'bg-yellow-100 text-yellow-700 cursor-default' : 'bg-gray-100 text-gray-700 hover:bg-yellow-100 hover:text-yellow-700'"
                                                            class="flex-1 px-3 py-2 rounded-lg text-xs font-medium transition"
                                                            :disabled="photo.is_primary"
                                                        >
                                                            <span x-text="photo.is_primary ? '⭐ Primary' : '☆ Set Primary'"></span>
                                                        </button>
                                                    </div>

                                                    {{-- 🏠 Ruangan tempat foto ini di-assign --}}
                                                    <p class="text-xs mt-2 mb-2">
                                                        <template x-if="photo.room_name">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-purple-50 text-purple-700 rounded border border-purple-200">
                                                                🏠 Ruang <span x-text="photo.room_name"></span>
                                                            </span>
                                                        </template>
                                                        <template x-if="!photo.room_name">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-gray-50 text-gray-500 rounded border border-gray-200">
                                                                🏢 General (semua ruangan tipe ini)
                                                            </span>
                                                        </template>
                                                    </p>

                                                    <div class="flex gap-2 mt-2">
                                                        <button 
                                                            @click="editPhoto(photo)"
                                                            class="flex-1 px-3 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 text-xs font-medium transition"
                                                        >
                                                            ✏️ Edit
                                                        </button>
                                                        <button 
                                                            @click="deletePhoto(photo)"
                                                            class="flex-1 px-3 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-xs font-medium transition"
                                                        >
                                                            🗑️ Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- Upload Modal --}}
    <div x-show="showUploadModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4">
            <div @click="closeUploadModal()" class="fixed inset-0 bg-black bg-opacity-50 transition-opacity"></div>
            
            <div class="relative bg-white rounded-xl shadow-xl max-w-2xl w-full p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-800">Upload Photos</h3>
                    <button @click="closeUploadModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Hierarchy Selection --}}
                <div class="space-y-4 mb-6">
                    {{-- Location Selection --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            📍 Select Location <span class="text-red-500">*</span>
                        </label>
                        <select
                            x-model="selectedLocationId"
                            :disabled="locations.length <= 1"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                            <template x-if="locations.length > 1">
                                <option value="">-- Choose Location --</option>
                            </template>
                            <template x-for="location in locations" :key="location.id">
                                <option :value="location.id" x-text="location.name"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Room Type Selection --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            🚪 Select Room Type <span class="text-red-500">*</span>
                        </label>
                        <select
                            x-model="selectedRoomTypeId"
                            @change="onRoomTypeChangeInModal()" {{-- 🔥 INI YANG HILANG! --}}
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            :disabled="!selectedLocationId"
                            required
                        >
                            <option value="">-- Choose Room Type --</option>
                            <template x-for="roomType in allRoomTypesForModal" :key="roomType.id">
                                <option :value="roomType.id" x-text="roomType.name"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Room Selection --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            🏠 Select Room (Optional)
                        </label>
                        <select
                            x-model="selectedRoomId"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            :disabled="!selectedRoomTypeId || rooms.length === 0"
                        >
                            <option value="">-- General (No Specific Room) --</option>

                            <template x-for="room in rooms" :key="room.id">
                                <option :value="room.id">
                                    {{-- Tampilkan indicator untuk NULL room_type_id --}}
                                    <template x-if="room.room_type_id === null">
                                        <span class="text-gray-600" x-text="room.room_number + ' (General Room)'"></span>
                                    </template>
                                    <template x-if="room.room_type_id !== null">
                                        <span x-text="room.display_name || room.room_number"></span>
                                    </template>
                                </option>
                            </template>
                        </select>

                        {{-- Info --}}
                        <div class="text-xs mt-1 space-y-1">
                            <template x-if="rooms.length === 0 && selectedRoomTypeId">
                                <p class="text-yellow-600">⚠️ No rooms available for this room type</p>
                            </template>

                            <template x-if="rooms.length > 0">
                                <p class="text-gray-500">
                                    <span x-text="rooms.length"></span> rooms available
                                    <template x-if="rooms.some(r => r.room_type_id === null)">
                                        <span class="text-blue-500"> (including general rooms)</span>
                                    </template>
                                </p>
                            </template>

                            {{-- Special info untuk Meeting Room/Private Office dengan NULL rooms --}}
                            <template x-if="[1, 2].includes(Number(selectedRoomTypeId))">
                                <p class="text-blue-500 text-xs">
                                    ℹ️ Includes general rooms (no specific room type)
                                </p>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- File Input --}}
                <div class="mb-4">
                    <input 
                        type="file" 
                        x-ref="modalFileInput"
                        @change="handleModalFileSelect($event)" 
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        multiple
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                    >
                    <p class="text-xs text-gray-500 mt-2">JPG, PNG, WebP (Max 5MB per file — otomatis dioptimasi ke WebP). You can select multiple files.</p>
                </div>

                {{-- Preview Grid --}}
                <div x-show="selectedFiles.length > 0" class="mb-4">
                    <p class="text-sm font-medium text-gray-700 mb-2">Selected Files (<span x-text="selectedFiles.length"></span>)</p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 max-h-64 overflow-y-auto">
                        <template x-for="(file, index) in selectedFiles" :key="index">
                            <div class="relative bg-gray-100 rounded-lg p-2 border border-gray-200">
                                <button 
                                    @click="removeSelectedFile(index)"
                                    class="absolute -top-2 -right-2 w-6 h-6 bg-red-500 text-white rounded-full hover:bg-red-600 transition text-xs"
                                >
                                    ✕
                                </button>
                                <div class="aspect-square bg-gray-200 rounded mb-2 overflow-hidden">
                                    <img :src="file.preview" class="w-full h-full object-cover">
                                </div>
                                <p class="text-xs text-gray-600 truncate" x-text="file.name"></p>
                                <p class="text-xs text-gray-500" x-text="formatFileSize(file.size)"></p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Upload Button --}}
                <div class="flex gap-3">
                    <button
                        @click="uploadPhotos()"
                        :disabled="!selectedLocationId || !selectedRoomTypeId || selectedFiles.length === 0 || uploading"
                        :class="(!selectedLocationId || !selectedRoomTypeId || selectedFiles.length === 0 || uploading) ?
                               'bg-gray-300 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
                        class="flex-1 px-6 py-3 text-white rounded-lg font-semibold transition"
                    >
                        <span x-show="!uploading">Upload Photos</span>
                        <span x-show="uploading" class="flex items-center justify-center gap-2">
                            <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Uploading...
                        </span>
                    </button>
                    <button 
                        @click="closeUploadModal()"
                        class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold transition"
                    >
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit Modal --}}
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4">
            <div @click="showEditModal = false" class="fixed inset-0 bg-black bg-opacity-50 transition-opacity"></div>
            
            <div class="relative bg-white rounded-xl shadow-xl max-w-lg w-full p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-800">Edit Photo</h3>
                    <button @click="showEditModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <template x-if="editingPhoto">
                    <div class="space-y-4">
                        {{-- Photo Preview --}}
                        <div class="aspect-video bg-gray-100 rounded-lg overflow-hidden relative">
                            <img :src="editingPhoto.url" :alt="editingPhoto.filename" class="w-full h-full object-cover">
                            
                            {{-- ✅ UPDATE PHOTO BUTTON --}}
                            <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                                <button 
                                    @click="$refs.editFileInput.click()"
                                    class="px-4 py-2 bg-white text-gray-800 rounded-lg font-medium hover:bg-gray-100 transition flex items-center gap-2"
                                >
                                    <span>🔄</span>
                                    <span>Change Photo</span>
                                </button>
                            </div>
                        </div>

                        {{-- ✅ HIDDEN FILE INPUT FOR PHOTO UPDATE --}}
                        <input 
                            type="file" 
                            x-ref="editFileInput"
                            @change="handlePhotoUpdate($event)"
                            accept="image/jpeg,image/png,image/jpg,image/webp"
                            class="hidden"
                        >

                        {{-- Current Photo Info --}}
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-600 mb-1">Current Photo</p>
                            <p class="text-sm font-medium text-gray-800" x-text="editingPhoto.filename"></p>
                            <div class="text-xs text-gray-500 mt-1">
                                <span x-text="editingPhoto.location_name"></span> →
                                <span x-text="editingPhoto.room_type_name"></span>
                                <span x-show="editingPhoto.room_id"> → <span x-text="editingPhoto.room_name"></span></span>
                            </div>
                            <p class="text-xs text-gray-500" x-text="formatFileSize(editingPhoto.size)"></p>

                        </div>

                        {{-- New Photo Preview (jika ada) --}}
                        <template x-if="newPhotoFile">
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                                <p class="text-sm font-medium text-blue-800 mb-2">New Photo Preview</p>
                                <div class="flex items-center gap-4">
                                    <div class="w-16 h-16 bg-blue-100 rounded-lg overflow-hidden">
                                        <img :src="newPhotoFile.preview" class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium text-gray-800" x-text="newPhotoFile.name"></p>
                                        <p class="text-xs text-gray-500" x-text="formatFileSize(newPhotoFile.size)"></p>
                                    </div>
                                    <button 
                                        @click="newPhotoFile = null"
                                        class="text-red-500 hover:text-red-700"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </template>

                        {{-- Filename --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Filename</label>
                            <input 
                                type="text" 
                                x-model="editingPhoto.filename"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                        </div>

                        {{-- Caption --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Caption (Optional)</label>
                            <textarea 
                                x-model="editingPhoto.caption"
                                rows="3"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Add a description for this photo..."
                            ></textarea>
                        </div>

                        {{-- 🏠 Assign ke Ruangan --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">🏠 Assign ke Ruangan</label>
                            <select
                                x-model="editingPhoto.room_id"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                                <option value="">General (semua ruangan tipe ini)</option>
                                <template x-for="room in editRooms" :key="room.id">
                                    <option :value="room.id" x-text="room.display_name || room.room_number"></option>
                                </template>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Pindahkan foto ke ruangan spesifik, atau pilih "General" untuk semua ruangan tipe ini.</p>
                        </div>

                        {{-- Primary Toggle --}}
                        <div class="flex items-center justify-between p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                            <div>
                                <p class="text-sm font-medium text-gray-800">Set as Primary Photo</p>
                                <p class="text-xs text-gray-600">This photo will be featured first</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" x-model="editingPhoto.is_primary" class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-yellow-400"></div>
                            </label>
                        </div>

                        {{-- Actions --}}
                        <div class="flex gap-3">
                            <button 
                                @click="savePhotoEdit()"
                                :disabled="updatingPhoto"
                                :class="updatingPhoto ? 'bg-blue-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
                                class="flex-1 px-6 py-3 text-white rounded-lg font-semibold transition flex items-center justify-center gap-2"
                            >
                                <span x-show="!updatingPhoto">Save Changes</span>
                                <span x-show="updatingPhoto" class="flex items-center gap-2">
                                    <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Saving...
                                </span>
                            </button>
                            <button 
                                @click="showEditModal = false"
                                class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold transition"
                            >
                                Cancel
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4">
            <div @click="showDeleteModal = false" class="fixed inset-0 bg-black bg-opacity-50 transition-opacity"></div>
            
            <div class="relative bg-white rounded-xl shadow-xl max-w-md w-full p-6">
                <div class="text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <span class="text-3xl">⚠️</span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Delete Photo</h3>
                    <p class="text-gray-600 mb-6">
                        Are you sure you want to delete this photo?<br>
                        <span class="text-sm text-gray-500">This action cannot be undone.</span>
                    </p>

                    <template x-if="deletingPhoto">
                        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                            <p class="text-sm font-medium text-gray-800" x-text="deletingPhoto.filename"></p>
                        </div>
                    </template>

                    <div class="flex gap-3">
                        <button 
                            @click="confirmDelete()"
                            :disabled="deleting"
                            :class="deleting ? 'bg-red-400 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700'"
                            class="flex-1 px-6 py-3 text-white rounded-lg font-semibold transition"
                        >
                            <span x-show="!deleting">Yes, Delete</span>
                            <span x-show="deleting">Deleting...</span>
                        </button>
                        <button 
                            @click="showDeleteModal = false"
                            :disabled="deleting"
                            class="flex-1 px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold transition"
                        >
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div 
        x-show="showToast" 
        x-transition
        class="fixed top-4 right-4 z-50 max-w-sm"
        :class="toastType === 'success' ? 'bg-green-500' : toastType === 'error' ? 'bg-red-500' : 'bg-blue-500'"
    >
        <div class="text-white px-6 py-4 rounded-lg shadow-xl flex items-start gap-3">
            <span class="text-2xl">
                <span x-show="toastType === 'success'">✅</span>
                <span x-show="toastType === 'error'">❌</span>
                <span x-show="toastType === 'info'">ℹ️</span>
            </span>
            <div>
                <p class="font-semibold" x-text="toastMessage"></p>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function servicePhotos() {
    return {
        // ===== CORE STATE =====
        activeTab: null,
        showUploadModal: false,
        showEditModal: false,
        showDeleteModal: false,
        showToast: false,
        toastMessage: '',
        toastType: 'success',
        uploading: false,
        updatingPhoto: false,
        deleting: false,
        loadingPhotos: true,

        // Data
        photos: [],
        roomTypes: [],           // Untuk tabs (dari photos)
        allRoomTypesForModal: [], // 🔥 Untuk modal upload saja
        locations: [],
        rooms: [],
        editRooms: [],

        // Filters
        selectedLocationId: null,
        selectedRoomTypeId: null,
        selectedRoomId: null,

        // Upload
        selectedFiles: [],
        editingPhoto: null,
        deletingPhoto: null,
        newPhotoFile: null,

        // ===== LIFECYCLE =====
        async init() {
            this.loadingPhotos = true;
            try {
                // Muat lokasi, seluruh tipe ruangan, dan daftar foto secara paralel (hemat 2 round-trip serial)
                await Promise.all([
                    this.loadLocations(),
                    this.loadAllRoomTypesForModal(),
                    this.loadPhotos()
                ]);

                // Admin dengan 1 lokasi → kunci ke lokasinya
                if (this.locations.length === 1) {
                    this.selectedLocationId = this.locations[0].id;
                }

                // Pastikan jumlah foto per tab terhitung akurat setelah photos & roomTypes siap
                if (this.allRoomTypesForModal.length > 0) {
                    this.updateRoomTypesFromAllRoomTypes();
                }

                this.setInitialActiveTab();

            } catch (error) {
                console.error('Initialization error:', error);
                this.showToastMessage('Failed to initialize: ' + error.message, 'error');
            } finally {
                this.loadingPhotos = false;
            }
        },

        // ===== MODAL METHODS =====
        async openUploadModal() {
            this.cleanupFilePreviews(); // 🔧 bersihkan preview + input file dari upload sebelumnya
            if (this.locations.length === 1) {
                this.selectedLocationId = this.locations[0].id;
            }
            if (this.allRoomTypesForModal.length === 0) {
                await this.loadAllRoomTypesForModal();
            }
            this.showUploadModal = true;
        },

        closeUploadModal() {
            this.cleanupFilePreviews();
            this.showUploadModal = false;
        },

        async openEditModal(photo) {
            this.editingPhoto = { ...photo };
            // Normalisasi room_id null → '' agar opsi "General" terpilih
            if (this.editingPhoto.room_id === null || this.editingPhoto.room_id === undefined) {
                this.editingPhoto.room_id = '';
            }
            this.newPhotoFile = null;
            this.editRooms = [];
            await this.loadRoomsForEdit(photo.location_id, photo.room_type_id);
            this.showEditModal = true;
        },

        async loadRoomsForEdit(locationId, roomTypeId) {
            this.editRooms = [];
            if (!locationId || !roomTypeId) return;
            try {
                const baseUrl = window.location.origin + '/admin/service-photos/api';
                const promises = [
                    fetch(`${baseUrl}/rooms?location_id=${locationId}&room_type_id=${roomTypeId}`, { credentials: 'include' })
                        .then(r => r.ok ? r.json() : [])
                ];
                // Sertakan ruangan multi-purpose (NULL) untuk Private Office / Meeting Room
                if (Number(roomTypeId) === 1 || Number(roomTypeId) === 2) {
                    promises.push(
                        fetch(`${baseUrl}/rooms?location_id=${locationId}&room_type_id=null`, { credentials: 'include' })
                            .then(r => r.ok ? r.json() : [])
                    );
                }
                const results = await Promise.all(promises);
                this.editRooms = this.removeDuplicateRooms(results.flat());
            } catch (error) {
                console.error('Error loading rooms for edit:', error);
                this.editRooms = [];
            }
        },

        closeEditModal() {
             if (this.newPhotoFile?.cleanup) {
                this.newPhotoFile.cleanup();
            }
            this.editingPhoto = null;
            this.newPhotoFile = null;
            this.showEditModal = false;
        },

        openDeleteModal(photo) {
            this.deletingPhoto = photo;
            this.showDeleteModal = true;
        },

        closeDeleteModal() {
            this.deletingPhoto = null;
            this.showDeleteModal = false;
        },

        // 🔥 TAMBAHKAN 1 METHOD INI SAJA
        async loadAllRoomTypesForModal() {
            try {
                console.log('📡 Loading ALL room types for modal...');

                const response = await fetch(`${this.api.baseUrl}/room-types?all=true`);

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const data = await response.json();

                this.allRoomTypesForModal = Array.isArray(data) ? data : [];

                // 🔥 TAMBAHKAN 2 BARIS INI SAJA:
                // Update roomTypes (untuk tabs) dari allRoomTypesForModal
                this.updateRoomTypesFromAllRoomTypes();

                console.log(`✅ Loaded ${this.allRoomTypesForModal.length} room types`);

            } catch (error) {
                console.error('Error loading all room types:', error);
                this.allRoomTypesForModal = [];
            }
        },

        // 🔥 TAMBAHKAN method kecil ini (atau bahkan inline saja)
        updateRoomTypesFromAllRoomTypes() {
            if (this.allRoomTypesForModal.length === 0) return;

            // Map allRoomTypesForModal ke roomTypes dengan photo_count
            this.roomTypes = this.allRoomTypesForModal.map(rt => ({
                id: rt.id,
                name: rt.name,
                photo_count: this.getPhotoCount(rt.id), // Hitung dari photos
                is_extracted: false // Dari database
            }));

            // Sort by photo count
            this.roomTypes.sort((a, b) => b.photo_count - a.photo_count);
        },
        // ===== DATA LOADING =====
        async loadLocations() {
            try {
                const response = await fetch(`${this.api.baseUrl}/locations`);
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                
                const data = await response.json();
                this.locations = Array.isArray(data) ? data : [];
                
            } catch (error) {
                console.error('Error loading locations:', error);
                this.locations = [];
            }
        },

        async loadPhotos() {
            try {
                const params = new URLSearchParams();
                if (this.selectedLocationId) params.append('location_id', this.selectedLocationId);
                if (this.selectedRoomTypeId) params.append('room_type_id', this.selectedRoomTypeId);
                if (this.selectedRoomId) params.append('room_id', this.selectedRoomId);
                params.append('_t', Date.now()); // 🔧 cache-buster: hindari respons lama dari cache

                const url = `${this.api.baseUrl}/photos?${params.toString()}`;

                const response = await fetch(url, {
                    cache: 'no-store', // 🔧 jangan pakai HTTP cache browser
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) throw new Error(`Failed to load photos (${response.status})`);

                const photosData = await response.json();

                this.photos = photosData.map(photo => ({
                    id: photo.id,
                    location_id: photo.location_id,
                    room_type_id: photo.room_type_id,
                    room_id: photo.room_id,
                    filename: photo.filename || photo.original_name,
                    url: photo.accessible_url || this.generatePhotoUrl(photo),
                    size: photo.file_size || 0,
                    caption: photo.caption || '',
                    is_primary: photo.is_primary || false,
                    uploaded_at: this.formatUploadTime(photo.created_at),
                    room_type_name: photo.room_type?.name || 'Unknown',
                    location_name: photo.location?.name || 'Unknown',
                    room_name: photo.room?.room_number || null,
                }));

                if (this.allRoomTypesForModal.length > 0) {
                    this.updateRoomTypesFromAllRoomTypes();
                } else {
                    this.extractRoomTypesFromPhotos(); // Fallback
                }

            } catch (error) {
                console.error('Error loading photos:', error);
                this.photos = [];
                this.roomTypes = [];
            }
        },

        extractRoomTypesFromPhotos() {

            const roomTypeMap = new Map();

            // Pertahankan existing roomTypes
            this.roomTypes.forEach(rt => {
                roomTypeMap.set(rt.id, {
                    ...rt,
                    photo_count: 0  // Reset count
                });
            });

            // Update dari photos
            this.photos.forEach(photo => {
                if (!photo.room_type_id) return;

                const roomTypeId = photo.room_type_id;

                if (roomTypeMap.has(roomTypeId)) {
                    roomTypeMap.get(roomTypeId).photo_count++;
                } else {
                    // Room type baru
                    roomTypeMap.set(roomTypeId, {
                        id: roomTypeId,
                        name: photo.room_type_name || `Room Type ${roomTypeId}`,
                        photo_count: 1,
                        is_extracted: true  // 🔥 Tambahkan flag
                    });
                }
            });

            // Convert ke array dan sort
            this.roomTypes = Array.from(roomTypeMap.values())
                .sort((a, b) => b.photo_count - a.photo_count);
        },

        async loadRooms() {
            try {
                if (!this.selectedLocationId || !this.selectedRoomTypeId) {
                    this.rooms = [];
                    return;
                }
                
                const url = `${this.api.baseUrl}/rooms?location_id=${this.selectedLocationId}&room_type_id=${this.selectedRoomTypeId}`;
                const response = await fetch(url);
                
                if (!response.ok) throw new Error('Failed to load rooms');

                const data = await response.json();
                this.rooms = Array.isArray(data) ? data : [];
                
            } catch (error) {
                console.error('Error loading rooms:', error);
                this.rooms = [];
            }
        },

        async onRoomTypeChangeInModal() {
            console.log('🎬 onRoomTypeChangeInModal STARTED');
            
            this.rooms = [];

            if (!this.selectedLocationId || !this.selectedRoomTypeId) {
                return;
            }
            
            const locationId = Number(this.selectedLocationId);
            const roomTypeId = Number(this.selectedRoomTypeId);

            console.log(`🔍 Loading rooms for location=${locationId}, room_type=${roomTypeId}`);

            try {
                const baseUrl = window.location.origin + '/admin/service-photos/api';

                const promises = [];

                // 1. Rooms dengan room_type_id yang spesifik
                const specificRoomsUrl = `${baseUrl}/rooms?location_id=${locationId}&room_type_id=${roomTypeId}`;
                promises.push(
                    fetch(specificRoomsUrl, { credentials: 'include' })
                        .then(r => r.ok ? r.json() : [])
                );

                // 2. Rooms dengan room_type_id = NULL (hanya untuk Meeting Room/Private Office)
                if (roomTypeId === 1 || roomTypeId === 2) {
                    // 🔥 PERBAIKAN: Gunakan string "null" bukan null
                    const nullRoomsUrl = `${baseUrl}/rooms?location_id=${locationId}&room_type_id=null`;
                    console.log('📡 NULL rooms URL:', nullRoomsUrl);

                    promises.push(
                        fetch(nullRoomsUrl, { credentials: 'include' })
                            .then(r => {
                                console.log('NULL rooms response:', r.status, r.statusText);
                                return r.ok ? r.json() : [];
                            })
                    );
                }

                // Tunggu semua API calls
                const results = await Promise.all(promises);
                console.log('📊 API Results:', results);

                // Gabungkan semua rooms
                const allRooms = results.flat();
                console.log(`📦 Total rooms before dedupe: ${allRooms.length}`);

                // Hapus duplikat berdasarkan room.id
                const uniqueRooms = this.removeDuplicateRooms(allRooms);

                // Sort by room number
                uniqueRooms.sort((a, b) => {
                    return a.room_number.localeCompare(b.room_number);
                });

                this.rooms = uniqueRooms;
                console.log(`✅ Final rooms: ${this.rooms.length}`);

            } catch (error) {
                console.error('❌ Error loading rooms:', error);
                this.rooms = [];
            }

            console.log('🏁 onRoomTypeChangeInModal COMPLETED');
        },

        // Helper method untuk remove duplicate rooms
        removeDuplicateRooms(rooms) {
            const seen = new Set();
            return rooms.filter(room => {
                if (seen.has(room.id)) return false;
                seen.add(room.id);
                return true;
            });
        },


        // ===== FILTER HANDLERS =====
        async onLocationChange() {
            // 🔧 FIX: admin dengan 1 lokasi tidak boleh sampai lokasinya kosong,
            // karena dropdown lokasi disabled → Room Type ikut ter-disable permanen.
            if (!this.selectedLocationId && this.locations.length === 1) {
                this.selectedLocationId = this.locations[0].id;
            }
            this.selectedRoomTypeId = null;
            this.selectedRoomId = null;
            this.rooms = [];
            await this.loadPhotos();
            this.setInitialActiveTab();
        },

        async onRoomTypeChange() {
            this.selectedRoomId = null;
            await this.loadRooms();
            await this.loadPhotos();
        },

        async onRoomChange() {
            await this.loadPhotos();
        },

        // ===== HELPER METHODS =====
        setInitialActiveTab() {
            if (this.roomTypes.length === 0) return;

            const roomTypeWithPhotos = this.roomTypes.find(rt =>
                this.getPhotoCount(rt.id) > 0
            );

            this.activeTab = roomTypeWithPhotos ? roomTypeWithPhotos.id : this.roomTypes[0]?.id;
        },

        getRoomIcon(roomTypeName) {
            const icons = {
                'Meeting Room': '🏢',
                'Private Office': '🚪',
                'Sharing Room': '👥',
                'Virtual Office': '💼',
                'Coworking Space': '🖥️',
                'Event Space': '🎉'
            };
            return icons[roomTypeName] || '📷';
        },

        getPhotoCount(roomTypeId) {
            return this.getRoomTypePhotos(roomTypeId).length;
        },

        getRoomTypePhotos(roomTypeId) {
            if (!roomTypeId) return [];

            return this.photos.filter(p =>
                Number(p.room_type_id) === Number(roomTypeId) &&
                (!this.selectedLocationId || Number(p.location_id) === Number(this.selectedLocationId)) &&
                (!this.selectedRoomId || Number(p.room_id) === Number(this.selectedRoomId))
            );
        },

        // ===== FILE HANDLING =====
        handleModalFileSelect(event) {
            this.selectedFiles = [];
            this.processFiles(event.target.files);
        },

        handlePhotoUpdate(event) {
            const files = event.target.files;
            if (!files || files.length === 0) return;

            const file = files[0];

            // Validasi file
            if (!file.type.match('image/(jpeg|jpg|png|webp)')) {
                this.showToastMessage('Invalid file type. Please upload JPG, PNG, or WebP only.', 'error');
                return;
            }

            if (file.size > 5 * 1024 * 1024) { // 5MB
                this.showToastMessage('File too large. Maximum size is 5MB.', 'error');
                return;
            }

            // Create preview URL
            const objectUrl = URL.createObjectURL(file);

            this.newPhotoFile = {
                file: file,
                name: file.name,
                size: file.size,
                preview: objectUrl,
                cleanup: () => URL.revokeObjectURL(objectUrl)
            };
        },

        processFiles(files) {
            const validFiles = Array.from(files).filter(file => {
                if (!file.type.match('image/(jpeg|jpg|png|webp)')) {
                    this.showToastMessage(`${file.name}: Invalid file type (JPG, PNG, WebP only)`, 'error');
                    return false;
                }
                if (file.size > 5 * 1024 * 1024) {
                    this.showToastMessage(`${file.name}: File too large (Max 5MB)`, 'error');
                    return false;
                }
                return true;
            });

            validFiles.forEach(file => {
                const objectUrl = URL.createObjectURL(file);
                this.selectedFiles.push({
                    file: file,
                    name: file.name,
                    size: file.size,
                    preview: objectUrl,
                    cleanup: () => URL.revokeObjectURL(objectUrl)
                });
            });
        },

        removeSelectedFile(index) {
            if (this.selectedFiles[index]?.cleanup) {
                this.selectedFiles[index].cleanup();
            }
            this.selectedFiles.splice(index, 1);
        },

        cleanupFilePreviews() {
            this.selectedFiles.forEach(file => file.cleanup?.());
            this.selectedFiles = [];
            // 🔧 reset native <input type="file"> agar tidak menampilkan file dari upload sebelumnya
            if (this.$refs.modalFileInput) {
                this.$refs.modalFileInput.value = '';
            }
        },

        // ===== API CONFIG =====
        api: {
            baseUrl: '/admin/service-photos/api',

            getUpdateUrl(id) {
                return `${this.baseUrl}/${id}`;
            },
            getSetPrimaryUrl(id) {
                return `${this.baseUrl}/${id}/set-primary`;
            },
            getDestroyUrl(id) {
                return `${this.baseUrl}/${id}`;
            }
        },

        // ===== CRUD OPERATIONS =====
        async uploadPhotos() {
            if (!this.selectedLocationId || !this.selectedRoomTypeId || this.selectedFiles.length === 0) {
                this.showToastMessage('Please select location, room type, and photos', 'error');
                return;
            }

            this.uploading = true;

            try {
                const formData = new FormData();
                formData.append('location_id', this.selectedLocationId);
                formData.append('room_type_id', this.selectedRoomTypeId);
                if (this.selectedRoomId) formData.append('room_id', this.selectedRoomId);

                this.selectedFiles.forEach((fileData, index) => {
                    formData.append(`photos[${index}]`, fileData.file);
                });

                const response = await fetch(`${this.api.baseUrl}/bulk-upload`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Upload failed');
                }

                this.cleanupFilePreviews();
                this.showUploadModal = false;

                // 🔧 Simpan tipe ruangan yang baru diupload untuk pindah tab,
                // lalu RESET filter agar halaman TIDAK auto-filter ke room spesifik.
                const uploadedRoomTypeId = Number(this.selectedRoomTypeId);
                this.selectedRoomTypeId = null;
                this.selectedRoomId = null;
                this.rooms = [];

                // Load ulang data: foto, room types, dan jumlah foto per lokasi
                await Promise.all([
                    this.loadPhotos(),
                    this.loadAllRoomTypesForModal(),
                    this.loadLocations() // 🔧 refresh badge "X photos" di filter lokasi
                ]);

                // Pindah tab ke tipe ruangan yang baru diupload (biar foto barunya kelihatan)
                this.activeTab = uploadedRoomTypeId;

                this.showToastMessage(`${result.photos?.length || 0} photos uploaded!`, 'success');

            } catch (error) {
                this.showToastMessage('Upload failed: ' + error.message, 'error');
            } finally {
                this.uploading = false;
            }
        },

        editPhoto(photo) {
            this.openEditModal(photo);
        },

        async savePhotoEdit() {
            this.updatingPhoto = true;

            try {
                const formData = new FormData();
                formData.append('_method', 'PUT');
                formData.append('filename', this.editingPhoto.filename?.trim() || '');
                formData.append('caption', this.editingPhoto.caption || '');
                formData.append('is_primary', this.editingPhoto.is_primary ? '1' : '0');
                formData.append('room_id', (this.editingPhoto.room_id === '' || this.editingPhoto.room_id == null) ? '' : this.editingPhoto.room_id);
                
                if (this.newPhotoFile?.file) {
                    formData.append('new_photo', this.newPhotoFile.file);
                }

                const response = await fetch(this.api.getUpdateUrl(this.editingPhoto.id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) {
                    const error = await response.json();
                    throw new Error(error.message || 'Update failed');
                }

                // 🔥 CLEANUP: Revoke object URL setelah upload sukses
                if (this.newPhotoFile?.cleanup) {
                    this.newPhotoFile.cleanup();
                }
                
                await this.loadPhotos();
                this.closeEditModal();
                this.showToastMessage('Photo updated!', 'success');
                
            } catch (error) {
                this.showToastMessage('Update failed: ' + error.message, 'error');
            } finally {
                this.updatingPhoto = false;
            }
        },

        async setPrimaryPhoto(photo) {
            if (photo.is_primary) return;

            try {
                // 🔧 pakai POST + _method spoofing (PUT asli diblokir server production)
                const formData = new FormData();
                formData.append('_method', 'PUT');

                const response = await fetch(this.api.getSetPrimaryUrl(photo.id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) throw new Error('Failed to set primary');

                await this.loadPhotos();
                this.showToastMessage('Primary photo updated!', 'success');

            } catch (error) {
                this.showToastMessage('Failed: ' + error.message, 'error');
            }
        },

        deletePhoto(photo) {
            this.openDeleteModal(photo);
        },

        async confirmDelete() {
            if (this.deleting || !this.deletingPhoto) return;
            this.deleting = true;

            try {
                // Pakai POST + _method spoofing agar aman di server production
                const formData = new FormData();
                formData.append('_method', 'DELETE');

                const response = await fetch(this.api.getDestroyUrl(this.deletingPhoto.id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) throw new Error('Delete failed');
                
                await Promise.all([
                    this.loadPhotos(),
                    this.loadLocations()
                ]);
                this.closeDeleteModal();
                this.showToastMessage('Photo deleted!', 'success');
                
            } catch (error) {
                this.showToastMessage('Delete failed: ' + error.message, 'error');
            } finally {
                this.deleting = false;
            }
        },

        // ===== UTILITIES =====
        generatePhotoUrl(photo) {
            if (photo.file_path) {
                const cleanPath = String(photo.file_path).replace(/^\/+/, '').replace(/^storage\//, '');
                return '/storage/' + cleanPath.split('/').map(encodeURIComponent).join('/');
            }
            if (!photo.filename) return 'https://via.placeholder.com/400x300/f3f4f6/9ca3af?text=No+Image';
            return `/storage/service-photos/${encodeURIComponent(photo.filename)}`;
        },

        formatFileSize(bytes) {
            if (!bytes) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        },

        formatUploadTime(timestamp) {
            if (!timestamp) return 'Recently';
            const date = new Date(timestamp);
            const now = new Date();
            const diff = Math.floor((now - date) / (1000 * 60));
            
            if (diff < 1) return 'Just now';
            if (diff < 60) return `${diff} minutes ago`;
            if (diff < 1440) return `${Math.floor(diff / 60)} hours ago`;
            if (diff < 2880) return 'Yesterday';
            if (diff < 10080) return `${Math.floor(diff / 1440)} days ago`;
            return date.toLocaleDateString();
        },

        showToastMessage(message, type = 'success') {
            this.toastMessage = message;
            this.toastType = type;
            this.showToast = true;
            setTimeout(() => this.showToast = false, 3000);
        },

        destroy() {
            this.cleanupFilePreviews();
        }
    };
}
</script>
@endpush

@push('styles')
<style>
[x-cloak] { display: none !important; }
</style>
@endpush

@endsection
