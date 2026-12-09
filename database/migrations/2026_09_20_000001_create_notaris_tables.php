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
        // 1. Master Profil Notaris Rekanan
        Schema::create('notaris_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('email')->unique();
            $table->string('phone', 25)->nullable();
            $table->string('nomor_sk', 100)->comment('No. SK Pengangkatan Notaris dari Kemenkumham');
            $table->string('wilayah_kerja', 255)->comment('Wilayah jabatan notaris (Kota/Kabupaten)');
            $table->text('alamat_kantor')->nullable();
            $table->string('foto_path')->nullable();
            $table->string('foto_sk_path')->nullable()->comment('Scan SK Pengangkatan');
            $table->string('foto_ktp_path')->nullable()->comment('Scan KTP Notaris');
            $table->decimal('fee_share', 5, 2)->default(80.00)->comment('Default persentase komisi notaris (%) sesuai PKS');
            $table->string('referral_code', 50)->unique()->comment('Kode referral unik notaris untuk membawa tenant VO');
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 255)->nullable();
            $table->enum('status', ['pending', 'approved', 'suspended'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('referral_code');
        });

        // 2. Master Katalog Layanan Notaris & Legalitas
        Schema::create('notaris_services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->comment('Slug unik layanan (e.g. sertifikasi_halal, pendirian_pt_vo)');
            $table->string('name', 255);
            $table->string('category', 100)->comment('bundling, perizinan, akta, surat, dokumen, pajak');
            $table->text('description')->nullable();
            $table->decimal('base_price', 15, 2)->default(0)->comment('Harga patokan katalog');
            $table->integer('estimated_days')->default(7)->comment('Estimasi hari kerja penyelesaian');
            $table->json('required_docs')->nullable()->comment('Daftar nama dokumen persyaratan yang wajib diupload');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'category']);
            $table->index('code');
        });

        // 3. Transaksi / Permintaan Layanan Notaris (Inti)
        Schema::create('notaris_service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 50)->unique()->comment('Format unik: NSR-YYYYMMDD-XXXX');

            // Relasi Utama
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('contract_id')->nullable()->constrained('contracts')->onDelete('set null');
            $table->foreignId('notaris_profile_id')->nullable()->constrained('notaris_profiles')->onDelete('set null');
            $table->foreignId('notaris_service_id')->constrained('notaris_services')->onDelete('restrict');
            $table->foreignId('location_id')->nullable()->constrained('locations')->onDelete('set null');

            // Data Pemohon & Usaha
            $table->string('company_name', 255)->nullable();
            $table->text('service_details')->nullable();

            // Dekomposisi Keuangan & Bagi Hasil
            $table->decimal('total_package_price', 15, 2)->default(0)->comment('Total dibayar customer (termasuk VO jika bundling)');
            $table->decimal('vo_component_price', 15, 2)->default(0)->comment('Nilai komponen sewa VO');
            $table->decimal('agreed_price', 15, 2)->default(0)->comment('Nilai kotor jasa notaris/legalitas');
            $table->decimal('official_fee_passthrough', 15, 2)->default(0)->comment('Biaya resmi non-komisi (PNBP, audit halal BPJPH)');
            $table->decimal('net_service_price', 15, 2)->default(0)->comment('Nilai jasa bersih yang dibagi hasil');
            $table->decimal('notaris_fee_percentage', 5, 2)->default(80.00)->comment('Persentase fee notaris untuk order ini');
            $table->decimal('notaris_fee', 15, 2)->default(0)->comment('Hak bersih notaris');
            $table->decimal('urban_fee', 15, 2)->default(0)->comment('Hak margin Urban Office');

            // Referral Tracking
            $table->string('referral_code', 50)->nullable();
            $table->enum('referral_type', ['none', 'mitra', 'notaris'])->default('none');
            $table->foreignId('referral_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->decimal('referral_fee_amount', 15, 2)->default(0)->comment('Komisi referral mitra/notaris');

            // Diskon & Promo Tracking
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->enum('discount_sponsor', ['none', 'urban', 'notaris'])->default('none');

            // Gateway & Pembayaran (Direct Midtrans di Website)
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid');
            $table->string('payment_type', 50)->nullable()->comment('qris, bank_transfer, credit_card, etc.');
            $table->string('midtrans_order_id', 100)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_proof_path')->nullable();

            // Status Alur Kerja
            $table->enum('status', [
                'pending',      // Menunggu assignment admin
                'paid',         // Lunas Midtrans, siap di-assign
                'assigned',     // Sudah di-assign ke notaris
                'in_progress',  // Sedang diproses notaris
                'review',       // Berkas diunggah notaris, verifikasi admin
                'completed',    // Selesai, berkas sah terbit
                'cancelled'     // Dibatalkan
            ])->default('pending');

            // Tracking Waktu & PIC
            $table->timestamp('assigned_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');

            // Catatan & Pembatalan
            $table->text('admin_notes')->nullable();
            $table->text('notaris_notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->decimal('cancellation_fee', 15, 2)->default(0)->comment('Kompensasi berkas jika batal saat in_progress');

            $table->timestamps();

            // Indexes untuk query kencang & anti N+1
            $table->index(['status', 'payment_status']);
            $table->index(['user_id', 'created_at']);
            $table->index(['notaris_profile_id', 'status']);
            $table->index('location_id');
            $table->index('midtrans_order_id');
        });

        // 4. Dokumen Persyaratan & Hasil Layanan (Input / Output)
        Schema::create('notaris_service_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notaris_service_request_id')->constrained('notaris_service_requests')->onDelete('cascade');
            $table->enum('type', ['input', 'output'])->comment('input=dari customer, output=hasil dari notaris');
            $table->string('document_name', 255)->comment('Nama dokumen (e.g. KTP Direktur, Akta Pendirian, Sertifikat Halal)');
            $table->string('file_path', 500);
            $table->string('original_filename', 255)->nullable();
            $table->unsignedInteger('file_size')->nullable()->comment('Ukuran dalam bytes');
            $table->string('mime_type', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['notaris_service_request_id', 'type'], 'nsd_request_type_index');
        });

        // 5. Payout / Pencairan Komisi ke Notaris
        Schema::create('notaris_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_number', 50)->unique()->comment('Format: PO-NOT-YYYYMMDD-XXXX');
            $table->foreignId('notaris_profile_id')->constrained('notaris_profiles')->onDelete('restrict');
            $table->foreignId('notaris_service_request_id')->nullable()->constrained('notaris_service_requests')->onDelete('set null');
            $table->decimal('amount', 15, 2)->comment('Nominal komisi yang dicairkan');
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
            $table->timestamp('payout_date')->nullable();
            $table->string('payment_proof_path', 500)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 255)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['notaris_profile_id', 'status']);
            $table->index('payout_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notaris_payouts');
        Schema::dropIfExists('notaris_service_documents');
        Schema::dropIfExists('notaris_service_requests');
        Schema::dropIfExists('notaris_services');
        Schema::dropIfExists('notaris_profiles');
    }
};
