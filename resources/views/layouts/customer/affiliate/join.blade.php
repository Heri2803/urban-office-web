@extends('layouts.app')

@section('content')
<div class="flex min-h-screen bg-gray-50 mb-12">
    <div class="flex-1 ml-0 md:ml-52 lg:ml-64 xl:ml-64 transition-all duration-300 p-4 sm:p-6 lg:p-8">
        <div class="max-w-4xl mx-auto">

    {{-- Banner Hero --}}
    <div class="relative bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 rounded-3xl p-8 md:p-10 text-white shadow-xl overflow-hidden mb-8">
        <div class="absolute right-0 top-0 w-64 h-64 bg-white/10 rounded-full blur-2xl transform translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
        <div class="relative z-10 max-w-2xl">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/20 backdrop-blur-md text-white mb-3">
                <i class="fa-solid fa-gem mr-1.5 text-amber-200"></i> Program Kemitraan Affiliate
            </span>
            <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight leading-tight">Dapatkan Passive Income dari Setiap Rekomendasi Sewa Kantor</h1>
            <p class="text-orange-100 text-sm md:text-base mt-3 leading-relaxed">
                Bagikan link referral unik Anda ke rekan bisnis, komunitas, atau media sosial. Ketika mereka menyewa Virtual Office, Meeting Room, atau Coworking Space, Anda langsung mendapatkan komisi dari setiap transaksi yang berhasil!
            </p>
            <div class="flex flex-wrap gap-4 mt-6 text-xs text-orange-100 font-medium">
                <div class="flex items-center gap-1.5"><i class="fa-solid fa-bolt text-amber-300"></i> Pendaftaran Instan (Langsung Aktif)</div>
                <div class="flex items-center gap-1.5"><i class="fa-solid fa-link text-amber-300"></i> Link Otomatis (Tanpa Ribet Kode)</div>
                <div class="flex items-center gap-1.5"><i class="fa-solid fa-shield-halved text-amber-300"></i> Payout Transparan via Bukti Transfer</div>
            </div>
        </div>
    </div>

    {{-- Form Registrasi Instan --}}
    <div class="bg-white rounded-3xl border border-gray-200 p-6 md:p-8 shadow-sm">
        <div class="border-b border-gray-100 pb-5 mb-6">
            <h2 class="text-xl font-bold text-gray-900">Formulir Rekening Pencairan Komisi</h2>
            <p class="text-xs text-gray-500 mt-1">Data rekening ini akan digunakan oleh tim Finance Urban Office untuk mentransfer komisi yang berhasil Anda kumpulkan.</p>
        </div>

        @if($errors->any())
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('customer.affiliate.register') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Bank Penerima *</label>
                <select name="bank_name" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:bg-white focus:outline-none transition">
                    <option value="">-- Pilih Bank --</option>
                    <option value="BCA">BCA (Bank Central Asia)</option>
                    <option value="Mandiri">Bank Mandiri</option>
                    <option value="BNI">BNI (Bank Negara Indonesia)</option>
                    <option value="BRI">BRI (Bank Rakyat Indonesia)</option>
                    <option value="BSI">BSI (Bank Syariah Indonesia)</option>
                    <option value="CIMB Niaga">CIMB Niaga</option>
                    <option value="Permata">Bank Permata</option>
                    <option value="Jago">Bank Jago</option>
                    <option value="Seabank">SeaBank</option>
                    <option value="Lainnya">Bank Lainnya</option>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nomor Rekening *</label>
                    <input type="text" 
                           name="bank_account_number" 
                           required 
                           inputmode="numeric" 
                           pattern="[0-9]+"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                           value="{{ old('bank_account_number') }}" 
                           placeholder="Contoh: 1234567890" 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:bg-white focus:outline-none transition font-mono">
                    <p class="text-[11px] text-gray-500 mt-1">Hanya masukkan angka tanpa spasi atau huruf.</p>
                    @error('bank_account_number')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Pemilik Rekening (Sesuai Buku Tabungan) *</label>
                    <input type="text" name="bank_account_holder" required value="{{ old('bank_account_holder', auth()->user()->name) }}" placeholder="Contoh: BUDI SANTOSO" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:bg-white focus:outline-none transition">
                    @error('bank_account_holder')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="p-4 bg-orange-50/60 border border-orange-200/70 rounded-2xl flex items-start gap-3 text-xs text-orange-900">
                <i class="fa-solid fa-circle-info text-orange-600 mt-0.5 text-sm"></i>
                <div class="leading-relaxed">
                    Dengan mendaftar, Anda langsung mendapatkan link referral acak yang aman dan dapat langsung digunakan. Tidak diperlukan waktu tunggu persetujuan (*instant approval*).
                </div>
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full py-3.5 bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm rounded-xl shadow-md shadow-orange-600/20 transition cursor-pointer">
                    <i class="fa-solid fa-rocket mr-2"></i> Aktifkan Akun Affiliate Sekarang
                </button>
            </div>
        </form>
    </div>

    </div>
    </div>
</div>
@endsection
