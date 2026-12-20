<?php

namespace Tests\Feature;

use App\Exceptions\AllocationLimitReached;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Models\User;
use App\Services\AllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_manager_and_assign_agent(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.managers.store'), [
                'username' => 'manager.one',
                'password' => 'secret6',
                'password_confirmation' => 'secret6',
                'company' => 'Acme',
            ])
            ->assertRedirect();

        $manager = User::where('username', 'manager.one')->firstOrFail();
        $this->assertSame('manager', $manager->role);
        $this->assertNotNull($manager->api_token);

        $agent = User::factory()->agent()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.managers.assign'), [
                'agent_id' => $agent->id,
                'manager_id' => $manager->id,
            ])
            ->assertRedirect();
        $this->assertSame($manager->id, $agent->fresh()->parent_id);

        // Detach back to "no manager"
        $this->actingAs($this->admin)
            ->post(route('admin.managers.assign'), ['agent_id' => $agent->id, 'manager_id' => null])
            ->assertRedirect();
        $this->assertNull($agent->fresh()->parent_id);
    }

    public function test_manager_password_toggle_and_delete(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.managers.password', $manager), ['password' => 'newpass6'])
            ->assertRedirect();
        $this->assertTrue(Hash::check('newpass6', $manager->fresh()->password));

        $this->actingAs($this->admin)
            ->patch(route('admin.managers.toggle', $manager))
            ->assertRedirect();
        $this->assertSame('disabled', $manager->fresh()->status);

        $this->actingAs($this->admin)
            ->delete(route('admin.managers.destroy', $manager))
            ->assertRedirect();
        $this->assertNull(User::find($manager->id));
    }

    public function test_admin_can_create_edit_and_delete_agent(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.agents.store'), [
                'username' => 'agent_007',
                'password' => 'secret6',
                'password_confirmation' => 'secret6',
                'name' => 'James',
                'country' => 'pk',
                'active' => '1',
            ])
            ->assertRedirect(route('admin.agents.index'));

        $agent = User::where('username', 'agent_007')->firstOrFail();
        $this->assertSame(['agent', 'PK', 'active'], [$agent->role, $agent->country, $agent->status]);

        // Update without password keeps the old one; unticked active disables.
        $this->actingAs($this->admin)
            ->put(route('admin.agents.update', $agent), [
                'username' => 'agent_007',
                'name' => 'James Bond',
            ])
            ->assertRedirect(route('admin.agents.index'));
        $agent->refresh();
        $this->assertSame('James Bond', $agent->name);
        $this->assertSame('disabled', $agent->status);
        $this->assertTrue(Hash::check('secret6', $agent->password));

        // Deleting frees the agent's numbers back to the pool.
        $range = NumberRange::factory()->create();
        Number::factory()->for($range)->create([
            'status' => 'assigned',
            'assigned_agent_id' => $agent->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.agents.destroy', $agent))
            ->assertRedirect();
        $this->assertNull(User::find($agent->id));
        $this->assertDatabaseHas('numbers', ['status' => 'free', 'assigned_agent_id' => null]);
    }

    public function test_performance_page_and_csv_export(): void
    {
        User::factory()->agent()->create(['username' => 'perfagent']);

        $this->actingAs($this->admin)
            ->get(route('admin.performance.index'))
            ->assertOk()
            ->assertSee('Agent Performance')
            ->assertSee('perfagent');

        $this->actingAs($this->admin)
            ->get(route('admin.performance.index', ['export' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8')
            ->assertSee('perfagent');
    }

    public function test_test_account_crud(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.test-accounts.store'), [
                'username' => 'tester1',
                'password' => 'secret6',
                'password_confirmation' => 'secret6',
            ])
            ->assertRedirect();

        $tester = User::where('username', 'tester1')->firstOrFail();
        $this->assertSame('test', $tester->role);

        $this->actingAs($this->admin)
            ->put(route('admin.test-accounts.update', $tester), [
                'username' => 'tester1',
                'password' => 'changed6',
                'active' => '1',
            ])
            ->assertRedirect();
        $this->assertTrue(Hash::check('changed6', $tester->fresh()->password));

        $this->actingAs($this->admin)
            ->delete(route('admin.test-accounts.destroy', $tester))
            ->assertRedirect();
        $this->assertNull(User::find($tester->id));
    }

    public function test_client_password_reset_and_toggle(): void
    {
        $agent = User::factory()->agent()->create();
        $client = User::factory()->client($agent)->create();

        $this->actingAs($this->admin)
            ->put(route('admin.clients.password', $client), ['password' => 'clientpw'])
            ->assertRedirect();
        $this->assertTrue(Hash::check('clientpw', $client->fresh()->password));

        $this->actingAs($this->admin)
            ->patch(route('admin.clients.toggle', $client))
            ->assertRedirect();
        $this->assertSame('disabled', $client->fresh()->status);

        $this->actingAs($this->admin)
            ->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSee($client->username);
    }

    public function test_non_admin_cannot_open_account_management(): void
    {
        $agent = User::factory()->agent()->create();

        foreach (['admin.managers.index', 'admin.agents.index', 'admin.performance.index',
                  'admin.test-accounts.index', 'admin.clients.index', 'admin.whatsapp.index',
                  'admin.whatsapp.control'] as $routeName) {
            $this->actingAs($agent)->get(route($routeName))->assertForbidden();
        }
    }

    public function test_bot_control_saves_settings_and_pairing_flow_works(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.whatsapp.saveControl'), [
                'wa_max_alloc_per_request' => 50,
                'daily_max_per_agent' => 2000,
                'wa_daily_max_signups' => 10,
            ])
            ->assertRedirect();

        $this->assertSame('50', Setting::get('wa_max_alloc_per_request'));
        $this->assertSame('2000', Setting::get('daily_max_per_agent'));

        $this->actingAs($this->admin)
            ->post(route('admin.whatsapp.pair'), ['phone' => '923001234567'])
            ->assertRedirect();
        $this->assertNotNull(Setting::get('wa_pair_request'));

        // Logout supersedes a pending pairing.
        $this->actingAs($this->admin)
            ->post(route('admin.whatsapp.reset'))
            ->assertRedirect();
        $this->assertNull(Setting::get('wa_pair_request'));
        $this->assertNotNull(Setting::get('wa_reset_request'));
    }

    public function test_allocation_respects_per_request_ceiling(): void
    {
        Setting::put('wa_max_alloc_per_request', '10');

        $range = NumberRange::factory()->create(['daily_limit' => 0]);
        Number::factory(30)->for($range)->create(['status' => 'free']);
        $agent = User::factory()->agent()->create();

        $service = new AllocationService($range, $agent, 30);
        $this->assertSame(10, $service->allocate());
    }

    public function test_allocation_respects_daily_agent_total_across_ranges(): void
    {
        Setting::put('daily_max_per_agent', '20');

        $agent = User::factory()->agent()->create();
        $range1 = NumberRange::factory()->create(['daily_limit' => 0]);
        $range2 = NumberRange::factory()->create(['daily_limit' => 0]);
        Number::factory(25)->for($range1)->create(['status' => 'free']);
        Number::factory(25)->for($range2)->create(['status' => 'free']);

        $this->assertSame(20, (new AllocationService($range1, $agent, 25))->allocate());

        $this->expectException(AllocationLimitReached::class);
        $this->expectExceptionMessage('Daily total limit reached.');
        (new AllocationService($range2, $agent, 5))->allocate();
    }
}
