<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambah kolom penanda jenis identitas (KTP / SIM / Paspor).
     * Nomor identitasnya tetap disimpan di kolom `nik` yang sudah ada,
     * sehingga tidak ada migrasi data lama & kode existing tetap jalan.
     * Baris lama otomatis dianggap 'ktp' (default) — sesuai perilaku sebelumnya.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('identity_type', 20)
                  ->default('ktp')
                  ->after('nik')
                  ->comment('Jenis identitas pemegang nomor di kolom nik: ktp | sim | passport');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('identity_type');
        });
    }
};
