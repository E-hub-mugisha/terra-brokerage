@extends('layouts.portal')
@section('title', 'Subscription plans')
@section('subtitle', 'Plans sold to independent partners and independent agents')
@section('actions')
    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-light btn-sm"><i class="bi bi-patch-check"></i> Subscriptions</a>
    <a href="{{ route('admin.plans.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New plan</a>
@endsection

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! request('audience') ? 'active bg-terra' : '' }}" href="{{ route('admin.plans.index') }}">All</a></li>
    @foreach (\App\Models\SubscriptionPlan::AUDIENCES as $key => $label)
        <li class="nav-item"><a class="nav-link {{ request('audience') === $key ? 'active bg-terra' : '' }}" href="{{ route('admin.plans.index', ['audience' => $key]) }}">{{ $label }}</a></li>
    @endforeach
</ul>

<div class="row g-3">
    @forelse ($plans as $plan)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 {{ $plan->is_active ? '' : 'opacity-75' }}">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">{{ $plan->name }}</span>
                    <span>
                        <span class="badge bg-terra-light text-terra">{{ \App\Models\SubscriptionPlan::AUDIENCES[$plan->audience] ?? $plan->audience }}</span>
                        @unless ($plan->is_active)<span class="badge bg-secondary">Retired</span>@endunless
                    </span>
                </div>
                <div class="card-body">
                    <div class="fs-4 fw-bold">{{ money($plan->price) }} <span class="fs-6 fw-normal text-muted">/ {{ $plan->duration_days }} days</span></div>
                    <ul class="list-unstyled small my-3">
                        <li><i class="bi bi-buildings me-1"></i> {{ $plan->max_listings }} active listings</li>
                        @if ($plan->audience !== 'agent')<li><i class="bi bi-person-workspace me-1"></i> {{ $plan->max_subcontractors }} subcontractors</li>@endif
                        <li><i class="bi bi-percent me-1"></i> Terra keeps {{ rtrim(rtrim(number_format($plan->platform_fee, 2), '0'), '.') }}% of commission</li>
                        @foreach ($plan->featureList() as $f)<li class="text-muted"><i class="bi bi-check2 me-1"></i> {{ $f }}</li>@endforeach
                    </ul>
                    <div class="d-flex gap-3 small">
                        <div><div class="fw-semibold">{{ $plan->active_count }}</div><div class="text-muted">active</div></div>
                        <div><div class="fw-semibold">{{ $plan->subscriptions_count }}</div><div class="text-muted">all-time</div></div>
                        <div><div class="fw-semibold">{{ money($plan->revenue ?? 0) }}</div><div class="text-muted">revenue</div></div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex gap-2">
                    <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary flex-grow-1"><i class="bi bi-pencil"></i> Edit</a>
                    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" data-confirm="Delete the {{ $plan->name }} plan?">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" @disabled($plan->subscriptions_count) title="{{ $plan->subscriptions_count ? 'Has subscriptions: retire it instead' : 'Delete plan' }}"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card"><x-empty icon="layers" title="No plans yet" text="Create a plan so partners and independent agents can subscribe." /></div></div>
    @endforelse
</div>
@endsection
