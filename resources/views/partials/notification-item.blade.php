@php
    $d = $n->data;
    $tone = $d['tone'] ?? 'navy';
@endphp
<a href="{{ route('notifications.open', $n->id) }}" class="notif-item {{ $n->read_at ? '' : 'unread' }} {{ ($compact ?? false) ? 'compact' : '' }}">
    <span class="notif-ico tone-{{ $tone }}"><i class="bi bi-{{ $d['icon'] ?? 'bell' }}"></i></span>
    <span class="min-w-0 flex-grow-1">
        <span class="notif-title">{{ $d['title'] ?? 'Notification' }}</span>
        @if (! empty($d['body']))<span class="notif-body">{{ $d['body'] }}</span>@endif
        <span class="notif-time">{{ $n->created_at->diffForHumans() }}</span>
    </span>
    @unless ($n->read_at)<span class="notif-dot" aria-label="Unread"></span>@endunless
</a>
