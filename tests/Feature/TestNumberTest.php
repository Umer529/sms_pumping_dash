<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Models\User;
use App\Services\PoolImporter;
use App\Services\TestNumberPicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TestNumberTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private NumberRange $range;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->range = NumberRange::factory()->create(['test_number_count' => 3, 'prefix' => '9270']);
    }

    private function countBy(string $status): int
    {
        return Number::acrossAllAccounts()->where('range_id', $this->range->id)->where('status', $status)->count();
    }

    /** The range's test count is a target, so importing twice must not double it. */
    public function test_a_second_import_does_not_add_more_test_numbers(): void
    {
        (new PoolImporter($this->range->fresh()))->import("92700000001\n92700000002\n92700000003\n92700000004\n92700000005");
        $this->assertSame(3, $this->countBy('test'));

        (new PoolImporter($this->range->fresh()))->import("92700000006\n92700000007\n92700000008\n92700000009");
        $this->assertSame(3, $this->countBy('test'), 'the target is a total, not a per-import quota');
    }

    public function test_an_import_stamps_the_agent_payout(): void
    {
        (new PoolImporter($this->range))->import('92700000001', 0.0125);

        $this->assertSame('0.0125', Number::acrossAllAccounts()
            ->where('msisdn', '92700000001')->firstOrFail()->agent_payout);
    }

    public function test_top_up_promotes_only_free_numbers(): void
    {
        (new PoolImporter($this->range->fresh()))->import("92700000001\n92700000002\n92700000003\n92700000004\n92700000005");

        // Allocate one of the free ones away; it must not become a test number.
        $free = Number::acrossAllAccounts()->where('range_id', $this->range->id)->where('status', 'free')->first();
        $free->forceFill(['status' => 'assigned'])->save();

        $this->range->update(['test_number_count' => 4]);
        (new TestNumberPicker())->topUp($this->range->fresh());

        $this->assertSame(4, $this->countBy('test'));
        $this->assertSame('assigned', $free->fresh()->status);
    }

    public function test_top_up_demotes_the_surplus_when_the_target_drops(): void
    {
        (new PoolImporter($this->range->fresh()))->import("92700000001\n92700000002\n92700000003\n92700000004\n92700000005");
        $this->assertSame(3, $this->countBy('test'));

        $this->range->update(['test_number_count' => 1]);
        (new TestNumberPicker())->topUp($this->range->fresh());

        $this->assertSame(1, $this->countBy('test'));
        $this->assertSame(4, $this->countBy('free'));
    }

    public function test_re_pick_swaps_the_set_but_keeps_the_count(): void
    {
        (new PoolImporter($this->range->fresh()))->import("92700000001\n92700000002\n92700000003\n92700000004\n92700000005");
        $before = Number::acrossAllAccounts()->where('range_id', $this->range->id)
            ->where('status', 'test')->orderBy('id')->pluck('msisdn')->all();

        $this->actingAs($this->admin)
            ->post(route('admin.pool.re-pick', $this->range))
            ->assertRedirect();

        $this->assertSame(3, $this->countBy('test'));
        $this->assertSame($before, Number::acrossAllAccounts()->where('range_id', $this->range->id)
            ->where('status', 'test')->orderBy('id')->pluck('msisdn')->all(),
            're-pick on an untouched pool lands on the same lowest ids');
    }

    public function test_top_up_all_uses_the_platform_default(): void
    {
        Setting::put('test_numbers_per_range', '2');
        (new PoolImporter($this->range->fresh()))->import("92700000001\n92700000002\n92700000003\n92700000004\n92700000005");

        $this->actingAs($this->admin)
            ->post(route('admin.pool.test-numbers'))
            ->assertRedirect();

        $this->assertSame(2, $this->countBy('test'));
    }

    public function test_top_up_all_is_safe_to_press_twice(): void
    {
        Setting::put('test_numbers_per_range', '2');
        (new PoolImporter($this->range->fresh()))->import("92700000001\n92700000002\n92700000003");

        $this->actingAs($this->admin)->post(route('admin.pool.test-numbers'));
        $this->actingAs($this->admin)->post(route('admin.pool.test-numbers'))
            ->assertSessionHas('status', 'Every range already has its test numbers.');

        $this->assertSame(2, $this->countBy('test'));
    }

    public function test_numbers_can_be_uploaded_as_a_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('pool.txt', "92700000001\n92700000002\n92700000003\n");

        $this->actingAs($this->admin)
            ->post(route('admin.pool.store'), ['range_id' => $this->range->id, 'file' => $file])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(3, Number::acrossAllAccounts()->where('range_id', $this->range->id)->count());
    }

    public function test_an_import_with_neither_numbers_nor_a_file_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pool.store'), ['range_id' => $this->range->id])
            ->assertSessionHasErrors('numbers');

        $this->assertSame(0, Number::acrossAllAccounts()->where('range_id', $this->range->id)->count());
    }

    public function test_only_an_admin_can_touch_test_numbers(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->post(route('admin.pool.test-numbers'))
            ->assertForbidden();
    }
}
