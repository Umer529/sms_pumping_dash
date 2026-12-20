<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RangeRequest;
use App\Models\NumberRange;
use App\Services\PoolImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RangeController extends Controller
{
    public function index(\Illuminate\Http\Request $request): View
    {
        $this->authorize('viewAny', NumberRange::class);

        return view('admin.ranges.index', [
            'ranges' => NumberRange::query()
                ->withCount([
                    'numbers',
                    'numbers as used_count' => fn ($q) => $q->whereIn('status', ['assigned', 'in_use']),
                ])
                ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                    ->where('name', 'ilike', "%$term%")
                    ->orWhere('prefix', 'ilike', "%$term%")))
                ->when($request->country, fn ($q, $c) => $q->where(fn ($w) => $w
                    ->where('country_name', 'ilike', "%$c%")
                    ->orWhere('country_code', 'ilike', "%$c%")))
                ->orderBy('name')
                ->paginate((int) ($request->per_page ?: 25))
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', NumberRange::class);

        return view('admin.ranges.form', [
            'range' => null,
            'connections' => \App\Models\Connection::orderBy('name')->get(['id', 'name', 'kind']),
            'cliLists' => \App\Models\CliList::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(RangeRequest $request): RedirectResponse
    {
        $this->authorize('create', NumberRange::class);

        $range = NumberRange::create(
            $this->rangeData($request) + ['created_by' => $request->user()->id]
        );

        $status = 'Range created.';
        if ($count = $request->validated('gen_count')) {
            $digits = (int) ($request->validated('gen_digits') ?: 4);
            $result = (new PoolImporter($range))
                ->import($range->prefix . str_repeat('0', $digits) . ':' . $count);
            $status = sprintf(
                'Range created. Generated %d numbers (%d test, %d duplicates skipped).',
                $result['imported'], $result['test_numbers_created'], $result['duplicates']
            );
        }

        return redirect(route('admin.ranges.index'))->with('status', $status);
    }

    public function edit(NumberRange $range): View
    {
        $this->authorize('update', $range);

        return view('admin.ranges.form', [
            'range' => $range,
            'connections' => \App\Models\Connection::orderBy('name')->get(['id', 'name', 'kind']),
            'cliLists' => \App\Models\CliList::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(RangeRequest $request, NumberRange $range): RedirectResponse
    {
        $this->authorize('update', $range);

        $range->update($this->rangeData($request));

        return back()->with('status', 'Range updated.');
    }

    public function destroy(NumberRange $range): RedirectResponse
    {
        $this->authorize('delete', $range);

        if ($range->numbers()->exists()) {
            return back()->withErrors('Cannot delete range with existing numbers.');
        }

        $range->delete();

        return redirect(route('admin.ranges.index'))->with('status', 'Range deleted.');
    }

    /** Range columns from the form; ticked terms become the stored disabled list. */
    private function rangeData(RangeRequest $request): array
    {
        $data = $request->safe()->except(['gen_count', 'gen_digits', 'enabled_terms']);

        if ($request->has('enabled_terms')) {
            $data['disabled_terms'] = array_values(array_diff(
                array_keys(NumberRange::TERMS),
                $request->validated('enabled_terms') ?? []
            ));
        }

        return $data;
    }
}
