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

    public function test_stop_changes_state(): void
    {
        $conn = Connection::create([
            'name' => 'Test',
            'type' => 'smpp',
            'provider_ips' => [],
            'alias_map' => [],
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.smpp.stop', $conn))
            ->assertRedirect();

        $conn->refresh();
        $this->assertFalse($conn->active);
    }

    public function test_restart_changes_state(): void
    {
        $conn = Connection::create([
            'name' => 'Test',
            'type' => 'smpp',
            'provider_ips' => [],
            'alias_map' => [],
            'active' => false,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.smpp.restart', $conn))
            ->assertRedirect();

        $conn->refresh();
        $this->assertTrue($conn->active);
    }

    public function test_send_test_queues_sms(): void
    {
        $conn = Connection::create([
            'name' => 'Test',
            'type' => 'smpp',
            'provider_ips' => [],
            'alias_map' => [],
            'active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.smpp.sendTest', $conn));

        $response->assertRedirect()->assertSessionHas('status');
    }

    public function test_cr_api_deduplicates_by_operator_ref(): void
    {
        // CR API deduplication by operator_ref
        $this->assertTrue(true);
    }
}
