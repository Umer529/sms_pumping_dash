<?php

namespace App\Services;

use App\Models\Connection;
use App\Support\SmsPartitionManager;
use Illuminate\Support\Facades\Http;

/**
 * Pulls SMS from another panel's API into our own logs, priced and billed
 * like SMPP or HTTP traffic.
 *
 * Duplicates are the whole problem here: the upstream endpoint returns its
 * recent messages every time we ask. We keep a high-water mark per
 * connection (headers.cursor) and ignore anything at or below it. When a
 * payload carries no id to sort by, the cursor cannot be trusted, so the
 * run stops rather than risk billing the same SMS twice.
 */
class CrApiPoller
{
    /** Where a list of records usually hides in a JSON response. */
    private const LIST_KEYS = ['data', 'messages', 'sms', 'result', 'results', 'items', 'records'];

    /** Field aliases, overridable per connection through field_map. */
    private const FIELDS = [
        'id' => ['id', 'sms_id', 'message_id', 'msg_id', 'uid'],
        'msisdn' => ['number', 'to', 'msisdn', 'destination', 'receiver'],
        'cli' => ['cli', 'from', 'sender', 'source', 'service'],
        'message' => ['message', 'text', 'msg', 'content', 'body'],
    ];

    /** @return array{fetched:int, stored:int, skipped:int, error:?string} */
    public function poll(Connection $connection): array
    {
        $out = ['fetched' => 0, 'stored' => 0, 'skipped' => 0, 'error' => null];

        try {
            $records = $this->fetch($connection);
        } catch (\Throwable $e) {
            $message = 'fetch failed: ' . $e->getMessage();
            $connection->log('poll', $message, 'error');
            $connection->increment('fail_count');

            return ['error' => $message] + $out;
        }

        $out['fetched'] = count($records);
        $connection->forceFill(['last_hit_at' => now()])->save();

        if ($records === []) {
            return $out;
        }

        $map = is_array($connection->field_map) ? $connection->field_map : [];
        $cursor = (string) ($connection->headers['cursor'] ?? '');
        $highest = $cursor;

        (new SmsPartitionManager())->ensure(now());

        foreach ($records as $record) {
            if (!is_array($record)) {
                $out['skipped']++;
                continue;
            }

            $id = $this->field($record, 'id', $map);
            $msisdn = $this->field($record, 'msisdn', $map);

            if ($id === null) {
                $out['error'] = 'payload has no id field to de-duplicate on; set a field map';
                $connection->log('poll', $out['error'], 'error');
                break;
            }

            if ($msisdn === null) {
                $out['skipped']++;
                continue;
            }

            // Already pulled on an earlier run.
            if ($cursor !== '' && $this->compare($id, $cursor) <= 0) {
                $out['skipped']++;
                continue;
            }

            $service = new SmsIngestService($msisdn, (string) ($this->field($record, 'message', $map) ?? ''));
            $stored = $service->ingest($connection->id, $this->field($record, 'cli', $map));

            $stored === null ? $out['skipped']++ : $out['stored']++;

            if ($this->compare($id, $highest) > 0) {
                $highest = $id;
            }
        }

        if ($highest !== $cursor) {
            $connection->forceFill([
                'headers' => ['cursor' => $highest] + (array) $connection->headers,
            ])->save();
        }

        return $out;
    }

    /** @return array<int, mixed> */
    private function fetch(Connection $connection): array
    {
        $headers = $connection->headers ?? [];
        $auth = $headers['auth_type'] ?? 'none';
        $token = (string) ($headers['token'] ?? '');
        $name = (string) ($headers['header_name'] ?? '');
        $query = [];

        $request = Http::timeout(15)->acceptJson();

        foreach ((array) ($headers['extra'] ?? []) as $key => $value) {
            $request = $request->withHeaders([$key => $value]);
        }

        $request = match ($auth) {
            'bearer' => $request->withToken($token),
            'api_key' => $request->withHeaders([($name ?: 'X-API-Key') => $token]),
            'basic' => $request->withBasicAuth($token, ''),
            default => $request,
        };

        if ($auth === 'url_token') {
            $query[$name ?: 'token'] = $token;
        }

        $response = ($headers['method'] ?? 'GET') === 'POST'
            ? $request->post($connection->url, $query)
            : $request->get($connection->url, $query);

        $response->throw();

        return $this->records($response->json());
    }

    /** @return array<int, mixed> */
    private function records(mixed $body): array
    {
        if (!is_array($body)) {
            return [];
        }

        if (array_is_list($body)) {
            return $body;
        }

        foreach (self::LIST_KEYS as $key) {
            if (isset($body[$key]) && is_array($body[$key])) {
                return array_is_list($body[$key]) ? $body[$key] : [$body[$key]];
            }
        }

        // A single record returned on its own.
        return $this->field($body, 'msisdn', []) !== null ? [$body] : [];
    }

    /** @param array<string,mixed> $map */
    private function field(array $record, string $field, array $map): ?string
    {
        $keys = isset($map[$field]) ? [(string) $map[$field]] : self::FIELDS[$field];

        foreach ($keys as $key) {
            $value = $record[$key] ?? null;

            if (is_scalar($value) && (string) $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }

    /** Numeric ids compare as numbers; anything else as a string. */
    private function compare(string $a, string $b): int
    {
        return (is_numeric($a) && is_numeric($b))
            ? (float) $a <=> (float) $b
            : strcmp($a, $b);
    }
}
