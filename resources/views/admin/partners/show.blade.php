@extends('layouts.portal')
@php $sub = $partner->activeSubscription; @endphp
@section('title', $partner->company_name ?? $partner->name)
@section('subtitle', 'Independent partner · joined '.$partner->created_at->format('M Y'))
@section('actions')
    <a href="{{ route('admin.partners.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Partners</a>
    @if (auth()->user()->isSuperAdmin() && $partner->status !== 'suspended')
        <form method="POST" action="{{ route('admin.users.impersonate', $partner) }}" data-confirm="Sign in as {{ $partner->name }}?">@csrf<button class="btn btn-light btn-sm"><i class="bi bi-incognito"></i> Sign in as</button></form>
    @endif
    <a href="{{ route('admin.partners.edit', $partner) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <img src="{{ $partner->avatar_url }}" class="rounded-circle" style="width:56px;height:56px" alt="">
                    <div><div class="fw-semibold">{{ $partner->name }}</div><x-status :value="$partner->status" /></div>
                </div>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><i class="bi bi-envelope me-2"></i>{{ $partner->email }}</li>
                    @if ($partner->phone)<li class="mb-1"><i class="bi bi-telephone me-2"></i>{{ $partner->phone }}</li>@endif
                    @if ($partner->location)<li class="mb-1"><i class="bi bi-geo-alt me-2"></i>{{ $partner->location }}</li>@endif
                    @if ($partner->license_no)<li class="mb-1"><i class="bi bi-patch-check me-2"></i>License {{ $partner->license_no }}</li>@endif
                    @if ($partner->specialization)<li class="mb-1"><i class="bi bi-briefcase me-2"></i>{{ $partner->specialization }}</li>@endif
                    <li class="mb-1"><i class="bi bi-{{ $partner->auto_publish ? 'lightning-charge text-success' : 'hourglass' }} me-2"></i>{{ $partner->auto_publish ? 'Listings go live without approval' : 'Listings need Terra approval' }}</li>
                    <li><i class="bi bi-clock-history me-2"></i>Last sign-in {{ $partner->last_login_at?->diffForHumans() ?? 'never' }}</li>
                </ul>
                @if ($partner->bio)<p class="small text-muted mt-3 mb-0">{{ $partner->bio }}</p>@endif
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <form method="POST" action="{{ route('admin.users.status', $partner) }}" class="flex-grow-1">@csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $partner->status === 'suspended' ? 'active' : 'suspended' }}">
                    <button class="btn btn-sm btn-outline-{{ $partner->status === 'suspended' ? 'success' : 'warning' }} w-100"><i class="bi bi-{{ $partner->status === 'suspended' ? 'unlock' : 'lock' }}"></i> {{ $partner->status === 'suspended' ? 'Reactivate' : 'Suspend' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.partners.destroy', $partner) }}" data-confirm="Delete {{ $partner->company_name ?? $partner->name }}? Their listings and subscription history will be deleted too. This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Subscription</span><a href="{{ route('admin.subscriptions.create', ['user' => $partner->id]) }}" class="btn btn-sm btn-light"><i class="bi bi-plus-lg"></i> Add</a></div>
            <div class="card-body">
                @if ($sub)
                    <div class="fw-semibold fs-5">{{ $sub->plan->name }}</div>
                    <div class="small text-muted mb-2">{{ money($sub->amount) }} · {{ $sub->starts_at?->format('d M Y') }} → {{ $sub->ends_at?->format('d M Y') }} · {{ $sub->daysLeft() }} days left</div>
                    <div class="small mb-1">Listings: {{ $quota['used'] }} / {{ $quota['max'] }}</div>
                    <div class="progress mb-2" style="height:6px"><div class="progress-bar bg-warning" style="width:{{ min(100, $quota['used'] / max(1, $quota['max']) * 100) }}%"></div></div>
                    <div class="small mb-1">Team: {{ $partner->subcontractors->count() }} / {{ $sub->plan->max_subcontractors }}</div>
                    <div class="progress" style="height:6px"><div class="progress-bar bg-info" style="width:{{ min(100, $partner->subcontractors->count() / max(1, $sub->plan->max_subcontractors) * 100) }}%"></div></div>
                @else
                    <x-empty icon="patch-question" title="No active subscription" text="The partner room is locked until a subscription is active." />
                @endif
            </div>
            @if ($partner->subscriptions->isNotEmpty())
                <div class="list-group list-group-flush small">
                    @foreach ($partner->subscriptions->sortByDesc('id') as $s)
                        <div class="list-group-item d-flex align-items-center gap-2">
                            <div class="flex-grow-1"><div class="fw-semibold">{{ $s->plan->name }} · {{ money($s->amount) }}</div><div class="text-muted">{{ $s->starts_at?->format('d M Y') ?? 'Requested '.$s->created_at->format('d M Y') }}{{ $s->ends_at ? ' → '.$s->ends_at->format('d M Y') : '' }}</div></div>
                            <x-status :value="$s->status" />
                            @if ($s->status === 'pending')<form method="POST" action="{{ route('admin.subscriptions.status', $s) }}" data-confirm="Confirm payment received and activate?">@csrf @method('PATCH')<button name="action" value="activate" class="btn btn-sm btn-primary">Activate</button></form>@endif
                            <a href="{{ route('admin.subscriptions.edit', $s) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><x-stat label="Live listings" :value="$stats['live']" icon="buildings" hint="{{ $stats['pending'] }} pending" /></div>
            <div class="col-6 col-md-3"><x-stat label="Open leads" :value="$stats['leads']" icon="funnel" color="info" /></div>
            <div class="col-6 col-md-3"><x-stat label="Closed deals" :value="$stats['deals']" icon="check2-circle" color="success" hint="{{ short_money($stats['volume']) }} volume" /></div>
            <div class="col-6 col-md-3"><x-stat label="Terra revenue" :value="short_money($stats['terra_fees'] + $stats['subscription_revenue'])" icon="cash-stack" color="warning" hint="Fees + subscriptions" /></div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Team ({{ $partner->subcontractors->count() }})</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead><tr><th>Agent</th><th>Contact</th><th class="text-center">Live listings</th><th class="text-center">Closed deals</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($partner->subcontractors as $a)
                        <tr>
                            <td class="fw-semibold">{{ $a->name }}</td>
                            <td>{{ $a->email }}<div class="text-muted">{{ $a->phone }}</div></td>
                            <td class="text-center">{{ $a->listings }}</td>
                            <td class="text-center">{{ $a->deals }}</td>
                            <td><x-status :value="$a->status" /></td>
                            <td class="text-end"><a href="{{ route('admin.users.edit', $a) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="person-workspace" title="No team members yet" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between"><span>Recent listings</span><a href="{{ route('admin.properties.index', ['partner' => $partner->id]) }}" class="small">All properties</a></div>
            <div class="list-group list-group-flush">
                @forelse ($listings as $p)
                    <a href="{{ route('admin.properties.show', $p) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div><div class="fw-semibold">{{ $p->title }}</div><div class="small text-muted">{{ $p->reference }} · {{ label($p->type) }} for {{ $p->purpose }} · agent {{ $p->agent?->name ?? '—' }}</div></div>
                        <div class="text-end"><div class="fw-semibold text-terra">{{ $p->price_label }}</div><x-status :value="$p->status" /></div>
                    </a>
                @empty
                    <x-empty icon="buildings" title="No listings yet" />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">Recent transactions</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead><tr><th>Reference</th><th>Property</th><th>Client</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($transactions as $t)
                        <tr>
                            <td><a href="{{ route('admin.transactions.show', $t) }}">{{ $t->reference }}</a></td>
                            <td>{{ $t->property?->title }}</td>
                            <td>{{ $t->client?->name ?? '—' }}</td>
                            <td class="text-end fw-semibold">{{ money($t->amount) }}</td>
                            <td><x-status :value="$t->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="arrow-left-right" title="No transactions yet" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
