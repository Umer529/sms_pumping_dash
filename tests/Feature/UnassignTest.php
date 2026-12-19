<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnassignTest extends TestCase
{
    use RefreshDatabase;

    private NumberRange $range;
    private User $agent;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $this->manager = User::factory()->manager($admin)->create();
        $this->agent = User::factory()->agent($this->manager)->create();
        $this->range = NumberRange::factory()->create();
    }

    public function test_unassign_restores_free_status(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'msisdn' => '300000000001',
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
        ]);

        $this->actingAs($this->manager)
            ->post(route('unassign.store'), [
                'msisdns' => ['300000000001'],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $number->refresh();
        $this->assertSame('free', $number->status);
        $this->assertNull($number->assigned_agent_id);
        $this->assertNull($number->assigned_client_id);
    }

    public function test_unassign_logs_action(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'msisdn' => '300000000001',
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
        ]);

        $this->actingAs($this->manager)
            ->post(route('unassign.store'), [
                'msisdns' => ['300000000001'],
            ]);

        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $this->manager->id,
            'action' => 'unassign:number',
        ]);
    }

    public function test_unassign_multiple_numbers(): void
    {
        foreach (['300000000001', '300000000002', '300000000003'] as $msisdn) {
            Number::factory()->for($this->range)->create([
                'status' => 'assigned',
                'assigned_agent_id' => $this->agent->id,
                'msisdn' => $msisdn,
            ]);
        }

        $this->actingAs($this->manager)
            ->post(route('unassign.store'), [
                'msisdns' => [
                    '300000000001',
                    '300000000002',
                    '300000000003',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $free = Number::acrossAllAccounts()->where('range_id', $this->range->id)
            ->where('status', 'free')
            ->count();
        $this->assertSame(3, $free);
    }

    public function test_unassign_skips_already_free(): void
    {
        $free = Number::factory()->for($this->range)->create([
            'msisdn' => '300000000001',
            'status' => 'free',
        ]);

        $this->actingAs($this->manager)
            ->post(route('unassign.store'), [
                'msisdns' => ['300000000001'],
            ])
            ->assertRedirect();

        $this->assertSame(0, ActivityLog::where('action', 'unassign:number')->count());
    }

    public function test_manager_can_unassign(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
        ]);

        $this->actingAs($this->manager)
            ->get(route('unassign.index'))
            ->assertSuccessful();
    }

    public function test_agent_cannot_unassign(): void
    {
        $this->actingAs($this->agent)
            ->get(route('unassign.index'))
            ->assertForbidden();
    }

    public function test_unassign_clears_allocation_fields(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
            'payment_term' => 'postpaid',
            'allocated_at' => now(),
        ]);

        $this->actingAs($this->manager)
            ->post(route('unassign.store'), [
                'msisdns' => [$number->msisdn],
            ]);

        $number->refresh();
        $this->assertNull($number->payment_term);
        $this->assertNull($number->allocated_at);
    }
}
