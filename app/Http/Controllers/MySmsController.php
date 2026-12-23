<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\SmsMessage;
use App\Support\AccountContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The own-traffic SMS report for everyone who is not an admin.
 *
 * Agents, managers and clients hold numbers but had no way to read the SMS
 * that landed on them; the admin report is role-gated. Visibility comes from
 * AccountContext, the same source the dashboard uses, so a client sees only
 * its own rows and a manager its whole subtree. Each role sees the payout
 * column that is its own and no other.
 */
class MySmsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $payoutColumn = match ($user->role) {
            'manager' => 'manager_payout',
            'agent' => 'agent_payout',
            'client' => 'client_payout',
            default => null,
        };

        $query = app(AccountContext::class)
            ->constrain(SmsMessage::query(), ['manager_id', 'agent_id', 'client_id'])
            ->leftJoin('number_ranges', 'number_ranges.id', '=', 'sms_messages.range_id')
            ->when($request->filled('from'), fn ($w) => $w->where('received_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($w) => $w->where('received_at', '<=', $request->date('to')?->endOfDay()))
            ->when($request->filled('number'), fn ($w) => $w->where('msisdn', 'like', '%' . $request->number . '%'))
            ->when($request->filled('cli'), fn ($w) => $w->where('cli', 'ilike', '%' . $request->cli . '%'))
            ->when(
                in_array($request->status, ['delivered', 'rejected', 'failed'], true),
                fn ($w) => $w->where('sms_messages.status', $request->status)
            );

        $perPage = (int) $request->input('per_page', Setting::get('per_page', '25'));
        $perPage = in_array($perPage, [25, 50, 100, 500, 1000, 10000], true) ? $perPage : 25;

        $rows = (clone $query)
            ->select([
                'sms_messages.id', 'sms_messages.received_at', 'sms_messages.msisdn', 'sms_messages.cli',
                'sms_messages.message', 'sms_messages.source', 'sms_messages.status', 'sms_messages.currency',
                'number_ranges.name as range_name',
            ])
            ->when($payoutColumn, fn ($w) => $w->addSelect('sms_messages.' . $payoutColumn . ' as own_payout'))
            ->orderByDesc('sms_messages.received_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('my-sms.index', [
            'rows' => $rows,
            'payoutColumn' => $payoutColumn,
            'ownPayout' => $payoutColumn
                ? (float) (clone $query)->sum('sms_messages.' . $payoutColumn)
                : null,
            'totalSms' => $rows->total(),
            'from' => $request->input('from', ''),
            'to' => $request->input('to', ''),
            'perPage' => $perPage,
        ]);
    }
}
