<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCommissionRule extends Model
{
    use HasFactory;

    protected $table = 'affiliate_commission_rules';

    protected $fillable = [
        'name',
        'commission_percentage',
        'room_type_id',
        'location_id',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'commission_percentage' => 'decimal:2',
        'is_active'             => 'boolean',
    ];

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
