<?php

namespace Tests\Feature;

use App\Models\BulkAdd;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BulkAddTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private User $client;

    private User $otherAgent;

    private NumberRange $uk;

    private NumberRange $pk;

    protected function setUp(): void
    {
        parent::setUp();

        $manager = User::factory()->manager()->create();
        $this->agent = User::factory()->agent($manager)->create();
        $this->client = User::factory()->client($this->agent)->create(['username' => 'client_bulk']);
        $this->otherAgent = User::factory()->agent($manager)->create();

        $this->uk = NumberRange::factory()->create(['name' => 'UK Bulk', 'country_code' => 'GB', 'country_name' => 'United Kingdom', 'prefix' => '4474']);
        $this->pk = NumberRange::factory()->create(['name' => 'PK Bulk', 'country_code' => 'PK', 'country_name' => 'Pakistan', 'prefix' => '9230']);

        $this->numbers($this->uk, '447400000', 5, $this->agent);
        $this->numbers($this->pk, '923000000', 3, $this->agent);
        $this->numbers($this->uk, '447499999', 4, $this->otherAgent);
    }

    private function numbers(NumberRange $range, string $stem, int $n, User $agent): void
    {
        for ($i = 0; $i < $n; $i++) {
            Number::factory()->for($range)->create([
                'msisdn' => $stem . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'status' => 'assigned',
                'assigned_agent_id' => $agent->id,
            ]);
        }
    }

    private function add(array $input): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->agent)->post(route('bulk-add.store'), $input + [
            'client_id' => $this->client->id, 'mode' => 'ranges', 'count' => 2,
            'client_rate' => '0.01', 'payment_term' => '7/1',
        ]);
    }

    private function clientCount(): int
    {
        return DB::table('numbers')->where('assigned_client_id', $this->client->id)->count();
    }

    public function test_gives_count_per_range_from_the_agents_own_numbers(): void
    {
        $this->add(['range_ids' => [$this->uk->id, $this->pk->id]])->assertSessionHasNoErrors();

        $this->assertSame(4, $this->clientCount());
        $this->assertSame(0, DB::table('numbers')->where('assigned_agent_id', $this->otherAgent->id)
            ->whereNotNull('assigned_client_id')->count());
        $this->assertSame(2, DB::table('numbers')->where('assigned_client_id', $this->client->id)
            ->where('client_payout', 0.01)->where('client_term', '7/1')->where('range_id', $this->uk->id)->count());

        $bulk = BulkAdd::sole();
        $this->assertSame([4, 4], [$bulk->requested, $bulk->given]);
        $this->assertSame('PK Bulk, UK Bulk', $bulk->range_names);
    }

    public function test_numbers_already_with_a_client_are_not_given_twice(): void
    {
        $this->add(['range_ids' => [$this->pk->id], 'count' => 2]);
        $this->add(['range_ids' => [$this->pk->id], 'count' => 2]);

        $this->assertSame(3, $this->clientCount());
        $last = BulkAdd::orderByDesc('id')->first();
        $this->assertSame([2, 1], [$last->requested, $last->given]);
    }

    public function test_prefix_mode_only_takes_matching_numbers(): void
    {
        $this->add(['mode' => 'prefix', 'prefix' => '9230', 'count' => 10])->assertSessionHasNoErrors();

        $this->assertSame(3, $this->clientCount());
        $this->assertSame(0, DB::table('numbers')->where('assigned_client_id', $this->client->id)->where('range_id', $this->uk->id)->count());
    }

    public function test_cannot_target_another_agents_client_or_range(): void
    {
        $foreign = User::factory()->client($this->otherAgent)->create();

        $this->add(['client_id' => $foreign->id, 'range_ids' => [$this->uk->id]])->assertSessionHasErrors('client_id');

        // A range where the agent holds nothing gives nothing.
        $empty = NumberRange::factory()->create(['prefix' => '1555']);
        $this->add(['range_ids' => [$empty->id]])->assertSessionHasErrors('range_ids');
        $this->assertSame(0, $this->clientCount());
    }

    public function test_download_formats_and_ownership(): void
    {
        $this->add(['range_ids' => [$this->pk->id], 'count' => 1]);
        $bulk = BulkAdd::sole();

        $this->actingAs($this->agent)->get(route('bulk-add.download', $bulk))->assertOk()->assertSeeText('923000000000');
        $this->actingAs($this->agent)->get(route('bulk-add.download', [$bulk, 'format' => 'cc_country']))
            ->assertOk()->assertSeeText('PK:923000000000:Pakistan');

        $this->actingAs($this->otherAgent)->get(route('bulk-add.download', $bulk))->assertNotFound();
    }

    public function test_page_is_agent_only_and_lists_spare_ranges(): void
    {
        $this->actingAs($this->agent)->get(route('bulk-add.index'))
            ->assertOk()->assertSee('UK Bulk')->assertSee('client_bulk');
        $this->actingAs($this->client)->get(route('bulk-add.index'))->assertForbidden();
        $this->actingAs(User::factory()->manager()->create())->get(route('bulk-add.index'))->assertForbidden();
    }
}
