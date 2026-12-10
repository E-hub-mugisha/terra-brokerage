@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', 'Transactions')
@section('subtitle', 'Deals in progress and closed')
@section('actions')
    @if (isset($properties) && isset($clients))
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newTx"><i class="bi bi-plus-lg"></i> Record a deal</button>
    @endif
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Open pipeline value" :value="money($totals['open'])" icon="hourglass-split" color="warning" /></div>
    <div class="col-md-4"><x-stat label="Closed deal value" :value="money($totals['closed'])" icon="check2-circle" color="success" /></div>
    <div class="col-md-4">
        <form class="card h-100 p-3 d-flex justify-content-center">
            <select name="status" class="form-select" onchange="this.form.submit()"><option value="">All statuses</option>@foreach (\App\Models\Transaction::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
        </form>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Reference</th><th>Property</th><th>Client</th>@if ($p === 'partner')<th>Agent</th>@endif<th>Amount</th><th>Commission</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="fw-semibold">{{ $t->reference }}<div class="small text-muted">{{ $t->created_at->format('d M Y') }}</div></td>
                    <td class="small">{{ $t->property->title }}<div class="text-muted">{{ label($t->type) }}</div></td>
                    <td class="small">{{ $t->client?->name ?? '—' }}</td>
                    @if ($p === 'partner')<td class="small">{{ $t->agent?->name }}</td>@endif
                    <td class="fw-semibold">{{ money($t->amount) }}</td>
                    <td class="small">{{ money($t->commission_amount) }}</td>
                    <td><x-status :value="$t->status" /></td>
                    <td class="text-end"><a href="{{ route($p.'.transactions.show', $t) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="arrow-left-right" title="No transactions" text="Accept an offer or record a deal to start one." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>

@if (isset($properties) && isset($clients))
<div class="modal fade" id="newTx" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route($p.'.transactions.store') }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Record a deal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label">Property</label>
            <select name="property_id" class="form-select mb-3" required data-autofill><option value="">— Choose a property —</option>@foreach ($properties as $pr)<option value="{{ $pr->id }}" data-fill="{{ json_encode(['amount' => (int) $pr->price]) }}">{{ $pr->reference }} · {{ $pr->title }} ({{ money($pr->price) }})</option>@endforeach</select>
            <label class="form-label">Client</label>
            <select name="client_id" class="form-select mb-3" required>@foreach ($clients as $c)<option value="{{ $c->id }}">{{ $c->name }} · {{ $c->email }}</option>@endforeach</select>
            @if ($clients->isEmpty())<div class="form-text text-danger mb-2">No clients linked to you yet — clients appear after they inquire, book or make an offer.</div>@endif
            <label class="form-label">Agreed amount (RWF)</label>
            <input type="number" name="amount" class="form-control mb-3" required>
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control"></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Open transaction</button></div>
    </form></div>
</div>
@endif
@endsection
