<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom manajemen cabang untuk halaman Super Admin > Branch Management.
     * Semua nullable / default aman terhadap data cabang yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('address');
            $table->string('phone', 30)->nullable()->after('is_active');
            $table->string('open_time', 5)->nullable()->after('phone');   // format "HH:MM"
            $table->string('close_time', 5)->nullable()->after('open_time');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'phone', 'open_time', 'close_time']);
        });
    }
};
