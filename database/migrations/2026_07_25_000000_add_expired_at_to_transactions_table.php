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
        Schema::table('transactions', function (Blueprint $table) {
            // Tenggat sesi pembayaran Snap. Dipakai untuk menentukan sampai kapan
            // sebuah transaksi pending masih memblokir ruangan & masih bisa dilanjutkan.
            $table->timestamp('expired_at')->nullable()->after('transaction_time');
            $table->index(['status', 'expired_at'], 'transactions_status_expired_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_status_expired_at_index');
            $table->dropColumn('expired_at');
        });
    }
};
