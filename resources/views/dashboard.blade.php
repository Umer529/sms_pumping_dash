@extends('layouts.zenix')

@section('title', 'Dashboard')

@push('styles')
    <style>
        .shortcuts { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 16px; margin-bottom: 18px; }
        .shortcuts a { background: var(--surface); border: 1px solid var(--line); border-radius: 12px;
            text-align: center; padding: 22px 10px; font-weight: 600; color: var(--ink-2); box-shadow: var(--shadow); }
        .shortcuts a:hover { box-shadow: 0 2px 6px rgba(0,0,0,.12); }
        .shortcuts .ico { display: block; margin: 0 auto 10px; color: var(--brand); }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px; margin-bottom: 18px; }
        .stat { background: #f4f6f8; border: 1px solid #d8dee4; border-radius: 3px; padding: 14px 18px; }
        .stat .label { color: #555; font-weight: 600; }
        .stat .value { color: #1b5e9e; font-size: 20px; font-weight: 700; margin-top: 4px; }

        .zx-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        @media (max-width: 1000px) { .zx-row { grid-template-columns: 1fr; } }
        .panel { background: #fff; border: 1px solid #d8dee4; border-radius: 3px; }
        .panel .head { background: #f4f6f8; border-bottom: 1px solid #d8dee4; padding: 12px 16px;
            font-weight: 700; text-transform: uppercase; font-size: 13px; }
        .panel table { width: 100%; border-collapse: collapse; }
        .panel th, .panel td { padding: 10px 16px; text-align: left; border-bottom: 1px solid #e6ebf0; }
        .panel th { font-weight: 700; }
        .panel tr:last-child td { border-bottom: none; }
        .panel td.num { font-weight: 600; }

        .badge { display: inline-block; padding: 3px 10px; border-radius: 3px; color: #fff;
            font-size: 11px; font-weight: 700; }
        .badge.delivered { background: #3f9c35; }
        .badge.rejected { background: #d9534f; }
        .badge.failed { background: #777; }

        .zx-empty { padding: 16px; color: #888; }
    </style>
@endpush

@section('content')
    <div class="shortcuts">
        <a href="{{ route('numbers.index') }}"><x-icon name="phone" size="34" class="ico" />Numbers</a>
        @if ($user->isAdmin())
            <a href="{{ route('admin.ranges.index') }}"><x-icon name="assessment" size="34" class="ico" />Ranges</a>
            <a href="{{ route('admin.agents.index') }}"><x-icon name="people" size="34" class="ico" />Agents</a>
            <a href="{{ route('admin.sms.summary') }}"><x-icon name="inbox" size="34" class="ico" />SMS Stats</a>
            <a href="{{ route('admin.smpp.index') }}"><x-icon name="antenna" size="34" class="ico" />SMPP</a>
            <a href="{{ route('admin.settings.edit') }}"><x-icon name="settings" size="34" class="ico" />Settings</a>
        @elseif ($user->hasRole('manager'))
            <a href="{{ route('allocate.index') }}"><x-icon name="mail" size="34" class="ico" />Allocate</a>
            <a href="{{ route('payouts.index') }}"><x-icon name="payments" size="34" class="ico" />Payout</a>
        @elseif ($user->hasRole('agent'))
            <a href="{{ route('request-numbers.index') }}"><x-icon name="phone" size="34" class="ico" />Request Numbers</a>
            <a href="{{ route('payouts.index') }}"><x-icon name="payments" size="34" class="ico" />Payout</a>
        @endif
        @if ($user->hasRole('agent', 'manager', 'client'))
            <a href="{{ route('my-sms.index') }}"><x-icon name="inbox" size="34" class="ico" />My SMS</a>
        @endif
    </div>

    @if ($news->isNotEmpty())
        <div class="panel" style="margin-bottom:18px">
            <div class="head">News &amp; Updates</div>
            <table>
                @foreach ($news as $item)
                    <tr>
                        <td style="width:150px;white-space:nowrap;color:#8a9099">{{ $item->created_at?->format('Y-m-d H:i') }}</td>
                        <td><strong>{{ $item->headline }}</strong><br>{{ $item->body }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="stats">
        <div class="stat"><div class="label">Today SMS</div><div class="value">{{ number_format($todaySms) }}</div></div>
        <div class="stat"><div class="label">Last 7 Day SMS</div><div class="value">{{ number_format($weekSms) }}</div></div>
        <div class="stat"><div class="label">Last 30 Day SMS</div><div class="value">{{ number_format($monthSms) }}</div></div>
    </div>

    @if ($user->isAdmin())
        <div class="zx-row">
            <div class="panel">
                <div class="head">Accounts</div>
                <table>
                    <tr><td>Agent accounts</td><td class="num">{{ $agentAccounts }}</td></tr>
                    <tr><td>Client accounts</td><td class="num">{{ $clientAccounts }}</td></tr>
                    <tr><td>Test accounts</td><td class="num">{{ $testAccounts }}</td></tr>
                </table>
            </div>
            <div class="panel">
                <div class="head">Connectivity</div>
                <table>
                    <tr><td>SMPP up</td><td class="num">{{ $smppUp }}</td></tr>
                    <tr><td>HTTP enabled</td><td class="num">{{ $httpEnabled }}</td></tr>
                    <tr><td>Total SMS</td><td class="num">{{ number_format($totalSms) }}</td></tr>
                </table>
            </div>
        </div>
    @endif

    <div class="zx-row">
        @if ($user->isAdmin())
            <div class="panel">
                <div class="head">Top Agents (30 days)</div>
                @if ($topAgents->isEmpty())
                    <div class="zx-empty">No SMS recorded in the last 30 days.</div>
                @else
                    <table>
                        <tr><th>Agent</th><th>SMS</th><th>Payout</th></tr>
                        @foreach ($topAgents as $row)
                            <tr>
                                <td>{{ $row->username }}</td>
                                <td>{{ number_format($row->sms) }}</td>
                                <td>$ {{ number_format($row->payout, 2) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>
        @endif
        <div class="panel">
            <div class="head">
                <span>Latest SMS</span>
                @if ($user->isAdmin())
                    <a class="zx-btn gray" href="{{ route('admin.sms.details') }}">View all</a>
                @endif
            </div>
            @if ($latestSms->isEmpty())
                <div class="zx-empty">No messages yet.</div>
            @else
                <table>
                    <tr><th>Date</th><th>Number</th><th>CLI</th><th>Agent</th><th>Status</th></tr>
                    @foreach ($latestSms as $msg)
                        <tr>
                            <td>{{ $msg->received_at->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $msg->msisdn }}</td>
                            <td>{{ $msg->cli ?? '-' }}</td>
                            <td>{{ $agentNames[$msg->agent_id] ?? '-' }}</td>
                            <td><span class="badge {{ $msg->status }}">{{ strtoupper($msg->status) }}</span></td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    </div>
@endsection
