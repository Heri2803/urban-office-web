<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BonusRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'room_type_trigger',
        'service_category_id',
        'bonus_type',
        'min_gross_amount',
        'bonus_hours',
        'monthly_quota_hours',
        'duration_months',
        'valid_days',
        'is_active',
        'created_by'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'min_gross_amount' => 'integer',
        'bonus_hours' => 'integer',
        'monthly_quota_hours' => 'integer',
        'duration_months' => 'integer',
        'valid_days' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }
}