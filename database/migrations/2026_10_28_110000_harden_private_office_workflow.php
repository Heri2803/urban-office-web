<?php

use App\Support\PrivateOfficeSnapshot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('po_document_versions')) {
            return;
        }

        if (! Schema::hasColumn('po_document_versions', 'document_key')) {
            Schema::table('po_document_versions', function (Blueprint $table) {
                $table->string('document_key', 32)->nullable()->after('addendum_id');
            });
        }
        if (! Schema::hasColumn('po_document_versions', 'source_hash')) {
            Schema::table('po_document_versions', function (Blueprint $table) {
                $table->string('source_hash', 64)->nullable()->after('snapshot_hash');
            });
        }

        DB::table('po_document_versions')->orderBy('id')->chunkById(100, function ($versions) {
            foreach ($versions as $version) {
                $snapshot = PrivateOfficeSnapshot::decode($version->snapshot);
                DB::table('po_document_versions')->where('id', $version->id)->update([
                    'document_key' => $version->addendum_id ? 'A'.$version->addendum_id : 'C'.$version->contract_id,
                    'snapshot' => PrivateOfficeSnapshot::encode($snapshot),
                    'snapshot_hash' => PrivateOfficeSnapshot::hash($snapshot),
                ]);
            }
        });

        foreach (['contracts', 'addendums'] as $table) {
            if (! Schema::hasColumn($table, 'po_snapshot')) {
                continue;
            }
            DB::table($table)->whereNotNull('po_snapshot')->orderBy('id')->chunkById(100, function ($documents) use ($table) {
                foreach ($documents as $document) {
                    $snapshot = PrivateOfficeSnapshot::decode($document->po_snapshot);
                    if ($snapshot !== []) {
                        DB::table($table)->where('id', $document->id)->update(['po_snapshot' => PrivateOfficeSnapshot::encode($snapshot)]);
                    }
                }
            });
        }

        $indexes = method_exists(Schema::getFacadeRoot(), 'getIndexes') ? Schema::getIndexes('po_document_versions') : [];
        if (! collect($indexes)->contains(fn (array $index) => ($index['name'] ?? null) === 'po_version_document_unique')) {
            Schema::table('po_document_versions', function (Blueprint $table) {
                $table->unique(['document_key', 'version'], 'po_version_document_unique');
            });
        }

        if (Schema::hasColumn('po_lease_installments', 'paid_transaction_id')) {
            $foreignKeys = method_exists(Schema::getFacadeRoot(), 'getForeignKeys') ? Schema::getForeignKeys('po_lease_installments') : [];
            $hasPaidTransactionForeign = collect($foreignKeys)->contains(function (array $foreign) {
                return in_array('paid_transaction_id', $foreign['columns'] ?? [], true);
            });
            if (! $hasPaidTransactionForeign) {
                Schema::table('po_lease_installments', function (Blueprint $table) {
                    $table->foreign('paid_transaction_id', 'po_installment_paid_transaction_foreign')
                        ->references('id')->on('transactions')->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        // Encryption is intentionally not reversed. Decrypting issued legal
        // documents during rollback would weaken their protection at rest.
        if (Schema::hasTable('po_document_versions') && Schema::hasColumn('po_document_versions', 'document_key')) {
            Schema::table('po_document_versions', function (Blueprint $table) {
                $table->dropUnique('po_version_document_unique');
                $table->dropColumn('document_key');
            });
        }
    }
};
