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
        if (!Schema::hasTable('surat_domisilis')) {
            Schema::create('surat_domisilis', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_surat')->unique();

                // Relasi transaksi & kontrak Virtual Office
                $table->foreignId('transaction_id')
                      ->nullable()
                      ->constrained('transactions')
                      ->cascadeOnDelete();

                $table->foreignId('contract_id')
                      ->nullable()
                      ->constrained('contracts')
                      ->nullOnDelete();

                // Relasi lokasi untuk isolasi data multi-cabang (branch isolation)
                $table->foreignId('location_id')
                      ->constrained('locations')
                      ->cascadeOnDelete();

                // Pihak Kedua (Penyewa)
                $table->string('company_name');
                $table->string('tenant_name');
                $table->string('identity_type', 20)->default('ktp'); // ktp, sim, passport
                $table->string('nik', 50)->nullable();
                $table->string('npwp', 50)->nullable();
                $table->string('position', 100)->default('Direktur/Penyewa');

                // Klausul alamat gedung cabang
                $table->text('building_address');

                // Masa berlaku surat
                $table->date('issued_date');
                $table->date('valid_until');

                // Pihak Pertama (Penandatangan / Direktur)
                $table->string('signatory_name')->default('Harris');
                $table->string('signatory_position')->default('Direktur');

                // PDF file path di public storage
                $table->string('file_path')->nullable();
                $table->text('notes')->nullable();

                // Admin pembuat
                $table->foreignId('created_by')
                      ->nullable()
                      ->constrained('users')
                      ->nullOnDelete();

                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_domisilis');
    }
};
