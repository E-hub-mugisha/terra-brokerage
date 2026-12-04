@extends('layouts.portal')
@php $room = $operator->isPartner() ? 'partner room' : 'independent agent room'; @endphp
@section('title', $operator->isPartner() ? 'Partner subscription' : 'Agent subscription')
@section('subtitle', 'Your access to the Terra platform')

@section('content')
@if ($operator->status !== 'active')
    <div class="alert alert-warning d-flex gap-2"><i class="bi bi-hourglass-split fs-5"></i><div><strong>Awaiting activation.</strong> Your {{ $room }} unlocks as soon as Terra confirms your subscription payment. Pay via MoMo/bank to Terra and submit the payment reference below if you haven't yet.</div></div>
@endif

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Current plan</div>
            <div class="card-body">
                @if ($active)
                    <h3 class="mb-0">{{ $active->plan->name }}</h3>
                    <div class="text-muted mb-3">{{ money($active->amount) }} · {{ $active->starts_at?->format('d M Y') }} → {{ $active->ends_at?->format('d M Y') }}</div>
                    @php $pct = $active->plan->duration_days ? min(100, $active->daysLeft() / $active->plan->duration_days * 100) : 0; @endphp
                    <div class="small mb-1">{{ $active->daysLeft() }} days remaining</div>
                    <div class="progress mb-4" style="height:8px"><div class="progress-bar bg-terra" style="width:{{ $pct }}%"></div></div>
                    <div class="small mb-1">Listings used: {{ $usage['listings'] }} / {{ $active->plan->max_listings }}</div>
                    <div class="progress mb-3" style="height:6px"><div class="progress-bar bg-warning" style="width:{{ min(100, $usage['listings'] / max(1, $active->plan->max_listings) * 100) }}%"></div></div>
                    @if (! is_null($usage['team']))
                    <div class="small mb-1">Subcontractors: {{ $usage['team'] }} / {{ $active->plan->max_subcontractors }}</div>
                    <div class="progress" style="height:6px"><div class="progress-bar bg-info" style="width:{{ min(100, $usage['team'] / max(1, $active->plan->max_subcontractors) * 100) }}%"></div></div>
                    @endif
                    <div class="small text-muted mt-3"><i class="bi bi-{{ $operator->canAutoPublish() ? 'lightning-charge' : 'hourglass' }}"></i> {{ $operator->canAutoPublish() ? 'Your listings go live instantly.' : 'Your listings are reviewed by Terra before going live.' }}</div>
                @else
                    <x-empty icon="patch-question" title="No active subscription" text="Choose a plan and submit your payment reference." />
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Renew or upgrade</div>
            <div class="card-body">
                <form method="POST" action="{{ route($operator->roomPrefix().'.subscription.store') }}">@csrf
                    @if ($plans->isEmpty())<x-empty icon="patch-question" title="No plans available" text="Terra has not published any plans for your account type yet." />@endif
                    <div class="row g-2 mb-3">
                        @foreach ($plans as $plan)
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="plan_id" id="plan{{ $plan->id }}" value="{{ $plan->id }}" @checked($loop->first)>
                                <label class="btn btn-outline-primary w-100 text-start p-3 h-100" for="plan{{ $plan->id }}">
                                    <div class="fw-bold">{{ $plan->name }}</div><div class="small">{{ money($plan->price) }} / {{ $plan->duration_days }}d</div>
                                    <div class="small opacity-75">{{ $plan->max_listings }} listings @if ($operator->isPartner())· {{ $plan->max_subcontractors }} team @endif· keep {{ 100 - $plan->platform_fee }}%</div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <label class="form-label">Payment reference (MoMo / bank transaction ID)</label>
                    <input name="payment_reference" class="form-control mb-3" required placeholder="e.g. MP2611250001">
                    <div class="small text-muted mb-3">Pay to <strong>{{ setting('payment_instructions', 'MoMo Pay 123456 · Bank of Kigali 0001-2345678-90 (Terra Brokerage Ltd)') }}</strong></div>
                    <button class="btn btn-primary" @disabled($plans->isEmpty())>Submit subscription request</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Subscription history</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Plan</th><th>Amount</th><th>Period</th><th>Payment ref.</th><th>Requested</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($history as $s)
                <tr><td class="fw-semibold">{{ $s->plan->name }}</td><td>{{ money($s->amount) }}</td><td class="small">{{ $s->starts_at?->format('d M Y') ?? '—' }} → {{ $s->ends_at?->format('d M Y') ?? '—' }}</td><td class="small">{{ $s->payment_reference ?? '—' }}</td><td class="small">{{ $s->created_at->format('d M Y') }}</td><td><x-status :value="$s->status" /></td></tr>
            @empty
                <tr><td colspan="6"><x-empty title="No subscriptions yet" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
