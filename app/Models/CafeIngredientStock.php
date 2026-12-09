<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeIngredientStock extends Model
{
    use HasFactory;

    protected $table = 'cafe_ingredient_stocks';

    protected $fillable = [
        'location_id',
        'cafe_ingredient_id',
        'current_stock',
        'low_stock_threshold',
    ];

    protected $casts = [
        'current_stock' => 'float',
        'low_stock_threshold' => 'float',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(CafeIngredient::class, 'cafe_ingredient_id');
    }

    public function getEffectiveThresholdAttribute(): float
    {
        if ($this->low_stock_threshold !== null) {
            return (float) $this->low_stock_threshold;
        }

        return (float) ($this->ingredient?->low_stock_threshold ?? 0);
    }
}
