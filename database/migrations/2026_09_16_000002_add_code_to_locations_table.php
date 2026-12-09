<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('locations', 'code')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->string('code', 10)->nullable()->after('name');
            });
        }

        // Backfill kode default untuk lokasi yang ada
        try {
            DB::table('locations')
                ->where(function ($q) {
                    $q->where('name', 'LIKE', '%Soekarno%')
                      ->orWhere('name', 'LIKE', '%Merr%')
                      ->orWhere('name', 'LIKE', '%Surabaya%');
                })
                ->whereNull('code')
                ->update(['code' => 'SO']);

            // Lokasi lain jika masih null, gunakan 2 huruf pertama dari nama
            $locations = DB::table('locations')->whereNull('code')->get();
            foreach ($locations as $loc) {
                $clean = preg_replace('/[^a-zA-Z]/', '', $loc->name);
                $code = strtoupper(substr($clean, 0, 2)) ?: 'UO';
                DB::table('locations')->where('id', $loc->id)->update(['code' => $code]);
            }
        } catch (\Throwable $e) {
            // Abaikan jika DB belum aktif saat migrasi awal
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('locations', 'code')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }
};
