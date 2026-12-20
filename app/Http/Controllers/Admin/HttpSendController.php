<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HttpSendController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.http.send', [
            'connections' => Connection::where('kind', 'http_send')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Connection::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:255'],
        ]);

        Connection::create($data + [
            'kind' => 'http_send',
            'mode' => 'client',
            'enabled' => true,
            'state' => 'listening',
        ]);

        return back()->with('status', 'Connection created.');
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        $this->authorize('delete', $connection);

        $connection->delete();

        return back()->with('status', 'Connection deleted.');
    }
}
