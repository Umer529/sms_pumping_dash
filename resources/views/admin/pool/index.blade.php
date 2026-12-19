<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | Pool Import</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-4xl p-6">
    <h1 class="mb-6 text-3xl font-bold text-slate-800">Import Number Pool</h1>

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

    <form action="{{ route('admin.pool.store') }}" method="POST" class="space-y-6">
        @csrf

        <div>
            <label for="range_id" class="block text-sm font-medium text-slate-600">Select Range</label>
            <select name="range_id" id="range_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" required>
                <option value="">Choose a range...</option>
                @foreach ($ranges as $range)
                    <option value="{{ $range->id }}" {{ old('range_id') == $range->id ? 'selected' : '' }}>
                        {{ $range->country_code }}-{{ $range->prefix }} ({{ $range->name }})
                    </option>
                @endforeach
            </select>
        </div>

        <fieldset class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <legend class="px-1 text-sm font-medium text-slate-500">Input Formats</legend>
            <p class="mb-3 text-xs text-slate-500">Supported:</p>
            <ul class="mb-3 space-y-1 text-xs text-slate-600">
                <li><strong>Paste:</strong> One MSISDN per line</li>
                <li><strong>Range:</strong> 300123450000-300123450999 (from-to)</li>
                <li><strong>Prefix+Count:</strong> 300123450000:1000</li>
                <li><strong>CSV:</strong> Comma or newline separated</li>
            </ul>

            <label for="numbers" class="block text-sm font-medium text-slate-600">Numbers</label>
            <textarea name="numbers" id="numbers" rows="12" class="mt-2 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" placeholder="Paste numbers, ranges, or CSV data..." required>{{ old('numbers') }}</textarea>
        </fieldset>

        <button type="submit" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">
            Import Numbers
        </button>
    </form>
</div>
</body>
</html>
