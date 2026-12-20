@extends('layouts.zenix')

@section('title', 'Unassign Numbers')

@push('styles')
    <style>
        .unassign-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .unassign-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
<div class="unassign-grid">
    <div class="panel">
        <div class="head">Unassign a Block</div>
        <div class="body">
            <form action="{{ route('unassign.store') }}" method="POST" class="zx-form">
                @csrf
                <div class="row2"><label>MSISDNs</label>
                    <span>
                        <textarea name="msisdns[]" rows="10" placeholder="One MSISDN per line" required></textarea>
                        <small style="color:#888">One MSISDN per line. Max 1,000 per request.</small>
                    </span></div>
                <button class="zx-btn red">Release to Free Pool</button>
            </form>
            <ul style="margin:14px 0 0;padding-left:18px;font-size:12px;color:#666;line-height:1.8">
                <li>Released numbers return to <strong>free</strong> status.</li>
                <li>Agent and client assignments are cleared.</li>
                <li>The allocation record is preserved for billing and the action is logged.</li>
            </ul>
        </div>
    </div>

    <div class="panel">
        <div class="head">Allocated Blocks</div>
        @if ($blocks->isEmpty())
            <div class="zx-empty">No numbers are currently assigned.</div>
        @else
            <table>
                <tr><th>Agent</th><th>Range</th><th class="num">Numbers</th></tr>
                @foreach ($blocks as $row)
                    <tr>
                        <td><span class="badge" style="background:#333">{{ $row->agent_name }}</span></td>
                        <td>{{ $row->range_name }}</td>
                        <td class="num">{{ number_format($row->numbers) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>
@endsection
