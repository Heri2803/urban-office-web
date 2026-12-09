<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cafe_ingredients')) {
            Schema::create('cafe_ingredients', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('unit', 20)->default('pcs');
                $table->decimal('low_stock_threshold', 12, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cafe_ingredient_stocks')) {
            Schema::create('cafe_ingredient_stocks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('cafe_ingredient_id');
                $table->decimal('current_stock', 12, 2)->default(0);
                $table->decimal('low_stock_threshold', 12, 2)->nullable();
                $table->timestamps();

                $table->unique(['location_id', 'cafe_ingredient_id'], 'cafe_ing_stock_loc_ing_unique');
                $table->index('location_id');
                $table->index('cafe_ingredient_id');
            });
        }

        if (!Schema::hasTable('cafe_stock_movements')) {
            Schema::create('cafe_stock_movements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('cafe_ingredient_id');
                $table->string('type', 30); // purchase | adjustment_in | adjustment_out | order_deduction
                $table->decimal('quantity', 12, 2);
                $table->decimal('stock_after', 12, 2)->default(0);
                $table->decimal('total_cost', 14, 2)->nullable();
                $table->string('supplier_name', 150)->nullable();
                $table->unsignedBigInteger('transaction_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('moved_at')->useCurrent();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['transaction_id', 'cafe_ingredient_id', 'type'], 'cafe_stock_move_tx_ing_type_unique');
                $table->index(['location_id', 'moved_at']);
                $table->index('cafe_ingredient_id');
            });
        }

        if (!Schema::hasTable('cafe_menu_recipes')) {
            Schema::create('cafe_menu_recipes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lunch_option_id');
                $table->unsignedBigInteger('cafe_ingredient_id');
                $table->decimal('quantity_required', 12, 2);
                $table->timestamps();

                $table->unique(['lunch_option_id', 'cafe_ingredient_id'], 'cafe_recipe_menu_ing_unique');
                $table->index('lunch_option_id');
                $table->index('cafe_ingredient_id');
            });
        }

        if (Schema::hasTable('transactions') && !Schema::hasColumn('transactions', 'cafe_kitchen_status')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('cafe_kitchen_status', 20)->nullable()->index()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions') && Schema::hasColumn('transactions', 'cafe_kitchen_status')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropIndex(['cafe_kitchen_status']);
                $table->dropColumn('cafe_kitchen_status');
            });
        }

        Schema::dropIfExists('cafe_menu_recipes');
        Schema::dropIfExists('cafe_stock_movements');
        Schema::dropIfExists('cafe_ingredient_stocks');
        Schema::dropIfExists('cafe_ingredients');
    }
};
