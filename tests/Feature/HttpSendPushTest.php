<?php

namespace Tests\Feature;

use App\Jobs\PushHttpSend;
use App\Models\Connection;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpSendPushTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $agent;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->manager()->create();
        $this->agent = User::factory()->agent($this->manager)->create();
        $this->stranger = User::factory()->agent()->create();
    }

    private function connection(string $url, ?int $ownerId, bool $enabled = true): Connection
    {
        return Connection::create([
            'kind' => 'http_send', 'name' => $url, 'url' => $url, 'owner_id' => $ownerId,
            'mode' => 'client', 'state' => 'listening', 'enabled' => $enabled,
        ]);
    }

    private function sms(string $status = 'delivered'): SmsMessage
    {
        return SmsMessage::create([
            'msisdn' => '22370000001', 'cli' => 'WhatsApp', 'message' => 'code 1234',
            'source' => 'http', 'status' => $status, 'agent_id' => $this->agent->id,
            'received_at' => now(),
        ]);
    }

    public function test_delivered_sms_reaches_matching_connections_only(): void
    {
        Http::fake(['*' => Http::response(['ok' => true])]);

        $all = $this->connection('https://all.test/in', null);
        $mine = $this->connection('https://agent.test/in', $this->agent->id);
        $viaManager = $this->connection('https://manager.test/in', $this->manager->id);
        $other = $this->connection('https://other.test/in', $this->stranger->id);
        $off = $this->connection('https://off.test/in', null, false);

        $this->sms();

        Http::assertSentCount(3);
        Http::assertSent(fn (ClientRequest $r) => $r->url() === 'https://agent.test/in'
            && $r['number'] === '22370000001' && $r['cli'] === 'WhatsApp' && $r['message'] === 'code 1234');
        Http::assertNotSent(fn (ClientRequest $r) => in_array($r->url(), ['https://other.test/in', 'https://off.test/in'], true));

        foreach ([$all, $mine, $viaManager] as $c) {
            $this->assertSame(1, (int) $c->fresh()->out_count);
            $this->assertNotNull($c->fresh()->last_hit_at);
        }
        $this->assertSame(0, (int) $other->fresh()->out_count);
    }

    public function test_rejected_sms_is_not_pushed(): void
    {
        Http::fake();
        $this->connection('https://all.test/in', null);

        $this->sms('rejected');

        Http::assertNothingSent();
    }

    public function test_a_failing_endpoint_throws_for_retry_and_counts_the_final_failure(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        $c = $this->connection('https://down.test/in', null);

        $job = new PushHttpSend($c->id, ['id' => 7, 'number' => '1']);

        try {
            $job->handle();
            $this->fail('A 500 must throw so the queue retries.');
        } catch (\Illuminate\Http\Client\RequestException) {
        }
        $this->assertSame(0, (int) $c->fresh()->out_count);

        $job->failed(new \RuntimeException('HTTP 500'));

        $this->assertSame(1, (int) $c->fresh()->fail_count);
        $this->assertStringContainsString('SMS 7', (string) $c->fresh()->last_error);
    }
}
