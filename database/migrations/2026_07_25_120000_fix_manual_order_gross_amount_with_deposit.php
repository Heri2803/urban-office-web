<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Historical deposit correction is intentionally separated from feature releases.
 * Production review found 56 possible candidates, but no per-order proof that
 * their totals exclude deposits. Preserve all stored amounts (owner decision,
 * 28 October 2026). A future correction must use reviewed IDs and expected values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Log::info('[fix-manual-deposit] Historical amounts preserved; any correction requires a separately reviewed per-order plan.');
    }

    public function down(): void
    {
        // No financial data was changed by this revision. Databases that ran the
        // older implementation require their private pre-migration backup/audit;
        // never subtract deposits blindly from those databases.
    }
};
