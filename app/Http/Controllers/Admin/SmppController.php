<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SmppController extends Controller
{
    public function index(): View
    {
        return view('admin.smpp.index', ['connections' => Connection::where('type', 'smpp')->get()]);
    }

    public function stop(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);
        $connection->update(['active' => false]);
        return back()->with('status', 'Connection stopped.');
    }

    public function restart(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);
        $connection->update(['active' => true]);
        return back()->with('status', 'Connection restarted.');
    }

    public function sendTest(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);
        // TODO: dispatch test SMS job
        return back()->with('status', 'Test SMS queued.');
    }
}
