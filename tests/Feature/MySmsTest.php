<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MySmsTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $agent;

    private User $client;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->manager()->create(['username' => 'mgr_mine']);
        $this->agent = User::factory()->agent($this->manager)->create(['username' => 'agent_mine']);
        $this->client = User::factory()->client($this->agent)->create(['username' => 'client_mine']);
        $this->stranger = User::factory()->agent()->create(['username' => 'agent_other']);

        $range = NumberRange::factory()->create(['name' => 'Mali_ZNX']);
        $number = Number::factory()->for($range)->create([
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
            'assigned_client_id' => $this->client->id,
        ]);

        $this->sms($range->id, $number->id, 'MINE-OK', [
            'manager_id' => $this->manager->id,
            'agent_id' => $this->agent->id,
            'client_id' => $this->client->id,
        ]);

        // Traffic under a different agent, which nobody above may see.
        $this->sms($range->id, $number->id, 'NOT-MINE', ['agent_id' => $this->stranger->id]);
    }

    /** @param array<string, int> $owners */
    private function sms(int $rangeId, int $numberId, string $cli, array $owners): void
    {
        SmsMessage::create($owners + [
            'msisdn' => '22370000001',
            'cli' => $cli,
            'message' => 'code 1234',
            'provider' => 'Zenix',
            'source' => 'smpp',
            'status' => 'delivered',
            'range_id' => $rangeId,
            'number_id' => $numberId,
            'provider_rate' => 0.015,
            'manager_payout' => 0.002,
            'agent_payout' => 0.012,
            'admin_payout' => 0.001,
            'received_at' => now(),
        ]);
    }

    public function test_an_agent_sees_only_its_own_traffic(): void
    {
        $this->actingAs($this->agent)
            ->get(route('my-sms.index'))
            ->assertOk()
            ->assertSee('MINE-OK')
            ->assertDontSee('NOT-MINE');
    }

    public function test_an_agent_sees_its_own_payout_column(): void
    {
        $this->actingAs($this->agent)
            ->get(route('my-sms.index'))
            ->assertSee('Your Payout')
            ->assertSee('0.012');
    }

    public function test_a_manager_sees_the_manager_payout_not_the_agent_payout(): void
    {
        $html = $this->actingAs($this->manager)->get(route('my-sms.index'))->assertOk()->getContent();

        $this->assertStringContainsString('0.002', $html);
        $this->assertStringNotContainsString('0.012', $html);
    }

    public function test_a_client_sees_its_own_payout_never_the_agents(): void
    {
        SmsMessage::query()->update(['client_payout' => 0.007]);

        $this->actingAs($this->client)
            ->get(route('my-sms.index'))
            ->assertOk()
            ->assertSee('MINE-OK')
            ->assertSee('0.007')
            ->assertDontSee('0.012');
    }

    public function test_a_stranger_does_not_see_the_subtree_traffic(): void
    {
        $this->actingAs($this->stranger)
            ->get(route('my-sms.index'))
            ->assertOk()
            ->assertSee('NOT-MINE')
            ->assertDontSee('MINE-OK');
    }

    public function test_admins_are_sent_to_their_own_reports_instead(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('my-sms.index'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('my-sms.index'))->assertRedirect(route('login'));
    }

    public function test_the_cli_filter_narrows_the_table(): void
    {
        $this->actingAs($this->agent)
            ->get(route('my-sms.index', ['cli' => 'nothing-matches']))
            ->assertOk()
            ->assertSee('No SMS on your numbers in this period.')
            ->assertDontSee('MINE-OK');
    }

    public function test_the_status_filter_narrows_the_table(): void
    {
        $this->actingAs($this->agent)
            ->get(route('my-sms.index', ['status' => 'failed']))
            ->assertOk()
            ->assertSee('No SMS on your numbers in this period.');
    }

    public function test_the_client_sidebar_links_to_the_page(): void
    {
        $this->actingAs($this->client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('my-sms.index'));
    }
}
