<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\PrivateOffice\LeaseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditPrivateOfficeLeases extends Command
{
    protected $signature = 'po:audit {--retry : Retry paid documents that are not allocated; never delete historical data}';

    protected $description = 'Read-only PO schema/integrity audit, with explicit activation recovery option.';

    public function handle(): int
    {
        $configurationErrors = [];
        if (strlen((string) config('midtrans.server_key')) < 16) {
            $configurationErrors[] = 'MIDTRANS_SERVER_KEY is missing or too short.';
        }
        if (app()->environment('production') && config('app.debug')) {
            $configurationErrors[] = 'APP_DEBUG must be false in production.';
        }
        foreach ($configurationErrors as $error) {
            $this->error($error);
        }
        if ($configurationErrors !== []) {
            return self::FAILURE;
        }

        $duplicates = DB::table('invoices')->select('transaction_id')->selectRaw('COUNT(*) as invoice_count')
            ->groupBy('transaction_id')->havingRaw('COUNT(*) > 1')->get();
        $this->line('Historical duplicate invoice groups: '.$duplicates->count());
        foreach ($duplicates as $row) {
            $this->line('Transaction #'.$row->transaction_id.': '.$row->invoice_count.' invoices (no changes made)');
        }
        foreach (['po_lease_installments', 'po_room_allocations', 'po_document_versions', 'po_lease_audit_events'] as $table) {
            $this->line($table.': '.(Schema::hasTable($table) ? 'present' : 'MISSING'));
        }
        if (! Schema::hasTable('po_lease_installments')) {
            return self::SUCCESS;
        }
        $paid = DB::table('po_lease_installments as i')
            ->join('transactions as t', 't.id', '=', DB::raw('COALESCE(i.paid_transaction_id, i.transaction_id)'))
            ->where('i.position', 1)->where('t.status', 'settlement')
            ->select('i.*', 't.id as settlement_transaction_id')->get();
        foreach ($paid as $item) {
            $allocated = DB::table('po_room_allocations')->where('contract_id', $item->contract_id)->where('addendum_id', $item->addendum_id)->exists();
            if (! $allocated) {
                $this->warn('Paid document needs reconciliation: contract #'.$item->contract_id.' addendum #'.($item->addendum_id ?? '-'));
                if ($this->option('retry')) {
                    app(LeaseService::class)->settle(Transaction::withoutGlobalScopes()->findOrFail($item->settlement_transaction_id));
                }
            }
        }

        return self::SUCCESS;
    }
}
