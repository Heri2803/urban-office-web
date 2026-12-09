<?php

namespace App\Console\Commands;

use App\Events\TransactionSettled;
use App\Models\Addendum;
use Illuminate\Console\Command;

/**
 * Aktifkan addendum draft yang transaksinya sudah settlement, tetapi belum
 * teraktivasi karena event settlement tidak sempat berjalan.
 *
 * Berguna saat:
 *  - webhook Midtrans tidak masuk (mis. lokal tanpa ngrok), atau
 *  - status transaksi di-update manual via SQL (bypass Eloquent observer).
 *
 * Menjalankan ulang event TransactionSettled → listener ActivateAddendumOnSettlement
 * mengaktifkan addendum, membuat addendum_number, dan menandai kontrak/addendum induk
 * sebagai renewed. Idempotent (hanya menyentuh addendum berstatus draft).
 *
 * Contoh:
 *   php artisan addendums:activate-paid
 *   php artisan addendums:activate-paid --order=ORDER-XXXX-123
 */
class ActivatePaidAddendums extends Command
{
    protected $signature = 'addendums:activate-paid
                            {--order= : Batasi ke order_id transaksi tertentu}';

    protected $description = 'Aktifkan addendum draft yang transaksinya sudah settlement (fallback saat webhook tidak masuk).';

    public function handle(): int
    {
        $query = Addendum::where('status', 'draft')
            ->whereHas('transaction', fn ($q) => $q->where('status', 'settlement'))
            ->with(['transaction', 'contract']);

        if ($order = $this->option('order')) {
            $query->whereHas('transaction', fn ($q) => $q->where('order_id', $order));
        }

        $addendums = $query->get();

        if ($addendums->isEmpty()) {
            $this->info('Tidak ada addendum draft dengan transaksi settlement.');
            return self::SUCCESS;
        }

        $this->info("Ditemukan {$addendums->count()} addendum untuk diproses.");

        foreach ($addendums as $add) {
            $orderId = $add->transaction->order_id ?? '-';
            $this->line("• Addendum #{$add->id} (trx {$orderId})");

            event(new TransactionSettled($add->transaction->fresh()));

            $add->refresh();
            $contractStatus = $add->contract?->fresh()->status ?? '-';
            $this->info("    → status={$add->status} | nomor=" . ($add->addendum_number ?? '-') . " | kontrak induk={$contractStatus}");
        }

        $this->info('Selesai.');
        return self::SUCCESS;
    }
}
