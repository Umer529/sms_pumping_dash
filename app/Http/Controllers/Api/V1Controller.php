<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Number;
use App\Models\SmsMessage;
use App\Support\AccountContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Read-only REST API over the caller's own subtree: the same rows the panel
 * shows them. Every query goes through AccountContext, bound by the token
 * middleware, so nothing outside the caller's accounts can be reached.
 */
class V1Controller extends Controller
{
    /** Each role is shown its own payout column and no other. */
    private const PAYOUT = ['manager' => 'manager_payout', 'agent' => 'agent_payout', 'client' => 'client_payout'];

    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json(['data' => [
            'username' => $u->username,
            'role' => $u->role,
            'balance' => round($u->balance_cents / 100, 2),
        ]]);
    }

    public function numbers(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:assigned,in_use,test'],
            'number' => ['nullable', 'regex:/^\d{1,20}$/'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $page = Number::with(['range:id,name,country_code,country_name', 'client:id,username'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('number'), fn ($q) => $q->where('msisdn', 'like', $request->number . '%'))
            ->orderBy('msisdn')
            ->paginate((int) $request->input('per_page', 100));

        $isClient = $request->user()->role === 'client';

        return $this->paged($page, fn (Number $n) => array_filter([
            'number' => $n->msisdn,
            'range' => $n->range?->name,
            'country' => $n->range?->country_name,
            'status' => $n->status,
            'payment_term' => $n->payment_term,
            'allocated_at' => $n->allocated_at?->toIso8601String(),
            'client' => $isClient ? null : $n->client?->username,
        ], fn ($v) => $v !== null));
    }

    public function sms(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);
        $request->validate([
            'number' => ['nullable', 'regex:/^\d{1,20}$/'],
            'cli' => ['nullable', 'string', 'max:64'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        $payout = self::PAYOUT[$request->user()->role] ?? null;

        $page = app(AccountContext::class)
            ->constrain(SmsMessage::query(), ['manager_id', 'agent_id', 'client_id'])
            ->leftJoin('number_ranges', 'number_ranges.id', '=', 'sms_messages.range_id')
            ->whereBetween('received_at', [$from, $to])
            ->when($request->filled('number'), fn ($q) => $q->where('msisdn', 'like', $request->number . '%'))
            ->when($request->filled('cli'), fn ($q) => $q->where('cli', 'ilike', $request->cli))
            ->select(['sms_messages.id', 'sms_messages.received_at', 'sms_messages.msisdn', 'sms_messages.cli',
                'sms_messages.message', 'sms_messages.status', 'sms_messages.currency', 'number_ranges.name as range_name'])
            ->when($payout, fn ($q) => $q->addSelect("sms_messages.{$payout} as payout"))
            ->orderByDesc('received_at')->orderByDesc('sms_messages.id')
            ->paginate((int) $request->input('per_page', 100));

        return $this->paged($page, fn ($r) => array_filter([
            'id' => $r->id,
            'received_at' => Carbon::parse($r->received_at)->toIso8601String(),
            'number' => $r->msisdn,
            'cli' => $r->cli,
            'message' => $r->message,
            'range' => $r->range_name,
            'status' => $r->status,
            'payout' => $payout ? round((float) $r->payout, 4) : null,
            'currency' => $payout ? $r->currency : null,
        ], fn ($v) => $v !== null));
    }

    public function stats(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);
        $payout = self::PAYOUT[$request->user()->role] ?? null;

        $days = app(AccountContext::class)
            ->constrain(SmsMessage::query(), ['manager_id', 'agent_id', 'client_id'])
            ->whereBetween('received_at', [$from, $to])
            ->selectRaw('date(received_at) as day, count(*) as sms')
            ->selectRaw("count(*) filter (where status = 'delivered') as delivered")
            ->when($payout, fn ($q) => $q->selectRaw("coalesce(sum({$payout}), 0) as earnings"))
            ->groupByRaw('date(received_at)')
            ->orderBy('day')
            ->get()
            ->map(fn ($d) => array_filter([
                'date' => (string) $d->day,
                'sms' => (int) $d->sms,
                'delivered' => (int) $d->delivered,
                'earnings' => $payout ? round((float) $d->earnings, 4) : null,
            ], fn ($v) => $v !== null));

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => array_filter([
                'sms' => $days->sum('sms'),
                'delivered' => $days->sum('delivered'),
                'earnings' => $payout ? round($days->sum('earnings'), 4) : null,
            ], fn ($v) => $v !== null),
            'days' => $days->values(),
        ]);
    }

    /** from/to as Y-m-d, default today; at most 31 days so one call stays cheap. */
    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : $to->copy()->startOfDay();

        abort_if($from->diffInDays($to) > 31, 422, 'The period may span at most 31 days.');

        return [$from, $to];
    }

    private function paged($page, callable $map): JsonResponse
    {
        return response()->json([
            'data' => collect($page->items())->map($map)->values(),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }
}
