<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PoolImportRequest;
use App\Models\NumberRange;
use App\Services\PoolImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PoolController extends Controller
{
    public function index(): View
    {
        $this->authorize('import', NumberRange::class);

        return view('admin.pool.index', [
            'ranges' => NumberRange::get(),
        ]);
    }

    public function store(PoolImportRequest $request): RedirectResponse
    {
        $this->authorize('import', NumberRange::class);

        $range = NumberRange::findOrFail($request->validated('range_id'));
        $importer = new PoolImporter($range);
        $result = $importer->import($request->validated('numbers'));

        return back()->with('status', sprintf(
            'Imported %d numbers, %d duplicates skipped, %d test numbers created.',
            $result['imported'],
            $result['duplicates'],
            $result['test_numbers_created']
        ));
    }
}
