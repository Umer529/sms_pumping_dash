@php($send = $kind === 'smpp_send')
<dialog id="add-conn" class="zx-modal">
    <form id="conn-form" action="{{ route('admin.smpp.store') }}" method="POST" class="zx-form">
        @csrf
        <input type="hidden" name="_method" id="conn-method" value="POST">
        <input type="hidden" name="kind" value="{{ $kind }}">
        <div class="m-head">
            <span id="conn-title">Add SMPP Connection</span>
            <button type="button" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <div class="m-body">
            <div>
                <label class="f">Name <span class="req">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}"
                       placeholder="{{ $send ? 'e.g. Client Gateway 1' : 'e.g. Carrier-A Inbound' }}" required>

                <label class="f">Mode</label>
                <select name="mode">
                    @if ($send)
                        <option value="client" @selected(old('mode', 'client') === 'client')>Client - we connect out to their SMPP server (Send)</option>
                        <option value="server" @selected(old('mode') === 'server')>Server - they connect into our server</option>
                    @else
                        <option value="server" @selected(old('mode', 'server') === 'server')>Server - provider connects into our server (Receive)</option>
                        <option value="client" @selected(old('mode') === 'client')>Client - we connect out to their SMPP server</option>
                    @endif
                </select>

                <label class="f">Host / Port</label>
                <input type="text" name="host" value="{{ old('host') }}"
                       placeholder="{{ $send ? 'Remote Host IP or domain (e.g. 1.2.3.4)' : 'leave blank to listen on all interfaces' }}"
                       style="margin-bottom:8px">
                <input type="number" name="port" value="{{ old('port', 2777) }}" required style="max-width:200px">
                <p class="hint2">
                    @if ($send)
                        <strong>Client mode:</strong> enter remote Host IP/domain. We connect to it.
                    @else
                        <strong>Server mode:</strong> leave Host blank. It listens on this server.
                    @endif
                </p>

                <label class="f">System ID / Password</label>
                <input type="text" name="system_id" value="{{ old('system_id') }}" placeholder="system_id" required style="max-width:240px;margin-bottom:8px"><br>
                <input type="text" name="password" id="conn-password" placeholder="password" required style="max-width:240px">
                <p class="hint2" id="conn-password-hint" style="display:none">Leave blank to keep the stored password.</p>

                <label class="f">Bind Type / System Type</label>
                <span class="pair">
                    <select name="bind_type">
                        @foreach (['transceiver', 'transmitter', 'receiver'] as $bt)
                            <option value="{{ $bt }}" @selected(old('bind_type') === $bt)>{{ $bt }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="system_type" value="{{ old('system_type') }}" placeholder="system_type (optional)">
                </span>
            </div>
            <div>
                <label class="f">TON / NPI</label>
                <input type="number" name="ton" value="{{ old('ton', 1) }}" required style="max-width:240px;margin-bottom:8px"><br>
                <input type="number" name="npi" value="{{ old('npi', 1) }}" required style="max-width:240px">

                <label class="f">Enquire / TPS / Window</label>
                <span class="pair" style="margin-bottom:8px">
                    <input type="number" name="enquire" value="{{ old('enquire', 30) }}" required>
                    <input type="number" name="tps" value="{{ old('tps', 10) }}" required>
                </span>
                <input type="number" name="window" value="{{ old('window', 10) }}" required style="max-width:48%">

                <label class="f">Allowed IPs</label>
                <input type="text" name="allowed_ips" value="{{ old('allowed_ips') }}" placeholder="1.2.3.4, 5.6.7.8 (blank = any)">

                <label class="f">Belongs to @if ($send)<span class="req">*</span>@endif</label>
                <select name="owner_id" @required($send)>
                    @if ($send)
                        <option value=""></option>
                    @else
                        <option value="">Global (all traffic)</option>
                    @endif
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}" @selected(old('owner_id') == $agent->id)>{{ $agent->role }} - {{ $agent->username }}</option>
                    @endforeach
                </select>
                <p class="hint2">{{ $send ? 'Required. Only this agent traffic is pushed to this bind.' : 'Optional owner tag.' }}</p>

                <label class="f">Enabled</label>
                <label style="font-weight:600"><input type="checkbox" name="enabled" value="1" checked> Start this connection</label>
            </div>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Close</button>
            <button class="zx-btn blue">Save Connection</button>
        </div>
    </form>
</dialog>
<script>
    // One dialog serves both Add and Edit: the Edit button carries the row as JSON.
    function zxConnAdd() {
        const f = document.getElementById('conn-form');
        f.reset();
        f.action = @json(route('admin.smpp.store'));
        document.getElementById('conn-method').value = 'POST';
        document.getElementById('conn-title').textContent = 'Add SMPP Connection';
        const pw = document.getElementById('conn-password');
        pw.required = true;
        document.getElementById('conn-password-hint').style.display = 'none';
        document.getElementById('add-conn').showModal();
    }

    function zxConnEdit(btn) {
        const c = JSON.parse(btn.dataset.conn);
        const f = document.getElementById('conn-form');
        f.reset();
        f.action = btn.dataset.action;
        document.getElementById('conn-method').value = 'PUT';
        document.getElementById('conn-title').textContent = 'Edit SMPP Connection — ' + c.name;

        for (const [key, value] of Object.entries(c)) {
            const field = f.elements[key];
            if (!field) continue;
            if (field.type === 'checkbox') { field.checked = !!value; } else { field.value = value ?? ''; }
        }

        const pw = document.getElementById('conn-password');
        pw.value = '';
        pw.required = false;
        document.getElementById('conn-password-hint').style.display = '';
        document.getElementById('add-conn').showModal();
    }
</script>
@if ($errors->any() && old('kind') === $kind)
    <script>document.getElementById('add-conn').showModal();</script>
@endif
