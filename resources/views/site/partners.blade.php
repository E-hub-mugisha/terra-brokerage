@extends('layouts.site')
@section('title', 'Independent Partner Program')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">@yield('title')</li></ol></nav>
        <div class="eyebrow">Independent Partners</div>
        <h1 class="mb-1">Run your own brokerage on Terra</h1>
        <p class="mb-0 opacity-75">Subscribe, bring your own subcontractors, list properties and sell independently — Terra provides the platform, brand and buyer traffic.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4 mb-5">
            @foreach ([['house-add', 'Submit listings', 'List your properties on the Terra marketplace after a quick quality review.'], ['person-workspace', 'Manage subcontractors', 'Create agent accounts for your team and track their performance.'], ['funnel', 'Own your leads', 'Leads on your listings land in your workspace, not someone else\'s.'], ['wallet2', 'Earn commissions', 'Keep the majority of the commission — Terra takes a small platform fee.']] as [$icon, $t, $d])
                <div class="col-md-6 col-lg-3"><div class="service-card"><div class="service-icon mb-3"><i class="bi bi-{{ $icon }}"></i></div><h6 class="fw-bold">{{ $t }}</h6><p class="small text-muted mb-0">{{ $d }}</p></div></div>
            @endforeach
        </div>

        <div class="text-center mb-4"><div class="eyebrow">Pricing</div><h2 class="section-title">Partner subscription plans</h2></div>
        <div class="row g-4 justify-content-center">
            @foreach ($plans as $plan)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 {{ $loop->iteration === 2 ? 'border-2 popular-plan' : '' }}">
                        <div class="card-body p-4 d-flex flex-column">
                            @if ($loop->iteration === 2)<span class="badge bg-gold align-self-start mb-2">Most popular</span>@endif
                            <h4 class="mb-1">{{ $plan->name }}</h4>
                            <div class="fs-2 fw-bold text-terra">{{ money($plan->price) }}<span class="fs-6 text-muted fw-normal"> / {{ $plan->duration_days }} days</span></div>
                            <ul class="list-unstyled small my-4 d-grid gap-2 flex-grow-1">
                                <li><i class="bi bi-check2 text-terra me-1"></i> Up to <strong>{{ $plan->max_listings }}</strong> active listings</li>
                                <li><i class="bi bi-check2 text-terra me-1"></i> Up to <strong>{{ $plan->max_subcontractors }}</strong> subcontractors</li>
                                <li><i class="bi bi-check2 text-terra me-1"></i> Keep <strong>{{ 100 - $plan->platform_fee }}%</strong> of commissions</li>
                                @foreach ($plan->featureList() as $f)<li><i class="bi bi-check2 text-terra me-1"></i> {{ $f }}</li>@endforeach
                            </ul>
                            <a href="{{ route('register', ['as' => 'partner', 'plan' => $plan->id]) }}" class="btn {{ $loop->iteration === 2 ? 'btn-primary' : 'btn-outline-primary' }}">Choose {{ $plan->name }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
