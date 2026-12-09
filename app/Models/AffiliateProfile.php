<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateProfile extends Model
{
    use HasFactory;

    protected $table = 'affiliate_profiles';

    protected $fillable = [
        'user_id',
        'referral_token',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'total_clicks',
        'is_active',
    ];

    protected $casts = [
        'total_clicks' => 'integer',
        'is_active'    => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class, 'affiliate_profile_id');
    }

    public function getReferralUrlAttribute(): string
    {
        return url('/ref/' . $this->referral_token);
    }

    public function totalEarnedCommission(): float
    {
        return (float) $this->commissions()->whereIn('status', ['earned', 'paid'])->sum('commission_amount');
    }

    public function totalPaidCommission(): float
    {
        return (float) $this->commissions()->where('status', 'paid')->sum('commission_amount');
    }

    public function totalPendingCommission(): float
    {
        return (float) $this->commissions()->where('status', 'pending')->sum('commission_amount');
    }

    public function availableCommission(): float
    {
        return (float) $this->commissions()->where('status', 'earned')->sum('commission_amount');
    }

    public function totalConversions(): int
    {
        return $this->commissions()->whereIn('status', ['earned', 'paid'])->count();
    }
}
