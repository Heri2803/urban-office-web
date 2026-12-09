<?php

namespace App\Console\Commands;

use App\Constants\NotarisConstants;
use App\Models\NotarisServiceRequest;
use App\Services\NotarisService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncBundlingContractsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notaris:sync-bundling {--force : Force sync even if already linked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi dan buat Transaksi & Kontrak VO untuk seluruh pesanan Bundling Notaris yang lunas';

    /**
     * Execute the console command.
     */
    public function handle(NotarisService $notarisService): int
    {
        $this->info('🔍 Memeriksa pesanan Bundling Notaris...');

        $query = NotarisServiceRequest::with(['service', 'user', 'location'])
            ->where('payment_status', NotarisConstants::PAYMENT_PAID)
            ->where(function ($q) {
                $q->whereHas('service', fn($sq) => $sq->where('category', NotarisConstants::CATEGORY_BUNDLING))
                  ->orWhere('vo_component_price', '>', 0);
            });

        if (!$this->option('force')) {
            $query->whereNull('contract_id');
        }

        $requests = $query->get();

        if ($requests->isEmpty()) {
            $this->info('✅ Tidak ada pesanan bundling yang perlu disinkronkan.');
            return Command::SUCCESS;
        }

        $this->info("Ditemukan {$requests->count()} pesanan bundling untuk diproses.");

        $synced = 0;
        $failed = 0;

        foreach ($requests as $req) {
            $this->line("Memproses Request #{$req->request_number} ({$req->company_name})...");
            try {
                $contract = $notarisService->createVirtualOfficeBookingForBundling($req);
                if ($contract) {
                    $this->info("  ✓ Berhasil dihubungkan ke Kontrak ID #{$contract->id} (No: {$contract->contract_number})");
                    $synced++;
                } else {
                    $this->warn("  ⚠ Gagal membuat kontrak (lokasi mungkin tidak valid)");
                    $failed++;
                }
            } catch (\Exception $e) {
                $this->error("  ✗ Error: {$e->getMessage()}");
                Log::error("SyncBundlingContractsCommand Error for #{$req->request_number}: " . $e->getMessage());
                $failed++;
            }
        }

        $this->newLine();
        $this->info("🎉 Selesai! Berhasil disinkronkan: {$synced}, Gagal: {$failed}");

        return Command::SUCCESS;
    }
}
