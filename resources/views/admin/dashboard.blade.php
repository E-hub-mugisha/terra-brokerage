@extends('layouts.portal')
@section('title', 'Admin dashboard')
@section('subtitle', 'Overall management of the Terra Brokerage platform')
@section('actions')<a href="{{ route('admin.reports') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bar-chart-line"></i> Reports</a>@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat label="Terra revenue" :value="short_money($stats['revenue'])" icon="cash-stack" color="success" hint="Commission share + subscriptions" :href="route('admin.finance')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Sales volume closed" :value="short_money($stats['volume'])" icon="graph-up-arrow" color="primary" :hint="$stats['deals'].' deals in progress'" :href="route('admin.transactions.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Live listings" :value="$stats['listings']" icon="buildings" color="info" :hint="$stats['pending'].' awaiting approval'" :href="route('admin.approvals')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Open leads" :value="$stats['leads']" icon="funnel" color="warning" :hint="$stats['unassigned'].' unassigned'" :href="route('admin.leads.index')" /></div>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Clients" :value="$stats['clients']" icon="person-heart" color="danger" :href="route('admin.users.index', ['role' => 'client'])" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Agents" :value="$stats['agents']" icon="person-badge" color="success" :href="route('admin.users.index', ['role' => 'agent'])" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Independent partners" :value="$stats['partners']" icon="diagram-3" color="warning" :href="route('admin.subscriptions.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Commissions payable" :value="short_money($stats['payouts'])" icon="wallet2" color="secondary" :hint="$stats['inquiries'].' new inquiries'" :href="route('admin.finance')" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Sales volume — last 12 months</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($salesChart)'></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Live listings by type</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($typeChart)'></canvas></div></div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Awaiting approval</span><a href="{{ route('admin.approvals') }}" class="small">Review all</a></div>
            <div class="list-group list-group-flush">
                @forelse ($pendingProperties as $p)
                    <div class="list-group-item d-flex gap-3 align-items-center">
                        <img src="{{ $p->cover_url }}" class="thumb" alt="">
                        <div class="flex-grow-1 min-w-0"><div class="small fw-semibold text-truncate">{{ $p->title }}</div><div class="small text-muted">{{ money($p->price) }} · by {{ $p->submitter?->name }} · {{ $p->created_at->diffForHumans() }}</div></div>
                        <form method="POST" action="{{ route('admin.properties.approve', $p) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-primary">Approve</button></form>
                    </div>
                @empty
                    <x-empty icon="check2-all" title="All caught up" text="No listings waiting for approval." />
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Unassigned leads</span><a href="{{ route('admin.leads.index', ['scope' => 'unassigned']) }}" class="small">Assign</a></div>
            <div class="list-group list-group-flush">
                @forelse ($unassignedLeads as $l)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div><div class="small fw-semibold">{{ $l->name }} @if ($l->source === 'referral')<span class="badge bg-gold-light text-gold">Referral</span>@endif</div><div class="small text-muted">{{ $l->phone }} · {{ label($l->interest) }} · {{ $l->created_at->diffForHumans() }}</div></div>
                        <x-status :value="$l->status" />
                    </div>
                @empty
                    <x-empty icon="funnel" title="Every lead has an owner" />
                @endforelse
            </div>
            @if ($unassignedLeads->isNotEmpty())
                <div class="card-body pt-2"><form method="POST" action="{{ route('admin.leads.auto-assign') }}">@csrf<button class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-shuffle"></i> Auto-assign to agents</button></form></div>
            @endif
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Recent transactions</span><a href="{{ route('admin.transactions.index') }}" class="small">All</a></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Ref</th><th>Property</th><th>Agent</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($recentTransactions as $t)
                        <tr><td><a href="{{ route('admin.transactions.show', $t) }}" class="fw-semibold">{{ $t->reference }}</a></td><td class="small">{{ \Illuminate\Support\Str::limit($t->property->title, 40) }}</td><td class="small">{{ $t->agent?->name }}</td><td class="small fw-semibold">{{ money($t->amount) }}</td><td><x-status :value="$t->status" /></td></tr>
                    @empty
                        <tr><td colspan="5"><x-empty title="No transactions yet" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Top performers</div>
            <div class="list-group list-group-flush">
                @foreach ($topAgents as $i => $a)
                    <div class="list-group-item d-flex align-items-center gap-2">
                        <span class="fw-bold text-muted" style="width:18px">{{ $i + 1 }}</span>
                        <img src="{{ $a->avatar_url }}" class="avatar-sm" alt="">
                        <div class="flex-grow-1"><div class="small fw-semibold">{{ $a->name }}</div><div class="small text-muted">{{ label($a->role) }}</div></div>
                        <div class="small fw-bold">{{ short_money($a->volume ?? 0) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
