<?php

namespace App\Console\Commands;

use App\Models\MonitoringLog;
use Illuminate\Console\Command;

class PurgeMonitoringLogs extends Command
{
    protected $signature = 'monitoring:purge {--force : Deletes the eligible records instead of only reporting their count}';

    protected $description = 'Remove monitoring logs older than the configured retention period.';

    public function handle(): int
    {
        $retentionDays = max(1, (int) config('monitoring.log_retention_days', 90));
        $query = MonitoringLog::query()->where('created_at', '<', now()->subDays($retentionDays));
        $count = (clone $query)->count();

        if (! $this->option('force')) {
            $this->info("Dry run: {$count} record(s) older than {$retentionDays} days would be removed.");

            return self::SUCCESS;
        }

        $query->delete();
        $this->info("Removed {$count} monitoring record(s) older than {$retentionDays} days.");

        return self::SUCCESS;
    }
}
