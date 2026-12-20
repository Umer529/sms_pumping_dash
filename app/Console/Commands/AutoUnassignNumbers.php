<?php

namespace App\Console\Commands;

use App\Models\Number;
use Illuminate\Console\Command;

class AutoUnassignNumbers extends Command
{
    protected $signature = 'billing:auto-unassign';
    protected $description = 'Auto-unassign numbers past their term';

    public function handle(): int
    {
        // Console has no bound account context, so escape the account scope.
        Number::acrossAllAccounts()
            ->where('auto_unassign_at', '<', now())
            ->where('status', 'assigned')
            ->update([
                'status' => 'free',
                'assigned_agent_id' => null,
                'assigned_client_id' => null,
                'payment_term' => null,
                'allocated_at' => null,
                'auto_unassign_at' => null,
            ]);

        $this->info('Auto-unassign complete.');
        return 0;
    }
}
