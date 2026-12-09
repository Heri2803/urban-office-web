<?php

namespace App\Models;

use App\Constants\NotarisConstants;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class NotarisProfile extends Model
{
    use HasFactory;

    protected $table = 'notaris_profiles';

    protected $fillable = [
        'nama_lengkap',
        'office_name',
        'email',
        'phone',
        'nomor_sk',
        'sk_number',
        'wilayah_kerja',
        'city',
        'alamat_kantor',
        'office_address',
        'foto_path',
        'foto_sk_path',
        'foto_ktp_path',
        'fee_share',
        'commission_rate',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'status',
        'verified_at',
        'notes',
        'rejection_reason',
    ];

    protected $casts = [
        'fee_share'   => 'decimal:2',
        'verified_at' => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    protected $appends = [
        'referral_code',
        'referral_commission_percentage',
        'office_name',
        'sk_number',
        'city',
        'office_address',
        'commission_rate',
        'available_balance',
    ];

    protected static function booted()
    {
        static::deleting(function ($profile) {
            $profile->referralCodeRecord()->delete();
        });
    }

    /**
     * Relasi ke entitas kode referral terpusat (MorphOne)
     */
    public function referralCodeRecord(): MorphOne
    {
        return $this->morphOne(ReferralCode::class, 'referrer');
    }

    public function referralCode(): MorphOne
    {
        return $this->referralCodeRecord();
    }

    /**
     * Accessor untuk kode referral notaris (string)
     */
    public function getReferralCodeAttribute(): ?string
    {
        return $this->referralCodeRecord?->code;
    }

    /**
     * Accessor untuk persentase komisi bonus referral sewa VO notaris (float)
     */
    public function getReferralCommissionPercentageAttribute(): float
    {
        return (float) ($this->referralCodeRecord?->commission_value ?? 10.00);
    }

    /**
     * Akun User login yang terhubung dengan profil notaris ini (1:1)
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'notaris_profile_id');
    }

    /**
     * Daftar seluruh order yang ditugaskan ke notaris ini
     */
    public function requests(): HasMany
    {
        return $this->hasMany(NotarisServiceRequest::class, 'notaris_profile_id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(NotarisServiceRequest::class, 'notaris_profile_id');
    }

    /**
     * Riwayat pencairan komisi (payouts) notaris ini
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(NotarisPayout::class, 'notaris_profile_id');
    }

    /**
     * Cek apakah status profil sudah disetujui
     */
    public function isApproved(): bool
    {
        return $this->status === NotarisConstants::PROFILE_STATUS_APPROVED;
    }

    /**
     * Cek apakah status profil masih pending
     */
    public function isPending(): bool
    {
        return $this->status === NotarisConstants::PROFILE_STATUS_PENDING;
    }

    /**
     * Total komisi referral VO (Case 5) yang berhasil diperoleh notaris ini
     */
    public function getReferralEarningsAttribute(): float
    {
        $userId = $this->user?->id;
        $refCode = $this->referral_code;

        if (!$userId && !$refCode) {
            return 0.0;
        }

        return (float) NotarisServiceRequest::where('payment_status', NotarisConstants::PAYMENT_PAID)
            ->where(function ($q) use ($userId, $refCode) {
                if ($userId) {
                    $q->where('referral_user_id', $userId);
                }
                if ($refCode) {
                    $q->orWhere('referral_code', $refCode);
                }
            })
            ->sum('referral_fee_amount');
    }

    /**
     * Total komisi bersih yang berhasil diperoleh notaris ini dari order selesai + bonus referral
     */
    public function getTotalEarningsAttribute(): float
    {
        $serviceFees = (float) $this->requests()
            ->where('status', NotarisConstants::STATUS_COMPLETED)
            ->sum('notaris_fee');

        return $serviceFees + $this->referral_earnings;
    }

    /**
     * Total komisi yang sudah berhasil dicairkan
     */
    public function getTotalPaidOutAttribute(): float
    {
        return (float) $this->payouts()
            ->where('status', NotarisConstants::PAYOUT_PAID)
            ->sum('amount');
    }

    /**
     * Saldo komisi yang belum dicairkan
     */
    public function getAvailableBalanceAttribute(): float
    {
        return max(0, $this->total_earnings - ($this->total_paid_out + $this->pending_payouts));
    }

    public function getTotalEarnedAttribute(): float
    {
        return $this->total_earnings;
    }

    public function getPendingPayoutsAttribute(): float
    {
        return (float) $this->payouts()
            ->where('status', NotarisConstants::PAYOUT_PENDING)
            ->sum('amount');
    }

    public function getPaidPayoutsAttribute(): float
    {
        return $this->total_paid_out;
    }

    // ==========================================
    // FIELD ALIASES (Compatibility Accessors/Mutators)
    // ==========================================
    public function getOfficeNameAttribute(): ?string
    {
        return $this->attributes['nama_lengkap'] ?? null;
    }

    public function setOfficeNameAttribute($value): void
    {
        $this->attributes['nama_lengkap'] = $value;
    }

    public function getSkNumberAttribute(): ?string
    {
        return $this->attributes['nomor_sk'] ?? null;
    }

    public function setSkNumberAttribute($value): void
    {
        $this->attributes['nomor_sk'] = $value;
    }

    public function getCityAttribute(): ?string
    {
        return $this->attributes['wilayah_kerja'] ?? null;
    }

    public function setCityAttribute($value): void
    {
        $this->attributes['wilayah_kerja'] = $value;
    }

    public function getOfficeAddressAttribute(): ?string
    {
        return $this->attributes['alamat_kantor'] ?? null;
    }

    public function setOfficeAddressAttribute($value): void
    {
        $this->attributes['alamat_kantor'] = $value;
    }

    public function getCommissionRateAttribute(): ?float
    {
        return isset($this->attributes['fee_share']) ? (float) $this->attributes['fee_share'] : null;
    }

    public function setCommissionRateAttribute($value): void
    {
        $this->attributes['fee_share'] = $value;
    }
}
