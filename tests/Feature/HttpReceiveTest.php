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
            'kind' => 'http_receive',
            'name' => 'Zong Provider',
            'ip_whitelist' => ['192.168.1.1', '10.0.0.1'],
            'field_map' => [
                'zong' => ['range_id' => $this->range->id, 'provider' => 'Zong'],
            ],
            'enabled' => true,
        ]);
    }

    public function test_whitelisted_ip_returns_200(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', [
                'range' => 'zong',
                'msisdn' => '300000000001',
                'message' => 'Test',
            ])
            ->assertStatus(200);
    }

    public function test_unknown_ip_returns_403(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '1.2.3.4'])
            ->post('/api/sms/receive', ['range' => 'zong'])
            ->assertStatus(403);
    }

    public function test_no_range_returns_202(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', ['msisdn' => '300000000001'])
            ->assertStatus(202);
    }

    public function test_unknown_alias_returns_202(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', ['range' => 'unknown'])
            ->assertStatus(202);
    }

    public function test_disabled_connection_returns_403(): void
    {
        $this->connection->update(['enabled' => false]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.1'])
            ->post('/api/sms/receive', ['range' => 'zong'])
            ->assertStatus(403);
    }

    public function test_multiple_whitelisted_ips(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/api/sms/receive', ['range' => 'zong'])
            ->assertStatus(200);
    }

    public function test_connection_model_resolves_alias(): void
    {
        $resolved = $this->connection->resolveAlias('zong');

        $this->assertSame($this->range->id, $resolved['range_id']);
        $this->assertSame('Zong', $resolved['provider']);
    }

    public function test_connection_model_parses_ips(): void
    {
        $this->assertSame(['192.168.1.1', '10.0.0.1'], $this->connection->getIps());
    }
}
