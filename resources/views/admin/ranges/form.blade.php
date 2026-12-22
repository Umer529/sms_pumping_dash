@extends('layouts.zenix')

@section('title', $range ? 'Edit Range' : 'Add Range')

@push('styles')
    <style>
        .range-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0 28px; }
        @media (max-width: 1200px) { .range-grid { grid-template-columns: 1fr; } .range-grid > div { border-right: none; padding-right: 0; } }
        .range-grid > div { border-right: 1px solid var(--line); padding-right: 28px; }
        .range-grid > div:last-child { border-right: none; padding-right: 0; }
        .rf label.f { display: block; font-weight: 700; margin: 14px 0 6px; }
        .rf .req { color: #d9534f; }
        .rf .hint3 { color: var(--ink-3); font-size: 12px; margin: 5px 0 0; }
        .rf .subhead { background: var(--surface-2); border: 1px solid var(--line); border-radius: 3px;
            font-weight: 700; padding: 10px 14px; margin: 18px 0 4px; }
        .rf .subhead:first-child { margin-top: 0; }
        .rf .rate-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .rf .rate-row .term { width: 60px; font-weight: 700; text-align: right; }
        .rf .foot { background: var(--surface-2); border-top: 1px solid var(--line); margin: 18px -16px -16px;
            padding: 14px 16px; display: flex; gap: 8px; }
    </style>
@endpush

@section('content')
@php($terms = ['rate_1_1' => '1/1', 'rate_7_1' => '7/1', 'rate_7_7' => '7/7', 'rate_15_15' => '15/15',
    'rate_15_30' => '15/30', 'rate_30_15' => '30/15', 'rate_30_30' => '30/30', 'rate_30_45' => '30/45',
    'rate_30_60' => '30/60'])

<div class="panel">
    <div class="head">{{ $range ? 'Edit Range' : 'Add New Range' }}</div>
    <div class="body rf">
        <form action="{{ $range ? route('admin.ranges.update', $range) : route('admin.ranges.store') }}" method="POST" class="zx-form">
            @csrf
            @if ($range) @method('PUT') @endif

            <div class="range-grid">
                <div>
                    <label class="f" style="margin-top:0">Select Provider</label>
                    <select name="connection_id">
                        <option value="">Choose Provider</option>
                        @foreach ($connections as $conn)
                            <option value="{{ $conn->id }}" @selected(old('connection_id', $range?->connection_id) == $conn->id)>
                                {{ $conn->name }} ({{ str_replace('_', ' ', $conn->kind) }})
                            </option>
                        @endforeach
                    </select>
                    <p class="hint3">The SMPP / HTTP link this range receives traffic on.</p>

                    <label class="f">Range Name <span class="req">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $range?->name) }}"
                           placeholder="e.g. Afghanistan AWCC ELEPHANT 9370130 14 Oct 25" required>

                    <label class="f">Range Prefix <span class="req">*</span></label>
                    <input type="text" name="prefix" value="{{ old('prefix', $range?->prefix) }}" placeholder="9370130" maxlength="8" required>

                    <label class="f">Payment Term</label>
                    <select name="default_term">
                        @foreach (array_keys(App\Models\NumberRange::TERMS) as $term)
                            <option value="{{ $term }}" @selected(old('default_term', $range?->default_term ?? '7/7') === $term)>{{ $term }}</option>
                        @endforeach
                    </select>
                    <p class="hint3">Applied to every number in this range unless changed at allocation.</p>

                    <label class="f">Billing Cycle</label>
                    <select name="billing_cycle">
                        @foreach (['daily', 'weekly', 'biweekly', 'monthly'] as $cycle)
                            <option value="{{ $cycle }}" @selected(old('billing_cycle', $range?->billing_cycle ?? 'weekly') === $cycle)>{{ ucfirst($cycle) }}</option>
                        @endforeach
                    </select>
                    <p class="hint3">How often closed traffic periods are billed.</p>

                    <label class="f">Currency</label>
                    <select name="currency">
                        @foreach (['USD', 'EUR', 'GBP'] as $cur)
                            <option @selected(old('currency', $range?->currency ?? 'USD') === $cur)>{{ $cur }}</option>
                        @endforeach
                    </select>

                    <label class="f">Payout</label>
                    <input type="number" step="0.0001" min="0" name="provider_rate"
                           value="{{ old('provider_rate', $range?->provider_rate ?? '0.0000') }}" required>
                    <p class="hint3">Base rate the provider pays you per delivered SMS.</p>

                    <label class="f">Country / Operator</label>
                    <input type="text" name="country_name" value="{{ old('country_name', $range?->country_name) }}"
                           placeholder="Afghanistan" required style="margin-bottom:8px">
                    <span class="pair" style="display:flex;gap:10px">
                        <input type="text" name="country_code" value="{{ old('country_code', $range?->country_code) }}"
                               placeholder="AF" maxlength="2" required style="max-width:80px">
                        <input type="text" name="operator" value="{{ old('operator', $range?->operator) }}" placeholder="Operator e.g. AWCC">
                    </span>

                    <label class="f" style="font-weight:600">
                        <input type="hidden" name="active" value="0">
                        <input type="checkbox" name="active" value="1" @checked(old('active', $range?->active ?? true))> Active
                    </label>
                </div>

                <div>
                    <div class="subhead">Limits : You can set 0 for No Limit</div>

                    <label class="f">Max SMS Limit/Day</label>
                    <input type="number" min="0" name="daily_limit" value="{{ old('daily_limit', $range?->daily_limit ?? 0) }}" required>

                    <label class="f">Max SMS Limit/Week</label>
                    <input type="number" min="0" name="weekly_limit" value="{{ old('weekly_limit', $range?->weekly_limit ?? 0) }}" required>
                    <p class="hint3">Messages beyond the cap are recorded as FAILED and are not billed.</p>

                    <label class="f">Test numbers per range</label>
                    <input type="number" min="0" name="test_number_count" value="{{ old('test_number_count', $range?->test_number_count ?? \App\Models\Setting::get('test_numbers_per_range', '3')) }}" required>
                    <p class="hint3">Picked automatically as SMS Test Panel numbers when numbers are added to the pool.</p>

                    <div class="subhead">Agent Self-Allocation</div>

                    <label class="f">Allow agents to take numbers themselves</label>
                    <select name="allow_self_alloc">
                        <option value="1" @selected(old('allow_self_alloc', $range?->allow_self_alloc ?? true))>Yes - show the Request form</option>
                        <option value="0" @selected(!old('allow_self_alloc', $range?->allow_self_alloc ?? true))>No - agents must contact sales</option>
                    </select>
                    <p class="hint3">When off, agents still see the range but Request tells them to contact sales
                        instead of allocating numbers.</p>

                    <label class="f">Max numbers per agent</label>
                    <input type="number" min="0" name="max_per_agent" value="{{ old('max_per_agent', $range?->max_per_agent ?? \App\Models\Setting::get('max_per_agent_per_range', '50')) }}">
                    <p class="hint3">Ceiling for one agent in this range. 0 uses no per-range ceiling.
                        New ranges start from the default in Settings.</p>

                    <label class="f">Memo Text</label>
                    <textarea name="memo" rows="4" placeholder="No Payout for UK CLI">{{ old('memo', $range?->memo) }}</textarea>

                    <label class="f">CLI Limits List</label>
                    <select name="cli_list_id">
                        <option value="">None</option>
                        @foreach ($cliLists as $list)
                            <option value="{{ $list->id }}" @selected(old('cli_list_id', $range?->cli_list_id) == $list->id)>{{ $list->name }}</option>
                        @endforeach
                    </select>
                    <p class="hint3">Blocks payout for CLIs on the chosen list.</p>

                    <label class="f">Test Number</label>
                    <input type="text" name="test_number" value="{{ old('test_number', $range?->test_number) }}" placeholder="93701306190" maxlength="20">

                    @unless ($range)
                        <div class="subhead">Generate numbers now (optional)</div>

                        <label class="f">How many</label>
                        <input type="number" min="1" max="100000" name="gen_count" value="{{ old('gen_count') }}" placeholder="e.g. 1000 numbers">

                        <label class="f">Digits after prefix</label>
                        <input type="number" min="1" max="8" name="gen_digits" value="{{ old('gen_digits', 4) }}">
                        <p class="hint3">Creates prefix + 0000, 0001, &hellip; right after the range is saved.</p>
                    @endunless
                </div>

                <div>
                    <div class="subhead">Manager Payout</div>
                    <p class="hint3" style="margin-bottom:12px">Rate a <strong>manager</strong> earns per delivered SMS on each term.</p>
                    @foreach ($terms as $field => $label)
                        <div class="rate-row">
                            <span class="term">({{ $label }})</span>
                            <input type="number" step="0.0001" min="0" name="mgr_{{ $field }}"
                                   value="{{ old('mgr_' . $field, $range?->{'mgr_' . $field} ?? '0.0000') }}">
                        </div>
                    @endforeach

                    <div class="subhead">Your Agent's Payouts</div>
                    <p class="hint3" style="margin-bottom:12px">Rate an <strong>agent</strong> earns per delivered SMS on each
                        term. Untick a term to stop offering it - the rate is kept.</p>
                    @php($disabled = old('enabled_terms') !== null
                        ? array_diff(array_values($terms), old('enabled_terms', []))
                        : ($range?->disabled_terms ?? []))
                    @foreach ($terms as $field => $label)
                        <div class="rate-row">
                            <span class="term">({{ $label }})</span>
                            <input type="number" step="0.0001" min="0" name="{{ $field }}"
                                   value="{{ old($field, $range?->$field ?? '0.0000') }}" required>
                            <input type="checkbox" name="enabled_terms[]" value="{{ $label }}"
                                   @checked(!in_array($label, $disabled)) title="Offer this term">
                        </div>
                    @endforeach
                    <p class="hint3">A term reads <strong>CYCLE/DELAY</strong>: traffic is grouped into CYCLE-day
                        periods and a closed period pays out DELAY days after it ends.</p>
                </div>
            </div>

            <div class="foot">
                <button class="zx-btn blue">{{ $range ? 'Update Range' : 'Create Range' }}</button>
                <a href="{{ route('admin.ranges.index') }}" class="zx-btn gray">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
