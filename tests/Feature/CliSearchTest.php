<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CliSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private NumberRange $mine;

    private NumberRange $theirs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = User::factory()->agent()->create();
        $this->mine = NumberRange::factory()->create(['name' => 'Mali_ZNX']);
        $this->theirs = NumberRange::factory()->create(['name' => 'Senegal_TF43']);
    }

    private function sms(NumberRange $range, string $cli, string $message = 'code 1234', ?string $at = null): void
    {
        $number = Number::factory()->for($range)->create();

        SmsMessage::create([
            'msisdn' => $number->msisdn,
            'cli' => $cli,
            'message' => $message,
            'source' => 'smpp',
            'status' => 'delivered',
            'range_id' => $range->id,
            'number_id' => $number->id,
            'provider_rate' => 0.01,
            'manager_payout' => 0,
            'agent_payout' => 0,
            'admin_payout' => 0,
            'received_at' => $at ? now()->parse($at) : now(),
        ]);
    }

    public function test_the_empty_page_asks_for_a_sender(): void
    {
        $this->actingAs($this->agent)
            ->get(route('cli-search.index'))
            ->assertOk()
            ->assertSee('Type a sender above to see where it is running.');
    }

    public function test_it_lists_the_ranges_a_sender_ran_on(): void
    {
        $this->sms($this->mine, 'Facebook');
        $this->sms($this->theirs, 'Facebook');

        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'Facebook']))
            ->assertOk()
            ->assertSee('Mali_ZNX')
            ->assertSee('Senegal_TF43');
    }

    public function test_it_reaches_ranges_the_viewer_does_not_hold(): void
    {
        // The point of the page: a sender live on somebody else's range still shows.
        $this->sms($this->theirs, 'TikTok');

        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'TikTok']))
            ->assertOk()
            ->assertSee('Senegal_TF43');
    }

    public function test_the_sender_must_match_in_full(): void
    {
        $this->sms($this->mine, 'Facebook');

        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'Face']))
            ->assertOk()
            ->assertSee('No data available in table.')
            ->assertDontSee('Mali_ZNX');
    }

    public function test_capital_letters_do_not_matter(): void
    {
        $this->sms($this->mine, 'Facebook');

        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'FACEBOOK']))
            ->assertOk()
            ->assertSee('Mali_ZNX');
    }

    public function test_it_ignores_traffic_older_than_a_day(): void
    {
        $this->sms($this->mine, 'Facebook', 'code 1234', '-30 hours');

        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'Facebook']))
            ->assertOk()
            ->assertSee('No data available in table.');
    }

    public function test_the_message_filter_narrows_the_ranges(): void
    {
        $this->sms($this->mine, 'Facebook', 'your login code is 55');
        $this->sms($this->theirs, 'Facebook', 'welcome aboard');

        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'Facebook', 'message' => 'login code']))
            ->assertOk()
            ->assertSee('Mali_ZNX')
            ->assertDontSee('Senegal_TF43');
    }

    public function test_one_row_per_range_with_a_hit_count(): void
    {
        $this->sms($this->mine, 'Facebook');
        $this->sms($this->mine, 'Facebook');
        $this->sms($this->mine, 'Facebook');

        $html = $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => 'Facebook']))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Mali_ZNX'));
        $this->assertStringContainsString('>3<', $html);
    }

    public function test_clients_reach_the_page_but_test_accounts_do_not(): void
    {
        $this->actingAs(User::factory()->client($this->agent)->create())
            ->get(route('cli-search.index'))
            ->assertOk();
        $this->actingAs(User::factory()->test()->create())
            ->get(route('cli-search.index'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('cli-search.index'))->assertRedirect(route('login'));
    }

    public function test_an_overlong_sender_is_rejected(): void
    {
        $this->actingAs($this->agent)
            ->get(route('cli-search.index', ['cli' => str_repeat('a', 65)]))
            ->assertSessionHasErrors('cli');
    }
}
