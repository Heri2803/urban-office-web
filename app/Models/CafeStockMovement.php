<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeStockMovement extends Model
{
    use HasFactory;

    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_ADJUSTMENT_IN = 'adjustment_in';
    public const TYPE_ADJUSTMENT_OUT = 'adjustment_out';
    public const TYPE_ORDER_DEDUCTION = 'order_deduction';

    protected $table = 'cafe_stock_movements';

    protected $fillable = [
        'location_id',
        'cafe_ingredient_id',
        'type',
        'quantity',
        'stock_after',
        'total_cost',
        'supplier_name',
        'transaction_id',
        'notes',
        'moved_at',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'float',
        'stock_after' => 'float',
        'total_cost' => 'float',
        'moved_at' => 'datetime',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(CafeIngredient::class, 'cafe_ingredient_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
