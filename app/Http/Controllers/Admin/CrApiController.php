<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CrApiController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.crapi.index', [
            'connections' => Connection::where('kind', 'cr_api')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Connection::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:255'],
            'auth_type' => ['required', 'in:bearer,api_key,none'],
            'token' => ['nullable', 'string', 'max:255'],
            'header_name' => ['nullable', 'string', 'max:64'],
            'method' => ['required', 'in:GET,POST'],
            'poll_seconds' => ['required', 'integer', 'between:1,3600'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        Connection::create([
            'kind' => 'cr_api',
            'mode' => 'client',
            'name' => $data['name'],
            'url' => $data['url'],
            // Auth and method live in the headers blob the poller reads.
            'headers' => [
                'auth_type' => $data['auth_type'],
                'token' => $data['token'] ?? null,
                'header_name' => $data['header_name'] ?? null,
                'method' => $data['method'],
            ],
            'poll_seconds' => $data['poll_seconds'],
            'enabled' => (bool) ($data['enabled'] ?? false),
            'state' => ($data['enabled'] ?? false) ? 'listening' : 'stopped',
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
