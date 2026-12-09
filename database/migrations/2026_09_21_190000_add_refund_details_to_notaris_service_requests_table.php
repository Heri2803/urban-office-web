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
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('notaris_service_requests', 'refund_amount')) {
                $table->decimal('refund_amount', 15, 2)->nullable()->after('cancellation_fee')->comment('Nominal dana yang dikembalikan ke customer');
            }
            if (!Schema::hasColumn('notaris_service_requests', 'refund_bank_name')) {
                $table->string('refund_bank_name', 50)->nullable()->after('refund_amount')->comment('Bank tujuan refund customer');
            }
            if (!Schema::hasColumn('notaris_service_requests', 'refund_account_number')) {
                $table->string('refund_account_number', 50)->nullable()->after('refund_bank_name')->comment('Nomor rekening tujuan refund');
            }
            if (!Schema::hasColumn('notaris_service_requests', 'refund_account_holder')) {
                $table->string('refund_account_holder', 255)->nullable()->after('refund_account_number')->comment('Atas nama rekening tujuan refund');
            }
            if (!Schema::hasColumn('notaris_service_requests', 'refund_proof_path')) {
                $table->string('refund_proof_path', 255)->nullable()->after('refund_account_holder')->comment('Bukti transfer transfer manual refund');
            }
            if (!Schema::hasColumn('notaris_service_requests', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('refund_proof_path');
            }
            if (!Schema::hasColumn('notaris_service_requests', 'cancelled_by_type')) {
                $table->enum('cancelled_by_type', ['customer', 'notaris', 'admin'])->nullable()->after('refunded_at')->comment('Pihak pengaju pembatalan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            $cols = [
                'refund_amount',
                'refund_bank_name',
                'refund_account_number',
                'refund_account_holder',
                'refund_proof_path',
                'refunded_at',
                'cancelled_by_type'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('notaris_service_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
