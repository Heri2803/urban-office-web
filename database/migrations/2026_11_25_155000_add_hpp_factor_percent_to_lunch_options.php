<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lunch_options') && !Schema::hasColumn('lunch_options', 'hpp_factor_percent')) {
            Schema::table('lunch_options', function (Blueprint $table) {
                $table->decimal('hpp_factor_percent', 5, 2)->default(0)->after('price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lunch_options') && Schema::hasColumn('lunch_options', 'hpp_factor_percent')) {
            Schema::table('lunch_options', function (Blueprint $table) {
                $table->dropColumn('hpp_factor_percent');
            });
        }
    }
};
