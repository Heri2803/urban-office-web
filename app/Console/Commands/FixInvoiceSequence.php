<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixInvoiceSequence extends Command
{
    /**
     * Nama dan signature command.
     * Contoh penggunaan di production:
     *   php artisan invoices:fix-sequence --dry-run
     *   php artisan invoices:fix-sequence --start-from=1215
     */
    protected $signature = 'invoices:fix-sequence
                            {--start-from= : Nomor urut awal untuk melanjutkan sequence (default: otomatis setelah sequence tertinggi non-660)}
                            {--target-seq=660,661 : Sequence invoice yang terdampak bug (bisa dipisah koma, default: 660,661)}
                            {--from-id= : Filter hanya invoice dengan ID >= nilai ini}
                            {--dry-run : Simulasi tanpa menyimpan perubahan ke database}';

    protected $description = 'Perbaiki nomor invoice yang ter-hardcode 660 di production agar melanjutkan sequence sebelumnya (misal 1215, 1216, dst).';

    public function handle(): int
    {
        $isDryRun   = $this->option('dry-run');
        $targetSeqs = array_filter(array_map('trim', explode(',', (string) $this->option('target-seq'))));
        if (empty($targetSeqs)) {
            $targetSeqs = ['660', '661'];
        }
        $fromId     = $this->option('from-id') ? (int) $this->option('from-id') : null;
        $startFrom  = $this->option('start-from') ? (int) $this->option('start-from') : null;

        $this->info('================================================================');
        $this->info('  URBAN OFFICE - REPAIR BUGGED INVOICE SEQUENCES');
        $this->info('================================================================');

        if ($isDryRun) {
            $this->warn('⚠️  MODE DRY RUN AKTIF — Data tidak akan diubah di database.');
        }

        // 1. Cari invoice yang sequence-nya terkena bug (660 / 661)
        $query = Invoice::query()->orderBy('id', 'asc');
        if ($fromId) {
            $query->where('id', '>=', $fromId);
        }

        $allInvoices = $query->get();

        // Filter invoice yang memiliki sequence target (660, 661)
        $buggedInvoices = $allInvoices->filter(function ($inv) use ($targetSeqs) {
            $parts = explode('/', $inv->invoice_number);
            $seq = isset($parts[3]) ? (string) (int) $parts[3] : '';
            return in_array($seq, $targetSeqs);
        })->values();

        if ($buggedInvoices->isEmpty()) {
            $this->info('✅ Tidak ditemukan invoice dengan sequence ' . implode(', ', $targetSeqs) . '. Database sudah rapi!');
            return self::SUCCESS;
        }

        // 2. Tentukan nomor awal ($startFrom) jika belum diisi user
        if (!$startFrom) {
            // Cari nomor urut terbesar dari invoice selain targetSeqs
            $maxExisting = Invoice::all()
                ->reject(function ($inv) use ($targetSeqs) {
                    $parts = explode('/', $inv->invoice_number);
                    $seq = isset($parts[3]) ? (string) (int) $parts[3] : '';
                    return in_array($seq, $targetSeqs);
                })
                ->map(function ($inv) {
                    $parts = explode('/', $inv->invoice_number);
                    return isset($parts[3]) ? (int) $parts[3] : 0;
                })
                ->max();

            if ($maxExisting && $maxExisting > 0) {
                $startFrom = $maxExisting + 1;
                $this->info("ℹ️  Sequence tertinggi sebelum bug terdeteksi: {$maxExisting}.");
                $this->info("ℹ️  Nomor awal otomatis diatur ke: {$startFrom}.");
            } else {
                $startFrom = 1215; // default fallback aman
                $this->warn("⚠️  Sequence sebelumnya tidak terdeteksi otomatis, menggunakan default: {$startFrom}.");
            }
        } else {
            $this->info("ℹ️  Menggunakan nomor awal yang ditentukan pengguna: {$startFrom}.");
        }

        $this->newLine();
        $this->info("🔍 Ditemukan {$buggedInvoices->count()} invoice yang terdampak bug.");
        $this->newLine();

        // 3. Susun data perubahan
        $rows = [];
        $updates = [];
        foreach ($buggedInvoices as $idx => $inv) {
            $parts = explode('/', $inv->invoice_number);
            $newSeq = $startFrom + $idx;
            $oldNumber = $inv->invoice_number;

            // Pastikan format memiliki segmen urutan
            if (count($parts) >= 4) {
                $parts[3] = str_pad($newSeq, 3, '0', STR_PAD_LEFT);
                $newNumber = implode('/', $parts);
            } else {
                $newNumber = $oldNumber;
            }

            $rows[] = [
                $inv->id,
                $inv->transaction_id,
                $inv->status,
                $inv->created_at ? $inv->created_at->format('Y-m-d H:i') : '-',
                $oldNumber,
                $newNumber,
            ];

            $updates[] = [
                'invoice'    => $inv,
                'new_number' => $newNumber,
            ];
        }

        // Tampilkan preview tabel (maksimal 20 baris pertama + ringkasan)
        $this->table(
            ['Inv ID', 'Trx ID', 'Status', 'Tanggal', 'Nomor Lama', 'Nomor Baru'],
            count($rows) > 30 ? array_merge(array_slice($rows, 0, 15), [['...', '...', '...', '...', '...', '...']], array_slice($rows, -15)) : $rows
        );

        $nextNumberAfterAll = $startFrom + $buggedInvoices->count();
        $this->newLine();
        $this->info("📊 Rentang nomor baru: {$startFrom} s/d " . ($nextNumberAfterAll - 1));
        $this->info("👉 Nomor invoice berikutnya yang akan di-generate sistem: {$nextNumberAfterAll}");
        $this->newLine();

        if ($isDryRun) {
            $this->warn('⚠️  DRY RUN: Tidak ada perubahan yang disimpan ke database.');
            $this->comment('Untuk menerapkan perubahan, jalankan:');
            $this->comment("  php artisan invoices:fix-sequence --start-from={$startFrom}");
            return self::SUCCESS;
        }

        // 4. Konfirmasi dan eksekusi
        if ($this->input->isInteractive()) {
            if (!$this->confirm('Apakah Anda yakin ingin memperbarui nomor invoice di atas?', true)) {
                $this->warn('Perubahan dibatalkan oleh pengguna.');
                return self::SUCCESS;
            }
        }

        try {
            DB::beginTransaction();

            foreach ($updates as $up) {
                /** @var Invoice $inv */
                $inv = $up['invoice'];
                $inv->invoice_number = $up['new_number'];
                $inv->save();
            }

            DB::commit();

            $this->info("✅ BERHASIL! Sebanyak {$buggedInvoices->count()} invoice telah diperbarui.");
            $this->info("✅ Sistem sekarang siap dan invoice berikutnya akan otomatis dimulai dari {$nextNumberAfterAll}.");

            Log::info("[FixInvoiceSequence] Renumbered {$buggedInvoices->count()} invoices starting from {$startFrom} to " . ($nextNumberAfterAll - 1));

            return self::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ Terjadi kesalahan saat memperbarui database: ' . $e->getMessage());
            Log::error('[FixInvoiceSequence] Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return self::FAILURE;
        }
    }
}
