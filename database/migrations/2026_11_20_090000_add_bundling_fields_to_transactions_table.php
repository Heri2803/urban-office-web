<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'bundling_notaris_service_id')) {
                $table->foreignId('bundling_notaris_service_id')
                    ->nullable()
                    ->after('deposit')
                    ->constrained('notaris_services')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('transactions', 'bundling_amount')) {
                $table->decimal('bundling_amount', 15, 2)
                    ->default(0)
                    ->after('bundling_notaris_service_id');
            }

            if (! Schema::hasColumn('transactions', 'bundling_use_notaris_partner')) {
                $table->boolean('bundling_use_notaris_partner')
                    ->default(false)
                    ->after('bundling_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'bundling_notaris_service_id')) {
                $table->dropForeign(['bundling_notaris_service_id']);
                $table->dropColumn('bundling_notaris_service_id');
            }

            if (Schema::hasColumn('transactions', 'bundling_amount')) {
                $table->dropColumn('bundling_amount');
            }

            if (Schema::hasColumn('transactions', 'bundling_use_notaris_partner')) {
                $table->dropColumn('bundling_use_notaris_partner');
            }
        });
    }
};
