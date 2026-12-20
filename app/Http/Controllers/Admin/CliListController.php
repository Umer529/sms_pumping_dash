<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CliList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CliListController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403);

        return view('admin.cli-lists.index', [
            'lists' => CliList::withCount('ranges')->orderBy('name')->get(),
            'editing' => $request->edit ? CliList::find($request->edit) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403);

        $data = $this->validated($request);

        CliList::create($data + ['created_by' => $request->user()->id]);

        return redirect(route('admin.cli-lists.index'))->with('status', 'CLI list created.');
    }

    public function update(Request $request, CliList $cliList): RedirectResponse
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403);

        $cliList->update($this->validated($request, $cliList->id));

        return redirect(route('admin.cli-lists.index'))->with('status', 'CLI list updated.');
    }

    public function destroy(Request $request, CliList $cliList): RedirectResponse
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403);

        // Ranges pointing here fall back to "None" via the FK's on delete set null.
        $cliList->delete();

        return redirect(route('admin.cli-lists.index'))->with('status', 'CLI list deleted.');
    }

    /** Name plus a textarea of CLIs, one per line (commas work too). */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:cli_lists,name' . ($ignoreId ? ",$ignoreId" : '')],
            'clis' => ['required', 'string', 'max:100000'],
        ]);

        $data['clis'] = array_values(array_unique(
            preg_split('/[\r\n,;]+/', trim($data['clis']), -1, PREG_SPLIT_NO_EMPTY)
        ));
        $data['clis'] = array_map('trim', $data['clis']);

        return $data;
    }
}
