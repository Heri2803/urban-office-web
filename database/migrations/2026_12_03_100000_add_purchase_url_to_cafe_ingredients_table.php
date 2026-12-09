<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cafe_ingredients') && !Schema::hasColumn('cafe_ingredients', 'purchase_url')) {
            Schema::table('cafe_ingredients', function (Blueprint $table) {
                $table->string('purchase_url', 500)->nullable()->after('low_stock_threshold');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cafe_ingredients') && Schema::hasColumn('cafe_ingredients', 'purchase_url')) {
            Schema::table('cafe_ingredients', function (Blueprint $table) {
                $table->dropColumn('purchase_url');
            });
        }
    }
};
