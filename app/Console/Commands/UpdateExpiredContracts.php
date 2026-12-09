<?php

namespace App\Console\Commands;

use App\Models\Addendum;
use App\Models\Contract;
use Illuminate\Console\Command;

class UpdateExpiredContracts extends Command
{
    protected $signature = 'contracts:update-expired';

    protected $description = 'Ubah kontrak dan addendum aktif yang sudah melewati end_date menjadi expired.';

    public function handle(): int
    {
        $today = now()->toDateString();

        $contracts = Contract::where('status', 'active')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->update(['status' => 'expired', 'updated_at' => now()]);

        $addendums = Addendum::where('status', 'active')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->update(['status' => 'expired', 'updated_at' => now()]);

        $this->info("Updated {$contracts} contract(s) and {$addendums} addendum(s).");

        return self::SUCCESS;
    }
}
