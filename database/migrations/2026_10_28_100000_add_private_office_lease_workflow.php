<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Additive only: no historical invoice deletion or status rewrite.
        Schema::table('contracts', function (Blueprint $table) {
            $table->json('po_snapshot')->nullable();
            $table->string('po_processing_status', 30)->nullable()->index();
            $table->text('po_processing_reason')->nullable();
        });
        Schema::table('addendums', function (Blueprint $table) {
            $table->json('po_snapshot')->nullable();
            $table->string('po_kind', 20)->nullable()->index();
            $table->string('po_processing_status', 30)->nullable()->index();
            $table->text('po_processing_reason')->nullable();
        });
        Schema::create('po_lease_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('addendum_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('transaction_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->unsignedBigInteger('amount');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();
            $table->string('request_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['contract_id', 'addendum_id', 'position'], 'po_installment_document_index');
        });
        Schema::create('po_room_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('addendum_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->index(['room_id', 'start_date', 'end_date'], 'po_allocation_period_index');
        });
        Schema::create('po_installment_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installment_id')->constrained('po_lease_installments')->restrictOnDelete();
            $table->foreignId('transaction_id')->unique()->constrained()->restrictOnDelete();
            $table->string('outcome', 30)->nullable();
            $table->timestamps();
        });
        Schema::create('po_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('addendum_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('document_key', 32);
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->string('snapshot_hash', 64);
            $table->string('source_hash', 64)->nullable();
            $table->string('signature_path')->nullable();
            $table->string('signed_name')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('stamp_path')->nullable();
            $table->string('final_path')->nullable();
            $table->string('final_hash', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['document_key', 'version'], 'po_version_document_unique');
        });
        Schema::create('po_lease_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('addendum_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->json('details')->nullable();
            $table->timestamps();
        });
        Schema::create('po_notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_key')->unique();
            $table->foreignId('transaction_id')->constrained()->restrictOnDelete();
            $table->string('channel', 20);
            $table->string('status', 20)->default('pending');
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('Rollback workflow Private Office diblokir di production karena menghapus dokumen dan histori pembayaran.');
        }
        // Production recovery must preserve issued documents and payments.
        Schema::dropIfExists('po_notification_deliveries');
        Schema::dropIfExists('po_lease_audit_events');
        Schema::dropIfExists('po_document_versions');
        Schema::dropIfExists('po_room_allocations');
        Schema::dropIfExists('po_installment_payments');
        Schema::dropIfExists('po_lease_installments');
        Schema::table('addendums', fn (Blueprint $table) => $table->dropColumn(['po_snapshot', 'po_kind', 'po_processing_status', 'po_processing_reason']));
        Schema::table('contracts', fn (Blueprint $table) => $table->dropColumn(['po_snapshot', 'po_processing_status', 'po_processing_reason']));
    }
};
