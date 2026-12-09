@extends('layouts.mitrapanel')

@section('title', 'PKS Kemitraan & Dokumen Legal')
@section('page-title', 'PKS & Dokumen Legal')
@section('page-subtitle', 'Arsip perjanjian kerja sama resmi antara Urban Office dan Mitra Pemilik Gedung')

@push('styles')
<style>
    [x-cloak] { display: none !important; }
    .badge-active { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .badge-addendum { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
</style>
@endpush

@section('content')
<div class="space-y-4 md:space-y-6" x-data="pksData()" x-cloak>

    {{-- TOP BAR: Header & Status --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-blue-600/20 text-xl sm:text-2xl shrink-0">
                📜
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-slate-900">PKS Kemitraan & Dokumen Legal</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                        ● {{ $summary['pks_status'] }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Arsip perjanjian kerja sama resmi antara Urban Office dan Mitra Pemilik Properti</p>
            </div>
        </div>
    </div>

    {{-- 1. PARTNERSHIP OVERVIEW METRIC CARDS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        
        <!-- Status PKS -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 truncate">Status PKS</span>
                <span class="text-base">🛡️</span>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black text-emerald-700 leading-tight">{{ $summary['pks_status'] }}</div>
                <p class="text-xs text-slate-500 mt-1">Berlaku s/d <strong class="text-slate-700">{{ $summary['pks_end_date'] }}</strong></p>
            </div>
        </div>

        <!-- Durasi Kontrak -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-4 text-white shadow-md shadow-blue-600/20 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-100 truncate">Durasi Kontrak</span>
                <span class="text-base">📅</span>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black leading-tight">{{ $summary['duration_label'] }}</div>
                <p class="text-xs text-blue-100 mt-1 font-medium">{{ $summary['remaining_label'] }}</p>
            </div>
        </div>

        <!-- Bagi Hasil Disepakati (Skema VO 40% & Fisik 80%) -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 truncate">Bagi Hasil Mitra</span>
                <span class="text-base">🤝</span>
            </div>
            <div class="mt-2">
                <div class="text-base sm:text-lg font-black text-orange-600 leading-tight">40% VO • 80% Fisik</div>
                <p class="text-xs text-slate-500 mt-1">Porsi Hak Mitra Pemilik Properti</p>
            </div>
        </div>

        <!-- Total Dokumen Legal -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 truncate">Total Dokumen</span>
                <span class="text-base">📑</span>
            </div>
            <div class="mt-2">
                <div class="text-lg sm:text-xl font-black text-slate-900 leading-tight">{{ $summary['total_documents'] }} Berkas</div>
                <p class="text-xs text-slate-500 mt-1 truncate">1 PKS Utama + {{ count($addendums) }} Addendum</p>
            </div>
        </div>

    </div>

    {{-- SECTION KHUSUS: PENJELASAN PRODUK BAGI HASIL (VO 40% VS FISIK 80%) --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-orange-100 flex items-center justify-center text-orange-600 text-base shrink-0">
                    💡
                </span>
                <div>
                    <h3 class="text-xs sm:text-sm font-black text-slate-900">Klasifikasi Pembagian Bagi Hasil Per Kategori Layanan (Pasal 2 PKS)</h3>
                    <p class="text-[11px] text-slate-500">Klausul pembagian hasil disepakati berdasarkan jenis produk dan pemanfaatan fasilitas ruang fisik gedung</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200 self-start lg:self-auto">
                Skema Resmi PKS
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
            <!-- 40% Virtual Office -->
            <div class="bg-orange-50/60 rounded-xl p-3.5 border border-orange-200/80 flex items-start gap-3">
                <span class="text-2xl p-2 rounded-xl bg-white text-orange-600 shadow-sm border border-orange-100 shrink-0">💼</span>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h4 class="font-black text-xs sm:text-sm text-slate-900">Virtual Office</h4>
                        <span class="px-2 py-0.5 rounded-lg bg-orange-500 text-white font-extrabold text-[11px] shadow-sm">
                            40% Hak Mitra
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug">
                        Meliputi sewa alamat kantor bisnis resmi, legalitas domisili usaha (PKP/Non-PKP), resepsionis, serta penanganan surat & paket.
                    </p>
                </div>
            </div>

            <!-- 80% Layanan Fisik & Fasilitas Gedung -->
            <div class="bg-emerald-50/60 rounded-xl p-3.5 border border-emerald-200/80 flex items-start gap-3">
                <span class="text-2xl p-2 rounded-xl bg-white text-emerald-600 shadow-sm border border-emerald-100 shrink-0">🏢</span>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h4 class="font-black text-xs sm:text-sm text-slate-900">Layanan Fisik & Fasilitas Gedung</h4>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white font-extrabold text-[11px] shadow-sm">
                            80% Hak Mitra
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-snug">
                        Meliputi <strong>Private Office</strong> (ruang kantor dedicated), <strong>Meeting Room</strong> (small/big), <strong>Event Space</strong>, <strong>Coworking Space</strong>, <strong>Sharing Room</strong>, dan fasilitas operasional gedung.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. DOKUMEN UTAMA (FEATURED PKS CARD - HIGH CONTRAST) --}}
    <div class="bg-white rounded-2xl p-5 sm:p-6 border-2 border-slate-200 shadow-sm relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 relative z-10">
            
            <div class="space-y-3 max-w-2xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-orange-500 text-white shadow-sm">
                        Dokumen Perjanjian Utama
                    </span>
                    <span class="text-xs font-mono font-bold text-slate-800 bg-slate-100 px-2.5 py-0.5 rounded-lg border border-slate-300">
                        No: {{ $pksUtama->document_number }}
                    </span>
                </div>
                
                <h2 class="text-base sm:text-xl font-black text-slate-950 leading-snug">
                    {{ $pksUtama->title }}
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold tracking-wider">Pihak Pertama (Pengelola):</span>
                        <strong class="text-slate-900 text-xs sm:text-sm font-bold block mt-0.5">PT Urban Office Indonesia</strong>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold tracking-wider">Pihak Kedua (Pemilik Properti):</span>
                        <strong class="text-orange-600 text-xs sm:text-sm font-bold block mt-0.5">{{ $mitra->nama_lengkap_ktp ?? auth()->user()->name }}</strong>
                    </div>
                    <div class="col-span-1 sm:col-span-2 bg-slate-50 p-3 rounded-xl border border-slate-200 flex items-center justify-between">
                        <div>
                            <span class="text-slate-500 text-[10px] uppercase font-bold">Masa Berlaku:</span>
                            <strong class="text-emerald-700 font-bold ml-1">{{ $pksUtama->start_date ? \Carbon\Carbon::parse($pksUtama->start_date)->format('d M Y') : '15 Agu 2024' }} s/d {{ $pksUtama->end_date ? \Carbon\Carbon::parse($pksUtama->end_date)->format('d M Y') : '14 Agu 2029' }}</strong>
                        </div>
                        <span class="text-xs font-bold text-slate-700 bg-slate-200 px-2.5 py-0.5 rounded-full">5 Tahun</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row lg:flex-col gap-2 shrink-0 justify-center">
                <button @click="openPreviewModal('{{ $pksUtama->title }}', '{{ $pksUtama->document_number }}', '{{ $summary['pks_end_date'] }}')" 
                        class="px-5 py-3 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-black transition flex items-center justify-center gap-2 shadow-lg shadow-orange-500/20">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    Preview Pasal Dokumen
                </button>
            </div>

        </div>
    </div>

    {{-- 3. DAFTAR ADDENDUM DOKUMEN --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/70">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Arsip Addendum & Dokumen Pelengkap</h3>
                <p class="text-xs text-slate-500">Perubahan ketentuan kerja sama dan penambahan kapasitas gedung</p>
            </div>
            <span class="text-xs bg-slate-200 text-slate-800 font-bold px-3 py-1 rounded-lg self-start sm:self-auto">
                {{ count($addendums) }} Addendum Berlaku
            </span>
        </div>

        <!-- Mobile View -->
        <div class="block md:hidden p-3 space-y-3">
            @forelse($addendums as $add)
                <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h4 class="font-bold text-xs text-slate-900">{{ $add->title }}</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold badge-addendum">Addendum</span>
                            </div>
                            <span class="text-[11px] text-slate-600 font-mono mt-0.5 block">No: {{ $add->document_number }}</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600">{{ $add->description }}</p>
                    <div class="pt-2 border-t border-slate-100 flex justify-between items-center text-xs text-slate-500">
                        <span>Status: <strong class="text-emerald-700">Aktif & Mengikat</strong></span>
                        <button @click="openPreviewModal('{{ $add->title }}', '{{ $add->document_number }}', '{{ $add->start_date ? \Carbon\Carbon::parse($add->start_date)->format('d M Y') : '-' }}')" class="text-blue-600 font-bold hover:underline">Preview →</button>
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-slate-400 text-xs">Belum ada addendum terdaftar.</div>
            @endforelse
        </div>

        <!-- Desktop View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-700 text-xs uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Nama Dokumen</th>
                        <th class="py-3.5 px-4">Nomor Dokumen</th>
                        <th class="py-3.5 px-4">Tanggal Efektif</th>
                        <th class="py-3.5 px-4">Keterangan / Pokok Perubahan</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($addendums as $add)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-4 font-semibold text-slate-900 flex items-center gap-2">
                                <span class="text-lg">📄</span>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $add->title }}</div>
                                    <div class="text-xs text-slate-400 font-normal">Berkas Legalitas Resmi</div>
                                </div>
                            </td>
                            <td class="py-4 px-4 font-mono text-xs text-slate-800 font-bold">{{ $add->document_number }}</td>
                            <td class="py-4 px-4 text-slate-700">{{ $add->start_date ? \Carbon\Carbon::parse($add->start_date)->format('d M Y') : '-' }}</td>
                            <td class="py-4 px-4 text-xs text-slate-600">{{ $add->description }}</td>
                            <td class="py-4 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold badge-active">Berlaku</span>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <button @click="openPreviewModal('{{ $add->title }}', '{{ $add->document_number }}', '{{ $add->start_date ? \Carbon\Carbon::parse($add->start_date)->format('d M Y') : '-' }}')" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 transition">
                                    Preview
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 text-xs">Belum ada addendum terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

    {{-- MODAL PREVIEW DOKUMEN LEGAL (VIRTUAL READER) --}}
    <div x-show="showPreviewModal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
        <div @click.outside="showPreviewModal = false" class="bg-white rounded-2xl max-w-2xl w-full p-5 sm:p-6 space-y-4 shadow-2xl relative max-h-[90vh] flex flex-col">
            
            <div class="flex justify-between items-center border-b border-slate-200 pb-3">
                <div>
                    <h3 class="font-bold text-base text-slate-900" x-text="previewTitle"></h3>
                    <p class="text-xs text-slate-500" x-text="previewSubtitle"></p>
                </div>
                <button @click="showPreviewModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 text-lg">✕</button>
            </div>

            <div class="overflow-y-auto space-y-4 p-4 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-800 leading-relaxed font-serif flex-1">
                <div class="text-center pb-3 border-b border-slate-200 font-sans">
                    <h4 class="font-bold text-sm text-slate-900 uppercase tracking-wide">PERJANJIAN KERJA SAMA KEMITRAAN</h4>
                    <p class="text-xs text-slate-500 mt-0.5">PENGELOLAAN SERVICED OFFICE & COWORKING SPACE</p>
                </div>

                <div>
                    <strong class="font-sans font-bold text-slate-900 block mb-1">PASAL 1 — OBJEK PERJANJIAN</strong>
                    <p>Pihak Kedua menyerahkan hak pengelolaan operasional ruang fisik properti gedung kepada Pihak Pertama untuk perkantoran bersama, meeting room, event space, dan penyediaan alamat virtual office.</p>
                </div>

                <div>
                    <strong class="font-sans font-bold text-slate-900 block mb-1">PASAL 2 — PEMBAGIAN HASIL (REVENUE SHARE)</strong>
                    <p>Hasil kotor penerimaan transaksi sewa lunas (Gross Revenue) dibagi berdasarkan kategori produk sebagai berikut:</p>
                    <ul class="list-disc pl-5 mt-1 space-y-1">
                        <li><strong>Layanan Virtual Office:</strong> <strong>40%</strong> untuk Pihak Kedua (Mitra) dan <strong>60%</strong> untuk Pihak Pertama (Urban Office).</li>
                        <li><strong>Layanan Fisik & Fasilitas Gedung (Private Office, Meeting Room, Event Space, Coworking & Sharing Room):</strong> <strong>80%</strong> untuk Pihak Kedua (Mitra) dan <strong>20%</strong> untuk Pihak Pertama (Urban Office).</li>
                    </ul>
                    <p class="mt-2">Pembayaran hak bagi hasil dilakukan paling lambat tanggal 5 (lima) setiap bulannya atau via pengajuan penarikan dana (Withdraw) resmi oleh Pihak Kedua.</p>
                </div>

                <div>
                    <strong class="font-sans font-bold text-slate-900 block mb-1">PASAL 3 — JANGKA WAKTU & PERPANJANGAN</strong>
                    <p>Perjanjian ini berlaku untuk jangka waktu 5 (lima) tahun terhitung sejak tanggal penandatanganan dan dapat diperpanjang atas kesepakatan tertulis kedua belah pihak.</p>
                </div>

                <div class="pt-4 border-t border-slate-200 text-center text-xs text-slate-500 font-sans italic">
                    [Dokumen Resmi Ditandatangani Secara Elektronik & Bermeterai Sah]
                </div>
            </div>

            <div class="pt-2 flex gap-2">
                <button @click="showPreviewModal = false" class="w-full py-2.5 bg-slate-900 text-white font-bold rounded-xl text-xs hover:bg-slate-800 transition">Tutup Dokumen</button>
            </div>

        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function pksData() {
    return {
        showPreviewModal: false,
        previewTitle: 'Preview Dokumen',
        previewSubtitle: '',

        openPreviewModal(title, docNo, date) {
            this.previewTitle = title;
            this.previewSubtitle = 'Nomor: ' + docNo + ' • Berlaku: ' + date;
            this.showPreviewModal = true;
        }
    };
}
</script>
@endpush