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
            'connections' => Connection::where('kind', 'smpp_receive')->orderBy('id')->get(),
        ]);
    }

    public function sendIndex(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.smpp.send', [
            'connections' => Connection::where('kind', 'smpp_send')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Connection::class);

        $data = $request->validate([
            'kind' => ['required', 'in:smpp_receive,smpp_send'],
            'name' => ['required', 'string', 'max:120'],
            'mode' => ['required', 'in:server,client'],
            'host' => ['nullable', 'string', 'max:190'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'system_id' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:64'],
            'bind_type' => ['nullable', 'in:transceiver,receiver,transmitter'],
        ]);

        Connection::create($data + [
            'enabled' => true,
            'state' => $data['mode'] === 'server' ? 'listening' : 'stopped',
        ]);

        return back()->with('status', 'Connection created.');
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

        return back()->with('status', 'Connection stopped.');
    }

    public function restart(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $connection->update(['enabled' => true, 'state' => 'listening']);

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
