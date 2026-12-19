<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HttpReceiveController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.http.receive', [
            'connections' => Connection::get(),
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->authorize('create', Connection::class);

        $data = request()->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:http,smpp'],
            'provider_ips' => ['required', 'string'],
            'alias_map' => ['required', 'json'],
            'active' => ['boolean'],
        ]);

        $data['provider_ips'] = array_filter(array_map('trim', explode(',', $data['provider_ips'])));
        $data['alias_map'] = json_decode($data['alias_map'], true);

        Connection::create($data);

        return back()->with('status', 'Connection created.');
    }

    public function update(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $data = request()->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:http,smpp'],
            'provider_ips' => ['required', 'string'],
            'alias_map' => ['required', 'json'],
            'active' => ['boolean'],
        ]);

        $data['provider_ips'] = array_filter(array_map('trim', explode(',', $data['provider_ips'])));
        $data['alias_map'] = json_decode($data['alias_map'], true);

        $connection->update($data);

        return back()->with('status', 'Connection updated.');
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        $this->authorize('delete', $connection);

        $connection->delete();

        return back()->with('status', 'Connection deleted.');
    }
}
