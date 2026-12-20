<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\PaymentRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AgentSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;
    private NumberRange $range;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager($admin)->create();
        $this->agent = User::factory()->agent($manager)->create();

        $this->range = NumberRange::factory()->create([
            'active' => true, 'daily_limit' => 10000, 'max_per_agent' => 0,
        ]);

        $this->freeNumbers(200);
    }

    private function freeNumbers(int $count): void
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'msisdn' => '99' . str_pad((string) $i, 10, '0', STR_PAD_LEFT),
                'range_id' => $this->range->id,
                'status' => 'free',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('numbers')->insert($rows);
    }

    // ---- Request Numbers -------------------------------------------------

    public function test_the_page_offers_the_configured_batch_sizes(): void
    {
        Setting::put('request_batch_sizes', '5,25,250');

        $this->actingAs($this->agent)
            ->get(route('request-numbers.index'))
            ->assertOk()
            ->assertSee('<option value="5"', false)
            ->assertSee('<option value="25"', false)
            ->assertSee('<option value="250"', false)
            ->assertDontSee('<option value="100"', false);
    }

    public function test_an_agent_allocates_a_batch_to_itself(): void
    {
        Setting::put('request_batch_sizes', '10,20');

        $this->actingAs($this->agent)
            ->post(route('request-numbers.store'), ['range_id' => $this->range->id, 'count' => 20])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(20, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)->count());
    }

    public function test_a_batch_size_that_is_not_offered_is_rejected(): void
    {
        Setting::put('request_batch_sizes', '10,20');

        $this->actingAs($this->agent)
            ->post(route('request-numbers.store'), ['range_id' => $this->range->id, 'count' => 17])
            ->assertSessionHasErrors('count');

        $this->assertSame(0, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)->count());
    }

    public function test_the_global_per_range_ceiling_caps_a_self_request(): void
    {
        Setting::put('request_batch_sizes', '100');
        Setting::put('max_per_agent_per_range', '30');

        $this->actingAs($this->agent)
            ->post(route('request-numbers.store'), ['range_id' => $this->range->id, 'count' => 100])
            ->assertRedirect();

        $this->assertSame(30, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)->count());
    }

    public function test_the_ranges_own_ceiling_overrides_the_global_one(): void
    {
        Setting::put('request_batch_sizes', '100');
        Setting::put('max_per_agent_per_range', '30');
        $this->range->update(['max_per_agent' => 7]);

        $this->actingAs($this->agent)
            ->post(route('request-numbers.store'), ['range_id' => $this->range->id, 'count' => 100])
            ->assertRedirect();

        $this->assertSame(7, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)->count());
    }

    public function test_an_agent_at_its_ceiling_is_told_so(): void
    {
        Setting::put('request_batch_sizes', '10');
        Setting::put('max_per_agent_per_range', '10');

        $this->actingAs($this->agent)
            ->post(route('request-numbers.store'), ['range_id' => $this->range->id, 'count' => 10]);

        $this->actingAs($this->agent)
            ->post(route('request-numbers.store'), ['range_id' => $this->range->id, 'count' => 10])
            ->assertSessionHasErrors();

        $this->assertSame(10, Number::acrossAllAccounts()
            ->where('assigned_agent_id', $this->agent->id)->count());
    }

    public function test_only_agents_reach_the_request_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('request-numbers.index'))
            ->assertForbidden();
    }

    /** Balances are not fillable: they move through the ledger only. */
    private function giveBalance(int $cents): void
    {
        User::whereKey($this->agent->id)->update(['balance_cents' => $cents]);
        $this->agent->refresh();
    }

    // ---- Request Payout --------------------------------------------------

    public function test_an_agent_requests_a_payout_within_its_balance(): void
    {
        Setting::put('min_payout', '15');
        $this->giveBalance(5000);

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), [
                'amount' => 40, 'mode' => 'bank', 'details' => 'IBAN PK00 1234',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $request = PaymentRequest::where('user_id', $this->agent->id)->firstOrFail();
        $this->assertSame('40.00', $request->amount);
        $this->assertSame('pending', $request->status);
    }

    public function test_a_request_below_the_minimum_is_rejected(): void
    {
        Setting::put('min_payout', '15');
        $this->giveBalance(5000);

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), ['amount' => 5, 'mode' => 'bank', 'details' => 'x'])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, PaymentRequest::count());
    }

    public function test_a_request_above_the_balance_is_rejected(): void
    {
        Setting::put('min_payout', '15');
        $this->giveBalance(2000);

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), ['amount' => 50, 'mode' => 'bank', 'details' => 'x'])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, PaymentRequest::count());
    }

    /** A second open request would spend the same balance twice. */
    public function test_only_one_open_request_at_a_time(): void
    {
        Setting::put('min_payout', '15');
        $this->giveBalance(10000);

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), ['amount' => 20, 'mode' => 'bank', 'details' => 'x'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), ['amount' => 20, 'mode' => 'bank', 'details' => 'x'])
            ->assertSessionHasErrors();

        $this->assertSame(1, PaymentRequest::count());
    }

    public function test_an_agent_withdraws_only_its_own_pending_request(): void
    {
        Setting::put('min_payout', '15');
        $this->giveBalance(10000);

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), ['amount' => 20, 'mode' => 'bank', 'details' => 'x']);

        $request = PaymentRequest::firstOrFail();

        $other = User::factory()->agent()->create();
        $this->actingAs($other)->delete(route('payouts.destroy', $request))->assertForbidden();
        $this->assertSame(1, PaymentRequest::count());

        $this->actingAs($this->agent)->delete(route('payouts.destroy', $request))->assertRedirect();
        $this->assertSame(0, PaymentRequest::count());
    }

    public function test_the_admin_sees_the_agents_request_on_the_billing_page(): void
    {
        Setting::put('min_payout', '15');
        $this->giveBalance(10000);

        $this->actingAs($this->agent)
            ->post(route('payouts.store'), ['amount' => 20, 'mode' => 'bank', 'details' => 'IBAN PK00 1234']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.payment-requests.index'))
            ->assertOk()
            ->assertSee($this->agent->username)
            ->assertSee('Pending');
    }
}
