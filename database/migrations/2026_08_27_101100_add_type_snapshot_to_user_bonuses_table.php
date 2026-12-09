<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_bonuses', function (Blueprint $table) {
            // Snapshot tipe & kuota saat bonus dibuat, agar edit rule di kemudian hari
            // tidak mengubah bonus customer yang sudah terlanjur diberikan, dan logika
            // claim bisa baca langsung tanpa join / tebakan.
            // Default 'one_time' = aman: bonus tanpa paket tidak otomatis membuka logika 12 bulan.
            $table->enum('bonus_type', ['one_time', 'monthly'])->default('one_time')->after('bonus_rule_id');
            $table->integer('monthly_quota_hours')->nullable()->after('bonus_hours_used');
        });
    }

    public function down(): void
    {
        Schema::table('user_bonuses', function (Blueprint $table) {
            $table->dropColumn(['bonus_type', 'monthly_quota_hours']);
        });
    }
};
