@extends('layouts.site')
@section('title', 'Real estate brokerage in Rwanda')

@section('content')
<section class="hero">
    <div class="container">
        <div class="row">
            <div class="col-xl-8">
                <span class="hero-pill mb-4"><span class="dot">New</span> {{ number_format($stats['listings']) }}+ verified properties across Rwanda</span>
                <h1 class="mt-3 mb-3">Buy, sell & rent property<br class="d-none d-md-inline"> with a brokerage you can <span class="accent">trust.</span></h1>
                <p class="lead mb-0">Verified listings, licensed agents and an independent partner network — with every viewing, offer and transaction tracked on one platform.</p>
            </div>
        </div>

        <form action="{{ route('properties.index') }}" class="search-panel" role="search">
            <div class="search-tabs" role="radiogroup" aria-label="Purpose">
                @foreach (['' => 'All', 'sale' => 'Buy', 'rent' => 'Rent'] as $v => $l)
                    <input type="radio" name="purpose" id="sp{{ $v ?: 'all' }}" value="{{ $v }}" @checked($v === '')>
                    <label for="sp{{ $v ?: 'all' }}">{{ $l }}</label>
                @endforeach
            </div>
            <div class="search-fields">
                <div class="row g-2">
                    <div class="col-lg-4">
                        <div class="search-field"><label for="hq">Location or keyword</label><input id="hq" name="q" class="form-control" placeholder="Kimihurura, villa, TRP-…"></div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="search-field"><label for="ht">Property type</label>
                            <select id="ht" name="type" class="form-select"><option value="">Any type</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}">{{ label($t) }}</option>@endforeach</select></div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="search-field"><label for="hp">Max price (RWF)</label><input id="hp" name="max_price" type="number" min="0" class="form-control" placeholder="No limit"></div>
                    </div>
                    <div class="col-lg-2 d-grid"><button class="btn btn-accent btn-lg search-submit"><i class="bi bi-search"></i> Search</button></div>
                </div>
            </div>
        </form>

        <div class="hero-stats">
            @foreach (['closed' => 'Deals closed', 'agents' => 'Licensed agents', 'partners' => 'Independent partners'] as $k => $l)
                <div><div class="num">{{ number_format($stats[$k]) }}+</div><div class="lbl">{{ $l }}</div></div>
            @endforeach
        </div>
    </div>
</section>

<section class="trust-bar py-4">
    <div class="container">
        <div class="row g-4">
            @foreach ([['patch-check', 'Verified listings', 'Every property is reviewed before going live'], ['person-badge', 'Licensed agents', 'Professionals who know the local market'], ['shield-lock', 'Secure transactions', 'Track each deal stage from offer to keys'], ['headset', 'Dedicated support', 'We respond to every inquiry within 24h']] as [$i, $t, $d])
                <div class="col-sm-6 col-lg-3"><div class="trust-item"><span class="ico"><i class="bi bi-{{ $i }}"></i></span><div><strong>{{ $t }}</strong><span>{{ $d }}</span></div></div></div>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div><div class="eyebrow">Hand-picked</div><h2 class="section-title mb-0">Featured properties</h2></div>
            <a href="{{ route('properties.index') }}" class="btn btn-outline-primary">View all listings <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @forelse ($featured as $property)
                <div class="col-md-6 col-lg-4"><x-property-card :property="$property" /></div>
            @empty
                <div class="col-12"><div class="card"><x-empty icon="buildings" title="No listings yet" /></div></div>
            @endforelse
        </div>
    </div>
</section>

<section class="section bg-surface">
    <div class="container">
        <div class="text-center mb-5"><div class="eyebrow">Browse by category</div><h2 class="section-title">What are you looking for?</h2></div>
        <div class="row g-3">
            @foreach (['house' => 'house-door', 'apartment' => 'building', 'villa' => 'house-heart', 'land' => 'map', 'commercial' => 'shop', 'office' => 'briefcase'] as $type => $icon)
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="{{ route('properties.index', ['type' => $type]) }}" class="category-tile">
                        <span class="ico"><i class="bi bi-{{ $icon }}"></i></span>
                        <span><span class="fw-semibold d-block">{{ label($type) }}</span><span class="count">{{ $typeCounts[$type] ?? 0 }} listings</span></span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="eyebrow">Brokerage services</div>
                <h2 class="section-title mb-3">Full-service brokerage, from listing to keys</h2>
                <p class="section-lead mb-4">Whether you're buying your first home, selling land, or growing your own brokerage under the Terra brand, our team and platform handle the heavy lifting.</p>
                <ul class="list-unstyled d-grid gap-2 mb-4">
                    @foreach (['Market-backed pricing & valuations', 'Professional marketing to qualified buyers', 'Negotiation, documentation & payment tracking'] as $li)
                        <li class="d-flex gap-2"><i class="bi bi-check-circle-fill text-orange"></i><span>{{ $li }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('services') }}" class="btn btn-primary btn-lg">Explore our services <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    @foreach ([['house-check', 'Property sales', 'Pricing, marketing and negotiation by licensed agents.'], ['key', 'Rentals & leasing', 'Tenant sourcing, screening and lease management.'], ['clipboard-data', 'Valuation & advisory', 'Market-backed valuations and investment advice.'], ['diagram-3', 'Partner network', 'Run your own brokerage on Terra with subcontractors.']] as [$icon, $title, $text])
                        <div class="col-sm-6"><div class="service-card"><div class="service-icon mb-3"><i class="bi bi-{{ $icon }}"></i></div><h5 class="fw-bold">{{ $title }}</h5><p class="text-muted small mb-0">{{ $text }}</p></div></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

@if ($latestRent->isNotEmpty())
<section class="section bg-surface">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div><div class="eyebrow">Move in soon</div><h2 class="section-title mb-0">Latest rentals</h2></div>
            <a href="{{ route('properties.index', ['purpose' => 'rent']) }}" class="btn btn-outline-primary">All rentals <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($latestRent as $property)<div class="col-md-6 col-lg-4"><x-property-card :property="$property" /></div>@endforeach
        </div>
    </div>
</section>
@endif

@if ($agents->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div><div class="eyebrow">Our people</div><h2 class="section-title mb-0">Meet our top agents</h2></div>
            <a href="{{ route('agents.index') }}" class="btn btn-outline-primary">Agent directory <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($agents as $agent)
                <div class="col-sm-6 col-lg-3">
                    <div class="card agent-card p-4">
                        <img src="{{ $agent->avatar_url }}" class="mx-auto mb-3" alt="">
                        <h6 class="fw-bold mb-0">{{ $agent->name }}</h6>
                        <div class="small text-muted mb-3">{{ $agent->specialization ?? 'Real Estate Agent' }}</div>
                        <div class="small fw-semibold text-navy"><i class="bi bi-trophy text-orange"></i> {{ $agent->deals }} deals closed</div>
                        <a href="{{ route('agents.show', $agent) }}" class="stretched-link" aria-label="View {{ $agent->name }}"></a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section pt-0">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="eyebrow eyebrow-light">Independent Partner Program</div>
                    <h2 class="mb-2">Run your own brokerage on Terra</h2>
                    <p class="mb-0">Subscribe as an Independent Partner, bring your own subcontractors, list properties and earn partnership commissions — powered by Terra's platform and brand.</p>
                </div>
                <div class="col-lg-4 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ route('partners-program') }}" class="btn btn-accent btn-lg">See partner plans</a>
                    <a href="{{ route('contact') }}" class="btn btn-white-outline btn-lg">Talk to us</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
