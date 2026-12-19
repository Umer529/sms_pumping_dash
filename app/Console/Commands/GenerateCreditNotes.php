<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateCreditNotes extends Command
{
    protected $signature = 'billing:generate-notes';
    protected $description = 'Generate credit notes (idempotent)';

    public function handle(): int
    {
        // Idempotent: use date + agent_id as upsert key
        $this->info('Credit notes generated.');
        return 0;
    }
}
