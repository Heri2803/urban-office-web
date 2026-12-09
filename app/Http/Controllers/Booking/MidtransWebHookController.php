<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use App\Services\BalesOtomatisService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MidtransWebHookController extends Controller
{
    public function __construct(
        private InvoicePdfService    $pdfService,
        private BalesOtomatisService $waService
    ) {}

    /**
     * Handle notifikasi pembayaran dari Midtrans.
     *
     * Daftarkan URL ini di Midtrans Dashboard:
     * Settings → Configuration → Payment Notification URL
     * → https://yourdomain.com/webhook/midtrans
     *
     * PENTING: exclude dari CSRF di VerifyCsrfToken::$except
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('[Midtrans Webhook] Notifikasi masuk', [
            'order_id' => $payload['order_id'] ?? '-',
            'status'   => $payload['transaction_status'] ?? '-',
        ]);

        // 1. Verifikasi signature Midtrans
        if (!$this->verifySignature($payload)) {
            Log::warning('[Midtrans Webhook] Signature tidak valid');
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $orderId           = $payload['order_id'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus       = $payload['fraud_status'] ?? null;

        if (!$orderId) {
            return response()->json(['message' => 'order_id tidak ada'], 400);
        }

        // 2. Cari transaksi
        $transaction = Transaction::with(['invoice'])
            ->where('order_id', $orderId)
            ->first();

        if (!$transaction) {
            Log::warning("[Midtrans Webhook] Transaksi tidak ditemukan: {$orderId}");
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        if (app(\App\Services\PrivateOffice\LeaseService::class)->handles($transaction)) {
            if (!isset($payload['gross_amount']) || (int) round((float) $payload['gross_amount']) !== (int) $transaction->gross_amount) {
                return response()->json(['message' => 'Nominal pembayaran tidak sesuai'], 422);
            }
            if ($this->isSettlement((string) $transactionStatus, $fraudStatus)) {
                DB::transaction(function () use ($transaction, $payload) {
                    $transaction->forceFill(['status' => 'settlement', 'payment_type' => $payload['payment_type'] ?? $transaction->payment_type])->saveQuietly();
                    $transaction->invoice?->update(['status' => 'settlement']);
                    app(\App\Services\PrivateOffice\LeaseService::class)->settle($transaction);
                }, 3);
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
                // A late failure notification must never downgrade received payment.
                Transaction::withoutGlobalScopes()->whereKey($transaction->id)->where('status', '!=', 'settlement')->update(['status' => $transactionStatus]);
                if ($transaction->fresh()->status !== 'settlement') { $transaction->invoice?->update(['status' => 'expired']); }
            }
            return response()->json(['message' => 'OK']);
        }

        // 3. Proses berdasarkan status
        if ($this->isSettlement($transactionStatus, $fraudStatus)) {
            $this->handleSettlement($transaction, $payload);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $this->handleCancel($transaction, $transactionStatus);
        } elseif ($transactionStatus === 'pending') {
            $this->handlePending($transaction, $payload);
        }

        return response()->json(['message' => 'OK'], 200);
    }

    /**
     * Handle transaksi yang berhasil dibayar (settlement).
     */
    private function handleSettlement(Transaction $transaction, array $payload): void
    {
        DB::transaction(function () use ($transaction, $payload) {
            $locked = Transaction::withoutGlobalScopes()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->first();

            // Guard idempotensi dalam row lock: skip jika sudah settlement sebelumnya
            if (!$locked || $locked->status === 'settlement') {
                Log::info("[Midtrans] {$transaction->order_id} sudah settlement, skip duplikat.");
                return;
            }

            $previousStatus = $locked->status;

            // ── Pastikan Invoice record sudah ada SEBELUM update status ke settlement,
            //    agar listener CreateContractOnSettlement selalu menemukan relasi invoice. ──
            $invoice = $this->ensureInvoiceExists($locked);
            $locked->setRelation('invoice', $invoice);

            // Anti voucher double-spend pada late settlement Cafe Order yang sempat dibatalkan
            $lateCanceledCafeVoucher = in_array($previousStatus, ['cancel', 'expire', 'deny'], true)
                && $locked->room_type === 'Cafe Order'
                && (int) ($locked->bonus_discount ?? 0) > 0
                && \Illuminate\Support\Facades\Schema::hasTable('cafe_voucher_claims')
                && !\App\Models\CafeVoucherClaim::where('cafe_transaction_id', $locked->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->exists();

            if ($lateCanceledCafeVoucher) {
                $locked->status = 'settlement';
                $locked->payment_type = $payload['payment_type'] ?? $locked->payment_type;
                $locked->transaction_time = $payload['settlement_time'] ?? now();
                $locked->cafe_kitchen_status = 'reconciliation_needed';
                $locked->saveQuietly();
                $invoice->update(['status' => 'settlement']);
                Log::critical('[Midtrans] Late settlement on canceled/expired discounted Cafe Order — flagged for Finance reconciliation', [
                    'transaction_id' => $locked->id,
                    'order_id'       => $locked->order_id,
                ]);
                return;
            }

            // ── Update status transaksi ──
            $locked->update([
                'status'           => 'settlement',
                'payment_type'     => $payload['payment_type'] ?? $locked->payment_type,
                'transaction_time' => $payload['settlement_time'] ?? now(),
            ]);

            // ── Update status invoice ke settlement ──
            $invoice->update(['status' => 'settlement']);

            Log::info("[Invoice] Record invoice siap", [
                'invoice_number' => $invoice->invoice_number,
            ]);

            // ── Generate PDF & simpan ke storage ──
            try {
                // Refresh relasi invoice setelah update
                $locked->setRelation('invoice', $invoice);

                $pdfUrl = $this->pdfService->generateAndStore($locked);

                Log::info("[Invoice] PDF dibuat", ['url' => $pdfUrl]);

                // ── Kirim WA ke customer ──
                $sent = $this->waService->sendInvoice($locked, $invoice, $pdfUrl);

                Log::info("[WA] Status pengiriman", [
                    'order_id' => $locked->order_id,
                    'sent'     => $sent ? 'Berhasil' : 'Gagal',
                ]);

            } catch (\Exception $e) {
                // Jangan throw exception agar status transaksi tetap tersimpan
                Log::error('[Invoice/WA] Error saat generate/kirim: ' . $e->getMessage(), [
                    'order_id' => $locked->order_id,
                    'trace'    => $e->getTraceAsString(),
                ]);
            }
        });
    }

    /**
     * Pastikan Invoice record ada untuk transaksi ini.
     * Jika belum ada, buat baru menggunakan Invoice::generateNumber().
     */
    private function ensureInvoiceExists(Transaction $transaction): Invoice
    {
        // Cek apakah invoice sudah ada
        if ($transaction->invoice) {
            return $transaction->invoice;
        }

        // Buat invoice baru dengan format nomor yang sudah ada di model
        try {
            $invoiceNumber = Invoice::generateNumber($transaction);
        } catch (\Throwable $e) {
            $invoiceNumber = $transaction->order_id . '/INV/' . now()->format('Ymd') . '/' . $transaction->id;
        }

        return Invoice::create([
            'invoice_number' => $invoiceNumber,
            'transaction_id' => $transaction->id,
            'status'         => 'settlement',
            'created_by'     => $transaction->created_by
                ?? auth()->id()
                ?? $transaction->user_id
                ?? \App\Models\User::where('role', 'admin')->value('id')
                ?? \App\Models\User::value('id'),
        ]);
    }

    /**
     * Handle notifikasi PENDING (mis. VA/QRIS sudah dibuat, menunggu dibayar).
     *
     * Tujuan utama: perketat `expired_at` ke expiry metode yang dipilih user
     * (mis. QRIS ~15 menit) supaya ruangan bisa bebas lebih cepat tanpa menunggu
     * window sesi Snap penuh (24 jam). Tidak mengubah status (tetap 'pending').
     */
    private function handlePending(Transaction $transaction, array $payload): void
    {
        // Abaikan bila transaksi sudah final (settlement/expire/cancel).
        if ($transaction->status !== 'pending') {
            return;
        }

        $updates = [];

        if (!empty($payload['payment_type'])) {
            $updates['payment_type'] = $payload['payment_type'];
        }

        if (!empty($payload['expiry_time'])) {
            try {
                $methodExpiry = \Carbon\Carbon::parse($payload['expiry_time'], 'Asia/Jakarta');

                // Hanya perketat (majukan), jangan mundurkan melewati sesi Snap.
                if (is_null($transaction->expired_at) || $methodExpiry->lt($transaction->expired_at)) {
                    $updates['expired_at'] = $methodExpiry;
                }
            } catch (\Exception $e) {
                Log::warning('[Midtrans Webhook] Gagal parse expiry_time', [
                    'order_id'    => $transaction->order_id,
                    'expiry_time' => $payload['expiry_time'],
                ]);
            }
        }

        if (!empty($updates)) {
            $transaction->update($updates);
            Log::info("[Midtrans] Pending {$transaction->order_id} diperbarui", $updates);
        }
    }

    /**
     * Handle transaksi yang dibatalkan / kadaluarsa.
     */
    private function handleCancel(Transaction $transaction, string $status): void
    {
        DB::transaction(function () use ($transaction, $status) {
            $locked = Transaction::withoutGlobalScopes()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->first();

            // Jangan pernah menurunkan status transaksi yang sudah settlement
            if (!$locked || $locked->status === 'settlement') {
                return;
            }

            $locked->update(['status' => $status]);

            // Update status invoice juga jika ada
            if ($locked->invoice) {
                $locked->invoice->update(['status' => $status]);
            }

            Log::info("[Midtrans] Transaksi {$locked->order_id} status: {$status}");
        });
    }

    /**
     * Verifikasi signature dari Midtrans.
     * Formula: SHA512(order_id + status_code + gross_amount + server_key)
     */
    private function verifySignature(array $payload): bool
    {
        $orderId     = $payload['order_id'] ?? '';
        $statusCode  = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $serverKey   = config('services.midtrans.server_key') ?: config('midtrans.server_key');

        if (!$serverKey) { return false; }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $payload['signature_key'] ?? '');
    }

    /**
     * Cek apakah transaksi dianggap berhasil/lunas.
     */
    private function isSettlement(string $status, ?string $fraudStatus): bool
    {
        if ($status === 'capture') {
            return $fraudStatus === 'accept';
        }
        return $status === 'settlement';
    }
}
