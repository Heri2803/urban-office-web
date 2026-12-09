<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Models\Invoice;
use App\Models\UserBonus;
use App\Models\BonusRule;
use App\Models\BonusClaim;
use App\Models\AffiliateCommission;
use App\Models\AffiliateProfile;
use App\Mail\TransactionSettledMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class TransactionObserver
{
    /**
     * Auto-generate invoice saat transaksi baru dibuat.
     *
     * Menggunakan firstOrCreate agar atomic — mencegah duplikat
     * meskipun ada concurrent request atau race condition.
     *
     * NOTE: storeManual() di InvoiceController menggunakan saveQuietly()
     * sehingga TIDAK men-trigger method ini. Invoice untuk transaksi manual
     * dibuat langsung oleh storeManual() sendiri.
     */
    public function created(Transaction $transaction): void
    {
        try {
            // firstOrCreate: atomic check + create dalam satu operasi
            // Jika invoice untuk transaction_id ini sudah ada → skip (tidak error)
            $invoice = Invoice::firstOrCreate(
                [
                    // Kondisi pencarian — jika ini sudah ada, tidak akan dibuat baru
                    'transaction_id' => $transaction->id,
                ],
                [
                    // Data yang diisi hanya saat CREATE (bukan update)
                    'invoice_number' => Invoice::generateNumber($transaction),
                    'status'         => $transaction->status,
                    'created_by'     => auth()->id()
                        ?? $transaction->created_by
                        ?? $transaction->user_id
                        ?? \App\Models\User::where('role', 'admin')->value('id')
                        ?? \App\Models\User::value('id'),
                ]
            );

            if ($invoice->wasRecentlyCreated) {
                Log::info('✅ Invoice auto-generated: ' . $invoice->invoice_number . ' for transaction #' . $transaction->order_id);
            } else {
                Log::info('ℹ️ Invoice already exists for transaction #' . $transaction->order_id . ', skipping auto-generate.');
            }

        } catch (\Exception $e) {
            // Wrapped dalam try-catch agar tidak crash aplikasi
            // Invoice gagal dibuat tidak boleh menghentikan flow transaksi
            Log::error('❌ Failed to auto-generate invoice for transaction #' . $transaction->order_id . ': ' . $e->getMessage(), [
                'transaction_id' => $transaction->id,
                'trace'          => $e->getTraceAsString(),
            ]);
        }

        // Jika transaksi dibuat langsung dengan status 'settlement' (misal dari Import Excel)
        if ($transaction->status === 'settlement') {
            $this->runSettlementSideEffect('giveBonusForVirtualOffice', $transaction, fn () => $this->giveBonusForVirtualOffice($transaction));
            $this->runSettlementSideEffect('finalizeBonusClaims', $transaction, fn () => $this->finalizeBonusClaims($transaction));
            $this->runSettlementSideEffect('grantCafeVoucher', $transaction, fn () => app(\App\Services\CafeVoucherService::class)->grantForSettledTransaction($transaction));
            $this->runSettlementSideEffect('finalizeCafeVoucherClaims', $transaction, fn () => app(\App\Services\CafeVoucherService::class)->finalizePendingClaimsForTransaction($transaction));
            $this->runSettlementSideEffect('handleAffiliateCommissionStatus', $transaction, fn () => $this->handleAffiliateCommissionStatus($transaction));

            try {
                $transaction->loadMissing('invoice');
                event(new \App\Events\TransactionSettled($transaction));
                Log::info('✅ TransactionSettled event fired from Observer (created).', [
                    'transaction_id' => $transaction->id,
                ]);
            } catch (\Throwable $e) {
                Log::error('❌ Failed to fire TransactionSettled event on created: ' . $e->getMessage());
            }
        }
    }

    private function runSettlementSideEffect(string $step, Transaction $transaction, callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::error("❌ Settlement side-effect [{$step}] failed without blocking contract issuance.", [
                'transaction_id' => $transaction->id,
                'error'          => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle perubahan status transaksi.
     * - Kirim email saat status berubah ke 'settlement'
     * - Berikan bonus Virtual Office
     * - Sync status invoice
     * - Update status komisi affiliate
     */
    public function updated(Transaction $transaction): void
    {
        if ($transaction->isDirty('status') && $transaction->room_type === 'Private Office'
            && app(\App\Services\PrivateOffice\LeaseService::class)->handles($transaction)) {
            if ($transaction->status === 'settlement') {
                $this->syncInvoiceStatus($transaction);
                app(\App\Services\PrivateOffice\LeaseService::class)->settle($transaction);
            } elseif (in_array($transaction->status, ['expire', 'cancel', 'deny', 'failed'], true)) {
                $this->syncInvoiceStatus($transaction);
            }
            return;
        }
        if ($transaction->isDirty('status')) {
            if ($transaction->status === 'settlement') {

                Log::info('💰 Transaction settled', [
                    'id'           => $transaction->id,
                    'user_id'      => $transaction->user_id,
                    'room_type'    => $transaction->room_type,
                    'gross_amount' => $transaction->gross_amount,
                ]);

                // 1. Kirim email notifikasi
                try {
                    $recipientEmail = optional($transaction->user)->email ?? $transaction->email;
                    if ($recipientEmail) {
                        Mail::to($recipientEmail)->send(new TransactionSettledMail($transaction));
                        Log::info('✅ Email sent to ' . $recipientEmail);
                    } else {
                        Log::warning('⚠️ Recipient email is empty, skip sending TransactionSettledMail');
                    }
                } catch (\Exception $e) {
                    Log::error('❌ Failed to send email: ' . $e->getMessage());
                }

                // 2. Efek samping settlement non-kritis diisolasi agar TIDAK pernah menggagalkan penerbitan kontrak (Step 5)
                $this->runSettlementSideEffect('giveBonusForVirtualOffice', $transaction, fn () => $this->giveBonusForVirtualOffice($transaction));
                $this->runSettlementSideEffect('finalizeBonusClaims', $transaction, fn () => $this->finalizeBonusClaims($transaction));
                $this->runSettlementSideEffect('grantCafeVoucher', $transaction, fn () => app(\App\Services\CafeVoucherService::class)->grantForSettledTransaction($transaction));
                $this->runSettlementSideEffect('finalizeCafeVoucherClaims', $transaction, fn () => app(\App\Services\CafeVoucherService::class)->finalizePendingClaimsForTransaction($transaction));
                $this->runSettlementSideEffect('syncInvoiceStatus', $transaction, fn () => $this->syncInvoiceStatus($transaction));
                $this->runSettlementSideEffect('handleAffiliateCommissionStatus', $transaction, fn () => $this->handleAffiliateCommissionStatus($transaction));
                $this->runSettlementSideEffect('recordPromoUsage', $transaction, fn () => $this->recordPromoUsage($transaction));

                // 5. Fire event untuk auto-create / auto-activate contract & addendum
                try {
                    $transaction->loadMissing('invoice');
                    event(new \App\Events\TransactionSettled($transaction));
                    Log::info('✅ TransactionSettled event fired from Observer.', [
                        'transaction_id' => $transaction->id,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('❌ Failed to fire TransactionSettled event: ' . $e->getMessage());
                }

            } elseif (in_array($transaction->status, ['expire', 'cancel', 'deny', 'failed'])) {
                // Invoice hanya mengenal status akhir "expired" untuk seluruh
                // pembayaran yang gagal/dibatalkan/kedaluwarsa.
                $this->syncInvoiceStatus($transaction);

                // Batalkan komisi affiliate jika transaksi gagal/dibatalkan/expired
                $this->handleAffiliateCommissionStatus($transaction);

                // Lepaskan klaim voucher minuman cafe yang masih pending
                app(\App\Services\CafeVoucherService::class)->releasePendingClaimsForTransaction($transaction);

                // Sinkronisasi status Addendum draft jika ini transaksi perpanjangan
                try {
                    $addendum = \App\Models\Addendum::where('transaction_id', $transaction->id)->first();
                    if ($addendum && $addendum->status === 'draft') {
                        $targetStatus = in_array($transaction->status, ['expire', 'expired']) ? 'expired' : 'terminated';
                        $addendum->update(['status' => $targetStatus]);
                        Log::info("🔄 Addendum #{$addendum->id} status synced to {$targetStatus} due to transaction status {$transaction->status}");
                    }
                } catch (\Exception $e) {
                    Log::error('❌ Failed to sync addendum status on transaction failure: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * Sync status invoice mengikuti status transaksi saat transaksi di-update.
     */
    protected function syncInvoiceStatus(Transaction $transaction): void
    {
        try {
            $invoice = $transaction->invoice;

            if (!$invoice) {
                Log::warning('⚠️ No invoice found to sync for transaction #' . $transaction->order_id);
                return;
            }

            $invoiceStatus = match ($transaction->status) {
                'expire', 'cancel', 'deny', 'failed' => 'expired',
                default => $transaction->status,
            };

            if ($invoice->status === $invoiceStatus) {
                return; // Sudah sync, tidak perlu update
            }

            $invoice->update(['status' => $invoiceStatus]);

            Log::info('🔄 Invoice status synced: ' . $invoice->invoice_number . ' → ' . $invoiceStatus);

        } catch (\Exception $e) {
            Log::error('❌ Failed to sync invoice status for transaction #' . $transaction->order_id . ': ' . $e->getMessage());
        }
    }

    /**
     * Finalisasi klaim bonus meeting yang masih 'pending' pada transaksi ini
     * (dibuat saat checkout customer). Dipanggil saat transaksi settlement:
     * potong jam bonus (dengan lock + re-validasi) lalu tandai klaim 'confirmed'.
     */
    protected function finalizeBonusClaims(Transaction $transaction): void
    {
        $pendingClaims = BonusClaim::where('meeting_transaction_id', $transaction->id)
            ->where('status', 'pending')
            ->get();

        foreach ($pendingClaims as $claim) {
            try {
                DB::transaction(function () use ($claim) {
                    $bonus = UserBonus::where('id', $claim->user_bonus_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$bonus) {
                        $claim->update(['status' => 'canceled']);
                        return;
                    }

                    // Re-validasi sisa total (cegah overspend bila dipakai di tempat lain).
                    $remainingTotal = $bonus->bonus_hours_total - $bonus->bonus_hours_used;
                    $take = min((int) $claim->hours_used, (int) $remainingTotal);

                    if ($take <= 0) {
                        $claim->update(['status' => 'canceled']);
                        return;
                    }

                    $bonus->bonus_hours_used += $take;

                    if ($bonus->bonus_type === 'monthly') {
                        $bonus->last_claim_month = now()->month;
                        $bonus->last_claim_year  = now()->year;
                        $bonus->months_activated = BonusClaim::where('user_bonus_id', $bonus->id)
                            ->where('status', 'confirmed')
                            ->distinct()
                            ->count(DB::raw('CONCAT(YEAR(claim_date), "-", MONTH(claim_date))'));
                    }

                    if ($bonus->bonus_hours_used >= $bonus->bonus_hours_total) {
                        $bonus->status = 'fully_used';
                    }
                    $bonus->save();

                    $claim->update(['status' => 'confirmed', 'hours_used' => $take]);

                    Log::info('✅ Bonus meeting claim finalized', [
                        'claim_id'       => $claim->id,
                        'bonus_id'       => $bonus->id,
                        'hours'          => $take,
                        'transaction_id' => $claim->meeting_transaction_id,
                    ]);
                });
            } catch (\Exception $e) {
                Log::error('❌ Failed to finalize bonus claim', [
                    'claim_id' => $claim->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Berikan bonus jam gratis untuk transaksi Virtual Office yang settlement.
     */
    protected function giveBonusForVirtualOffice(Transaction $transaction): void
    {
        // Hanya untuk Virtual Office
        if ($transaction->room_type !== 'Virtual Office') {
            Log::info('⏭️ Not Virtual Office, skipping bonus');
            return;
        }

        // Transaksi tanpa user_id (akun belum terdaftar / input offline manual) tidak dapat bonus
        if (!$transaction->user_id) {
            Log::info('⏭️ Transaksi tanpa user_id, bonus diskip untuk transaksi non-member', [
                'transaction_id' => $transaction->id,
            ]);
            return;
        }

        // K3: transaksi perpanjangan (punya draft/aktif Addendum) tidak memberi bonus lagi.
        if (\App\Models\Addendum::where('transaction_id', $transaction->id)->exists()) {
            Log::info('⏭️ Renewal transaction, skipping VO bonus', [
                'transaction_id' => $transaction->id,
            ]);
            return;
        }

        // Cek apakah sudah pernah dapat bonus dari transaksi ini
        $existingBonus = UserBonus::where('transaction_id', $transaction->id)->first();
        if ($existingBonus) {
            Log::info('⚠️ Bonus already exists for transaction', [
                'bonus_id' => $existingBonus->id,
            ]);
            return;
        }

        // Cari rule bonus berdasarkan PAKET (service_category_id) — deterministik.
        $bonusRule = null;
        if ($transaction->service_category_id) {
            $bonusRule = BonusRule::where('is_active', true)
                ->where('service_category_id', $transaction->service_category_id)
                ->first();
        }

        // Fallback lama (transaksi tanpa service_category_id, mis. data legacy):
        // pilih rule VO berbasis nominal harga. Hanya rule TANPA service_category_id.
        if (!$bonusRule) {
            $bonusRule = BonusRule::where('is_active', true)
                ->where('room_type_trigger', 'Virtual Office')
                ->whereNull('service_category_id')
                ->where('min_gross_amount', '<=', $transaction->gross_amount)
                ->orderBy('min_gross_amount', 'desc')
                ->first();
        }

        // Fallback default: jika tetap belum cocok (misal semua rule aktif memakai paket dan transaksi dari Import Excel tidak punya service_category_id),
        // gunakan rule VO aktif pertama (misal Starter) agar tenant VO tetap otomatis dapat bonus.
        if (!$bonusRule) {
            $bonusRule = BonusRule::where('is_active', true)
                ->where('room_type_trigger', 'Virtual Office')
                ->orderBy('id', 'asc')
                ->first();
        }

        if (!$bonusRule) {
            Log::warning('❌ No eligible bonus rule', [
                'service_category_id' => $transaction->service_category_id,
                'gross_amount'        => $transaction->gross_amount,
            ]);
            return;
        }

        // Tentukan total jam & masa berlaku sesuai tipe bonus (snapshot ke user_bonuses).
        if ($bonusRule->bonus_type === 'monthly') {
            $quotaHours = $bonusRule->monthly_quota_hours ?: $bonusRule->bonus_hours;
            if (!empty($transaction->custom_end_date)) {
                $bonusStart = $transaction->contract_date
                    ? \Carbon\Carbon::parse($transaction->contract_date)
                    : ($transaction->booking_date ? \Carbon\Carbon::parse($transaction->booking_date) : now());
                $period = \App\Services\PrivateOffice\LeasePeriodService::decomposeInclusivePeriod(
                    $bonusStart->toDateString(),
                    \Carbon\Carbon::parse($transaction->custom_end_date)->toDateString()
                );
                $months = max(1, (int) $period['months']);
                $validUntil = \Carbon\Carbon::parse($transaction->custom_end_date)->endOfDay();
            } else {
                // Gunakan durasi sewa transaksi jika ada (misal: 12 bulan), atau default durasi dari rule
                $months     = ($transaction->bulan && (int) $transaction->bulan > 0) ? (int) $transaction->bulan : ($bonusRule->duration_months ?: 12);
                $validUntil = $transaction->booking_date ? \Carbon\Carbon::parse($transaction->booking_date)->addMonths($months) : now()->addMonths($months);
            }
            $totalHours = $quotaHours * $months;
        } else {
            $quotaHours = null;
            $totalHours = $bonusRule->bonus_hours;
            $validUntil = now()->addDays($bonusRule->valid_days ?: 30);
        }

        Log::info('🔍 Bonus rule matched', [
            'rule_id'     => $bonusRule->id,
            'bonus_type'  => $bonusRule->bonus_type,
            'quota_hours' => $quotaHours,
            'total_hours' => $totalHours,
        ]);

        try {
            $bonus = UserBonus::create([
                'user_id'             => $transaction->user_id,
                'bonus_rule_id'       => $bonusRule->id,
                'transaction_id'      => $transaction->id,
                'bonus_type'          => $bonusRule->bonus_type,
                'bonus_hours_total'   => $totalHours,
                'bonus_hours_used'    => 0,
                'monthly_quota_hours' => $quotaHours,
                'valid_until'         => $validUntil,
                'status'              => 'active',
                'notes'               => 'Bonus dari transaksi #' . $transaction->order_id,
                'created_by'          => 1, // system
            ]);

            Log::info('✅ BONUS CREATED SUCCESSFULLY!', [
                'bonus_id'       => $bonus->id,
                'user_id'        => $transaction->user_id,
                'total_hours'    => $totalHours,
                'transaction_id' => $transaction->id,
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Failed to create bonus', [
                'error'          => $e->getMessage(),
                'transaction_id' => $transaction->id,
            ]);
        }
    }

    /**
     * Update status komisi affiliate saat transaksi mencapai settlement atau dibatalkan/expired.
     * Hanya komisi berstatus pending yang dapat diubah ke earned atau cancelled.
     */
    protected function handleAffiliateCommissionStatus(Transaction $transaction): void
    {
        try {
            $commission = AffiliateCommission::where('transaction_id', $transaction->id)->first();
            if (!$commission) {
                return;
            }

            // Hubungkan nomor invoice jika belum ada
            if (!$commission->invoice_id && $transaction->invoice) {
                $commission->invoice_id = $transaction->invoice->id;
            }

            if ($transaction->status === 'settlement') {
                if ($commission->status === 'pending') {
                    $commission->status = 'earned';
                    $commission->save();

                    Log::info('🎉 Komisi affiliate earned (settlement)', [
                        'commission_id'  => $commission->id,
                        'affiliate_id'   => $commission->affiliate_profile_id,
                        'amount'         => $commission->commission_amount,
                        'transaction_id' => $transaction->id,
                    ]);
                }
            } elseif (in_array($transaction->status, ['expire', 'cancel', 'deny', 'failed'])) {
                if ($commission->status === 'pending') {
                    $commission->status = 'cancelled';
                    $commission->save();

                    Log::info('Komisi affiliate dibatalkan karena transaksi gagal/expired', [
                        'commission_id'  => $commission->id,
                        'status'         => $transaction->status,
                        'transaction_id' => $transaction->id,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Gagal update status komisi affiliate di TransactionObserver: ' . $e->getMessage(), [
                'transaction_id' => $transaction->id,
                'trace'          => $e->getTraceAsString(),
            ]);
        }
    }

    protected function recordPromoUsage(Transaction $transaction): void
    {
        if (!$transaction->promo_code || !$transaction->user_id || (float) $transaction->discount_amount <= 0) {
            return;
        }

        try {
            $promo = \App\Models\Promo::where('code', $transaction->promo_code)->first();
            if (!$promo) {
                Log::warning('Promo settlement tidak ditemukan.', [
                    'transaction_id' => $transaction->id,
                    'promo_code' => $transaction->promo_code,
                ]);
                return;
            }

            app(\App\Services\PromoService::class)->recordUsage(
                $promo,
                (int) $transaction->user_id,
                (int) $transaction->id,
                (string) ($transaction->location_id ?? ''),
                (float) $transaction->discount_amount,
                (float) $transaction->gross_amount + (float) $transaction->discount_amount,
                ['order_id' => $transaction->order_id, 'room_type' => $transaction->room_type]
            );
        } catch (\Throwable $e) {
            // Settlement tidak boleh dibatalkan hanya karena pencatatan kuota promo gagal.
            Log::error('Gagal mencatat pemakaian promo saat settlement.', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
