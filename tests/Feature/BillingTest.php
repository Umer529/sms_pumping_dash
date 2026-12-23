<?php

namespace Tests\Feature;

use App\Models\CreditNote;
use App\Models\LedgerEntry;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\PaymentRequest;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\CreditNoteGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private NumberRange $range;

    private Number $number;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->agent = User::factory()->agent()->create(['username' => 'billed_agent']);
        $this->range = NumberRange::factory()->create(['default_term' => '7/7']);
        $this->number = Number::factory()->for($this->range)->create([
            'status' => 'assigned',
            'assigned_agent_id' => $this->agent->id,
            'payment_term' => '7/1',
        ]);
    }

    /** Delivered SMS on a given day, each paying the agent $0.10. */
    private function traffic(int $daysAgo, int $count, float $payout = 0.10): void
    {
        for ($i = 0; $i < $count; $i++) {
            SmsMessage::create([
                'msisdn' => $this->number->msisdn,
                'cli' => 'TikTok',
                'message' => 'code',
                'source' => 'smpp',
                'status' => 'delivered',
                'range_id' => $this->range->id,
                'number_id' => $this->number->id,
                'agent_id' => $this->agent->id,
                'provider_rate' => 0.15,
                'agent_payout' => $payout,
                'admin_payout' => 0.05,
                'currency' => 'USD',
                'received_at' => now()->subDays($daysAgo)->setTime(10, 0),
            ]);
        }
    }

    public function test_generation_bills_a_closed_cycle_and_credits_the_balance(): void
    {
        $this->traffic(10, 5);

        $result = app(CreditNoteGenerator::class)->generate();
        $this->assertSame(1, $result['notes']);

        $note = CreditNote::firstOrFail();
        $this->assertSame($this->agent->id, $note->user_id);
        $this->assertSame('7/1', $note->payment_term);
        $this->assertSame(5, $note->sms_count);
        $this->assertSame('0.50', $note->amount);
        $this->assertSame('pending', $note->status);
        // 7-day cycle starting at the traffic day, due one day after it ends.
        $this->assertSame(
            $note->period_end->copy()->addDay()->toDateString(),
            $note->due_date->toDateString()
        );

        // The credit reached both the ledger and the balance.
        $this->assertSame(50, $this->agent->fresh()->balance_cents);
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $this->agent->id,
            'type' => 'credit_note',
            'amount_cents' => 50,
        ]);
    }

    public function test_a_client_share_comes_out_of_the_agent_payout_and_is_billed_to_the_client(): void
    {
        $client = User::factory()->client($this->agent)->create();
        $this->range->update(['prefix' => '92399', 'daily_limit' => 100]);
        $this->number->forceFill(['msisdn' => '923990000001', 'agent_payout' => 0.10, 'assigned_client_id' => $client->id,
            'client_payout' => 0.04, 'client_term' => '7/1'])->save();

        (new \App\Services\SmsIngestService('923990000001', 'code 1'))->ingest(1, 'Google');
        $sms = SmsMessage::firstOrFail();
        $this->assertEqualsWithDelta(0.06, (float) $sms->agent_payout, 0.00001);
        $this->assertEqualsWithDelta(0.04, (float) $sms->client_payout, 0.00001);

        // A client rate above the agent's is capped: the platform never pays more than the agent rate.
        $this->number->forceFill(['client_payout' => 0.50])->save();
        (new \App\Services\SmsIngestService('923990000001', 'code 2'))->ingest(1, 'Google');
        $capped = SmsMessage::orderByDesc('id')->firstOrFail();
        $this->assertEqualsWithDelta(0.0, (float) $capped->agent_payout, 0.00001);
        $this->assertEqualsWithDelta(0.10, (float) $capped->client_payout, 0.00001);

        // Ten days on, the cycle has closed and each side gets its own note.
        SmsMessage::query()->update(['received_at' => now()->subDays(10)->setTime(10, 0)]);
        app(CreditNoteGenerator::class)->generate();
        $this->assertSame('0.14', CreditNote::where('user_id', $client->id)->where('role', 'client')->firstOrFail()->amount);
        $this->assertSame('0.06', CreditNote::where('user_id', $this->agent->id)->firstOrFail()->amount);
        $this->assertSame(14, $client->fresh()->balance_cents);
    }

    public function test_generation_is_idempotent(): void
    {
        $this->traffic(10, 5);

        app(CreditNoteGenerator::class)->generate();
        $second = app(CreditNoteGenerator::class)->generate();

        $this->assertSame(0, $second['notes']);
        $this->assertSame(1, CreditNote::count());
        $this->assertSame(50, $this->agent->fresh()->balance_cents);
    }

    public function test_the_open_cycle_is_not_billed(): void
    {
        // Today's traffic sits in a window that has not elapsed yet.
        $this->traffic(0, 5);

        $this->assertSame(0, app(CreditNoteGenerator::class)->generate()['notes']);
        $this->assertSame(0, CreditNote::count());
    }

    public function test_only_delivered_traffic_is_billed(): void
    {
        $this->traffic(10, 2);
        SmsMessage::create([
            'msisdn' => $this->number->msisdn,
            'cli' => 'TikTok',
            'message' => 'code',
            'source' => 'smpp',
            'status' => 'rejected',
            'reject_reason' => 'daily_cap',
            'range_id' => $this->range->id,
            'number_id' => $this->number->id,
            'agent_id' => $this->agent->id,
            'agent_payout' => 0.10,
            'currency' => 'USD',
            'received_at' => now()->subDays(10)->setTime(11, 0),
        ]);

        app(CreditNoteGenerator::class)->generate();

        $this->assertSame(2, CreditNote::firstOrFail()->sms_count);
    }

    public function test_separate_cycles_produce_separate_notes(): void
    {
        $this->traffic(20, 3);
        $this->traffic(10, 4);

        app(CreditNoteGenerator::class)->generate();

        $this->assertGreaterThanOrEqual(2, CreditNote::count());
        $this->assertSame(7, (int) CreditNote::sum('sms_count'));
        $this->assertSame(70, $this->agent->fresh()->balance_cents);
    }

    public function test_completing_a_note_settles_the_balance(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();
        $note = CreditNote::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.credit-notes.complete', $note))
            ->assertRedirect();

        $note->refresh();
        $this->assertSame('paid', $note->status);
        $this->assertNotNull($note->completed_at);
        $this->assertSame($this->admin->id, $note->completed_by);
        // Credited on generation, debited on payout: back to zero.
        $this->assertSame(0, $this->agent->fresh()->balance_cents);
        $this->assertSame(-50, (int) LedgerEntry::where('type', 'payout')->sum('amount_cents'));
    }

    public function test_completing_twice_does_not_double_settle(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();
        $note = CreditNote::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.credit-notes.complete', $note));
        $this->actingAs($this->admin)->post(route('admin.credit-notes.complete', $note));

        $this->assertSame(0, $this->agent->fresh()->balance_cents);
        $this->assertSame(1, LedgerEntry::where('type', 'payout')->count());
    }

    public function test_deleting_an_unpaid_note_reverses_its_credit(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();
        $note = CreditNote::firstOrFail();

        $this->actingAs($this->admin)
            ->delete(route('admin.credit-notes.destroy', $note))
            ->assertRedirect();

        $this->assertSame(0, CreditNote::count());
        $this->assertSame(0, $this->agent->fresh()->balance_cents);
    }

    public function test_a_paid_note_cannot_be_deleted(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();
        $note = CreditNote::firstOrFail();
        $note->update(['status' => 'paid']);

        $this->actingAs($this->admin)
            ->delete(route('admin.credit-notes.destroy', $note))
            ->assertSessionHasErrors('note');
        $this->assertSame(1, CreditNote::count());
    }

    public function test_credit_notes_page_lists_and_filters(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();

        $this->actingAs($this->admin)
            ->get(route('admin.credit-notes.index'))
            ->assertOk()
            ->assertSee('billed_agent')
            ->assertSee('CN-')
            ->assertSee('Pending');

        $this->actingAs($this->admin)
            ->get(route('admin.credit-notes.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('No credit notes in this period.');
    }

    public function test_generate_button_reports_when_nothing_is_due(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.credit-notes.generate'))
            ->assertRedirect()
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'No new credit notes'));
    }

    public function test_payment_request_approve_then_pay_settles_notes(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();

        $req = PaymentRequest::create([
            'user_id' => $this->agent->id,
            'amount' => 0.50,
            'currency' => 'USD',
            'mode' => 'Bank Transfer',
            'details' => 'IBAN ****1234',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.payment-requests.approve', $req))
            ->assertRedirect();
        $this->assertSame('approved', $req->fresh()->status);
        $this->assertSame('requested', CreditNote::firstOrFail()->status);

        $this->actingAs($this->admin)
            ->post(route('admin.payment-requests.pay', $req), ['paid_amount' => '0.50'])
            ->assertRedirect();

        $req->refresh();
        $this->assertSame('paid', $req->status);
        $this->assertSame('0.50', $req->paid_amount);
        $this->assertNotNull($req->paid_at);
        $this->assertSame('paid', CreditNote::firstOrFail()->status);
        $this->assertSame(0, $this->agent->fresh()->balance_cents);
    }

    public function test_partial_payment_settles_only_what_it_covers(): void
    {
        $this->traffic(20, 3);
        $this->traffic(10, 4);
        app(CreditNoteGenerator::class)->generate();
        $this->assertSame(70, $this->agent->fresh()->balance_cents);

        $req = PaymentRequest::create([
            'user_id' => $this->agent->id,
            'amount' => 0.70,
            'currency' => 'USD',
            'mode' => 'Bank Transfer',
            'status' => 'pending',
        ]);

        // Pays the older $0.30 note only; the $0.40 one stays open.
        $this->actingAs($this->admin)
            ->post(route('admin.payment-requests.pay', $req), ['paid_amount' => '0.30'])
            ->assertRedirect();

        $this->assertSame(1, CreditNote::where('status', 'paid')->count());
        $this->assertSame(1, CreditNote::whereIn('status', ['pending', 'requested'])->count());
        $this->assertSame(40, $this->agent->fresh()->balance_cents);
    }

    public function test_rejecting_releases_the_held_notes(): void
    {
        $this->traffic(10, 5);
        app(CreditNoteGenerator::class)->generate();

        $req = PaymentRequest::create([
            'user_id' => $this->agent->id,
            'amount' => 0.50,
            'currency' => 'USD',
            'mode' => 'Bank Transfer',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->post(route('admin.payment-requests.approve', $req));
        $this->actingAs($this->admin)
            ->post(route('admin.payment-requests.reject', $req), ['remarks' => 'Wrong IBAN'])
            ->assertRedirect();

        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertSame('Wrong IBAN', $req->fresh()->remarks);
        $this->assertSame('pending', CreditNote::firstOrFail()->status);
        // A rejection moves no money.
        $this->assertSame(50, $this->agent->fresh()->balance_cents);
    }

    public function test_a_paid_request_cannot_be_paid_again(): void
    {
        $req = PaymentRequest::create([
            'user_id' => $this->agent->id,
            'amount' => 1.00,
            'currency' => 'USD',
            'mode' => 'Bank Transfer',
            'status' => 'paid',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.payment-requests.pay', $req), ['paid_amount' => '1.00'])
            ->assertStatus(422);
    }

    public function test_payment_requests_page_lists_and_filters(): void
    {
        PaymentRequest::create([
            'user_id' => $this->agent->id,
            'amount' => 12.34,
            'currency' => 'USD',
            'mode' => 'Bank Transfer',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.payment-requests.index'))
            ->assertOk()
            ->assertSee('billed_agent')
            ->assertSee('12.34')
            ->assertSee('Bank Transfer');

        $this->actingAs($this->admin)
            ->get(route('admin.payment-requests.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('No payment requests in this period.');
    }

    public function test_non_admin_cannot_reach_billing(): void
    {
        foreach (['admin.credit-notes.index', 'admin.payment-requests.index'] as $routeName) {
            $this->actingAs($this->agent)->get(route($routeName))->assertForbidden();
        }

        $this->actingAs($this->agent)
            ->post(route('admin.credit-notes.generate'))
            ->assertForbidden();
    }
}
