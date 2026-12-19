<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | Allocate Numbers</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-2xl p-6">
    <h1 class="mb-6 text-3xl font-bold text-slate-800">Allocate Numbers</h1>

    @if (session('status'))
        <div class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700 ring-1 ring-green-200">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700 ring-1 ring-red-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('allocate.store') }}" method="POST" class="space-y-6 rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200">
        @csrf

        <div>
            <label for="range_id" class="block text-sm font-medium text-slate-600">Select Range</label>
            <select name="range_id" id="range_id" class="mt-2 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" required>
                <option value="">Choose a range...</option>
                @foreach ($ranges as $range)
                    <option value="{{ $range->id }}" {{ old('range_id') == $range->id ? 'selected' : '' }}>
                        {{ $range->country_code }}-{{ $range->prefix }}
                        ({{ $range->name }})
                        — Daily: {{ $range->daily_limit }}, Weekly: {{ $range->weekly_limit }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="count" class="block text-sm font-medium text-slate-600">Numbers to Request</label>
            <input type="number" name="count" id="count" class="mt-2 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"
                value="{{ old('count', 1) }}" min="1" max="1000" required>
            <p class="mt-1 text-xs text-slate-500">Max 1,000 per request</p>
        </div>

        <button type="submit" class="w-full rounded-md bg-teal-600 px-4 py-2 font-semibold text-white hover:bg-teal-700">
            Allocate
        </button>
    </form>

    <div class="mt-6 rounded-lg bg-slate-50 p-4 ring-1 ring-slate-200">
        <h2 class="mb-2 font-semibold text-slate-700">About Allocation</h2>
        <ul class="space-y-1 text-sm text-slate-600">
            <li>• Numbers are assigned instantly up to range daily limits</li>
            <li>• Weekly agent limits apply globally across all ranges</li>
            <li>• If unavailable, partial allocation is recorded</li>
            <li>• Lock-free allocation ensures zero duplicates under concurrency</li>
        </ul>
    </div>
</div>
</body>
</html>
