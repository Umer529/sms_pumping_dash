<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmppController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.smpp.index', [
            'connections' => Connection::with('owner:id,username')
                ->where('kind', 'smpp_receive')->orderBy('id')->get(),
            'agents' => $this->agents(),
        ]);
    }

    public function sendIndex(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.smpp.send', [
            'connections' => Connection::with('owner:id,username')
                ->where('kind', 'smpp_send')->orderBy('id')->get(),
            'agents' => $this->agents(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Connection::class);

        $data = $this->validated($request);
        $enabled = $request->boolean('enabled');

        $connection = Connection::create($this->attributes($data, $enabled));

        $connection->log('start', $enabled
            ? "created and started {$connection->directionLabel()} connection \"{$connection->name}\""
            : "created {$connection->directionLabel()} connection \"{$connection->name}\" (stopped)");

        return back()->with('status', 'Connection created.');
    }

    public function update(Request $request, Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $data = $this->validated($request, $connection);
        $enabled = $request->boolean('enabled');
        $attributes = $this->attributes($data, $enabled);

        // Blank password on an edit means "keep the stored one".
        if (($data['password'] ?? '') === '') {
            unset($attributes['password']);
        }

        $connection->update($attributes);
        $connection->log('edit', "connection \"{$connection->name}\" updated from the panel");

        return back()->with('status', 'Connection updated.');
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Connection $connection = null): array
    {
        return $request->validate([
            'kind' => ['required', 'in:smpp_receive,smpp_send'],
            'name' => ['required', 'string', 'max:120'],
            'mode' => ['required', 'in:server,client'],
            'host' => ['nullable', 'string', 'max:190'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'system_id' => ['required', 'string', 'max:64'],
            // On an edit a blank password keeps the stored one.
            'password' => [$connection ? 'nullable' : 'required', 'string', 'max:64'],
            'bind_type' => ['nullable', 'in:transceiver,receiver,transmitter'],
            'system_type' => ['nullable', 'string', 'max:64'],
            'ton' => ['required', 'integer', 'between:0,6'],
            'npi' => ['required', 'integer', 'between:0,18'],
            'enquire' => ['required', 'integer', 'between:1,3600'],
            'tps' => ['required', 'integer', 'between:1,10000'],
            'window' => ['required', 'integer', 'between:1,100'],
            'allowed_ips' => ['nullable', 'string'],
            // A send bind pushes one agent's traffic, so it must have an owner.
            'owner_id' => ['required_if:kind,smpp_send', 'nullable', 'integer', 'exists:users,id'],
            'enabled' => ['boolean'],
        ]);
    }

    /** @return array<string,mixed> */
    private function attributes(array $data, bool $enabled): array
    {
        return [
            'kind' => $data['kind'],
            'name' => $data['name'],
            'mode' => $data['mode'],
            'host' => $data['host'] ?? null,
            'port' => $data['port'],
            'system_id' => $data['system_id'],
            'password' => $data['password'] ?? '',
            'bind_type' => $data['bind_type'] ?? 'transceiver',
            'ip_whitelist' => array_values(array_filter(array_map('trim', explode(',', $data['allowed_ips'] ?? '')))),
            // SMPP tuning rides in the headers jsonb, like cr_api's auth config.
            'headers' => [
                'system_type' => $data['system_type'] ?? null,
                'ton' => (int) $data['ton'],
                'npi' => (int) $data['npi'],
                'enquire' => (int) $data['enquire'],
                'tps' => (int) $data['tps'],
                'window' => (int) $data['window'],
            ],
            'owner_id' => $data['owner_id'] ?? null,
            'enabled' => $enabled,
            'state' => $enabled && $data['mode'] === 'server' ? 'listening' : 'stopped',
        ];
    }

    /** Accounts a connection can belong to, labelled "role - username". */
    private function agents()
    {
        return \App\Models\User::whereIn('role', ['manager', 'agent', 'client'])
            ->orderByRaw("array_position(array['manager','agent','client'], role)")
            ->orderBy('username')
            ->get(['id', 'username', 'role']);
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        $this->authorize('delete', $connection);

        $connection->delete();

        return back()->with('status', 'Connection deleted.');
    }

    public function stop(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $connection->update(['enabled' => false, 'state' => 'stopped']);
        $connection->log('stop', 'connection stopped by the panel');

        return back()->with('status', 'Connection stopped.');
    }

    public function restart(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $connection->update(['enabled' => true, 'state' => 'listening']);

        $connection->log('start', "starting {$connection->directionLabel()} connection \"{$connection->name}\"");

        if ($connection->mode === 'server') {
            $connection->log('listen', "listening on 0.0.0.0:{$connection->port} — waiting for provider bind");
        } else {
            $connection->log('bind', "dialling out to {$connection->host}:{$connection->port}");
        }

        return back()->with('status', 'Connection restarted.');
    }

    public function sendTest(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        ActivityLog::record(auth()->id(), 'smpp:send-test', "Test SMS queued on {$connection->name}");

        return back()->with('status', 'Test SMS queued.');
    }

    /** The send page's test form: the connection comes from a select. */
    public function sendTestForm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'connection_id' => ['required', 'integer', 'exists:connections,id'],
            'cli' => ['nullable', 'string', 'max:64'],
            'destination' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:160'],
        ]);

        $connection = Connection::findOrFail($data['connection_id']);
        $this->authorize('update', $connection);

        ActivityLog::record(
            auth()->id(),
            'smpp:send-test',
            "Test SMS to {$data['destination']} via {$connection->name}"
        );

        return back()->with('status', "Test SMS to {$data['destination']} queued on {$connection->name}.");
    }
}
