<?php

namespace App\Http\Controllers\Api;

use App\Models\Connection;
use App\Services\SmsIngestService;
use App\Support\SmsPartitionManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The provider webhook. Nothing is exchanged but the provider's IP and this
 * URL: WhitelistProviderIp recognises the caller, then the SMS is ingested
 * straight away. The number picks its range by longest prefix; an alias in
 * the connection's field_map can name the range outright instead.
 *
 * 200 {"status":"OK","id":123}
 * 202 {"status":"REJECTED","reason":"..."}
 * 403 {"status":"error","error":"ip 1.2.3.4 is not whitelisted"}
 */
class HttpReceiveController
{
    /** Alias forms providers use, in the order we look for them. */
    private const FIELDS = [
        'msisdn' => ['number', 'to', 'msisdn', 'destination'],
        'cli' => ['cli', 'from', 'sender', 'source'],
        'message' => ['message', 'text', 'msg', 'content', 'body'],
    ];

    public function store(Request $request): JsonResponse
    {
        /** @var Connection $connection */
        $connection = $request->attributes->get('connection');

        $msisdn = $this->field($request, 'msisdn');
        $message = $this->field($request, 'message') ?? '';
        $cli = $this->field($request, 'cli');

        if ($msisdn === null || preg_replace('/\D+/', '', $msisdn) === '') {
            return $this->rejected($connection, 'no number in the request');
        }

        // An explicit range alias wins over prefix matching, when the map has one.
        $alias = $request->input('range') ?? $request->input('provider');
        $resolved = $alias ? $connection->resolveAlias($alias) : null;

        if ($alias && !$resolved) {
            return $this->rejected($connection, "alias \"{$alias}\" is not mapped on this connection");
        }

        (new SmsPartitionManager())->ensure(now());

        $service = new SmsIngestService($msisdn, $message);
        $id = $service->ingest($connection->id, $cli, $request->ip(), $resolved['range_id'] ?? null);

        if ($id === null) {
            return response()->json([
                'status' => 'REJECTED',
                'reason' => $service->reason() ?? 'rejected',
            ], 202);
        }

        return response()->json(['status' => 'OK', 'id' => $id], 200);
    }

    /** First present alias for a logical field. */
    private function field(Request $request, string $field): ?string
    {
        foreach (self::FIELDS[$field] as $key) {
            $value = $request->input($key);

            if (is_scalar($value) && (string) $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }

    private function rejected(Connection $connection, string $reason): JsonResponse
    {
        $connection->log('mo', "REJECTED ({$reason})", 'warn', request()->ip());
        $connection->increment('fail_count');
        $connection->forceFill(['last_hit_at' => now()])->save();

        return response()->json(['status' => 'REJECTED', 'reason' => $reason], 202);
    }
}
