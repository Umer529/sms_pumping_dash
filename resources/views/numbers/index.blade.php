@extends('layouts.zenix')

@section('title', 'My Numbers')

@section('content')
<div class="panel">
    <div class="head">Filter Numbers</div>
    <div class="body">
        <form method="GET" class="zx-form" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
            <div style="min-width:200px"><label style="display:block;margin-bottom:4px">Range</label>
                <select name="range_id">
                    <option value="">All ranges</option>
                    @foreach ($ranges as $range)
                        <option value="{{ $range->id }}" {{ request('range_id') == $range->id ? 'selected' : '' }}>
                            {{ $range->country_code }}-{{ $range->prefix }}
                        </option>
                    @endforeach
                </select></div>
            <div style="min-width:160px"><label style="display:block;margin-bottom:4px">Status</label>
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select></div>
            <div style="min-width:200px"><label style="display:block;margin-bottom:4px">Search MSISDN</label>
                <input type="text" name="search" value="{{ request('search') }}"></div>
            <button class="zx-btn blue">Filter</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">My Numbers
        <span class="actions">
            <form action="{{ route('numbers.export') }}" method="POST" style="display:inline">
                @csrf
                <input type="hidden" name="range_id" value="{{ request('range_id') }}">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <button class="zx-btn green">Export CSV</button>
            </form>
        </span>
    </div>
    @if ($numbers->isEmpty())
        <div class="zx-empty">No numbers found.</div>
    @else
        <table>
            <tr><th>MSISDN</th><th>Range</th><th>Status</th><th>Agent</th><th class="num">Payout</th><th>Term</th><th>Action</th></tr>
            @foreach ($numbers as $number)
                <tr>
                    <td style="font-family:Consolas,monospace;font-weight:600">{{ $number->msisdn }}</td>
                    <td>{{ $number->range->country_code }}-{{ $number->range->prefix }}</td>
                    <td>
                        <span class="badge {{ match($number->status) {
                            'assigned', 'in_use' => 'enabled',
                            'test' => 'mode',
                            default => 'stopped',
                        } }}">{{ strtoupper(str_replace('_', ' ', $number->status)) }}</span>
                    </td>
                    <td>{{ $number->agent?->username ?? '-' }}</td>
                    <td class="num">{{ number_format($number->agent_payout, 4) }}</td>
                    <td>{{ $number->payment_term ?? '-' }}</td>
                    <td>
                        @can('update', $number)
                            <form action="{{ route('numbers.toggleTest', $number) }}" method="POST" style="display:inline">
                                @csrf @method('PATCH')
                                <button class="zx-btn orange" title="Toggle test status">Test</button>
                            </form>
                        @endcan
                        @can('delete', $number)
                            <form action="{{ route('numbers.destroy', $number) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete this number?')">
                                @csrf @method('DELETE')
                                <button class="zx-btn red">&times;</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</div>

<div style="margin-top:8px">
    {{ $numbers->links() }}
</div>
@endsection
