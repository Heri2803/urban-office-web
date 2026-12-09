<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCommission extends Model
{
    use HasFactory;

    protected $table = 'affiliate_commissions';

    protected $fillable = [
        'affiliate_profile_id',
        'transaction_id',
        'invoice_id',
        'location_id',
        'gross_amount',
        'commission_percentage',
        'commission_amount',
        'status',
        'paid_at',
        'paid_by',
        'payment_reference',
        'payout_proof_file',
        'notes',
    ];

    protected $casts = [
        'gross_amount'          => 'decimal:2',
        'commission_percentage' => 'decimal:2',
        'commission_amount'     => 'decimal:2',
        'paid_at'               => 'datetime',
    ];

    public function affiliateProfile(): BelongsTo
    {
        return $this->belongsTo(AffiliateProfile::class, 'affiliate_profile_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function paidByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeEarned($query)
    {
        return $query->where('status', 'earned');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }
}
