<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use App\Models\ConnectionLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One connection's event log: binds, listens, stops, MO traffic and errors.
 * Read-only apart from Clear log, which wipes this connection's lines only.
 */
class SmppLogController extends Controller
{
    private const SHOW = [100, 200, 500, 1000, 2000];

    public function show(Request $request, Connection $connection): View
    {
        $this->authorize('viewAny', Connection::class);

        $level = $request->input('level');
        $search = trim((string) $request->input('q', ''));
        $show = (int) $request->input('show', 100);
        $show = in_array($show, self::SHOW, true) ? $show : 100;

        $logs = $connection->logs()->orderByDesc('created_at')->orderByDesc('id');

        if (in_array($level, ConnectionLog::LEVELS, true)) {
            $logs->where('level', $level);
        }

        if ($search !== '') {
            $logs->where(function ($q) use ($search) {
                $q->where('message', 'ilike', '%' . $search . '%')
                    ->orWhere('event', 'ilike', '%' . $search . '%')
                    ->orWhere('remote_ip', 'ilike', '%' . $search . '%');
            });
        }

        return view('admin.smpp.log', [
            'connection' => $connection->loadMissing('owner:id,username'),
            'logs' => $logs->limit($show)->get(),
            'level' => $level,
            'q' => $search,
            'show' => $show,
            'shows' => self::SHOW,
        ]);
    }

    public function clear(Connection $connection): RedirectResponse
    {
        $this->authorize('update', $connection);

        $removed = $connection->logs()->delete();
        $connection->log('clear', "log cleared from the panel ({$removed} line(s) removed)");

        return back()->with('status', 'Log cleared.');
    }
}
