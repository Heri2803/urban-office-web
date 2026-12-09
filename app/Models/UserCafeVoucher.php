<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserCafeVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'cafe_voucher_rule_id',
        'transaction_id',
        'voucher_type',
        'quota_unit',
        'quota_total',
        'quota_used',
        'monthly_quota',
        'max_price_per_cup',
        'allowed_menu_ids',
        'last_claim_month',
        'last_claim_year',
        'months_activated',
        'valid_until',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'quota_total' => 'integer',
        'quota_used' => 'integer',
        'monthly_quota' => 'integer',
        'max_price_per_cup' => 'integer',
        'allowed_menu_ids' => 'array',
        'last_claim_month' => 'integer',
        'last_claim_year' => 'integer',
        'months_activated' => 'integer',
        'valid_until' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rule()
    {
        return $this->belongsTo(CafeVoucherRule::class, 'cafe_voucher_rule_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function claims()
    {
        return $this->hasMany(CafeVoucherClaim::class, 'user_cafe_voucher_id');
    }
}
