@if ($u->status === 'active' && ($by = $u->blockedBy()))
    <span class="badge warn" title="Cannot sign in while {{ $by->username }} is disabled">Blocked by {{ $by->username }}</span>
@else
    <span class="badge {{ $u->status === 'active' ? 'delivered' : 'disabled' }}">{{ ucfirst($u->status) }}</span>
@endif
