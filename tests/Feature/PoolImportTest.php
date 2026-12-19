<?php

namespace Tests\Feature;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\User;
use App\Services\PoolImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoolImportTest extends TestCase
{
    use RefreshDatabase;

    private NumberRange $range;

    protected function setUp(): void
    {
        parent::setUp();
        $this->range = NumberRange::factory()->create(['test_number_count' => 10]);
    }

    public function test_paste_format_imports_one_per_line(): void
    {
        $input = "300123450000\n300123450001\n300123450002";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(3, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertDatabaseCount('numbers', 3);
    }

    public function test_range_format_generates_sequence(): void
    {
        $input = "300123450000-300123450009";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(10, $result['imported']);
        $this->assertTrue(Number::acrossAllAccounts()->where('msisdn', '300123450000')->exists());
        $this->assertTrue(Number::acrossAllAccounts()->where('msisdn', '300123450009')->exists());
    }

    public function test_prefix_count_format(): void
    {
        $input = "300123450000:5";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(5, $result['imported']);
        $this->assertTrue(Number::acrossAllAccounts()->where('msisdn', '300123450004')->exists());
    }

    public function test_csv_format(): void
    {
        $input = "300123450000,300123450001\n300123450002,300123450003";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(4, $result['imported']);
    }

    public function test_duplicates_within_input_skipped(): void
    {
        $input = "300123450000\n300123450001\n300123450000";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(2, $result['imported']);
    }

    public function test_duplicates_vs_existing_skipped(): void
    {
        Number::factory()->for($this->range)->create(['msisdn' => '300123450000']);

        $input = "300123450000\n300123450001";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['duplicates']);
    }

    public function test_auto_test_numbers_created_up_to_limit(): void
    {
        $input = "300123450000-300123450014";
        $importer = new PoolImporter($this->range);
        $result = $importer->import($input);

        $this->assertSame(10, $result['test_numbers_created']);
        $testCount = Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)
            ->where('status', 'test')
            ->count();
        $this->assertSame(10, $testCount);

        $freeCount = Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)
            ->where('status', 'free')
            ->count();
        $this->assertSame(5, $freeCount);
    }

    public function test_10k_import_under_5_seconds(): void
    {
        $start = microtime(true);

        $importer = new PoolImporter($this->range);
        $result = $importer->import("300123450000-300123459999");

        $elapsed = microtime(true) - $start;

        $this->assertSame(10000, $result['imported']);
        $this->assertLessThan(5.0, $elapsed, sprintf('10k import took %.2fs, expected <5s', $elapsed));
    }

    public function test_admin_can_reach_pool_import(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.pool.index'))
            ->assertSuccessful();
    }

    public function test_non_admin_cannot_reach_pool_import(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->get(route('admin.pool.index'))
            ->assertForbidden();
    }

    public function test_admin_can_import_via_controller(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.pool.store'), [
                'range_id' => $this->range->id,
                'numbers' => "300123450000-300123450009",
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('numbers', 10);
    }
}
