<?php

namespace App\Listeners;

use App\Events\TransactionSettled;
use App\Services\CafeInventoryService;
use Illuminate\Support\Facades\Log;

class DeductCafeStockOnSettlement
{
    public function __construct(
        protected CafeInventoryService $inventoryService
    ) {}

    public function handle(TransactionSettled $event): void
    {
        $transaction = $event->transaction;

        if ($transaction->room_type !== 'Cafe Order') {
            return;
        }

        try {
            $this->inventoryService->deductForSettledOrder($transaction);
        } catch (\Throwable $e) {
            Log::error('Gagal memotong stok cafe saat settlement.', [
                'transaction_id' => $transaction->id,
                'order_id' => $transaction->order_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
