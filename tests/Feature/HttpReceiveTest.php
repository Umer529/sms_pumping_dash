<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HttpReceiveTest extends TestCase
{
    use RefreshDatabase;

    private Connection $connection;
    private NumberRange $range;

    protected function setUp(): void
    {
        parent::setUp();

        $this->range = NumberRange::factory()->create(['prefix' => '9370', 'daily_limit' => 1000]);

        $this->connection = Connection::create([
            'kind' => 'http_receive',
            'name' => 'Zong Provider',
            'ip_whitelist' => ['192.168.1.1', '10.0.0.1'],
            'field_map' => [
                'zong' => ['range_id' => $this->range->id, 'provider' => 'Zong'],
            ],
            'enabled' => true,
        ]);
    }

    private function asProvider(string $ip = '192.168.1.1'): self
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    public function test_a_whitelisted_provider_gets_the_sms_stored(): void
    {
        $response = $this->asProvider()->get('/api/apis?number=93701306190&cli=Facebook&message=746251+is+your+code');

        $response->assertOk()->assertJson(['status' => 'OK']);

        $sms = SmsMessage::query()->firstOrFail();
        $this->assertSame('93701306190', $sms->msisdn);
        $this->assertSame('Facebook', $sms->cli);
        $this->assertSame('746251 is your code', $sms->message);
        $this->assertSame($this->range->id, $sms->range_id);
        $this->assertSame($sms->id, $response->json('id'));
    }

    public function test_the_connection_counters_and_log_move(): void
    {
        $this->asProvider()->get('/api/apis?number=93701306190&message=hi')->assertOk();

        $fresh = $this->connection->fresh();
        $this->assertSame(1, $fresh->in_count);
        $this->assertNotNull($fresh->last_hit_at);
        $this->assertStringContainsString('DELIVERED', $fresh->logs()->where('event', 'mo')->first()->message);
    }

    public function test_provider_field_aliases_are_accepted(): void
    {
        $this->asProvider()->post('/api/apis', [
            'to' => '93701306191', 'sender' => 'Apple', 'text' => 'code 1',
        ])->assertOk();

        $this->asProvider()->post('/api/apis', [
            'destination' => '93701306192', 'source' => 'Viber', 'body' => 'code 2',
        ])->assertOk();

        $this->assertSame(2, SmsMessage::query()->count());
        $this->assertSame(['Apple', 'Viber'], SmsMessage::query()->orderBy('msisdn')->pluck('cli')->all());
    }

    public function test_a_number_no_range_covers_is_rejected_with_202(): void
    {
        $this->asProvider()->get('/api/apis?number=10000000000&message=hi')
            ->assertStatus(202)
            ->assertJson(['status' => 'REJECTED', 'reason' => 'no range covers this number']);

        $this->assertSame(0, SmsMessage::query()->count());
        $this->assertSame(1, $this->connection->fresh()->fail_count);
    }

    public function test_a_request_with_no_number_is_rejected_with_202(): void
    {
        $this->asProvider()->get('/api/apis?message=hi')
            ->assertStatus(202)
            ->assertJson(['status' => 'REJECTED', 'reason' => 'no number in the request']);
    }

    public function test_an_unmapped_alias_is_rejected_with_202(): void
    {
        $this->asProvider()->post('/api/apis', ['range' => 'unknown', 'number' => '93701306190'])
            ->assertStatus(202)
            ->assertJsonFragment(['status' => 'REJECTED']);
    }

    /** A mapped alias names the range outright, so the prefix need not match. */
    public function test_a_mapped_alias_overrides_prefix_matching(): void
    {
        $this->asProvider()->post('/api/apis', [
            'range' => 'zong', 'number' => '10000000000', 'message' => 'hi',
        ])->assertOk();

        $this->assertSame($this->range->id, SmsMessage::query()->firstOrFail()->range_id);
    }

    public function test_an_unknown_ip_is_refused_with_403_json(): void
    {
        $this->asProvider('1.2.3.4')->get('/api/apis?number=93701306190')
            ->assertStatus(403)
            ->assertJson(['status' => 'error'])
            ->assertJsonFragment(['error' => 'ip 1.2.3.4 is not whitelisted on any enabled receive connection']);

        $this->assertSame(0, SmsMessage::query()->count());
    }

    public function test_a_disabled_connection_is_refused(): void
    {
        $this->connection->update(['enabled' => false]);

        $this->asProvider()->get('/api/apis?number=93701306190')->assertStatus(403);
    }

    public function test_every_whitelisted_ip_is_accepted(): void
    {
        $this->asProvider('10.0.0.1')->get('/api/apis?number=93701306190&message=hi')->assertOk();
    }

    public function test_the_legacy_receive_path_still_works(): void
    {
        $this->asProvider()->post('/api/sms/receive', ['msisdn' => '93701306190', 'message' => 'hi'])->assertOk();
    }

    public function test_connection_model_resolves_alias_and_ips(): void
    {
        $resolved = $this->connection->resolveAlias('zong');

        $this->assertSame($this->range->id, $resolved['range_id']);
        $this->assertSame('Zong', $resolved['provider']);
        $this->assertSame(['192.168.1.1', '10.0.0.1'], $this->connection->getIps());
    }
}
