@extends('layouts.portal')
@section('title', 'Saved searches')
@section('subtitle', 'Save your filters once — we\'ll flag new listings that match')
@section('actions')<a href="{{ route('properties.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> New search</a>@endsection

@section('content')
<div class="row g-3">
    @forelse ($searches as $s)
        @php $new = $s->newMatchesCount(); @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 saved-search {{ $new ? 'has-new' : '' }}">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="ss-ico"><i class="bi bi-bookmark-star"></i></div>
                        @if ($new)<span class="badge bg-gold">{{ $new }} new</span>@endif
                    </div>
                    <h3 class="h6 fw-bold mb-1 text-truncate">{{ $s->name }}</h3>
                    <div class="small text-muted mb-3">{{ $s->summary }}</div>
                    <div class="d-flex justify-content-between small text-muted mt-auto mb-3">
                        <span><b class="text-navy">{{ $s->matchesCount() }}</b> matching listings</span>
                        <span>Checked {{ $s->last_checked_at?->diffForHumans() ?? 'never' }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('client.searches.open', $s) }}" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-arrow-right-circle"></i> View results</a>
                        <form method="POST" action="{{ route('client.searches.destroy', $s) }}" data-confirm="Delete this saved search?">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card">
                <x-empty icon="bookmark-star" title="No saved searches yet" text="Filter listings by area, type and budget, then tap “Save search” to get new matches highlighted here.">
                    <a href="{{ route('properties.index') }}" class="btn btn-primary btn-sm mt-3">Start searching</a>
                </x-empty>
            </div>
        </div>
    @endforelse
</div>
@endsection
