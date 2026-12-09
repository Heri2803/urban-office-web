<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MitraPayout extends Model
{
    use HasFactory;

    protected $table = 'mitra_payouts';

    protected $fillable = [
        'mitra_id',
        'location_id',
        'payout_number',
        'period_month',
        'period_year',
        'total_gross_revenue',
        'revenue_share_percentage',
        'mitra_amount',
        'company_amount',
        'status',
        'transfer_date',
        'bank_reference',
        'transfer_proof_path',
        'notes',
    ];

    protected $casts = [
        'period_month' => 'integer',
        'period_year' => 'integer',
        'total_gross_revenue' => 'float',
        'revenue_share_percentage' => 'integer',
        'mitra_amount' => 'float',
        'company_amount' => 'float',
        'transfer_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function mitra()
    {
        return $this->belongsTo(Mitra::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function isPaid()
    {
        return $this->status === 'paid';
    }

    public function isPending()
    {
        return in_array($this->status, ['pending', 'processing']);
    }

    public function getPeriodLabelAttribute()
    {
        if ($this->period_month && $this->period_year) {
            $monthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];
            return ($monthNames[$this->period_month] ?? '') . ' ' . $this->period_year;
        }
        return 'Penarikan Dana';
    }

    public function getLocationNameAttribute()
    {
        return $this->location?->name ?? 'Komisi Kemitraan';
    }
}
