<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use App\Traits\HasLocationScope;

class Location extends Model
{
    use HasFactory, HasLocationScope;

    protected $fillable = [
        'name', 'code', 'address', 'city_id', 'mitra_id',
        'is_active', 'is_cafe_enabled', 'cafe_voucher_claim_enabled',
        'cafe_monthly_voucher_cup_limit', 'cafe_monthly_voucher_amount_limit',
        'phone', 'open_time', 'close_time',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_cafe_enabled' => 'boolean',
        'cafe_voucher_claim_enabled' => 'boolean',
        'cafe_monthly_voucher_cup_limit' => 'integer',
        'cafe_monthly_voucher_amount_limit' => 'integer',
    ];

    protected static function booted()
    {
        static::created(function ($location) {
            Cache::forget("locations_city_{$location->city_id}");
        });

        static::updated(function ($location) {
            Cache::forget("locations_city_{$location->city_id}");
            if ($location->wasChanged('city_id')) {
                Cache::forget("locations_city_{$location->getOriginal('city_id')}");
            }
        });

        static::deleted(function ($location) {
            Cache::forget("locations_city_{$location->city_id}");
        });
    }

    public function servicePhotos()
    {
        return $this->hasMany(ServicePhoto::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function mitra()
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'location_id');
    }
    public function rooms()
    {
        return $this->hasMany(Room::class, 'location_id');
    }
    public function monthlyTaxReports(): HasMany
    {
        return $this->hasMany(MonthlyTaxReport::class);
    }

    // ========== TAMBAHKAN RELASI KE USERS ==========
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function admins()
    {
        return $this->hasMany(User::class)->where('role', 'admin');
    }

    public function customers()
    {
        return $this->hasMany(User::class)->where('role', 'customer');
    }

    public function suratDomisilis(): HasMany
    {
        return $this->hasMany(SuratDomisili::class, 'location_id');
    }

    /**
     * Mendapatkan kode cabang untuk format dokumen (misal: SO, KL).
     * Jika kolom code belum diisi, fallback cerdas berdasarkan nama cabang.
     */
    public function getBranchCodeAttribute(): string
    {
        if (!empty($this->attributes['code'])) {
            return strtoupper(trim($this->attributes['code']));
        }

        $name = strtoupper($this->name ?? '');
        if (str_contains($name, 'SOEKARNO') || str_contains($name, 'MERR') || str_contains($name, 'SURABAYA')) {
            return 'SO';
        }

        $clean = preg_replace('/[^A-Z]/', '', $name);
        return substr($clean, 0, 2) ?: 'SO';
    }

    public function roomTypes()
    {
        return $this->belongsToMany(RoomType::class, 'location_room_type')
                    ->withPivot('is_active', 'reason')
                    ->withTimestamps();
    }

    // ✅ HELPER: Get room types available and active at this location
    public function getAvailableRoomTypes()
    {
        return $this->roomTypes()
                    ->wherePivot('is_active', true)
                    ->get();
    }
}
