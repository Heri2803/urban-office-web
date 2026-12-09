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
            if (!Schema::hasColumn('contracts', 'parent_contract_id')) {
                $table->foreignId('parent_contract_id')
                    ->nullable()
                    ->after('invoice_id')
                    ->constrained('contracts')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('contracts', 'is_renewal')) {
                $table->boolean('is_renewal')
                    ->default(false)
                    ->after('type');
            }

            if (!Schema::hasColumn('contracts', 'renewal_order')) {
                $table->integer('renewal_order')
                    ->default(1)
                    ->after('is_renewal');
            }

            if (!Schema::hasColumn('contracts', 'parent_contract_number_ref')) {
                $table->string('parent_contract_number_ref')
                    ->nullable()
                    ->after('contract_number');
            }

            if (!Schema::hasColumn('contracts', 'ematerai_pdf_path')) {
                $table->string('ematerai_pdf_path')
                    ->nullable()
                    ->after('ematerai_path');
            }

            if (!Schema::hasColumn('contracts', 'linking_notes')) {
                $table->text('linking_notes')
                    ->nullable()
                    ->after('duration_notes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            if (Schema::hasColumn('contracts', 'parent_contract_id')) {
                $table->dropForeign(['parent_contract_id']);
                $table->dropColumn('parent_contract_id');
            }
            if (Schema::hasColumn('contracts', 'is_renewal')) {
                $table->dropColumn('is_renewal');
            }
            if (Schema::hasColumn('contracts', 'renewal_order')) {
                $table->dropColumn('renewal_order');
            }
            if (Schema::hasColumn('contracts', 'parent_contract_number_ref')) {
                $table->dropColumn('parent_contract_number_ref');
            }
            if (Schema::hasColumn('contracts', 'ematerai_pdf_path')) {
                $table->dropColumn('ematerai_pdf_path');
            }
            if (Schema::hasColumn('contracts', 'linking_notes')) {
                $table->dropColumn('linking_notes');
            }
        });
    }
};
