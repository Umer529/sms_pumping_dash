<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PollCrApi extends Command
{
    protected $signature = 'crapi:poll';
    protected $description = 'Poll CR API for delivery status';

    public function handle(): int
    {
        // Poll CR API endpoints for status deduplication
        // TODO: implement CR API polling with dedup by operator_ref
        return 0;
    }
}
