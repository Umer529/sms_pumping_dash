@extends('layouts.zenix')

@section('title', 'Notifications')

@push('styles')
    @include('panel._styles')
@endpush

@section('content')
<div class="panel">
    <div class="head">Notifications</div>
    <table>
        @forelse ($news as $item)
            <tr>
                <td class="pn-mono" style="width:150px;white-space:nowrap;color:var(--ink-3);font-size:12px;vertical-align:top">{{ $item->created_at?->format('Y-m-d H:i') }}</td>
                <td><strong>{{ $item->headline }}</strong><div style="margin-top:4px;color:var(--ink-2);white-space:pre-wrap">{{ $item->body }}</div></td>
            </tr>
        @empty
            <tr><td class="zx-empty" style="text-align:center;padding:40px">No notifications yet.</td></tr>
        @endforelse
    </table>
    <div class="pn-foot">
        <span>Showing {{ $news->firstItem() ?? 0 }} to {{ $news->lastItem() ?? 0 }} of {{ $news->total() }} entries</span>
        <span>{{ $news->links() }}</span>
    </div>
</div>
@endsection
