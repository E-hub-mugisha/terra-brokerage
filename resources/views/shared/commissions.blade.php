@extends('layouts.portal')
@section('title', $title)
@section('subtitle', 'Earnings from completed deals — approved by finance, then paid out')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat label="Total earned" :value="money($totals['total'])" icon="wallet2" color="success" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pending approval" :value="money($totals['pending'])" icon="hourglass" color="warning" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Approved (to be paid)" :value="money($totals['approved'])" icon="check2" color="info" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Paid out" :value="money($totals['paid'])" icon="cash-stack" color="primary" /></div>
</div>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Commission history</span>
        <form><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All</option>@foreach (['pending', 'approved', 'paid'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Transaction</th><th>Property</th><th>Deal value</th><th>Type</th><th>Share</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($commissions as $c)
                <tr>
                    <td><a href="{{ route($showRoute, $c->transaction) }}" class="fw-semibold">{{ $c->transaction->reference }}</a><div class="small text-muted">{{ $c->created_at->format('d M Y') }}</div></td>
                    <td class="small">{{ $c->transaction->property->title }}</td>
                    <td class="small">{{ money($c->transaction->amount) }}</td>
                    <td class="small">{{ label($c->beneficiary) }}</td>
                    <td class="small">{{ rtrim(rtrim(number_format($c->rate, 2), '0'), '.') }}%</td>
                    <td class="fw-semibold">{{ money($c->amount) }}</td>
                    <td><x-status :value="$c->status" />@if ($c->paid_at)<div class="small text-muted">{{ $c->paid_at->format('d M Y') }}</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="wallet2" title="No commissions yet" text="Commissions are created when a deal is marked completed." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $commissions->links() }}</div>
@endsection
