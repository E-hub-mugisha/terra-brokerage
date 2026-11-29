@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', 'Viewing appointments')
@section('subtitle', 'Your viewing schedule at a glance')

@section('content')
@include('shared.partials.appointment-tabs')

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <a href="?tab=calendar&month={{ $month->copy()->subMonth()->format('Y-m') }}" class="btn btn-light btn-sm icon-btn" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
        <a href="?tab=calendar&month={{ $month->copy()->addMonth()->format('Y-m') }}" class="btn btn-light btn-sm icon-btn" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
        <h2 class="h5 mb-0 ms-1">{{ $month->format('F Y') }}</h2>
        @unless ($month->isSameMonth(now()))<a href="?tab=calendar" class="btn btn-outline-primary btn-sm ms-2">Today</a>@endunless
        <div class="ms-auto small d-flex gap-3">
            <span><span class="cal-key bg-warning"></span> Pending</span>
            <span><span class="cal-key bg-navy"></span> Confirmed</span>
            <span><span class="cal-key bg-success"></span> Completed</span>
        </div>
    </div>
    <div class="cal-grid">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="cal-dow">{{ $d }}</div>@endforeach
        @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
            @php $items = $byDay->get($day->toDateString(), collect()); @endphp
            <div class="cal-cell {{ $day->isSameMonth($month) ? '' : 'muted' }} {{ $day->isToday() ? 'today' : '' }} {{ $day->isWeekend() ? 'weekend' : '' }}">
                <div class="cal-date">{{ $day->day }}</div>
                @foreach ($items->take(3) as $a)
                    <a href="?tab=upcoming#appt-{{ $a->id }}" class="cal-event st-{{ $a->status }}" title="{{ $a->scheduled_at->format('H:i') }} · {{ $a->property->title }} · {{ $a->client->name }}">
                        <b>{{ $a->scheduled_at->format('H:i') }}</b> {{ $a->client->name }}
                    </a>
                @endforeach
                @if ($items->count() > 3)<div class="cal-more">+{{ $items->count() - 3 }} more</div>@endif
            </div>
        @endfor
    </div>
</div>

@php $todays = $byDay->get(now()->toDateString(), collect()); @endphp
@if ($month->isSameMonth(now()))
    <div class="card mt-4">
        <div class="card-header">Today · {{ now()->format('l d M') }}</div>
        <div class="list-group list-group-flush">
            @forelse ($todays as $a)
                <div class="list-group-item d-flex gap-3 align-items-center">
                    <div class="cal-time">{{ $a->scheduled_at->format('H:i') }}</div>
                    <img src="{{ $a->property->cover_url }}" class="thumb" alt="">
                    <div class="min-w-0 flex-grow-1"><div class="fw-semibold text-navy text-truncate">{{ $a->property->title }}</div><div class="small text-muted">{{ $a->client->name }} · {{ $a->client->phone }} · {{ $a->property->location_label }}</div></div>
                    <x-status :value="$a->status" />
                </div>
            @empty
                <x-empty icon="cup-hot" title="No viewings today" text="Enjoy the breathing room — or follow up on your leads." />
            @endforelse
        </div>
    </div>
@endif
@endsection
