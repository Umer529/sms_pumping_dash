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
 * Allocate numbers to agents with pessimistic locking and layered caps:
 * daily_limit per range, a daily per-agent total across all ranges, a
 * per-request hard ceiling (both editable on the Bot Control page), plus
 * the range's optional max_per_agent ceiling. Stamps each number with the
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

    /**
     * Self-service ceiling (web Request Numbers and the WhatsApp bot): the
     * range's own max_per_agent, or max_per_agent_per_range when it has none.
     * Admin and manager allocation is not capped by this.
     *
     * @return array{0:int,1:int,2:int} [cap, held, headroom]
     */
    public static function selfServiceHeadroom(NumberRange $range, User $agent, int $wanted): array
    {
        $cap = $range->max_per_agent > 0
            ? (int) $range->max_per_agent
            : (int) Setting::get('max_per_agent_per_range', '50');

        $held = (int) DB::table('numbers')
            ->where('range_id', $range->id)
            ->where('assigned_agent_id', $agent->id)
            ->whereIn('status', ['assigned', 'in_use'])
            ->count();

        return [$cap, $held, $cap > 0 ? max(0, $cap - $held) : $wanted];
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

        // Daily cap per agent across every range (resets at 00:00). The
        // WhatsApp bot and the web panel share this counter.
        $allocatedTodayByAgent = NumberAllocation::where('agent_id', $this->agent->id)
            ->where('allocated_at', '>=', now()->startOfDay())
            ->sum('given');

        $dailyAgentLimit = (int) Setting::get('daily_max_per_agent', '1000');
        $dailyAgentAvailable = max(0, $dailyAgentLimit - $allocatedTodayByAgent);

        if ($dailyAgentAvailable === 0) {
            throw new AllocationLimitReached(
                $this->requested,
                0,
                'Daily total limit reached. You cannot exceed your daily allocation limit across all ranges.'
            );
        }

        // Hard ceiling on how many numbers one request may take out of a range
        $perRequestCap = (int) Setting::get('wa_max_alloc_per_request', '300');

        // Apply all caps
        $toAllocate = min($this->requested, $available, $dailyAgentAvailable, max(1, $perRequestCap));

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
