<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_voucher_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('room_type_trigger', 100)->nullable();
            $table->string('paket_trigger', 50)->nullable(); // monthly, yearly, monthly_or_yearly, null
            $table->unsignedBigInteger('service_category_id')->nullable();
            $table->unsignedBigInteger('min_gross_amount')->default(0);
            $table->string('voucher_type', 20); // one_time, monthly
            $table->string('quota_unit', 20); // cup, amount
            $table->unsignedBigInteger('quota_value')->default(0);
            $table->unsignedBigInteger('monthly_quota_value')->nullable();
            $table->unsignedInteger('duration_months')->nullable();
            $table->unsignedInteger('valid_days')->default(30);
            $table->unsignedBigInteger('max_price_per_cup')->nullable();
            $table->json('allowed_menu_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('service_category_id')->references('id')->on('service_categories')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['is_active', 'room_type_trigger'], 'cvr_active_room_idx');
        });

        Schema::create('user_cafe_vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('cafe_voucher_rule_id')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('voucher_type', 20); // one_time, monthly
            $table->string('quota_unit', 20); // cup, amount
            $table->unsignedBigInteger('quota_total')->default(0);
            $table->unsignedBigInteger('quota_used')->default(0);
            $table->unsignedBigInteger('monthly_quota')->nullable();
            $table->unsignedBigInteger('max_price_per_cup')->nullable();
            $table->json('allowed_menu_ids')->nullable();
            $table->unsignedTinyInteger('last_claim_month')->nullable();
            $table->unsignedSmallInteger('last_claim_year')->nullable();
            $table->unsignedInteger('months_activated')->default(0);
            $table->timestamp('valid_until')->nullable();
            $table->string('status', 20)->default('active'); // active, fully_used, expired
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('cafe_voucher_rule_id')->references('id')->on('cafe_voucher_rules')->nullOnDelete();
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['transaction_id', 'cafe_voucher_rule_id'], 'ucv_tx_rule_unique');
            $table->index(['user_id', 'status', 'valid_until'], 'ucv_user_status_valid_idx');
        });

        Schema::create('cafe_voucher_claims', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_cafe_voucher_id');
            $table->unsignedBigInteger('cafe_transaction_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('claim_channel', 20)->default('admin'); // admin, customer
            $table->string('quota_unit', 20); // cup, amount
            $table->unsignedBigInteger('quota_used');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->date('claim_date');
            $table->string('status', 20)->default('confirmed'); // pending, confirmed, canceled
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('user_cafe_voucher_id')->references('id')->on('user_cafe_vouchers')->cascadeOnDelete();
            $table->foreign('cafe_transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('admin_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['user_cafe_voucher_id', 'status', 'claim_date'], 'cvc_voucher_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_voucher_claims');
        Schema::dropIfExists('user_cafe_vouchers');
        Schema::dropIfExists('cafe_voucher_rules');
    }
};
