<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_price_histories')) {
            Schema::create('service_price_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('service_price_id')->index();
                $table->unsignedBigInteger('location_id')->nullable()->index();
                $table->string('action', 30); // created, updated, soft_deleted, restored
                $table->decimal('old_base_price', 14, 2)->nullable();
                $table->decimal('new_base_price', 14, 2)->nullable();
                $table->decimal('old_deposit', 14, 2)->nullable();
                $table->decimal('new_deposit', 14, 2)->nullable();
                $table->decimal('old_coffee_break_price', 14, 2)->nullable();
                $table->decimal('new_coffee_break_price', 14, 2)->nullable();
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('changed_by_user_id')->nullable()->index();
                $table->string('changed_by_name', 150)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_price_histories');
    }
};
