<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NumberScopeTest extends TestCase
{
    use RefreshDatabase;

    private NumberRange $range;
    private User $admin;
    private User $manager;
    private User $agent1;
    private User $agent2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->manager = User::factory()->manager($this->admin)->create();
        $this->agent1 = User::factory()->agent($this->manager)->create();
        $this->agent2 = User::factory()->agent($this->manager)->create();

        $this->range = NumberRange::factory()->create();

        // Create numbers assigned to different agents
        Number::factory()->for($this->range)->create([
            'assigned_agent_id' => $this->agent1->id,
            'msisdn' => '300000000001',
        ]);
        Number::factory()->for($this->range)->create([
            'assigned_agent_id' => $this->agent2->id,
            'msisdn' => '300000000002',
        ]);
        Number::factory()->for($this->range)->create([
            'msisdn' => '300000000003', // unassigned
        ]);
    }

    public function test_agent_sees_only_own_numbers_on_index(): void
    {
        $response = $this->actingAs($this->agent1)
            ->get(route('numbers.index'));

        $response->assertSuccessful();
        $response->assertSee('300000000001');
        $response->assertDontSee('300000000002'); // agent2's number
    }

    public function test_manager_sees_all_subordinate_numbers(): void
    {
        $response = $this->actingAs($this->manager)
            ->get(route('numbers.index'));

        $response->assertSuccessful();
        $response->assertSee('300000000001');
        $response->assertSee('300000000002');
    }

    public function test_admin_sees_all_numbers(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('numbers.index'));

        $response->assertSuccessful();
        $response->assertSee('300000000001');
        $response->assertSee('300000000002');
        $response->assertSee('300000000003');
    }

    public function test_export_filename_uses_template(): void
    {
        Setting::put('tpl_allocated', '{user}_{range}_{date}.csv');

        $response = $this->actingAs($this->agent1)
            ->post(route('numbers.export'), [
                'range_id' => $this->range->id,
            ]);

        $response->assertOk();
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString($this->agent1->username, $disposition);
        $this->assertStringContainsString('numbers', $disposition);
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2}/', $disposition);
    }

    public function test_export_respects_agent_scope(): void
    {
        $response = $this->actingAs($this->agent1)
            ->post(route('numbers.export'));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('300000000001', $content);
        $this->assertStringNotContainsString('300000000002', $content);
    }

    public function test_toggle_test_switches_status(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'assigned_agent_id' => $this->agent1->id,
            'status' => 'free',
        ]);

        $this->actingAs($this->agent1)
            ->patch(route('numbers.toggleTest', $number))
            ->assertRedirect();

        $number->refresh();
        $this->assertSame('test', $number->status);

        $this->actingAs($this->agent1)
            ->patch(route('numbers.toggleTest', $number))
            ->assertRedirect();

        $number->refresh();
        $this->assertSame('free', $number->status);
    }

    public function test_cannot_toggle_assigned_number(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'assigned_agent_id' => $this->agent1->id,
            'status' => 'assigned',
        ]);

        $this->actingAs($this->agent1)
            ->patch(route('numbers.toggleTest', $number))
            ->assertRedirect()
            ->assertSessionHasErrors();
    }

    public function test_agent_cannot_see_other_agents_numbers(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'assigned_agent_id' => $this->agent2->id,
        ]);

        $response = $this->actingAs($this->agent1)
            ->get(route('numbers.index'));

        $response->assertSuccessful();
        $this->assertStringNotContainsString($number->msisdn, $response->getContent());
    }

    public function test_agent_cannot_toggle_other_agents_numbers(): void
    {
        $number = Number::factory()->for($this->range)->create([
            'assigned_agent_id' => $this->agent2->id,
            'status' => 'free',
        ]);

        // The account scope hides the row entirely, so binding 404s
        // rather than revealing the number exists via a 403.
        $this->actingAs($this->agent1)
            ->patch(route('numbers.toggleTest', $number))
            ->assertNotFound();
    }
}
