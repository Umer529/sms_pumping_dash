<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnassignRequest;
use App\Models\ActivityLog;
use App\Models\Number;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UnassignController extends Controller
{
    public function index(): View
    {
        // Scoped query: a manager only sees their own agents' blocks.
        return view('unassign.index', [
            'blocks' => Number::query()
                ->join('users', 'users.id', '=', 'numbers.assigned_agent_id')
                ->join('number_ranges', 'number_ranges.id', '=', 'numbers.range_id')
                ->whereIn('numbers.status', ['assigned', 'in_use'])
                ->select('users.username as agent_name', 'number_ranges.name as range_name')
                ->selectRaw('count(*) as numbers')
                ->groupBy('users.username', 'number_ranges.name')
                ->orderBy('users.username')
                ->get(),
        ]);
    }

    public function store(UnassignRequest $request): RedirectResponse
    {
        $msisdns = $request->validated('msisdns');
        $count = 0;

        foreach ($msisdns as $msisdn) {
            $number = Number::where('msisdn', $msisdn)
                ->where('status', '!=', 'free')
                ->first();

            if (!$number) {
                continue;
            }

            // Log the release
            ActivityLog::record(
                $request->user()->id,
                "unassign:number",
                "MSISDN {$number->msisdn} released from agent {$number->assigned_agent_id}"
            );

            // Restore to free
            $number->update([
                'status' => 'free',
                'assigned_agent_id' => null,
                'assigned_client_id' => null,
                'payment_term' => null,
                'allocated_at' => null,
            ]);

            $count++;
        }

        return back()->with('status', "Released $count numbers back to free pool.");
    }
}
