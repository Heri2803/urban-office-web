<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('location_room_type')) {
            Schema::create('location_room_type', function (Blueprint $table) {
                $table->id();
                $table->foreignId('location_id')
                      ->constrained('locations')
                      ->cascadeOnDelete();
                $table->foreignId('room_type_id')
                      ->constrained('room_types')
                      ->cascadeOnDelete();
                $table->boolean('is_active')->default(true);
                $table->string('reason')->nullable();
                $table->timestamps();

                $table->unique(['location_id', 'room_type_id']);
            });

            // Auto-populate: aktifkan seluruh room types untuk semua lokasi yang sudah ada
            $locations = DB::table('locations')->pluck('id');
            $roomTypes = DB::table('room_types')->pluck('id');
            $now = now();

            $records = [];
            foreach ($locations as $locationId) {
                foreach ($roomTypes as $roomTypeId) {
                    $records[] = [
                        'location_id'  => $locationId,
                        'room_type_id' => $roomTypeId,
                        'is_active'    => true,
                        'reason'       => null,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }
            }

            if (!empty($records)) {
                DB::table('location_room_type')->insert($records);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('location_room_type');
    }
};
