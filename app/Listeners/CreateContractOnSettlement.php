<?php

namespace App\Listeners;

use App\Events\TransactionSettled;
use App\Models\Addendum;
use App\Models\Contract;
use App\Models\Transaction;
use App\Traits\DocumentHelperTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateContractOnSettlement
{
    use DocumentHelperTrait;

    public function handle(TransactionSettled $event): void
    {
        $txRef = $event->transaction;

        // Hanya proses Virtual Office untuk saat ini
        if ($txRef->room_type !== 'Virtual Office') {
            return;
        }

        DB::transaction(function () use ($txRef) {
            $transaction = Transaction::withoutGlobalScopes()
                ->whereKey($txRef->id)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                return;
            }

            // K2 Guard: transaksi perpanjangan (punya Addendum yang menunjuk ke transaksi ini)
            // TIDAK boleh membuat Contract baru — perpanjangan diwakili oleh Addendum.
            if (Addendum::where('transaction_id', $transaction->id)->exists()) {
                Log::info('Renewal transaction detected, skip contract creation.', [
                    'transaction_id' => $transaction->id,
                ]);
                return;
            }

            // Guard: aktivasi draft kontrak jika sudah ada, atau skip jika sudah aktif
            if ($transaction->contract()->exists()) {
                $existing = $transaction->contract()->first();
                if ($existing && $existing->status === 'draft') {
                    $existing->status = 'active';
                    if (empty($existing->contract_number)) {
                        $cDate = $existing->contract_date ? Carbon::parse($existing->contract_date) : now();
                        $seq   = str_pad($existing->id, 3, '0', STR_PAD_LEFT);
                        $existing->contract_number = $transaction->order_id . '/VO/' . $seq
                            . '/Urban Office/' . $this->romanize($cDate->month) . '/' . $cDate->year;
                    }
                    $existing->save();

                    if (!$existing->hasPublicToken()) {
                        $this->generatePublicToken($existing);
                    }

                    Log::info('✅ Existing draft contract auto-activated on settlement.', [
                        'transaction_id'  => $transaction->id,
                        'contract_id'     => $existing->id,
                        'contract_number' => $existing->contract_number,
                    ]);
                } else {
                    Log::info('Contract already exists and active, skipping.', [
                        'transaction_id' => $transaction->id,
                    ]);
                }
                return;
            }

            // Pastikan invoice sudah ada; auto-create jika belum terbentuk agar kontrak VO tidak gagal terbit diam-diam
            if (!$transaction->invoice) {
                $transaction->load('invoice');
            }

            if (!$transaction->invoice) {
                try {
                    try {
                        $invoiceNumber = \App\Models\Invoice::generateNumber($transaction);
                    } catch (\Throwable $genErr) {
                        $invoiceNumber = $transaction->order_id . '/INV/' . now()->format('Ymd') . '/' . $transaction->id;
                    }

                    $autoInvoice = \App\Models\Invoice::firstOrCreate(
                        ['transaction_id' => $transaction->id],
                        [
                            'invoice_number' => $invoiceNumber,
                            'status'         => 'settlement',
                            'created_by'     => $transaction->created_by
                                ?? auth()->id()
                                ?? $transaction->user_id
                                ?? \App\Models\User::where('role', 'admin')->value('id')
                                ?? \App\Models\User::value('id'),
                        ]
                    );
                    $transaction->setRelation('invoice', $autoInvoice);
                } catch (\Throwable $e) {
                    Log::warning('Cannot create contract: failed to auto-create missing invoice.', [
                        'transaction_id' => $transaction->id,
                        'error'          => $e->getMessage(),
                    ]);
                    return;
                }
            }

            try {
                // Tanggal kontrak: dari input customer saat booking, atau default = tanggal pembayaran (settlement).
                $contractDate = $transaction->contract_date
                    ? Carbon::parse($transaction->contract_date)
                    : now();

                $startDate = $contractDate->copy();
                $endDate   = $this->calculateEndDate($transaction, $startDate);

                // Kontrak LANGSUNG AKTIF (tidak lagi menunggu draft/generate admin)
                $contract = Contract::create([
                    'transaction_id' => $transaction->id,
                    'invoice_id'     => $transaction->invoice->id,
                    'type'           => 'Virtual Office',
                    'status'         => 'active',
                    'payment_scheme' => $transaction->paket === 'monthly' ? 'monthly' : 'full',
                    'contract_date'  => $contractDate->toDateString(),
                    'start_date'     => $startDate->toDateString(),
                    'end_date'       => $endDate,
                ]);

                // Nomor kontrak (butuh id yang sudah tersimpan)
                $sequence = str_pad($contract->id, 3, '0', STR_PAD_LEFT);
                $contract->contract_number = $transaction->order_id . '/VO/' . $sequence
                    . '/Urban Office/' . $this->romanize($contractDate->month) . '/' . $contractDate->year;
                $contract->save();

                // Token verifikasi (QR). PDF digenerate lazy saat pertama diunduh (download() sudah menangani).
                $this->generatePublicToken($contract);

                Log::info('✅ Contract auto-activated on settlement.', [
                    'transaction_id'  => $transaction->id,
                    'contract_id'     => $contract->id,
                    'contract_number' => $contract->contract_number,
                    'contract_date'   => $contractDate->toDateString(),
                ]);

            } catch (\Exception $e) {
                Log::error('❌ Failed to create/activate contract on settlement.', [
                    'transaction_id' => $transaction->id,
                    'error'          => $e->getMessage(),
                ]);
            }
        });
    }

}
