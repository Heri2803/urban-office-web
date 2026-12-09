<?php

namespace App\Traits;

use Carbon\Carbon;

trait RoomAvailabilityTrait
{
    /**
     * Hitung waktu selesai booking dari paket + durasi.
     *
     * @param  string  $paket      hourly|daily|weekly|monthly|yearly
     * @param  array   $durations  ['jam'=>, 'hari'=>, 'minggu'=>, 'bulan'=>, 'tahun'=>]
     * @param  Carbon  $start      waktu mulai booking
     * @return Carbon              waktu selesai booking
     */
    public function calcBookingEnd(?string $paket, array $durations, Carbon $start): Carbon
    {
        $end = $start->copy();

        switch ($paket) {
            case 'yearly':
                $end->addYears(max(1, (int) ($durations['tahun'] ?? 1)));
                break;
            case 'monthly':
                $end->addMonths(max(1, (int) ($durations['bulan'] ?? 1)));
                break;
            case 'weekly':
                $end->addWeeks(max(1, (int) ($durations['minggu'] ?? 1)));
                break;
            case 'daily':
                $end->addDays(max(1, (int) ($durations['hari'] ?? 1)));
                break;
            case 'hourly':
                $end->addHours(max(1, (int) ($durations['jam'] ?? 1)));
                break;
            default:
                $end->addHour(); // fallback aman 1 jam
                break;
        }

        return $end;
    }

    /**
     * Cek apakah dua rentang waktu saling tumpang tindih (interval overlap).
     * Konflik jika: start1 < end2 DAN end1 > start2.
     * (Kalau start persis sama dengan end lawan, dianggap TIDAK overlap.)
     */
    public function bookingsOverlap(Carbon $start1, Carbon $end1, Carbon $start2, Carbon $end2): bool
    {
        return $start1->lt($end2) && $end1->gt($start2);
    }
}
