<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBonus extends Model
{
    protected $fillable = [
        'user_id',
        'bonus_rule_id',
        'transaction_id',
        'bonus_type',
        'bonus_hours_total',
        'bonus_hours_used',
        'monthly_quota_hours',
        'valid_until',
        'status',
        'notes',
        'created_by',
        'last_claim_month',
        'last_claim_year',
        'months_activated'
    ];

    protected $casts = [
        'valid_until' => 'date',
        'bonus_hours_total' => 'integer',
        'bonus_hours_used' => 'integer',
        'monthly_quota_hours' => 'integer',
        'last_claim_month' => 'integer',
        'last_claim_year' => 'integer',
        'months_activated' => 'integer'
    ];

    /**
     * Durasi (bulan) untuk bonus monthly, diturunkan dari kuota & total.
     * Aman terhadap kuota 0/null.
     */
    public function getDurationMonthsAttribute(): int
    {
        if ($this->bonus_type !== 'monthly' || !$this->monthly_quota_hours) {
            return 0;
        }

        return (int) ceil($this->bonus_hours_total / $this->monthly_quota_hours);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function bonusRule()
    {
        return $this->belongsTo(BonusRule::class);
    }

    public function claims()
    {
        return $this->hasMany(BonusClaim::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Helper method
    public function getRemainingHoursAttribute()
    {
        return $this->bonus_hours_total - $this->bonus_hours_used;
    }
}