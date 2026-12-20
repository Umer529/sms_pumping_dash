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
 * daily_limit per range, weekly_limit per agent globally, plus the
 * range's optional max_per_agent ceiling. Stamps each number with the
 * payment term and payout, and records the allocation (with its msisdn
 * list) for the downloadable .txt file.
 */
class AllocationService
{
    /** @param list<string>|null $msisdns Manual-paste mode: allocate exactly these free numbers. */
    public function __construct(
        private NumberRange $range,
        private User $agent,
        private int $requested,
        private ?string $term = null,
        private ?string $payoutOverride = null,
        private ?array $msisdns = null,
        private ?int $autoUnassignDays = null,
        private ?int $allocatedBy = null,
    ) {
        if ($this->msisdns !== null) {
            $this->requested = count($this->msisdns);
        }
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

        $available = $range->daily_limit > 0
            ? max(0, $range->daily_limit - $allocatedToday)
            : PHP_INT_MAX;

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

        // Range-level ceiling for one agent, when set
        if ($range->max_per_agent > 0) {
            $held = Number::acrossAllAccounts()
                ->where('range_id', $range->id)
                ->where('assigned_agent_id', $this->agent->id)
                ->whereIn('status', ['assigned', 'in_use'])
                ->count();
            $toAllocate = min($toAllocate, max(0, $range->max_per_agent - $held));
        }

        if ($toAllocate === 0) {
            throw new AllocationLimitReached($this->requested, 0, 'Allocation limit reached.');
        }

        // Fetch free numbers with pessimistic lock (skip locked rows)
        $query = Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)
            ->where('status', 'free');

        if ($this->msisdns !== null) {
            $query->whereIn('msisdn', $this->msisdns);
        }

        $rows = $query->lock('for update skip locked')
            ->limit($toAllocate)
            ->get(['id', 'msisdn']);

        $allocated = $rows->count();

        if ($allocated > 0) {
            $term = $this->term ?: ($range->default_term ?? '7/7');
            $payout = $this->payoutOverride !== null && $this->payoutOverride !== ''
                ? $this->payoutOverride
                : $range->rateForTerm($term);

            Number::acrossAllAccounts()->whereIn('id', $rows->pluck('id'))->update([
                'status' => 'assigned',
                'assigned_agent_id' => $this->agent->id,
                'allocated_at' => now(),
                'payment_term' => $term,
                'agent_payout' => $payout,
                'auto_unassign_at' => $this->autoUnassignDays ? now()->addDays($this->autoUnassignDays) : null,
            ]);

            // Record allocation for weekly tracking and the .txt download
            NumberAllocation::create([
                'range_id' => $this->range->id,
                'agent_id' => $this->agent->id,
                'requested' => $this->requested,
                'given' => $allocated,
                'payment_term' => $term,
                'agent_payout' => $payout,
                'auto_unassign_days' => $this->autoUnassignDays,
                'filename' => FilenameTemplate::render(
                    (Setting::get('tpl_allocated') ?: '{range}_{user}_{date}') . '.txt',
                    ['range' => $range->name, 'user' => $this->agent->username, 'count' => $allocated],
                ),
                'msisdns' => $rows->pluck('msisdn')->all(),
                'allocated_by' => $this->allocatedBy,
                'allocated_at' => now(),
            ]);
        }

        return $allocated;
    }
}
