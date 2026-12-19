<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>SMPP</title>@vite(['resources/css/app.css'])</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-4xl p-6">
<h1 class="mb-6 text-3xl font-bold">SMPP Connections</h1>
@foreach ($connections as $c)
<div class="mb-4 rounded bg-white p-4 ring-1 ring-slate-200">
<p class="font-semibold">{{ $c->name }} - {{ $c->active ? '✓ Active' : '✗ Stopped' }}</p>
<div class="mt-2 flex gap-2">
@if ($c->active)
<form action="{{ route('admin.smpp.stop', $c) }}" method="POST" class="inline"><@csrf @method('POST') <button class="text-red-600">Stop</button></form>
@else
<form action="{{ route('admin.smpp.restart', $c) }}" method="POST" class="inline"><@csrf @method('POST') <button class="text-green-600">Restart</button></form>
@endif
<form action="{{ route('admin.smpp.sendTest', $c) }}" method="POST" class="inline"><@csrf <button class="text-blue-600">Test</button></form>
</div>
</div>
@endforeach
</div>
</body>
</html>
