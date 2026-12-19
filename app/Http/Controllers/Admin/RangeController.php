<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RangeRequest;
use App\Models\NumberRange;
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

        NumberRange::create(
            $request->validated() + ['created_by' => $request->user()->id]
        );

        return redirect(route('admin.ranges.index'))->with('status', 'Range created.');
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

        $range->update($request->validated());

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
