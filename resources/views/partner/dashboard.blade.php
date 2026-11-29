@extends('layouts.portal')
@section('title', $partner->company_name ?? 'Partner dashboard')
@section('subtitle', 'Independent Partner workspace powered by Terra')
@section('actions')<a href="{{ route('partner.properties.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-house-add"></i> Submit property</a>@endsection

@section('content')
@if ($sub)
    <div class="card mb-4 bg-terra text-white">
        <div class="card-body d-flex flex-wrap align-items-center gap-4">
            <div><div class="small opacity-75">Subscription</div><div class="fs-5 fw-bold">{{ $sub->plan->name }} plan</div></div>
            <div><div class="small opacity-75">Renews / expires</div><div class="fw-semibold">{{ $sub->ends_at?->format('d M Y') }} <span class="badge bg-light text-dark">{{ $sub->daysLeft() }} days left</span></div></div>
            <div><div class="small opacity-75">Listings</div><div class="fw-semibold">{{ $stats['listings'] + $stats['pending'] }} / {{ $sub->plan->max_listings }}</div></div>
            <div><div class="small opacity-75">Team</div><div class="fw-semibold">{{ $stats['team'] }} / {{ $sub->plan->max_subcontractors }}</div></div>
            <div><div class="small opacity-75">You keep</div><div class="fw-semibold">{{ 100 - $sub->plan->platform_fee }}% of commission</div></div>
            <a href="{{ route('partner.subscription') }}" class="btn btn-gold btn-sm ms-auto">Manage plan</a>
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Live listings" :value="$stats['listings']" icon="buildings" color="success" :hint="$stats['pending'].' awaiting Terra approval'" :href="route('partner.properties.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Open leads" :value="$stats['leads']" icon="funnel" color="info" :hint="$stats['referrals'].' referrals sent to Terra'" :href="route('partner.leads.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Deals in progress" :value="$stats['deals']" icon="arrow-left-right" color="warning" :hint="money($stats['volume']).' closed'" :href="route('partner.transactions.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Partnership earnings" :value="short_money($stats['earned'])" icon="wallet2" color="primary" hint="RWF, all time" :href="route('partner.commissions')" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Sales volume (last 12 months)</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($chart)'></canvas></div></div></div></div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>My team</span><a href="{{ route('partner.subcontractors.index') }}" class="small">Manage</a></div>
            <div class="list-group list-group-flush">
                @forelse ($team as $m)
                    <div class="list-group-item d-flex align-items-center gap-2">
                        <img src="{{ $m->avatar_url }}" class="avatar-sm" alt="">
                        <div class="flex-grow-1"><div class="small fw-semibold">{{ $m->name }}</div><div class="small text-muted">{{ $m->open_leads }} open leads · {{ $m->deals }} deals</div></div>
                        <x-status :value="$m->status" />
                    </div>
                @empty
                    <x-empty icon="person-workspace" title="No subcontractors yet"><a href="{{ route('partner.subcontractors.create') }}" class="btn btn-sm btn-primary mt-2">Add team member</a></x-empty>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Latest leads</span><a href="{{ route('partner.leads.index') }}" class="small">All leads</a></div>
            <div class="list-group list-group-flush">
                @forelse ($leads as $l)
                    <a href="{{ route('partner.leads.edit', $l) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                        <div><div class="small fw-semibold">{{ $l->name }}</div><div class="small text-muted">{{ label($l->source) }} · {{ $l->assignee?->name ?? 'Unassigned' }}</div></div>
                        <x-status :value="$l->status" />
                    </a>
                @empty
                    <x-empty icon="funnel" title="No leads yet" />
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Recent transactions</span><a href="{{ route('partner.transactions.index') }}" class="small">All</a></div>
            <div class="list-group list-group-flush">
                @forelse ($transactions as $t)
                    <a href="{{ route('partner.transactions.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                        <div><div class="small fw-semibold">{{ $t->property->title }}</div><div class="small text-muted">{{ $t->reference }} · {{ money($t->amount) }} · {{ $t->agent?->name }}</div></div>
                        <x-status :value="$t->status" />
                    </a>
                @empty
                    <x-empty icon="arrow-left-right" title="No transactions yet" />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
