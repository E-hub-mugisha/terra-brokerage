@extends('layouts.portal')
@section('title', 'Transaction management')
@section('subtitle', 'All deals across Terra and partner workspaces')
@section('actions')
    <a href="{{ route('admin.reports.export', 'transactions') }}" class="btn btn-light btn-sm"><i class="bi bi-download"></i> CSV</a>
    <a href="{{ route('admin.transactions.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New transaction</a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Transactions (filtered)" :value="number_format($totals['count'])" icon="arrow-left-right" /></div>
    <div class="col-md-4"><x-stat label="Deal value" :value="money($totals['value'])" icon="cash" color="primary" /></div>
    <div class="col-md-4"><x-stat label="Commission pool" :value="money($totals['commission'])" icon="wallet2" color="warning" /></div>
</div>
<form class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Reference or property"></div>
        <div class="col-md-3"><select name="status" class="form-select"><option value="">Any status</option>@foreach (\App\Models\Transaction::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }} ({{ $counts[$s] ?? 0 }})</option>@endforeach</select></div>
        <div class="col-md-2"><select name="type" class="form-select"><option value="">Sale & rent</option><option value="sale" @selected(request('type') === 'sale')>Sale</option><option value="rent" @selected(request('type') === 'rent')>Rent</option></select></div>
        <div class="col-md-2"><select name="channel" class="form-select"><option value="">All channels</option><option value="terra" @selected(request('channel') === 'terra')>Terra in-house</option><option value="partner" @selected(request('channel') === 'partner')>Partners</option></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Reference</th><th>Property</th><th>Client</th><th>Agent / Partner</th><th>Amount</th><th>Commission</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="fw-semibold">{{ $t->reference }}<div class="small text-muted">{{ $t->created_at->format('d M Y') }}</div></td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($t->property->title, 38) }}<div class="text-muted">{{ label($t->type) }}</div></td>
                    <td class="small">{{ $t->client?->name ?? '—' }}</td>
                    <td class="small">{{ $t->agent?->name }}<div class="text-muted">{{ $t->partner?->company_name ?? 'Terra' }}</div></td>
                    <td class="fw-semibold">{{ money($t->amount) }}</td>
                    <td class="small">{{ money($t->commission_amount) }}<div class="text-muted">{{ $t->commission_rate }}%</div></td>
                    <td><x-status :value="$t->status" /></td>
                    <td class="text-end"><a href="{{ route('admin.transactions.show', $t) }}" class="btn btn-sm btn-outline-primary">Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="arrow-left-right" title="No transactions" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
