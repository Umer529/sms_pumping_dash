@extends('layouts.zenix')

@section('title', 'News & Updates')

@push('styles')
    @include('admin.sms._tools_style')
    <style>
        .news-head { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .news-head .zx-form { display: flex; gap: 8px; margin: 0; }
        .news-head input { width: 170px; }
        .aud-chip { background: var(--brand-soft); color: var(--brand); font-weight: 600; font-size: 11px; padding: 3px 10px; border-radius: 3px; }
        .news-body { max-width: 520px; word-break: break-word; }
    </style>
@endpush

@section('content')
<p class="info-lead">Here you can put News &amp; Updates for your clients and agents, so they can see it on
their panel and get connected with you.</p>

<div class="panel">
    <div class="head news-head">
        <span>News &amp; Updates</span>
        <form method="GET" class="zx-form">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <button class="zx-btn blue">Filter</button>
        </form>
        <span class="actions" style="margin-left:auto">
            <button type="button" class="zx-btn blue" onclick="zxNewsAdd()"><x-icon name="add" size="16" /> Add News</button>
        </span>
    </div>
    @include('admin.sms._tools', ['csv' => request()->fullUrlWithQuery(['per_page' => 500])])
    @if ($items->isEmpty())
        <div class="zx-empty">No news in this period. Use <strong>Add News</strong> to post an announcement.</div>
    @else
        <table>
            <tr><th>#</th><th>Date</th><th>Headline</th><th>News</th><th>Audience</th><th>Action</th></tr>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $loop->iteration + ($items->currentPage() - 1) * $items->perPage() }}</td>
                    <td style="white-space:nowrap">{{ $item->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td style="font-weight:600">{{ $item->headline }}</td>
                    <td class="news-body">{{ $item->body }}</td>
                    <td><span class="aud-chip">{{ App\Models\News::AUDIENCES[$item->audience] ?? $item->audience }}</span></td>
                    <td style="white-space:nowrap">
                        <button type="button" class="zx-btn gray"
                                onclick="zxNewsEdit(this)"
                                data-id="{{ $item->id }}"
                                data-headline="{{ $item->headline }}"
                                data-body="{{ $item->body }}"
                                data-audience="{{ $item->audience }}">Edit</button>
                        <form method="POST" action="{{ route('admin.news.destroy', $item) }}" style="display:inline"
                              onsubmit="return confirm('Delete this news item?')">
                            @csrf @method('DELETE')
                            <button class="zx-btn red">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
        <div class="zx-empty">Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }} entries</div>
    @endif
    {{ $items->links() }}
</div>

<dialog id="news-modal" class="zx-modal">
    <form id="news-form" method="POST" action="{{ route('admin.news.store') }}" class="zx-form">
        @csrf
        <input type="hidden" name="_method" id="news-method" value="POST">
        <div class="m-head"><span id="news-title">Add New News</span>
            <button type="button" onclick="this.closest('dialog').close()">&times;</button></div>
        <div class="m-body" style="grid-template-columns:1fr">
            <div><label class="f">Head Line <span class="req">*</span></label>
                <input type="text" name="headline" id="news-headline"
                       placeholder="The Subject Line for Your News" value="{{ old('headline') }}" required></div>
            <div><label class="f">News <span class="req">*</span></label>
                <textarea name="body" id="news-body" rows="7" required>{{ old('body') }}</textarea></div>
            <div><label class="f">Audience</label>
                <select name="audience" id="news-audience">
                    @foreach (App\Models\News::AUDIENCES as $value => $label)
                        <option value="{{ $value }}" @selected(old('audience') === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Close</button>
            <button class="zx-btn blue" id="news-submit">Add</button>
        </div>
    </form>
</dialog>

<script>
    function zxNewsAdd() {
        document.getElementById('news-form').action = '{{ route('admin.news.store') }}';
        document.getElementById('news-method').value = 'POST';
        document.getElementById('news-title').textContent = 'Add New News';
        document.getElementById('news-submit').textContent = 'Add';
        document.getElementById('news-headline').value = '';
        document.getElementById('news-body').value = '';
        document.getElementById('news-audience').value = 'everyone';
        document.getElementById('news-modal').showModal();
    }

    function zxNewsEdit(btn) {
        const d = btn.dataset;
        document.getElementById('news-form').action = '{{ url('admin/news') }}/' + d.id;
        document.getElementById('news-method').value = 'PUT';
        document.getElementById('news-title').textContent = 'Edit News';
        document.getElementById('news-submit').textContent = 'Save';
        document.getElementById('news-headline').value = d.headline;
        document.getElementById('news-body').value = d.body;
        document.getElementById('news-audience').value = d.audience;
        document.getElementById('news-modal').showModal();
    }

    @if ($errors->any())
        zxNewsAdd();
    @endif
</script>
@endsection
