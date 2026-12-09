@extends('layouts.app')

@section('title', 'Pendaftaran Rekanan Notaris & Konsultan Legalitas')

@section('content')
<div class="flex min-h-screen bg-slate-50/70 text-slate-800" x-data="notarisRegistrationWizard()">
    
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
                    <a href="{{ route('notaris.catalog') }}" class="hover:text-orange-600 transition">Legalitas</a>
                    <span>/</span>
                    <span class="text-orange-600 font-semibold">Pengajuan Notaris Rekanan</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold font-heading text-slate-900">
                    Kemitraan Notaris & PPAT Rekanan
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Bergabung dalam ekosistem legalitas bisnis terpadu Urban Office di seluruh Indonesia.
                </p>
            </div>
            
            <a href="{{ route('notaris.catalog') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-xs font-semibold rounded-xl text-slate-700 hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Katalog</span>
            </a>
        </div>



        {{-- ========================================================== --}}
        {{-- STATE 1: SUDAH APPROVED (AKTIF)                           --}}
        {{-- ========================================================== --}}
        @if($profile && $profile->status === 'approved')
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm w-full text-center space-y-6">
                <div class="w-16 h-16 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center mx-auto shadow-2xs">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="space-y-1.5">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Status Kemitraan: Aktif & Terverifikasi
                    </span>
                    <h2 class="text-2xl font-extrabold text-slate-900 font-heading">Selamat Datang di Jaringan Notaris Rekanan</h2>
                    <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto">
                        Akun Anda atas nama <strong class="text-slate-800">{{ $profile->nama_lengkap }}</strong> telah terverifikasi resmi oleh Superadmin Urban Office.
                    </p>
                </div>

                <div class="bg-slate-50/80 p-4 rounded-2xl max-w-md mx-auto text-left text-xs space-y-2.5 border border-slate-200/80 font-mono">
                    <div class="flex justify-between">
                        <span class="text-slate-500">No. SK Kemenkumham:</span>
                        <span class="font-bold text-slate-800">{{ $profile->nomor_sk }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Wilayah Jabatan:</span>
                        <span class="font-bold text-slate-800">{{ $profile->wilayah_kerja }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Bagi Hasil Komisi:</span>
                        <span class="font-bold text-orange-600">{{ $profile->fee_share }}%</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kode Referral:</span>
                        <span class="font-bold text-slate-800">{{ $profile->referral_code ?? ($profile->referralCodeRecord ? $profile->referralCodeRecord->code : 'NOT-'.strtoupper(substr(md5($profile->id), 0, 6))) }}</span>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="{{ route('notarispanel.dashboard') }}" class="h-10 px-5 inline-flex items-center gap-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold rounded-xl shadow-sm shadow-orange-500/20 active:scale-95 transition text-xs sm:text-sm">
                        <span>Masuk ke Notaris Panel</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>

        {{-- ========================================================== --}}
        {{-- STATE 2: PENDING VERIFIKASI SUPERADMIN                     --}}
        {{-- ========================================================== --}}
        @elseif($profile && $profile->status === 'pending')
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm w-full space-y-6">
                {{-- Header Status Card --}}
                <div class="flex items-center gap-4 border-b border-slate-100 pb-5">
                    <div class="w-12 h-12 rounded-2xl bg-orange-50 border border-orange-200/80 text-orange-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200/80 mb-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                            <span>Dalam Proses Verifikasi</span>
                        </div>
                        <h2 class="text-xl font-bold font-heading text-slate-900 tracking-tight">Pengajuan Kemitraan Sedang Ditinjau</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Berkas SK Pengangkatan Notaris Anda sedang diverifikasi oleh tim Superadmin Urban Office.</p>
                    </div>
                </div>

                {{-- Progres Verifikasi Stepper (Persis Seperti Gambar 2 / notarispanel orders) --}}
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading flex items-center gap-2">
                            <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Tahapan Verifikasi Berkas</span>
                        </h3>
                        <span class="text-[11px] text-slate-400 font-medium">Estimasi 1x24 jam kerja</span>
                    </div>

                    <div class="py-2 px-2 sm:px-6">
                        <div class="flex items-center justify-between relative max-w-xl mx-auto">
                            {{-- Connecting Track (Base Gray) --}}
                            <div class="absolute top-4 left-6 right-6 h-0.5 bg-slate-200 z-0"></div>
                            {{-- Active Track (Filled Orange - menghubungkan step 1 ke 2 persis gambar 2) --}}
                            <div class="absolute top-4 left-6 h-0.5 bg-orange-500 transition-all duration-500 z-0" style="width: 50%;"></div>

                            {{-- Step 1: Formulir Dikirim --}}
                            <div class="relative z-10 flex flex-col items-center text-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 text-orange-600">Formulir Dikirim</span>
                                <span class="text-[10px] text-slate-400">{{ $profile->created_at ? $profile->created_at->format('d M Y') : date('d M Y') }}</span>
                            </div>

                            {{-- Step 2: Verifikasi SK (Sedang Berjalan - Orange Circle + Ring + Checkmark) --}}
                            <div class="relative z-10 flex flex-col items-center text-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 text-orange-600">Verifikasi SK</span>
                                <span class="text-[10px] text-orange-500 font-medium">1x24 Jam Kerja</span>
                            </div>

                            {{-- Step 3: Akun Aktif (Akses Portal) --}}
                            <div class="relative z-10 flex flex-col items-center text-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs bg-slate-100 text-slate-400 border border-slate-200">
                                    3
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 text-slate-400">Akun Aktif</span>
                                <span class="text-[10px] text-slate-400">Akses Portal</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan Data Pendaftaran (Card Grid Modern dengan Icon, No Emotes) --}}
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Ringkasan Data Pendaftaran</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100 flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span class="text-slate-400 text-[11px] block">Nama Notaris</span>
                                <span class="font-bold text-slate-800 truncate block">{{ $profile->nama_lengkap }}</span>
                            </div>
                        </div>

                        <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100 flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span class="text-slate-400 text-[11px] block">No. SK Kemenkumham</span>
                                <span class="font-bold text-slate-800 font-mono text-[11px] truncate block">{{ $profile->nomor_sk }}</span>
                            </div>
                        </div>

                        <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100 flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span class="text-slate-400 text-[11px] block">Wilayah Kedudukan</span>
                                <span class="font-semibold text-slate-800 truncate block">{{ $profile->wilayah_kerja }}</span>
                            </div>
                        </div>

                        <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100 flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span class="text-slate-400 text-[11px] block">Telepon Kantor</span>
                                <span class="font-semibold text-slate-800 truncate block">{{ $profile->phone }}</span>
                            </div>
                        </div>

                        <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100 flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span class="text-slate-400 text-[11px] block">Rekening Settlement</span>
                                <span class="font-semibold text-slate-800 text-[11px] truncate block">{{ $profile->bank_name ?: 'Bank' }} • {{ $profile->bank_account_number }}</span>
                                <span class="text-[10px] text-slate-500 block truncate">a.n {{ $profile->bank_account_holder }}</span>
                            </div>
                        </div>

                        <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100 flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span class="text-slate-400 text-[11px] block">Alamat Kantor</span>
                                <span class="font-medium text-slate-700 line-clamp-2">{{ $profile->alamat_kantor }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Contact Support Footer (Button Proporsional, Tidak Gendut & Tidak Kurus) --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 text-xs text-slate-600">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                        <span>Ada pertanyaan atau ingin konfirmasi berkas lebih lanjut?</span>
                    </div>
                    <a href="https://wa.me/628123456789" target="_blank" class="h-9 px-4 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 hover:border-emerald-300 font-bold text-xs flex items-center gap-1.5 transition shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                        </svg>
                        <span>WhatsApp Support</span>
                    </a>
                </div>
            </div>

        {{-- ========================================================== --}}
        {{-- STATE 3: STATUS REJECTED / PERLU PERBAIKAN                 --}}
        {{-- ========================================================== --}}
        @elseif($profile && $profile->status === 'rejected')
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-rose-200/80 shadow-sm w-full space-y-6">
                <div class="flex items-center gap-4 border-b border-rose-100 pb-5">
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80 mb-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>Perlu Perbaikan Berkas</span>
                        </div>
                        <h2 class="text-xl font-bold font-heading text-slate-900 tracking-tight">Pengajuan Kemitraan Belum Disetujui</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Catatan Superadmin: {{ $profile->notes ?: 'Terdapat berkas persyaratan yang belum sesuai standar.' }}</p>
                    </div>
                </div>

                {{-- Contact Support Footer --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 text-xs text-slate-600">
                        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Silakan hubungi tim kami untuk konsultasi atau konfirmasi berkas yang perlu diperbaiki.</span>
                    </div>
                    <a href="https://wa.me/628123456789?text=Halo%20Admin%2C%20saya%20ingin%20konfirmasi%20pengajuan%20kemitraan%20notaris%20SK%3A%20{{ urlencode($profile->nomor_sk) }}" target="_blank" class="h-9 px-4 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 hover:border-emerald-300 font-bold text-xs flex items-center gap-1.5 transition shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                        </svg>
                        <span>WhatsApp Support</span>
                    </a>
                </div>
            </div>

        {{-- ========================================================== --}}
        {{-- STATE 4: INTERACTIVE MULTI-STEP WIZARD (FORM PENDAFTARAN)  --}}
        {{-- ========================================================== --}}
        @else
            @php
                $initialStep = 1;
                $step2Errors = $errors->hasAny(['name', 'email', 'password', 'password_confirmation', 'nama_lengkap', 'nomor_sk', 'wilayah_kerja', 'alamat_kantor', 'phone']);
                $step3Errors = $errors->hasAny(['foto_sk', 'foto_ktp']);
                $step4Errors = $errors->hasAny(['bank_name', 'bank_account_number', 'bank_account_holder', 'consent']);

                if ($errors->any()) {
                    if ($step2Errors) {
                        $initialStep = 2;
                    } elseif ($step3Errors) {
                        $initialStep = 3;
                    } elseif ($step4Errors) {
                        $initialStep = 4;
                    } else {
                        $initialStep = 2;
                    }
                }
            @endphp

            <div class="w-full space-y-6">

                {{-- GLOBAL ERROR ALERT BANNER (MUNCUL OTOMATIS JIKA VALIDASI GAGAL) --}}
                @if($errors->any())
                    <div class="p-4 sm:p-5 rounded-3xl bg-rose-50 border border-rose-200/90 shadow-sm flex items-start gap-3.5 transition-all">
                        <div class="w-9 h-9 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-rose-900 font-heading">Pengajuan Kemitraan Belum Dapat Diproses</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-200/70 text-rose-800">{{ $errors->count() }} Perlu Diperbaiki</span>
                            </div>
                            <p class="text-xs text-rose-700 mt-1 leading-relaxed">
                                Formulir otomatis diarahkan ke <strong class="font-bold underline">Tahap {{ $initialStep }}</strong>. Mohon periksa dan perbaiki data berikut:
                            </p>
                            <ul class="mt-2 space-y-1 text-xs text-rose-800 list-disc list-inside">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <!-- STEPPER PROGRESS HEADER (URBAN ORANGE THEME) -->
                <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-orange-600" x-text="'Tahap ' + currentStep + ' dari 4'"></span>
                            <h2 class="text-base sm:text-lg font-bold text-slate-900 font-heading" x-text="stepTitles[currentStep - 1]"></h2>
                        </div>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-orange-50 text-orange-600 border border-orange-200" x-text="stepSubtitles[currentStep - 1]"></span>
                    </div>

                    <!-- Visual Steps Indicator (Persis Desain Tahapan Verifikasi) -->
                    <div class="py-2 px-2 sm:px-4">
                        <div class="flex items-center justify-between relative max-w-2xl mx-auto">
                            {{-- Connecting Track (Base Gray) --}}
                            <div class="absolute top-4 left-6 right-6 h-0.5 bg-slate-200 z-0"></div>
                            
                            {{-- Active Track (Filled Orange) --}}
                            <div class="absolute top-4 left-6 h-0.5 bg-orange-500 transition-all duration-500 z-0"
                                 :style="'width: calc((100% - 48px) * ' + ((currentStep - 1) / 3) + ')'"></div>

                            {{-- Step 1: Info Syarat --}}
                            <button type="button" @click="goToStep(1)" class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                                <div class="relative">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all"
                                         :class="currentStep > 1 
                                            ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                            : (currentStep === 1 
                                                ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                                : 'bg-slate-100 text-slate-400 border border-slate-200')">
                                        <template x-if="currentStep > 1">
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </template>
                                        <template x-if="currentStep <= 1">
                                            <span>1</span>
                                        </template>
                                    </div>
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 transition-colors"
                                      :class="currentStep >= 1 ? 'text-orange-600' : 'text-slate-400'">Info Syarat</span>
                                <span class="text-[10px] text-slate-400 hidden sm:block">Syarat Kemitraan</span>
                            </button>

                            {{-- Step 2: Profil Kantor --}}
                            <button type="button" @click="goToStep(2)" class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                                <div class="relative">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all"
                                         :class="currentStep > 2 
                                            ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                            : (currentStep === 2 
                                                ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                                : 'bg-slate-100 text-slate-400 border border-slate-200')">
                                        <template x-if="currentStep > 2">
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </template>
                                        <template x-if="currentStep <= 2">
                                            <span>2</span>
                                        </template>
                                    </div>
                                    @if($step2Errors)
                                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-rose-500 rounded-full ring-2 ring-white animate-pulse" title="Terdapat data yang belum sesuai di Tahap 2"></span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 transition-colors"
                                      :class="currentStep >= 2 ? 'text-orange-600' : 'text-slate-400'">Profil Kantor</span>
                                <span class="text-[10px] hidden sm:block" :class="currentStep === 2 ? 'text-orange-500 font-medium' : 'text-slate-400'">Data Resmi</span>
                            </button>

                            {{-- Step 3: Upload Berkas --}}
                            <button type="button" @click="goToStep(3)" class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                                <div class="relative">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all"
                                         :class="currentStep > 3 
                                            ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                            : (currentStep === 3 
                                                ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                                : 'bg-slate-100 text-slate-400 border border-slate-200')">
                                        <template x-if="currentStep > 3">
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </template>
                                        <template x-if="currentStep <= 3">
                                            <span>3</span>
                                        </template>
                                    </div>
                                    @if($step3Errors)
                                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-rose-500 rounded-full ring-2 ring-white animate-pulse" title="Terdapat berkas yang belum sesuai di Tahap 3"></span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 transition-colors"
                                      :class="currentStep >= 3 ? 'text-orange-600' : 'text-slate-400'">Upload Berkas</span>
                                <span class="text-[10px] hidden sm:block" :class="currentStep === 3 ? 'text-orange-500 font-medium' : 'text-slate-400'">SK & KTP</span>
                            </button>

                            {{-- Step 4: Rekening & Kirim --}}
                            <button type="button" @click="goToStep(4)" class="relative z-10 flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                                <div class="relative">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-all"
                                         :class="currentStep === 4 
                                            ? 'bg-orange-500 text-white ring-4 ring-orange-100 shadow-xs shadow-orange-500/30' 
                                            : 'bg-slate-100 text-slate-400 border border-slate-200'">
                                        <span>4</span>
                                    </div>
                                    @if($step4Errors)
                                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-rose-500 rounded-full ring-2 ring-white animate-pulse" title="Terdapat data yang belum sesuai di Tahap 4"></span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-bold mt-1.5 transition-colors"
                                      :class="currentStep === 4 ? 'text-orange-600' : 'text-slate-400'">Rekening & Kirim</span>
                                <span class="text-[10px] hidden sm:block" :class="currentStep === 4 ? 'text-orange-500 font-medium' : 'text-slate-400'">Tahap Akhir</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- MAIN FORM CONTAINER -->
                <form id="notarisWizardForm" action="{{ route('notaris.register.submit') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-6">
                    @csrf

                    {{-- ------------------------------------------------------ --}}
                    {{-- TAHAP 1: ONBOARDING & INFORMASI PERSYARATAN            --}}
                    {{-- ------------------------------------------------------ --}}
                    <div x-show="currentStep === 1" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6">
                        
                        <!-- Hero Banner Step 1 -->
                        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white p-6 sm:p-8 shadow-xl shadow-orange-500/10">
                            <div class="relative z-10 max-w-2xl">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-white border border-white/30 backdrop-blur-sm mb-3">
                                    <svg class="w-3.5 h-3.5 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                    Kemitraan Resmi Notaris & PPAT
                                </span>
                                <h2 class="text-xl sm:text-2xl lg:text-3xl font-extrabold font-heading text-white tracking-tight leading-tight">
                                    Tingkatkan Order Akta & Perizinan Kantor Notaris Anda
                                </h2>
                                <p class="text-xs sm:text-sm text-orange-50 mt-2 leading-relaxed">
                                    Urban Office menghubungkan kantor Notaris & PPAT Anda dengan ribuan tenant Virtual Office, UMKM, dan korporasi yang memerlukan legalitas terpercaya setiap hari.
                                </p>
                            </div>
                            <div class="absolute -right-8 -bottom-8 w-48 h-48 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
                        </div>

                        <!-- 4 Value Proposition Cards -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start gap-4">
                                <div class="w-11 h-11 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 border border-orange-100">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 font-heading">Pasar Klien Terpusat</h3>
                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Menerima pesanan langsung dari pelanggan platform tanpa perlu mencari klien sendiri secara manual.</p>
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start gap-4">
                                <div class="w-11 h-11 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 border border-orange-100">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 font-heading">Bagi Hasil Adil Hingga 80%</h3>
                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Skema fee yang kompetitif dan transparan dari setiap penyelesaian berkas legalitas yang Anda tangani.</p>
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start gap-4">
                                <div class="w-11 h-11 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 border border-orange-100">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 font-heading">Dashboard Digital Terpadu</h3>
                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pantau data pemohon, kelengkapan berkas, upload draf akta & SK AHU via portal Notaris Panel.</p>
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start gap-4">
                                <div class="w-11 h-11 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 border border-orange-100">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 font-heading">Pencairan Payout Cepat</h3>
                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pencairan dana bagi hasil langsung ditransfer ke rekening kantor notaris Anda secara aman.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Syarat & Ketentuan Berkas -->
                        <div class="bg-orange-50/60 rounded-3xl p-6 border border-orange-200/70 space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-orange-900 font-heading flex items-center gap-2">
                                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Berkas & Dokumen yang Perlu Anda Siapkan:
                            </h3>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-slate-700">
                                <li class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Scan SK Pengangkatan Kemenkumham RI</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Scan KTP Notaris yang Masih Berlaku</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Nomor SK & Wilayah Jabatan Kedudukan</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Informasi Rekening Bank untuk Payout</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Action Button to Step 2 -->
                        <div class="flex justify-end pt-2">
                            <button type="button" @click="currentStep = 2" class="h-10 px-5 bg-gradient-to-r from-orange-500 to-amber-500 text-white font-bold rounded-xl shadow-md shadow-orange-500/20 hover:from-orange-600 hover:to-amber-600 transition inline-flex items-center gap-2 text-xs sm:text-sm active:scale-95">
                                <span>Mulai Isi Formulir Pengajuan (Tahap 2)</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </button>
                        </div>

                    </div>

                    {{-- ------------------------------------------------------ --}}
                    {{-- TAHAP 2: PROFIL & DATA KANTOR NOTARIS                  --}}
                    {{-- ------------------------------------------------------ --}}
                    <div x-show="currentStep === 2" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-6">
                        
                        <!-- Header Tahap 2 -->
                        <div class="border-b border-slate-100 pb-4">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-orange-600 font-heading flex items-center gap-2">
                                <span>01.</span> Identitas Diri & Legalitas Kantor Notaris
                            </h3>
                            <p class="text-xs text-slate-400 mt-1">Lengkapi data notaris tersumpah sesuai SK Kemenkumham RI</p>
                        </div>

                        @guest
                            <div class="p-5 bg-orange-50/50 rounded-2xl border-2 border-orange-200/60 space-y-4">
                                <h4 class="text-xs font-bold text-orange-900 uppercase tracking-wider">Buat Akun Login Notaris:</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Akun Login <span class="text-rose-500">*</span></label>
                                        <input type="text" x-model="formData.name" @input="clearError('name')" name="name" value="{{ old('name') }}" placeholder="Contoh: Notaris Ahmad Dahlan"
                                               class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                               :class="errors.name ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                        <template x-if="errors.name">
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="errors.name"></span>
                                            </p>
                                        </template>
                                        @error('name')
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.name">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>{{ $message }}</span>
                                            </p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Kantor <span class="text-rose-500">*</span></label>
                                        <input type="email" x-model="formData.email" @input="clearError('email')" name="email" value="{{ old('email') }}" placeholder="notaris@kantoranda.co.id"
                                               class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                               :class="errors.email ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                        <template x-if="errors.email">
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="errors.email"></span>
                                            </p>
                                        </template>
                                        @error('email')
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.email">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>{{ $message }}</span>
                                            </p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password <span class="text-rose-500">*</span></label>
                                        <input type="password" x-model="formData.password" @input="clearError('password')" name="password" minlength="6" placeholder="Minimal 6 karakter"
                                               class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                               :class="errors.password ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                        <template x-if="errors.password">
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="errors.password"></span>
                                            </p>
                                        </template>
                                        @error('password')
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.password">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>{{ $message }}</span>
                                            </p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Password <span class="text-rose-500">*</span></label>
                                        <input type="password" x-model="formData.password_confirmation" @input="clearError('password_confirmation')" name="password_confirmation" minlength="6" placeholder="Ulangi password"
                                               class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                               :class="errors.password_confirmation ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                        <template x-if="errors.password_confirmation">
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="errors.password_confirmation"></span>
                                            </p>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="bg-slate-50 p-4 rounded-2xl border-2 border-slate-200/80 flex items-center justify-between text-xs">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-orange-500 text-white font-bold flex items-center justify-center shadow-sm">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <span class="text-slate-400 text-[11px]">Mendaftar dengan Akun:</span>
                                        <span class="font-bold text-slate-800 text-xs sm:text-sm block">{{ auth()->user()->name }} ({{ auth()->user()->email }})</span>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-orange-600 bg-orange-50 px-3 py-1 rounded-lg border border-orange-200">
                                    Akun Terverifikasi
                                </span>
                            </div>
                        @endguest

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap & Gelar Resmi Notaris/PPAT <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.nama_lengkap" @input="clearError('nama_lengkap')" name="nama_lengkap" value="{{ old('nama_lengkap', auth()->user()->name ?? '') }}" placeholder="Contoh: Kantor Notaris & PPAT Ahmad Dahlan, S.H., M.Kn."
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.nama_lengkap ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.nama_lengkap">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.nama_lengkap"></span>
                                    </p>
                                </template>
                                @error('nama_lengkap')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.nama_lengkap">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor SK Pengangkatan Kemenkumham <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.nomor_sk" @input="clearError('nomor_sk')" name="nomor_sk" value="{{ old('nomor_sk') }}" placeholder="Contoh: AHU-00123.AH.02.01.TAHUN.2020"
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-mono focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.nomor_sk ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.nomor_sk">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.nomor_sk"></span>
                                    </p>
                                </template>
                                @error('nomor_sk')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.nomor_sk">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Wilayah Kedudukan / Kerja <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.wilayah_kerja" @input="clearError('wilayah_kerja')" name="wilayah_kerja" value="{{ old('wilayah_kerja') }}" placeholder="Contoh: Kota Jakarta Selatan / Surabaya"
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.wilayah_kerja ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.wilayah_kerja">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.wilayah_kerja"></span>
                                    </p>
                                </template>
                                @error('wilayah_kerja')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.wilayah_kerja">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Kantor Lengkap <span class="text-rose-500">*</span></label>
                                <textarea x-model="formData.alamat_kantor" @input="clearError('alamat_kantor')" name="alamat_kantor" rows="3" placeholder="Jl. TB Simatupang No. 18, RT 01 / RW 05, Cilandak..."
                                          class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                          :class="errors.alamat_kantor ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">{{ old('alamat_kantor') }}</textarea>
                                <template x-if="errors.alamat_kantor">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.alamat_kantor"></span>
                                    </p>
                                </template>
                                @error('alamat_kantor')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.alamat_kantor">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Telepon Kantor / WhatsApp <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.phone" @input="clearError('phone')" name="phone" value="{{ old('phone', auth()->user()->telephone ?? '') }}" placeholder="08123456789"
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-mono focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.phone ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.phone">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.phone"></span>
                                    </p>
                                </template>
                                @error('phone')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.phone">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <!-- Step 2 Buttons (Proporsional: Tidak Gendut, Tidak Kurus) -->
                        <div class="border-t border-slate-100 pt-5 flex items-center justify-between">
                            <button type="button" @click="currentStep = 1" class="h-10 px-4 rounded-xl border border-slate-200 hover:border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 hover:text-slate-900 transition inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                <span>Kembali ke Informasi</span>
                            </button>

                            <button type="button" @click="goToStep(3)" class="h-10 px-5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl shadow-md shadow-orange-500/20 hover:shadow-lg transition inline-flex items-center gap-2 text-xs sm:text-sm active:scale-95">
                                <span>Lanjut ke Upload Berkas (Tahap 3)</span>
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </button>
                        </div>

                    </div>

                    {{-- ------------------------------------------------------ --}}
                    {{-- TAHAP 3: UPLOAD DOKUMEN PERSYARATAN                    --}}
                    {{-- ------------------------------------------------------ --}}
                    <div x-show="currentStep === 3" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-6">
                        
                        <!-- Header Tahap 3 -->
                        <div class="border-b border-slate-100 pb-4">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-orange-600 font-heading flex items-center gap-2">
                                <span>02.</span> Unggah Berkas Dokumen Persyaratan
                            </h3>
                            <p class="text-xs text-slate-400 mt-1">Unggah dokumen pembuktian legalitas profesi Notaris resmi Kemenkumham</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <!-- Upload SK -->
                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-slate-700">Scan SK Pengangkatan Kemenkumham <span class="text-rose-500">*</span></label>
                                <div class="border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer transition relative"
                                     :class="errors.foto_sk ? 'border-rose-400 bg-rose-50/20' : (skFileName ? 'border-orange-500 bg-orange-50/20' : 'border-slate-300 hover:border-orange-500 bg-slate-50/50')">
                                    <input type="file" name="foto_sk" accept=".pdf,.jpg,.jpeg,.png"
                                           @change="skFileName = $event.target.files[0]?.name || ''; clearError('foto_sk')"
                                           class="absolute inset-0 opacity-0 cursor-pointer">
                                    <div class="space-y-2">
                                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center mx-auto"
                                             :class="errors.foto_sk ? 'bg-rose-100 text-rose-600' : 'bg-orange-100 text-orange-600'">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <p class="text-xs font-bold" :class="errors.foto_sk ? 'text-rose-600' : 'text-slate-700'" x-text="skFileName || 'Pilih File SK Pengangkatan'"></p>
                                        <p class="text-[11px] text-slate-400">Format: PDF, JPG, PNG (Maks 5 MB)</p>
                                    </div>
                                </div>
                                <template x-if="errors.foto_sk">
                                    <p class="text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.foto_sk"></span>
                                    </p>
                                </template>
                                @error('foto_sk')
                                    <p class="text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.foto_sk">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>

                            <!-- Upload KTP -->
                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-slate-700">Scan KTP Notaris <span class="text-rose-500">*</span></label>
                                <div class="border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer transition relative"
                                     :class="errors.foto_ktp ? 'border-rose-400 bg-rose-50/20' : (ktpFileName ? 'border-orange-500 bg-orange-50/20' : 'border-slate-300 hover:border-orange-500 bg-slate-50/50')">
                                    <input type="file" name="foto_ktp" accept=".pdf,.jpg,.jpeg,.png"
                                           @change="ktpFileName = $event.target.files[0]?.name || ''; clearError('foto_ktp')"
                                           class="absolute inset-0 opacity-0 cursor-pointer">
                                    <div class="space-y-2">
                                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center mx-auto"
                                             :class="errors.foto_ktp ? 'bg-rose-100 text-rose-600' : 'bg-orange-100 text-orange-600'">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                            </svg>
                                        </div>
                                        <p class="text-xs font-bold" :class="errors.foto_ktp ? 'text-rose-600' : 'text-slate-700'" x-text="ktpFileName || 'Pilih File KTP Notaris'"></p>
                                        <p class="text-[11px] text-slate-400">Format: PDF, JPG, PNG (Maks 5 MB)</p>
                                    </div>
                                </div>
                                <template x-if="errors.foto_ktp">
                                    <p class="text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.foto_ktp"></span>
                                    </p>
                                </template>
                                @error('foto_ktp')
                                    <p class="text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.foto_ktp">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <!-- Step 3 Buttons (Proporsional: Tidak Gendut, Tidak Kurus) -->
                        <div class="border-t border-slate-100 pt-5 flex items-center justify-between">
                            <button type="button" @click="currentStep = 2" class="h-10 px-4 rounded-xl border border-slate-200 hover:border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 hover:text-slate-900 transition inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                <span>Kembali ke Data Kantor</span>
                            </button>

                            <button type="button" @click="goToStep(4)" class="h-10 px-5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl shadow-md shadow-orange-500/20 hover:shadow-lg transition inline-flex items-center gap-2 text-xs sm:text-sm active:scale-95">
                                <span>Lanjut ke Rekening Bank (Tahap 4)</span>
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </button>
                        </div>

                    </div>

                    {{-- ------------------------------------------------------ --}}
                    {{-- TAHAP 4: REKENING SETTLEMENT & KONFIRMASI PENGIRIMAN   --}}
                    {{-- ------------------------------------------------------ --}}
                    <div x-show="currentStep === 4" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-6">
                        
                        <!-- Header Tahap 4 -->
                        <div class="border-b border-slate-100 pb-4">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-orange-600 font-heading flex items-center gap-2">
                                <span>03.</span> Rekening Bank Penyaluran Bagi Hasil & Konfirmasi
                            </h3>
                            <p class="text-xs text-slate-400 mt-1">Digunakan untuk transfer pencairan fee notaris rekanan</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Bank <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.bank_name" @input="clearError('bank_name')" name="bank_name" value="{{ old('bank_name', 'BCA') }}" placeholder="BCA / Mandiri / BNI / BRI"
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.bank_name ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.bank_name">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.bank_name"></span>
                                    </p>
                                </template>
                                @error('bank_name')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.bank_name">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Rekening <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.bank_account_number" @input="clearError('bank_account_number')" name="bank_account_number" value="{{ old('bank_account_number') }}" placeholder="1234567890"
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-mono focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.bank_account_number ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.bank_account_number">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.bank_account_number"></span>
                                    </p>
                                </template>
                                @error('bank_account_number')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.bank_account_number">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Atas Nama Rekening <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="formData.bank_account_holder" @input="clearError('bank_account_holder')" name="bank_account_holder" value="{{ old('bank_account_holder') }}" placeholder="Sesuai buku tabungan"
                                       class="w-full block px-4 py-2.5 border-2 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-2 focus:outline-none transition-all shadow-2xs"
                                       :class="errors.bank_account_holder ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20' : 'border-slate-200 focus:border-orange-500 focus:ring-orange-200 bg-white hover:border-slate-300'">
                                <template x-if="errors.bank_account_holder">
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="errors.bank_account_holder"></span>
                                    </p>
                                </template>
                                @error('bank_account_holder')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-500 flex items-center gap-1" x-show="!errors.bank_account_holder">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <!-- Ringkasan Data Preview -->
                        <div class="p-5 rounded-2xl bg-slate-50 border-2 border-slate-200/80 space-y-3">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Ringkasan Data yang Akan Dikirim:</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <span class="text-slate-400 block">Nama Notaris:</span>
                                    <span class="font-bold text-slate-800" x-text="formData.nama_lengkap || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">No. SK Kemenkumham:</span>
                                    <span class="font-bold text-slate-800 font-mono" x-text="formData.nomor_sk || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Wilayah Kedudukan:</span>
                                    <span class="font-medium text-slate-700" x-text="formData.wilayah_kerja || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Rekening Settlement:</span>
                                    <span class="font-medium text-slate-700" x-text="(formData.bank_name || 'Bank') + ' - ' + (formData.bank_account_number || '-') + ' (a.n ' + (formData.bank_account_holder || '-') + ')'"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Checkbox Agreement -->
                        <div class="p-4 rounded-2xl border-2 transition"
                             :class="errors.consent ? 'bg-rose-50/40 border-rose-300' : 'bg-orange-50/50 border-orange-200/60'">
                            <div class="flex items-start gap-2.5 text-xs text-slate-600">
                                <input type="checkbox" id="consent" x-model="formData.consent" @change="clearError('consent')"
                                       class="rounded mt-0.5"
                                       :class="errors.consent ? 'text-rose-600 focus:ring-rose-500 border-rose-400' : 'text-orange-600 focus:ring-orange-500 border-slate-300'">
                                <label for="consent" class="leading-relaxed cursor-pointer select-none">
                                    Saya menyatakan bahwa seluruh data dan dokumen SK yang diunggah adalah sah, autentik, dan benar dikeluarkan oleh Kementerian Hukum dan HAM RI, serta bersedia mematuhi kode etik profesi dan Perjanjian Kerja Sama (PKS) kemitraan Urban Office.
                                </label>
                            </div>
                            <template x-if="errors.consent">
                                <p class="mt-2 text-[11px] font-medium text-rose-500 flex items-center gap-1 pl-6">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span x-text="errors.consent"></span>
                                </p>
                            </template>
                        </div>

                        <!-- Step 4 Buttons (Proporsional: Tidak Gendut, Tidak Kurus) -->
                        <div class="border-t border-slate-100 pt-5 flex items-center justify-between">
                            <button type="button" @click="currentStep = 3" class="h-10 px-4 rounded-xl border border-slate-200 hover:border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 hover:text-slate-900 transition inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                <span>Kembali ke Upload Berkas</span>
                            </button>

                            <button type="button" @click="submitWizardForm()" class="h-10 px-5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl shadow-md shadow-orange-500/25 hover:shadow-lg transition inline-flex items-center gap-2 text-xs sm:text-sm active:scale-95">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Kirim Pengajuan Kemitraan Notaris</span>
                            </button>
                        </div>

                    </div>

                </form>

            </div>
        @endif

    </div>

    {{-- ==================================================== --}}
    {{-- SHADCN UI STYLE DIALOG: VALIDASI KELENGKAPAN TAHAP   --}}
    {{-- ==================================================== --}}
    <div x-show="alertModal.open"
         x-cloak
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="closeAlertModal()">
        
        <div class="relative w-full max-w-md bg-white rounded-2xl border border-slate-200/90 shadow-2xl p-6 sm:p-7 overflow-hidden text-left"
             @click.away="closeAlertModal()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">

            {{-- Close 'X' button --}}
            <button type="button"
                    @click="closeAlertModal()"
                    class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <div class="flex items-start gap-4">
                {{-- Icon with soft badge ring --}}
                <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>

                <div class="flex-1 min-w-0 pr-4">
                    <h3 class="text-base font-bold text-slate-900 font-heading tracking-tight" x-text="alertModal.title"></h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed" x-text="alertModal.message"></p>
                </div>
            </div>

            {{-- Checklist of Missing Fields --}}
            <template x-if="alertModal.missingFields && alertModal.missingFields.length > 0">
                <div class="mt-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                    <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Bagian yang Belum Dilengkapi:
                    </p>
                    <ul class="space-y-1.5 text-xs text-slate-600 pl-1">
                        <template x-for="(item, idx) in alertModal.missingFields" :key="idx">
                            <li class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"/>
                                </svg>
                                <span class="font-medium text-slate-800" x-text="item"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>

            {{-- Action Buttons --}}
            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button"
                        @click="closeAlertModal()"
                        class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition shadow-sm active:scale-98 text-center flex items-center justify-center gap-2">
                    <span>Lengkapi Data Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

</div>

<script>
function notarisRegistrationWizard() {
    return {
        currentStep: {{ $initialStep ?? 1 }},
        isGuest: {{ auth()->check() ? 'false' : 'true' }},
        stepTitles: [
            'Informasi & Persyaratan Kemitraan',
            'Identitas Diri & Profil Kantor Notaris',
            'Unggah Dokumen Legalitas SK & KTP',
            'Rekening Settlement & Konfirmasi'
        ],
        stepSubtitles: [
            'Keuntungan & Berkas',
            'Data Resmi',
            'Bukti Legalitas',
            'Tahap Akhir'
        ],
        skFileName: '',
        ktpFileName: '',
        alertModal: {
            open: false,
            title: '',
            message: '',
            missingFields: [],
            redirectStep: null
        },
        formData: {
            name: '{{ old('name', '') }}',
            email: '{{ old('email', '') }}',
            password: '',
            password_confirmation: '',
            nama_lengkap: '{{ old('nama_lengkap', auth()->user()->name ?? '') }}',
            nomor_sk: '{{ old('nomor_sk', '') }}',
            wilayah_kerja: '{{ old('wilayah_kerja', '') }}',
            alamat_kantor: '{{ old('alamat_kantor', '') }}',
            phone: '{{ old('phone', auth()->user()->telephone ?? '') }}',
            bank_name: '{{ old('bank_name', 'BCA') }}',
            bank_account_number: '{{ old('bank_account_number', '') }}',
            bank_account_holder: '{{ old('bank_account_holder', '') }}',
            consent: false
        },

        errors: {},

        clearError(field) {
            if (this.errors[field]) {
                delete this.errors[field];
            }
        },

        showAlert(title, message, missingFields = [], redirectStep = null) {
            this.alertModal.title = title;
            this.alertModal.message = message;
            this.alertModal.missingFields = missingFields;
            this.alertModal.redirectStep = redirectStep;
            this.alertModal.open = true;
        },

        closeAlertModal() {
            this.alertModal.open = false;
            if (this.alertModal.redirectStep) {
                this.currentStep = this.alertModal.redirectStep;
                this.alertModal.redirectStep = null;
            }
        },

        validateStep2(silent = false) {
            const missing = [];

            // Clear previous step 2 errors
            delete this.errors.name;
            delete this.errors.email;
            delete this.errors.password;
            delete this.errors.password_confirmation;
            delete this.errors.nama_lengkap;
            delete this.errors.nomor_sk;
            delete this.errors.wilayah_kerja;
            delete this.errors.alamat_kantor;
            delete this.errors.phone;

            if (this.isGuest) {
                if (!this.formData.name || !this.formData.name.trim()) {
                    this.errors.name = 'Nama akun login wajib diisi.';
                    missing.push('Nama Akun Login');
                }
                if (!this.formData.email || !this.formData.email.trim()) {
                    this.errors.email = 'Email kantor wajib diisi.';
                    missing.push('Email Kantor');
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.formData.email)) {
                    this.errors.email = 'Format email kantor tidak valid.';
                    missing.push('Format Email Tidak Valid');
                }
                if (!this.formData.password) {
                    this.errors.password = 'Password wajib diisi (minimal 6 karakter).';
                    missing.push('Password Akun (min. 6 karakter)');
                } else if (this.formData.password.length < 6) {
                    this.errors.password = 'Password minimal 6 karakter.';
                    missing.push('Password minimal 6 karakter');
                }
                if (this.formData.password && this.formData.password !== this.formData.password_confirmation) {
                    this.errors.password_confirmation = 'Konfirmasi password tidak cocok dengan password.';
                    missing.push('Konfirmasi password tidak cocok');
                }
            }

            if (!this.formData.nama_lengkap || !this.formData.nama_lengkap.trim()) {
                this.errors.nama_lengkap = 'Nama lengkap dan gelar resmi Notaris/PPAT wajib diisi.';
                missing.push('Nama Lengkap & Gelar Resmi Notaris/PPAT');
            }
            if (!this.formData.nomor_sk || !this.formData.nomor_sk.trim()) {
                this.errors.nomor_sk = 'Nomor SK Pengangkatan Kemenkumham wajib diisi.';
                missing.push('Nomor SK Pengangkatan Kemenkumham');
            }
            if (!this.formData.wilayah_kerja || !this.formData.wilayah_kerja.trim()) {
                this.errors.wilayah_kerja = 'Wilayah kedudukan/kerja Notaris wajib diisi.';
                missing.push('Wilayah Kedudukan / Kerja');
            }
            if (!this.formData.alamat_kantor || !this.formData.alamat_kantor.trim()) {
                this.errors.alamat_kantor = 'Alamat kantor lengkap wajib diisi.';
                missing.push('Alamat Kantor Lengkap');
            }
            if (!this.formData.phone || !this.formData.phone.trim()) {
                this.errors.phone = 'Nomor telepon kantor atau WhatsApp aktif wajib diisi.';
                missing.push('Nomor Telepon Kantor / WhatsApp');
            }

            if (missing.length > 0) {
                if (!silent) {
                    this.showAlert(
                        'Lengkapi Profil Kantor Notaris (Tahap 2)',
                        'Pengisian formulir harus dilakukan secara urut. Mohon periksa kolom yang bertanda merah di bawah ini:',
                        missing,
                        2
                    );
                }
                return false;
            }
            return true;
        },

        validateStep3(silent = false) {
            const missing = [];

            // Clear previous step 3 errors
            delete this.errors.foto_sk;
            delete this.errors.foto_ktp;

            if (!this.skFileName) {
                this.errors.foto_sk = 'Dokumen scan SK Pengangkatan Kemenkumham wajib diunggah.';
                missing.push('Scan SK Pengangkatan Kemenkumham (PDF/JPG/PNG)');
            }
            if (!this.ktpFileName) {
                this.errors.foto_ktp = 'Dokumen scan KTP Notaris yang masih berlaku wajib diunggah.';
                missing.push('Scan KTP Notaris yang Masih Berlaku (PDF/JPG/PNG)');
            }

            if (missing.length > 0) {
                if (!silent) {
                    this.showAlert(
                        'Unggah Berkas Legalitas (Tahap 3)',
                        'Pengisian formulir harus dilakukan secara urut. Mohon unggah kedua berkas prasyarat legalitas di bawah ini sebelum melanjutkan:',
                        missing,
                        3
                    );
                }
                return false;
            }
            return true;
        },

        validateStep4(silent = false) {
            const missing = [];

            // Clear previous step 4 errors
            delete this.errors.bank_name;
            delete this.errors.bank_account_number;
            delete this.errors.bank_account_holder;
            delete this.errors.consent;

            if (!this.formData.bank_name || !this.formData.bank_name.trim()) {
                this.errors.bank_name = 'Nama bank rekening penyaluran fee wajib diisi.';
                missing.push('Nama Bank Rekening');
            }
            if (!this.formData.bank_account_number || !this.formData.bank_account_number.trim()) {
                this.errors.bank_account_number = 'Nomor rekening bank wajib diisi.';
                missing.push('Nomor Rekening Bank');
            }
            if (!this.formData.bank_account_holder || !this.formData.bank_account_holder.trim()) {
                this.errors.bank_account_holder = 'Nama pemilik rekening sesuai buku tabungan wajib diisi.';
                missing.push('Nama Pemilik Rekening (Buku Tabungan)');
            }
            if (!this.formData.consent) {
                this.errors.consent = 'Anda wajib mencentang persetujuan keabsahan dokumen dan kode etik.';
                missing.push('Centang Persetujuan Pernyataan Keabsahan Dokumen & Etik');
            }

            if (missing.length > 0) {
                if (!silent) {
                    this.showAlert(
                        'Lengkapi Informasi Rekening & Konfirmasi (Tahap 4)',
                        'Mohon lengkapi data rekening dan centang persetujuan sebelum mengirim permohonan:',
                        missing,
                        4
                    );
                }
                return false;
            }
            return true;
        },

        goToStep(targetStep) {
            if (targetStep === this.currentStep) return;

            // Navigasi mundur selalu diizinkan
            if (targetStep < this.currentStep) {
                this.currentStep = targetStep;
                return;
            }

            // Navigasi maju HARUS berurutan dan tervalidasi
            if (targetStep === 2) {
                this.currentStep = 2;
            } else if (targetStep === 3) {
                if (!this.validateStep2()) {
                    return;
                }
                this.currentStep = 3;
            } else if (targetStep === 4) {
                // Cek tahap 2 dulu
                if (!this.validateStep2()) {
                    return;
                }
                // Cek tahap 3
                if (!this.validateStep3()) {
                    return;
                }
                this.currentStep = 4;
            }
        },

        submitWizardForm() {
            if (!this.validateStep2()) {
                return;
            }
            if (!this.validateStep3()) {
                return;
            }
            if (!this.validateStep4()) {
                return;
            }
            document.getElementById('notarisWizardForm').submit();
        }
    };
}
window.notarisRegistrationWizard = notarisRegistrationWizard;
document.addEventListener('alpine:init', () => {
    Alpine.data('notarisRegistrationWizard', notarisRegistrationWizard);
});
</script>
@endsection
