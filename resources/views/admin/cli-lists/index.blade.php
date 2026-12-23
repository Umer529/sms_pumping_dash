@extends('layouts.zenix')

@section('title', 'CLI Limits')

@push('styles')
    <style>
        .cli-grid { display: grid; grid-template-columns: 3fr 2fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .cli-grid { grid-template-columns: 1fr; } }
        .cli-chip { background: var(--surface-2); color: var(--ink-2); font-family: Consolas, monospace;
            font-size: 12px; padding: 2px 8px; border-radius: 3px; margin: 0 4px 4px 0; display: inline-block; }
    </style>
@endpush

@section('content')
<p class="info-lead">CLI limit lists block payout for SMS whose sender (CLI) is on the list. The SMS is still
delivered and counted; only the payout is zeroed. Attach a list to a range on its edit form.</p>

<div class="cli-grid">
    <div class="panel">
        <div class="head">CLI Limit Lists</div>
        @if ($lists->isEmpty())
            <div class="zx-empty">No lists yet. Create one on the right.</div>
        @else
            <table>
                <tr><th>Name</th><th>CLIs</th><th class="num">Entries</th><th class="num">Used by ranges</th><th>Action</th></tr>
                @foreach ($lists as $list)
                    <tr>
                        <td style="font-weight:600">{{ $list->name }}</td>
                        <td>
                            @foreach (array_slice($list->clis, 0, 6) as $cli)
                                <span class="cli-chip">{{ $cli }}</span>
                            @endforeach
                            @if (count($list->clis) > 6)
                                <span style="color:var(--ink-3)">+{{ count($list->clis) - 6 }} more</span>
                            @endif
                        </td>
                        <td class="num">{{ count($list->clis) }}</td>
                        <td class="num">{{ $list->ranges_count }}</td>
                        <td style="white-space:nowrap">
                            <a href="{{ route('admin.cli-lists.index', ['edit' => $list->id]) }}" class="zx-btn orange" title="Edit" aria-label="Edit"><x-icon name="edit" size="16" /></a>
                            <form action="{{ route('admin.cli-lists.destroy', $list) }}" method="POST" style="display:inline"
                                  onsubmit="return confirm('Delete this list? Ranges using it fall back to None.')">
                                @csrf @method('DELETE')
                                <button class="zx-btn red" title="Delete" aria-label="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="panel">
        <div class="head">{{ $editing ? 'Edit List: ' . $editing->name : 'Add List' }}</div>
        <div class="body">
            <form action="{{ $editing ? route('admin.cli-lists.update', $editing) : route('admin.cli-lists.store') }}"
                  method="POST" class="zx-form">
                @csrf
                @if ($editing) @method('PUT') @endif
                <div class="row2"><label>Name</label>
                    <input type="text" name="name" value="{{ old('name', $editing?->name) }}"
                           placeholder="e.g. No Payout CLIs" required></div>
                <div class="row2"><label>CLIs</label>
                    <span>
                        <textarea name="clis" rows="10" placeholder="One CLI per line, e.g.&#10;Viber&#10;Telegram" required>{{ old('clis', $editing ? implode("\n", $editing->clis) : '') }}</textarea>
                        <small style="color:var(--ink-3)">One CLI per line (commas work too). Matching is case-insensitive.</small>
                    </span></div>
                <button class="zx-btn blue">{{ $editing ? 'Update List' : 'Create List' }}</button>
                @if ($editing)
                    <a href="{{ route('admin.cli-lists.index') }}" class="zx-btn gray">Cancel</a>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
