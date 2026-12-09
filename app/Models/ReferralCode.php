<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ReferralCode extends Model
{
    use HasFactory;

    protected $table = 'referral_codes';

    protected $fillable = [
        'code',
        'referrer_type',
        'referrer_id',
        'commission_type',
        'commission_value',
        'max_uses',
        'uses_count',
        'is_active',
        'valid_from',
        'valid_until',
        'notes',
    ];

    protected $casts = [
        'commission_value' => 'decimal:2',
        'max_uses'         => 'integer',
        'uses_count'       => 'integer',
        'is_active'        => 'boolean',
        'valid_from'       => 'datetime',
        'valid_until'      => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    /**
     * Relasi Polymorphic ke pemilik kode referral (Mitra, NotarisProfile, dll)
     */
    public function referrer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope untuk kode referral yang aktif dan masih dalam periode berlaku
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            });
    }

    /**
     * Cek apakah kode referral masih valid dan belum melampaui kuota
     */
    public function isAvailable(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->valid_from && now()->lt($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && now()->gt($this->valid_until)) {
            return false;
        }

        if ($this->max_uses !== null && $this->uses_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    /**
     * Tambah counter penggunaan kode referral
     */
    public function incrementUsage(): void
    {
        $this->increment('uses_count');
    }
}
