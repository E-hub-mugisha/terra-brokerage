@extends('layouts.portal')
@section('title', 'Partner subscriptions')
@section('subtitle', 'Independent partners pay a subscription to run their own brokerage on Terra')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4"><x-stat label="Monthly recurring revenue" :value="money($mrr)" icon="arrow-repeat" color="success" hint="Active subscriptions, normalised to 30 days" /></div>
    <div class="col-md-4"><x-stat label="Active partners" :value="$plans->sum('active_count')" icon="diagram-3" color="primary" /></div>
    <div class="col-md-4"><x-stat label="Awaiting activation" :value="$subscriptions->where('status', 'pending')->count()" icon="hourglass-split" color="warning" /></div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Subscriptions</span>
        <form><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All</option>@foreach (['pending', 'active', 'expired', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Partner</th><th>Plan</th><th>Amount</th><th>Payment ref.</th><th>Period</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($subscriptions as $s)
                <tr>
                    <td><div class="fw-semibold">{{ $s->user->company_name ?? $s->user->name }}</div><div class="small text-muted">{{ $s->user->name }} · {{ $s->user->phone }}</div></td>
                    <td>{{ $s->plan->name }}</td>
                    <td class="fw-semibold">{{ money($s->amount) }}</td>
                    <td class="small">{{ $s->payment_reference ?? '—' }}</td>
                    <td class="small">{{ $s->starts_at?->format('d M Y') ?? '—' }} → {{ $s->ends_at?->format('d M Y') ?? '—' }}@if ($s->status === 'active')<div class="text-muted">{{ $s->daysLeft() }} days left</div>@endif</td>
                    <td><x-status :value="$s->status" /></td>
                    <td class="text-end text-nowrap">
                        @if (in_array($s->status, ['pending', 'expired', 'cancelled']))<form method="POST" action="{{ route('admin.subscriptions.update', $s) }}" class="d-inline" data-confirm="Confirm payment received and activate?">@csrf @method('PATCH')<button name="action" value="activate" class="btn btn-sm btn-primary">Activate</button></form>@endif
                        @if (in_array($s->status, ['pending', 'active']))<form method="POST" action="{{ route('admin.subscriptions.update', $s) }}" class="d-inline" data-confirm="Cancel this subscription?">@csrf @method('PATCH')<button name="action" value="cancel" class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="patch-check" title="No subscriptions" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body py-2">{{ $subscriptions->links() }}</div>
</div>

<h5 class="mb-3">Subscription plans</h5>
<div class="row g-3">
    @foreach ($plans as $plan)
        <div class="col-md-6 col-xl-4">
            <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="card h-100">@csrf @method('PUT')
                <div class="card-header d-flex justify-content-between"><span>{{ $plan->name }}</span><span class="badge bg-terra-light text-terra">{{ $plan->active_count }} active</span></div>
                <div class="card-body row g-2 small">
                    @include('admin.partials.plan-fields', ['plan' => $plan])
                </div>
                <div class="card-footer bg-white"><button class="btn btn-sm btn-outline-primary w-100">Save plan</button></div>
            </form>
        </div>
    @endforeach
    <div class="col-md-6 col-xl-4">
        <form method="POST" action="{{ route('admin.plans.store') }}" class="card h-100 border border-dashed">@csrf
            <div class="card-header">+ New plan</div>
            <div class="card-body row g-2 small">@include('admin.partials.plan-fields', ['plan' => new \App\Models\SubscriptionPlan(['duration_days' => 30, 'platform_fee' => 20, 'is_active' => true])])</div>
            <div class="card-footer bg-white"><button class="btn btn-sm btn-primary w-100">Create plan</button></div>
        </form>
    </div>
</div>
@endsection
