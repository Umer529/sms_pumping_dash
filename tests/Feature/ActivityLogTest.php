<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Concerns\LogsActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Throwaway model that exercises the LogsActivity trait against a real table. */
class AuditedRange extends Model
{
    use LogsActivity;

    protected $table = 'number_ranges';

    public $timestamps = true;

    protected $guarded = [];
}

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function makeRange(): AuditedRange
    {
        return AuditedRange::create([
            'name' => 'R', 'country_code' => 'PK', 'country_name' => 'Pakistan', 'prefix' => '9230',
        ]);
    }

    public function test_observer_writes_rows_for_crud(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $r = $this->makeRange();
        $this->assertDatabaseHas('activity_log', ['action' => 'number_ranges.created']);

        $r->update(['name' => 'R2']);
        $this->assertDatabaseHas('activity_log', ['action' => 'number_ranges.updated']);

        $r->delete();
        $this->assertDatabaseHas('activity_log', ['action' => 'number_ranges.deleted']);
    }

    public function test_record_swallows_failures(): void
    {
        // Over-long detail is truncated, not thrown.
        ActivityLog::record(null, 'x', str_repeat('a', 500));
        $this->assertSame(255, mb_strlen(ActivityLog::first()->detail));
    }

    public function test_prune_deletes_old_rows_only(): void
    {
        ActivityLog::record(null, 'old');
        ActivityLog::query()->update(['created_at' => now()->subDays(100)]);
        ActivityLog::record(null, 'fresh');

        $this->artisan('activity:prune')->assertSuccessful();

        $this->assertDatabaseMissing('activity_log', ['action' => 'old']);
        $this->assertDatabaseHas('activity_log', ['action' => 'fresh']);
    }
}
