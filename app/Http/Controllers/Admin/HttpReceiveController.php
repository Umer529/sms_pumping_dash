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
            'connections' => Connection::where('kind', 'http_receive')->get(),
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->authorize('create', Connection::class);

        Connection::create($this->validated() + ['kind' => 'http_receive']);

        return back()->with('status', 'Connection created.');
    }

    public function update(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $connection->update($this->validated());

        return back()->with('status', 'Connection updated.');
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        $this->authorize('delete', $connection);

        $connection->delete();

        return back()->with('status', 'Connection deleted.');
    }

    private function validated(): array
    {
        $data = request()->validate([
            'name' => ['required', 'string', 'max:120'],
            'ip_whitelist' => ['required', 'string'],
            'field_map' => ['required', 'json'],
            'enabled' => ['boolean'],
        ]);

        $data['ip_whitelist'] = array_values(array_filter(array_map('trim', explode(',', $data['ip_whitelist']))));
        $data['field_map'] = json_decode($data['field_map'], true);

        return $data;
    }
}
