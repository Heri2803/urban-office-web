@extends('layouts.superadmin')

@section('title', 'Service Photos (Global)')

@section('content')
<div x-data="servicePhotosManager()" class="container-fluid px-4 py-6 space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-gray-600 mb-1">
                <span>Content Management</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="text-gray-900 font-medium">Service Photos</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">🖼️ Service Photos (Global)</h1>
            <p class="text-sm text-gray-600 mt-1">Kelola galeri foto layanan fisik untuk seluruh cabang dan tipe ruangan</p>
        </div>
        <div>
            <button @click="openUploadModal" class="inline-flex items-center justify-center px-4 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition shadow-sm w-full lg:w-auto">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                ➕ Upload Foto Baru
            </button>
        </div>
    </div>

    {{-- Flash Success Message --}}
    @if(session('success'))
    <div class="p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded-r-lg shadow-sm text-sm font-medium flex justify-between items-center">
        <span>{{ session('success') }}</span>
        <button onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800 font-bold">✕</button>
    </div>
    @endif

    {{-- Quick Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 font-medium mb-1 uppercase tracking-wider">Total Foto DB</p>
                    <h3 class="text-2xl font-bold text-gray-800" x-text="stats.total">0</h3>
                </div>
                <div class="bg-blue-50 p-3 rounded-lg text-blue-600">
                    🖼️
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 font-medium mb-1 uppercase tracking-wider">Foto Aktif/Valid</p>
                    <h3 class="text-2xl font-bold text-green-600" x-text="stats.active">0</h3>
                </div>
                <div class="bg-green-50 p-3 rounded-lg text-green-600">
                    ✅
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 border-l-4 border-gray-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 font-medium mb-1 uppercase tracking-wider">Tanpa File Fisik</p>
                    <h3 class="text-2xl font-bold text-gray-600" x-text="stats.archived">0</h3>
                </div>
                <div class="bg-gray-50 p-3 rounded-lg text-gray-600">
                    📁
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 font-medium mb-1 uppercase tracking-wider">Cabang Terhubung</p>
                    <h3 class="text-2xl font-bold text-purple-600" x-text="stats.usedBranches">0</h3>
                </div>
                <div class="bg-purple-50 p-3 rounded-lg text-purple-600">
                    🏢
                </div>
            </div>
        </div>
    </div>

    {{-- Room Type Tabs --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="flex overflow-x-auto no-scrollbar border-b border-gray-200 bg-gray-50/50">
            <button @click="activeTypeTab = 'all'" :class="{'border-blue-600 text-blue-600 bg-white font-bold': activeTypeTab === 'all', 'border-transparent text-gray-600 hover:text-gray-900': activeTypeTab !== 'all'}" class="px-5 py-3.5 text-sm border-b-2 transition whitespace-nowrap flex items-center gap-2">
                <span>🌐 Semua Foto</span>
                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded-full text-xs" x-text="photosList.length">0</span>
            </button>
            <template x-for="type in roomTypes" :key="type.id">
                <button @click="activeTypeTab = type.id" :class="{'border-blue-600 text-blue-600 bg-white font-bold': activeTypeTab === type.id, 'border-transparent text-gray-600 hover:text-gray-900': activeTypeTab !== type.id}" class="px-5 py-3.5 text-sm border-b-2 transition whitespace-nowrap flex items-center gap-2">
                    <span x-text="type.name"></span>
                    <span class="px-2 py-0.5 bg-gray-200 text-gray-700 rounded-full text-xs" x-text="roomTypeCounts[type.id] || 0">0</span>
                </button>
            </template>
        </div>

        {{-- Filters & Controls Bar --}}
        <div class="p-4 bg-white border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <select x-model="filterBranch" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs bg-gray-50 focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Cabang</option>
                    <template x-for="loc in locations" :key="loc.id">
                        <option :value="loc.id" x-text="loc.name"></option>
                    </template>
                </select>

                <select x-model="filterStatus" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs bg-gray-50 focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="active">Active File</option>
                    <option value="primary">Primary Photo Only</option>
                </select>
            </div>

            <div class="flex items-center gap-3">
                <input x-model="searchQuery" type="text" placeholder="Cari nama file / caption..." class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs w-full md:w-64 focus:ring-2 focus:ring-blue-500">
                <button @click="resetFilters" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-medium">
                    Reset
                </button>
            </div>
        </div>

        {{-- Photos Display Area (List View Only) --}}
        <div class="p-5 bg-gray-50/50 min-h-[400px]">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-50 text-gray-600 uppercase text-[10px] font-bold border-b border-gray-200">
                            <th class="py-3 px-4">Foto</th>
                            <th class="py-3 px-4">Nama File</th>
                            <th class="py-3 px-4">Tipe Layanan</th>
                            <th class="py-3 px-4">Cabang</th>
                            <th class="py-3 px-4">Ukuran</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-if="getFilteredPhotos().length === 0">
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-500">
                                    📷 Tidak ada foto yang sesuai dengan filter.
                                </td>
                            </tr>
                        </template>

                        <template x-for="photo in getFilteredPhotos()" :key="photo.id">
                            <tr class="hover:bg-blue-50/50 transition">
                                <td class="py-2.5 px-4">
                                    <img :src="photo.url" :alt="photo.filename" x-on:error.once="$event.target.src = 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format'" class="w-12 h-12 rounded-lg object-cover border border-gray-200">
                                </td>
                                <td class="py-2.5 px-4">
                                    <div class="font-bold text-gray-900" x-text="photo.filename"></div>
                                    <div class="text-[11px] text-gray-500" x-text="photo.uploaded_at"></div>
                                </td>
                                <td class="py-2.5 px-4 font-semibold text-blue-600" x-text="photo.room_type"></td>
                                <td class="py-2.5 px-4 font-medium text-gray-800" x-text="photo.location_name"></td>
                                <td class="py-2.5 px-4 text-gray-600" x-text="photo.file_size"></td>
                                <td class="py-2.5 px-4 text-center">
                                    <template x-if="photo.is_primary">
                                        <span class="px-2 py-0.5 bg-green-50 text-green-700 border border-green-200 font-bold rounded-full text-[9px] tracking-tight">⭐ PRIMARY</span>
                                    </template>
                                    <template x-if="!photo.is_primary">
                                        <span class="px-2 py-0.5 bg-gray-50 text-gray-500 border border-gray-200 font-semibold rounded-full text-[9px] tracking-tight">STANDARD</span>
                                    </template>
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button @click="previewPhoto(photo)" title="Preview Foto" class="p-2 bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white rounded-lg transition shadow-sm text-xs inline-flex items-center justify-center">
                                            👁️
                                        </button>
                                        <template x-if="!photo.is_primary">
                                            <button @click="setPrimary(photo.id)" title="Set sebagai Primary Photo" class="p-2 bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white rounded-lg transition shadow-sm text-xs inline-flex items-center justify-center">
                                                ⭐
                                            </button>
                                        </template>
                                        <button @click="deletePhoto(photo.id)" title="Hapus Foto" class="p-2 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white rounded-lg transition shadow-sm text-xs inline-flex items-center justify-center">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Upload Photo Modal --}}
    <div x-show="uploadModalOpen" x-cloak x-transition class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div @click="closeUploadModal" class="fixed inset-0 transition-opacity bg-slate-500/30 backdrop-blur-sm"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block w-full max-w-lg my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-xl relative z-10">
                <form action="{{ route('superadmin.content-management.photos.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-4 flex justify-between items-center">
                        <h3 class="text-base font-bold">➕ Upload Foto Layanan Baru</h3>
                        <button type="button" @click="closeUploadModal" class="text-white/80 hover:text-white p-1 rounded-lg">✕</button>
                    </div>

                    <div class="p-6 space-y-4 text-sm">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Pilih File Foto (Bisa Banyak)</label>
                            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs bg-gray-50">
                            <p class="text-[11px] text-gray-500 mt-1">Format: JPG, JPEG, PNG, WEBP • Max: 5MB per file</p>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Tipe Layanan</label>
                            <select name="room_type_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50">
                                <option value="">General / Semua Tipe</option>
                                <template x-for="type in roomTypes" :key="type.id">
                                    <option :value="type.id" x-text="type.name"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Cabang (Branch)</label>
                            <select name="location_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50">
                                <option value="">Semua Cabang</option>
                                <template x-for="loc in locations" :key="loc.id">
                                    <option :value="loc.id" x-text="loc.name"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Caption / Deskripsi Singkat</label>
                            <input type="text" name="caption" placeholder="Contoh: Foto Ruang Meeting Utama 301" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <input type="checkbox" name="is_primary" id="is_primary" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <label for="is_primary" class="text-xs font-semibold text-gray-700">Set sebagai Foto Utama (Primary Photo)</label>
                        </div>
                    </div>

                    <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex justify-end gap-2">
                        <button type="button" @click="closeUploadModal" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg text-xs font-medium transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                            Upload Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Photo Preview Modal (Fast Instant Open & Compact Image Area) --}}
    <div x-show="previewModalOpen" 
         x-cloak 
         @keydown.escape.window="closePreviewModal()"
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            {{-- Light Grey Transparent Overlay --}}
            <div @click="closePreviewModal()" class="fixed inset-0 bg-slate-500/30 backdrop-blur-sm"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block w-full max-w-md my-8 overflow-hidden text-left align-middle bg-white shadow-2xl rounded-xl relative z-10">
                <template x-if="selectedPreviewPhoto">
                    <div>
                        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-5 py-3.5 flex justify-between items-center">
                            <span class="text-sm font-bold truncate" x-text="selectedPreviewPhoto.filename"></span>
                            <button @click="closePreviewModal()" class="text-white/80 hover:text-white p-1 rounded-lg">✕</button>
                        </div>
                        <div class="flex justify-center bg-slate-100 p-4 border-b border-gray-200">
                            <img :src="selectedPreviewPhoto.url" :alt="selectedPreviewPhoto.filename" x-on:error.once="$event.target.src = 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format'" class="w-full max-w-xs h-36 md:h-40 object-cover rounded-xl shadow-sm border border-gray-200">
                        </div>
                        <div class="p-4 bg-white text-xs space-y-2">
                            <div class="flex justify-between border-b pb-1.5">
                                <span class="text-gray-500 font-medium">Tipe Layanan:</span>
                                <strong class="text-blue-600" x-text="selectedPreviewPhoto.room_type"></strong>
                            </div>
                            <div class="flex justify-between border-b pb-1.5">
                                <span class="text-gray-500 font-medium">Cabang:</span>
                                <strong class="text-gray-800" x-text="selectedPreviewPhoto.location_name"></strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500 font-medium">Caption:</span>
                                <span class="text-gray-800 font-medium" x-text="selectedPreviewPhoto.caption"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function servicePhotosManager() {
    return {
        photosList: @json($photos),
        roomTypes: @json($roomTypes),
        locations: @json($locations),
        stats: @json($stats),
        roomTypeCounts: @json($roomTypeCounts),

        activeTypeTab: 'all',
        filterBranch: '',
        filterStatus: '',
        searchQuery: '',

        uploadModalOpen: false,
        previewModalOpen: false,
        selectedPreviewPhoto: null,

        openUploadModal() {
            this.uploadModalOpen = true;
        },

        closeUploadModal() {
            this.uploadModalOpen = false;
        },

        previewPhoto(photo) {
            this.selectedPreviewPhoto = photo;
            this.previewModalOpen = true;
        },

        closePreviewModal() {
            this.previewModalOpen = false;
            this.selectedPreviewPhoto = null;
        },

        getFilteredPhotos() {
            return this.photosList.filter(p => {
                if (this.activeTypeTab !== 'all' && p.room_type_id !== this.activeTypeTab) return false;
                if (this.filterBranch && p.location_id !== parseInt(this.filterBranch)) return false;
                if (this.filterStatus === 'active' && p.status !== 'active') return false;
                if (this.filterStatus === 'primary' && !p.is_primary) return false;
                if (this.searchQuery) {
                    const q = this.searchQuery.toLowerCase();
                    const fnMatch = p.filename ? p.filename.toLowerCase().includes(q) : false;
                    const capMatch = p.caption ? p.caption.toLowerCase().includes(q) : false;
                    if (!fnMatch && !capMatch) return false;
                }
                return true;
            });
        },

        resetFilters() {
            this.activeTypeTab = 'all';
            this.filterBranch = '';
            this.filterStatus = '';
            this.searchQuery = '';
        },

        setPrimary(id) {
            fetch(`{{ url('/superadmin/content-management/photos') }}/${id}/primary`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).then(() => {
                location.reload();
            });
        },

        deletePhoto(id) {
            if (confirm('Apakah Anda yakin ingin menghapus foto layanan ini?')) {
                fetch(`{{ url('/superadmin/content-management/photos') }}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }).then(() => {
                    location.reload();
                });
            }
        }
    }
}
</script>
@endpush
@endsection