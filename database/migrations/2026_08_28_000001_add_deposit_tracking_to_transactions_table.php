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
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'deposit_status')) {
                $table->string('deposit_status', 30)->default('holding')->after('deposit');
            }
            if (!Schema::hasColumn('transactions', 'deposit_notes')) {
                $table->text('deposit_notes')->nullable()->after('deposit_status');
            }
            if (!Schema::hasColumn('transactions', 'deposit_refunded_at')) {
                $table->timestamp('deposit_refunded_at')->nullable()->after('deposit_notes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('transactions', 'deposit_status')) {
                $columns[] = 'deposit_status';
            }
            if (Schema::hasColumn('transactions', 'deposit_notes')) {
                $columns[] = 'deposit_notes';
            }
            if (Schema::hasColumn('transactions', 'deposit_refunded_at')) {
                $columns[] = 'deposit_refunded_at';
            }
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
