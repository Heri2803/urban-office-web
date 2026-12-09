@extends('layouts.superadmin')

@section('title', 'Manual Book & Guide Center')
@section('page_title', 'Panduan Penggunaan & Manual Book Super Admin')

@section('content')
<div x-data="{ activeTab: 'workflow' }" class="space-y-6">

    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-xl p-6 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 bg-blue-500/40 text-blue-100 rounded-full text-xs font-semibold uppercase tracking-wider">Super Admin Knowledge Center</span>
                <h1 class="text-2xl md:text-3xl font-extrabold mt-2">📖 Manual Book & Guide System</h1>
                <p class="text-blue-100 text-sm mt-1 max-w-2xl">
                    Panduan lengkap alur kerja (*standard operating procedure*) penginputan data, pengelolaan cabang, pengaturan bagi hasil mitra, hingga penerbitan laporan di panel Super Admin Urban Office.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 bg-white text-blue-700 rounded-lg font-semibold text-sm hover:bg-blue-50 transition shadow">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>
    </div>

    {{-- Navigation Tabs --}}
    <div class="flex items-center gap-2 border-b border-gray-200 overflow-x-auto pb-2">
        <button @click="activeTab = 'workflow'" :class="activeTab === 'workflow' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100'" class="px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">
            🔄 Alur Penginputan Data (Flow)
        </button>
        <button @click="activeTab = 'mitra'" :class="activeTab === 'mitra' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100'" class="px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">
            👥 Panduan Mitra & Bagi Hasil
        </button>
        <button @click="activeTab = 'branches'" :class="activeTab === 'branches' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100'" class="px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">
            🏢 Panduan Cabang (Branches)
        </button>
        <button @click="activeTab = 'rooms'" :class="activeTab === 'rooms' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100'" class="px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">
            🏨 Panduan Room & Produk
        </button>
        <button @click="activeTab = 'users'" :class="activeTab === 'users' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100'" class="px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">
            👥 Panduan Admin Receptionist
        </button>
        <button @click="activeTab = 'reports'" :class="activeTab === 'reports' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100'" class="px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">
            📊 Panduan Laporan & Export
        </button>
    </div>

    {{-- TAB 1: WORKFLOW ALUR PENGINPUTAN --}}
    <div x-show="activeTab === 'workflow'" class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h2 class="text-lg font-bold text-gray-800 mb-2 flex items-center gap-2">
                <span>🔄</span> Alur Standar Penginputan Data Baru (Standard Operating Flow)
            </h2>
            <p class="text-sm text-gray-600 mb-6">
                Saat sistem ingin mendaftarkan cabang atau lokasi baru, gunakan alur bertahap berikut agar seluruh relasi database terhubung dengan presisi:
            </p>

            {{-- Timeline Flow Steps --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 relative">
                {{-- Step 1 --}}
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 relative">
                    <div class="w-8 h-8 bg-blue-600 text-white font-extrabold rounded-full flex items-center justify-center text-sm mb-3">1</div>
                    <h3 class="text-sm font-bold text-gray-900 mb-1">Mitra Management</h3>
                    <p class="text-xs text-gray-600">Daftarkan entitas Mitra/Investor pemilik gedung, isi kontak PIC, NIK/NPWP, rekening bank settlement, & skema % bagi hasil.</p>
                    <div class="mt-3 pt-3 border-t border-blue-200">
                        <span class="text-[11px] font-semibold text-blue-700 bg-blue-100 px-2 py-0.5 rounded">Tabel: mitra</span>
                    </div>
                </div>

                {{-- Step 2 --}}
                <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-5 relative">
                    <div class="w-8 h-8 bg-indigo-600 text-white font-extrabold rounded-full flex items-center justify-center text-sm mb-3">2</div>
                    <h3 class="text-sm font-bold text-gray-900 mb-1">Branch Management</h3>
                    <p class="text-xs text-gray-600">Daftarkan gedung cabang fisik, isi alamat & kota, jam operasional, lalu pilih Mitra pemiliknya (atau pilih <em>Tanpa Mitra</em> jika milik sendiri).</p>
                    <div class="mt-3 pt-3 border-t border-indigo-200">
                        <span class="text-[11px] font-semibold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded">Tabel: locations</span>
                    </div>
                </div>

                {{-- Step 3 --}}
                <div class="bg-purple-50 border border-purple-200 rounded-xl p-5 relative">
                    <div class="w-8 h-8 bg-purple-600 text-white font-extrabold rounded-full flex items-center justify-center text-sm mb-3">3</div>
                    <h3 class="text-sm font-bold text-gray-900 mb-1">Room Management</h3>
                    <p class="text-xs text-gray-600">Setup inventori unit ruangan (Private Office, Coworking, Meeting Room, dll) pada cabang tersebut beserta kapasitas & harga sewanya.</p>
                    <div class="mt-3 pt-3 border-t border-purple-200">
                        <span class="text-[11px] font-semibold text-purple-700 bg-purple-100 px-2 py-0.5 rounded">Tabel: rooms</span>
                    </div>
                </div>

                {{-- Step 4 --}}
                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 relative">
                    <div class="w-8 h-8 bg-emerald-600 text-white font-extrabold rounded-full flex items-center justify-center text-sm mb-3">4</div>
                    <h3 class="text-sm font-bold text-gray-900 mb-1">User Management</h3>
                    <p class="text-xs text-gray-600">Buat akun Admin Receptionist yang ditugaskan menjaga gedung cabang tersebut untuk melayani booking harian di lapangan.</p>
                    <div class="mt-3 pt-3 border-t border-emerald-200">
                        <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">Tabel: users</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 2: PANDUAN MITRA & BAGI HASIL --}}
    <div x-show="activeTab === 'mitra'" x-cloak class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>👥</span> Pengelolaan Mitra & Bagi Hasil (Revenue Share)
            </h2>

            <div class="space-y-3 text-sm text-gray-700">
                <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                    <h4 class="font-bold text-gray-900 mb-1">1. Pengaturan Skema Bagi Hasil (Flat vs Custom Per Tipe Room)</h4>
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Di menu <a href="{{ route('superadmin.mitra.all') }}" class="text-blue-600 font-semibold underline">Mitra Management</a>, Anda bisa memilih 2 jenis skema bagi hasil:
                    </p>
                    <ul class="list-disc list-inside text-xs text-gray-600 mt-2 space-y-1">
                        <li><strong>Flat (Semua Tipe Room):</strong> Persentase sama untuk seluruh transaksi (misal default 70% Hak Mitra / 30% Hak Urban Office).</li>
                        <li><strong>Custom Per Tipe Room:</strong> Membedakan persentase % bagi hasil berdasarkan tipe ruangan (misal: Private Office 70%, Coworking 75%, Meeting Room 65%, Virtual Office 80%).</li>
                    </ul>
                </div>

                <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                    <h4 class="font-bold text-gray-900 mb-1">2. Edit Data Rekening Settlement Mitra</h4>
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Di menu <a href="{{ route('superadmin.mitra.revenue-mitra') }}" class="text-blue-600 font-semibold underline">Revenue Share Report</a>, klik tombol <strong>✏️ Edit Rekening</strong> pada baris Mitra untuk memperbarui Nama Bank, No Rekening, Atas Nama, atau mengubah persentase bagi hasil secara instan.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 3: PANDUAN CABANG --}}
    <div x-show="activeTab === 'branches'" x-cloak class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>🏢</span> Pengelolaan Cabang (Branch Management)
            </h2>

            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 space-y-2">
                <h4 class="font-bold text-gray-900">Perbedaan Cabang Mitra vs Cabang Milik Sendiri (Tanpa Mitra)</h4>
                <p class="text-xs text-gray-600 leading-relaxed">
                    Saat menambah cabang baru di <a href="{{ route('superadmin.branches.all') }}" class="text-blue-600 font-semibold underline">Branch Management</a>:
                </p>
                <ul class="list-disc list-inside text-xs text-gray-600 space-y-1">
                    <li><strong>Memilih Nama Mitra:</strong> Cabang dimiliki oleh Mitra tersebut, dan transaksinya dihitung berdasarkan persentase bagi hasil Mitra.</li>
                    <li><strong>Memilih "Tanpa Mitra":</strong> Cabang adalah lokasi milik sendiri (Pusat Urban Office). 100% omset transaksi masuk ke pengelola pusat tanpa dipotong porsi mitra.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- TAB 4: PANDUAN ROOM --}}
    <div x-show="activeTab === 'rooms'" x-cloak class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>🏨</span> Pengelolaan Room & Produk Layanan
            </h2>

            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 space-y-2">
                <h4 class="font-bold text-gray-900">Manajemen Status Ruangan</h4>
                <p class="text-xs text-gray-600 leading-relaxed">
                    Setiap unit ruangan di <a href="{{ route('superadmin.room-management.all') }}" class="text-blue-600 font-semibold underline">Room Management</a> dapat memiliki status:
                </p>
                <div class="flex flex-wrap gap-2 text-xs pt-1">
                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded font-semibold">Available (Siap Sewa)</span>
                    <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded font-semibold">Occupied (Terisi / Terbooking)</span>
                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded font-semibold">Maintenance (Perbaikan)</span>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 5: PANDUAN ADMIN RECEPTIONIST --}}
    <div x-show="activeTab === 'users'" x-cloak class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>👥</span> Pengelolaan Admin Receptionist (User Management)
            </h2>

            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 space-y-2">
                <h4 class="font-bold text-gray-900">Penugasan Admin Receptionist ke Cabang Spesifik</h4>
                <p class="text-xs text-gray-600 leading-relaxed">
                    Di menu <a href="{{ route('superadmin.user-management.user-manage-all') }}" class="text-blue-600 font-semibold underline">User Management</a>, Super Admin dapat mendaftarkan akun Admin Receptionist, mengosongkan/reset password sementara, serta menentukan cabang lokasi mana yang dikelola oleh Admin tersebut.
                </p>
            </div>
        </div>
    </div>

    {{-- TAB 6: PANDUAN LAPORAN & EXPORT --}}
    <div x-show="activeTab === 'reports'" x-cloak class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>📊</span> Laporan Analytics & Ekspor Spreadsheet Excel
            </h2>

            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 space-y-2">
                <h4 class="font-bold text-gray-900">Cara Ekspor Data ke Excel & PDF</h4>
                <p class="text-xs text-gray-600 leading-relaxed">
                    Seluruh halaman Laporan (Revenue Report, Occupancy Report, Data Mitra, dan Revenue Share) sudah dilengkapi tombol <strong>Export</strong> di pojok kanan atas. Klik tombol tersebut untuk mengunduh laporan spreadsheet CSV/Excel yang dapat dibuka langsung di Microsoft Excel maupun Google Sheets.
                </p>
            </div>
        </div>
    </div>

</div>
@endsection
