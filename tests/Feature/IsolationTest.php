<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The isolation guarantee: a query can only ever reach rows the current
 * context owns, and an unset context reaches nothing at all.
 */
class IsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $managerA;

    private User $managerB;

    private User $agentA;

    private User $agentB;

    private User $clientA;

    private int $rangeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();

        $this->managerA = User::factory()->manager()->create();
        $this->managerB = User::factory()->manager()->create();

        $this->agentA = User::factory()->agent($this->managerA)->create();
        $this->agentB = User::factory()->agent($this->managerB)->create();

        $this->clientA = User::factory()->client($this->agentA)->create();

        $this->rangeId = DB::table('number_ranges')->insertGetId([
            'name' => 'Test Range',
            'country_code' => 'PK',
            'country_name' => 'Pakistan',
            'prefix' => '9230',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->makeNumber('923000000001', agent: $this->agentA);
        $this->makeNumber('923000000002', agent: $this->agentA);
        $this->makeNumber('923000000003', agent: $this->agentB);
        $this->makeNumber('923000000004', agent: $this->agentA, client: $this->clientA);
        $this->makeNumber('923000000005'); // unassigned
    }

    private function makeNumber(string $msisdn, ?User $agent = null, ?User $client = null): void
    {
        DB::table('numbers')->insert([
            'range_id' => $this->rangeId,
            'msisdn' => $msisdn,
            'status' => $agent ? 'assigned' : 'free',
            'assigned_agent_id' => $agent?->getKey(),
            'assigned_client_id' => $client?->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function actAs(?User $user): void
    {
        $this->app->instance(AccountContext::class, AccountContext::forUser($user));
    }

    public function test_unset_context_returns_zero_rows(): void
    {
        // The whole point: no context must mean no rows, never the full table.
        $this->actAs(null);

        $this->assertSame(0, Number::query()->count());
        $this->assertSame(5, DB::table('numbers')->count(), 'rows exist, they are merely invisible');
    }

    public function test_agent_sees_only_its_own_numbers(): void
    {
        $this->actAs($this->agentA);

        $msisdns = Number::query()->pluck('msisdn')->sort()->values()->all();

        $this->assertSame([
            '923000000001',
            '923000000002',
            '923000000004',
        ], $msisdns);
    }

    public function test_two_agents_cannot_see_each_other(): void
    {
        $this->actAs($this->agentA);
        $this->assertSame(3, Number::query()->count());
        $this->assertFalse(Number::query()->where('msisdn', '923000000003')->exists());

        $this->actAs($this->agentB);
        $this->assertSame(1, Number::query()->count());
        $this->assertFalse(Number::query()->where('msisdn', '923000000001')->exists());
    }

    public function test_client_sees_only_numbers_assigned_to_itself(): void
    {
        $this->actAs($this->clientA);

        $this->assertSame(1, Number::query()->count());
        $this->assertSame('923000000004', Number::query()->value('msisdn'));
    }

    public function test_manager_sees_its_agents_and_their_clients(): void
    {
        $this->actAs($this->managerA);

        // agentA's three, which includes the one held by clientA.
        $this->assertSame(3, Number::query()->count());

        $this->actAs($this->managerB);
        $this->assertSame(1, Number::query()->count());
    }

    public function test_two_managers_cannot_see_each_other(): void
    {
        $this->actAs($this->managerA);
        $this->assertFalse(Number::query()->where('msisdn', '923000000003')->exists());

        $this->actAs($this->managerB);
        $this->assertFalse(Number::query()->where('msisdn', '923000000001')->exists());
    }

    public function test_admin_sees_every_row_including_unassigned(): void
    {
        $this->actAs($this->admin);

        $this->assertSame(5, Number::query()->count());
    }

    public function test_unknown_role_returns_zero_rows(): void
    {
        $this->app->instance(AccountContext::class, new AccountContext(999, 'wizard'));

        $this->assertSame(0, Number::query()->count());
    }

    public function test_scope_survives_an_or_where_clause(): void
    {
        // A naive implementation appends `or msisdn = ...` at the top level
        // and leaks the whole table. The constraint must stay grouped.
        $this->actAs($this->agentB);

        $found = Number::query()
            ->where('msisdn', '923000000001')
            ->orWhere('msisdn', '923000000002')
            ->count();

        $this->assertSame(0, $found);
    }

    public function test_across_all_accounts_escape_hatch_bypasses_the_scope(): void
    {
        $this->actAs($this->agentB);

        $this->assertSame(5, Number::query()->acrossAllAccounts()->count());
    }

    public function test_visible_user_ids_walk_the_tree_correctly(): void
    {
        $managerIds = AccountContext::forUser($this->managerA)->visibleUserIds();

        $this->assertContains($this->managerA->getKey(), $managerIds);
        $this->assertContains($this->agentA->getKey(), $managerIds);
        $this->assertContains($this->clientA->getKey(), $managerIds);
        $this->assertNotContains($this->agentB->getKey(), $managerIds);

        $agentIds = AccountContext::forUser($this->agentA)->visibleUserIds();

        $this->assertContains($this->clientA->getKey(), $agentIds);
        $this->assertNotContains($this->managerA->getKey(), $agentIds);
    }
}
