<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * URL redirect pembayaran Midtrans (dipakai model & TransactionController,
     * namun kolomnya belum pernah dibuat).
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'redirect_url')) {
                $table->string('redirect_url', 500)->nullable()->after('snap_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'redirect_url')) {
                $table->dropColumn('redirect_url');
            }
        });
    }
};
