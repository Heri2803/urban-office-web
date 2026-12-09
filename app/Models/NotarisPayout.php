<?php

namespace App\Models;

use App\Constants\NotarisConstants;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotarisPayout extends Model
{
    use HasFactory;

    protected $table = 'notaris_payouts';

    protected $fillable = [
        'payout_number',
        'notaris_profile_id',
        'notaris_service_request_id',
        'amount',
        'status',
        'payout_date',
        'payment_proof_path',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'requested_by',
        'approved_by',
        'notes',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'payout_date' => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    protected $appends = [
        'transfer_proof',
    ];

    public function getTransferProofAttribute(): ?string
    {
        return $this->attributes['payment_proof_path'] ?? $this->attributes['transfer_proof'] ?? null;
    }

    public function getBankNameAttribute(): ?string
    {
        return !empty($this->attributes['bank_name'])
            ? $this->attributes['bank_name']
            : ($this->notarisProfile?->bank_name ?? null);
    }

    public function getBankAccountNumberAttribute(): ?string
    {
        return !empty($this->attributes['bank_account_number'])
            ? $this->attributes['bank_account_number']
            : ($this->notarisProfile?->bank_account_number ?? null);
    }

    public function getBankAccountHolderAttribute(): ?string
    {
        return !empty($this->attributes['bank_account_holder'])
            ? $this->attributes['bank_account_holder']
            : ($this->notarisProfile?->bank_account_holder ?? null);
    }

    public function notarisProfile(): BelongsTo
    {
        return $this->belongsTo(NotarisProfile::class, 'notaris_profile_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(NotarisServiceRequest::class, 'notaris_service_request_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', NotarisConstants::PAYOUT_PENDING);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', NotarisConstants::PAYOUT_PAID);
    }

    public static function generatePayoutNumber(): string
    {
        $prefix = 'PO-NOT-' . date('Ymd') . '-';
        $last = self::where('payout_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('payout_number');

        if ($last) {
            $seq = (int) substr($last, -4) + 1;
        } else {
            $seq = 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
