<?php

namespace App\Jobs;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NotifyPrivateOfficePayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $transactionId) {}

    public function handle(): void
    {
        if (! config('private_office.notifications_enabled')) {
            return;
        }
        $transaction = Transaction::withoutGlobalScopes()->findOrFail($this->transactionId);
        $item = app(\App\Services\PrivateOffice\LeaseService::class)->paymentItem($transaction->id);
        if (! $item || $transaction->status !== 'settlement') {
            return;
        }
        $key = 'po-payment-'.$transaction->id.'-email';
        DB::table('po_notification_deliveries')->insertOrIgnore(['delivery_key' => $key, 'transaction_id' => $transaction->id, 'channel' => 'email', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        // A sending/unknown delivery is not automatically retried: provider
        // acceptance after a network timeout needs operator reconciliation.
        $claimed = DB::table('po_notification_deliveries')->where('delivery_key', $key)->where('status', 'pending')->update(['status' => 'sending', 'updated_at' => now()]);
        if (! $claimed) {
            return;
        }
        try {
            Mail::send('private-office.payment-email', ['transaction' => $transaction, 'item' => $item], function ($mail) use ($transaction) {
                $mail->to($transaction->email)->subject('Pembayaran Private Office tercatat — '.$transaction->order_id);
            });
            DB::table('po_notification_deliveries')->where('delivery_key', $key)->update(['status' => 'sent', 'updated_at' => now()]);
        } catch (\Throwable $exception) {
            DB::table('po_notification_deliveries')->where('delivery_key', $key)->update(['status' => 'unknown', 'error' => 'Pengiriman perlu diperiksa operator; jangan kirim ulang sebelum status provider diketahui.', 'updated_at' => now()]);
            report($exception);
        }
    }
}
