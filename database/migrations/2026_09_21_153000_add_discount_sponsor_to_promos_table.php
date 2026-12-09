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
        Schema::table('promos', function (Blueprint $table) {
            if (!Schema::hasColumn('promos', 'discount_sponsor')) {
                $table->enum('discount_sponsor', ['urban', 'notaris'])
                      ->default('urban')
                      ->after('discount_type')
                      ->comment('urban=disponsori platform Urban Office, notaris=disponsori rekanan notaris');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            if (Schema::hasColumn('promos', 'discount_sponsor')) {
                $table->dropColumn('discount_sponsor');
            }
        });
    }
};
