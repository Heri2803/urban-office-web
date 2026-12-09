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
        Schema::table('addendums', function (Blueprint $table) {
            if (!Schema::hasColumn('addendums', 'ematerai_pdf_path')) {
                $table->string('ematerai_pdf_path')->nullable()->after('ematerai_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('addendums', function (Blueprint $table) {
            if (Schema::hasColumn('addendums', 'ematerai_pdf_path')) {
                $table->dropColumn('ematerai_pdf_path');
            }
        });
    }
};
