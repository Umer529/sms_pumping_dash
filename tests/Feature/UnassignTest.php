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

    /** @return \Illuminate\Support\Collection<int, Number> */
    private function held(int $count, ?User $agent = null, ?NumberRange $range = null)
    {
        static $seq = 0;

        // A by-value arrow function would copy $seq and repeat the msisdn.
        return collect(range(1, $count))->map(function () use (&$seq, $range, $agent) {
            return Number::factory()
                ->for($range ?? $this->range)
                ->create([
                    'msisdn' => '4' . str_pad((string) ++$seq, 11, '0', STR_PAD_LEFT),
                    'status' => 'assigned',
                    'assigned_agent_id' => ($agent ?? $this->agent)->id,
                ]);
        });
    }

    public function test_unassign_block_releases_one_agents_numbers_in_one_range(): void
    {
        $this->held(3);

        $otherRange = NumberRange::factory()->create();
        $keep = $this->held(2, null, $otherRange);

        $this->actingAs($this->manager)
            ->post(route('unassign.block'), [
                'agent_id' => $this->agent->id,
                'range_id' => $this->range->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)->where('status', 'assigned')->count());

        // The other range is untouched.
        $this->assertSame(2, Number::acrossAllAccounts()
            ->whereIn('id', $keep->pluck('id'))->where('status', 'assigned')->count());
    }

    public function test_a_manager_cannot_release_an_agent_outside_its_scope(): void
    {
        $stranger = User::factory()->agent()->create();
        $numbers = $this->held(2, $stranger);

        $this->actingAs($this->manager)
            ->post(route('unassign.block'), [
                'agent_id' => $stranger->id,
                'range_id' => $this->range->id,
            ])
            ->assertNotFound();

        $this->assertSame(2, Number::acrossAllAccounts()
            ->whereIn('id', $numbers->pluck('id'))->where('status', 'assigned')->count());
    }

    public function test_the_numbers_list_appears_only_once_filtered(): void
    {
        $this->held(2);

        $this->actingAs($this->manager)
            ->get(route('unassign.index'))
            ->assertOk()
            ->assertDontSee('Unassign selected');

        $this->actingAs($this->manager)
            ->get(route('unassign.index', ['agent_id' => $this->agent->id]))
            ->assertOk()
            ->assertSee('Unassign selected');
    }

    public function test_the_blocks_table_narrows_to_the_filtered_agent(): void
    {
        $this->held(2);

        $stranger = User::factory()->agent($this->manager)->create();
        $this->held(2, $stranger);

        // Both agents are listed in the filter dropdown, so count the block
        // rows instead: unfiltered shows two, filtered shows one.
        $all = $this->actingAs($this->manager)->get(route('unassign.index'))->assertOk();
        $this->assertSame(2, substr_count($all->getContent(), 'Unassign Block'));

        $filtered = $this->actingAs($this->manager)
            ->get(route('unassign.index', ['agent_id' => $this->agent->id]))
            ->assertOk();
        $this->assertSame(1, substr_count($filtered->getContent(), 'Unassign Block'));
    }

    public function test_an_agent_cannot_reach_the_page(): void
    {
        $this->actingAs($this->agent)
            ->get(route('unassign.index'))
            ->assertForbidden();
    }
}
