@extends('layouts.zenix')

@section('title', $isManager ? 'My Agents' : 'My Clients')

@push('styles')
    @include('panel._styles')
@endpush

@section('content')
<div class="panel">
    <div class="head">{{ $isManager ? 'Agents' : 'Clients' }} <span style="font-weight:500;letter-spacing:0;text-transform:none;color:var(--ink-3)">{{ $clients->total() }} total</span></div>
    <div class="pn-tools">
        <form method="GET">
            <label for="q">Search:</label>
            <input type="search" id="q" name="q" value="{{ $q }}" placeholder="username">
            <button class="zx-btn blue">Filter</button>
        </form>
    </div>
    <table>
        <tr>
            <th>{{ $isManager ? 'Agent' : 'Client' }}</th><th>Status</th>
            <th class="num">Numbers</th><th class="num">SMS &middot; 30D</th><th>Since</th><th></th>
        </tr>
        @forelse ($clients as $c)
            <tr>
                <td style="font-weight:600">{{ $c->username }}@if ($c->chat_name)<br><span style="font-weight:400;color:var(--ink-3);font-size:12px">{{ $c->chat_name }}</span>@endif</td>
                <td><span class="badge {{ $c->status === 'active' ? 'enabled' : 'disabled' }}">{{ strtoupper($c->status) }}</span></td>
                <td class="num">{{ number_format($c->numbers_count) }}</td>
                <td class="num">{{ number_format($c->sms_30d) }}</td>
                <td class="pn-mono" style="font-size:12px">{{ $c->created_at?->format('Y-m-d') }}</td>
                <td style="text-align:right">
                    <form method="POST" action="{{ route('chat.start', $c) }}" style="display:inline">
                        @csrf
                        <button class="zx-btn blue" style="padding:6px 12px"><x-icon name="chat" size="15" style="vertical-align:-3px" /> Message</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="zx-empty" style="text-align:center">{{ $q !== '' ? 'Nobody matches this search.' : 'No accounts under you yet.' }}</td></tr>
        @endforelse
    </table>
    <div class="pn-foot">
        <span>Showing {{ $clients->firstItem() ?? 0 }} to {{ $clients->lastItem() ?? 0 }} of {{ $clients->total() }} entries</span>
        <span>{{ $clients->links() }}</span>
    </div>
</div>
@endsection
