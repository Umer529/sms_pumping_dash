<?php

namespace App\Http\Controllers;

use App\Http\Requests\NumberFilterRequest;
use App\Models\Number;
use App\Models\NumberRange;
use App\Services\FilenameTemplate;
use App\Services\NumberExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NumberController extends Controller
{
    public function index(NumberFilterRequest $request): View
    {
        $this->authorize('viewAny', Number::class);

        $query = Number::with('agent', 'client');

        if ($request->has('range_id') && $request->range_id) {
            $query->where('range_id', $request->range_id);
        }

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search) {
            $query->where('msisdn', 'ilike', '%' . $request->search . '%');
        }

        $numbers = $query->paginate(50);

        return view('numbers.index', [
            'numbers' => $numbers,
            'ranges' => NumberRange::get(),
            'statuses' => ['free', 'assigned', 'test', 'in_use'],
        ]);
    }

    public function export(NumberFilterRequest $request): StreamedResponse
    {
        $this->authorize('export', Number::class);

        $exporter = new NumberExport($request);
        return $exporter->download();
    }

    public function toggleTest(Number $number): RedirectResponse
    {
        $this->authorize('update', $number);

        if ($number->status !== 'free' && $number->status !== 'test') {
            return back()->withErrors('Can only toggle free/test status.');
        }

        $number->update([
            'status' => $number->status === 'test' ? 'free' : 'test',
        ]);

        return back()->with('status', 'Number status updated.');
    }

    public function destroy(Number $number): RedirectResponse
    {
        $this->authorize('delete', $number);

        $number->delete();

        return back()->with('status', 'Number deleted.');
    }
}
