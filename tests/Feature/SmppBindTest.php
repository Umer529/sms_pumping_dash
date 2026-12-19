<?php

namespace Tests\Feature;

use App\Models\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The daemon authenticates binds by looking up an enabled connection by
 * system_id. These tests prove the data contract the daemon queries against;
 * a live PDU → Redis round-trip needs the daemon container (integration).
 */
class SmppBindTest extends TestCase
{
    use RefreshDatabase;

    private function bindQuery(string $systemId): ?Connection
    {
        // Mirror of the daemon's bind lookup (daemon/index.js).
        return Connection::where('system_id', $systemId)
            ->where('kind', 'smpp_receive')
            ->where('enabled', true)
            ->first();
    }

    public function test_valid_bind_succeeds(): void
    {
        Connection::create([
            'kind' => 'smpp_receive',
            'name' => 'TestProvider',
            'mode' => 'server',
            'system_id' => 'provider1',
            'password' => 'secret',
            'enabled' => true,
        ]);

        $this->assertNotNull($this->bindQuery('provider1'));
    }

    public function test_invalid_bind_fails(): void
    {
        $this->assertNull($this->bindQuery('nobody'));
    }

    public function test_disabled_connection_cannot_bind(): void
    {
        Connection::create([
            'kind' => 'smpp_receive',
            'name' => 'InactiveProvider',
            'mode' => 'server',
            'system_id' => 'inactive1',
            'password' => 'secret',
            'enabled' => false,
        ]);

        $this->assertNull($this->bindQuery('inactive1'));
    }

    public function test_pdu_reaches_redis(): void
    {
        $this->markTestSkipped('Integration test: requires running daemon + Redis.');
    }
}
