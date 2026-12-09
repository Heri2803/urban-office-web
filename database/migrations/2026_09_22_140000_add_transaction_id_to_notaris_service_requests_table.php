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
            if (!Schema::hasColumn('notaris_service_requests', 'transaction_id')) {
                $table->foreignId('transaction_id')
                    ->nullable()
                    ->after('contract_id')
                    ->constrained('transactions')
                    ->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            if (Schema::hasColumn('notaris_service_requests', 'transaction_id')) {
                $table->dropForeign(['transaction_id']);
                $table->dropColumn('transaction_id');
            }
        });
    }
};
