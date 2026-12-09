<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanda tangan digital pihak KEDUA (customer) pada kontrak & addendum.
 *
 * Catatan desain:
 *  - "Belum ditandatangani" adalah turunan dari `signed_at IS NULL`,
 *    BUKAN nilai baru pada kolom `status` (status = siklus hidup dokumen).
 *  - TTD pihak PERTAMA (direktur) statis dari template asset, tidak disimpan di DB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->string('signature_path')->nullable()->after('file_path');
            $table->timestamp('signed_at')->nullable()->after('signature_path');
            $table->string('signed_by_name')->nullable()->after('signed_at');
            $table->string('signed_ip', 45)->nullable()->after('signed_by_name');
        });

        Schema::table('addendums', function (Blueprint $table) {
            $table->string('signature_path')->nullable()->after('file_path');
            $table->timestamp('signed_at')->nullable()->after('signature_path');
            $table->string('signed_by_name')->nullable()->after('signed_at');
            $table->string('signed_ip', 45)->nullable()->after('signed_by_name');
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn(['signature_path', 'signed_at', 'signed_by_name', 'signed_ip']);
        });

        Schema::table('addendums', function (Blueprint $table) {
            $table->dropColumn(['signature_path', 'signed_at', 'signed_by_name', 'signed_ip']);
        });
    }
};
