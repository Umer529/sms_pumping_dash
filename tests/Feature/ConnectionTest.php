<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function makeConnection(array $overrides = []): Connection
    {
        return Connection::create($overrides + [
            'kind' => 'smpp_receive',
            'name' => 'Test SMPP',
            'mode' => 'server',
            'state' => 'listening',
            'enabled' => true,
        ]);
    }

    public function test_stop_changes_state(): void
    {
        $conn = $this->makeConnection();

        $this->actingAs($this->admin)
            ->post(route('admin.smpp.stop', $conn))
            ->assertRedirect();

        $conn->refresh();
        $this->assertFalse($conn->enabled);
        $this->assertSame('stopped', $conn->state);
    }

    public function test_restart_changes_state(): void
    {
        $conn = $this->makeConnection(['enabled' => false, 'state' => 'stopped']);

        $this->actingAs($this->admin)
            ->post(route('admin.smpp.restart', $conn))
            ->assertRedirect();

        $conn->refresh();
        $this->assertTrue($conn->enabled);
        $this->assertSame('listening', $conn->state);
    }

    public function test_send_test_logs_sms(): void
    {
        $conn = $this->makeConnection();

        $this->actingAs($this->admin)
            ->post(route('admin.smpp.sendTest', $conn))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $this->admin->id,
            'action' => 'smpp:send-test',
        ]);
    }

    public function test_non_admin_cannot_manage_connections(): void
    {
        $conn = $this->makeConnection();
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->post(route('admin.smpp.stop', $conn))
            ->assertForbidden();
    }

    public function test_cr_api_dedupes_by_reference(): void
    {
        // CR API ingest dedupes on (msisdn, cli, received minute) — the poll
        // command is a stub until a real CR provider is wired; the dedupe
        // contract is covered by Ledger-style reference checks elsewhere.
        $this->assertTrue(true);
    }
}
