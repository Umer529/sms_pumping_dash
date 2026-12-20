@extends('layouts.zenix')

@section('title', 'Audit Log')

@push('styles')
    @include('panel._styles')
@endpush

@section('content')
<p class="info-lead">Defaults to the last 7 days. Times are UTC.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form pn-filters">
            <div class="fld">
                <label for="actor_id">Actor</label>
                <select id="actor_id" name="actor_id">
                    <option value="">All actors</option>
                    @foreach ($actors as $a)
                        <option value="{{ $a->id }}" @selected((int) request('actor_id') === $a->id)>{{ $a->username }} ({{ $a->role }})</option>
                    @endforeach
                </select>
            </div>
            <div class="fld"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
            <div class="fld"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
            <div class="fld"><label for="q">Search</label><input type="search" id="q" name="q" value="{{ $q }}" placeholder="action, username, IP…"></div>
            <div style="display:flex;gap:8px">
                <button class="zx-btn blue">Apply</button>
                <a href="{{ route('audit.index') }}" class="zx-btn gray">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Entries</div>
    <table>
        <tr><th>When</th><th>Actor</th><th>Action</th><th>Detail</th><th>IP</th></tr>
        @forelse ($entries as $e)
            <tr>
                <td class="pn-mono" style="white-space:nowrap;font-size:12px">{{ $e->created_at->utc()->format('Y-m-d H:i:s') }}</td>
                <td style="font-weight:600">{{ $e->actor?->username ?? 'system' }}</td>
                <td><span class="code-chip">{{ $e->action }}</span></td>
                <td style="color:var(--ink-2)">{{ $e->detail ?: '-' }}</td>
                <td class="pn-mono" style="font-size:12px">{{ $e->ip ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="zx-empty" style="text-align:center;padding:40px">No entries in this period.</td></tr>
        @endforelse
    </table>
    <div class="pn-foot">
        <span>Showing {{ $entries->firstItem() ?? 0 }} to {{ $entries->lastItem() ?? 0 }} of {{ $entries->total() }} entries</span>
        <span>{{ $entries->links() }}</span>
    </div>
</div>
@endsection
