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
        Schema::table('mitra', function (Blueprint $table) {
            if (!Schema::hasColumn('mitra', 'revenue_share')) {
                $table->unsignedTinyInteger('revenue_share')->default(70)->after('status')->comment('Persentase bagi hasil mitra (%)');
            }
            if (!Schema::hasColumn('mitra', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('revenue_share');
            }
            if (!Schema::hasColumn('mitra', 'bank_account_number')) {
                $table->string('bank_account_number')->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('mitra', 'bank_account_holder')) {
                $table->string('bank_account_holder')->nullable()->after('bank_account_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mitra', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('mitra', 'revenue_share')) $columns[] = 'revenue_share';
            if (Schema::hasColumn('mitra', 'bank_name')) $columns[] = 'bank_name';
            if (Schema::hasColumn('mitra', 'bank_account_number')) $columns[] = 'bank_account_number';
            if (Schema::hasColumn('mitra', 'bank_account_holder')) $columns[] = 'bank_account_holder';
            
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
