<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userId = User::factory()->agent()->create()->id;
    }

    public function test_double_run_creates_no_duplicate(): void
    {
        $first = Ledger::record($this->userId, 10000, 'credit_note', 'credit_note', 1);
        $second = Ledger::record($this->userId, 10000, 'credit_note', 'credit_note', 1);

        $this->assertTrue($first);
        $this->assertFalse($second, 'second run must be a no-op');
        $this->assertSame(1, DB::table('ledger_entries')->where('user_id', $this->userId)->count());
    }

    public function test_ledger_equals_sum_amount_cents(): void
    {
        Ledger::record($this->userId, 1000, 'credit_note', 'credit_note', 1);
        Ledger::record($this->userId, 2000, 'credit_note', 'credit_note', 2);
        Ledger::record($this->userId, -500, 'payout', 'payment_request', 1);

        $balance = Ledger::balance($this->userId);
        $sum = (int) DB::table('ledger_entries')->where('user_id', $this->userId)->sum('amount_cents');

        $this->assertSame($sum, $balance);
        $this->assertSame(2500, $balance);
    }
}
