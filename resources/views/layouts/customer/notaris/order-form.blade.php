@extends('layouts.app')

@push('styles')
{{-- Midtrans Snap Script --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
@endpush

@section('content')
<div class="flex min-h-screen bg-slate-50/70 text-slate-800" x-data="notarisOrderForm()">
    
    <!-- Sidebar Component -->
    @include('layouts.components.sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 ml-0 md:ml-60 lg:ml-64 xl:ml-64 py-4 px-3 sm:py-6 sm:px-5 md:px-6 mb-16 transition-all duration-300">
        
        <!-- Breadcrumb & Top Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                    <a href="{{ route('dashboard.home') }}" class="hover:text-orange-600 transition">Beranda</a>
                    <span>/</span>
                    <a href="{{ route('notaris.catalog') }}" class="hover:text-orange-600 transition">Layanan Legalitas</a>
                    <span>/</span>
                    <span class="text-orange-600 font-semibold">Formulir Pengajuan</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold font-heading text-slate-900">
                    Pengajuan: {{ $service->name }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Lengkapi data pemohon dan dokumen pendukung untuk diproses oleh kantor notaris rekanan resmi.
                </p>
            </div>
            
            <a href="{{ route('notaris.catalog') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-xs font-semibold rounded-xl text-slate-700 hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 shadow-sm transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Katalog</span>
            </a>
        </div>

        <div class="w-full space-y-6">

            {{-- SERVICE SUMMARY CARD (Urban Orange Gradient) --}}
            <div class="bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white p-6 sm:p-8 rounded-3xl shadow-xl shadow-orange-500/10 flex flex-col md:flex-row md:items-center justify-between gap-6 relative overflow-hidden">
                <div class="space-y-2 relative z-10">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/20 text-white border border-white/30 backdrop-blur-sm">
                        {{ ucfirst(str_replace('_', ' ', $service->category)) }}
                    </span>
                    <h2 class="text-lg sm:text-xl font-bold font-heading text-white">{{ $service->name }}</h2>
                    <p class="text-xs text-orange-50 max-w-lg leading-relaxed">{{ $service->description }}</p>
                    @if($service->estimated_days)
                        <p class="text-xs text-amber-100 flex items-center gap-1 font-semibold pt-1">
                            <svg class="w-4 h-4 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Estimasi Durasi: {{ $service->estimated_days }} Hari Kerja
                        </p>
                    @endif
                </div>

                <div class="p-4 rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 text-right shrink-0 relative z-10">
                    <p class="text-[11px] text-amber-100 uppercase font-semibold">Total Biaya Layanan</p>
                    <p class="text-xl sm:text-2xl font-mono font-bold text-white mt-0.5">
                        Rp {{ number_format($service->base_price, 0, ',', '.') }}
                    </p>
                    @if(($service->official_fee ?? 0) > 0)
                        <p class="text-[10px] text-amber-100 mt-1 font-medium flex items-center justify-end gap-1">
                            <span>🏛️ Termasuk PNBP/Resmi:</span>
                            <span class="font-mono font-bold">Rp {{ number_format($service->official_fee, 0, ',', '.') }}</span>
                        </p>
                    @endif
                </div>

                <div class="absolute -right-8 -bottom-8 w-48 h-48 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
            </div>

            {{-- FORMULIR PEMESANAN --}}
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm">
                <form @submit.prevent="submitOrder" id="notarisOrderFormElement" novalidate class="space-y-6">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">

                    <div class="space-y-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-orange-600 font-heading flex items-center gap-2">
                            <span>01.</span> Informasi Pemohon & Identitas Usaha
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Pemohon (Sesuai KTP): <span class="text-rose-500">*</span></label>
                                <input type="text" 
                                       name="name" 
                                       x-model="formData.name"
                                       @input="clearError('name')"
                                       placeholder="Nama lengkap penanggung jawab sesuai KTP" 
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.name ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.name">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.name"></span>
                                    </p>
                                </template>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-bold text-slate-700">Email Kontak: <span class="text-rose-500">*</span></label>
                                    <span class="text-[10px] text-slate-400 font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        Terkunci (Akun)
                                    </span>
                                </div>
                                <div class="relative">
                                    <input type="email" 
                                           name="email" 
                                           value="{{ $user->email }}" 
                                           readonly 
                                           tabindex="-1" 
                                           class="w-full block pl-4 pr-10 py-2.5 border border-slate-200 rounded-xl bg-slate-100/90 text-slate-500 text-xs sm:text-sm font-medium cursor-not-allowed select-none focus:outline-none focus:ring-0 focus:border-slate-200">
                                    <div class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Perusahaan / Merek Usaha yang Diajukan: <span class="text-rose-500">*</span></label>
                                <input type="text" 
                                       name="company_name" 
                                       x-model="formData.company_name"
                                       @input="clearError('company_name')"
                                       placeholder="Contoh: PT Nusantara Kreatif Sejahtera" 
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.company_name ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.company_name">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.company_name"></span>
                                    </p>
                                </template>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Lokasi Cabang Urban Office (Opsional / Jika Terafiliasi):</label>
                                
                                {{-- SHADCN UI CUSTOM SELECT COMPONENT --}}
                                <div class="relative" @click.outside="locationSelectOpen = false" @keydown.escape.window="locationSelectOpen = false">
                                    <input type="hidden" name="location_id" :value="locationId">

                                    {{-- SelectTrigger --}}
                                    <button type="button" 
                                            @click="locationSelectOpen = !locationSelectOpen" 
                                            class="flex h-10 w-full items-center justify-between rounded-xl border-2 border-slate-200 bg-white px-4 py-2 text-xs sm:text-sm font-medium text-slate-800 shadow-2xs transition-all hover:border-slate-300 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 text-left">
                                        <div class="flex items-center gap-2 truncate pr-2">
                                            <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span class="truncate" x-text="locationLabel"></span>
                                        </div>
                                        <svg class="h-4 w-4 shrink-0 text-slate-400 opacity-60 transition-transform duration-200" 
                                             :class="locationSelectOpen ? 'rotate-180 opacity-100 text-orange-600' : ''" 
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/>
                                        </svg>
                                    </button>

                                    {{-- SelectContent (Shadcn Popover) --}}
                                    <div x-show="locationSelectOpen" 
                                         x-cloak
                                         x-transition:enter="transition ease-out duration-100" 
                                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1" 
                                         x-transition:enter-end="opacity-100 scale-100 translate-y-0" 
                                         x-transition:leave="transition ease-in duration-75" 
                                         x-transition:leave-start="opacity-100 scale-100 translate-y-0" 
                                         x-transition:leave-end="opacity-0 scale-95 -translate-y-1" 
                                         class="absolute left-0 right-0 top-full z-50 mt-1.5 max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 text-slate-900 shadow-xl ring-1 ring-black/5 focus:outline-none"
                                         style="display: none;">
                                        
                                        <div class="px-2.5 py-1.5 text-[11px] font-semibold text-slate-400">Pilih Cabang Urban Office</div>

                                        {{-- Option: Non-VO --}}
                                        <div @click="selectLocation('', '-- Layanan Mandiri (Non-VO) --')"
                                             class="relative flex w-full cursor-pointer select-none items-center rounded-lg py-2 pl-8 pr-3 text-xs sm:text-sm outline-none transition-colors hover:bg-slate-100 hover:text-slate-900"
                                             :class="locationId === '' ? 'bg-orange-50/80 font-semibold text-orange-700' : 'text-slate-700'">
                                            <span class="absolute left-2.5 flex h-3.5 w-3.5 items-center justify-center text-orange-600" x-show="locationId === ''">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4 12 5 5L20 7"/></svg>
                                            </span>
                                            <span class="truncate">-- Layanan Mandiri (Non-VO) --</span>
                                        </div>

                                        {{-- Options: Locations --}}
                                        @foreach($locations as $loc)
                                            <div @click="selectLocation('{{ $loc->id }}', '{{ addslashes($loc->name) }}')"
                                                 class="relative flex w-full cursor-pointer select-none items-center rounded-lg py-2 pl-8 pr-3 text-xs sm:text-sm outline-none transition-colors hover:bg-slate-100 hover:text-slate-900"
                                                 :class="locationId == '{{ $loc->id }}' ? 'bg-orange-50/80 font-semibold text-orange-700' : 'text-slate-700'">
                                                <span class="absolute left-2.5 flex h-3.5 w-3.5 items-center justify-center text-orange-600" x-show="locationId == '{{ $loc->id }}'">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4 12 5 5L20 7"/></svg>
                                                </span>
                                                <span class="truncate">{{ $loc->name }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Kode Referral Notaris / Mitra (Opsional):</label>
                            <input type="text" name="referral_code" placeholder="Contoh: NOT-ABC123" class="w-full block px-4 py-2.5 border-2 border-slate-200 rounded-xl bg-white text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-mono uppercase focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none transition-all hover:border-slate-300 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Tambahan / KBLI / Rincian Kebutuhan:</label>
                            <textarea name="notes" rows="3" placeholder="Tuliskan bidang usaha, maksud pendirian, atau nama alternatif jika ditolak AHU..." class="w-full block px-4 py-2.5 border-2 border-slate-200 rounded-xl bg-white text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none transition-all hover:border-slate-300 shadow-2xs"></textarea>
                        </div>
                    </div>

                    {{-- DOKUMEN PERSYARATAN TERPERINCI (ITEMIZED UPLOAD SLOTS) --}}
                    <div class="pt-4 border-t border-slate-100 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-orange-600 font-heading flex items-center gap-2">
                                <span>02.</span> Unggah Berkas Dokumen Persyaratan
                            </h3>
                            <span class="text-[11px] text-slate-400">Setiap berkas wajib diunggah pada slot masing-masing (Maks 10MB per file)</span>
                        </div>

                        @if(!empty($service->required_docs) && count($service->required_docs) > 0)
                            <div class="space-y-3">
                                @foreach($service->required_docs as $index => $reqDoc)
                                    <div class="p-4 rounded-2xl border-2 transition-all shadow-2xs"
                                         :class="errors['doc_{{ $index }}'] ? 'border-rose-400 bg-rose-50/20' : (uploadedDocs['{{ $reqDoc }}'] ? 'border-emerald-300 bg-emerald-50/10' : 'border-slate-200 bg-white hover:border-orange-300')">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div class="flex items-start sm:items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border font-bold text-xs"
                                                     :class="errors['doc_{{ $index }}'] ? 'bg-rose-50 text-rose-600 border-rose-200' : (uploadedDocs['{{ $reqDoc }}'] ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-orange-50 text-orange-600 border-orange-200')">
                                                    {{ $index + 1 }}
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h4 class="text-xs sm:text-sm font-bold text-slate-900">{{ $reqDoc }}</h4>
                                                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold"
                                                              :class="errors['doc_{{ $index }}'] ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200'">Wajib</span>
                                                    </div>
                                                    <p class="text-[11px] text-slate-400 mt-0.5" x-show="!uploadedDocs['{{ $reqDoc }}']">Format: PDF, JPG, PNG, atau DOCX (Maks 10MB)</p>
                                                    <p class="text-[11px] text-emerald-600 font-semibold mt-0.5 flex items-center gap-1.5" x-show="uploadedDocs['{{ $reqDoc }}']" x-cloak>
                                                        <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                        </svg>
                                                        <span class="truncate font-mono" x-text="uploadedDocs['{{ $reqDoc }}'] ? uploadedDocs['{{ $reqDoc }}'].name : ''"></span>
                                                        <span class="text-slate-400 font-normal" x-text="uploadedDocs['{{ $reqDoc }}'] ? '(' + uploadedDocs['{{ $reqDoc }}'].size + ')' : ''"></span>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="shrink-0">
                                                <label class="cursor-pointer inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-bold border transition-all active:scale-95"
                                                       :class="uploadedDocs['{{ $reqDoc }}'] ? 'bg-emerald-50 text-emerald-700 border-emerald-300 hover:bg-emerald-100' : (errors['doc_{{ $index }}'] ? 'bg-rose-50 text-rose-600 border-rose-300 hover:bg-rose-100' : 'bg-orange-50 hover:bg-orange-100 text-orange-600 border-orange-200')">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                                    </svg>
                                                    <span x-text="uploadedDocs['{{ $reqDoc }}'] ? 'Ganti Berkas' : 'Pilih Berkas'"></span>
                                                    <input type="file" 
                                                           name="documents[{{ $reqDoc }}]" 
                                                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                                           class="hidden"
                                                           @change="handleDocUpload($event, '{{ $reqDoc }}', '{{ $index }}')">
                                                </label>
                                            </div>
                                        </div>

                                        {{-- Inline Error Message Merah di Bawah Slot Dokumen --}}
                                        <template x-if="errors['doc_{{ $index }}']">
                                            <p class="mt-2 text-[11px] font-medium text-rose-500 flex items-center gap-1 pl-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="errors['doc_{{ $index }}']"></span>
                                            </p>
                                        </template>
                                    </div>
                                @endforeach

                                {{-- Dokumen Pendukung Tambahan (Opsional) --}}
                                <div class="p-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/60 hover:border-slate-300 transition-all shadow-2xs"
                                     x-data="{ additionalCount: 0 }">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 border border-slate-200 font-bold text-xs">
                                                +
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <h4 class="text-xs sm:text-sm font-bold text-slate-700">Dokumen Pendukung Tambahan (Opsional)</h4>
                                                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-600 border border-slate-200">Opsional</span>
                                                </div>
                                                <p class="text-[11px] text-slate-400 mt-0.5" x-show="additionalCount === 0">Berkas pendukung tambahan jika ada (ZIP, PDF, scan pendukung lainnya)</p>
                                                <p class="text-[11px] text-emerald-600 font-semibold mt-0.5 flex items-center gap-1.5" x-show="additionalCount > 0" x-cloak>
                                                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    <span x-text="additionalCount + ' berkas tambahan terpilih'"></span>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="shrink-0">
                                            <label class="cursor-pointer inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 hover:border-slate-300 transition-all active:scale-95 shadow-2xs">
                                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                                </svg>
                                                <span>Pilih Berkas Tambahan</span>
                                                <input type="file" 
                                                       name="additional_documents[]" 
                                                       multiple 
                                                       accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.zip" 
                                                       class="hidden"
                                                       @change="additionalCount = $event.target.files.length">
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="p-6 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50 text-center text-xs text-slate-500">
                                Layanan ini tidak memerlukan dokumen prasyarat khusus di awal. Anda dapat langsung melanjutkan ke pembayaran.
                            </div>
                        @endif
                    </div>

                    {{-- PROMO / VOUCHER CODE SECTION --}}
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-orange-600 font-heading flex items-center gap-2">
                            <span>03.</span> Kode Promo / Voucher (Opsional)
                        </h3>

                        {{-- Promo Input --}}
                        <div x-show="!promoApplied" class="flex gap-2">
                            <div class="relative flex-1">
                                <input type="text"
                                       x-model="promoCode"
                                       @keydown.enter.prevent="applyPromo()"
                                       placeholder="Masukkan kode promo atau voucher"
                                       class="w-full block px-4 py-3 border-2 border-slate-200 rounded-xl bg-white text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-mono uppercase focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none transition-all hover:border-slate-300 shadow-sm"
                                       :class="promoError ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200' : ''"
                                       :disabled="promoLoading">
                                <div x-show="promoLoading" class="absolute right-3.5 top-1/2 -translate-y-1/2">
                                    <svg class="animate-spin h-4 w-4 text-orange-500" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                            </div>
                            <button type="button"
                                    @click="applyPromo()"
                                    :disabled="promoLoading || !promoCode.trim()"
                                    class="h-10 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white font-bold text-xs transition shadow-sm active:scale-95 shrink-0 inline-flex items-center justify-center">
                                Terapkan
                            </button>
                        </div>

                        {{-- Promo Error --}}
                        <p x-show="promoError" x-cloak class="text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span x-text="promoError"></span>
                        </p>

                        {{-- Promo Applied Badge --}}
                        <div x-show="promoApplied" x-cloak class="p-4 rounded-2xl bg-emerald-50 border-2 border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-emerald-800" x-text="'Kode: ' + promoCode"></p>
                                    <p class="text-[11px] text-emerald-600 font-medium" x-text="promoDiscountLabel + ' · ' + promoSponsorLabel"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="text-right">
                                    <p class="text-[10px] text-emerald-600 font-semibold uppercase">Hemat</p>
                                    <p class="text-sm font-bold text-emerald-700" x-text="'Rp ' + promoDiscountAmount.toLocaleString('id-ID')"></p>
                                </div>
                                <button type="button"
                                        @click="removePromo()"
                                        class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-500 hover:text-rose-600 flex items-center justify-center transition shrink-0" title="Hapus promo">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Price Summary (shown when promo applied) --}}
                        <div x-show="promoApplied" x-cloak class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>Biaya Layanan</span>
                                <span class="font-medium">Rp {{ number_format($service->base_price, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-emerald-600 font-semibold">
                                <span x-text="promoDiscountLabel"></span>
                                <span x-text="'- Rp ' + promoDiscountAmount.toLocaleString('id-ID')"></span>
                            </div>
                            <div class="border-t border-slate-200 pt-2 flex justify-between text-sm font-bold text-slate-900">
                                <span>Total Bayar</span>
                                <span x-text="'Rp ' + promoFinalPrice.toLocaleString('id-ID')"></span>
                            </div>
                        </div>

                        {{-- Hidden fields for checkout submission --}}
                        <input type="hidden" name="promo_code" :value="promoApplied ? promoCode : ''">
                        <input type="hidden" name="promo_id"   :value="promoApplied ? promoId : ''">
                    </div>

                    {{-- SUBMIT BUTTON (Proporsional, Tidak Gendut & Tidak Kurus) --}}
                    <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="text-xs text-slate-400 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <span>Pembayaran diproses dengan enkripsi Midtrans Snap resmi.</span>
                        </div>

                        <button type="submit"
                                :disabled="loading"
                                class="h-10 px-5 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white hover:text-white font-bold text-xs sm:text-sm transition shadow-md shadow-orange-500/20 hover:shadow-lg active:scale-95 inline-flex items-center justify-center gap-2">
                            <svg x-show="loading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="loading">Memproses Pesanan...</span>
                            <span x-show="!loading && !promoApplied" x-cloak>Lanjut ke Pembayaran Midtrans (Rp {{ number_format($service->base_price, 0, ',', '.') }})</span>
                            <span x-show="!loading && promoApplied" x-cloak x-text="'Lanjut ke Pembayaran (Rp ' + promoFinalPrice.toLocaleString('id-ID') + ')'"></span>
                        </button>
                    </div>

                </form>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    function notarisOrderForm() {
        return {
            loading: false,
            locationSelectOpen: false,
            locationId: '',
            locationLabel: '-- Layanan Mandiri (Non-VO) --',

            // Form data & Validation state
            formData: {
                name: '{{ addslashes(old('name', $user->name)) }}',
                company_name: '{{ addslashes(old('company_name', '')) }}'
            },
            errors: {},
            uploadedDocs: {},
            requiredDocs: @json($service->required_docs ?? []),

            // Promo state
            promoCode: '',
            promoLoading: false,
            promoApplied: false,
            promoError: '',
            promoId: '',
            promoDiscountAmount: 0,
            promoDiscountLabel: '',
            promoSponsorLabel: '',
            promoFinalPrice: {{ $service->base_price }},

            clearError(field) {
                if (this.errors[field]) {
                    delete this.errors[field];
                }
            },

            handleDocUpload(event, docName, index) {
                if (event.target.files.length > 0) {
                    const file = event.target.files[0];
                    this.uploadedDocs[docName] = {
                        name: file.name,
                        size: (file.size / (1024 * 1024)).toFixed(2) + ' MB'
                    };
                    this.clearError('doc_' + index);
                } else {
                    delete this.uploadedDocs[docName];
                }
            },

            selectLocation(id, name) {
                this.locationId = id;
                this.locationLabel = name;
                this.locationSelectOpen = false;
            },

            validateForm() {
                this.errors = {};
                let isValid = true;
                let firstErrorElement = null;

                if (!this.formData.name || !this.formData.name.trim()) {
                    this.errors.name = 'Nama lengkap pemohon wajib diisi sesuai KTP.';
                    isValid = false;
                    if (!firstErrorElement) firstErrorElement = 'name';
                }

                if (!this.formData.company_name || !this.formData.company_name.trim()) {
                    this.errors.company_name = 'Nama perusahaan atau merek usaha yang diajukan wajib diisi.';
                    isValid = false;
                    if (!firstErrorElement) firstErrorElement = 'company_name';
                }

                // Validasi setiap slot dokumen persyaratan yang bertanda 'Wajib'
                if (this.requiredDocs && this.requiredDocs.length > 0) {
                    this.requiredDocs.forEach((docName, index) => {
                        if (!this.uploadedDocs[docName]) {
                            this.errors['doc_' + index] = 'Dokumen ' + docName + ' wajib diunggah.';
                            isValid = false;
                        }
                    });
                }

                if (!isValid) {
                    if (window.showToast) {
                        window.showToast('Mohon lengkapi seluruh formulir dan dokumen persyaratan wajib sebelum melanjutkan.', 'error');
                    }
                    if (firstErrorElement) {
                        const el = document.querySelector(`[name="${firstErrorElement}"]`);
                        if (el) el.focus();
                    }
                    return false;
                }

                return true;
            },

            applyPromo() {
                if (!this.promoCode.trim()) return;
                this.promoLoading = true;
                this.promoError   = '';

                fetch('{{ route("notaris.validate_promo") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        promo_code:  this.promoCode.trim().toUpperCase(),
                        service_id:  {{ $service->id }},
                        location_id: this.locationId,
                    }),
                })
                .then(res => res.json())
                .then(data => {
                    this.promoLoading = false;
                    if (data.valid) {
                        this.promoApplied        = true;
                        this.promoId             = data.promo_id;
                        this.promoCode           = data.promo_code;
                        this.promoDiscountAmount = data.discount_amount;
                        this.promoDiscountLabel  = data.discount_label;
                        this.promoSponsorLabel   = data.sponsor_label;
                        this.promoFinalPrice     = data.final_price;

                        if (window.showToast) {
                            window.showToast('Kode promo ' + this.promoCode + ' berhasil digunakan!', 'success');
                        }
                    } else {
                        this.promoError = data.message || 'Kode promo tidak valid.';
                        if (window.showToast) {
                            window.showToast(this.promoError, 'error');
                        }
                    }
                })
                .catch(() => {
                    this.promoLoading = false;
                    this.promoError   = 'Gagal menghubungi server. Silakan coba lagi.';
                    if (window.showToast) {
                        window.showToast(this.promoError, 'error');
                    }
                });
            },

            removePromo() {
                this.promoApplied        = false;
                this.promoCode           = '';
                this.promoId             = '';
                this.promoDiscountAmount = 0;
                this.promoDiscountLabel  = '';
                this.promoSponsorLabel   = '';
                this.promoFinalPrice     = {{ $service->base_price }};
                this.promoError          = '';

                if (window.showToast) {
                    window.showToast('Kode promo telah dibatalkan.', 'info');
                }
            },

            submitOrder() {
                if (!this.validateForm()) {
                    return;
                }

                this.loading = true;

                const form = document.getElementById('notarisOrderFormElement');
                const formData = new FormData(form);

                fetch('{{ route("notaris.checkout") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    this.loading = false;
                    if (data.success && data.snap_token) {
                        if (typeof window.snap === 'undefined' || data.snap_token.startsWith('SIMULATED_')) {
                            // Simulasi otomatis jika Midtrans Server Key belum diisi di .env lokal
                            window.location.href = '{{ route("notaris.customer.my_services") }}?payment=success&order_id=' + data.order_number;
                            return;
                        }

                        // Open Midtrans Snap Payment Window
                        var checkOrderId = data.midtrans_order_id || data.order_number;
                        window.snap.pay(data.snap_token, {
                            onSuccess: function(result) {
                                window.location.href = '{{ route("notaris.customer.my_services") }}?payment=success&order_id=' + encodeURIComponent(checkOrderId);
                            },
                            onPending: function(result) {
                                window.location.href = '{{ route("notaris.customer.my_services") }}?payment=pending&order_id=' + encodeURIComponent(checkOrderId);
                            },
                            onError: function(result) {
                                if (window.showToast) {
                                    window.showToast('Pembayaran belum berhasil: ' + (result.status_message || 'Silakan coba lagi.'), 'error');
                                }
                            },
                            onClose: function() {
                                window.location.href = '{{ route("notaris.customer.my_services") }}?order_id=' + encodeURIComponent(checkOrderId);
                            }
                        });
                    } else {
                        const errMsg = data.message || 'Terjadi kendala saat memproses permohonan.';
                        if (window.showToast) {
                            window.showToast(errMsg, 'error');
                        }
                    }
                })
                .catch(err => {
                    this.loading = false;
                    console.error(err);
                    if (window.showToast) {
                        window.showToast('Terjadi kesalahan jaringan atau server. Silakan coba kembali.', 'error');
                    }
                });
            }
        }
    }
</script>
@endpush
