@extends('layouts.portal')
@php $editing = $subscription->exists; @endphp
@section('title', $editing ? 'Edit subscription' : 'Add subscription')
@section('subtitle', $editing ? ($subscription->user->company_name ?? $subscription->user->name).' · '.$subscription->plan->name : 'Record a subscription for an independent partner or agent')
@section('actions')<a href="{{ route('admin.subscriptions.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:820px">
    <div class="card-body">
        @if ($operators->isEmpty())
            <x-empty icon="people" title="No operators yet" text="Create an independent partner or independent agent in Users first." />
        @else
        <form method="POST" action="{{ $editing ? route('admin.subscriptions.update', $subscription) : route('admin.subscriptions.store') }}" class="row g-3">
            @csrf @if ($editing) @method('PUT') @endif
            <div class="col-md-6">
                <label class="form-label">Operator *</label>
                <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                    <option value="">— Choose —</option>
                    @foreach ($operators->groupBy(fn ($u) => $u->isPartner() ? 'Independent partners' : 'Independent agents') as $group => $list)
                        <optgroup label="{{ $group }}">@foreach ($list as $u)<option value="{{ $u->id }}" @selected(old('user_id', $subscription->user_id) == $u->id)>{{ $u->company_name ? $u->company_name.' — ' : '' }}{{ $u->name }}</option>@endforeach</optgroup>
                    @endforeach
                </select>
                @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Plan *</label>
                <select name="subscription_plan_id" id="planSelect" class="form-select @error('subscription_plan_id') is-invalid @enderror" required>
                    @foreach ($plans as $p)<option value="{{ $p->id }}" data-price="{{ (int) $p->price }}" @selected(old('subscription_plan_id', $subscription->subscription_plan_id) == $p->id)>{{ $p->name }} — {{ money($p->price) }} / {{ $p->duration_days }}d ({{ \App\Models\SubscriptionPlan::AUDIENCES[$p->audience] ?? $p->audience }}){{ $p->is_active ? '' : ' · retired' }}</option>@endforeach
                </select>
                @error('subscription_plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4"><label class="form-label">Amount paid (RWF)</label><input type="number" step="1" min="0" name="amount" id="amountInput" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $subscription->amount !== null ? (int) $subscription->amount : '') }}" placeholder="Plan price">@error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Leave blank to use the plan price.</div></div>
            <div class="col-md-4"><label class="form-label">Status *</label><select name="status" class="form-select">@foreach (['pending', 'active', 'expired', 'cancelled'] as $st)<option value="{{ $st }}" @selected(old('status', $subscription->status) === $st)>{{ label($st) }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Payment reference</label><input name="payment_reference" class="form-control" value="{{ old('payment_reference', $subscription->payment_reference) }}" placeholder="MoMo / bank ID"></div>
            <div class="col-md-6"><label class="form-label">Starts</label><input type="date" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at', $subscription->starts_at?->toDateString()) }}">@error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Ends</label><input type="date" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at', $subscription->ends_at?->toDateString()) }}">@error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Active with no dates → today + plan duration.</div></div>
            <div class="col-12 small text-muted"><i class="bi bi-info-circle"></i> Saving as <strong>Active</strong> replaces the operator's other active subscription and unlocks their room. An operator left with no active subscription goes back to pending.</div>
            <div class="col-12"><button class="btn btn-primary">{{ $editing ? 'Save subscription' : 'Add subscription' }}</button></div>
        </form>
        @endif
    </div>
</div>
@push('scripts')
<script>
document.getElementById('planSelect')?.addEventListener('change', e => {
    const amount = document.getElementById('amountInput');
    amount.placeholder = e.target.selectedOptions[0].dataset.price;
});
</script>
@endpush
@endsection
