<?php

namespace App\Http\Controllers;

use App\Exceptions\AllocationLimitReached;
use App\Models\NumberAllocation;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Services\AllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * An agent asking for numbers itself, rather than a manager handing them out.
 * The batch sizes come from the request_batch_sizes setting; the ceiling is
 * the range's own max_per_agent, or max_per_agent_per_range when it has none.
 * AllocationService still applies the daily and per-request caps on top.
 */
class RequestNumbersController extends Controller
{
    public function index(): View
    {
        $agent = auth()->user();

        return view('request-numbers.index', [
            'ranges' => NumberRange::where('active', true)->orderBy('name')->get(),
            'batchSizes' => $this->batchSizes(),
            'freeCounts' => DB::table('numbers')
                ->select('range_id')
                ->selectRaw("count(*) filter (where status = 'free') as free")
                ->groupBy('range_id')
                ->pluck('free', 'range_id'),
            'heldPerRange' => DB::table('numbers')
                ->where('assigned_agent_id', $agent->id)
                ->whereIn('status', ['assigned', 'in_use'])
                ->select('range_id')
                ->selectRaw('count(*) as held')
                ->groupBy('range_id')
                ->pluck('held', 'range_id'),
            'defaultCap' => (int) Setting::get('max_per_agent_per_range', '50'),
            'allocatedToday' => (int) NumberAllocation::where('agent_id', $agent->id)
                ->where('allocated_at', '>=', now()->startOfDay())->sum('given'),
            'dailyCap' => (int) Setting::get('daily_max_per_agent', '1000'),
            'recent' => NumberAllocation::with('range:id,name')
                ->where('agent_id', $agent->id)
                ->orderByDesc('allocated_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $agent = $request->user();

        $data = $request->validate([
            'range_id' => ['required', 'integer', 'exists:number_ranges,id'],
            'count' => ['required', 'integer', 'in:' . implode(',', $this->batchSizes())],
        ]);

        $range = NumberRange::where('active', true)->findOrFail($data['range_id']);

        // Self-service ceiling. Admin and manager allocation is not capped here.
        $cap = $range->max_per_agent > 0
            ? (int) $range->max_per_agent
            : (int) Setting::get('max_per_agent_per_range', '50');

        $held = (int) DB::table('numbers')
            ->where('range_id', $range->id)
            ->where('assigned_agent_id', $agent->id)
            ->whereIn('status', ['assigned', 'in_use'])
            ->count();

        $headroom = $cap > 0 ? max(0, $cap - $held) : (int) $data['count'];

        if ($headroom === 0) {
            return back()->withErrors(
                "You already hold {$held} number(s) from {$range->name}, which is the limit of {$cap} per agent for this range."
            );
        }

        $service = new AllocationService(
            $range,
            $agent,
            min((int) $data['count'], $headroom),
            null,
            null,
            null,
            null,
            $agent->id,
        );

        try {
            $allocated = $service->allocate();

            return back()->with('status', "Allocated {$allocated} number(s) from {$range->name}.");
        } catch (AllocationLimitReached $e) {
            return back()->withErrors("Requested {$e->requested} but only {$e->given} available. {$e->getMessage()}");
        }
    }

    /** @return int[] */
    private function batchSizes(): array
    {
        $raw = (string) Setting::get('request_batch_sizes', '');

        $sizes = array_values(array_unique(array_filter(
            array_map(fn ($n) => (int) trim($n), explode(',', $raw)),
            fn (int $n) => $n > 0,
        )));

        sort($sizes);

        return $sizes ?: [5, 10, 20, 30, 40, 50, 100];
    }
}
