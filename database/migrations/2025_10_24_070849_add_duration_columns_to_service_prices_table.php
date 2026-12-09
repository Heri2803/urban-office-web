<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migration.
     */
    public function up(): void
    {
        Schema::table('service_prices', function (Blueprint $table) {
            $table->unsignedInteger('duration')
                ->nullable()
                ->after('duration_type');
        });
    }

    /**
     * Batalkan migration.
     */
    public function down(): void
    {
        Schema::table('service_prices', function (Blueprint $table) {
            $table->dropColumn('duration');
        });
    }
};
