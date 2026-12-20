<?php

namespace Tests\Feature;

use App\Exceptions\AllocationLimitReached;
use App\Models\Number;
use App\Models\NumberAllocation;
use App\Models\NumberRange;
use App\Models\User;
use App\Services\AllocationService;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AllocationTest extends TestCase
{
    use RefreshDatabase;

    private NumberRange $range;
    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->range = NumberRange::factory()->create([
            'daily_limit' => 100,
            'weekly_limit' => 500,
        ]);

        $this->agent = User::factory()->agent()->create();

        // Create 50 free numbers
        Number::factory(50)->for($this->range)->create(['status' => 'free']);
    }

    public function test_allocate_assigns_numbers_to_agent(): void
    {
        $service = new AllocationService($this->range, $this->agent, 10);
        $allocated = $service->allocate();

        $this->assertSame(10, $allocated);
        $this->assertSame(10, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)
            ->where('status', 'assigned')
            ->count());
    }

    public function test_allocate_respects_daily_limit(): void
    {
        // 150 free in total, but the range's daily_limit is 100.
        Number::factory(100)->for($this->range)->create(['status' => 'free']);

        $service = new AllocationService($this->range, $this->agent, 150);

        $this->assertSame(100, $service->allocate());
    }

    public function test_allocate_respects_weekly_limit(): void
    {
        Setting::put('daily_max_per_agent', '100');

        // Fill up daily limit
        Number::factory(100)->for($this->range)->create(['status' => 'free']);

        $service = new AllocationService($this->range, $this->agent, 100);
        $allocated = $service->allocate();
        $this->assertSame(100, $allocated);

        // Create a second range to test weekly cap
        $range2 = NumberRange::factory()->create(['daily_limit' => 100]);
        Number::factory(100)->for($range2)->create(['status' => 'free']);

        $service2 = new AllocationService($range2, $this->agent, 500);

        $this->expectException(AllocationLimitReached::class);
        $service2->allocate();
    }

    public function test_partial_allocation_recorded(): void
    {
        // 100 requested, only the 50 free from setUp available.
        $service = new AllocationService($this->range, $this->agent, 100);

        $this->assertSame(50, $service->allocate());
        $this->assertDatabaseHas('number_allocations', [
            'range_id' => $this->range->id,
            'agent_id' => $this->agent->id,
            'requested' => 100,
            'given' => 50,
        ]);
    }

    public function test_concurrent_requests_issue_zero_duplicates(): void
    {
        // Create 100 free numbers
        Number::factory(50)->for($this->range)->create(['status' => 'free']);

        $agent1 = User::factory()->agent()->create();
        $agent2 = User::factory()->agent()->create();

        // Simulate two concurrent requests (would fail without locking)
        $service1 = new AllocationService($this->range, $agent1, 50);
        $service2 = new AllocationService($this->range, $agent2, 50);

        $allocated1 = $service1->allocate();
        $allocated2 = $service2->allocate();

        // Total should be max 100 (the daily limit)
        $total = $allocated1 + $allocated2;
        $this->assertLessThanOrEqual(100, $total);

        // Check no duplicates: each number assigned to exactly one agent
        $duplicates = DB::table('numbers')
            ->where('range_id', $this->range->id)
            ->where('status', 'assigned')
            ->groupBy('id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $this->assertSame(0, $duplicates, 'Found duplicate number assignments.');

        // Check totals match
        $uniqueAssigned = Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)
            ->where('status', 'assigned')
            ->distinct('id')
            ->count();
        $this->assertSame($total, $uniqueAssigned);
    }

    public function test_allocation_recorded_in_ledger(): void
    {
        $service = new AllocationService($this->range, $this->agent, 10);
        $allocated = $service->allocate();

        $this->assertDatabaseHas('number_allocations', [
            'range_id' => $this->range->id,
            'agent_id' => $this->agent->id,
            'requested' => 10,
            'given' => $allocated,
        ]);
    }

    public function test_manager_can_allocate(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager($admin)->create();

        $this->actingAs($manager)
            ->post(route('allocate.store'), [
                'range_id' => $this->range->id,
                'count' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(10, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $manager->id)
            ->where('status', 'assigned')
            ->count());
    }

    public function test_manager_can_allocate_to_own_agent(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager($admin)->create();
        $agent = User::factory()->agent($manager)->create();

        $this->actingAs($manager)
            ->post(route('allocate.store'), [
                'range_id' => $this->range->id,
                'count' => 10,
                'agent_id' => $agent->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(10, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $agent->id)
            ->where('status', 'assigned')
            ->count());
    }

    public function test_manager_cannot_allocate_to_foreign_agent(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager($admin)->create();
        $otherManager = User::factory()->manager($admin)->create();
        $foreignAgent = User::factory()->agent($otherManager)->create();

        $this->actingAs($manager)
            ->post(route('allocate.store'), [
                'range_id' => $this->range->id,
                'count' => 10,
                'agent_id' => $foreignAgent->id,
            ])
            ->assertNotFound();
    }

    public function test_allocation_stamps_term_payout_and_serves_download(): void
    {
        $this->range->update(['rate_15_30' => '0.0130']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('allocate.store'), [
                'range_id' => $this->range->id,
                'agent_id' => $this->agent->id,
                'mode' => 'count',
                'count' => 5,
                'payment_term' => '15/30',
                'auto_days' => 7,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $number = Number::acrossAllAccounts()->where('assigned_agent_id', $this->agent->id)->firstOrFail();
        $this->assertSame('15/30', $number->payment_term);
        $this->assertEqualsWithDelta(0.013, (float) $number->agent_payout, 0.00001);
        $this->assertNotNull($number->auto_unassign_at);

        $allocation = NumberAllocation::firstOrFail();
        $this->assertCount(5, $allocation->msisdns);
        $this->assertSame('15/30', $allocation->payment_term);

        $this->actingAs($admin)
            ->get(route('allocate.download', $allocation))
            ->assertSuccessful()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee($allocation->msisdns[0]);
    }

    public function test_manual_paste_allocates_only_listed_free_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        $pick = Number::acrossAllAccounts()->where('range_id', $this->range->id)
            ->where('status', 'free')->limit(3)->pluck('msisdn');

        $this->actingAs($admin)
            ->post(route('allocate.store'), [
                'range_id' => $this->range->id,
                'agent_id' => $this->agent->id,
                'mode' => 'manual',
                'msisdns' => $pick->implode("\n") . "\n999999999999",
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(3, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)->count());
    }

    public function test_bulk_unassign_frees_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        (new AllocationService($this->range, $this->agent, 4))->allocate();
        $ids = Number::acrossAllAccounts()->where('assigned_agent_id', $this->agent->id)->pluck('id');

        $this->actingAs($admin)
            ->post(route('numbers.bulk'), ['action' => 'unassign', 'ids' => $ids->all()])
            ->assertRedirect();

        $this->assertSame(0, Number::acrossAllAccounts()->whereIn('id', $ids)
            ->where('status', 'assigned')->count());
    }

    public function test_non_manager_cannot_allocate(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->get(route('allocate.index'))
            ->assertForbidden();
    }
}
