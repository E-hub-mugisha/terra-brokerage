@extends('layouts.portal')
@php $me = auth()->user(); @endphp
@section('title', 'Messages')
@section('subtitle', $me->isClient() ? 'Talk directly with the agents handling your properties' : 'Conversations with your clients')

@section('content')
<div class="card chat-shell {{ $active ? 'has-active' : '' }}">
    {{-- Conversation list --}}
    <aside class="chat-list">
        <form class="chat-search">
            <i class="bi bi-search"></i>
            <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search conversations">
        </form>
        <div class="chat-items">
            @forelse ($conversations as $c)
                @php $other = $c->otherParty($me); @endphp
                <a href="{{ route('messages.show', $c) }}" class="chat-item {{ $active?->id === $c->id ? 'active' : '' }}">
                    <img src="{{ $other?->avatar_url }}" class="avatar-sm" alt="">
                    <span class="min-w-0 flex-grow-1">
                        <span class="d-flex justify-content-between gap-2">
                            <span class="chat-name text-truncate">{{ $other?->name ?? 'Unknown' }}</span>
                            <span class="chat-time">{{ $c->last_message_at?->shortRelativeDiffForHumans() }}</span>
                        </span>
                        @if ($c->property)<span class="chat-prop text-truncate"><i class="bi bi-house-door"></i> {{ $c->property->title }}</span>@endif
                        <span class="d-flex justify-content-between gap-2">
                            <span class="chat-preview text-truncate">{{ $c->latestMessage ? ($c->latestMessage->user_id === $me->id ? 'You: ' : '').$c->latestMessage->body : 'No messages yet' }}</span>
                            @if ($c->unread)<span class="badge rounded-pill bg-gold">{{ $c->unread }}</span>@endif
                        </span>
                    </span>
                </a>
            @empty
                <div class="p-4 text-center small text-muted">
                    <i class="bi bi-chat-square-dots fs-3 d-block mb-2"></i>
                    @if ($me->isClient())
                        No conversations yet. Open any listing and choose <strong>Message agent</strong>.
                    @else
                        No conversations yet. Start one from a client's profile.
                    @endif
                </div>
            @endforelse
        </div>
    </aside>

    {{-- Thread --}}
    <section class="chat-thread">
        @if ($active)
            @php $other = $active->otherParty($me); @endphp
            <header class="chat-head">
                <a href="{{ route('messages.index') }}" class="btn btn-light icon-btn d-lg-none" aria-label="Back to conversations"><i class="bi bi-arrow-left"></i></a>
                <img src="{{ $other?->avatar_url }}" class="avatar-sm" alt="">
                <div class="min-w-0 flex-grow-1">
                    <div class="fw-semibold text-navy text-truncate">{{ $other?->name }}</div>
                    <div class="small text-muted text-truncate">{{ label($other?->role) }}{{ $other?->phone ? ' · '.$other->phone : '' }}</div>
                </div>
                @if ($other?->phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $other->phone) }}" class="btn btn-light icon-btn" title="Call"><i class="bi bi-telephone"></i></a>
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', $other->phone) }}" target="_blank" rel="noopener" class="btn btn-light icon-btn" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                @endif
            </header>
            @if ($active->property)
                <a href="{{ route('properties.show', $active->property) }}" target="_blank" class="chat-context">
                    <img src="{{ $active->property->cover_url }}" class="thumb" alt="">
                    <span class="min-w-0"><span class="d-block fw-semibold text-truncate">{{ $active->property->title }}</span><span class="small text-muted">{{ $active->property->price_label }} · {{ $active->property->reference }}</span></span>
                    <i class="bi bi-box-arrow-up-right ms-auto text-muted"></i>
                </a>
            @endif
            <div class="chat-body" data-chat-scroll>
                @forelse ($active->messages->groupBy(fn ($m) => $m->created_at->toDateString()) as $day => $msgs)
                    <div class="chat-day"><span>{{ \Illuminate\Support\Carbon::parse($day)->isToday() ? 'Today' : \Illuminate\Support\Carbon::parse($day)->format('D, d M Y') }}</span></div>
                    @foreach ($msgs as $m)
                        <div class="bubble-row {{ $m->user_id === $me->id ? 'mine' : '' }}" @if($loop->parent->last && $loop->last) id="latest" @endif>
                            <div class="bubble">
                                <div class="bubble-text">{!! nl2br(e($m->body)) !!}</div>
                                <div class="bubble-meta">{{ $m->created_at->format('H:i') }}@if ($m->user_id === $me->id) <i class="bi {{ $m->read_at ? 'bi-check2-all text-info' : 'bi-check2' }}"></i>@endif</div>
                            </div>
                        </div>
                    @endforeach
                @empty
                    <div class="text-center text-muted small my-auto"><i class="bi bi-chat-heart fs-2 d-block mb-2"></i>Say hello to {{ $other?->name }}.</div>
                @endforelse
            </div>
            <form method="POST" action="{{ route('messages.send', $active) }}" class="chat-compose">@csrf
                <textarea name="body" rows="1" class="form-control" placeholder="Write a message…" required maxlength="3000" data-autosize data-submit-on-enter></textarea>
                <button class="btn btn-accent" aria-label="Send"><i class="bi bi-send-fill"></i></button>
            </form>
        @else
            <div class="chat-empty">
                <div class="empty-state">
                    <div class="ico"><i class="bi bi-chat-left-text"></i></div>
                    <div class="t">Select a conversation</div>
                    <div class="d">Messages are private between you and the {{ $me->isClient() ? 'agent' : 'client' }}. You'll get a notification when someone replies.</div>
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
