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

    public function test_clients_earn_too_and_reach_their_finance_pages(): void
    {
        foreach ([$this->client, $this->agent] as $user) {
            $this->actingAs($user)->get('/')->assertOk()->assertSee('Earnings Today');
            $this->actingAs($user)->get(route('credits.index'))->assertOk();
            $this->actingAs($user)->get(route('payouts.index'))->assertOk();
        }

        // The client's own pages: its dashboard extras, and no platform totals or bulk tools on My Numbers.
        $this->actingAs($this->client)->get('/')->assertSee('Assigned Numbers')->assertSee('Recent Inbound');
        $this->actingAs($this->client)->get(route('numbers.index'))->assertOk()
            ->assertDontSee('All numbers on the platform')->assertDontSee('Un-assign');
        $this->actingAs($this->agent)->get(route('numbers.index'))->assertSee('Un-assign');
    }

    public function test_my_numbers_counts_only_the_agents_own_numbers(): void
    {
        $range = \App\Models\NumberRange::factory()->create();
        \App\Models\Number::factory()->for($range)->count(5)->create(); // the platform's free pool
        \App\Models\Number::factory()->for($range)->count(2)->create(['status' => 'assigned', 'assigned_agent_id' => $this->agent->id]);
        \App\Models\Number::factory()->for($range)->create(['status' => 'assigned', 'assigned_agent_id' => $this->agent->id])
            ->forceFill(['assigned_client_id' => $this->client->id])->save();

        $this->actingAs($this->agent)->get(route('numbers.index'))->assertOk()
            ->assertDontSee('All numbers on the platform')
            ->assertSeeInOrder(['Your numbers:', '3', 'total', '1', 'given to clients', '2', 'not yet given'], false);
        $this->actingAs($this->admin)->get(route('numbers.index'))
            ->assertSeeInOrder(['All numbers on the platform:', '8', 'total', '3', 'allocated to agents', '5', 'free'], false);
    }

    public function test_panel_pages_are_role_gated(): void
    {
        $this->actingAs($this->client)->get(route('clients.index'))->assertForbidden();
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

    public function test_an_agent_edits_and_disables_only_their_own_clients(): void
    {
        $foreign = User::factory()->client($this->stranger)->create(['username' => 'client_elsewhere']);

        // Role, parent, username and status are not editable, whatever the form claims.
        $this->actingAs($this->agent)->put(route('clients.update', $this->client), ['name' => 'New Name',
            'password' => 'changed12', 'password_confirmation' => 'changed12', 'role' => 'admin',
            'parent_id' => $this->admin->id, 'username' => 'hijack', 'status' => 'disabled'])->assertSessionHasNoErrors();
        $c = $this->client->fresh();
        $this->assertSame(['New Name', 'client', $this->agent->id, 'client_one', 'active'],
            [$c->name, $c->role, $c->parent_id, $c->username, $c->status]);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('changed12', $c->password));

        // An empty password keeps the old one.
        $this->actingAs($this->agent)->put(route('clients.update', $this->client), ['name' => 'Again']);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('changed12', $this->client->fresh()->password));

        $this->actingAs($this->agent)->patch(route('clients.toggle', $this->client));
        $this->assertSame('disabled', $this->client->fresh()->status);
        $this->actingAs($this->agent)->patch(route('clients.toggle', $this->client));
        $this->assertSame('active', $this->client->fresh()->status);

        // Someone else's client, one's own parent, and a grandchild are all out of reach.
        $this->actingAs($this->agent)->put(route('clients.update', $foreign), ['name' => 'x'])->assertNotFound();
        $this->actingAs($this->agent)->patch(route('clients.toggle', $foreign))->assertNotFound();
        $this->actingAs($this->agent)->patch(route('clients.toggle', $this->manager))->assertNotFound();
        $this->actingAs($this->manager)->patch(route('clients.toggle', $this->client))->assertNotFound();
        $this->actingAs($this->client)->patch(route('clients.toggle', $this->client))->assertForbidden();
        $this->assertSame('active', $foreign->fresh()->status);

        $this->actingAs($this->manager)->patch(route('clients.toggle', $this->agent));
        $this->assertSame('disabled', $this->agent->fresh()->status);
    }

    public function test_disabling_an_account_blocks_everyone_below_it(): void
    {
        $this->client->update(['api_token' => 'client-token-1234567890']);
        $this->actingAs($this->manager)->patch(route('clients.toggle', $this->agent));

        // The client's own status is untouched, yet session, login and API are all shut.
        $this->assertSame('active', $this->client->fresh()->status);
        $this->actingAs($this->client->fresh())->get('/')->assertForbidden();
        auth()->logout();
        \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(['key' => 'login_captcha'], ['value' => '0', 'updated_at' => now()]);
        $this->post('/login', ['username' => 'client_one', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertFalse($this->client->fresh()->isActive());

        $this->actingAs($this->manager)->patch(route('clients.toggle', $this->agent));
        $this->actingAs($this->client->fresh())->get('/')->assertOk();
    }

    public function test_admin_lists_label_accounts_blocked_from_above(): void
    {
        $this->actingAs($this->admin)->get(route('admin.clients.index'))->assertOk()->assertDontSee('Blocked by');

        $this->manager->update(['status' => 'disabled']);

        $this->actingAs($this->admin)->get(route('admin.clients.index'))->assertSee('Blocked by mgr_one');
        $this->actingAs($this->admin)->get(route('admin.agents.index'))->assertSee('Blocked by mgr_one');
    }

    public function test_deleting_a_child_account_is_guarded(): void
    {
        \App\Models\Number::factory()->for(\App\Models\NumberRange::factory()->create())->create(['msisdn' => '447700900001',
            'status' => 'assigned', 'assigned_agent_id' => $this->agent->id, 'assigned_client_id' => $this->client->id]);
        $foreign = User::factory()->client($this->stranger)->create(['username' => 'client_elsewhere']);

        // Not one's own, and an agent that still has clients.
        $this->actingAs($this->agent)->delete(route('clients.destroy', $foreign))->assertNotFound();
        $this->actingAs($this->manager)->delete(route('clients.destroy', $this->agent))->assertSessionHasErrors('delete', null, 'edit');
        $this->assertNotNull($this->agent->fresh());

        // Billing history blocks deletion.
        CreditNote::create([
            'user_id' => $this->client->id, 'role' => 'client', 'payment_term' => 'postpaid',
            'period_start' => now()->subDays(2), 'period_end' => now()->subDay(),
            'sms_count' => 1, 'amount' => 1, 'currency' => 'USD', 'filename' => 'cn_del',
            'status' => 'pending', 'generated_at' => now(), 'due_date' => now(),
        ]);
        $this->actingAs($this->agent)->delete(route('clients.destroy', $this->client))->assertSessionHasErrors('delete', null, 'edit');
        $this->assertNotNull($this->client->fresh());
        CreditNote::query()->delete();

        // A client goes; the number stays with the agent.
        $this->actingAs($this->agent)->delete(route('clients.destroy', $this->client))->assertSessionHasNoErrors();
        $this->assertNull($this->client->fresh());
        $this->assertDatabaseHas('numbers', ['msisdn' => '447700900001', 'assigned_agent_id' => $this->agent->id, 'assigned_client_id' => null]);

        // An agent goes; the number returns to the pool.
        $this->actingAs($this->manager)->delete(route('clients.destroy', $this->agent))->assertSessionHasNoErrors();
        $this->assertNull($this->agent->fresh());
        $this->assertDatabaseHas('numbers', ['msisdn' => '447700900001', 'status' => 'free', 'assigned_agent_id' => null]);
    }

    public function test_a_client_returns_only_its_own_numbers(): void
    {
        $range = \App\Models\NumberRange::factory()->create();
        $otherClient = User::factory()->client($this->agent)->create();
        [$mine, $theirs] = collect([$this->client, $otherClient])->map(function ($c) use ($range) {
            $n = \App\Models\Number::factory()->for($range)->create(['status' => 'assigned', 'assigned_agent_id' => $this->agent->id]);
            $n->forceFill(['assigned_client_id' => $c->id, 'client_payout' => 0.01, 'client_term' => '7/1'])->save();

            return $n;
        })->all();

        $this->actingAs($this->client)->post(route('numbers.return'), ['ids' => [$mine->id, $theirs->id]])
            ->assertSessionHas('status', '1 numbers returned.');

        // Still the agent's, no longer the client's; the other client's number is untouched.
        $this->assertDatabaseHas('numbers', ['id' => $mine->id, 'assigned_agent_id' => $this->agent->id,
            'assigned_client_id' => null, 'client_payout' => null, 'status' => 'assigned']);
        $this->assertDatabaseHas('numbers', ['id' => $theirs->id, 'assigned_client_id' => $otherClient->id]);

        // The agent is told in its chat with the client, and can ask for the whole list on one page.
        $this->actingAs($this->agent)->get(route('chat.index'))->assertOk();
        $this->assertDatabaseHas('chat_messages', ['sender_id' => $this->client->id, 'is_system' => true,
            'body' => "client_one returned 1 numbers: {$mine->msisdn}"]);
        $this->actingAs($this->agent)->get(route('numbers.index', ['per_page' => 10000]))->assertOk()->assertSee('All (max 10,000)');
        $this->actingAs($this->agent)->get(route('my-sms.index', ['per_page' => 10000]))->assertOk();

        $this->actingAs($this->agent)->post(route('numbers.return'), ['ids' => [$theirs->id]])->assertForbidden();
        $this->actingAs($this->client)->get(route('numbers.index'))->assertSee('Return')->assertSee('Excel');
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
