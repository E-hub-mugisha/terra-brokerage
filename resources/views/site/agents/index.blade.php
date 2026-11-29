@extends('layouts.site')
@section('title', 'Agent directory')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">@yield('title')</li></ol></nav><h1 class="mb-1">Agent directory</h1><p class="mb-0 opacity-75">Licensed Terra agents and independent partners ready to help.</p></div>
</section>
<section class="py-5">
    <div class="container">
        <form class="row g-2 mb-4">
            <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name, area or specialization"></div>
            <div class="col-md-3"><select name="kind" class="form-select"><option value="">Agents & partners</option><option value="agents" @selected(request('kind') === 'agents')>Agents only</option><option value="partners" @selected(request('kind') === 'partners')>Independent partners</option></select></div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Search</button></div>
        </form>
        <div class="row g-4">
            @forelse ($agents as $agent)
                <div class="col-sm-6 col-lg-3">
                    <div class="card agent-card p-4">
                        <img src="{{ $agent->avatar_url }}" class="mx-auto mb-3" alt="">
                        <span class="badge {{ $agent->isPartner() ? 'bg-gold-light text-gold' : 'bg-terra-light text-terra' }} mx-auto mb-2">{{ $agent->isPartner() ? 'Independent Partner' : ($agent->partner_id ? 'Partner Agent' : 'Terra Agent') }}</span>
                        <h6 class="fw-bold mb-0">{{ $agent->name }}</h6>
                        @if ($agent->company_name)<div class="small">{{ $agent->company_name }}</div>@endif
                        <div class="small text-muted mb-2">{{ $agent->specialization ?? 'Real Estate' }} · {{ $agent->location ?? 'Kigali' }}</div>
                        <div class="small mb-2">
                            @if ($agent->reviews_count)
                                {!! stars($agent->rating) !!} <strong>{{ number_format($agent->rating, 1) }}</strong> <span class="text-muted">({{ $agent->reviews_count }})</span>
                            @else
                                <span class="text-muted">No reviews yet</span>
                            @endif
                        </div>
                        <div class="d-flex justify-content-center gap-3 small"><span><strong>{{ $agent->listings }}</strong> listings</span><span><strong>{{ $agent->deals }}</strong> deals</span></div>
                        <a href="{{ route('agents.show', $agent) }}" class="stretched-link"></a>
                    </div>
                </div>
            @empty
                <div class="col-12"><x-empty icon="people" title="No agents found" /></div>
            @endforelse
        </div>
        <div class="mt-4">{{ $agents->links() }}</div>
    </div>
</section>
@endsection
