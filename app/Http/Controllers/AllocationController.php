<?php

namespace App\Http\Controllers;

use App\Exceptions\AllocationLimitReached;
use App\Http\Requests\AllocationRequest;
use App\Models\NumberRange;
use App\Services\AllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AllocationController extends Controller
{
    public function index(): View
    {
        $this->authorize('allocate', NumberRange::class);

        return view('allocate.index', [
            'ranges' => NumberRange::where('active', true)->get(),
            'recent' => \App\Models\NumberAllocation::query()
                ->join('number_ranges', 'number_ranges.id', '=', 'number_allocations.range_id')
                ->join('users', 'users.id', '=', 'number_allocations.agent_id')
                ->select('number_allocations.allocated_at', 'number_allocations.given',
                    'number_ranges.name as range_name', 'users.username as agent_name')
                ->orderByDesc('number_allocations.allocated_at')
                ->limit(15)
                ->get(),
        ]);
    }

    public function store(AllocationRequest $request): RedirectResponse
    {
        $this->authorize('allocate', NumberRange::class);

        $range = NumberRange::findOrFail($request->validated('range_id'));
        $service = new AllocationService(
            $range,
            $request->user(),
            $request->validated('count')
        );

        try {
            $allocated = $service->allocate();
            return back()->with('status', "Allocated $allocated numbers.");
        } catch (AllocationLimitReached $e) {
            return back()->withErrors("Requested {$e->requested} but only {$e->given} available. {$e->getMessage()}");
        }
    }
}
