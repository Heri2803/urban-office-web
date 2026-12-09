<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratDomisili extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'surat_domisilis';

    protected $fillable = [
        'nomor_surat',
        'transaction_id',
        'contract_id',
        'location_id',
        'company_name',
        'tenant_name',
        'identity_type',
        'nik',
        'npwp',
        'position',
        'building_address',
        'issued_date',
        'valid_until',
        'signatory_name',
        'signatory_position',
        'file_path',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'valid_until' => 'date',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ==========================================
    // NUMBER GENERATOR HELPER
    // ==========================================

    /**
     * Konversi angka bulan ke format Romawi (1 -> I, 9 -> IX, 12 -> XII)
     */
    public static function romanizeMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        return $map[$month] ?? 'I';
    }

    /**
     * Generate format nomor surat domisili berikutnya.
     * Format: {XXX}/UO/SKD/{BRANCH_CODE}/{ROMAN_MONTH}/{YEAR_2DIGIT}
     * Contoh: 001/UO/SKD/SO/IX/26
     */
    public static function generateNextNomorSurat(?Location $location = null, ?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : now();
        $year2Digit = $date->format('y');
        $romanMonth = self::romanizeMonth((int) $date->format('n'));
        $branchCode = $location ? $location->branch_code : 'SO';

        // Hitung total surat domisili yang dibuat pada tahun bersangkutan
        $yearStart = $date->copy()->startOfYear()->toDateString();
        $yearEnd   = $date->copy()->endOfYear()->toDateString();

        $countThisYear = self::withTrashed()
            ->whereBetween('issued_date', [$yearStart, $yearEnd])
            ->count();

        $nextSequence = str_pad($countThisYear + 1, 3, '0', STR_PAD_LEFT);

        return "{$nextSequence}/UO/SKD/{$branchCode}/{$romanMonth}/{$year2Digit}";
    }
}
