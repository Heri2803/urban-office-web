<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan nominal potongan bonus meeting terpisah (dari promo) agar bisa
 * dirinci di invoice sebagai baris "Bonus Meeting (Virtual Office)".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->integer('bonus_discount')->default(0)->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('bonus_discount');
        });
    }
};
