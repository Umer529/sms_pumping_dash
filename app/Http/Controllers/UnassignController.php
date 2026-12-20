<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnassignRequest;
use App\Models\ActivityLog;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Take numbers back from an agent. Filtering by agent shows which ranges they
 * hold; filtering by range shows which agents hold numbers in it. A whole
 * block can go back at once, or individual numbers can be picked.
 */
class UnassignController extends Controller
{
    public function index(Request $request): View
    {
        $agentId = $request->integer('agent_id') ?: null;
        $rangeId = $request->integer('range_id') ?: null;
        $search = trim((string) $request->input('search', ''));

        // Scoped query: a manager only sees their own agents' blocks.
        $blocks = Number::query()
            ->join('users', 'users.id', '=', 'numbers.assigned_agent_id')
            ->join('number_ranges', 'number_ranges.id', '=', 'numbers.range_id')
            ->whereIn('numbers.status', ['assigned', 'in_use'])
            ->when($agentId, fn ($q) => $q->where('numbers.assigned_agent_id', $agentId))
            ->when($rangeId, fn ($q) => $q->where('numbers.range_id', $rangeId))
            ->select(
                'users.id as agent_id',
                'users.username as agent_name',
                'number_ranges.id as range_id',
                'number_ranges.name as range_name',
            )
            ->selectRaw('count(*) as numbers')
            ->groupBy('users.id', 'users.username', 'number_ranges.id', 'number_ranges.name')
            ->orderBy('users.username')
            ->get();

        // The numbers list only appears once a block is actually narrowed down.
        $numbers = ($agentId || $rangeId || $search !== '')
            ? Number::query()
                ->with(['range:id,name', 'agent:id,username'])
                ->whereIn('status', ['assigned', 'in_use'])
                ->when($agentId, fn ($q) => $q->where('assigned_agent_id', $agentId))
                ->when($rangeId, fn ($q) => $q->where('range_id', $rangeId))
                ->when($search !== '', fn ($q) => $q->where('msisdn', 'like', '%' . $search . '%'))
                ->orderBy('msisdn')
                ->paginate((int) Setting::get('per_page', '25'))
                ->withQueryString()
            : null;

        return view('unassign.index', [
            'blocks' => $blocks,
            'numbers' => $numbers,
            'agents' => $this->agents()->orderBy('username')->get(['id', 'username']),
            'ranges' => NumberRange::orderBy('name')->get(['id', 'name']),
            'agentId' => $agentId,
            'rangeId' => $rangeId,
            'search' => $search,
        ]);
    }

    /** Release specific MSISDNs. */
    public function store(UnassignRequest $request): RedirectResponse
    {
        $count = $this->release(
            Number::whereIn('msisdn', $request->validated('msisdns')),
            $request->user()->id
        );

        return back()->with('status', "Released {$count} number(s) back to the free pool.");
    }

    /** Release every number one agent holds in one range. */
    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
            'range_id' => ['required', 'integer', 'exists:number_ranges,id'],
        ]);

        // 404s when the agent sits outside this manager's scope.
        $agent = $this->agents()->findOrFail($data['agent_id']);

        $count = $this->release(
            Number::where('assigned_agent_id', $agent->id)->where('range_id', $data['range_id']),
            $request->user()->id
        );

        return back()->with('status', "Released {$count} number(s) from {$agent->username}.");
    }

    /**
     * Free a set of numbers and log each one. The allocation record is kept,
     * so billing for the period already served is unaffected.
     */
    private function release(Builder $query, int $actorId): int
    {
        $numbers = $query->where('status', '!=', 'free')->get();

        foreach ($numbers as $number) {
            ActivityLog::record(
                $actorId,
                'unassign:number',
                "MSISDN {$number->msisdn} released from agent {$number->assigned_agent_id}"
            );

            $number->update([
                'status' => 'free',
                'assigned_agent_id' => null,
                'assigned_client_id' => null,
                'payment_term' => null,
                'allocated_at' => null,
                'auto_unassign_at' => null,
            ]);
        }

        return $numbers->count();
    }

    /** Agents this user may unassign from: admins all, managers their own. */
    private function agents(): Builder
    {
        $user = auth()->user();

        return User::where('role', AccountContext::ROLE_AGENT)
            ->when(!$user->isAdmin(), fn (Builder $q) => $q->where('parent_id', $user->id));
    }
}
