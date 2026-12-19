<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | Ranges</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-7xl p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Number Ranges</h1>
        @can('create', App\Models\NumberRange::class)
            <a href="{{ route('admin.ranges.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">
                Add Range
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
            <thead class="bg-gray-100">
                <tr>
                    <th class="border border-gray-300 px-4 py-2 text-left">Country</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Prefix</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Operator</th>
                    <th colspan="9" class="border border-gray-300 px-4 py-2 text-left">Rates (SD / SW)</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Numbers</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Actions</th>
                </tr>
                <tr class="text-sm">
                    <th colspan="3"></th>
                    <th class="border border-gray-300 px-2 py-2">1/1</th>
                    <th class="border border-gray-300 px-2 py-2">7/1</th>
                    <th class="border border-gray-300 px-2 py-2">7/7</th>
                    <th class="border border-gray-300 px-2 py-2">15/15</th>
                    <th class="border border-gray-300 px-2 py-2">15/30</th>
                    <th class="border border-gray-300 px-2 py-2">30/15</th>
                    <th class="border border-gray-300 px-2 py-2">30/30</th>
                    <th class="border border-gray-300 px-2 py-2">30/45</th>
                    <th class="border border-gray-300 px-2 py-2">30/60</th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ranges as $range)
                    <tr class="hover:bg-gray-50">
                        <td class="border border-gray-300 px-4 py-2">{{ $range->country_code }}</td>
                        <td class="border border-gray-300 px-4 py-2">{{ $range->prefix }}</td>
                        <td class="border border-gray-300 px-4 py-2">{{ $range->operator }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_1_1 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_7_1 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_7_7 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_15_15 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_15_30 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_30_15 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_30_30 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_30_45 }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right text-sm">{{ $range->rate_30_60 }}</td>
                        <td class="border border-gray-300 px-4 py-2 text-center">
                            {{ $range->numbers_count ?? $range->numbers()->count() }}
                        </td>
                        <td class="border border-gray-300 px-4 py-2">
                            @can('update', $range)
                                <a href="{{ route('admin.ranges.edit', $range) }}" class="text-blue-600 hover:underline">Edit</a>
                            @endcan
                            @can('delete', $range)
                                <form action="{{ route('admin.ranges.destroy', $range) }}" method="POST" class="inline" onsubmit="return confirm('Delete this range?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="border border-gray-300 px-4 py-2 text-center text-gray-500">
                            No ranges yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
