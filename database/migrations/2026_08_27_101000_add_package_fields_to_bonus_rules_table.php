<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bonus_rules', function (Blueprint $table) {
            // Pemicu bonus berbasis PAKET (service_category), bukan lagi nominal harga.
            $table->foreignId('service_category_id')->nullable()->after('room_type_trigger')
                ->constrained('service_categories')->nullOnDelete();

            // Tipe bonus eksplisit — menggantikan tebakan isMonthlyBonus().
            $table->enum('bonus_type', ['one_time', 'monthly'])->default('monthly')->after('service_category_id');

            // Kuota per bulan & durasi (untuk tipe monthly) — menggantikan hardcode 4 & 12.
            $table->integer('monthly_quota_hours')->nullable()->after('bonus_hours');
            $table->integer('duration_months')->nullable()->after('monthly_quota_hours');
        });
    }

    public function down(): void
    {
        Schema::table('bonus_rules', function (Blueprint $table) {
            $table->dropForeign(['service_category_id']);
            $table->dropColumn([
                'service_category_id',
                'bonus_type',
                'monthly_quota_hours',
                'duration_months',
            ]);
        });
    }
};
