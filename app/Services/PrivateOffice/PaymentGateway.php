<?php

namespace App\Services\PrivateOffice;

use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

class PaymentGateway
{
    public function token(Transaction $transaction): string
    {
        $key = (string) config('midtrans.server_key');
        abort_if(strlen($key) < 16, 503, 'Payment gateway is not configured.');
        \Midtrans\Config::$serverKey = $key;
        \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        return \Midtrans\Snap::getSnapToken([
            'transaction_details' => ['order_id' => $transaction->order_id, 'gross_amount' => (int) $transaction->gross_amount],
            'customer_details' => ['first_name' => $transaction->nama_lengkap, 'email' => $transaction->email, 'phone' => $transaction->phone],
            'expiry' => ['unit' => 'hours', 'duration' => (int) config('midtrans.snap_expiry_hours', 24)],
        ]);
    }

    public function cancel(Transaction $transaction): bool
    {
        $key = (string) config('midtrans.server_key');
        if (strlen($key) < 16 || ! $transaction->snap_token || $transaction->payment_type === 'manual') {
            return false;
        }

        try {
            \Midtrans\Config::$serverKey = $key;
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');
            \Midtrans\Transaction::cancel($transaction->order_id);

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Midtrans cancellation was not confirmed.', [
                'transaction_id' => $transaction->id,
                'order_id' => $transaction->order_id,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
