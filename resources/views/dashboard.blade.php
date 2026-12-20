<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ZENIX | Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; background: #e8edf2; font-size: 14px; color: #333; }
        a { text-decoration: none; color: inherit; }

        .layout { min-height: 100vh; }

        /* Fixed sidebar: stays put while the content scrolls */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 250px; overflow-y: auto;
            background: #16486e; color: #cfe2f1; }
        .sidebar .welcome { background: #f4f6f8; color: #333; text-align: center; padding: 16px 10px; }
        .sidebar .welcome .who { font-weight: 600; }
        .sidebar .welcome .panel-name { font-weight: 700; margin: 2px 0; }
        .sidebar .welcome .clock { font-size: 12px; color: #666; }
        .sidebar nav a, .sidebar nav summary { display: block; padding: 13px 18px; font-weight: 600;
            font-size: 13px; text-transform: uppercase; color: #e8f1f8; border-bottom: 1px solid #113a5a;
            cursor: pointer; list-style: none; position: relative; }
        .sidebar nav summary::-webkit-details-marker { display: none; }
        .sidebar nav summary::after { content: "\2935"; position: absolute; right: 16px; }
        .sidebar nav details[open] > summary::after { content: "\2934"; }
        .sidebar nav a.active { background: #ffffff; color: #16486e; }
        .sidebar nav a:hover:not(.active), .sidebar nav summary:hover { background: #1d5a85; }
        .sidebar nav details a { background: #0f3553; padding-left: 36px; text-transform: none;
            font-weight: 500; }
        .sidebar nav details a:hover { background: #1d5a85; }
        .sidebar nav .icon { display: inline-block; width: 22px; }

        /* Topbar */
        .main { margin-left: 250px; min-width: 0; }
        .topbar { background: linear-gradient(#2a7cc3, #1b5e9e); color: #fff; display: flex;
            justify-content: space-between; align-items: center; padding: 10px 20px; }
        .topbar .logo { font-size: 26px; font-weight: 800; font-style: italic; letter-spacing: 1px; }
        .topbar .logo span { color: #ffd700; }
        .topbar .user { display: flex; align-items: center; gap: 14px; }
        .topbar .user form button { background: none; border: 1px solid rgba(255,255,255,.6); color: #fff;
            padding: 4px 12px; border-radius: 3px; cursor: pointer; }
        .topbar .user form button:hover { background: rgba(255,255,255,.15); }

        .content { padding: 18px; }

        .breadcrumb { background: #fff; border: 1px solid #d8dee4; border-radius: 3px;
            padding: 10px 16px; margin-bottom: 18px; color: #777; }
        .breadcrumb a { color: #2a7cc3; }

        /* Shortcut cards */
        .shortcuts { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 16px; margin-bottom: 18px; }
        .shortcuts a { background: #fff; border: 1px solid #d8dee4; border-radius: 3px;
            text-align: center; padding: 22px 10px; font-weight: 600; color: #444; }
        .shortcuts a:hover { box-shadow: 0 2px 6px rgba(0,0,0,.12); }
        .shortcuts .ico { font-size: 34px; display: block; margin-bottom: 10px; }

        /* Stat boxes */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px; margin-bottom: 18px; }
        .stat { background: #f4f6f8; border: 1px solid #d8dee4; border-radius: 3px; padding: 14px 18px; }
        .stat .label { color: #555; font-weight: 600; }
        .stat .value { color: #1b5e9e; font-size: 20px; font-weight: 700; margin-top: 4px; }

        /* Panels */
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        @media (max-width: 1000px) { .row { grid-template-columns: 1fr; } }
        .panel { background: #fff; border: 1px solid #d8dee4; border-radius: 3px; }
        .panel .head { background: #f4f6f8; border-bottom: 1px solid #d8dee4; padding: 12px 16px;
            font-weight: 700; text-transform: uppercase; font-size: 13px; display: flex;
            justify-content: space-between; align-items: center; }
        .panel .head a { background: #2a7cc3; color: #fff; padding: 6px 14px; border-radius: 3px;
            font-size: 12px; text-transform: none; }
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

        .empty { padding: 16px; color: #888; }
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="welcome">
            <div class="who">Welcome {{ $user->username }}</div>
            <div class="panel-name">{{ ucfirst($user->role) }} Panel</div>
            <div class="clock">{{ now()->format('Y-m-d H:i:s') }}</div>
        </div>
        <nav>
            <a href="{{ route('dashboard') }}" class="active"><span class="icon">&#128200;</span>Dashboard</a>
            <details open>
                <summary><span class="icon">&#128241;</span>SMS Module</summary>
                <a href="{{ route('numbers.index') }}">Numbers</a>
                <a href="{{ route('allocate.index') }}">Allocate</a>
                @if ($user->hasRole('manager', 'admin'))
                    <a href="{{ route('unassign.index') }}">Unassign</a>
                @endif
            </details>
            @if ($user->isAdmin())
                <details>
                    <summary><span class="icon">&#128202;</span>Number Pool</summary>
                    <a href="{{ route('admin.ranges.index') }}">Number Ranges</a>
                    <a href="{{ route('admin.pool.index') }}">Pool Import</a>
                </details>
                <details>
                    <summary><span class="icon">&#128225;</span>SMPP Module</summary>
                    <a href="{{ route('admin.smpp.index') }}">Connections</a>
                </details>
                <details>
                    <summary><span class="icon">&#127760;</span>HTTP Module</summary>
                    <a href="{{ route('admin.http-receive.index') }}">HTTP Receive</a>
                    <a href="{{ route('admin.http-send.index') }}">HTTP Send</a>
                    <a href="{{ route('admin.crapi.index') }}">CR API</a>
                </details>
                <a href="{{ route('admin.settings.edit') }}"><span class="icon">&#9881;</span>Settings</a>
            @endif
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="logo">ZENIX<span>SMS</span></div>
            <div class="user">
                <span>{{ $user->username }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
        </header>

        <div class="content">
            <div class="breadcrumb"><a href="{{ route('dashboard') }}">Home</a> &raquo; Dashboard</div>

            <div class="shortcuts">
                <a href="{{ route('numbers.index') }}"><span class="ico">&#128241;</span>Numbers</a>
                @if ($user->isAdmin())
                    <a href="{{ route('admin.ranges.index') }}"><span class="ico">&#128202;</span>Ranges</a>
                    <a href="{{ route('admin.pool.index') }}"><span class="ico">&#128229;</span>Pool Import</a>
                    <a href="{{ route('admin.smpp.index') }}"><span class="ico">&#128225;</span>SMPP</a>
                    <a href="{{ route('admin.settings.edit') }}"><span class="ico">&#9881;</span>Settings</a>
                @else
                    <a href="{{ route('allocate.index') }}"><span class="ico">&#128230;</span>Allocate</a>
                @endif
            </div>

            <div class="stats">
                <div class="stat"><div class="label">Today SMS</div><div class="value">{{ number_format($todaySms) }}</div></div>
                <div class="stat"><div class="label">Last 7 Day SMS</div><div class="value">{{ number_format($weekSms) }}</div></div>
                <div class="stat"><div class="label">Last 30 Day SMS</div><div class="value">{{ number_format($monthSms) }}</div></div>
            </div>

            @if ($user->isAdmin())
                <div class="row">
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

            <div class="row">
                @if ($user->isAdmin())
                    <div class="panel">
                        <div class="head">Top Agents (30 days)</div>
                        @if ($topAgents->isEmpty())
                            <div class="empty">No SMS recorded in the last 30 days.</div>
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
                    <div class="head">Latest SMS</div>
                    @if ($latestSms->isEmpty())
                        <div class="empty">No messages yet.</div>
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
        </div>
    </div>
</div>
</body>
</html>
