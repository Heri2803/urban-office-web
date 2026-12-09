<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_highlight_room_type')) {
            return;
        }

        Schema::create('service_highlight_room_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_highlight_id')
                ->constrained('service_highlights')
                ->cascadeOnDelete();
            $table->foreignId('room_type_id')
                ->nullable()
                ->constrained('room_types')
                ->cascadeOnDelete();
            $table->enum('service_type', ['category', 'room_type'])
                ->default('room_type');
            $table->timestamps();

            $table->unique(
                ['service_highlight_id', 'room_type_id'],
                'highlight_room_type_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_highlight_room_type');
    }
};
