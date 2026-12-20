<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Smpp\Engine;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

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

        // The send cursor belongs to the daemon; an edit must not rewind or skip it.
        if (isset($connection->headers['cursor'])) {
            $attributes['headers']['cursor'] = $connection->headers['cursor'];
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
            // Server mode listens on a port the smpp container publishes (docker-compose: 2775-2799).
            'port' => ['required', 'integer', $request->input('mode') === 'server' ? 'between:2775,2799' : 'between:1,65535'],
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

        // A new stamp changes the connection's settings fingerprint, so the
        // daemon drops and rebuilds the link on its next pass (within 5s).
        $connection->update([
            'enabled' => true,
            'headers' => array_merge($connection->headers ?? [], ['restart' => now()->toIso8601String()]),
        ]);

        $connection->log('start', "restart of \"{$connection->name}\" requested from the panel");

        return back()->with('status', 'Restart requested; the gateway picks it up within a few seconds.');
    }

    /** The send page's test form: queued for the daemon, which sends it on the next bound link. */
    public function sendTestForm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'connection_id' => ['required', 'integer', Rule::exists('connections', 'id')->whereIn('kind', ['smpp_receive', 'smpp_send'])],
            'cli' => ['nullable', 'string', 'max:20'],
            'destination' => ['required', 'regex:/^\+?\d{5,20}$/'],
            'message' => ['required', 'string', 'max:160'],
        ]);

        $connection = Connection::findOrFail($data['connection_id']);
        $this->authorize('update', $connection);

        if (! $connection->enabled) {
            return back()->withErrors(['connection_id' => "{$connection->name} is stopped; restart it first."])->withInput();
        }

        $key = Engine::TEST_KEY . $connection->id;
        $queue = Cache::get($key, []);
        $queue[] = ['cli' => $data['cli'] ?? '', 'destination' => ltrim($data['destination'], '+'), 'message' => $data['message']];
        Cache::put($key, array_slice($queue, -20), now()->addMinutes(10));

        ActivityLog::record(auth()->id(), 'smpp:send-test', "Test SMS to {$data['destination']} via {$connection->name}");

        return back()->with('status', "Test SMS to {$data['destination']} queued on {$connection->name}. "
            . ($connection->state === 'bound' ? 'It goes out within a second.' : 'It goes out once the link is bound.'));
    }
}
