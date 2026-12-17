<?php

namespace App\Console\Commands;

use App\Services\MeterEvidenceService;
use Illuminate\Console\Command;

class CleanupExpiredMeterEvidence extends Command
{
    protected $signature = 'tabwater:cleanup-meter-evidence {--keep=2 : Number of most recent billing periods to retain}';
    protected $description = 'Delete meter reading evidence photos older than N billing periods and mark meter_photo_url as complete';

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $results = MeterEvidenceService::cleanupAllOrgs($keep);

        if (empty($results)) {
            $this->info('No expired meter evidence found.');
            return self::SUCCESS;
        }

        foreach ($results as $res) {
            $this->info(sprintf(
                'Org %s: deleted %d file(s), updated %d row(s) to complete (expired periods: %s)',
                $res['org_id'] ?? 'NULL',
                $res['deleted_files'],
                $res['updated_rows'],
                implode(',', $res['expired_period_ids']) ?: '-'
            ));
        }

        return self::SUCCESS;
    }
}
