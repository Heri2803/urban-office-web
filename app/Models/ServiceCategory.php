<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = ['name', 'description'];

    // Mapping nama → tipe ruangan
    // Digunakan controller untuk inject field 'type' ke Alpine
    const TYPE_MAP = [
        'Starter'                    => 'Virtual Office',
        'Luxury'                     => 'Virtual Office',
        'Priority'                   => 'Virtual Office',
        'Empire'                     => 'Virtual Office',
        'Daily Pass'                 => 'Coworking Space',
        'Student Pass'               => 'Coworking Space',
        'Membership Coworking Space' => 'Coworking Space',
    ];

    // Accessor — otomatis tersedia sebagai $category->type
    public function getTypeAttribute(): ?string
    {
        return self::TYPE_MAP[$this->name] ?? null;
    }

    // Append 'type' ke array/JSON output
    protected $appends = ['type'];

    // Existing relations
    public function prices()
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'service_category_id');
    }

    // ✅ NEW: Relation to room_types
    public function roomTypes()
    {
        return $this->hasMany(RoomType::class, 'service_category_id');
    }

    // ✅ NEW: Relation to service_highlights (through pivot)
    public function highlights()
    {
        return $this->belongsToMany(
            ServiceHighlight::class,
            'service_highlight_room_type', // Pivot table yang sama
            'service_category_id',
            'service_highlight_id'
        )->withTimestamps();
    }
}
