<?php

namespace App\Http\Controllers;

use App\Exceptions\AllocationLimitReached;
use App\Http\Requests\AllocationRequest;
use App\Models\NumberAllocation;
use App\Models\NumberRange;
use App\Models\User;
use App\Services\AllocationService;
use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AllocationController extends Controller
{
    public function index(): View
    {
        $this->authorize('allocate', NumberRange::class);

        return view('allocate.index', [
            'ranges' => NumberRange::where('active', true)->orderBy('name')->get(),
            'agents' => $this->agentsFor(auth()->user())->orderBy('username')->get(['id', 'username']),
            'freeCounts' => DB::table('numbers')
                ->select('range_id')
                ->selectRaw("count(*) filter (where status = 'free') as free")
                ->groupBy('range_id')
                ->pluck('free', 'range_id'),
            'terms' => array_keys(NumberRange::TERMS),
            'recent' => NumberAllocation::with(['range:id,name', 'agent:id,username'])
                ->orderByDesc('allocated_at')
                ->limit(20)
                ->get(),
        ]);
    }

    public function store(AllocationRequest $request): RedirectResponse
    {
        $this->authorize('allocate', NumberRange::class);

        $agent = $request->user();
        if ($agentId = $request->validated('agent_id')) {
            // 404s when the agent is outside the allocator's scope.
            $agent = $this->agentsFor($request->user())->findOrFail($agentId);
        }

        $range = NumberRange::findOrFail($request->validated('range_id'));

        [$count, $msisdns] = match ($request->validated('mode') ?? 'count') {
            'all' => [
                (int) DB::table('numbers')->where('range_id', $range->id)->where('status', 'free')->count(),
                null,
            ],
            'manual' => [0, preg_split('/[\s,;]+/', trim((string) $request->validated('msisdns')), -1, PREG_SPLIT_NO_EMPTY)],
            default => [(int) $request->validated('count'), null],
        };

        if ($count === 0 && !$msisdns) {
            return back()->withErrors('No free numbers to allocate.')->withInput();
        }

        $service = new AllocationService(
            $range,
            $agent,
            $count,
            $request->validated('payment_term'),
            $request->validated('agent_payout'),
            $msisdns,
            $request->validated('auto_days') ? (int) $request->validated('auto_days') : null,
            $request->user()->id,
        );

        try {
            $allocated = $service->allocate();
            return back()->with('status', "Allocated $allocated numbers to {$agent->username}.");
        } catch (AllocationLimitReached $e) {
            return back()->withErrors("Requested {$e->requested} but only {$e->given} available. {$e->getMessage()}");
        }
    }

    /** The .txt file of one allocation's numbers. */
    public function download(NumberAllocation $allocation): Response
    {
        $this->authorize('allocate', NumberRange::class);

        $user = auth()->user();
        if (!$user->isAdmin() && $allocation->agent_id !== $user->id
            && !$this->agentsFor($user)->whereKey($allocation->agent_id)->exists()) {
            abort(403);
        }

        $name = $allocation->filename ?: "allocation_{$allocation->id}.txt";

        return response(implode("\r\n", $allocation->msisdns ?? []), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /** Agents this user may allocate to: admins see all, managers their own. */
    private function agentsFor(User $user): Builder
    {
        return User::where('role', AccountContext::ROLE_AGENT)
            ->when(!$user->hasRole(AccountContext::ROLE_ADMIN),
                fn (Builder $q) => $q->where('parent_id', $user->id));
    }
}
