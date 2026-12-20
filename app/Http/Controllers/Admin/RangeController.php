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
    public function index(): View
    {
        $this->authorize('viewAny', NumberRange::class);

        return view('admin.ranges.index', [
            'ranges' => NumberRange::with('numbers')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', NumberRange::class);

        return view('admin.ranges.form', [
            'range' => null,
        ]);
    }

    public function store(RangeRequest $request): RedirectResponse
    {
        $this->authorize('create', NumberRange::class);

        $range = NumberRange::create(
            $request->safe()->except(['gen_count', 'gen_digits']) + ['created_by' => $request->user()->id]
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
        ]);
    }

    public function update(RangeRequest $request, NumberRange $range): RedirectResponse
    {
        $this->authorize('update', $range);

        $range->update($request->safe()->except(['gen_count', 'gen_digits']));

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
}
