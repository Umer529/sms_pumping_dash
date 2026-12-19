<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | Settings</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100">
<div class="mx-auto max-w-3xl p-6">
    <h1 class="mb-4 text-xl font-semibold text-slate-800">Settings</h1>

    @if (session('status'))
        <div class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700 ring-1 ring-green-200">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}"
          enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        @php
            $fields = [
                'identity' => ['site_name', 'public_ip'],
                'defaults' => ['currency', 'per_page', 'min_payout', 'test_numbers_per_range', 'max_per_agent_per_range', 'request_batch_sizes'],
                'login colours' => ['login_bg_from', 'login_bg_to', 'login_box_colour', 'login_title_colour'],
                'networking' => ['smpp_ports'],
            ];
        @endphp

        @foreach ($fields as $group => $keys)
            <fieldset class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <legend class="px-1 text-sm font-medium capitalize text-slate-500">{{ $group }}</legend>
                @foreach ($keys as $key)
                    <label class="mt-2 block text-sm">
                        <span class="text-slate-600">{{ str_replace('_', ' ', $key) }}</span>
                        <input name="settings[{{ $key }}]" value="{{ $settings[$key] ?? '' }}"
                               class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    </label>
                @endforeach
            </fieldset>
        @endforeach

        <fieldset class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <legend class="px-1 text-sm font-medium text-slate-500">Logo</legend>
            @if (!empty($settings['logo_path']))
                <p class="text-xs text-slate-500">Current: {{ $settings['logo_path'] }}</p>
            @endif
            <input type="file" name="logo" accept="image/*" class="mt-2 block w-full text-sm">
        </fieldset>

        {{-- Filename templates with live preview. Tokens expand in the
             browser via Alpine, so there is no round-trip to preview. --}}
        <fieldset x-data="{
            now: new Date(),
            sample: { user: 'agent7', role: 'agent', range: 'PK-Jazz', count: 50 },
            fmt(t) {
                const d = this.now, p = n => String(n).padStart(2,'0');
                const date = `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}`;
                const dt = `${date}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`;
                return (t||'')
                    .replaceAll('{user}', this.sample.user)
                    .replaceAll('{role}', this.sample.role)
                    .replaceAll('{range}', this.sample.range)
                    .replaceAll('{count}', this.sample.count)
                    .replaceAll('{datetime}', dt)
                    .replaceAll('{date}', date)
                    .replace(/[^\w.\-]+/g, '_');
            }
        }" class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <legend class="px-1 text-sm font-medium text-slate-500">Filename templates</legend>
            <p class="mb-2 text-xs text-slate-400">Tokens: {user} {role} {range} {date} {datetime} {count}</p>
            @foreach (['tpl_allocated', 'tpl_agent_numbers', 'tpl_client_numbers', 'tpl_cdr'] as $key)
                <div class="mt-2" x-data="{ v: '{{ $settings[$key] ?? '' }}' }">
                    <label class="block text-sm text-slate-600">{{ str_replace(['tpl_', '_'], ['', ' '], $key) }}</label>
                    <input name="settings[{{ $key }}]" x-model="v"
                           class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <p class="mt-1 text-xs text-teal-600" x-text="fmt(v)" data-preview="{{ $key }}"></p>
                </div>
            @endforeach
        </fieldset>

        <button class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">
            Save settings
        </button>
    </form>
</div>
</body>
</html>
