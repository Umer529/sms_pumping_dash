<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ZENIX | Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-7xl p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">ZENIX Dashboard</h1>
        <div class="flex items-center gap-4">
            <span class="text-gray-600">{{ $user->name }} ({{ $user->role }})</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-red-600 hover:underline">Log out</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <a href="{{ route('numbers.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
            <h2 class="text-lg font-semibold mb-1">Numbers</h2>
            <p class="text-sm text-gray-500">View, export and manage your allocated numbers.</p>
        </a>
        <a href="{{ route('allocate.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
            <h2 class="text-lg font-semibold mb-1">Allocate</h2>
            <p class="text-sm text-gray-500">Request numbers from a range.</p>
        </a>
        @if ($user->hasRole('manager', 'admin'))
            <a href="{{ route('unassign.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">Unassign</h2>
                <p class="text-sm text-gray-500">Release numbers back to the free pool.</p>
            </a>
        @endif
    </div>

    @if ($user->isAdmin())
        <h2 class="text-xl font-bold mt-8 mb-4">Administration</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.ranges.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">Number Ranges</h2>
                <p class="text-sm text-gray-500">Prefixes, rates and limits.</p>
            </a>
            <a href="{{ route('admin.pool.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">Pool Import</h2>
                <p class="text-sm text-gray-500">Import MSISDNs into a range.</p>
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">Settings</h2>
                <p class="text-sm text-gray-500">Platform configuration.</p>
            </a>
            <a href="{{ route('admin.http-receive.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">HTTP Receive</h2>
                <p class="text-sm text-gray-500">Inbound HTTP connections.</p>
            </a>
            <a href="{{ route('admin.smpp.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">SMPP</h2>
                <p class="text-sm text-gray-500">SMPP binds and test sends.</p>
            </a>
            <a href="{{ route('admin.http-send.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">HTTP Send</h2>
                <p class="text-sm text-gray-500">Outbound HTTP connections.</p>
            </a>
            <a href="{{ route('admin.crapi.index') }}" class="bg-white rounded shadow p-5 hover:shadow-md">
                <h2 class="text-lg font-semibold mb-1">CR API</h2>
                <p class="text-sm text-gray-500">Polling connections.</p>
            </a>
        </div>
    @endif
</div>
</body>
</html>
