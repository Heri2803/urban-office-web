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
        Schema::table('lunch_options', function (Blueprint $table) {
            $table->string('category')->default('makanan')->after('name'); // makanan, minuman, snack, paket
            $table->string('image')->nullable()->after('description');     // path relative to public storage
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lunch_options', function (Blueprint $table) {
            $table->dropColumn(['category', 'image']);
        });
    }
};
