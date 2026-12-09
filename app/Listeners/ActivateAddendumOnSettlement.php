<?php

namespace App\Listeners;

use App\Events\TransactionSettled;
use App\Models\Addendum;
use App\Traits\DocumentHelperTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Mengaktifkan Addendum (perpanjangan) begitu transaksi perpanjangannya settle.
 *
 * Sebuah transaksi dianggap "perpanjangan" bila ada Addendum berstatus `draft`
 * yang transaction_id-nya menunjuk ke transaksi ini (dibuat saat renewProcess /
 * renewAddendumProcess sebelum pembayaran).
 *
 * Tugas:
 *  - K1: status draft → active
 *  - K4: generate addendum_number (sebelumnya tidak pernah diisi)
 *  - Generate public_token untuk QR verifikasi
 *  - P1: tandai kontrak / addendum induk sebagai `renewed`
 *
 * PDF dibuat secara lazy saat pertama diunduh (downloadAddendum sudah menangani
 * regenerate bila file belum ada), jadi tidak digenerate di sini agar kegagalan
 * render PDF tidak menghalangi aktivasi.
 */
class ActivateAddendumOnSettlement
{
    use DocumentHelperTrait;

    public function handle(TransactionSettled $event): void
    {
        $transaction = $event->transaction;

        // Guard PO: Addendum Private Office dikelola eksklusif oleh PrivateOffice\LeaseService::settle()
        if (app(\App\Services\PrivateOffice\LeaseService::class)->handles($transaction)) {
            return;
        }

        DB::transaction(function () use ($transaction) {
            $addendum = Addendum::where('transaction_id', $transaction->id)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->first();

            // Bukan transaksi perpanjangan → tidak ada yang perlu dilakukan.
            if (!$addendum) {
                return;
            }

            try {
                // K4 — nomor addendum
                if (empty($addendum->getRawOriginal('addendum_number'))) {
                    $addendum->addendum_number = $this->buildAddendumNumber($addendum, $transaction);
                }

                // Token verifikasi publik (QR)
                if (empty($addendum->public_token)) {
                    $this->generatePublicToken($addendum); // update + simpan token
                    $addendum->refresh();
                }

                // K1 — aktifkan
                $addendum->status = 'active';
                $addendum->save();

                // P1 — tandai induk sebagai diperpanjang
                $this->markParentRenewed($addendum);

                Log::info('✅ Addendum activated on settlement.', [
                    'addendum_id'     => $addendum->id,
                    'addendum_number' => $addendum->addendum_number,
                    'transaction_id'  => $transaction->id,
                ]);
            } catch (\Exception $e) {
                // Jangan lempar exception — pembayaran tetap valid meski aktivasi gagal.
                Log::error('❌ Failed to activate addendum on settlement.', [
                    'transaction_id' => $transaction->id,
                    'addendum_id'    => $addendum->id ?? null,
                    'error'          => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Format nomor addendum, konsisten dengan pola contract_number.
     * Contoh: ORDER-XXX/ADD-II/VO/007/Urban Office/VIII/2026
     */
    private function buildAddendumNumber(Addendum $addendum, $transaction): string
    {
        $date    = Carbon::parse($addendum->addendum_date ?? now());
        $seq     = str_pad((int) ($addendum->sequence_number ?: $addendum->id), 3, '0', STR_PAD_LEFT);
        $orderId = $transaction->order_id ?? ('ADD-' . $addendum->id);

        return $orderId
            . '/ADD-' . $addendum->roman_order
            . '/VO/' . $seq
            . '/Urban Office/' . $this->romanize($date->month)
            . '/' . $date->year;
    }

    /**
     * Tandai entitas induk sebagai `renewed`:
     *  - perpanjangan dari addendum lain → parent addendum
     *  - perpanjangan pertama (dari kontrak) → kontrak induk
     * Hanya transisi dari status active/expired agar aman.
     */
    private function markParentRenewed(Addendum $addendum): void
    {
        if ($addendum->parent_addendum_id && $addendum->parentAddendum) {
            $parent = $addendum->parentAddendum;
            if (in_array($parent->status, ['active', 'expired'])) {
                $parent->update(['status' => 'renewed']);
            }
            return;
        }

        if ($addendum->contract && in_array($addendum->contract->status, ['active', 'expired'])) {
            $addendum->contract->update(['status' => 'renewed']);
        }
    }
}
