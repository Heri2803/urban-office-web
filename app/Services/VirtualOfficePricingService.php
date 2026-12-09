<?php

namespace App\Services;

use InvalidArgumentException;

class VirtualOfficePricingService
{
    public const MIN_MONTHS = 12;
    public const MAX_MONTHS = 60;

    public function durationInMonths(string $type, int $value): int
    {
        $months = match ($type) {
            'year', 'yearly' => $value * 12,
            'month', 'monthly' => $value,
            default => throw new InvalidArgumentException('Satuan durasi Virtual Office tidak valid.'),
        };

        if ($months < self::MIN_MONTHS || $months > self::MAX_MONTHS) {
            throw new InvalidArgumentException('Durasi Virtual Office harus antara 1 sampai 5 tahun.');
        }

        return $months;
    }

    public function calculateSubtotal(float $monthlyPrice, int $months): int
    {
        if ($monthlyPrice <= 0) {
            throw new InvalidArgumentException('Harga paket Virtual Office tidak valid.');
        }

        if ($months < self::MIN_MONTHS || $months > self::MAX_MONTHS) {
            throw new InvalidArgumentException('Durasi Virtual Office harus antara 1 sampai 5 tahun.');
        }

        return (int) round($monthlyPrice * $months);
    }
}
