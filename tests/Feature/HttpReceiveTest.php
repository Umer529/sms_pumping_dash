<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\NumberRange;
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

        $this->range = NumberRange::factory()->create();

        $this->connection = Connection::create([
            'name' => 'Zong Provider',
            'type' => 'http',
            'provider_ips' => ['192.168.1.1', '10.0.0.1'],
            'alias_map' => [
                'zong' => ['range_id' => $this->range->id, 'provider' => 'Zong'],
            ],
            'active' => true,
        ]);
    }

    public function test_whitelisted_ip_returns_200(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', [
                'range' => 'zong',
                'msisdn' => '300000000001',
                'message' => 'Test',
            ]);

        $response->assertStatus(200);
    }

    public function test_unknown_ip_returns_403(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '1.2.3.4'])
            ->post('/api/sms/receive', [
                'range' => 'zong',
            ]);

        $response->assertStatus(403);
    }

    public function test_no_range_returns_202(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', [
                'msisdn' => '300000000001',
            ]);

        $response->assertStatus(202);
    }

    public function test_unknown_alias_returns_202(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', [
                'range' => 'unknown',
            ]);

        $response->assertStatus(202);
    }

    public function test_inactive_connection_returns_403(): void
    {
        $this->connection->update(['active' => false]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', ['range' => 'zong']);

        $response->assertStatus(403);
    }

    public function test_multiple_whitelisted_ips(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/api/sms/receive', ['range' => 'zong']);

        $response->assertStatus(200);
    }

    public function test_connection_model_resolves_alias(): void
    {
        $resolved = $this->connection->resolveAlias('zong');

        $this->assertSame($this->range->id, $resolved['range_id']);
        $this->assertSame('Zong', $resolved['provider']);
    }

    public function test_connection_model_parses_ips(): void
    {
        $ips = $this->connection->getIps();

        $this->assertSame(['192.168.1.1', '10.0.0.1'], $ips);
    }
}
