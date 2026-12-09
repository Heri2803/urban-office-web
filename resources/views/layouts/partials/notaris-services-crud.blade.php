@php
    $routeIndex   = route($serviceRoutePrefix);
    $routeStore   = route($serviceRoutePrefix . '.store');
    $routeUpdate  = route($serviceRoutePrefix . '.update', '');
    $routeToggle  = $serviceRoutePrefix . '.toggle';
    $routeDestroy = $serviceRoutePrefix . '.destroy';
@endphp

<div x-data="notarisServiceManager()"
     @open-add-notaris-service.window="openAddModal()"
     class="space-y-5">

    {{-- METRICS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs text-slate-600 font-bold uppercase tracking-wider">Total Layanan</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($counts['all'] ?? 0) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Aktif di Katalog</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($counts['active'] ?? 0) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs text-indigo-700 font-bold uppercase tracking-wider">Tampil di Invoice Manual</p>
            <p class="text-2xl font-bold text-indigo-700 mt-1">{{ number_format($counts['manual_invoice'] ?? 0) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Nonaktif</p>
            <p class="text-2xl font-bold text-slate-500 mt-1">{{ number_format($counts['inactive'] ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-1.5 flex-wrap">
            <a href="{{ route($serviceRoutePrefix, array_filter(['search' => $search, 'per_page' => $perPage])) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs transition cursor-pointer {{ empty($category) || $category === 'all' ? 'bg-orange-500 text-white font-bold shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }}">
                Semua ({{ $counts['all'] ?? 0 }})
            </a>
            @foreach($categories as $cat)
                <a href="{{ route($serviceRoutePrefix, array_filter(['category' => $cat, 'search' => $search, 'per_page' => $perPage])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs transition capitalize cursor-pointer {{ ($category ?? '') === $cat ? 'bg-orange-500 text-white font-bold shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }}">
                    {{ ucfirst($cat) }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ $routeIndex }}" class="flex items-center gap-2">
            @if($category && $category !== 'all')
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            @if($perPage && $perPage != 15)
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif
            <label for="notarisServiceSearch" class="sr-only">Cari layanan</label>
            <input id="notarisServiceSearch"
                   type="text"
                   name="search"
                   value="{{ $search ?? '' }}"
                   placeholder="Cari nama / kode layanan..."
                   class="text-xs rounded-xl border border-slate-200 bg-slate-50 py-2 px-3 focus:outline-none focus:border-orange-500 text-slate-800 w-52 sm:w-64">
            <button type="submit"
                    class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition shadow-sm shrink-0 cursor-pointer">
                Cari
            </button>
            @if(!empty($search) || (!empty($category) && $category !== 'all'))
                <a href="{{ route($serviceRoutePrefix, array_filter(['per_page' => $perPage != 15 ? $perPage : null])) }}"
                   class="text-xs text-slate-600 hover:text-orange-600 font-semibold px-1.5 py-1 transition cursor-pointer">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- TABLE --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 border-collapse">
                <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-xs tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5 whitespace-nowrap">Urutan</th>
                        <th class="px-5 py-3.5">Layanan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kategori</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Tarif Default</th>
                        <th class="px-5 py-3.5 whitespace-nowrap text-center">Est. Hari</th>
                        <th class="px-5 py-3.5 whitespace-nowrap text-center">Pesanan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-5 py-3.5 text-center whitespace-nowrap">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($services as $item)
                        @php
                            $categoryBadge = match($item->category) {
                                'bundling'  => 'bg-purple-50 text-purple-700 border-purple-200',
                                'perizinan' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'akta'      => 'bg-amber-50 text-amber-800 border-amber-200',
                                'surat'     => 'bg-teal-50 text-teal-700 border-teal-200',
                                'dokumen'   => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'pajak'     => 'bg-rose-50 text-rose-700 border-rose-200',
                                default     => 'bg-slate-50 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 transition-colors {{ !$item->is_active ? 'opacity-60' : '' }}">
                            <td class="px-5 py-4 align-middle">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">{{ $item->sort_order }}</span>
                            </td>
                            <td class="px-5 py-4 align-middle" style="min-width: 240px;">
                                <div class="font-bold text-slate-900 text-sm">{{ $item->name }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="text-slate-500 font-mono text-xs">{{ $item->code }}</span>
                                    @if(!empty($item->show_in_manual_invoice))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            Invoice Manual
                                        </span>
                                    @endif
                                </div>
                                @if($item->description)
                                    <div class="text-slate-600 text-xs mt-1 max-w-xs">{{ \Illuminate\Support\Str::limit($item->description, 90) }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $categoryBadge }}">
                                    {{ ucfirst($item->category) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 align-middle whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-900 text-sm">
                                    Rp {{ number_format($item->base_price, 0, ',', '.') }}
                                </div>
                                @if(($item->official_fee ?? 0) > 0)
                                    <div class="text-xs text-blue-700 font-sans mt-1 flex items-center gap-1 font-medium">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                                        <span>Termasuk PNBP: Rp {{ number_format($item->official_fee, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if($item->category === 'bundling' && $item->servicePrice)
                                    <div class="text-xs text-slate-600 font-sans mt-1 flex flex-wrap items-center gap-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 font-semibold border border-orange-200">
                                            {{ $item->servicePrice->roomType->name ?? 'Space' }}: Rp {{ number_format($item->servicePrice->base_price, 0, ',', '.') }}
                                        </span>
                                        <span>+</span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold border border-blue-200">
                                            Notaris: Rp {{ number_format($item->notaris_fee ?? max(0, $item->base_price - $item->servicePrice->base_price), 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-middle text-center font-semibold text-slate-700 whitespace-nowrap">
                                {{ $item->estimated_days }} hari
                            </td>
                            <td class="px-5 py-4 align-middle text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center h-7 rounded-lg {{ $item->requests_count > 0 ? 'bg-orange-50 text-orange-700' : 'bg-slate-100 text-slate-600' }} text-xs font-bold px-2.5">
                                    {{ $item->requests_count }}
                                </span>
                            </td>
                            <td class="px-5 py-4 align-middle whitespace-nowrap">
                                @if($item->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border bg-slate-100 text-slate-600 border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-middle text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5 flex-nowrap">
                                    <button type="button"
                                            @click="openEditModalById({{ $item->id }})"
                                            class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-orange-600 text-slate-700 transition-colors flex items-center justify-center shadow-sm cursor-pointer"
                                            title="Edit Tarif & Detail Layanan"
                                            aria-label="Edit {{ $item->name }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    <form method="POST" action="{{ route($routeToggle, $item->id) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="w-8 h-8 rounded-lg transition-colors flex items-center justify-center shadow-sm cursor-pointer {{ $item->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' }}"
                                                title="{{ $item->is_active ? 'Nonaktifkan Layanan' : 'Aktifkan Layanan' }}"
                                                aria-label="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $item->name }}">
                                            @if($item->is_active)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            @endif
                                        </button>
                                    </form>

                                    @if($item->requests_count === 0)
                                        <form method="POST" action="{{ route($routeDestroy, $item->id) }}" class="inline" onsubmit="return confirm('Hapus layanan {{ addslashes($item->name) }}? Aksi ini tidak bisa dibatalkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors flex items-center justify-center shadow-sm cursor-pointer"
                                                    title="Hapus Layanan"
                                                    aria-label="Hapus {{ $item->name }}">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-slate-500 font-medium">
                                Tidak ada data layanan ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION FOOTER --}}
        <div class="px-5 py-4 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4 flex-wrap text-xs text-slate-600">
                <div>
                    Menampilkan <span class="font-bold text-slate-900">{{ $services->firstItem() ?? 0 }}</span> &ndash; <span class="font-bold text-slate-900">{{ $services->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-900">{{ $services->total() }}</span> layanan
                </div>
                <div class="flex items-center gap-1.5 border-l border-slate-200 pl-4">
                    <span class="text-slate-600">Baris:</span>
                    <form method="GET" action="{{ $routeIndex }}" class="inline">
                        @if(!empty($category) && $category !== 'all')
                            <input type="hidden" name="category" value="{{ $category }}">
                        @endif
                        @if(!empty($search))
                            <input type="hidden" name="search" value="{{ $search }}">
                        @endif
                        <label for="perPageSelect" class="sr-only">Jumlah baris</label>
                        <select id="perPageSelect" name="per_page" onchange="this.form.submit()" class="text-xs bg-white border border-slate-200 rounded-lg px-2 py-1 text-slate-700 font-semibold focus:outline-none focus:border-orange-500 cursor-pointer">
                            @foreach([5, 10, 15, 25, 50] as $size)
                                <option value="{{ $size }}" {{ ($perPage ?? 15) == $size ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            @if($services->hasPages())
                <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center gap-1">
                    @if($services->onFirstPage())
                        <span class="px-3 py-1.5 text-xs text-slate-400 bg-white border border-slate-200 rounded-xl cursor-not-allowed inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            <span>Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $services->previousPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 transition-colors inline-flex items-center gap-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            <span>Sebelumnya</span>
                        </a>
                    @endif

                    <div class="hidden sm:flex items-center gap-1">
                        @php
                            $start = max(1, $services->currentPage() - 2);
                            $end   = min($services->lastPage(), $services->currentPage() + 2);
                        @endphp
                        @for ($page = $start; $page <= $end; $page++)
                            @if ($page == $services->currentPage())
                                <span class="w-8 h-8 flex items-center justify-center text-xs font-bold text-white bg-orange-500 rounded-xl shadow-sm">{{ $page }}</span>
                            @else
                                <a href="{{ $services->url($page) }}" class="w-8 h-8 flex items-center justify-center text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 transition-colors cursor-pointer">{{ $page }}</a>
                            @endif
                        @endfor
                    </div>

                    @if($services->hasMorePages())
                        <a href="{{ $services->nextPageUrl() }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 transition-colors inline-flex items-center gap-1 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <span class="px-3 py-1.5 text-xs text-slate-400 bg-white border border-slate-200 rounded-xl cursor-not-allowed inline-flex items-center gap-1">
                            <span>Berikutnya</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    </div>

    {{-- MODAL TAMBAH LAYANAN --}}
    <template x-teleport="body">
        <div x-show="addModalOpen"
             x-cloak
             style="display: none; z-index: 10005;"
             class="fixed inset-0 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
             @keydown.escape.window="addModalOpen = false">
            <div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col my-auto"
                 style="max-height: 85vh;"
                 @click.away="addModalOpen = false">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0" style="flex-shrink: 0;">
                    <h3 class="font-bold text-sm font-heading flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Tambah Layanan Legalitas Baru
                    </h3>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-white transition-colors cursor-pointer" aria-label="Tutup modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST"
                      action="{{ $routeStore }}"
                      @submit="if (addCategory === 'bundling' && (!addServicePriceId || !addNotarisFee || addNotarisFee <= 0)) { $event.preventDefault(); alert('Untuk paket Bundling, wajib mengisi Biaya Jasa Murni Notaris dan memilih Layanan Master Price Space/VO.'); }"
                      class="flex-1 min-h-0 flex flex-col overflow-hidden"
                      style="min-height: 0; display: flex; flex-direction: column;">
                    @csrf
                    <div class="p-6 space-y-4 flex-1 overflow-y-auto" style="overflow-y: auto; flex: 1 1 0%;">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="addServiceCode" class="block text-xs font-bold text-slate-700 mb-1">Kode Layanan *</label>
                                <input id="addServiceCode" type="text" name="code" required placeholder="contoh: pendirian_pt_badan" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono text-slate-900">
                            </div>
                            <div>
                                <label for="addServiceCategory" class="block text-xs font-bold text-slate-700 mb-1">Kategori *</label>
                                <select id="addServiceCategory" name="category" x-model="addCategory" @change="calculateAddTotal()" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900 cursor-pointer">
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="addServiceName" class="block text-xs font-bold text-slate-700 mb-1">Nama Layanan *</label>
                            <input id="addServiceName" type="text" name="name" required placeholder="contoh: Pendirian PT Badan (Modal Dasar < Rp 1 Miliar)" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                        </div>

                        <div>
                            <label for="addServiceDesc" class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
                            <textarea id="addServiceDesc" name="description" rows="2" placeholder="Penjelasan singkat layanan..." class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:outline-none focus:border-orange-500 text-slate-900"></textarea>
                        </div>

                        {{-- KOMPOSISI BUNDLING (KHUSUS KATEGORI BUNDLING) --}}
                        <div x-show="addCategory === 'bundling'" x-cloak class="p-4 rounded-2xl bg-orange-50 border border-orange-200 space-y-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-900">Komposisi Paket Bundling VO + Legalitas</span>
                                <span class="text-xs font-semibold text-orange-700 bg-white border border-orange-200 px-2.5 py-0.5 rounded-full">Jasa Notaris + Master Price</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="addNotarisFee" class="block text-xs font-bold text-slate-700 mb-1">Biaya Jasa Murni Notaris (Rp) *</label>
                                    <input id="addNotarisFee" type="number" name="notaris_fee" x-model.number="addNotarisFee" @input="calculateAddTotal()" min="0" step="1000" placeholder="3800000" class="w-full text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono font-bold text-slate-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Ambil dari Master Price Space/VO *</label>
                                    <div class="relative" @click.away="addDropdownOpen = false">
                                        <input type="hidden" name="service_price_id" :value="addServicePriceId">
                                        <button type="button" @click="addDropdownOpen = !addDropdownOpen" class="w-full flex items-center justify-between text-left text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-orange-500 cursor-pointer">
                                            <span class="truncate text-slate-800" x-text="(addServicePriceId && getMasterPrice(addServicePriceId)) ? getMasterPrice(addServicePriceId).label : '-- Pilih Layanan Space / VO --'"></span>
                                            <svg class="w-4 h-4 text-slate-400 shrink-0 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <div x-show="addDropdownOpen" x-cloak class="absolute z-50 left-0 right-0 mt-1.5 bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden max-h-60 flex flex-col">
                                            <div class="p-2 border-b border-slate-100 bg-slate-50">
                                                <input type="text" x-model="addSearchMaster" placeholder="Filter lokasi / tipe ruang..." class="w-full text-xs rounded-lg border border-slate-200 bg-white py-1.5 px-2.5 focus:outline-none focus:border-orange-500" @click.stop>
                                            </div>
                                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100">
                                                <template x-for="mp in filteredMasterPrices(addSearchMaster)" :key="mp.id">
                                                    <button type="button" @click="addServicePriceId = mp.id; calculateAddTotal(); addDropdownOpen = false;" class="w-full text-left p-2.5 hover:bg-orange-50 transition-colors flex items-center justify-between gap-2 cursor-pointer">
                                                        <span class="text-xs text-slate-800 truncate" x-text="mp.label"></span>
                                                        <span class="font-mono text-xs font-bold text-emerald-700 shrink-0" x-text="mp.formatted_price"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white rounded-xl p-3 border border-orange-200 flex justify-between items-center text-xs font-bold">
                                <span class="text-slate-900">Total Harga Katalog Bundling:</span>
                                <span class="font-mono text-orange-600 text-sm" x-text="'Rp ' + formatRupiah(addBasePrice)"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div x-show="addCategory !== 'bundling'">
                                <label for="addBasePrice" class="block text-xs font-bold text-slate-700 mb-1">Harga Layanan (Rp) *</label>
                                <input id="addBasePrice" type="number" name="base_price" x-model.number="addBasePrice" :required="addCategory !== 'bundling'" min="0" step="1000" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono font-bold text-slate-900">
                                <div class="text-xs text-slate-600 mt-1 font-mono" x-text="'Rp ' + formatRupiah(addBasePrice)"></div>
                            </div>
                            <template x-if="addCategory === 'bundling'">
                                <input type="hidden" name="base_price" :value="addBasePrice">
                            </template>

                            <div>
                                <label for="addOfficialFee" class="block text-xs font-bold text-slate-700 mb-1">Biaya Resmi / PNBP (Rp)</label>
                                <input id="addOfficialFee" type="number" name="official_fee" x-model.number="addOfficialFee" min="0" step="1000" placeholder="0" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono font-bold text-blue-800">
                                <div class="text-xs text-slate-600 mt-1 font-mono" x-text="addOfficialFee > 0 ? ('Rp ' + formatRupiah(addOfficialFee) + ' (non-komisi)') : 'Rp 0 (tanpa PNBP)'"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="addEstimatedDays" class="block text-xs font-bold text-slate-700 mb-1">Estimasi Hari *</label>
                                <input id="addEstimatedDays" type="number" name="estimated_days" required min="1" value="7" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                            </div>
                            <div>
                                <label for="addSortOrder" class="block text-xs font-bold text-slate-700 mb-1">Urutan</label>
                                <input id="addSortOrder" type="number" name="sort_order" min="0" value="0" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-700">Dokumen Persyaratan</label>
                                <span class="text-xs text-slate-500" x-text="addDocs.length + ' dokumen'"></span>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(doc, index) in addDocs" :key="index">
                                    <div class="flex items-center gap-2">
                                        <input type="text" name="required_docs[]" x-model="addDocs[index]" placeholder="Nama dokumen (contoh: KTP Pendiri, NPWP)..." class="flex-1 text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                                        <button type="button" @click="addDocs.splice(index, 1)" x-show="addDocs.length > 1" class="p-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors shrink-0 cursor-pointer" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </template>
                                <button type="button" @click="addDocs.push('')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-orange-50 hover:text-orange-600 text-slate-700 text-xs font-semibold transition-colors border border-slate-200 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    Tambah Dokumen
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-6 pt-3 border-t border-slate-200">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="text-xs font-semibold text-slate-800">Aktif di Katalog (/legalitas)</span>
                            </label>
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="hidden" name="show_in_manual_invoice" value="0">
                                <input type="checkbox" name="show_in_manual_invoice" value="1" checked class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-semibold text-indigo-800">Tampilkan di Bundling Invoice Manual</span>
                            </label>
                        </div>
                    </div>

                    <div class="shrink-0 bg-white border-t border-slate-200 px-6 py-4 flex items-center justify-end gap-3" style="flex-shrink: 0;">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors h-9 cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition-colors shadow-sm h-9 cursor-pointer">Simpan Layanan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL EDIT LAYANAN --}}
    <template x-teleport="body">
        <div x-show="editModalOpen"
             x-cloak
             style="display: none; z-index: 10005;"
             class="fixed inset-0 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
             @keydown.escape.window="editModalOpen = false">
            <div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col my-auto"
                 style="max-height: 85vh;"
                 @click.away="editModalOpen = false">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0" style="flex-shrink: 0;">
                    <h3 class="font-bold text-sm font-heading flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit Tarif & Detail Layanan
                    </h3>
                    <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white transition-colors cursor-pointer" aria-label="Tutup modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST"
                      :action="'{{ $routeUpdate }}/' + selectedService.id"
                      @submit="if (selectedService.category === 'bundling' && (!editServicePriceId || !editNotarisFee || editNotarisFee <= 0)) { $event.preventDefault(); alert('Untuk paket Bundling, wajib mengisi Biaya Jasa Murni Notaris dan memilih Layanan Master Price Space/VO.'); }"
                      class="flex-1 min-h-0 flex flex-col overflow-hidden"
                      style="min-height: 0; display: flex; flex-direction: column;">
                    @csrf
                    @method('PUT')
                    <div class="p-6 space-y-4 flex-1 overflow-y-auto" style="overflow-y: auto; flex: 1 1 0%;">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="editServiceCode" class="block text-xs font-bold text-slate-700 mb-1">Kode Layanan *</label>
                                <input id="editServiceCode" type="text" name="code" x-model="selectedService.code" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono text-slate-900">
                            </div>
                            <div>
                                <label for="editServiceCategory" class="block text-xs font-bold text-slate-700 mb-1">Kategori *</label>
                                <select id="editServiceCategory" name="category" x-model="selectedService.category" @change="calculateEditTotal()" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900 cursor-pointer">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="editServiceName" class="block text-xs font-bold text-slate-700 mb-1">Nama Layanan *</label>
                            <input id="editServiceName" type="text" name="name" x-model="selectedService.name" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                        </div>

                        <div>
                            <label for="editServiceDesc" class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
                            <textarea id="editServiceDesc" name="description" x-model="selectedService.description" rows="2" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:outline-none focus:border-orange-500 text-slate-900"></textarea>
                        </div>

                        <div x-show="selectedService.category === 'bundling'" x-cloak class="p-4 rounded-2xl bg-orange-50 border border-orange-200 space-y-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-900">Komposisi Paket Bundling VO + Legalitas</span>
                                <span class="text-xs font-semibold text-orange-700 bg-white border border-orange-200 px-2.5 py-0.5 rounded-full">Jasa Notaris + Master Price</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="editNotarisFee" class="block text-xs font-bold text-slate-700 mb-1">Biaya Jasa Murni Notaris (Rp) *</label>
                                    <input id="editNotarisFee" type="number" name="notaris_fee" x-model.number="editNotarisFee" @input="calculateEditTotal()" min="0" step="1000" class="w-full text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono font-bold text-slate-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Ambil dari Master Price Space/VO *</label>
                                    <div class="relative" @click.away="editDropdownOpen = false">
                                        <input type="hidden" name="service_price_id" :value="editServicePriceId">
                                        <button type="button" @click="editDropdownOpen = !editDropdownOpen" class="w-full flex items-center justify-between text-left text-xs rounded-xl border border-slate-200 bg-white py-2.5 px-3 focus:outline-none focus:border-orange-500 cursor-pointer">
                                            <span class="truncate text-slate-800" x-text="(editServicePriceId && getMasterPrice(editServicePriceId)) ? getMasterPrice(editServicePriceId).label : '-- Pilih Layanan Space / VO --'"></span>
                                            <svg class="w-4 h-4 text-slate-400 shrink-0 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <div x-show="editDropdownOpen" x-cloak class="absolute z-50 left-0 right-0 mt-1.5 bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden max-h-60 flex flex-col">
                                            <div class="p-2 border-b border-slate-100 bg-slate-50">
                                                <input type="text" x-model="editSearchMaster" placeholder="Filter lokasi / tipe ruang..." class="w-full text-xs rounded-lg border border-slate-200 bg-white py-1.5 px-2.5 focus:outline-none focus:border-orange-500" @click.stop>
                                            </div>
                                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100">
                                                <template x-for="mp in filteredMasterPrices(editSearchMaster)" :key="mp.id">
                                                    <button type="button" @click="editServicePriceId = mp.id; calculateEditTotal(); editDropdownOpen = false;" class="w-full text-left p-2.5 hover:bg-orange-50 transition-colors flex items-center justify-between gap-2 cursor-pointer">
                                                        <span class="text-xs text-slate-800 truncate" x-text="mp.label"></span>
                                                        <span class="font-mono text-xs font-bold text-emerald-700 shrink-0" x-text="mp.formatted_price"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white rounded-xl p-3 border border-orange-200 flex justify-between items-center text-xs font-bold">
                                <span class="text-slate-900">Total Harga Katalog Bundling:</span>
                                <span class="font-mono text-orange-600 text-sm" x-text="'Rp ' + formatRupiah(selectedService.base_price)"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div x-show="selectedService.category !== 'bundling'">
                                <label for="editBasePrice" class="block text-xs font-bold text-slate-700 mb-1">Harga Layanan (Rp) *</label>
                                <input id="editBasePrice" type="number" name="base_price" x-model.number="selectedService.base_price" :required="selectedService.category !== 'bundling'" min="0" step="1000" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono font-bold text-slate-900">
                                <div class="text-xs text-slate-600 mt-1 font-mono" x-text="'Rp ' + formatRupiah(selectedService.base_price)"></div>
                            </div>
                            <template x-if="selectedService.category === 'bundling'">
                                <input type="hidden" name="base_price" :value="selectedService.base_price">
                            </template>

                            <div>
                                <label for="editOfficialFee" class="block text-xs font-bold text-slate-700 mb-1">Biaya Resmi / PNBP (Rp)</label>
                                <input id="editOfficialFee" type="number" name="official_fee" x-model.number="selectedService.official_fee" min="0" step="1000" placeholder="0" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 font-mono font-bold text-blue-800">
                                <div class="text-xs text-slate-600 mt-1 font-mono" x-text="(selectedService.official_fee > 0) ? ('Rp ' + formatRupiah(selectedService.official_fee) + ' (non-komisi)') : 'Rp 0 (tanpa PNBP)'"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="editEstimatedDays" class="block text-xs font-bold text-slate-700 mb-1">Estimasi Hari *</label>
                                <input id="editEstimatedDays" type="number" name="estimated_days" x-model="selectedService.estimated_days" required min="1" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                            </div>
                            <div>
                                <label for="editSortOrder" class="block text-xs font-bold text-slate-700 mb-1">Urutan</label>
                                <input id="editSortOrder" type="number" name="sort_order" x-model="selectedService.sort_order" min="0" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-700">Dokumen Persyaratan</label>
                                <span class="text-xs text-slate-500" x-text="editDocs.length + ' dokumen'"></span>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(doc, index) in editDocs" :key="index">
                                    <div class="flex items-center gap-2">
                                        <input type="text" name="required_docs[]" x-model="editDocs[index]" placeholder="Nama dokumen..." class="flex-1 text-xs rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 focus:outline-none focus:border-orange-500 text-slate-900">
                                        <button type="button" @click="editDocs.splice(index, 1)" x-show="editDocs.length > 1" class="p-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors shrink-0 cursor-pointer" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </template>
                                <button type="button" @click="editDocs.push('')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-orange-50 hover:text-orange-600 text-slate-700 text-xs font-semibold transition-colors border border-slate-200 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    Tambah Dokumen
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-6 pt-3 border-t border-slate-200">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" x-model="selectedService.is_active" class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="text-xs font-semibold text-slate-800">Aktif di Katalog (/legalitas)</span>
                            </label>
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="hidden" name="show_in_manual_invoice" value="0">
                                <input type="checkbox" name="show_in_manual_invoice" value="1" x-model="selectedService.show_in_manual_invoice" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-semibold text-indigo-800">Tampilkan di Bundling Invoice Manual</span>
                            </label>
                        </div>
                    </div>

                    <div class="shrink-0 bg-white border-t border-slate-200 px-6 py-4 flex items-center justify-end gap-3" style="flex-shrink: 0;">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors h-9 cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition-colors shadow-sm h-9 cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>

@push('scripts')
<script>
function notarisServiceManager() {
    return {
        addModalOpen: false,
        editModalOpen: false,
        selectedService: {},
        addDocs: [''],
        editDocs: [''],
        masterPrices: @json($masterPrices),
        servicesList: @json($services->items()),
        addCategory: '',
        addNotarisFee: 0,
        addServicePriceId: '',
        addBasePrice: 0,
        addOfficialFee: 0,
        addSearchMaster: '',
        addDropdownOpen: false,
        editNotarisFee: 0,
        editServicePriceId: '',
        editSearchMaster: '',
        editDropdownOpen: false,

        openEditModalById(id) {
            const item = this.servicesList.find(s => s.id == id);
            if (!item) return;
            const docs = Array.isArray(item.required_docs) && item.required_docs.length > 0 ? item.required_docs : [''];
            this.openEditModal(item, docs);
        },

        getMasterPrice(id) {
            if (!id) return null;
            return this.masterPrices.find(p => p.id == id) || null;
        },

        filteredMasterPrices(search) {
            if (!search) return this.masterPrices;
            const q = search.toLowerCase();
            return this.masterPrices.filter(p =>
                (p.label && p.label.toLowerCase().includes(q)) ||
                (p.room_type && p.room_type.toLowerCase().includes(q)) ||
                (p.location && p.location.toLowerCase().includes(q))
            );
        },

        calculateAddTotal() {
            if (this.addCategory === 'bundling') {
                const mp = this.getMasterPrice(this.addServicePriceId);
                this.addBasePrice = (Number(this.addNotarisFee) || 0) + (mp ? Number(mp.base_price) : 0);
            }
        },

        calculateEditTotal() {
            if (this.selectedService && this.selectedService.category === 'bundling') {
                const mp = this.getMasterPrice(this.editServicePriceId);
                this.selectedService.base_price = (Number(this.editNotarisFee) || 0) + (mp ? Number(mp.base_price) : 0);
            }
        },

        openAddModal() {
            this.addCategory = '';
            this.addNotarisFee = 0;
            this.addServicePriceId = '';
            this.addBasePrice = 0;
            this.addOfficialFee = 0;
            this.addDocs = [''];
            this.addSearchMaster = '';
            this.addDropdownOpen = false;
            this.addModalOpen = true;
        },

        openEditModal(item, docs) {
            this.selectedService = Object.assign({}, item, {
                is_active: Boolean(item.is_active),
                show_in_manual_invoice: Boolean(item.show_in_manual_invoice),
            });
            this.editDocs = docs && docs.length > 0 ? docs : [''];
            this.editServicePriceId = item.service_price_id || '';
            const basePrice = Number(item.base_price) || 0;
            this.selectedService.base_price = basePrice;
            this.selectedService.official_fee = Number(item.official_fee) || 0;

            if (item.notaris_fee !== null && item.notaris_fee !== undefined && item.notaris_fee !== '') {
                this.editNotarisFee = Number(item.notaris_fee);
            } else if (this.editServicePriceId) {
                const mp = this.getMasterPrice(this.editServicePriceId);
                this.editNotarisFee = Math.max(0, basePrice - (mp ? Number(mp.base_price) : 0));
            } else {
                this.editNotarisFee = basePrice;
            }

            this.editSearchMaster = '';
            this.editDropdownOpen = false;
            this.editModalOpen = true;
        },

        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID').format(num || 0);
        }
    };
}
</script>
@endpush
