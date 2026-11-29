@extends('layouts.site')
@section('title', 'Brokerage services')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">@yield('title')</li></ol></nav>
        <div class="eyebrow">What we do</div>
        <h1 class="mb-1">Brokerage services</h1>
        <p class="mb-0 opacity-75">End-to-end real-estate services for buyers, sellers, landlords, tenants and investors.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4">
            @foreach ([
                ['house-check', 'Property Sales', 'We price, market and sell your home, land or commercial property through our verified buyer network and licensed agents.', ['Professional valuation', 'Photography & listing', 'Buyer screening', 'Negotiation & closing']],
                ['search-heart', 'Buyer Representation', 'Tell us what you need — we shortlist, arrange viewings, negotiate and guide you through every step to ownership.', ['Personal property search', 'Viewing coordination', 'Offer strategy', 'Transaction tracking']],
                ['key', 'Rental & Leasing', 'Find quality tenants or the right home to rent with lease drafting and move-in coordination.', ['Tenant sourcing', 'Background checks', 'Lease agreements', 'Move-in inspection']],
                ['clipboard-data', 'Valuation & Advisory', 'Data-driven valuations and investment advice backed by real transaction data from our platform.', ['Market valuation reports', 'Investment analysis', 'Rental yield estimates', 'Portfolio advice']],
                ['file-earmark-text', 'Legal & Documentation', 'Coordination with notaries and the land registry for title verification, transfers and contracts.', ['Title verification', 'Sale agreements', 'Transfer processing', 'Notary coordination']],
                ['diagram-3', 'Independent Partner Program', 'Run your own brokerage on Terra with subcontractors, listings and commission tracking under one subscription.', ['Own partner workspace', 'Subcontractor accounts', 'Lead & deal tracking', 'Partnership commissions']],
            ] as [$icon, $title, $text, $points])
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon mb-3"><i class="bi bi-{{ $icon }}"></i></div>
                        <h5 class="fw-bold">{{ $title }}</h5>
                        <p class="text-muted small">{{ $text }}</p>
                        <ul class="list-unstyled small mb-0 d-grid gap-1">@foreach ($points as $p)<li><i class="bi bi-check2 text-terra me-1"></i>{{ $p }}</li>@endforeach</ul>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section bg-surface">
    <div class="container">
        <div class="text-center mb-5"><div class="eyebrow">How it works</div><h2 class="section-title">From first click to closing</h2></div>
        <div class="row g-4 text-center">
            @foreach ([['1', 'Search & save', 'Browse verified listings and save favourites to your client portal.'], ['2', 'Book a viewing', 'Pick a time — your agent confirms and meets you on site.'], ['3', 'Make an offer', 'Submit offers online; your agent negotiates on your behalf.'], ['4', 'Track the deal', 'Follow documentation, payment and handover in real time.']] as [$n, $t, $d])
                <div class="col-md-3"><div class="mx-auto mb-3 rounded-circle bg-terra text-white d-grid fw-bold fs-4" style="width:56px;height:56px;place-items:center">{{ $n }}</div><h6 class="fw-bold">{{ $t }}</h6><p class="small text-muted">{{ $d }}</p></div>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row justify-content-center"><div class="col-lg-7 text-center">
            <h2 class="section-title">Want to sell or need a service?</h2>
            <p class="text-muted">Tell us about your property or needs and a Terra advisor will contact you.</p>
            <a href="{{ route('contact', ['type' => 'service']) }}" class="btn btn-primary btn-lg">Request a service</a>
        </div></div>
    </div>
</section>
@endsection
