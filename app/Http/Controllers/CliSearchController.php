<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Which ranges a given sender has been running on in the last 24 hours.
 *
 * Deliberately NOT account-scoped: the whole point is to see where a sender
 * is live across the platform, including ranges the viewer does not hold.
 * It exposes range names and timings only, never the message bodies or who
 * earns from them, so there is nothing here to attribute to another account.
 */
class CliSearchController extends Controller
{
    /** The reference panel caps the list at the 200 most recently seen ranges. */
    private const CAP = 200;

    private const WINDOW_HOURS = 24;

    public function index(Request $request): View
    {
        $request->validate([
            'cli' => ['nullable', 'string', 'max:64'],
            'message' => ['nullable', 'string', 'max:160'],
        ]);

        $cli = trim((string) $request->input('cli'));
        $perPage = in_array((int) $request->input('per_page'), [25, 50, 100], true)
            ? (int) $request->input('per_page')
            : 25;

        $rows = $cli === '' ? collect() : $this->ranges($cli, trim((string) $request->input('message')));

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('cli-search.index', [
            'cli' => $cli,
            'perPage' => $perPage,
            'searched' => $cli !== '',
            'capped' => $rows->count() >= self::CAP,
            'rows' => new LengthAwarePaginator(
                $rows->forPage($page, $perPage)->values(),
                $rows->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            ),
        ]);
    }

    /**
     * Ranges this exact sender was seen on, most recent first.
     *
     * The sender must match in full (case ignored) rather than by prefix:
     * a partial match would pull in unrelated senders and make the answer
     * useless for deciding whether a route is live.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function ranges(string $cli, string $message): \Illuminate\Support\Collection
    {
        return SmsMessage::query()
            ->join('number_ranges', 'number_ranges.id', '=', 'sms_messages.range_id')
            ->where('sms_messages.received_at', '>=', now()->subHours(self::WINDOW_HOURS))
            ->whereRaw('lower(sms_messages.cli) = ?', [mb_strtolower($cli)])
            ->when($message !== '', fn ($w) => $w->where('sms_messages.message', 'ilike', '%' . $message . '%'))
            ->groupBy('number_ranges.id', 'number_ranges.name')
            ->select([
                'number_ranges.name as range_name',
                DB::raw('max(sms_messages.received_at) as last_seen'),
                DB::raw('count(*) as hits'),
            ])
            ->orderByDesc(DB::raw('max(sms_messages.received_at)'))
            ->limit(self::CAP)
            ->get();
    }
}
