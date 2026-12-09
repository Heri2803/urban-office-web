<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rapikan invoice duplikat sebelum memasang constraint. Referensi dokumen
        // dipindahkan ke invoice tertua agar histori kontrak/addendum tetap utuh.
        $duplicateTransactionIds = DB::table('invoices')
            ->select('transaction_id')
            ->groupBy('transaction_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('transaction_id');

        foreach ($duplicateTransactionIds as $transactionId) {
            $invoiceIds = DB::table('invoices')
                ->where('transaction_id', $transactionId)
                ->orderBy('id')
                ->pluck('id');

            $keepId = $invoiceIds->first();
            $removeIds = $invoiceIds->slice(1)->values();
            if (!$keepId || $removeIds->isEmpty()) {
                continue;
            }

            DB::table('contracts')->whereIn('invoice_id', $removeIds)->update(['invoice_id' => $keepId]);
            DB::table('addendums')->whereIn('invoice_id', $removeIds)->update(['invoice_id' => $keepId]);
            if (Schema::hasTable('affiliate_commissions')) {
                DB::table('affiliate_commissions')->whereIn('invoice_id', $removeIds)->update(['invoice_id' => $keepId]);
            }
            DB::table('invoices')->whereIn('id', $removeIds)->delete();
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->unique('transaction_id', 'invoices_transaction_id_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE addendums MODIFY status ENUM('draft','active','expired','terminated','renewed') NOT NULL DEFAULT 'draft'");
        }

        Schema::table('contracts', function (Blueprint $table) {
            $table->boolean('ematerai_pdf_needs_refresh')->default(false)->after('ematerai_pdf_path');
        });
        Schema::table('addendums', function (Blueprint $table) {
            $table->boolean('ematerai_pdf_needs_refresh')->default(false)->after('ematerai_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_transaction_id_unique');
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn('ematerai_pdf_needs_refresh');
        });
        Schema::table('addendums', function (Blueprint $table) {
            $table->dropColumn('ematerai_pdf_needs_refresh');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::table('addendums')->where('status', 'renewed')->update(['status' => 'active']);
            DB::statement("ALTER TABLE addendums MODIFY status ENUM('draft','active','expired','terminated') NOT NULL DEFAULT 'draft'");
        }
    }
};
