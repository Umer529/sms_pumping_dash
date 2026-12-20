<?php

namespace App\Jobs;

use App\Models\Connection;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Forwards one delivered SMS to one HTTP Send connection (a customer's URL).
 * Non-2xx and network errors retry with backoff; the last failure counts
 * against the connection and shows as its last error.
 */
class PushHttpSend implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var int[] seconds between attempts */
    public array $backoff = [10, 60];

    /** @param array<string, mixed> $payload */
    public function __construct(public int $connectionId, public array $payload)
    {
    }

    /** Queue a push to every enabled HTTP Send connection this SMS belongs to. */
    public static function fanOut(SmsMessage $sms): void
    {
        if ($sms->status !== 'delivered') {
            return;
        }

        $connections = Connection::where('kind', 'http_send')->where('enabled', true)->get(['id', 'owner_id']);
        if ($connections->isEmpty()) {
            return;
        }

        // Ingest does not stamp manager_id, so the agent's parent stands in for it.
        $owners = array_filter([
            $sms->manager_id,
            $sms->agent_id,
            $sms->client_id,
            $sms->agent_id ? User::whereKey($sms->agent_id)->value('parent_id') : null,
        ]);

        $payload = [
            'id' => $sms->id,
            'number' => $sms->msisdn,
            'cli' => $sms->cli,
            'message' => $sms->message,
            'source' => $sms->source,
            'received_at' => $sms->received_at?->toIso8601String(),
        ];

        foreach ($connections as $c) {
            if ($c->owner_id === null || in_array((int) $c->owner_id, array_map('intval', $owners), true)) {
                static::dispatch($c->id, $payload)->afterCommit();
            }
        }
    }

    public function handle(): void
    {
        $connection = Connection::find($this->connectionId);
        if (! $connection || ! $connection->enabled || ! $connection->url) {
            return;
        }

        Http::timeout(10)->acceptJson()->asJson()->post($connection->url, $this->payload)->throw();

        Connection::whereKey($connection->id)->increment('out_count', 1, ['last_hit_at' => now()]);
    }

    public function failed(Throwable $e): void
    {
        $connection = Connection::find($this->connectionId);
        if (! $connection) {
            return;
        }

        Connection::whereKey($connection->id)->increment('fail_count');
        $connection->log('push', 'SMS ' . ($this->payload['id'] ?? '?') . ' not delivered: ' . mb_substr($e->getMessage(), 0, 200), 'error');
    }
}
