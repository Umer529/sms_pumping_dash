<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Services\SmsIngestService;
use App\Support\SmsPartitionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestTest extends TestCase
{
    use RefreshDatabase;

    private NumberRange $range;
    private int $connId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->range = NumberRange::factory()->create([
            'prefix' => '300',
            'daily_limit' => 100,
        ]);

        Number::factory()->for($this->range)->create(['msisdn' => '300123450001']);
        Number::factory()->for($this->range)->create(['msisdn' => '300123450002']);
    }

    public function test_normalise_removes_non_digits(): void
    {
        $service = new SmsIngestService('300-1234-50001', 'Test');
        $service->ingest($this->connId);

        $this->assertDatabaseHas('sms_messages', ['msisdn' => '300123450001']);
    }

    public function test_longest_prefix_match(): void
    {
        $range2 = NumberRange::factory()->create(['prefix' => '30012']);
        Number::factory()->for($range2)->create(['msisdn' => '300123450001']);

        $service = new SmsIngestService('300123450001', 'Test');
        $service->ingest($this->connId);

        $msg = SmsMessage::first();
        $this->assertSame($range2->id, $msg->sms_messages.range_id ?? null);
    }

    public function test_cap_check_blocks_over_limit(): void
    {
        $this->range->update(['daily_limit' => 1]);
        Number::factory(2)->for($this->range)->create([
            'status' => 'in_use',
            'last_sms_at' => now(),
        ]);

        $service = new SmsIngestService('300123450001', 'Test');
        $service->ingest($this->connId);

        $this->assertDatabaseMissing('sms_messages', ['msisdn' => '300123450001']);
    }

    public function test_no_range_match_skips_insert(): void
    {
        $service = new SmsIngestService('999999999999', 'Test');
        $service->ingest($this->connId);

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_message_truncated_to_160_chars(): void
    {
        $long = str_repeat('a', 200);
        $service = new SmsIngestService('300123450001', $long);
        $service->ingest($this->connId);

        $msg = SmsMessage::first();
        $this->assertSame(160, strlen($msg->message));
    }

    public function test_number_last_sms_at_updated(): void
    {
        $number = Number::where('msisdn', '300123450001')->first();
        $before = $number->last_sms_at;

        $service = new SmsIngestService('300123450001', 'Test');
        $service->ingest($this->connId);

        $number->refresh();
        $this->assertNotEquals($before, $number->last_sms_at);
        $this->assertTrue($number->last_sms_at->greaterThan($before ?? now()));
    }

    public function test_insert_at_month_boundary_with_partitions_3_days_ahead(): void
    {
        $endOfMonth = now()->endOfMonth();
        $this->travelTo($endOfMonth->subHours(1));

        $manager = new SmsPartitionManager();
        $manager->ensureAhead(3);

        $service = new SmsIngestService('300123450001', 'Test');
        $service->ingest($this->connId);

        $this->assertDatabaseHas('sms_messages', ['msisdn' => '300123450001']);
    }
}
