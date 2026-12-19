<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | {{ $range ? 'Edit Range' : 'Create Range' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-4xl p-6">
    <h1 class="text-3xl font-bold mb-6">
        {{ $range ? 'Edit Range' : 'Create Range' }}
    </h1>

    @if ($errors->any())
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $range ? route('admin.ranges.update', $range) : route('admin.ranges.store') }}" method="POST" class="space-y-6">
        @csrf
        @if ($range)
            @method('PUT')
        @endif

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="name" class="block font-semibold mb-2">Name</label>
                <input type="text" name="name" id="name" class="w-full border px-3 py-2 rounded"
                    value="{{ old('name', $range?->name) }}" required>
            </div>
            <div>
                <label for="country_code" class="block font-semibold mb-2">Country Code</label>
                <input type="text" name="country_code" id="country_code" class="w-full border px-3 py-2 rounded"
                    value="{{ old('country_code', $range?->country_code) }}" maxlength="2" required>
            </div>
            <div>
                <label for="country_name" class="block font-semibold mb-2">Country Name</label>
                <input type="text" name="country_name" id="country_name" class="w-full border px-3 py-2 rounded"
                    value="{{ old('country_name', $range?->country_name) }}" required>
            </div>
            <div>
                <label for="operator" class="block font-semibold mb-2">Operator</label>
                <input type="text" name="operator" id="operator" class="w-full border px-3 py-2 rounded"
                    value="{{ old('operator', $range?->operator) }}">
            </div>
            <div>
                <label for="prefix" class="block font-semibold mb-2">Prefix</label>
                <input type="text" name="prefix" id="prefix" class="w-full border px-3 py-2 rounded"
                    value="{{ old('prefix', $range?->prefix) }}" required>
            </div>
            <div>
                <label for="currency" class="block font-semibold mb-2">Currency</label>
                <input type="text" name="currency" id="currency" class="w-full border px-3 py-2 rounded"
                    value="{{ old('currency', $range?->currency ?? 'USD') }}" maxlength="3" required>
            </div>
            <div>
                <label for="billing_cycle" class="block font-semibold mb-2">Billing Cycle</label>
                <select name="billing_cycle" id="billing_cycle" class="w-full border px-3 py-2 rounded" required>
                    <option value="daily" {{ old('billing_cycle', $range?->billing_cycle) === 'daily' ? 'selected' : '' }}>Daily</option>
                    <option value="weekly" {{ old('billing_cycle', $range?->billing_cycle ?? 'weekly') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                    <option value="biweekly" {{ old('billing_cycle', $range?->billing_cycle) === 'biweekly' ? 'selected' : '' }}>Biweekly</option>
                    <option value="monthly" {{ old('billing_cycle', $range?->billing_cycle) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                </select>
            </div>
            <div>
                <label for="provider_rate" class="block font-semibold mb-2">Provider Rate</label>
                <input type="number" name="provider_rate" id="provider_rate" step="0.0001" class="w-full border px-3 py-2 rounded"
                    value="{{ old('provider_rate', $range?->provider_rate) }}" required>
            </div>
        </div>

        <fieldset class="border p-4 rounded">
            <legend class="font-semibold mb-4">Rates (SD n / SW n)</legend>
            <div class="grid grid-cols-3 gap-4">
                @foreach (['rate_1_1' => '1/1', 'rate_7_1' => '7/1', 'rate_7_7' => '7/7', 'rate_15_15' => '15/15', 'rate_15_30' => '15/30', 'rate_30_15' => '30/15', 'rate_30_30' => '30/30', 'rate_30_45' => '30/45', 'rate_30_60' => '30/60'] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="block font-semibold mb-2">{{ $label }}</label>
                        <input type="number" name="{{ $field }}" id="{{ $field }}" step="0.0001" class="w-full border px-3 py-2 rounded"
                            value="{{ old($field, $range?->$field ?? 0) }}" required>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <div class="grid grid-cols-3 gap-4">
            <div>
                <label for="daily_limit" class="block font-semibold mb-2">Daily Limit</label>
                <input type="number" name="daily_limit" id="daily_limit" class="w-full border px-3 py-2 rounded"
                    value="{{ old('daily_limit', $range?->daily_limit ?? 40) }}" required>
            </div>
            <div>
                <label for="weekly_limit" class="block font-semibold mb-2">Weekly Limit</label>
                <input type="number" name="weekly_limit" id="weekly_limit" class="w-full border px-3 py-2 rounded"
                    value="{{ old('weekly_limit', $range?->weekly_limit ?? 0) }}" required>
            </div>
            <div>
                <label for="test_number_count" class="block font-semibold mb-2">Test Numbers Count</label>
                <input type="number" name="test_number_count" id="test_number_count" class="w-full border px-3 py-2 rounded"
                    value="{{ old('test_number_count', $range?->test_number_count ?? 3) }}" required>
            </div>
        </div>

        <div>
            <label for="memo" class="block font-semibold mb-2">Memo</label>
            <textarea name="memo" id="memo" class="w-full border px-3 py-2 rounded" rows="3">{{ old('memo', $range?->memo) }}</textarea>
        </div>

        <div class="flex items-center">
            <input type="checkbox" name="active" id="active" class="mr-2"
                {{ old('active', $range?->active ?? true) ? 'checked' : '' }}>
            <label for="active" class="font-semibold">Active</label>
        </div>

        <div class="flex gap-4">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">
                {{ $range ? 'Update' : 'Create' }}
            </button>
            <a href="{{ route('admin.ranges.index') }}" class="bg-gray-400 text-white px-6 py-2 rounded">
                Cancel
            </a>
        </div>
    </form>
</div>
</body>
</html>
