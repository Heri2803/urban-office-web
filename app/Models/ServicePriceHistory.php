<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServicePriceHistory extends Model
{
    public $timestamps = false;

    protected $table = 'service_price_histories';

    protected $fillable = [
        'service_price_id',
        'location_id',
        'action',
        'old_base_price',
        'new_base_price',
        'old_deposit',
        'new_deposit',
        'old_coffee_break_price',
        'new_coffee_break_price',
        'reason',
        'changed_by_user_id',
        'changed_by_name',
        'created_at',
    ];

    protected $casts = [
        'old_base_price'         => 'decimal:2',
        'new_base_price'         => 'decimal:2',
        'old_deposit'            => 'decimal:2',
        'new_deposit'            => 'decimal:2',
        'old_coffee_break_price' => 'decimal:2',
        'new_coffee_break_price' => 'decimal:2',
        'created_at'             => 'datetime',
    ];

    public function servicePrice()
    {
        return $this->belongsTo(ServicePrice::class, 'service_price_id')
            ->withTrashed()
            ->withoutGlobalScope(\App\Models\Scopes\LocationScope::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id')->withoutGlobalScopes();
    }
}
