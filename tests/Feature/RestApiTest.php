<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $agent;

    private User $client;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->manager()->create(['api_token' => 'mgr-token-0123456789']);
        $this->agent = User::factory()->agent($this->manager)->create(['api_token' => 'agent-token-0123456789']);
        $this->client = User::factory()->client($this->agent)->create(['api_token' => 'client-token-0123456789']);
        $this->stranger = User::factory()->agent()->create(['api_token' => 'other-token-0123456789']);

        $range = NumberRange::factory()->create(['name' => 'API Range']);
        $mine = Number::factory()->for($range)->create([
            'msisdn' => '447400000111', 'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id, 'assigned_client_id' => $this->client->id,
        ]);
        Number::factory()->for($range)->create([
            'msisdn' => '447400000999', 'status' => 'assigned', 'assigned_agent_id' => $this->stranger->id,
        ]);

        foreach ([[$this->agent, $this->client, 'MINE'], [$this->stranger, null, 'THEIRS']] as [$agent, $client, $cli]) {
            SmsMessage::create([
                'msisdn' => $agent->is($this->agent) ? '447400000111' : '447400000999',
                'cli' => $cli, 'message' => 'code 1', 'source' => 'http', 'status' => 'delivered',
                'range_id' => $range->id, 'number_id' => $mine->id, 'agent_id' => $agent->id,
                'client_id' => $client?->id, 'agent_payout' => 0.012, 'manager_payout' => 0.002,
                'admin_payout' => 0.001, 'provider_rate' => 0.015, 'received_at' => now(),
            ]);
        }
    }

    private function api(string $path, ?string $token, array $query = []): \Illuminate\Testing\TestResponse
    {
        return $this->withHeaders($token ? ['Authorization' => "Bearer {$token}"] : [])
            ->getJson('/api/v1/' . $path . ($query ? '?' . http_build_query($query) : ''));
    }

    public function test_requires_a_valid_token_in_the_header(): void
    {
        $this->api('me', null)->assertUnauthorized();
        $this->api('me', 'wrong-token-0123456789')->assertUnauthorized();
        $this->getJson('/api/v1/me?token=agent-token-0123456789')->assertUnauthorized();

        $this->api('me', 'agent-token-0123456789')->assertOk()
            ->assertJsonPath('data.username', $this->agent->username)->assertJsonPath('data.role', 'agent');
    }

    public function test_admins_and_disabled_accounts_are_refused(): void
    {
        User::factory()->admin()->create(['api_token' => 'admin-token-0123456789']);
        $this->api('me', 'admin-token-0123456789')->assertUnauthorized();

        $this->agent->forceFill(['status' => 'disabled'])->save();
        $this->api('me', 'agent-token-0123456789')->assertUnauthorized();
    }

    public function test_sms_and_numbers_are_scoped_to_the_callers_subtree(): void
    {
        $this->api('sms', 'agent-token-0123456789')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.cli', 'MINE')->assertJsonPath('data.0.payout', 0.012);

        $this->api('numbers', 'agent-token-0123456789')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.number', '447400000111')
            ->assertJsonPath('data.0.client', $this->client->username);

        $this->api('sms', 'mgr-token-0123456789')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.payout', 0.002);
    }

    public function test_clients_see_their_own_payout_never_the_agents(): void
    {
        \App\Models\SmsMessage::query()->update(['client_payout' => 0.007]);

        $this->api('sms', 'client-token-0123456789')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.payout', 0.007);

        $this->api('stats', 'client-token-0123456789')->assertOk()->assertJsonPath('totals.sms', 1)
            ->assertJsonPath('totals.earnings', 0.007);

        $numbers = $this->api('numbers', 'client-token-0123456789')->assertOk();
        $this->assertArrayNotHasKey('client', $numbers->json('data.0'));
    }

    public function test_stats_totals_and_period_limits(): void
    {
        $this->api('stats', 'agent-token-0123456789')->assertOk()
            ->assertJsonPath('totals.sms', 1)->assertJsonPath('totals.earnings', 0.012);

        $this->api('sms', 'agent-token-0123456789', ['from' => now()->subDays(40)->toDateString()])->assertStatus(422);
        $this->api('sms', 'agent-token-0123456789', ['from' => 'yesterday'])->assertStatus(422);
    }

    public function test_rest_api_page_shows_the_token_for_panel_users_only(): void
    {
        $this->actingAs($this->agent)->get(route('rest-api.index'))->assertOk()->assertSee('agent-token-0123456789');
        $this->actingAs(User::factory()->admin()->create())->get(route('rest-api.index'))->assertForbidden();
    }
}
