<?php

namespace App\Models;

use App\Constants\NotarisConstants;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NotarisServiceRequest extends Model
{
    use HasFactory;

    protected $table = 'notaris_service_requests';

    protected $appends = [
        'order_number',
        'gross_amount',
        'fee_notaris',
    ];

    protected $fillable = [
        'request_number',
        'order_number',
        'user_id',
        'applicant_name',
        'contract_id',
        'transaction_id',
        'notaris_profile_id',
        'notaris_service_id',
        'location_id',
        'company_name',
        'service_details',
        'total_package_price',
        'vo_component_price',
        'agreed_price',
        'official_fee_passthrough',
        'net_service_price',
        'notaris_fee_percentage',
        'notaris_fee',
        'urban_fee',
        'referral_code',
        'referral_type',
        'referral_user_id',
        'referral_fee_amount',
        'discount_amount',
        'discount_sponsor',
        'promo_id',
        'payment_status',
        'payment_type',
        'midtrans_order_id',
        'snap_token',
        'redirect_url',
        'expired_at',
        'paid_at',
        'payment_proof_path',
        'status',
        'assigned_at',
        'assigned_by',
        'started_at',
        'completed_at',
        'verified_at',
        'verified_by',
        'admin_notes',
        'notaris_notes',
        'cancellation_reason',
        'cancellation_fee',
        'refund_amount',
        'refund_bank_name',
        'refund_account_number',
        'refund_account_holder',
        'refund_proof_path',
        'refunded_at',
        'cancelled_by_type',
    ];

    protected $casts = [
        'total_package_price'      => 'decimal:2',
        'vo_component_price'       => 'decimal:2',
        'agreed_price'             => 'decimal:2',
        'official_fee_passthrough' => 'decimal:2',
        'net_service_price'        => 'decimal:2',
        'notaris_fee_percentage'   => 'decimal:2',
        'notaris_fee'              => 'decimal:2',
        'urban_fee'                => 'decimal:2',
        'referral_fee_amount'      => 'decimal:2',
        'discount_amount'          => 'decimal:2',
        'cancellation_fee'         => 'decimal:2',
        'refund_amount'            => 'decimal:2',
        'expired_at'               => 'datetime',
        'paid_at'                  => 'datetime',
        'assigned_at'              => 'datetime',
        'started_at'               => 'datetime',
        'completed_at'             => 'datetime',
        'verified_at'              => 'datetime',
        'refunded_at'              => 'datetime',
        'created_at'               => 'datetime',
        'updated_at'               => 'datetime',
    ];

    public function getApplicantNameAttribute($value): string
    {
        return !empty($value) ? $value : ($this->user?->name ?? 'Pemohon');
    }

    // ==========================================================
    // RELASI MODEL
    // ==========================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function isBundling(): bool
    {
        return ($this->service && $this->service->category === \App\Constants\NotarisConstants::CATEGORY_BUNDLING)
            || (float) ($this->vo_component_price ?? 0) > 0;
    }

    public function notarisProfile(): BelongsTo
    {
        return $this->belongsTo(NotarisProfile::class, 'notaris_profile_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(NotarisService::class, 'notaris_service_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function branchLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function referralUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referral_user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(NotarisServiceDocument::class, 'notaris_service_request_id');
    }

    public function inputDocuments(): HasMany
    {
        return $this->hasMany(NotarisServiceDocument::class, 'notaris_service_request_id')
                    ->where('type', NotarisConstants::DOC_TYPE_INPUT);
    }

    public function outputDocuments(): HasMany
    {
        return $this->hasMany(NotarisServiceDocument::class, 'notaris_service_request_id')
                    ->where('type', NotarisConstants::DOC_TYPE_OUTPUT);
    }

    public function payout(): HasOne
    {
        return $this->hasOne(NotarisPayout::class, 'notaris_service_request_id');
    }

    // ==========================================================
    // SCOPES UNTUK QUERY EFISIEN (ANTI N+1)
    // ==========================================================

    public function scopeForNotaris(Builder $query, int $notarisProfileId): Builder
    {
        return $query->where('notaris_profile_id', $notarisProfileId);
    }

    public function scopePendingAssignment(Builder $query): Builder
    {
        return $query->where('status', NotarisConstants::STATUS_PAID)
                     ->whereNull('notaris_profile_id');
    }

    public function scopeActiveOrders(Builder $query): Builder
    {
        return $query->whereIn('status', [
            NotarisConstants::STATUS_ASSIGNED,
            NotarisConstants::STATUS_IN_PROGRESS,
            NotarisConstants::STATUS_REVIEW,
        ]);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', NotarisConstants::STATUS_COMPLETED);
    }

    // ==========================================================
    // HELPER & ACCESSORS
    // ==========================================================

    /**
     * Generate Request Number unik: NSR-YYYYMMDD-XXXX
     */
    public static function generateRequestNumber(): string
    {
        $prefix = 'NSR-' . date('Ymd') . '-';
        $last = self::where('request_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('request_number');

        if ($last) {
            $seq = (int) substr($last, -4) + 1;
        } else {
            $seq = 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === NotarisConstants::PAYMENT_PAID;
    }

    public function isCompleted(): bool
    {
        return $this->status === NotarisConstants::STATUS_COMPLETED;
    }

    // ==========================================
    // FIELD ALIASES (Compatibility Accessors/Mutators)
    // ==========================================
    public function getOrderNumberAttribute(): ?string
    {
        return $this->attributes['request_number'] ?? null;
    }

    public function setOrderNumberAttribute($value): void
    {
        $this->attributes['request_number'] = $value;
    }

    public function getFeeNotarisAttribute(): ?float
    {
        return isset($this->attributes['notaris_fee']) ? (float) $this->attributes['notaris_fee'] : null;
    }

    public function setFeeNotarisAttribute($value): void
    {
        $this->attributes['notaris_fee'] = $value;
    }

    public function getFeeUrbanAttribute(): ?float
    {
        return isset($this->attributes['urban_fee']) ? (float) $this->attributes['urban_fee'] : null;
    }

    public function setFeeUrbanAttribute($value): void
    {
        $this->attributes['urban_fee'] = $value;
    }

    public function getPassthroughPnbpAttribute(): ?float
    {
        return isset($this->attributes['official_fee_passthrough']) ? (float) $this->attributes['official_fee_passthrough'] : null;
    }

    public function setPassthroughPnbpAttribute($value): void
    {
        $this->attributes['official_fee_passthrough'] = $value;
    }

    public function getTotalPriceAttribute(): ?float
    {
        return (float) ($this->attributes['total_package_price'] ?? $this->attributes['agreed_price'] ?? 0);
    }

    public function getGrossAmountAttribute(): float
    {
        return (float) ($this->attributes['total_package_price'] ?? 0);
    }

    public function getMidtransSnapTokenAttribute(): ?string
    {
        return $this->attributes['snap_token'] ?? null;
    }

    public function setMidtransSnapTokenAttribute(?string $value): void
    {
        $this->attributes['snap_token'] = $value;
    }

    public function getNotesAttribute(): ?string
    {
        return $this->attributes['notaris_notes'] ?? null;
    }

    public function setNotesAttribute($value): void
    {
        $this->attributes['notaris_notes'] = $value;
    }
}
