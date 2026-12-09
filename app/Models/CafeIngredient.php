<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeIngredient extends Model
{
    use HasFactory;

    protected $table = 'cafe_ingredients';

    protected $fillable = [
        'name',
        'unit',
        'purchase_unit',
        'conversion_factor',
        'low_stock_threshold',
        'purchase_url',
        'is_active',
    ];

    protected $casts = [
        'conversion_factor' => 'float',
        'low_stock_threshold' => 'float',
        'is_active' => 'boolean',
    ];

    public function stocks()
    {
        return $this->hasMany(CafeIngredientStock::class, 'cafe_ingredient_id');
    }

    public function movements()
    {
        return $this->hasMany(CafeStockMovement::class, 'cafe_ingredient_id');
    }

    public function recipes()
    {
        return $this->hasMany(CafeMenuRecipe::class, 'cafe_ingredient_id');
    }
}
