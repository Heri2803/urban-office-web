<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bidang usaha Pihak Kedua (untuk kontrak Virtual/Private Office).
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'business_field')) {
                // Pakai after() hanya bila kolom acuan ada (schema prod bisa berbeda dgn dev).
                if (Schema::hasColumn('transactions', 'company_address')) {
                    $table->string('business_field')->nullable()->after('company_address');
                } else {
                    $table->string('business_field')->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'business_field')) {
                $table->dropColumn('business_field');
            }
        });
    }
};
