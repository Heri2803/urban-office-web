<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notaris_services')) {
            return;
        }

        $now = now();
        $hasManualFlag = Schema::hasColumn('notaris_services', 'show_in_manual_invoice');

        $services = [
            [
                'code'           => 'pengurusan_domisili',
                'name'           => 'Pengurusan Domisili',
                'category'       => 'perizinan',
                'description'    => 'Jasa pengurusan surat keterangan / kelengkapan domisili usaha.',
                'base_price'     => 500000,
                'official_fee'   => 0,
                'estimated_days' => 5,
                'required_docs'  => json_encode(['KTP & NPWP Penanggung Jawab', 'Akta / Legalitas Usaha', 'Dokumen Kontrak Sewa']),
                'sort_order'     => 12,
            ],
            [
                'code'           => 'perubahan_npwp',
                'name'           => 'Perubahan NPWP',
                'category'       => 'perizinan',
                'description'    => 'Jasa pengurusan pembaruan / perubahan data NPWP perusahaan atau domisili pajak.',
                'base_price'     => 1000000,
                'official_fee'   => 0,
                'estimated_days' => 7,
                'required_docs'  => json_encode(['NPWP Lama & SKT Pajak', 'Akta & SK Kemenkumham Terbaru', 'KTP & NPWP Direksi']),
                'sort_order'     => 13,
            ],
        ];

        foreach ($services as $svc) {
            $payload = array_merge($svc, [
                'is_active'  => true,
                'updated_at' => $now,
            ]);

            if ($hasManualFlag) {
                $payload['show_in_manual_invoice'] = true;
            }

            $exists = DB::table('notaris_services')->where('code', $svc['code'])->exists();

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
    }

    public function down(): void
    {
        if (! Schema::hasTable('notaris_services')) {
            return;
        }

        DB::table('notaris_services')
            ->whereIn('code', ['pengurusan_domisili', 'perubahan_npwp'])
            ->delete();
    }
};
