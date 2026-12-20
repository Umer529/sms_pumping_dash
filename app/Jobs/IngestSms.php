<?php

namespace App\Jobs;

use App\Services\SmsIngestService;
use App\Support\SmsPartitionManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IngestSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private int $connectionId,
        private string $msisdn,
        private string $message,
        private ?string $operatorRef = null,
        private ?string $remoteIp = null,
    ) {
    }

    public function handle(): void
    {
        // Ensure partition exists for today
        (new SmsPartitionManager())->ensure(now());

        $service = new SmsIngestService($this->msisdn, $this->message);
        $service->ingest($this->connectionId, $this->operatorRef, $this->remoteIp);
    }
}
