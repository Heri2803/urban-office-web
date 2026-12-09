<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notaris_services')) {
            return;
        }

        if (! Schema::hasColumn('notaris_services', 'show_in_manual_invoice')) {
            Schema::table('notaris_services', function (Blueprint $table) {
                $table->boolean('show_in_manual_invoice')
                    ->default(false)
                    ->after('is_active');
                $table->index(['is_active', 'show_in_manual_invoice'], 'idx_ns_active_manual');
            });
        }

        $now = now();

        $officialServices = [
            [
                'code'                   => 'pendirian_pt_badan_lt_1m',
                'name'                   => 'Pendirian PT Badan (Modal Dasar < Rp 1 Miliar)',
                'category'               => 'akta',
                'description'            => 'Jasa pendirian PT Badan dengan modal dasar di bawah Rp 1 Miliar (Akta Notaris & SK Kemenkumham).',
                'base_price'             => 3800000,
                'official_fee'           => 0,
                'estimated_days'         => 14,
                'required_docs'          => json_encode(['KTP & NPWP Pendiri/Pengurus', 'Nama Perusahaan (min. 3 suku kata)', 'KBLI & Alamat Domisili']),
                'sort_order'             => 1,
            ],
            [
                'code'                   => 'pendirian_pt_badan_gt_1m',
                'name'                   => 'Pendirian PT Badan (Modal Dasar > Rp 1 Miliar)',
                'category'               => 'akta',
                'description'            => 'Jasa pendirian PT Badan dengan modal dasar di atas Rp 1 Miliar (Akta Notaris & SK Kemenkumham).',
                'base_price'             => 5300000,
                'official_fee'           => 0,
                'estimated_days'         => 14,
                'required_docs'          => json_encode(['KTP & NPWP Pendiri/Pengurus', 'Nama Perusahaan (min. 3 suku kata)', 'KBLI & Alamat Domisili']),
                'sort_order'             => 2,
            ],
            [
                'code'                   => 'pendirian_pt_perorangan_akta',
                'name'                   => 'Pendirian PT Perorangan & Akta Pernyataan',
                'category'               => 'akta',
                'description'            => 'Pendirian PT Perorangan lengkap dengan Akta Pernyataan Notaris dan Sertifikat Pendirian Kemenkumham.',
                'base_price'             => 2300000,
                'official_fee'           => 0,
                'estimated_days'         => 7,
                'required_docs'          => json_encode(['KTP & NPWP Pendiri', 'Alamat Email & Nomor HP Aktif', 'KBLI & Alamat Usaha']),
                'sort_order'             => 3,
            ],
            [
                'code'                   => 'pendirian_pt_perorangan_non_akta',
                'name'                   => 'Pendirian PT Perorangan tanpa Akta',
                'category'               => 'akta',
                'description'            => 'Pendaftaran PT Perorangan resmi Kemenkumham tanpa Akta Notaris.',
                'base_price'             => 1000000,
                'official_fee'           => 0,
                'estimated_days'         => 5,
                'required_docs'          => json_encode(['KTP & NPWP Pendiri', 'Alamat Email & Nomor HP Aktif', 'KBLI & Alamat Usaha']),
                'sort_order'             => 4,
            ],
            [
                'code'                   => 'perubahan_pt_perorangan',
                'name'                   => 'Perubahan PT Perorangan',
                'category'               => 'akta',
                'description'            => 'Pengurusan perubahan data PT Perorangan pada sistem AHU Kemenkumham.',
                'base_price'             => 950000,
                'official_fee'           => 0,
                'estimated_days'         => 7,
                'required_docs'          => json_encode(['Sertifikat & Akun AHU PT Perorangan', 'KTP & NPWP Pemilik', 'Rincian Perubahan']),
                'sort_order'             => 5,
            ],
            [
                'code'                   => 'pendirian_cv',
                'name'                   => 'Pendirian CV',
                'category'               => 'akta',
                'description'            => 'Jasa pendirian Commanditaire Vennootschap (CV) lengkap dengan Akta Notaris & SKT Kemenkumham.',
                'base_price'             => 2800000,
                'official_fee'           => 0,
                'estimated_days'         => 10,
                'required_docs'          => json_encode(['KTP & NPWP Sekutu Aktif & Pasif', 'KBLI & Alamat Domisili']),
                'sort_order'             => 6,
            ],
            [
                'code'                   => 'perubahan_cv',
                'name'                   => 'Perubahan CV',
                'category'               => 'akta',
                'description'            => 'Pembuatan Akta Perubahan CV dan pelaporan SKT Kemenkumham.',
                'base_price'             => 2300000,
                'official_fee'           => 0,
                'estimated_days'         => 10,
                'required_docs'          => json_encode(['Akta Pendirian CV & SKT', 'KTP & NPWP Pengurus', 'Rincian Perubahan']),
                'sort_order'             => 7,
            ],
            [
                'code'                   => 'pendirian_pt_pma',
                'name'                   => 'PT PMA (Min. Modal Rp 10 Miliar)',
                'category'               => 'akta',
                'description'            => 'Pendirian PT Penanaman Modal Asing (PT PMA) dengan ketentuan modal minimal Rp 10 Miliar.',
                'base_price'             => 8000000,
                'official_fee'           => 0,
                'estimated_days'         => 21,
                'required_docs'          => json_encode(['Paspor/KTP & NPWP Pemegang Saham/Pengurus', 'Struktur Modal (Min. Rp 10 Miliar)', 'KBLI & Domisili']),
                'sort_order'             => 8,
            ],
            [
                'code'                   => 'penerbitan_nib',
                'name'                   => 'Penerbitan NIB',
                'category'               => 'perizinan',
                'description'            => 'Pendaftaran & penerbitan Nomor Induk Berusaha (NIB) resmi melalui sistem OSS-RBA.',
                'base_price'             => 850000,
                'official_fee'           => 0,
                'estimated_days'         => 3,
                'required_docs'          => json_encode(['Akta & SK / Sertifikat Pendirian', 'NPWP Badan/Perorangan', 'Data KBLI & Email OSS']),
                'sort_order'             => 9,
            ],
            [
                'code'                   => 'perubahan_pt_kbli_kedudukan',
                'name'                   => 'Perubahan PT (KBLI, Kedudukan)',
                'category'               => 'akta',
                'description'            => 'Akta Perubahan Anggaran Dasar PT untuk penyesuaian KBLI atau pindah kedudukan domisili perusahaan.',
                'base_price'             => 4500000,
                'official_fee'           => 0,
                'estimated_days'         => 14,
                'required_docs'          => json_encode(['Akta Pendirian & Perubahan Terakhir beserta SK', 'NPWP Perusahaan', 'KTP Direksi & Rincian KBLI/Kedudukan Baru']),
                'sort_order'             => 10,
            ],
            [
                'code'                   => 'perubahan_pt_pengurus_saham_alamat',
                'name'                   => 'Perubahan PT (Pengangkatan, Pengurus, Jual Beli Saham, Alamat Lengkap)',
                'category'               => 'akta',
                'description'            => 'Akta Perubahan Data Perseroan PT untuk pengangkatan pengurus, jual beli saham, dan perubahan alamat lengkap.',
                'base_price'             => 3500000,
                'official_fee'           => 0,
                'estimated_days'         => 14,
                'required_docs'          => json_encode(['Akta Pendirian & Perubahan Terakhir beserta SK', 'KTP & NPWP Direksi/Komisaris/Pemegang Saham', 'Berita Acara RUPS / Sirkuler']),
                'sort_order'             => 11,
            ],
        ];

        foreach ($officialServices as $svc) {
            $exists = DB::table('notaris_services')->where('code', $svc['code'])->exists();

            $payload = array_merge($svc, [
                'is_active'              => true,
                'show_in_manual_invoice' => true,
                'updated_at'             => $now,
            ]);

            if ($exists) {
                DB::table('notaris_services')->where('code', $svc['code'])->update($payload);
            } else {
                DB::table('notaris_services')->insert(array_merge($payload, [
                    'service_price_id' => null,
                    'notaris_fee'      => null,
                    'created_at'       => $now,
                ]));
            }
        }

        // Nonaktifkan data dummy & item generik lama yang telah digantikan secara spesifik
        DB::table('notaris_services')
            ->whereIn('code', ['Perbaikan Jalan', 'nib_oss', 'perizinan_perubahan'])
            ->update([
                'is_active'              => false,
                'show_in_manual_invoice' => false,
                'updated_at'             => $now,
            ]);

        // Paket bundling VO+Legalitas lama tetap di /legalitas namun tidak menduplikasi dropdown Invoice Manual
        DB::table('notaris_services')
            ->whereIn('code', ['perorangan_vo', 'pendirian_pt_vo', 'pendirian_cv_vo', 'pendirian_pma_vo'])
            ->update([
                'show_in_manual_invoice' => false,
                'updated_at'             => $now,
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('notaris_services')) {
            return;
        }

        if (Schema::hasColumn('notaris_services', 'show_in_manual_invoice')) {
            Schema::table('notaris_services', function (Blueprint $table) {
                $table->dropIndex('idx_ns_active_manual');
                $table->dropColumn('show_in_manual_invoice');
            });
        }
    }
};
