<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Selaraskan transaksi renewal lama yang masih membawa booking_date dan
     * start_time dari transaksi induknya.
     */
    public function up(): void
    {
        if (!Schema::hasTable('addendums') || !Schema::hasTable('transactions')) {
            return;
        }

        DB::table('addendums')
            ->select(['id', 'transaction_id', 'start_date'])
            ->whereNotNull('transaction_id')
            ->whereNotNull('start_date')
            ->orderBy('id')
            ->chunkById(200, function ($addendums) {
                foreach ($addendums as $addendum) {
                    DB::table('transactions')
                        ->where('id', $addendum->transaction_id)
                        ->update([
                            'booking_date' => $addendum->start_date,
                            'start_time'   => null,
                        ]);
                }
            });
    }

    /**
     * Koreksi data ini tidak dapat dibalik karena tanggal lama merupakan data
     * salinan yang keliru, bukan periode renewal yang sah.
     */
    public function down(): void
    {
        // Intentionally irreversible.
    }
};
