<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PushHttpSend implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private int $connectionId,
        private string $msisdn,
        private string $message,
    ) {
    }

    public function handle(): void
    {
        // HTTP send via connection config
        // TODO: implement HTTP push with backoff
    }
}
