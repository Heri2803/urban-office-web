<?php
// app/Models/LunchOption.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LunchOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'description', 
        'image',
        'price',
        'hpp_factor_percent',
        'is_available',
        'location_id'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'hpp_factor_percent' => 'float',
        'is_available' => 'boolean'
    ];

    protected $appends = [
        'image_url',
    ];

    // Relationships
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function transactionLunches()
    {
        return $this->hasMany(TransactionLunch::class);
    }

    public function recipes()
    {
        return $this->hasMany(CafeMenuRecipe::class, 'lunch_option_id');
    }

    // Accessors
    public function getImageUrlAttribute(): string
    {
        if (!empty($this->image)) {
            // Jika sudah berupa URL penuh (misal URL placeholder/external)
            if (filter_var($this->image, FILTER_VALIDATE_URL)) {
                return $this->image;
            }
            return '/storage/' . ltrim($this->image, '/');
        }

        // Default placeholder berdasarkan category
        return match ($this->category) {
            'minuman' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?w=400&auto=format&fit=crop&q=80',
            'snack'   => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=400&auto=format&fit=crop&q=80',
            default   => 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?w=400&auto=format&fit=crop&q=80',
        };
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    public function scopeByCategory($query, $category = null)
    {
        if ($category && $category !== 'all') {
            return $query->where('category', $category);
        }
        return $query;
    }

    public function scopeByLocation($query, $locationId = null)
    {
        if ($locationId) {
            return $query->where(function ($q) use ($locationId) {
                $q->where('location_id', $locationId)
                  ->orWhereNull('location_id');
            });
        }
        return $query;
    }
}