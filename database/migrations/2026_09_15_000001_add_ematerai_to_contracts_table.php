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
        Schema::table('contracts', function (Blueprint $table) {
            $table->string('ematerai_path')->nullable()->after('signature_path');
            $table->string('ematerai_serial_number')->nullable()->after('ematerai_path');
            $table->timestamp('ematerai_uploaded_at')->nullable()->after('ematerai_serial_number');
            $table->foreignId('ematerai_uploaded_by')
                  ->nullable()
                  ->after('ematerai_uploaded_at')
                  ->constrained('users')
                  ->nullOnDelete();
        });

        Schema::table('addendums', function (Blueprint $table) {
            $table->string('ematerai_path')->nullable()->after('signature_path');
            $table->string('ematerai_serial_number')->nullable()->after('ematerai_path');
            $table->timestamp('ematerai_uploaded_at')->nullable()->after('ematerai_serial_number');
            $table->foreignId('ematerai_uploaded_by')
                  ->nullable()
                  ->after('ematerai_uploaded_at')
                  ->constrained('users')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropForeign(['ematerai_uploaded_by']);
            $table->dropColumn([
                'ematerai_path',
                'ematerai_serial_number',
                'ematerai_uploaded_at',
                'ematerai_uploaded_by',
            ]);
        });

        Schema::table('addendums', function (Blueprint $table) {
            $table->dropForeign(['ematerai_uploaded_by']);
            $table->dropColumn([
                'ematerai_path',
                'ematerai_serial_number',
                'ematerai_uploaded_at',
                'ematerai_uploaded_by',
            ]);
        });
    }
};
