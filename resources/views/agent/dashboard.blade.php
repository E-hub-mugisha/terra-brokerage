@extends('layouts.portal')
@section('title', 'Agent dashboard')
@section('subtitle', 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.strtok($agent->name, ' ').' — here is your day.')
@section('actions')<a href="{{ route('agent.properties.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New listing</a>@endsection

@section('content')
@if ($agent->isSubcontractor())
    <div class="alert bg-gold-light border-0 small"><i class="bi bi-diagram-3 me-1"></i> You work as a subcontractor for <strong>{{ $agent->partner->company_name ?? $agent->partner->name }}</strong>. Your commissions are paid from the partner's share.</div>
@endif
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Live listings" :value="$stats['listings']" icon="buildings" color="success" :hint="$stats['pending'].' awaiting approval'" :href="route('agent.properties.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Active leads" :value="$stats['leads']" icon="funnel" color="info" :href="route('agent.leads.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Deals in progress" :value="$stats['deals']" icon="arrow-left-right" color="warning" :hint="$stats['closed'].' closed all-time'" :href="route('agent.transactions.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Commission earned" :value="short_money($stats['earned'])" icon="wallet2" color="primary" :hint="money($stats['unpaid']).' not yet paid'" :href="route('agent.commissions')" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Commission earned (last 12 months)</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($chart)'></canvas></div></div></div></div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Lead pipeline</div>
            <div class="card-body">
                @php $max = max(1, $pipeline->max() ?? 1); @endphp
                @foreach (\App\Models\Lead::STATUSES as $s)
                    <div class="mb-2"><div class="d-flex justify-content-between small"><span>{{ label($s) }}</span><strong>{{ $pipeline[$s] ?? 0 }}</strong></div>
                        <div class="progress" style="height:6px"><div class="progress-bar bg-{{ status_color($s) }}" style="width:{{ ($pipeline[$s] ?? 0) / $max * 100 }}%"></div></div></div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Upcoming viewings</span><a href="{{ route('agent.appointments.index') }}" class="small">All</a></div>
            <div class="list-group list-group-flush">
                @forelse ($appointments as $a)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><span class="fw-semibold small">{{ $a->scheduled_at->format('D d M, H:i') }}</span><x-status :value="$a->status" /></div>
                        <div class="small">{{ $a->property->title }}</div><div class="small text-muted">{{ $a->client->name }} · {{ $a->client->phone }}</div>
                    </div>
                @empty
                    <x-empty icon="calendar" title="No viewings scheduled" />
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Leads to follow up</span><a href="{{ route('agent.leads.index') }}" class="small">All</a></div>
            <div class="list-group list-group-flush">
                @forelse ($followUps as $l)
                    <a href="{{ route('agent.leads.edit', $l) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between"><span class="fw-semibold small">{{ $l->name }}</span><x-status :value="$l->status" /></div>
                        <div class="small text-muted">{{ $l->phone }} · {{ label($l->interest) }}</div>
                        <div class="small {{ $l->next_follow_up?->isPast() ? 'text-danger' : 'text-muted' }}"><i class="bi bi-alarm"></i> {{ $l->next_follow_up?->format('d M') ?? 'No date set' }}</div>
                    </a>
                @empty
                    <x-empty icon="funnel" title="No open leads" />
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Offers awaiting response</span><a href="{{ route('agent.offers.index') }}" class="small">All</a></div>
            <div class="list-group list-group-flush">
                @forelse ($offers as $o)
                    <a href="{{ route('agent.offers.index') }}" class="list-group-item list-group-item-action">
                        <div class="fw-semibold small">{{ money($o->amount) }} <span class="text-muted fw-normal">from {{ $o->client->name }}</span></div>
                        <div class="small text-muted">{{ $o->property->title }} (asking {{ short_money($o->property->price) }})</div>
                    </a>
                @empty
                    <x-empty icon="cash-coin" title="No pending offers" />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
