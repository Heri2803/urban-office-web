<?php

namespace App\Console\Commands;

use App\Events\TransactionSettled;
use App\Models\Addendum;
use App\Models\Contract;
use App\Models\Transaction;
use Illuminate\Console\Command;

/**
 * Menjalankan ulang efek "settlement" untuk transaksi yang statusnya sudah settlement
 * tetapi efeknya belum jalan — biasanya karena status di-update manual via SQL
 * (bypass Eloquent Observer → event TransactionSettled tak pernah fire).
 *
 * Menjalankan ulang event akan:
 *  - membuat draft Kontrak untuk transaksi VO baru (CreateContractOnSettlement), dan
 *  - mengaktifkan draft Addendum untuk transaksi perpanjangan (ActivateAddendumOnSettlement).
 * Kedua listener idempotent (aman dijalankan ulang).
 *
 * Contoh:
 *   php artisan settlements:sync
 *   php artisan settlements:sync --order=ORDER-XXXX-123
 */
class SyncSettledTransactions extends Command
{
    protected $signature = 'settlements:sync
                            {--order= : Batasi ke order_id transaksi tertentu}';

    protected $description = 'Jalankan ulang efek settlement (buat draft kontrak / aktivasi addendum) untuk transaksi settlement yang di-set manual.';

    public function handle(): int
    {
        $query = Transaction::where('status', 'settlement');

        if ($order = $this->option('order')) {
            $query->where('order_id', $order);
        }

        $transactions = $query->get();
        $processed = 0;

        foreach ($transactions as $t) {
            $isRenewal    = Addendum::where('transaction_id', $t->id)->exists();
            $hasContract  = Contract::where('transaction_id', $t->id)->exists();
            $draftAddendum = Addendum::where('transaction_id', $t->id)->where('status', 'draft')->exists();

            // Perlu diproses bila: transaksi VO baru tanpa kontrak & bukan perpanjangan,
            // atau ada draft addendum yang menunggu aktivasi.
            $needsContract = ($t->room_type === 'Virtual Office' && !$hasContract && !$isRenewal);

            if (!$needsContract && !$draftAddendum) {
                continue;
            }

            event(new TransactionSettled($t->fresh()));
            $processed++;

            $this->line("• {$t->order_id} → event dijalankan"
                . " (draft kontrak: " . ($needsContract ? 'ya' : '-')
                . ", aktivasi addendum: " . ($draftAddendum ? 'ya' : '-') . ")");
        }

        if ($processed === 0) {
            $this->info('Tidak ada transaksi settlement yang perlu diproses.');
        } else {
            $this->info("Selesai. {$processed} transaksi diproses.");
        }

        return self::SUCCESS;
    }
}
