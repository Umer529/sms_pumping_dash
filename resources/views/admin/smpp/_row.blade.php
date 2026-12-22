@php
    $state = $c->enabled ? ($c->state === 'bound' ? 'online' : $c->state) : 'stopped';
    $conn = [
        'name' => $c->name,
        'mode' => $c->mode,
        'host' => $c->host,
        'port' => $c->port,
        'system_id' => $c->system_id,
        'bind_type' => $c->bind_type,
        'system_type' => $c->headers['system_type'] ?? null,
        'ton' => $c->headers['ton'] ?? 1,
        'npi' => $c->headers['npi'] ?? 1,
        'enquire' => $c->headers['enquire'] ?? 30,
        'tps' => $c->headers['tps'] ?? 10,
        'window' => $c->headers['window'] ?? 10,
        'allowed_ips' => implode(', ', $c->getIps()),
        'owner_id' => $c->owner_id,
        'enabled' => $c->enabled,
    ];
@endphp
<tr>
    <td class="num">{{ $c->name }}</td>
    <td><span class="badge mode">{{ $c->mode }}</span></td>
    <td>{{ $c->host ?: '0.0.0.0' }}:{{ $c->port }}</td>
    <td>{{ $c->system_id }}</td>
    <td>{{ $c->owner?->username ?? 'global' }}</td>
    <td>
        <span class="badge {{ $state }}">{{ $state }}</span>
        @if ($c->last_error)
            <a href="#" class="err-toggle" onclick="this.nextElementSibling.toggleAttribute('hidden'); return false;">Show error details</a>
            <div class="err-detail" hidden>{{ $c->last_error }}</div>
        @endif
    </td>
    <td>{{ number_format($c->in_count) }}</td>
    <td>{{ number_format($c->out_count) }}</td>
    <td>
        <a class="zx-btn gray" href="{{ route('admin.smpp.log', $c) }}">View log</a>
        <button class="zx-btn blue" onclick="zxConnEdit(this)"
                data-action="{{ route('admin.smpp.update', $c) }}"
                data-conn="{{ json_encode($conn) }}">Edit</button>
        @if ($c->enabled)
            <form action="{{ route('admin.smpp.stop', $c) }}" method="POST" style="display:inline">
                @csrf <button class="zx-btn gray">Stop</button></form>
        @else
            <form action="{{ route('admin.smpp.restart', $c) }}" method="POST" style="display:inline">
                @csrf <button class="zx-btn green">Restart</button></form>
        @endif
        <form action="{{ route('admin.smpp.destroy', $c) }}" method="POST" style="display:inline"
              onsubmit="return confirm('Delete this connection?')">
            @csrf @method('DELETE') <button class="zx-btn red" title="Delete" aria-label="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button></form>
    </td>
</tr>
