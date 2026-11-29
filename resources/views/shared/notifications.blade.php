@extends('layouts.portal')
@section('title', 'Notifications')
@section('subtitle', 'Offers, viewings, deal updates, approvals and messages — all in one place')
@section('actions')
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline-primary btn-sm"><i class="bi bi-check2-all"></i> Mark all as read</button></form>
    @endif
@endsection

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('notifications.index') }}">All</a></li>
    <li class="nav-item"><a class="nav-link {{ $filter === 'unread' ? 'active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">Unread <span class="badge bg-gold ms-1">{{ auth()->user()->unreadNotifications()->count() }}</span></a></li>
</ul>
<div class="card">
    @forelse ($notifications->groupBy(fn ($n) => $n->created_at->isToday() ? 'Today' : ($n->created_at->isYesterday() ? 'Yesterday' : $n->created_at->format('d M Y'))) as $day => $items)
        <div class="notif-day">{{ $day }}</div>
        @foreach ($items as $n)
            @include('partials.notification-item', ['n' => $n])
        @endforeach
    @empty
        <x-empty icon="bell-slash" title="{{ $filter === 'unread' ? 'You\'re all caught up' : 'No notifications yet' }}" text="Updates about your listings, offers, viewings and deals will appear here." />
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
