@extends('layouts.portal')
@section('title', 'Subscriptions')
@section('subtitle', 'Independent partners and independent agents pay a subscription to run their own business on Terra')
@section('actions')
    @if (auth()->user()->isSuperAdmin())<a href="{{ route('admin.plans.index') }}" class="btn btn-light btn-sm"><i class="bi bi-layers"></i> Manage plans</a>@endif
    <a href="{{ route('admin.subscriptions.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add subscription</a>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Monthly recurring revenue" :value="money($stats['mrr'])" icon="arrow-repeat" color="success" hint="Active subscriptions, normalised to 30 days" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Active subscriptions" :value="$stats['active']" icon="diagram-3" color="primary" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Awaiting activation" :value="$stats['pending']" icon="hourglass-split" color="warning" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Expiring in 7 days" :value="$stats['expiring']" icon="calendar-x" color="danger" /></div>
</div>

<form class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search operator, email or payment ref."></div>
        <div class="col-md-2"><select name="type" class="form-select"><option value="">All operators</option><option value="partner" @selected(request('type') === 'partner')>Partners</option><option value="agent" @selected(request('type') === 'agent')>Independent agents</option></select></div>
        <div class="col-md-2"><select name="plan" class="form-select"><option value="">Any plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}" @selected(request('plan') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option>@foreach (['pending', 'active', 'expired', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Operator</th><th>Plan</th><th>Amount</th><th>Payment ref.</th><th>Period</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($subscriptions as $s)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $s->user->company_name ?? $s->user->name }}</div>
                        <div class="small text-muted">{{ $s->user->name }} · {{ $s->user->phone }}</div>
                        <span class="badge bg-terra-light text-terra">{{ $s->user->isPartner() ? 'Partner' : 'Independent agent' }}</span>
                    </td>
                    <td>{{ $s->plan->name }}</td>
                    <td class="fw-semibold">{{ money($s->amount) }}</td>
                    <td class="small">{{ $s->payment_reference ?? '—' }}</td>
                    <td class="small">{{ $s->starts_at?->format('d M Y') ?? '—' }} → {{ $s->ends_at?->format('d M Y') ?? '—' }}@if ($s->status === 'active')<div class="text-muted">{{ $s->daysLeft() }} days left</div>@endif</td>
                    <td><x-status :value="$s->status" /></td>
                    <td class="text-end text-nowrap">
                        @if (in_array($s->status, ['pending', 'expired', 'cancelled']))<form method="POST" action="{{ route('admin.subscriptions.status', $s) }}" class="d-inline" data-confirm="Confirm payment received and activate?">@csrf @method('PATCH')<button name="action" value="activate" class="btn btn-sm btn-primary">Activate</button></form>@endif
                        @if (in_array($s->status, ['pending', 'active']))<form method="POST" action="{{ route('admin.subscriptions.status', $s) }}" class="d-inline" data-confirm="Cancel this subscription?">@csrf @method('PATCH')<button name="action" value="cancel" class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif
                        <a href="{{ route('admin.subscriptions.edit', $s) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        @if (auth()->user()->isSuperAdmin())
                            <form method="POST" action="{{ route('admin.subscriptions.destroy', $s) }}" class="d-inline" data-confirm="Delete this subscription record permanently?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                        @endif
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
@endsection
