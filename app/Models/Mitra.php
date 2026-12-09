<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Mitra extends Model
{
    use HasFactory;

    protected $table = 'mitra';

    protected $fillable = [
        'nama_lengkap_ktp',
        'alamat_email',
        'alamat_properti',
        'nik',
        'foto_properti_path',
        'status',
    ];

    // Opsional: Pastikan kolom tanggal adalah Carbon instance
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::deleting(function ($mitra) {
            $mitra->referralCodeRecord()->delete();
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
     * Accessor untuk kode referral mitra (string)
     */
    public function getReferralCodeAttribute(): ?string
    {
        return $this->referralCodeRecord?->code ?? ('REF-MITRA-' . $this->id);
    }

    /**
     * Accessor untuk persentase komisi referral mitra (float)
     */
    public function getReferralCommissionPercentageAttribute(): float
    {
        return (float) ($this->referralCodeRecord?->commission_value ?? 5.00);
    }

    /**
     * Relasi ke user (satu mitra punya satu user)
     */
    public function user()
    {
        return $this->hasOne(User::class, 'mitra_id');
    }

    public function locations()
    {
        return $this->hasMany(Location::class);
    }

    /**
     * Cek apakah mitra sudah approved/active
     */
    public function isApproved()
    {
        return in_array($this->status, ['approved', 'active']);
    }

    /**
     * Cek apakah status pending
     */
    public function isPending()
    {
        return $this->status === 'pending';
    }
}