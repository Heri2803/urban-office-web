<?php

namespace Database\Seeders;

use App\Constants\NotarisConstants;
use App\Models\NotarisService;
use Illuminate\Database\Seeder;

class NotarisServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            // ==========================================
            // 1. PAKET BUNDLING (VO + LEGALITAS)
            // ==========================================
            [
                'code'           => 'perorangan_vo',
                'name'           => 'Perusahaan Perorangan + Virtual Office',
                'category'       => NotarisConstants::CATEGORY_BUNDLING,
                'description'    => 'Paket sewa alamat kantor Virtual Office 1 tahun plus pendaftaran PT Perorangan resmi Kemenkumham, NIB OSS, dan NPWP Badan.',
                'base_price'     => 3500000.00,
                'estimated_days' => 7,
                'required_docs'  => ['KTP Pendiri', 'NPWP Pendiri', 'Pilihan Nama Perusahaan'],
                'is_active'      => true,
                'sort_order'     => 1,
            ],
            [
                'code'           => 'pendirian_pt_vo',
                'name'           => 'Pendirian PT + Virtual Office',
                'category'       => NotarisConstants::CATEGORY_BUNDLING,
                'description'    => 'Paket lengkap pendirian PT (Akta Notaris, SK Menkumham, NIB OSS, NPWP Badan) plus sewa alamat Virtual Office 1 tahun.',
                'base_price'     => 9000000.00,
                'estimated_days' => 14,
                'required_docs'  => ['KTP & NPWP Pengurus (Direktur & Komisaris)', 'KK Penanggung Jawab', '3 Pilihan Nama PT', 'Bidang Usaha (KBLI)'],
                'is_active'      => true,
                'sort_order'     => 2,
            ],
            [
                'code'           => 'pendirian_cv_vo',
                'name'           => 'Pendirian CV + Virtual Office',
                'category'       => NotarisConstants::CATEGORY_BUNDLING,
                'description'    => 'Paket pendirian CV resmi (Akta Notaris, SK Kemenkumham, NIB, NPWP) plus sewa alamat Virtual Office 1 tahun.',
                'base_price'     => 6000000.00,
                'estimated_days' => 10,
                'required_docs'  => ['KTP & NPWP Sekutu Aktif & Pasif', '3 Pilihan Nama CV', 'Bidang Usaha (KBLI)'],
                'is_active'      => true,
                'sort_order'     => 3,
            ],
            [
                'code'           => 'pendirian_pma_vo',
                'name'           => 'Pendirian PT PMA (Asing) + Virtual Office',
                'category'       => NotarisConstants::CATEGORY_BUNDLING,
                'description'    => 'Paket pendirian Penanaman Modal Asing (PMA) lengkap dengan izin investasi BKPM/OSS, Akta, SK, dan sewa alamat Virtual Office.',
                'base_price'     => 25000000.00,
                'estimated_days' => 30,
                'required_docs'  => ['Paspor / Kitas Direksi WNA', 'KTP/NPWP Mitra WNI (jika ada)', 'Dokumen Induk Perusahaan Asing'],
                'is_active'      => true,
                'sort_order'     => 4,
            ],

            // ==========================================
            // 2. PERIZINAN BERUSAHA KHUSUS (HALAL, PIRT, BPOM, NIB)
            // ==========================================
            [
                'code'           => 'sertifikasi_halal',
                'name'           => 'Sertifikasi Halal (BPJPH / LPH)',
                'category'       => NotarisConstants::CATEGORY_PERIZINAN,
                'description'    => 'Pengurusan Sertifikasi Halal resmi via SIHALAL BPJPH, pendampingan audit Lembaga Pemeriksa Halal (LPH), sidang fatwa MUI hingga terbit sertifikat halal.',
                'base_price'     => 3500000.00,
                'estimated_days' => 21,
                'required_docs'  => ['KTP Pemilik', 'NIB OSS', 'Daftar Produk & Bahan Baku', 'Alur Proses Produksi', 'Penyelia Halal'],
                'is_active'      => true,
                'sort_order'     => 5,
            ],
            [
                'code'           => 'izin_pirt',
                'name'           => 'Izin Edar PIRT (Dinas Kesehatan / OSS)',
                'category'       => NotarisConstants::CATEGORY_PERIZINAN,
                'description'    => 'Pengurusan izin Pangan Industri Rumah Tangga (PIRT), bimbingan Penyuluhan Keamanan Pangan (PKP), dan penerbitan SPP-PIRT resmi.',
                'base_price'     => 2000000.00,
                'estimated_days' => 14,
                'required_docs'  => ['KTP Pemohon', 'NIB', 'Desain Rancangan Label Kemasan', 'Foto Lokasi/Tempat Produksi'],
                'is_active'      => true,
                'sort_order'     => 6,
            ],
            [
                'code'           => 'izin_bpom',
                'name'           => 'Izin Edar BPOM (MD / TR / NA)',
                'category'       => NotarisConstants::CATEGORY_PERIZINAN,
                'description'    => 'Pendaftaran e-BPOM untuk produk pangan olahan, kosmetik, atau obat tradisional lokal/impor sampai terbit nomor izin edar BPOM.',
                'base_price'     => 12000000.00,
                'estimated_days' => 45,
                'required_docs'  => ['NIB & Izin Usaha', 'Akta Pendirian Badan Usaha', 'Hasil Uji Laboratorium Terakreditasi', 'Denah Fasilitas Produksi'],
                'is_active'      => true,
                'sort_order'     => 7,
            ],
            [
                'code'           => 'nib_oss',
                'name'           => 'Pengurusan NIB (Nomor Induk Berusaha OSS-RBA)',
                'category'       => NotarisConstants::CATEGORY_PERIZINAN,
                'description'    => 'Pembuatan atau perubahan akun OSS-RBA, penyesuaian kode KBLI 2020, dan penerbitan NIB standar berisiko resmi.',
                'base_price'     => 1000000.00,
                'estimated_days' => 5,
                'required_docs'  => ['KTP & NPWP Pemohon', 'Akta & SK Pendirian (jika Badan Usaha)', 'Deskripsi Kegiatan Usaha'],
                'is_active'      => true,
                'sort_order'     => 8,
            ],

            // ==========================================
            // 3. AKTA & LEGALITAS PERUSAHAAN (STANDALONE)
            // ==========================================
            [
                'code'           => 'perizinan_perubahan',
                'name'           => 'Perubahan Akta & Perizinan Perusahaan',
                'category'       => NotarisConstants::CATEGORY_AKTA,
                'description'    => 'Jasa perubahan anggaran dasar PT/CV: perubahan direksi/komisaris, pemindahan alamat, penambahan modal, atau perubahan pemegang saham.',
                'base_price'     => 4000000.00,
                'estimated_days' => 14,
                'required_docs'  => ['Akta Pendirian & Akta Terakhir', 'SK Menkumham Terakhir', 'KTP & NPWP Pengurus Baru & Lama', 'Notulen RUPS'],
                'is_active'      => true,
                'sort_order'     => 9,
            ],
            [
                'code'           => 'skdu',
                'name'           => 'Surat Keterangan Domisili Usaha (SKDU)',
                'category'       => NotarisConstants::CATEGORY_SURAT,
                'description'    => 'Penerbitan surat domisili resmi pengelola gedung untuk kebutuhan perbankan, perizinan, dan perpajakan perusahaan.',
                'base_price'     => 500000.00,
                'estimated_days' => 2,
                'required_docs'  => ['KTP Direktur', 'Akta PT/CV', 'Nomor Kontrak VO'],
                'is_active'      => true,
                'sort_order'     => 10,
            ],
            [
                'code'           => 'legalisasi',
                'name'           => 'Legalisasi & Waarmerking Dokumen',
                'category'       => NotarisConstants::CATEGORY_DOKUMEN,
                'description'    => 'Legalisasi tanda tangan di hadapan notaris atau waarmerking (pencatatan berkas perjanjian/surat kuasa di buku khusus notaris).',
                'base_price'     => 350000.00,
                'estimated_days' => 2,
                'required_docs'  => ['Dokumen Asli yang akan Divalidasi', 'KTP Pihak yang Menandatangani'],
                'is_active'      => true,
                'sort_order'     => 11,
            ],
            [
                'code'           => 'pajak_akunting',
                'name'           => 'Jasa Pembukuan & Laporan Pajak Perusahaan',
                'category'       => NotarisConstants::CATEGORY_PAJAK,
                'description'    => 'Pendampingan laporan SPT Masa bulanan, e-Faktur PPh/PPN, dan penyusunan laporan keuangan akuntansi tahunan.',
                'base_price'     => 1500000.00,
                'estimated_days' => 7,
                'required_docs'  => ['NPWP Badan', 'Rekening Koran 3 Bulan Terakhir', 'Faktur Pajak / Rekap Penjualan'],
                'is_active'      => true,
                'sort_order'     => 12,
            ],
        ];

        foreach ($services as $service) {
            NotarisService::updateOrCreate(
                ['code' => $service['code']],
                $service
            );
        }
    }
}
