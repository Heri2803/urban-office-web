<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Idempotent sync for Virtual Office locations, pricing, and 1-month deposit.
     */
    public function up(): void
    {
        // Guard against fresh unseeded test database in CI:
        // Foreign keys require room_types and locations to exist first.
        $hasVoRoomType = DB::table('room_types')->where('id', 5)->exists();
        $existingLocationIds = DB::table('locations')->pluck('id')->all();

        if (!$hasVoRoomType || empty($existingLocationIds)) {
            return;
        }

        // 0. Pastikan kategori paket Virtual Office tersedia di service_categories
        if (\Illuminate\Support\Facades\Schema::hasTable('service_categories')) {
            $categories = [
                ['id' => 3, 'name' => 'Starter'],
                ['id' => 4, 'name' => 'Luxury'],
                ['id' => 5, 'name' => 'Priority'],
                ['id' => 10, 'name' => 'Business'],
            ];
            foreach ($categories as $cat) {
                if (DB::table('service_categories')->where('id', $cat['id'])->exists()) {
                    DB::table('service_categories')->where('id', $cat['id'])->update([
                        'name'       => $cat['name'],
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('service_categories')->insert([
                        'id'         => $cat['id'],
                        'name'       => $cat['name'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // 1. Aktivasi room_type_id: 5 (Virtual Office) di seluruh cabang yang ada
        if (\Illuminate\Support\Facades\Schema::hasTable('location_room_type')) {
            $voLocations = [1, 2, 3, 5, 6, 7];
            foreach ($voLocations as $locId) {
                if (!in_array($locId, $existingLocationIds)) {
                    continue;
                }
                if (DB::table('location_room_type')->where('location_id', $locId)->where('room_type_id', 5)->exists()) {
                    DB::table('location_room_type')->where('location_id', $locId)->where('room_type_id', 5)->update([
                        'is_active'  => 1,
                        'reason'     => null,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('location_room_type')->insert([
                        'location_id'  => $locId,
                        'room_type_id' => 5,
                        'is_active'    => 1,
                        'reason'       => null,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }
        }

        // 2. Daftar paket VO & Deposit (1 bulan sewa = base_price / 12)
        $voPrices = [
            // === KLAMPIS (location_id: 7) ===
            [
                'location_id'         => 7,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 10, // Business
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 2500000.00,
                'previous_price'      => null,
                'deposit'             => 208333.00,
                'request_status'      => 'active',
                'request_reason'      => 'VO Business Klampis',
            ],
            [
                'location_id'         => 7,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 3,  // Starter Promo
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 3000000.00,
                'previous_price'      => null,
                'deposit'             => 250000.00,
                'request_status'      => 'active',
                'request_reason'      => 'VO Starter Promo Klampis',
            ],

            // === MERR (location_id: 1) ===
            [
                'location_id'         => 1,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 10, // Business
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 3000000.00,
                'previous_price'      => null,
                'deposit'             => 250000.00,
                'request_status'      => 'active',
                'request_reason'      => 'VO Business Merr',
            ],
            [
                'location_id'         => 1,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 3,  // Starter Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 4620000.00,
                'previous_price'      => null,
                'deposit'             => 385000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Starter Merr',
            ],
            [
                'location_id'         => 1,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 4,  // Luxury
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 7440000.00,
                'previous_price'      => null,
                'deposit'             => 620000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Luxury Merr',
            ],
            [
                'location_id'         => 1,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 5,  // Priority
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 9240000.00,
                'previous_price'      => null,
                'deposit'             => 770000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Priority Merr',
            ],

            // === GRAND SUNGKONO LAGOON (location_id: 2) ===
            [
                'location_id'         => 2,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 3,  // Starter Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 4620000.00,
                'previous_price'      => null,
                'deposit'             => 385000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Starter GSL',
            ],
            [
                'location_id'         => 2,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 4,  // Luxury Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 7440000.00,
                'previous_price'      => null,
                'deposit'             => 620000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Luxury GSL',
            ],
            [
                'location_id'         => 2,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 5,  // Priority Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 9240000.00,
                'previous_price'      => null,
                'deposit'             => 770000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Priority GSL',
            ],

            // === GOREBIZ - JAKARTA TIMUR (location_id: 3) ===
            [
                'location_id'         => 3,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 3,  // Starter Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 4620000.00,
                'previous_price'      => null,
                'deposit'             => 385000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Starter Gorebiz',
            ],
            [
                'location_id'         => 3,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 4,  // Luxury Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 7440000.00,
                'previous_price'      => null,
                'deposit'             => 620000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Luxury Gorebiz',
            ],
            [
                'location_id'         => 3,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 5,  // Priority Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 9240000.00,
                'previous_price'      => null,
                'deposit'             => 770000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Priority Gorebiz',
            ],

            // === MEDAN (location_id: 5) ===
            [
                'location_id'         => 5,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 3,  // Starter Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 4620000.00,
                'previous_price'      => null,
                'deposit'             => 385000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Starter Medan',
            ],
            [
                'location_id'         => 5,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 4,  // Luxury Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 7440000.00,
                'previous_price'      => null,
                'deposit'             => 620000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Luxury Medan',
            ],
            [
                'location_id'         => 5,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 5,  // Priority Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 9240000.00,
                'previous_price'      => null,
                'deposit'             => 770000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Priority Medan',
            ],

            // === GRESIK (location_id: 6) ===
            [
                'location_id'         => 6,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 3,  // Starter Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 4620000.00,
                'previous_price'      => null,
                'deposit'             => 385000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Starter Gresik',
            ],
            [
                'location_id'         => 6,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 4,  // Luxury Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 7440000.00,
                'previous_price'      => null,
                'deposit'             => 620000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Luxury Gresik',
            ],
            [
                'location_id'         => 6,
                'room_id'             => null,
                'room_type_id'        => 5,
                'service_category_id' => 5,  // Priority Reguler
                'duration_type'       => 'year',
                'duration'            => 1,
                'base_price'          => 9240000.00,
                'previous_price'      => null,
                'deposit'             => 770000.00,
                'request_status'      => 'active',
                'request_reason'      => 'Reguler VO Priority Gresik',
            ],
        ];

        if (\Illuminate\Support\Facades\Schema::hasTable('service_prices')) {
            foreach ($voPrices as $priceData) {
                if (!in_array($priceData['location_id'], $existingLocationIds)) {
                    continue;
                }
                $exists = DB::table('service_prices')
                    ->where('location_id', $priceData['location_id'])
                    ->where('room_type_id', $priceData['room_type_id'])
                    ->where('service_category_id', $priceData['service_category_id'])
                    ->exists();

                if ($exists) {
                    DB::table('service_prices')
                        ->where('location_id', $priceData['location_id'])
                        ->where('room_type_id', $priceData['room_type_id'])
                        ->where('service_category_id', $priceData['service_category_id'])
                        ->update(array_merge($priceData, [
                            'updated_at' => now(),
                        ]));
                } else {
                    DB::table('service_prices')->insert(array_merge($priceData, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }
        }

        // 3. Bonus Meeting Rules
        if (\Illuminate\Support\Facades\Schema::hasTable('bonus_rules')
            && \Illuminate\Support\Facades\Schema::hasColumn('bonus_rules', 'service_category_id')
            && \Illuminate\Support\Facades\Schema::hasColumn('bonus_rules', 'bonus_type')) {
            $bonusRules = [
                [
                    'service_category_id' => 3, // Starter
                    'name'                => 'Bonus Meeting Starter - 4 jam/bulan × 12 bulan',
                    'room_type_trigger'   => 'Virtual Office',
                    'bonus_type'          => 'monthly',
                    'monthly_quota_hours' => 4,
                    'duration_months'     => 12,
                    'bonus_hours'         => 0,
                    'min_gross_amount'    => 0,
                    'valid_days'          => 30,
                    'is_active'           => 1,
                ],
                [
                    'service_category_id' => 4, // Luxury
                    'name'                => 'Bonus Meeting Luxury - 4 jam/bulan × 12 bulan',
                    'room_type_trigger'   => 'Virtual Office',
                    'bonus_type'          => 'monthly',
                    'monthly_quota_hours' => 4,
                    'duration_months'     => 12,
                    'bonus_hours'         => 0,
                    'min_gross_amount'    => 0,
                    'valid_days'          => 30,
                    'is_active'           => 1,
                ],
                [
                    'service_category_id' => 5, // Priority
                    'name'                => 'Bonus Meeting Priority - 8 jam/bulan × 12 bulan',
                    'room_type_trigger'   => 'Virtual Office',
                    'bonus_type'          => 'monthly',
                    'monthly_quota_hours' => 8,
                    'duration_months'     => 12,
                    'bonus_hours'         => 0,
                    'min_gross_amount'    => 0,
                    'valid_days'          => 30,
                    'is_active'           => 1,
                ],
            ];

            foreach ($bonusRules as $rule) {
                $exists = DB::table('bonus_rules')
                    ->where('service_category_id', $rule['service_category_id'])
                    ->exists();

                if ($exists) {
                    DB::table('bonus_rules')
                        ->where('service_category_id', $rule['service_category_id'])
                        ->update(array_merge($rule, ['updated_at' => now()]));
                } else {
                    DB::table('bonus_rules')->insert(array_merge($rule, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op for data sync
    }
};
