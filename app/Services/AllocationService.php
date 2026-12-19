<?php

namespace App\Services;

use App\Exceptions\AllocationLimitReached;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\NumberAllocation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Allocate numbers to agents with pessimistic locking and dual caps:
 * daily_limit per range, weekly_limit per agent globally.
 * Returns requested count on success; throws AllocationLimitReached if capped.
 */
class AllocationService
{
    public function __construct(
        private NumberRange $range,
        private User $agent,
        private int $requested,
    ) {
    }

    public function allocate(): int
    {
        return DB::transaction(fn () => $this->doAllocate());
    }

    private function doAllocate(): int
    {
        // Lock the range row to serialize allocations
        $range = NumberRange::lockForUpdate()->find($this->range->id);

        // Check daily cap on this range (system context: bypass account scope)
        $allocatedToday = Number::acrossAllAccounts()
            ->where('range_id', $range->id)
            ->where('status', 'assigned')
            ->where(DB::raw('DATE(allocated_at)'), now()->toDateString())
            ->count();

        $available = max(0, $range->daily_limit - $allocatedToday);

        if ($available === 0) {
            throw new AllocationLimitReached($this->requested, 0, 'Daily limit reached.');
        }

        // Check weekly cap on agent
        $weekStart = now()->startOfWeek();
        $allocatedThisWeek = NumberAllocation::where('agent_id', $this->agent->id)
            ->where('allocated_at', '>=', $weekStart)
            ->sum('given');

        $weeklyLimit = Setting::get('daily_max_per_agent', '1000');
        $weeklyAvailable = max(0, (int) $weeklyLimit - $allocatedThisWeek);

        // Apply both caps
        $toAllocate = min($this->requested, $available, $weeklyAvailable);

        if ($toAllocate === 0) {
            throw new AllocationLimitReached($this->requested, 0, 'Weekly limit reached.');
        }

        // Fetch free numbers with pessimistic lock (skipLocked skips locked rows)
        $numbers = Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)
            ->where('status', 'free')
            ->lock('for update skip locked')
            ->limit($toAllocate)
            ->pluck('id')
            ->all();

        $allocated = count($numbers);

        if ($allocated > 0) {
            Number::acrossAllAccounts()->whereIn('id', $numbers)->update([
                'status' => 'assigned',
                'assigned_agent_id' => $this->agent->id,
                'allocated_at' => now(),
            ]);

            // Record allocation for weekly tracking
            NumberAllocation::create([
                'range_id' => $this->range->id,
                'agent_id' => $this->agent->id,
                'requested' => $this->requested,
                'given' => $allocated,
                'payment_term' => 'postpaid',
                'agent_payout' => 0,
                'allocated_by' => null,
                'allocated_at' => now(),
            ]);
        }

        return $allocated;
    }
}
