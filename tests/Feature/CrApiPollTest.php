<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Services\CrApiPoller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrApiPollTest extends TestCase
{
    use RefreshDatabase;

    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        NumberRange::factory()->create(['prefix' => '9370', 'daily_limit' => 10000]);

        $this->connection = Connection::create([
            'kind' => 'cr_api',
            'mode' => 'client',
            'name' => 'IMS Agent',
            'url' => 'https://upstream.test/api/get-sms',
            'headers' => ['auth_type' => 'bearer', 'token' => 'tok_123', 'method' => 'GET'],
            'poll_seconds' => 1,
            'enabled' => true,
            'state' => 'listening',
        ]);
    }

    private function payload(array $rows): array
    {
        return ['data' => $rows];
    }

    private function row(int $id, string $msisdn, string $cli = 'TikTok'): array
    {
        return ['id' => $id, 'number' => $msisdn, 'cli' => $cli, 'message' => "code {$id}"];
    }

    public function test_it_stores_new_messages_and_sends_the_bearer_token(): void
    {
        Http::fake(['upstream.test/*' => Http::response($this->payload([
            $this->row(1, '93701306190'),
            $this->row(2, '93701306191'),
        ]))]);

        $result = (new CrApiPoller())->poll($this->connection);

        $this->assertSame(['fetched' => 2, 'stored' => 2, 'skipped' => 0, 'error' => null], $result);
        $this->assertSame(2, SmsMessage::query()->count());
        $this->assertSame(2, $this->connection->fresh()->in_count);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer tok_123'));
    }

    /** The upstream returns its recent messages every time; we must not re-bill them. */
    public function test_a_second_poll_skips_what_it_already_pulled(): void
    {
        Http::fake(['upstream.test/*' => Http::response($this->payload([
            $this->row(1, '93701306190'),
            $this->row(2, '93701306191'),
        ]))]);

        $poller = new CrApiPoller();
        $poller->poll($this->connection);
        $second = $poller->poll($this->connection->fresh());

        $this->assertSame(2, $second['skipped']);
        $this->assertSame(0, $second['stored']);
        $this->assertSame(2, SmsMessage::query()->count());
    }

    public function test_only_records_past_the_cursor_are_stored(): void
    {
        // Stand where an earlier run left off: id 1 is already billed.
        $this->connection->forceFill([
            'headers' => ['cursor' => '1'] + (array) $this->connection->headers,
        ])->save();

        Http::fake(['upstream.test/*' => Http::response($this->payload([
            $this->row(1, '93701306190'),
            $this->row(2, '93701306191'),
            $this->row(3, '93701306192'),
        ]))]);

        $result = (new CrApiPoller())->poll($this->connection->fresh());

        $this->assertSame(2, $result['stored']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(2, SmsMessage::query()->count());
        $this->assertSame('3', $this->connection->fresh()->headers['cursor']);
    }

    /** Without an id there is no safe way to tell new from already-billed. */
    public function test_a_payload_with_no_id_stops_rather_than_risk_duplicates(): void
    {
        Http::fake(['upstream.test/*' => Http::response($this->payload([
            ['number' => '93701306190', 'message' => 'hi'],
        ]))]);

        $result = (new CrApiPoller())->poll($this->connection);

        $this->assertStringContainsString('no id field', (string) $result['error']);
        $this->assertSame(0, SmsMessage::query()->count());
        $this->assertSame('error', $this->connection->fresh()->logs()->first()->level);
    }

    public function test_a_field_map_overrides_the_aliases(): void
    {
        $this->connection->update(['field_map' => ['id' => 'ref', 'msisdn' => 'dst', 'message' => 'txt', 'cli' => 'svc']]);

        Http::fake(['upstream.test/*' => Http::response($this->payload([
            ['ref' => 9, 'dst' => '93701306190', 'txt' => 'mapped', 'svc' => 'Apple'],
        ]))]);

        $result = (new CrApiPoller())->poll($this->connection->fresh());

        $this->assertSame(1, $result['stored']);
        $sms = SmsMessage::query()->firstOrFail();
        $this->assertSame('mapped', $sms->message);
        $this->assertSame('Apple', $sms->cli);
    }

    public function test_a_bare_json_list_is_accepted(): void
    {
        Http::fake(['upstream.test/*' => Http::response([$this->row(1, '93701306190')])]);

        $this->assertSame(1, (new CrApiPoller())->poll($this->connection)['stored']);
    }

    public function test_a_failed_request_is_logged_and_counted(): void
    {
        Http::fake(['upstream.test/*' => Http::response('nope', 500)]);

        $result = (new CrApiPoller())->poll($this->connection);

        $this->assertStringContainsString('fetch failed', (string) $result['error']);
        $this->assertSame(1, $this->connection->fresh()->fail_count);
        $this->assertNotNull($this->connection->fresh()->last_error);
    }

    public function test_a_number_outside_every_range_is_skipped_not_stored(): void
    {
        Http::fake(['upstream.test/*' => Http::response($this->payload([$this->row(1, '10000000000')]))]);

        $result = (new CrApiPoller())->poll($this->connection);

        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, SmsMessage::query()->count());
    }

    public function test_the_command_polls_only_enabled_connections(): void
    {
        Http::fake(['upstream.test/*' => Http::response($this->payload([$this->row(1, '93701306190')]))]);

        $this->connection->update(['enabled' => false]);
        $this->artisan('crapi:poll')->expectsOutputToContain('No enabled CR API connections')->assertSuccessful();

        $this->connection->update(['enabled' => true]);
        $this->artisan('crapi:poll')->assertSuccessful();

        $this->assertSame(1, SmsMessage::query()->count());
    }
}
