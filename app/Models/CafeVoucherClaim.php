<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeVoucherClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_cafe_voucher_id',
        'cafe_transaction_id',
        'location_id',
        'admin_id',
        'claim_channel',
        'quota_unit',
        'quota_used',
        'discount_amount',
        'claim_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'quota_used' => 'integer',
        'discount_amount' => 'integer',
        'claim_date' => 'date',
    ];

    public function userVoucher()
    {
        return $this->belongsTo(UserCafeVoucher::class, 'user_cafe_voucher_id');
    }

    public function cafeTransaction()
    {
        return $this->belongsTo(Transaction::class, 'cafe_transaction_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
