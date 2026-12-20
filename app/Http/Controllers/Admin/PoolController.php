<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PoolImportRequest;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Services\PoolImporter;
use App\Services\TestNumberPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PoolController extends Controller
{
    public function index(): View
    {
        $this->authorize('import', NumberRange::class);

        return view('admin.pool.index', [
            'ranges' => NumberRange::orderBy('name')->get(),
            'testTarget' => (int) Setting::get('test_numbers_per_range', '3'),
            'counts' => DB::table('numbers')
                ->select('range_id')
                ->selectRaw('count(*) as total')
                ->selectRaw("count(*) filter (where status = 'free') as free")
                ->selectRaw("count(*) filter (where status in ('assigned','in_use')) as assigned")
                ->selectRaw("count(*) filter (where status = 'test') as test")
                ->groupBy('range_id')
                ->get()
                ->keyBy('range_id'),
        ]);
    }

    public function store(PoolImportRequest $request): RedirectResponse
    {
        $this->authorize('import', NumberRange::class);

        $range = NumberRange::findOrFail($request->validated('range_id'));

        // A .txt/.csv upload and the textarea feed the same parser.
        $input = $request->file('file')
            ? (string) file_get_contents($request->file('file')->getRealPath())
            : (string) $request->validated('numbers');

        if (trim($input) === '') {
            return back()->withErrors(['numbers' => 'Paste some numbers or choose a file.'])->withInput();
        }

        $importer = new PoolImporter($range);
        $result = $importer->import($input, (float) ($request->validated('agent_payout') ?? 0));

        return back()->with('status', sprintf(
            'Imported %d numbers, %d duplicates skipped, %d test numbers created.',
            $result['imported'],
            $result['duplicates'],
            $result['test_numbers_created']
        ));
    }

    /** Top every range up to the platform default test-number count. */
    public function topUpTestNumbers(TestNumberPicker $picker): RedirectResponse
    {
        $this->authorize('import', NumberRange::class);

        ['ranges' => $ranges, 'added' => $added] = $picker->topUpAll();

        return back()->with('status', $ranges === 0
            ? 'Every range already has its test numbers.'
            : "Adjusted test numbers on {$ranges} range(s) ({$added} changed).");
    }

    /** Swap one range's test numbers for a fresh pick. */
    public function rePickTestNumbers(NumberRange $range, TestNumberPicker $picker): RedirectResponse
    {
        $this->authorize('import', NumberRange::class);

        $count = $picker->rePick($range);

        return back()->with('status', "{$range->name} now has {$count} test number(s).");
    }
}
