<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notaris_services', function (Blueprint $table) {
            if (!Schema::hasColumn('notaris_services', 'official_fee')) {
                $table->decimal('official_fee', 15, 2)
                      ->default(0.00)
                      ->after('base_price')
                      ->comment('Biaya resmi wajib PNBP / uji halal / instansi non-komisi (passthrough)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_services', function (Blueprint $table) {
            if (Schema::hasColumn('notaris_services', 'official_fee')) {
                $table->dropColumn('official_fee');
            }
        });
    }
};
