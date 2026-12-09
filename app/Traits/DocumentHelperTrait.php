<?php

namespace App\Traits;

use App\Models\Contract;
use App\Services\PrivateOffice\LeasePeriodService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

trait DocumentHelperTrait
{
    private function calculateEndDate($transaction, Carbon $start): string
    {
        if (!empty($transaction->custom_end_date)) {
            return Carbon::parse($transaction->custom_end_date)->toDateString();
        }

        $end = $start->copy();
        if ($transaction->tahun > 0) {
            $end->addYears($transaction->tahun);
        } elseif ($transaction->bulan > 0) {
            $end->addMonths($transaction->bulan);
        } elseif ($transaction->minggu > 0) {
            $end->addWeeks($transaction->minggu);
        } elseif ($transaction->hari > 0) {
            $end->addDays($transaction->hari);
        } else {
            $end->addYear();
        }

        return $end->subDay()->toDateString();
    }

    /**
     * Konversi nominal Rupiah ke terbilang Indonesia
     * Contoh: 5005000 → "lima juta lima ribu"
     */
    private function amountToWords(int $amount): string
    {
        if ($amount === 0) return 'nol';

        $satuan = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam',
            'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
            'dua belas', 'tiga belas', 'empat belas', 'lima belas',
            'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'
        ];

        $puluhan = [
            '', '', 'dua puluh', 'tiga puluh', 'empat puluh', 'lima puluh',
            'enam puluh', 'tujuh puluh', 'delapan puluh', 'sembilan puluh'
        ];

        $convert = function (int $n) use (&$convert, $satuan, $puluhan): string {
            if ($n === 0)        return '';
            if ($n < 20)         return $satuan[$n];
            if ($n < 100)        return trim($puluhan[(int)($n / 10)] . ' ' . $satuan[$n % 10]);
            if ($n < 200)        return 'seratus ' . $convert($n - 100);
            if ($n < 1000)       return $satuan[(int)($n / 100)] . ' ratus ' . $convert($n % 100);
            if ($n < 2000)       return 'seribu ' . $convert($n - 1000);
            if ($n < 1000000)    return $convert((int)($n / 1000)) . ' ribu ' . $convert($n % 1000);
            if ($n < 1000000000) return $convert((int)($n / 1000000)) . ' juta ' . $convert($n % 1000000);
            return $convert((int)($n / 1000000000)) . ' miliar ' . $convert($n % 1000000000);
        };

        return trim(preg_replace('/\s+/', ' ', $convert($amount)));
    }

    /**
     * Konversi angka kecil ke teks Indonesia untuk durasi
     * Contoh: 1 → 'satu', 14 → 'empat belas'
     */
    private function numberToWords(int $number): string
    {
        if ($number <= 0) {
            return (string) $number;
        }

        return $this->amountToWords($number);
    }

    /**
     * Format teks durasi kontrak berdasarkan rentang start_date dan end_date
     * Contoh: 12 bulan -> "1 (satu) tahun", 14 bulan 10 hari -> "14 (empat belas) bulan 10 (sepuluh) hari"
     */
    private function formatDurationText($startDate, $endDate, $defaultBulan = null, $defaultTahun = null): string
    {
        if ($startDate && $endDate) {
            $start = \Carbon\Carbon::parse($startDate)->startOfDay();
            $end   = \Carbon\Carbon::parse($endDate)->startOfDay();

            if ($end->gte($start)) {
                $period = LeasePeriodService::decomposeInclusivePeriod($start->toDateString(), $end->toDateString());
                $months = (int) $period['months'];
                $days   = (int) $period['days'];

                if ($days === 0 && $months > 0 && $months % 12 === 0) {
                    $years = intdiv($months, 12);
                    return $years . ' (' . $this->numberToWords($years) . ') tahun';
                }

                return LeasePeriodService::formatDurationText(
                    $months,
                    $days,
                    fn (int $n) => $this->numberToWords($n)
                );
            }
        }

        if ($defaultTahun && $defaultTahun > 0) {
            return $defaultTahun . ' (' . $this->numberToWords($defaultTahun) . ') tahun';
        }

        $bulan = $defaultBulan ?? 12;
        return $bulan . ' (' . $this->numberToWords($bulan) . ') bulan';
    }

    /**
     * Konversi number ke huruf romawi
     * Contoh: 4 → 'IV', 9 → 'IX'
     */
    private function romanize(int $number): string
    {
        $map = [
            'M'  => 1000, 'CM' => 900, 'D'  => 500, 'CD' => 400,
            'C'  => 100,  'XC' => 90,  'L'  => 50,  'XL' => 40,
            'X'  => 10,   'IX' => 9,   'V'  => 5,   'IV' => 4,
            'I'  => 1,
        ];

        $result = '';
        foreach ($map as $roman => $value) {
            while ($number >= $value) {
                $result .= $roman;
                $number -= $value;
            }
        }
        return $result;
    }

    /**
     * Generate public token untuk QR code verifikasi kontrak / addendum
     */
    private function generatePublicToken($entity): string
    {
        $token = hash('sha256', $entity->id . Str::random(40) . now()->timestamp);
        
        $entity->update([
            'public_token'     => $token,
            'token_expires_at' => null, // permanent, sesuaikan jika perlu
        ]);

        return $token;
    }

    /**
     * Generate QR code sebagai base64 string untuk embed di PDF
     */
    private function generateQrCodeBase64(string $token, string $routeName = 'contract.public.verify'): string
    {
        $url = route($routeName, ['token' => $token]);

        // Ganti png → svg, tidak butuh imagick
        $qrSvg = QrCode::format('svg')
                    ->size(180)
                    ->margin(1)
                    ->errorCorrection('H')
                    ->generate($url);

        // Bersihkan XML declaration jika ada agar parser DomPDF tidak error
        $cleanSvg = preg_replace('/<\?xml.*?\?>/i', '', (string) $qrSvg);

        return 'data:image/svg+xml;base64,' . base64_encode(trim($cleanSvg));
    }

    // =========================================================
    // TANDA TANGAN (TTD)
    // =========================================================

    /**
     * TTD Pihak Pertama (Direktur) — gambar STATIS dari template asset
     * `public/assets/TT.png`. Dikembalikan sebagai data URI base64
     * agar aman di-embed oleh DomPDF (tidak perlu akses filesystem saat render).
     */
    private function directorSignatureBase64(): ?string
    {
        $path = public_path('assets/TT.png');

        if (!is_file($path)) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode(file_get_contents($path));
    }

    /**
     * TTD Pihak Kedua (customer) yang tersimpan → data URI untuk PDF.
     *
     * @param  \App\Models\Contract|\App\Models\Addendum  $entity  punya kolom signature_path
     */
    private function customerSignatureBase64($entity): ?string
    {
        if (empty($entity->signature_path) || !Storage::disk('public')->exists($entity->signature_path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($entity->signature_path);
        $mime  = Storage::disk('public')->mimeType($entity->signature_path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * E-Materai yang tersimpan → data URI untuk PDF.
     *
     * @param  \App\Models\Contract|\App\Models\Addendum  $entity  punya kolom ematerai_path
     */
    private function emateraiBase64($entity): ?string
    {
        if (empty($entity->ematerai_path) || !Storage::disk('public')->exists($entity->ematerai_path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($entity->ematerai_path);
        $mime  = Storage::disk('public')->mimeType($entity->ematerai_path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * Simpan gambar TTD dari canvas (data URL base64) ke storage publik.
     * Mengembalikan path relatif (mis. "signatures/contract-12-...png").
     *
     * @throws \InvalidArgumentException bila data URL tidak valid / rusak / terlalu besar.
     */
    private function storeSignatureImage(string $dataUrl, string $prefix): string
    {
        if (!preg_match('#^data:image/(png|jpe?g);base64,#', $dataUrl, $m)) {
            throw new \InvalidArgumentException('Format tanda tangan tidak valid.');
        }

        $ext  = ($m[1] === 'jpg') ? 'jpeg' : $m[1];
        $data = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $data = base64_decode(strtr($data, ' ', '+'), true);

        if ($data === false || strlen($data) < 100) {
            throw new \InvalidArgumentException('Data tanda tangan rusak atau kosong.');
        }

        if (strlen($data) > 2 * 1024 * 1024) { // maks 2 MB
            throw new \InvalidArgumentException('Ukuran tanda tangan terlalu besar (maks 2MB).');
        }

        $path = 'signatures/' . $prefix . '-' . now()->format('YmdHis') . '-' . Str::random(6) . '.' . $ext;
        Storage::disk('public')->put($path, $data);

        return $path;
    }
}
