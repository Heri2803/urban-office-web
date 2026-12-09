<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('mitra_payouts')) {
            Schema::create('mitra_payouts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('mitra_id');
                $table->unsignedBigInteger('location_id')->nullable();
                $table->string('payout_number')->unique();
                $table->unsignedTinyInteger('period_month');
                $table->unsignedSmallInteger('period_year');
                $table->decimal('total_gross_revenue', 15, 2)->default(0);
                $table->unsignedTinyInteger('revenue_share_percentage')->default(70);
                $table->decimal('mitra_amount', 15, 2)->default(0);
                $table->decimal('company_amount', 15, 2)->default(0);
                $table->string('status')->default('pending'); // pending, processing, paid, cancelled
                $table->date('transfer_date')->nullable();
                $table->string('bank_reference')->nullable();
                $table->string('transfer_proof_path')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('mitra_id')->references('id')->on('mitra')->onDelete('cascade');
                $table->foreign('location_id')->references('id')->on('locations')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('mitra_documents')) {
            Schema::create('mitra_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('mitra_id');
                $table->string('type')->default('pks_utama'); // pks_utama, addendum, surat_penunjukan, lain_lain
                $table->string('title');
                $table->string('document_number');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('file_path')->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('active'); // active, expired, draft, superseded
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('mitra_id')->references('id')->on('mitra')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mitra_documents');
        Schema::dropIfExists('mitra_payouts');
    }
};
