<?php

namespace App\Services\PrivateOffice;

use App\Models\Contract;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LeasePeriodService
{
    public function resolvePeriod(string $start, string $unit, int $duration): array
    {
        $months = match ($unit) {
            'monthly', 'month' => $duration,
            'yearly', 'year' => $duration * 12,
            default => 0,
        };
        if ($duration < 1 || $months < 1 || $months > config('private_office.max_months', 60)) {
            throw ValidationException::withMessages(['duration' => 'Durasi PO harus 1–60 bulan.']);
        }
        $date = CarbonImmutable::parse($start)->startOfDay();

        return [$date->toDateString(), $date->addMonthsNoOverflow($months)->subDay()->toDateString(), $months];
    }

    /**
     * Validasi dan hitung akumulasi periode sewa berbasis tanggal berakhir custom (inklusif kalender).
     *
     * @return array{0: string, 1: string, 2: int, 3: int, 4: string}
     */
    public function resolveCustomEndDate(string $start, string $end, string $label = 'PO'): array
    {
        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->startOfDay();

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'custom_end_date' => 'Tanggal berakhir harus sama dengan atau setelah tanggal mulai.',
            ]);
        }

        $maxMonths = (int) config('private_office.max_months', 60);
        $maxEnd = $startDate->addMonthsNoOverflow($maxMonths)->subDay();
        if ($endDate->gt($maxEnd)) {
            throw ValidationException::withMessages([
                'custom_end_date' => "Maksimal tanggal berakhir {$label} adalah {$maxMonths} bulan dari tanggal mulai.",
            ]);
        }

        ['months' => $months, 'days' => $days] = self::decomposeInclusivePeriod(
            $startDate->toDateString(),
            $endDate->toDateString()
        );

        return [
            $startDate->toDateString(),
            $endDate->toDateString(),
            $months,
            $days,
            self::formatDurationText($months, $days),
        ];
    }

    /**
     * Pecah rentang tanggal inklusif menjadi total bulan kalender dan sisa hari.
     *
     * @return array{months: int, days: int}
     */
    public static function decomposeInclusivePeriod(string $start, string $end): array
    {
        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->startOfDay();

        if ($endDate->lt($startDate)) {
            return ['months' => 0, 'days' => 0];
        }

        // Tambah 1 hari pada endDate karena masa sewa berakhir inklusif (sejalan dengan aturan H-1).
        $diff = $startDate->diff($endDate->addDay());

        return [
            'months' => ($diff->y * 12) + $diff->m,
            'days' => $diff->d,
        ];
    }

    /**
     * Format durasi bulan/hari untuk tampilan invoice maupun redaksi akta legal (dengan terbilang opsional).
     */
    public static function formatDurationText(int $months, int $days = 0, ?callable $terbilang = null): string
    {
        $formatPart = static function (int $value, string $unit) use ($terbilang): string {
            if ($terbilang === null) {
                return "{$value} {$unit}";
            }

            $words = trim((string) $terbilang($value)) ?: (string) $value;

            return "{$value} ({$words}) {$unit}";
        };

        $parts = [];
        if ($months > 0) {
            $parts[] = $formatPart($months, 'bulan');
        }
        if ($days > 0 || $months <= 0) {
            $parts[] = $formatPart(max(1, $days), 'hari');
        }

        return implode(' ', $parts);
    }

    /**
     * Ekstrak komponen durasi (months, days, duration_text) secara konsisten dari snapshot kontrak/addendum.
     *
     * @return array{months: int, days: int, duration_text: string}
     */
    public static function snapshotPeriod(array $snapshot, ?string $fallbackStart = null, ?string $fallbackEnd = null): array
    {
        $periodMode = $snapshot['period_mode'] ?? 'duration';
        $hasExplicitDays = array_key_exists('days', $snapshot);

        if ($hasExplicitDays && array_key_exists('months', $snapshot)) {
            $months = max(0, (int) $snapshot['months']);
            $days = max(0, (int) $snapshot['days']);
        } elseif ($periodMode === 'custom_end_date') {
            $startStr = $snapshot['start_date'] ?? $fallbackStart;
            $endStr = $snapshot['end_date'] ?? $fallbackEnd;
            if (! empty($startStr) && ! empty($endStr)) {
                ['months' => $months, 'days' => $days] = self::decomposeInclusivePeriod((string) $startStr, (string) $endStr);
            } else {
                $months = max(1, (int) ($snapshot['months'] ?? 1));
                $days = 0;
            }
        } else {
            $months = max(1, (int) ($snapshot['months'] ?? 1));
            $days = 0;
        }

        $durationText = ! empty($snapshot['duration_text'])
            ? (string) $snapshot['duration_text']
            : self::formatDurationText($months, $days);

        return [
            'months' => $months,
            'days' => $days,
            'duration_text' => $durationText,
        ];
    }

    /**
     * Format label durasi kontrak PO untuk tampilan list & detail admin (prioritas snapshot -> transaksi -> rentang tanggal).
     */
    public static function contractDurationLabel(Contract $contract): string
    {
        $snapshot = is_array($contract->po_snapshot) ? $contract->po_snapshot : [];
        if (! empty($snapshot['duration_text'])) {
            return ucwords((string) $snapshot['duration_text']);
        }
        if (($snapshot['period_mode'] ?? 'duration') === 'custom_end_date' && $contract->start_date && $contract->end_date) {
            return ucwords(self::snapshotPeriod(
                $snapshot,
                $contract->start_date->toDateString(),
                $contract->end_date->toDateString()
            )['duration_text']);
        }

        $trx = $contract->transaction;
        if ($trx?->tahun > 0) {
            return $trx->tahun . ' Tahun';
        }
        if ($trx?->bulan > 0 && $trx?->hari > 0) {
            return $trx->bulan . ' Bulan ' . $trx->hari . ' Hari';
        }
        if ($trx?->bulan > 0) {
            return $trx->bulan . ' Bulan';
        }
        if ($trx?->hari > 0) {
            return $trx->hari . ' Hari';
        }
        if ($contract->start_date && $contract->end_date) {
            $diffDays = max(1, (int) $contract->start_date->diffInDays($contract->end_date));

            return $diffDays < 27
                ? ($diffDays . ' Hari')
                : (($snapshot['months'] ?? max(1, (int) round($diffDays / 30))) . ' Bulan');
        }

        $period = is_array($snapshot['period'] ?? null) ? $snapshot['period'] : [];

        return ($period['duration'] ?? $snapshot['months'] ?? 1) . ' ' . (($period['duration_type'] ?? 'month') === 'year' ? 'Tahun' : 'Bulan');
    }
}
