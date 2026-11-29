@extends('layouts.portal')
@section('title', 'Financial management')
@section('subtitle', 'Revenue, expenses and commission payouts · '.$from->format('d M Y').' – '.$to->format('d M Y'))
@section('actions')<a href="{{ route('admin.reports.export', 'commissions') }}" class="btn btn-light btn-sm"><i class="bi bi-download"></i> Commissions CSV</a>@endsection

@section('content')
<form class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small">From</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label small">To</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-4"><button class="btn btn-outline-primary w-100">Apply period</button></div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Total revenue" :value="money($summary['revenue'])" icon="cash-stack" color="success" :hint="'Commission '.short_money($summary['commission']).' · Subs '.short_money($summary['subscriptions'])" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Expenses" :value="money($summary['expenses'])" icon="receipt" color="danger" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Net profit" :value="money($summary['net'])" icon="piggy-bank" :color="$summary['net'] >= 0 ? 'primary' : 'danger'" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Commissions payable" :value="money($summary['payable'])" icon="wallet2" color="warning" :hint="money($summary['paid']).' paid this period'" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Revenue vs expenses (12 months)</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($chart)'></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Expenses by category</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($expenseChart)'></canvas></div></div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Commission payouts (agents, partners, referrals)</span>
        <form><select name="payout_status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Unpaid</option>@foreach (['pending', 'approved', 'paid'] as $s)<option value="{{ $s }}" @selected(request('payout_status') === $s)>{{ label($s) }}</option>@endforeach</select></form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Beneficiary</th><th>Transaction</th><th>Type</th><th>Rate</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($payouts as $c)
                <tr>
                    <td><div class="fw-semibold small">{{ $c->user?->name }}</div><div class="small text-muted">{{ $c->user?->phone }}</div></td>
                    <td class="small"><a href="{{ route('admin.transactions.show', $c->transaction) }}">{{ $c->transaction->reference }}</a><div class="text-muted">{{ \Illuminate\Support\Str::limit($c->transaction->property->title, 30) }}</div></td>
                    <td class="small">{{ label($c->beneficiary) }}</td>
                    <td class="small">{{ $c->rate }}%</td>
                    <td class="fw-semibold">{{ money($c->amount) }}</td>
                    <td><x-status :value="$c->status" /></td>
                    <td class="text-end text-nowrap">
                        @if ($c->status === 'pending')<form method="POST" action="{{ route('admin.commissions.update', $c) }}" class="d-inline">@csrf @method('PATCH')<button name="status" value="approved" class="btn btn-sm btn-outline-info">Approve</button></form>@endif
                        @if ($c->status !== 'paid')<form method="POST" action="{{ route('admin.commissions.update', $c) }}" class="d-inline" data-confirm="Mark {{ money($c->amount) }} as paid to {{ $c->user?->name }}?">@csrf @method('PATCH')<button name="status" value="paid" class="btn btn-sm btn-primary">Mark paid</button></form>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="wallet2" title="No payouts in this view" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body py-2">{{ $payouts->links() }}</div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Record an expense</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.expenses.store') }}" class="row g-2">@csrf
                    <div class="col-12"><input name="title" class="form-control" placeholder="Description" required></div>
                    <div class="col-6"><select name="category" class="form-select">@foreach (\App\Models\Expense::CATEGORIES as $c)<option value="{{ $c }}">{{ label($c) }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="number" name="amount" class="form-control" placeholder="Amount" required></div>
                    <div class="col-12"><input type="date" name="spent_on" value="{{ now()->format('Y-m-d') }}" class="form-control" required></div>
                    <div class="col-12"><textarea name="notes" rows="2" class="form-control" placeholder="Notes"></textarea></div>
                    <div class="col-12 d-grid"><button class="btn btn-primary">Add expense</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Expenses</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Description</th><th>Category</th><th>Amount</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($expenseList as $e)
                        <tr><td class="small">{{ $e->spent_on->format('d M Y') }}</td><td class="small">{{ $e->title }}<div class="text-muted">{{ $e->recorder?->name }}</div></td><td class="small">{{ label($e->category) }}</td><td class="fw-semibold">{{ money($e->amount) }}</td>
                            <td class="text-end"><form method="POST" action="{{ route('admin.expenses.destroy', $e) }}" data-confirm="Delete this expense?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form></td></tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="receipt" title="No expenses recorded" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body py-2">{{ $expenseList->links() }}</div>
        </div>
    </div>
</div>
@endsection
