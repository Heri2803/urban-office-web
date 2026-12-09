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
        Schema::table('notaris_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('notaris_profiles', 'referral_commission_percentage')) {
                $table->decimal('referral_commission_percentage', 5, 2)
                    ->default(10.00)
                    ->after('fee_share')
                    ->comment('Persentase komisi bonus referral sewa VO (%)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('notaris_profiles', 'referral_commission_percentage')) {
                $table->dropColumn('referral_commission_percentage');
            }
        });
    }
};
