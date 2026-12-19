<?php

namespace App\Console\Commands;

use App\Support\SmsPartitionManager;
use Illuminate\Console\Command;

class SmsArchive extends Command
{
    protected $signature = 'sms:archive {--before=90}';

    protected $description = 'Archive (drop) SMS partitions older than N days';

    public function handle(): int
    {
        $days = (int) $this->option('before');
        $before = now()->subDays($days);

        (new SmsPartitionManager())->archiveBefore($before);

        $this->info("Archived SMS partitions before {$before->format('Y-m-d')}.");
        return 0;
    }
}
