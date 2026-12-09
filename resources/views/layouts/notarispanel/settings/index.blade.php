@extends('layouts.notarispanel')

@section('title', 'Pengaturan Kantor Notaris')
@section('page-title', 'Pengaturan Akun & Rekening')
@section('page-subtitle', 'Kelola informasi identitas kantor notaris, SK Kemenkumham, dan rekening bank pencairan komisi')

@section('content')
<div class="space-y-4" x-data="{ activeTab: 'profile' }">

    {{-- PARTNER STATUS BANNER (COMPACT & MODERN) --}}
    <div class="w-full bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 border border-orange-200/80 flex items-center justify-center font-bold text-base font-heading shrink-0 shadow-2xs">
                {{ strtoupper(substr($profile->office_name ?? 'N', 0, 1)) }}
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 font-heading truncate">{{ $profile->office_name }}</h2>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                        <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Terverifikasi</span>
                    </span>
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500 mt-0.5 flex-wrap">
                    <span>No. SK Notaris: <strong class="font-semibold text-slate-700">{{ $profile->sk_number ?? 'Belum diisi' }}</strong></span>
                    <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                    <span>Kota: <strong class="font-semibold text-slate-700">{{ $profile->city ?? '-' }}</strong></span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3.5 bg-slate-50/80 px-3.5 py-2 rounded-xl border border-slate-200/60 shrink-0">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Skema Komisi PKS</p>
                <p class="text-xs sm:text-sm font-bold text-orange-600">{{ $profile->commission_rate }}% Bagi Hasil</p>
            </div>
            <div class="h-6 w-px bg-slate-200"></div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kode Referral</p>
                <p class="text-xs sm:text-sm font-mono font-bold text-slate-700">{{ $profile->referral_code }}</p>
            </div>
        </div>
    </div>

    {{-- SETTINGS NAVIGATION TABS --}}
    <div class="inline-flex items-center p-1 bg-slate-100/90 rounded-xl gap-1 border border-slate-200/60 overflow-x-auto max-w-full">
        <button @click="activeTab = 'profile'"
                type="button"
                :class="activeTab === 'profile' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                class="h-8 px-3.5 inline-flex items-center gap-2 rounded-lg text-xs transition-all whitespace-nowrap">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            <span>Profil & Identitas Kantor</span>
        </button>
        <button @click="activeTab = 'bank'"
                type="button"
                :class="activeTab === 'bank' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                class="h-8 px-3.5 inline-flex items-center gap-2 rounded-lg text-xs transition-all whitespace-nowrap">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
            </svg>
            <span>Rekening Bank Pencairan</span>
        </button>
        <button @click="activeTab = 'password'"
                type="button"
                :class="activeTab === 'password' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                class="h-8 px-3.5 inline-flex items-center gap-2 rounded-lg text-xs transition-all whitespace-nowrap">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            <span>Keamanan & Kata Sandi</span>
        </button>
    </div>

    {{-- TAB 1: PROFIL & IDENTITAS KANTOR (FULL WIDTH) --}}
    <div x-show="activeTab === 'profile'" x-cloak class="w-full bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-2.5 pb-4 mb-4 border-b border-slate-100">
            <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading">Data Kantor Notaris & Legalitas</h3>
                <p class="text-xs text-slate-500 mt-0.5">Informasi resmi ini dicantumkan pada bukti transaksi layanan dan koordinasi legal</p>
            </div>
        </div>

        <form method="POST" action="{{ route('notarispanel.settings.update_profile') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Notaris / Pejabat <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('name')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Kantor Notaris / Law Firm <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="office_name" value="{{ old('office_name', $profile->office_name) }}" required 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('office_name')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nomor SK Notaris / Kemenkumham <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="sk_number" value="{{ old('sk_number', $profile->sk_number) }}" required 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('sk_number')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        NPWP Kantor / Notaris <span class="text-slate-400 font-normal text-[11px]">(Opsional)</span>
                    </label>
                    <input type="text" name="npwp" value="{{ old('npwp', $profile->npwp) }}" placeholder="00.000.000.0-000.000" 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('npwp')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kota / Wilayah Kerja <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="city" value="{{ old('city', $profile->city) }}" required placeholder="Contoh: Kota Jakarta Selatan, Surabaya, dsb." 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('city')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        No. WhatsApp / Telepon Resmi <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="phone" value="{{ old('phone', $profile->phone ?? $user->telephone) }}" required 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('phone')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Alamat Kantor Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="office_address" rows="3" required 
                              placeholder="Masukkan alamat lengkap kantor operasional..."
                              class="w-full p-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">{{ old('office_address', $profile->office_address) }}</textarea>
                    @error('office_address')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit" class="h-9 px-5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Perubahan Profil</span>
                </button>
            </div>
        </form>
    </div>

    {{-- TAB 2: REKENING BANK PENCAIRAN (FULL WIDTH) --}}
    <div x-show="activeTab === 'bank'" x-cloak class="w-full bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-2.5 pb-4 mb-4 border-b border-slate-100">
            <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading">Rekening Bank Tujuan Pencairan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pastikan nomor rekening dan nama pemilik sesuai dengan buku rekening agar pencairan lancar</p>
            </div>
        </div>

        <form method="POST" action="{{ route('notarispanel.settings.update_bank') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Bank <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $profile->bank_name) }}" required placeholder="Contoh: BCA, MANDIRI, BNI, BRI, BSI" 
                           class="w-full h-9 px-3 text-xs uppercase rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('bank_name')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nomor Rekening <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $profile->bank_account_number) }}" required placeholder="Contoh: 8735091234" 
                           class="w-full h-9 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('bank_account_number')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Pemilik Rekening (Sesuai Buku Tabungan) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $profile->bank_account_holder) }}" required placeholder="Contoh: Kantor Notaris Hasan SH MKn" 
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('bank_account_holder')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="p-3 rounded-xl bg-amber-50/90 border border-amber-200/80 text-xs text-amber-900 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-[11px] leading-relaxed">
                    <strong class="font-bold text-amber-950">Rekening Tujuan Otomatis:</strong> Pencairan komisi bagi hasil akan ditransfer langsung ke rekening di atas setiap kali Anda mengajukan penarikan di menu Pencairan Komisi.
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit" class="h-9 px-5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Informasi Rekening</span>
                </button>
            </div>
        </form>
    </div>

    {{-- TAB 3: GANTI KATA SANDI (FULL WIDTH) --}}
    <div x-show="activeTab === 'password'" x-cloak class="w-full bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-2.5 pb-4 mb-4 border-b border-slate-100">
            <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading">Perbarui Kata Sandi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Gunakan kata sandi yang aman dengan kombinasi huruf, angka, dan simbol untuk melindungi akses akun</p>
            </div>
        </div>

        <form method="POST" action="{{ route('notarispanel.settings.update_password') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="current_password" required placeholder="Masukkan kata sandi lama Anda"
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('current_password')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kata Sandi Baru <span class="text-slate-400 font-normal text-[11px]">(Min. 8 Karakter)</span> <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter"
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('password')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi kata sandi baru"
                           class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    @error('password_confirmation')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit" class="h-9 px-5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Perbarui Kata Sandi</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
