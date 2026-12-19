<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class ActivityPrune extends Command
{
    protected $signature = 'activity:prune {--days=90}';

    protected $description = 'Delete activity_log rows older than --days (default 90)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $deleted = ActivityLog::where('created_at', '<', now()->subDays($days))->delete();

        $this->info("Pruned {$deleted} activity rows older than {$days} days.");

        return self::SUCCESS;
    }
}
