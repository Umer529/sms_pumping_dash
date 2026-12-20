<?php

namespace App\Console\Commands;

use App\Smpp\Engine;
use Illuminate\Console\Command;

/** Runs the SMPP gateway until SIGTERM/SIGINT; the smpp docker service keeps it up. */
class SmppDaemon extends Command
{
    protected $signature = 'smpp:daemon {--host=0.0.0.0 : Address server-mode connections listen on}';

    protected $description = 'Run the SMPP gateway for every enabled SMPP connection';

    public function handle(): int
    {
        $engine = new Engine((string) $this->option('host'));

        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            foreach ([SIGTERM, SIGINT] as $signal) {
                pcntl_signal($signal, fn () => $engine->stop = true);
            }
        }

        $this->info('SMPP gateway running.');
        $engine->run();
        $this->info('SMPP gateway stopped.');

        return self::SUCCESS;
    }
}
