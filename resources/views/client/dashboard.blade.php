@extends('layouts.portal')
@section('title', 'Welcome, '.strtok($user->name, ' '))
@section('subtitle', 'Your home-buying journey at a glance')

@section('content')
@unless ($profileComplete)
    <div class="alert bg-gold-light border-0 d-flex flex-wrap align-items-center gap-3">
        <i class="bi bi-stars fs-4 text-gold"></i>
        <div class="flex-grow-1"><strong>Complete your buyer profile</strong> — tell us your budget, preferred area and property type so agents can recommend the right properties.</div>
        <a href="{{ route('client.profile') }}" class="btn btn-gold btn-sm">Complete profile</a>
    </div>
@endunless

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Saved properties" :value="$stats['saved']" icon="heart" color="danger" :href="route('client.saved')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Inquiries sent" :value="$stats['inquiries']" icon="chat-dots" color="info" :href="route('client.inquiries')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Upcoming viewings" :value="$stats['appointments']" icon="calendar-event" color="primary" :href="route('client.appointments')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Open offers" :value="$stats['offers']" icon="cash-coin" color="warning" :href="route('client.offers')" /></div>
</div>

@php $newMatches = $searches->sum('new_count'); @endphp
@if ($newMatches || $unreadMessages)
    <div class="row g-3 mb-4">
        @if ($newMatches)
            <div class="col-md">
                <a href="{{ route('client.searches') }}" class="insight-card text-decoration-none">
                    <span class="ico"><i class="bi bi-bookmark-star"></i></span>
                    <span><strong>{{ $newMatches }} new {{ \Illuminate\Support\Str::plural('listing', $newMatches) }}</strong> match your saved searches</span>
                    <i class="bi bi-arrow-right ms-auto"></i>
                </a>
            </div>
        @endif
        @if ($unreadMessages)
            <div class="col-md">
                <a href="{{ route('messages.index') }}" class="insight-card tone-info text-decoration-none">
                    <span class="ico"><i class="bi bi-chat-left-text"></i></span>
                    <span><strong>{{ $unreadMessages }} unread {{ \Illuminate\Support\Str::plural('message', $unreadMessages) }}</strong> from your agents</span>
                    <i class="bi bi-arrow-right ms-auto"></i>
                </a>
            </div>
        @endif
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between"><span>Upcoming viewings</span><a href="{{ route('client.appointments') }}" class="small">View all</a></div>
            <div class="list-group list-group-flush">
                @forelse ($upcoming as $a)
                    <div class="list-group-item d-flex align-items-center gap-3">
                        <div class="text-center bg-terra-light rounded p-2" style="min-width:58px"><div class="small text-terra fw-bold">{{ $a->scheduled_at->format('M') }}</div><div class="fs-5 fw-bold lh-1">{{ $a->scheduled_at->format('d') }}</div></div>
                        <div class="flex-grow-1"><div class="fw-semibold">{{ $a->property->title }}</div><div class="small text-muted">{{ $a->scheduled_at->format('l, H:i') }} · with {{ $a->agent?->name ?? 'agent' }}</div></div>
                        <x-status :value="$a->status" />
                    </div>
                @empty
                    <x-empty icon="calendar" title="No upcoming viewings" text="Find a property you like and book a viewing." />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Transaction tracking</span><a href="{{ route('client.transactions') }}" class="small">View all</a></div>
            <div class="list-group list-group-flush">
                @forelse ($transactions as $t)
                    <a href="{{ route('client.transactions.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div><div class="fw-semibold">{{ $t->property->title }}</div><div class="small text-muted">{{ $t->reference }} · {{ money($t->amount) }}</div></div>
                        <x-status :value="$t->status" />
                    </a>
                @empty
                    <x-empty icon="arrow-left-right" title="No transactions yet" text="When an offer is accepted, you can track the deal here." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between"><span>My offers</span><a href="{{ route('client.offers') }}" class="small">View all</a></div>
            <div class="list-group list-group-flush">
                @forelse ($offers as $o)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div><div class="fw-semibold small">{{ $o->property->title }}</div><div class="small text-muted">{{ money($o->amount) }}</div></div>
                        <x-status :value="$o->status" />
                    </div>
                @empty
                    <x-empty icon="cash-coin" title="No offers yet" />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">Recommended for you</div>
            <div class="list-group list-group-flush">
                @foreach ($recommended as $p)
                    <a href="{{ route('properties.show', $p) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                        <img src="{{ $p->cover_url }}" class="thumb" alt="">
                        <div class="min-w-0"><div class="fw-semibold small text-truncate">{{ $p->title }}</div><div class="small text-terra fw-bold">{{ $p->price_label }}</div></div>
                    </a>
                @endforeach
            </div>
            <div class="card-body pt-2"><a href="{{ route('properties.index') }}" class="btn btn-outline-primary btn-sm w-100">Browse all properties</a></div>
        </div>
    </div>
</div>
@endsection
