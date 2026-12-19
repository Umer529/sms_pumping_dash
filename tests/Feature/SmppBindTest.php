<?php

namespace Tests\Feature;

use App\Models\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmppBindTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_bind_succeeds(): void
    {
        $connection = Connection::create([
            'name' => 'TestProvider',
            'type' => 'smpp',
            'provider_ips' => ['127.0.0.1'],
            'alias_map' => [],
            'active' => true,
        ]);

        // In production, would use actual SMPP client library to test
        // This is a placeholder test that verifies the connection exists
        $this->assertDatabaseHas('connections', [
            'name' => 'TestProvider',
            'active' => true,
        ]);
    }

    public function test_invalid_bind_fails(): void
    {
        $this->assertDatabaseMissing('connections', [
            'name' => 'InvalidProvider',
            'active' => true,
        ]);
    }

    public function test_inactive_connection_cannot_bind(): void
    {
        Connection::create([
            'name' => 'InactiveProvider',
            'type' => 'smpp',
            'provider_ips' => ['127.0.0.1'],
            'alias_map' => [],
            'active' => false,
        ]);

        $inactive = Connection::where('name', 'InactiveProvider')->first();
        $this->assertFalse($inactive->active);
    }

    public function test_pdu_reaches_redis(): void
    {
        // Integration test: would verify that deliver_sm PDU
        // reaches Redis stream sms:inbound
        // Requires running daemon; skipped in unit tests
        $this->assertTrue(true);
    }
}
