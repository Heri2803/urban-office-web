<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeMenuRecipe extends Model
{
    use HasFactory;

    protected $table = 'cafe_menu_recipes';

    protected $fillable = [
        'lunch_option_id',
        'cafe_ingredient_id',
        'quantity_required',
    ];

    protected $casts = [
        'quantity_required' => 'float',
    ];

    public function menu()
    {
        return $this->belongsTo(LunchOption::class, 'lunch_option_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(CafeIngredient::class, 'cafe_ingredient_id');
    }
}
