@extends('layouts.portal')
@section('title', $client->name)
@section('subtitle', 'Client profile & activity with you')
@section('actions')<a href="{{ route('agent.clients.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a><form method="POST" action="{{ route('messages.start') }}">@csrf<input type="hidden" name="client_id" value="{{ $client->id }}"><button class="btn btn-primary btn-sm"><i class="bi bi-chat-left-text"></i> Message client</button></form>@endsection

@section('content')
@php $pr = $client->clientProfile; @endphp
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                <img src="{{ $client->avatar_url }}" class="rounded-circle mb-2" width="80" height="80" alt="">
                <h5 class="mb-0">{{ $client->name }}</h5>
                <div class="small text-muted">Client since {{ $client->created_at->format('M Y') }}</div>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Phone</span>{{ $client->phone ?? '—' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Email</span>{{ $client->email }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Prefers</span>{{ label($pr?->preferred_contact) }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Occupation</span>{{ $pr?->occupation ?? '—' }}</li>
            </ul>
        </div>
        <div class="card">
            <div class="card-header">Requirements</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Wants to</span>{{ label($pr?->purpose) }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Type</span>{{ label($pr?->preferred_type) ?: 'Any' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Location</span>{{ $pr?->preferred_location ?? 'Any' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Budget</span>{{ $pr?->budget_max ? short_money($pr->budget_min ?? 0).' – '.short_money($pr->budget_max) : '—' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Financing</span>{{ label($pr?->financing) }}</li>
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">Viewings</div>
            <div class="list-group list-group-flush">
                @forelse ($appointments as $a)
                    <div class="list-group-item d-flex justify-content-between small"><span>{{ $a->scheduled_at->format('d M Y H:i') }} · {{ $a->property->title }}</span><x-status :value="$a->status" /></div>
                @empty <div class="list-group-item small text-muted">No viewings.</div> @endforelse
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">Offers</div>
            <div class="list-group list-group-flush">
                @forelse ($offers as $o)
                    <div class="list-group-item d-flex justify-content-between small"><span>{{ $o->property->title }} · <strong>{{ money($o->amount) }}</strong></span><x-status :value="$o->status" /></div>
                @empty <div class="list-group-item small text-muted">No offers.</div> @endforelse
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">Transactions</div>
            <div class="list-group list-group-flush">
                @forelse ($transactions as $t)
                    <a href="{{ route('agent.transactions.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between small"><span>{{ $t->reference }} · {{ $t->property->title }} · {{ money($t->amount) }}</span><x-status :value="$t->status" /></a>
                @empty <div class="list-group-item small text-muted">No transactions.</div> @endforelse
            </div>
        </div>
        @if ($saved->isNotEmpty())
            <div class="card">
                <div class="card-header">Saved properties <span class="text-muted small">(what they like)</span></div>
                <div class="card-body d-flex flex-wrap gap-3">
                    @foreach ($saved as $s)<a href="{{ route('properties.show', $s) }}" class="d-flex gap-2 align-items-center small text-dark text-decoration-none" target="_blank"><img src="{{ $s->cover_url }}" class="thumb" alt="">{{ \Illuminate\Support\Str::limit($s->title, 30) }}</a>@endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
