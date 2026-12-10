@extends('layouts.portal')
@section('title', 'New transaction')
@section('subtitle', 'Record a deal directly')
@section('actions')<a href="{{ route('admin.transactions.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.transactions.store') }}" class="row g-3">@csrf
            <div class="col-12"><label class="form-label">Property *</label><select name="property_id" class="form-select" required data-autofill><option value="">— Choose a property —</option>@foreach ($properties as $p)<option value="{{ $p->id }}" data-fill="{{ json_encode(array_filter(['amount' => (int) $p->price, 'commission_rate' => $p->commission_rate !== null ? (float) $p->commission_rate : null], fn ($v) => $v !== null)) }}" @selected(old('property_id') == $p->id)>{{ $p->reference }} · {{ $p->title }} — {{ money($p->price) }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Client *</label><select name="client_id" class="form-select" required>@foreach ($clients as $c)<option value="{{ $c->id }}" @selected(old('client_id') == $c->id)>{{ $c->name }} · {{ $c->email }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Closing agent</label><select name="agent_id" class="form-select"><option value="">Property's listing agent</option>@foreach ($agents as $a)<option value="{{ $a->id }}" @selected(old('agent_id') == $a->id)>{{ $a->name }} ({{ label($a->role) }})</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Agreed amount (RWF) *</label><input type="number" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
            <div class="col-md-6"><label class="form-label">Commission rate (%) *</label><input type="number" step="0.1" name="commission_rate" class="form-control" value="{{ old('commission_rate', setting('default_commission', 5)) }}" required></div>
            <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" rows="3" class="form-control">{{ old('notes') }}</textarea></div>
            <div class="col-12"><button class="btn btn-primary">Create transaction</button></div>
        </form>
    </div>
</div>
@endsection
