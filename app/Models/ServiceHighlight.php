<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB; // ✅ Tambah ini

class ServiceHighlight extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'show_in_all_services',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_all_services' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ✅ Scope untuk ordering
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc');
    }

    // ✅ Scope untuk active highlights
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ✅ Relationships - ROOM TYPES
    public function roomTypes()
    {
        return $this->belongsToMany(
            RoomType::class,
            'service_highlight_room_type',
            'service_highlight_id',
            'room_type_id'
        )->withTimestamps();
    }

    // ✅ NEW: Relationships - SERVICE CATEGORIES
    public function serviceCategories()
    {
        return $this->belongsToMany(
            ServiceCategory::class,
            'service_highlight_room_type', // Pivot table yang sama
            'service_highlight_id',
            'service_category_id'
        )->withTimestamps();
    }

    // ✅ Relationships - ROOMS
    public function rooms()
    {
        return $this->belongsToMany(
            Room::class,
            'service_highlight_room',
            'service_highlight_id',
            'room_id'
        );
    }

    // ✅ NEW: Helper method untuk sync both categories dan room types
    public function syncServices(array $categoryIds = [], array $roomTypeIds = [])
    {
        \Log::info('=== SYNC SERVICES FIXED - COMBINED ===');
        \Log::info('Categories:', $categoryIds);
        \Log::info('Room Types:', $roomTypeIds);

        // Clear existing
        DB::table('service_highlight_room_type')
            ->where('service_highlight_id', $this->id)
            ->delete();

        $insertData = [];

        // ✅ KOMBINASI: Untuk setiap room type + category
        foreach ($roomTypeIds as $roomTypeId) {
            // Jika ada categories, attach ke room type
            if (!empty($categoryIds)) {
                foreach ($categoryIds as $categoryId) {
                    $insertData[] = [
                        'service_highlight_id' => $this->id,
                        'room_type_id' => $roomTypeId, // ✅ Wajib ada
                        'service_category_id' => $categoryId, // ✅ Juga diisi
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }
            } else {
                // Jika tidak ada categories, insert dengan category_id = null
                $insertData[] = [
                    'service_highlight_id' => $this->id,
                    'room_type_id' => $roomTypeId,
                    'service_category_id' => null,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
        }

        \Log::info('Insert Data (Combined):', $insertData);

        if (!empty($insertData)) {
            try {
                DB::table('service_highlight_room_type')->insert($insertData);
                \Log::info('Insert successful');
            } catch (\Exception $e) {
                \Log::error('Insert failed:', ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        return $this;
    }
}
