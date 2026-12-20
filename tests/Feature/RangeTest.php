<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_ranges(): void
    {
        $admin = User::factory()->admin()->create();
        $range = NumberRange::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.ranges.index'))
            ->assertSuccessful()
            ->assertSee($range->prefix);
    }

    public function test_non_admin_cannot_reach_ranges(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->get(route('admin.ranges.index'))
            ->assertForbidden();
    }

    public function test_all_nine_rates_persist(): void
    {
        $admin = User::factory()->admin()->create();
        $data = [
            'name' => 'Test Range',
            'country_code' => 'PK',
            'country_name' => 'Pakistan',
            'operator' => 'Jazz',
            'prefix' => '300',
            'currency' => 'USD',
            'billing_cycle' => 'weekly',
            'provider_rate' => '0.0500',
            'rate_1_1' => '0.1000',
            'rate_7_1' => '0.1200',
            'rate_7_7' => '0.1300',
            'rate_15_15' => '0.1400',
            'rate_15_30' => '0.1500',
            'rate_30_15' => '0.1600',
            'rate_30_30' => '0.1700',
            'rate_30_45' => '0.1800',
            'rate_30_60' => '0.1900',
            'daily_limit' => '50',
            'weekly_limit' => '100',
            'test_number_count' => '3',
            'memo' => 'Test range',
            'active' => true,
        ];

        $this->actingAs($admin)
            ->post(route('admin.ranges.store'), $data)
            ->assertRedirect(route('admin.ranges.index'));

        $range = NumberRange::first();
        $this->assertSame('0.1000', $range->rate_1_1);
        $this->assertSame('0.1200', $range->rate_7_1);
        $this->assertSame('0.1300', $range->rate_7_7);
        $this->assertSame('0.1400', $range->rate_15_15);
        $this->assertSame('0.1500', $range->rate_15_30);
        $this->assertSame('0.1600', $range->rate_30_15);
        $this->assertSame('0.1700', $range->rate_30_30);
        $this->assertSame('0.1800', $range->rate_30_45);
        $this->assertSame('0.1900', $range->rate_30_60);
    }

    public function test_store_can_generate_numbers(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.ranges.store'), [
                'name' => 'Gen Range', 'country_code' => 'AF', 'country_name' => 'Afghanistan',
                'operator' => 'AWCC', 'prefix' => '9370130', 'currency' => 'USD',
                'billing_cycle' => 'weekly', 'provider_rate' => '0.05',
                'rate_1_1' => '0.1', 'rate_7_1' => '0.1', 'rate_7_7' => '0.1',
                'rate_15_15' => '0.1', 'rate_15_30' => '0.1', 'rate_30_15' => '0.1',
                'rate_30_30' => '0.1', 'rate_30_45' => '0.1', 'rate_30_60' => '0.1',
                'daily_limit' => '0', 'weekly_limit' => '0', 'test_number_count' => '2',
                'memo' => '', 'active' => '1',
                'gen_count' => '20', 'gen_digits' => '4',
            ])
            ->assertRedirect(route('admin.ranges.index'));

        $range = NumberRange::where('prefix', '9370130')->firstOrFail();
        $this->assertSame(20, Number::acrossAllAccounts()->where('range_id', $range->id)->count());
        $this->assertTrue(Number::acrossAllAccounts()->where('msisdn', '93701300000')->exists());
    }

    public function test_delete_is_blocked_when_numbers_exist(): void
    {
        $admin = User::factory()->admin()->create();
        $range = NumberRange::factory()->create();
        Number::factory()->for($range)->create();

        $this->actingAs($admin)
            ->delete(route('admin.ranges.destroy', $range))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertModelExists($range);
    }

    public function test_delete_succeeds_when_no_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        $range = NumberRange::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.ranges.destroy', $range))
            ->assertRedirect(route('admin.ranges.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($range);
    }

    public function test_edit_persists_rate_changes(): void
    {
        $admin = User::factory()->admin()->create();
        $range = NumberRange::factory()->create([
            'rate_1_1' => '0.1000',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.ranges.update', $range), [
                'name' => $range->name,
                'country_code' => $range->country_code,
                'country_name' => $range->country_name,
                'operator' => $range->operator,
                'prefix' => $range->prefix,
                'currency' => $range->currency,
                'billing_cycle' => $range->billing_cycle,
                'provider_rate' => $range->provider_rate,
                'rate_1_1' => '0.2000',
                'rate_7_1' => $range->rate_7_1,
                'rate_7_7' => $range->rate_7_7,
                'rate_15_15' => $range->rate_15_15,
                'rate_15_30' => $range->rate_15_30,
                'rate_30_15' => $range->rate_30_15,
                'rate_30_30' => $range->rate_30_30,
                'rate_30_45' => $range->rate_30_45,
                'rate_30_60' => $range->rate_30_60,
                'daily_limit' => $range->daily_limit,
                'weekly_limit' => $range->weekly_limit,
                'test_number_count' => $range->test_number_count,
                'active' => $range->active,
            ])
            ->assertRedirect();

        $range->refresh();
        $this->assertSame('0.2000', $range->rate_1_1);
    }
}
