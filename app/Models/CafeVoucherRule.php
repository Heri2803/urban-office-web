<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CafeVoucherRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'room_type_trigger',
        'paket_trigger',
        'service_category_id',
        'min_gross_amount',
        'voucher_type',
        'quota_unit',
        'quota_value',
        'monthly_quota_value',
        'duration_months',
        'valid_days',
        'follow_lease_expiry',
        'max_price_per_cup',
        'allowed_menu_ids',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'min_gross_amount' => 'integer',
        'quota_value' => 'integer',
        'monthly_quota_value' => 'integer',
        'duration_months' => 'integer',
        'valid_days' => 'integer',
        'follow_lease_expiry' => 'boolean',
        'max_price_per_cup' => 'integer',
        'allowed_menu_ids' => 'array',
        'is_active' => 'boolean',
    ];

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function userVouchers()
    {
        return $this->hasMany(UserCafeVoucher::class, 'cafe_voucher_rule_id');
    }
}
