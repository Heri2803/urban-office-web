<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireStalePendingTransactions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'transactions:expire-stale
                            {--dry-run : Tampilkan perubahan tanpa mengeksekusi ke database}';

    /**
     * The console command description.
     */
    protected $description = 'Tandai transaksi pending yang sesi pembayarannya sudah kedaluwarsa (expired_at lewat) menjadi status expire. Jaring pengaman bila webhook Midtrans tidak sampai (mis. di lokal).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $now      = Carbon::now();

        // Pending yang sudah lewat expired_at, ATAU data lama tanpa expired_at
        // yang usianya melewati batas waktu (manual: 7 hari/168 jam, online: 24 jam).
        $query = Transaction::where('status', 'pending')
            ->wherePendingWindowExpired($now);

        $count = $query->count();

        if ($count === 0) {
            $this->info('Tidak ada transaksi pending kedaluwarsa.');
            return self::SUCCESS;
        }

        if ($isDryRun) {
            $this->warn("[DRY RUN] {$count} transaksi pending akan ditandai 'expire'.");
            $this->table(
                ['ID', 'Order ID', 'Room', 'Booking', 'Expired At', 'Created At'],
                $query->orderBy('id')->limit(50)->get()->map(fn($t) => [
                    $t->id,
                    $t->order_id,
                    $t->room_id ?? '-',
                    trim(optional($t->booking_date)->toDateString() . ' ' . $t->start_time),
                    optional($t->expired_at)->toDateTimeString() ?? '-',
                    optional($t->created_at)->toDateTimeString(),
                ])
            );
            return self::SUCCESS;
        }

        $ids = $query->pluck('id')->toArray();

        // Simpan per model agar TransactionObserver ikut menyinkronkan draft
        // addendum renewal menjadi expired.
        Transaction::whereIn('id', $ids)->each(function (Transaction $transaction) {
            $transaction->update(['status' => 'expire']);
        });

        Log::info('[ExpireStalePending] Pending kedaluwarsa ditandai expire', [
            'count'    => $count,
            'ids'      => $ids,
            'executed' => $now->toDateTimeString(),
        ]);

        $this->info("✅ {$count} transaksi pending kedaluwarsa ditandai 'expire'.");

        return self::SUCCESS;
    }
}
