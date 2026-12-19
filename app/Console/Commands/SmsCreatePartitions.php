<?php

namespace App\Console\Commands;

use App\Support\SmsPartitionManager;
use Illuminate\Console\Command;

class SmsCreatePartitions extends Command
{
    protected $signature = 'sms:create-partitions {--ahead=45}';

    protected $description = 'Create SMS partitions ahead of time';

    public function handle(): int
    {
        $ahead = (int) $this->option('ahead');
        (new SmsPartitionManager())->ensureAhead($ahead);

        $this->info("Created partitions $ahead days ahead.");
        return 0;
    }
}
