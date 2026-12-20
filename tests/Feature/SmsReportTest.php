<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmsReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private NumberRange $range;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create(['username' => 'mgr_one']);
        $this->agent = User::factory()->agent($manager)->create(['username' => 'agent_one']);
        $this->range = NumberRange::factory()->create(['name' => 'Mali_ZNX', 'country_name' => 'Mali']);

        $number = Number::factory()->for($this->range)->create([
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
        ]);

        // Two delivered and one rejected, all inside today's default window.
        foreach ([['delivered', null], ['delivered', null], ['rejected', 'no_range']] as [$status, $reason]) {
            SmsMessage::create([
                'msisdn' => $number->msisdn,
                'cli' => 'TikTok',
                'message' => 'code 1234',
                'provider' => 'Zenix',
                'source' => 'smpp',
                'status' => $status,
                'reject_reason' => $reason,
                'range_id' => $this->range->id,
                'number_id' => $number->id,
                'manager_id' => $manager->id,
                'agent_id' => $this->agent->id,
                'provider_rate' => 0.015,
                'manager_payout' => 0.001,
                'agent_payout' => 0.012,
                'admin_payout' => 0.002,
                'received_at' => now(),
            ]);
        }
    }

    public function test_details_page_lists_records_with_totals(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.details'))
            ->assertOk()
            ->assertSee('SMS Details Stats')
            ->assertSee('Mali_ZNX')
            ->assertSee('agent_one')
            ->assertSee('mgr_one')
            ->assertSee('DELIVERED')
            ->assertSee('REJECTED')
            // 3 x 0.015 provider rate summed in the currency footer
            ->assertSee('0.05');
    }

    public function test_details_filters_narrow_the_result(): void
    {
        $other = NumberRange::factory()->create(['name' => 'Empty_Range']);

        $this->actingAs($this->admin)
            ->get(route('admin.sms.details', ['range_id' => $other->id]))
            ->assertOk()
            ->assertSee('No SMS records in this period.');

        $this->actingAs($this->admin)
            ->get(route('admin.sms.details', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('REJECTED')
            ->assertDontSee('DELIVERED');
    }

    public function test_details_exports_csv(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.details', ['export' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8')
            ->assertSee('Provider Rate')
            ->assertSee('agent_one');
    }

    public function test_summary_groups_by_the_selected_dimensions(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.summary'))
            ->assertOk()
            ->assertSee('3 messages in range')
            ->assertSee('TOTAL');

        // Grouping by agent and range puts both labels in the header.
        $this->actingAs($this->admin)
            ->get(route('admin.sms.summary', ['group_by' => ['agent', 'range']]))
            ->assertOk()
            ->assertSee('agent_one')
            ->assertSee('Mali_ZNX')
            ->assertSeeInOrder(['<th>Agent</th>', '<th>Range</th>'], false);
    }

    public function test_summary_rejects_unknown_group_and_falls_back_to_date(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.summary', ['group_by' => ['; drop table users']]))
            ->assertOk()
            ->assertSee('<th>Date</th>', false);
    }

    public function test_agent_stats_counts_traffic_and_exports(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.agent-stats'))
            ->assertOk()
            ->assertSee('agent_one')
            ->assertSee('mgr_one');

        $this->actingAs($this->admin)
            ->get(route('admin.sms.agent-stats', ['export' => 'csv']))
            ->assertOk()
            ->assertSee('Numbers Used')
            ->assertSee('agent_one');
    }

    public function test_range_stats_counts_traffic_and_exports(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.range-stats'))
            ->assertOk()
            ->assertSee('Mali_ZNX')
            ->assertSee('Mali');

        $this->actingAs($this->admin)
            ->get(route('admin.sms.range-stats', ['export' => 'csv']))
            ->assertOk()
            ->assertSee('Agent Payout')
            ->assertSee('Mali_ZNX');
    }

    public function test_failed_page_shows_only_undelivered(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.failed'))
            ->assertOk()
            ->assertSee('Failed SMS Reports')
            ->assertSee('no range')
            ->assertSee('Showing 1 to 1 of 1 entries');
    }

    public function test_window_outside_the_traffic_is_empty(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sms.details', [
                'from' => now()->subDays(10)->format('Y-m-d 00:00:00'),
                'to' => now()->subDays(9)->format('Y-m-d 23:59:59'),
            ]))
            ->assertOk()
            ->assertSee('No SMS records in this period.');
    }

    public function test_non_admin_cannot_open_sms_reports(): void
    {
        foreach (['admin.sms.details', 'admin.sms.summary', 'admin.sms.agent-stats',
                  'admin.sms.range-stats', 'admin.sms.failed'] as $routeName) {
            $this->actingAs($this->agent)->get(route($routeName))->assertForbidden();
        }
    }
}
