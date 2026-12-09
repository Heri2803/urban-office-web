<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Otomatis memperbaiki nomor invoice yang terkena bug 660 saat deploy ke production.
     */
    public function up(): void
    {
        // 1. Cari invoice yang memiliki sequence terdampak (660 atau 661)
        $buggedInvoices = Invoice::orderBy('id', 'asc')
            ->get()
            ->filter(function ($inv) {
                $parts = explode('/', $inv->invoice_number);
                $seq = isset($parts[3]) ? (int) $parts[3] : 0;
                return in_array($seq, [660, 661]);
            })
            ->values();

        // Jika tidak ada invoice dengan sequence 660/661, tidak ada yang perlu diubah
        if ($buggedInvoices->isEmpty()) {
            return;
        }

        // 2. Cari sequence tertinggi di database yang BUKAN 660/661 (misal 1214)
        $maxSequenceBeforeBug = Invoice::all()
            ->reject(function ($inv) {
                $parts = explode('/', $inv->invoice_number);
                $seq = isset($parts[3]) ? (int) $parts[3] : 0;
                return in_array($seq, [660, 661]);
            })
            ->map(function ($inv) {
                $parts = explode('/', $inv->invoice_number);
                return isset($parts[3]) ? (int) $parts[3] : 0;
            })
            ->max();

        // Jika ada sequence sebelum bug (misal 1214), mulai dari 1214 + 1 = 1215.
        // Jika tidak terdeteksi, fallback aman ke 1215.
        $startFrom = ($maxSequenceBeforeBug && $maxSequenceBeforeBug >= 660)
            ? ($maxSequenceBeforeBug + 1)
            : 1215;

        // 3. Update secara berurutan di dalam database transaction
        DB::transaction(function () use ($buggedInvoices, $startFrom) {
            foreach ($buggedInvoices as $idx => $inv) {
                $parts = explode('/', $inv->invoice_number);
                $newSeq = $startFrom + $idx;

                if (count($parts) >= 4) {
                    $parts[3] = str_pad($newSeq, 3, '0', STR_PAD_LEFT);
                    $inv->invoice_number = implode('/', $parts);
                    $inv->save();
                }
            }
        });

        Log::info("[Migration] repair_invoice_sequences_from_bug: {$buggedInvoices->count()} invoice berhasil di-renumber mulai dari {$startFrom}.");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: perbaikan data tidak perlu di-rollback
    }
};
