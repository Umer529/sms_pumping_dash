<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ZENIX | @yield('title')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: #e8edf2; font-size: 14px; color: #333; }
        .zx-frame a { text-decoration: none; color: inherit; }

        /* Fixed sidebar: stays put while the content scrolls */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 250px; overflow-y: auto;
            background: #16486e; color: #cfe2f1; z-index: 10; }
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
        .sidebar nav details a.active { background: #ffffff; color: #16486e; }
        .sidebar nav details a:hover:not(.active) { background: #1d5a85; }
        .sidebar nav .icon { display: inline-block; width: 22px; }

        .main { margin-left: 250px; min-width: 0; }
        .topbar { background: linear-gradient(#2a7cc3, #1b5e9e); color: #fff; display: flex;
            justify-content: space-between; align-items: center; padding: 10px 20px; }
        .topbar .logo { font-size: 26px; font-weight: 800; font-style: italic; letter-spacing: 1px; }
        .topbar .logo span { color: #ffd700; }
        .topbar .user { display: flex; align-items: center; gap: 14px; }
        .topbar .user form button { background: none; border: 1px solid rgba(255,255,255,.6); color: #fff;
            padding: 4px 12px; border-radius: 3px; cursor: pointer; }
        .topbar .user form button:hover { background: rgba(255,255,255,.15); }

        .zx-content { padding: 18px; }
        .breadcrumb { background: #fff; border: 1px solid #d8dee4; border-radius: 3px;
            padding: 10px 16px; margin-bottom: 18px; color: #777; }
        .breadcrumb a { color: #2a7cc3; }
    </style>
    @stack('styles')
</head>
<body>
@php($zxUser = auth()->user())
<div class="zx-frame">
    <aside class="sidebar">
        <div class="welcome">
            <div class="who">Welcome {{ $zxUser->username }}</div>
            <div class="panel-name">{{ ucfirst($zxUser->role) }} Panel</div>
            <div class="clock">{{ now()->format('Y-m-d H:i:s') }}</div>
        </div>
        <nav>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="icon">&#128200;</span>Dashboard</a>
            <details open>
                <summary><span class="icon">&#128241;</span>SMS Module</summary>
                <a href="{{ route('numbers.index') }}" class="{{ request()->routeIs('numbers.*') ? 'active' : '' }}">Numbers</a>
                <a href="{{ route('allocate.index') }}" class="{{ request()->routeIs('allocate.*') ? 'active' : '' }}">Allocate</a>
                @if ($zxUser->hasRole('manager', 'admin'))
                    <a href="{{ route('unassign.index') }}" class="{{ request()->routeIs('unassign.*') ? 'active' : '' }}">Unassign</a>
                @endif
            </details>
            @if ($zxUser->isAdmin())
                <details {{ request()->routeIs('admin.ranges.*', 'admin.pool.*') ? 'open' : '' }}>
                    <summary><span class="icon">&#128202;</span>Number Pool</summary>
                    <a href="{{ route('admin.ranges.index') }}" class="{{ request()->routeIs('admin.ranges.*') ? 'active' : '' }}">Number Ranges</a>
                    <a href="{{ route('admin.pool.index') }}" class="{{ request()->routeIs('admin.pool.*') ? 'active' : '' }}">Pool Import</a>
                </details>
                <details {{ request()->routeIs('admin.smpp.*') ? 'open' : '' }}>
                    <summary><span class="icon">&#128225;</span>SMPP Module</summary>
                    <a href="{{ route('admin.smpp.index') }}" class="{{ request()->routeIs('admin.smpp.*') ? 'active' : '' }}">Connections</a>
                </details>
                <details {{ request()->routeIs('admin.http-receive.*', 'admin.http-send.*', 'admin.crapi.*') ? 'open' : '' }}>
                    <summary><span class="icon">&#127760;</span>HTTP Module</summary>
                    <a href="{{ route('admin.http-receive.index') }}" class="{{ request()->routeIs('admin.http-receive.*') ? 'active' : '' }}">HTTP Receive</a>
                    <a href="{{ route('admin.http-send.index') }}" class="{{ request()->routeIs('admin.http-send.*') ? 'active' : '' }}">HTTP Send</a>
                    <a href="{{ route('admin.crapi.index') }}" class="{{ request()->routeIs('admin.crapi.*') ? 'active' : '' }}">CR API</a>
                </details>
                <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <span class="icon">&#9881;</span>Settings</a>
            @endif
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="logo">ZENIX<span>SMS</span></div>
            <div class="user">
                <span>{{ $zxUser->username }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
        </header>

        <div class="zx-content">
            <div class="breadcrumb"><a href="{{ route('dashboard') }}">Home</a> &raquo; @yield('title')</div>
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
