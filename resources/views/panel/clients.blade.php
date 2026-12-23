@extends('layouts.zenix')

@section('title', $isManager ? 'My Agents' : 'My Clients')

@push('styles')
    @include('panel._styles')
@endpush

@section('content')
@if ($errors->edit->any())
    <div class="flash-err">{{ $errors->edit->first() }}</div>
@endif
<div class="panel">
    <div class="head">{{ $isManager ? 'Agents' : 'Clients' }} <span style="font-weight:500;letter-spacing:0;text-transform:none;color:var(--ink-3)">{{ $clients->total() }} total</span></div>
    <div class="pn-tools">
        <form method="GET">
            <label for="q">Search:</label>
            <input type="search" id="q" name="q" value="{{ $q }}" placeholder="username">
            <button class="zx-btn blue">Filter</button>
        </form>
        <button type="button" class="zx-btn green" onclick="document.getElementById('add-client').showModal()"><x-icon name="add" size="16" /> Add {{ $isManager ? 'Agent' : 'Client' }}</button>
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
                <td style="text-align:right;white-space:nowrap">
                    <button type="button" class="zx-btn gray" style="padding:6px 12px" data-action="{{ route('clients.update', $c) }}"
                        data-username="{{ $c->username }}" data-name="{{ $c->name }}" data-email="{{ $c->email }}"
                        onclick="zxEditChild(this)"><x-icon name="edit" size="15" style="vertical-align:-3px" /> Edit</button>
                    <form method="POST" action="{{ route('clients.toggle', $c) }}" style="display:inline">
                        @csrf @method('PATCH')
                        <button class="zx-btn {{ $c->status === 'active' ? 'gray' : 'green' }}" style="padding:6px 12px"><x-icon name="power" size="15" style="vertical-align:-3px" /> {{ $c->status === 'active' ? 'Disable' : 'Enable' }}</button>
                    </form>
                    <form method="POST" action="{{ route('clients.destroy', $c) }}" style="display:inline"
                        onsubmit="return confirm('Delete {{ $c->username }}? This cannot be undone.{{ $isManager ? ' Their numbers return to the pool.' : '' }}')">
                        @csrf @method('DELETE')
                        <button class="zx-btn red" style="padding:6px 12px" aria-label="Delete {{ $c->username }}" title="Delete"><x-icon name="delete" size="15" style="vertical-align:-3px" /></button>
                    </form>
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

<dialog id="add-client" class="zx-modal" style="width:640px">
    <form method="POST" action="{{ route('clients.store') }}" class="zx-form">
        @csrf
        <div class="m-head">Add {{ $isManager ? 'Agent' : 'Client' }}
            <button type="button" onclick="this.closest('dialog').close()" aria-label="Close">&times;</button></div>
        <div class="m-body">
            <div><label class="f" for="ac-username">Username <span class="req">*</span></label>
                <input type="text" id="ac-username" name="username" value="{{ old('username') }}" required>
                <div class="hint2">3-32 letters, digits, . - _</div>
                @error('username')<div class="hint2" style="color:var(--red)">{{ $message }}</div>@enderror</div>
            <div><label class="f" for="ac-name">Full name</label>
                <input type="text" id="ac-name" name="name" value="{{ old('name') }}"></div>
            <div><label class="f" for="ac-password">Password <span class="req">*</span></label>
                <input type="password" id="ac-password" name="password" required autocomplete="new-password">
                <div class="hint2">at least 6 characters</div>
                @error('password')<div class="hint2" style="color:var(--red)">{{ $message }}</div>@enderror</div>
            <div><label class="f" for="ac-password2">Confirm password <span class="req">*</span></label>
                <input type="password" id="ac-password2" name="password_confirmation" required autocomplete="new-password"></div>
            <div><label class="f" for="ac-email">Email</label>
                <input type="email" id="ac-email" name="email" value="{{ old('email') }}">
                @error('email')<div class="hint2" style="color:var(--red)">{{ $message }}</div>@enderror</div>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="zx-btn green">Add {{ $isManager ? 'Agent' : 'Client' }}</button>
        </div>
    </form>
</dialog>
<dialog id="edit-client" class="zx-modal" style="width:640px">
    <form method="POST" class="zx-form">
        @csrf @method('PUT')
        <div class="m-head"><span>Edit <span id="ec-username"></span></span>
            <button type="button" onclick="this.closest('dialog').close()" aria-label="Close">&times;</button></div>
        <div class="m-body">
            <div><label class="f" for="ec-name">Full name</label>
                <input type="text" id="ec-name" name="name"></div>
            <div><label class="f" for="ec-email">Email</label>
                <input type="email" id="ec-email" name="email"></div>
            <div><label class="f" for="ec-password">New password</label>
                <input type="password" id="ec-password" name="password" autocomplete="new-password">
                <div class="hint2">leave empty to keep the current one</div></div>
            <div><label class="f" for="ec-password2">Confirm new password</label>
                <input type="password" id="ec-password2" name="password_confirmation" autocomplete="new-password"></div>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="zx-btn green">Save</button>
        </div>
    </form>
</dialog>
<script>
    function zxEditChild(b) {
        const d = document.getElementById('edit-client');
        d.querySelector('form').action = b.dataset.action;
        document.getElementById('ec-username').textContent = b.dataset.username;
        document.getElementById('ec-name').value = b.dataset.name;
        document.getElementById('ec-email').value = b.dataset.email;
        d.showModal();
    }
</script>
@if ($errors->any())
    <script>document.getElementById('add-client').showModal();</script>
@endif
@endsection
