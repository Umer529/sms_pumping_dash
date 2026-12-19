<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>SMPP</title>@vite(['resources/css/app.css'])</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-4xl p-6">
<h1 class="mb-6 text-3xl font-bold">SMPP Connections</h1>
@if (session('status'))
    <div class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700 ring-1 ring-green-200">{{ session('status') }}</div>
@endif
@forelse ($connections as $c)
<div class="mb-4 rounded bg-white p-4 ring-1 ring-slate-200">
<p class="font-semibold">{{ $c->name }} — {{ $c->enabled ? '✓ ' . ucfirst($c->state) : '✗ Stopped' }}</p>
<div class="mt-2 flex gap-3 text-sm">
@if ($c->enabled)
<form action="{{ route('admin.smpp.stop', $c) }}" method="POST" class="inline">@csrf<button class="text-red-600 hover:underline">Stop</button></form>
@else
<form action="{{ route('admin.smpp.restart', $c) }}" method="POST" class="inline">@csrf<button class="text-green-600 hover:underline">Restart</button></form>
@endif
<form action="{{ route('admin.smpp.sendTest', $c) }}" method="POST" class="inline">@csrf<button class="text-blue-600 hover:underline">Send test SMS</button></form>
</div>
</div>
@empty
<p class="text-sm text-slate-500">No SMPP connections configured.</p>
@endforelse
</div>
</body>
</html>
