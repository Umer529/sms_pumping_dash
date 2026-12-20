<?php

namespace App\Console\Commands;

use App\Models\Connection;
use App\Services\CrApiPoller;
use Illuminate\Console\Command;

class PollCrApi extends Command
{
    protected $signature = 'crapi:poll {--connection= : Poll only this connection id}';

    protected $description = 'Pull new SMS from the configured CR API panels into the SMS logs';

    public function handle(CrApiPoller $poller): int
    {
        $connections = Connection::where('kind', 'cr_api')
            ->where('enabled', true)
            ->when($this->option('connection'), fn ($q) => $q->whereKey($this->option('connection')))
            ->get();

        if ($connections->isEmpty()) {
            $this->info('No enabled CR API connections.');

            return self::SUCCESS;
        }

        foreach ($connections as $connection) {
            $result = $poller->poll($connection);

            $this->line(sprintf(
                '%s: %d fetched, %d stored, %d skipped%s',
                $connection->name,
                $result['fetched'],
                $result['stored'],
                $result['skipped'],
                $result['error'] ? ' — ' . $result['error'] : '',
            ));
        }

        return self::SUCCESS;
    }
}
