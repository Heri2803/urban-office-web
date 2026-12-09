<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cafe_ingredients')) {
            Schema::table('cafe_ingredients', function (Blueprint $table) {
                if (!Schema::hasColumn('cafe_ingredients', 'purchase_unit')) {
                    $table->string('purchase_unit', 30)->nullable()->after('unit');
                }
                if (!Schema::hasColumn('cafe_ingredients', 'conversion_factor')) {
                    $table->decimal('conversion_factor', 12, 2)->default(1)->after('purchase_unit');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cafe_ingredients')) {
            Schema::table('cafe_ingredients', function (Blueprint $table) {
                if (Schema::hasColumn('cafe_ingredients', 'conversion_factor')) {
                    $table->dropColumn('conversion_factor');
                }
                if (Schema::hasColumn('cafe_ingredients', 'purchase_unit')) {
                    $table->dropColumn('purchase_unit');
                }
            });
        }
    }
};
