<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use App\Rules\JsonObject;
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
            'auth_type' => ['required', 'in:bearer,api_key,basic,url_token,none'],
            'token' => ['nullable', 'string', 'max:255'],
            'header_name' => ['nullable', 'string', 'max:64'],
            'method' => ['required', 'in:GET,POST'],
            'poll_seconds' => ['required', 'integer', 'between:1,3600'],
            'extra_headers' => ['nullable', 'string', new JsonObject()],
            'field_map' => ['nullable', 'string', new JsonObject()],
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
                'extra' => $this->json($data['extra_headers'] ?? null),
            ],
            'field_map' => $this->json($data['field_map'] ?? null),
            'poll_seconds' => $data['poll_seconds'],
            'enabled' => (bool) ($data['enabled'] ?? false),
            'state' => ($data['enabled'] ?? false) ? 'listening' : 'stopped',
        ]);

        return back()->with('status', 'Connection created.');
    }

    /** Decode a validated JSON object field; blank means "not set". */
    private function json(?string $raw): ?array
    {
        $raw = trim((string) $raw);

        return $raw === '' ? null : json_decode($raw, true);
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        $this->authorize('delete', $connection);

        $connection->delete();

        return back()->with('status', 'Connection deleted.');
    }
}
