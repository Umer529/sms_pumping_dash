<?php

namespace Tests\Feature;

use App\Models\CliList;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\SmsIngestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CliListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_and_delete_lists(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.cli-lists.store'), [
                'name' => 'No Payout CLIs',
                'clis' => "Viber\nTelegram, WhatsApp\n",
            ])
            ->assertRedirect(route('admin.cli-lists.index'));

        $list = CliList::firstOrFail();
        $this->assertSame(['Viber', 'Telegram', 'WhatsApp'], $list->clis);

        $this->actingAs($admin)
            ->put(route('admin.cli-lists.update', $list), [
                'name' => 'No Payout CLIs',
                'clis' => 'Viber',
            ])
            ->assertRedirect();
        $this->assertSame(['Viber'], $list->fresh()->clis);

        $this->actingAs($admin)
            ->delete(route('admin.cli-lists.destroy', $list))
            ->assertRedirect();
        $this->assertSame(0, CliList::count());
    }

    public function test_non_admin_cannot_manage_lists(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->get(route('admin.cli-lists.index'))
            ->assertForbidden();
    }

    public function test_blocked_cli_delivers_with_zero_payout(): void
    {
        $list = CliList::create(['name' => 'Blocked', 'clis' => ['Viber']]);
        $range = NumberRange::factory()->create([
            'prefix' => '92311',
            'daily_limit' => 100,
            'cli_list_id' => $list->id,
        ]);
        $agent = User::factory()->agent()->create();
        Number::factory()->for($range)->create([
            'msisdn' => '923110000001',
            'status' => 'assigned',
            'assigned_agent_id' => $agent->id,
            'agent_payout' => '0.0500',
        ]);

        // Blocked CLI, case-insensitive: delivered but unpaid.
        (new SmsIngestService('923110000001', 'code 1234'))->ingest(1, 'VIBER');
        $blocked = SmsMessage::where('cli', 'VIBER')->firstOrFail();
        $this->assertSame('delivered', $blocked->status);
        $this->assertSame('cli_blocked', $blocked->reject_reason);
        $this->assertEqualsWithDelta(0.0, (float) $blocked->agent_payout, 0.00001);

        // Any other CLI earns the number's payout.
        (new SmsIngestService('923110000001', 'code 5678'))->ingest(1, 'Google');
        $paid = SmsMessage::where('cli', 'Google')->firstOrFail();
        $this->assertNull($paid->reject_reason);
        $this->assertEqualsWithDelta(0.05, (float) $paid->agent_payout, 0.00001);
    }
}
