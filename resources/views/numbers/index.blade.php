<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | Numbers</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-7xl p-6">
    <div class="mb-6 flex justify-between items-center">
        <h1 class="text-3xl font-bold text-slate-800">Numbers</h1>
        <form action="{{ route('numbers.export') }}" method="POST" class="inline">
            @csrf
            <input type="hidden" name="range_id" value="{{ request('range_id') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="search" value="{{ request('search') }}">
            <button type="submit" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">
                Export CSV
            </button>
        </form>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700 ring-1 ring-green-200">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700 ring-1 ring-red-200">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="GET" class="mb-6 space-y-3 rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <div class="grid grid-cols-3 gap-4">
            <div>
                <label for="range_id" class="block text-sm font-medium text-slate-600">Range</label>
                <select name="range_id" id="range_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <option value="">All ranges</option>
                    @foreach ($ranges as $range)
                        <option value="{{ $range->id }}" {{ request('range_id') == $range->id ? 'selected' : '' }}>
                            {{ $range->country_code }}-{{ $range->prefix }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-slate-600">Status</label>
                <select name="status" id="status" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>
                            {{ ucfirst($s) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="search" class="block text-sm font-medium text-slate-600">Search MSISDN</label>
                <input type="text" name="search" id="search" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ request('search') }}">
            </div>
        </div>
        <button type="submit" class="text-sm font-semibold text-teal-600 hover:text-teal-700">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-lg shadow-sm ring-1 ring-slate-200">
        <table class="w-full border-collapse">
            <thead class="bg-slate-100">
                <tr>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">
                        <input type="checkbox" class="rounded">
                    </th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">MSISDN</th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">Range</th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">Status</th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">Agent</th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">Payout</th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">Term</th>
                    <th class="border-b border-slate-200 px-4 py-2 text-left text-sm font-semibold text-slate-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($numbers as $number)
                    <tr class="hover:bg-slate-50 {{ !$number->assigned_agent_id && !$number->assigned_client_id ? 'bg-slate-50' : '' }}">
                        <td class="px-4 py-2">
                            <input type="checkbox" class="rounded">
                        </td>
                        <td class="px-4 py-2 text-sm font-mono font-semibold">{{ $number->msisdn }}</td>
                        <td class="px-4 py-2 text-sm">{{ $number->range->country_code }}-{{ $number->range->prefix }}</td>
                        <td class="px-4 py-2 text-sm">
                            <span class="inline-flex items-center rounded-full {{ match($number->status) {
                                'free' => 'bg-gray-100 text-gray-700',
                                'test' => 'bg-blue-100 text-blue-700',
                                'assigned' => 'bg-green-100 text-green-700',
                                'in_use' => 'bg-yellow-100 text-yellow-700',
                                default => 'bg-gray-100 text-gray-700',
                            } }} px-3 py-1 text-xs font-semibold">
                                {{ ucfirst($number->status) }}
                                @if ($number->payment_term)
                                    <span class="ml-1">{{ $number->payment_term }}</span>
                                @endif
                            </span>
                        </td>
                        <td class="px-4 py-2 text-sm">{{ $number->agent?->username ?? '—' }}</td>
                        <td class="px-4 py-2 text-sm">{{ number_format($number->agent_payout, 4) }}</td>
                        <td class="px-4 py-2 text-sm">{{ $number->payment_term ?? '—' }}</td>
                        <td class="px-4 py-2 text-sm">
                            <div class="flex gap-2">
                                @can('update', $number)
                                    <form action="{{ route('numbers.toggleTest', $number) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-teal-600 hover:underline" title="Toggle test status">T</button>
                                    </form>
                                @endcan
                                @can('delete', $number)
                                    <form action="{{ route('numbers.destroy', $number) }}" method="POST" class="inline" onsubmit="return confirm('Delete this number?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">×</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">
                            No numbers found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $numbers->links() }}
    </div>
</div>
</body>
</html>
