<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | HTTP Receive</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-4xl p-6">
    <h1 class="mb-6 text-3xl font-bold text-slate-800">HTTP Provider Connections</h1>

    @if (session('status'))
        <div class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700 ring-1 ring-green-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-6 rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-4 font-semibold text-slate-700">Response Codes</h2>
        <ul class="space-y-2 text-sm text-slate-600">
            <li><strong>200:</strong> SMS accepted and queued</li>
            <li><strong>202:</strong> Webhook accepted but range not found (no-op)</li>
            <li><strong>403:</strong> IP not whitelisted or connection inactive</li>
        </ul>
    </div>

    <div class="space-y-6">
        @forelse ($connections as $conn)
            <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4 flex justify-between items-start">
                    <div>
                        <h3 class="font-semibold text-slate-800">{{ $conn->name }}</h3>
                        <p class="text-xs text-slate-500">{{ ucfirst($conn->kind) }} — {{ $conn->enabled ? '✓ Active' : '✗ Inactive' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button x-data="{ open: false }" @click="open = true" class="text-sm text-teal-600 hover:underline">Edit</button>
                        <form action="{{ route('admin.http-receive.destroy', $conn) }}" method="POST" class="inline" onsubmit="return confirm('Delete?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                        </form>
                    </div>
                </div>

                <div class="mb-3 space-y-1 text-xs text-slate-600">
                    <p><strong>IPs:</strong> <code class="bg-slate-50 px-1">{{ implode(', ', $conn->getIps()) }}</code></p>
                    <p><strong>Aliases:</strong></p>
                    <pre class="bg-slate-50 overflow-x-auto p-2 rounded text-xs">{{ json_encode($conn->field_map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No connections configured.</p>
        @endforelse
    </div>

    <div class="mt-8 rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-4 font-semibold text-slate-700">Example Alias Map</h2>
        <pre class="overflow-x-auto rounded bg-slate-50 p-3 text-xs text-slate-700">
{
  "zong": { "range_id": 1, "provider": "Zong" },
  "jazz": { "range_id": 2, "provider": "Jazz" },
  "telenor": { "range_id": 3, "provider": "Telenor" }
}</pre>
    </div>
</div>
</body>
</html>
