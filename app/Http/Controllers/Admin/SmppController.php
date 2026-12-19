<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SmppController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Connection::class);

        return view('admin.smpp.index', [
            'connections' => Connection::where('kind', 'like', 'smpp%')->get(),
        ]);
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
}
