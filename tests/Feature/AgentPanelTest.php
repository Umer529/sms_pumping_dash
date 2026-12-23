<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Connection;
use App\Models\CreditNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $agent;

    private User $client;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['username' => 'boss']);
        $this->manager = User::factory()->manager()->create(['username' => 'mgr_one']);
        $this->agent = User::factory()->agent($this->manager)->create(['username' => 'agent_one']);
        $this->client = User::factory()->client($this->agent)->create(['username' => 'client_one']);
        $this->stranger = User::factory()->agent()->create(['username' => 'agent_other']);
    }

    public function test_every_role_gets_its_dashboard(): void
    {
        foreach ([$this->admin, $this->manager, $this->agent, $this->client] as $user) {
            $this->actingAs($user)->get('/')->assertOk();
        }
    }

    public function test_a_client_dashboard_shows_no_earnings(): void
    {
        $this->actingAs($this->client)->get('/')->assertOk()->assertDontSee('Earnings Today');
        $this->actingAs($this->agent)->get('/')->assertOk()->assertSee('Earnings Today');
    }

    public function test_panel_pages_are_role_gated(): void
    {
        $this->actingAs($this->client)->get(route('clients.index'))->assertForbidden();
        $this->actingAs($this->client)->get(route('credits.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('clients.index'))->assertForbidden();

        $this->actingAs($this->agent)->get(route('test-panel.index'))->assertOk();
        $this->actingAs($this->client)->get(route('test-panel.index'))->assertOk();
        $this->actingAs($this->client)->get(route('cli-search.index'))->assertOk();
        $this->actingAs($this->client)->get(route('notifications.index'))->assertOk();
        $this->actingAs($this->client)->get(route('audit.index'))->assertOk();
    }

    public function test_an_agent_adds_a_client_under_themselves(): void
    {
        $form = ['username' => 'new_client', 'password' => 'secret12', 'password_confirmation' => 'secret12',
            'role' => 'admin', 'parent_id' => $this->admin->id];

        $this->actingAs($this->agent)->post(route('clients.store'), $form)->assertRedirect(route('clients.index'));

        // Role and parent come from the server, whatever the form claims.
        $created = User::where('username', 'new_client')->firstOrFail();
        $this->assertSame('client', $created->role);
        $this->assertSame($this->agent->id, $created->parent_id);
        $this->actingAs($this->agent)->get(route('clients.index'))->assertSee('new_client');

        $this->actingAs($this->agent)->post(route('clients.store'), $form)->assertSessionHasErrors('username');
        // A manager's new account is an agent, one level down from them.
        $this->actingAs($this->manager)->post(route('clients.store'), ['username' => 'new_agent', 'password' => 'secret12',
            'password_confirmation' => 'secret12'])->assertRedirect(route('clients.index'));
        $agent = User::where('username', 'new_agent')->firstOrFail();
        $this->assertSame(['agent', $this->manager->id], [$agent->role, $agent->parent_id]);

        foreach ([$this->client, $this->admin] as $other) {
            $this->actingAs($other)->post(route('clients.store'), ['username' => 'x_client', 'password' => 'secret12',
                'password_confirmation' => 'secret12'])->assertForbidden();
        }
        $this->assertDatabaseMissing('users', ['username' => 'x_client']);
    }

    public function test_my_clients_lists_only_direct_children(): void
    {
        User::factory()->client($this->stranger)->create(['username' => 'client_elsewhere']);

        $this->actingAs($this->agent)->get(route('clients.index'))
            ->assertOk()->assertSee('client_one')->assertDontSee('client_elsewhere');

        $this->actingAs($this->manager)->get(route('clients.index'))
            ->assertOk()->assertSee('agent_one')->assertDontSee('agent_other');
    }

    public function test_credits_show_only_own_notes(): void
    {
        foreach ([[$this->agent, 4321], [$this->stranger, 9876]] as [$user, $count]) {
            CreditNote::create([
                'user_id' => $user->id, 'role' => 'agent', 'payment_term' => 'postpaid',
                'period_start' => now()->subDays(2), 'period_end' => now()->subDay(),
                'sms_count' => $count, 'amount' => 1, 'currency' => 'USD', 'filename' => "cn_{$count}",
                'status' => 'pending', 'generated_at' => now(), 'due_date' => now(),
            ]);
        }

        $this->actingAs($this->agent)->get(route('credits.index'))
            ->assertOk()->assertSee('4,321')->assertDontSee('9,876');
    }

    public function test_audit_is_scoped_to_own_subtree(): void
    {
        ActivityLog::record($this->client->id, 'login', 'subtree-entry');
        ActivityLog::record($this->stranger->id, 'login', 'foreign-entry');

        $this->actingAs($this->agent)->get(route('audit.index'))
            ->assertOk()->assertSee('subtree-entry')->assertDontSee('foreign-entry');

        $this->actingAs($this->admin)->get(route('audit.index'))
            ->assertOk()->assertSee('subtree-entry')->assertSee('foreign-entry');
    }

    public function test_http_send_stores_the_owner_and_rejects_admins(): void
    {
        $this->actingAs($this->admin)->post(route('admin.http-send.store'), [
            'name' => 'Cust', 'url' => 'https://example.com/in', 'owner_id' => $this->agent->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->agent->id, Connection::where('kind', 'http_send')->value('owner_id'));

        $this->actingAs($this->admin)->post(route('admin.http-send.store'), [
            'name' => 'Bad', 'url' => 'https://example.com/in', 'owner_id' => $this->admin->id,
        ])->assertSessionHasErrors('owner_id');
    }
}
