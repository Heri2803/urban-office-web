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
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('notaris_service_requests', 'promo_id')) {
                $table->foreignId('promo_id')
                      ->nullable()
                      ->after('discount_sponsor')
                      ->constrained('promos')
                      ->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            if (Schema::hasColumn('notaris_service_requests', 'promo_id')) {
                $table->dropForeign(['promo_id']);
                $table->dropColumn('promo_id');
            }
        });
    }
};
