@extends('layouts.portal')
@section('title', 'Reports')
@section('subtitle', $from->format('d M Y').' – '.$to->format('d M Y'))
@section('actions')
    <div class="dropdown">
        <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Export CSV</button>
        <ul class="dropdown-menu dropdown-menu-end">
            @foreach (['transactions', 'properties', 'leads', 'commissions', 'owners'] as $t)<li><a class="dropdown-item" href="{{ route('admin.reports.export', $t) }}">{{ label($t) }}</a></li>@endforeach
        </ul>
    </div>
@endsection

@section('content')
<form class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small">From</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-3"><label class="form-label small">To</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-4 d-flex gap-1 flex-wrap">
            @foreach (['This month' => [now()->startOfMonth(), now()], 'This year' => [now()->startOfYear(), now()], 'Last 12 months' => [now()->subMonths(11)->startOfMonth(), now()]] as $l => [$f, $t])
                <a href="?from={{ $f->format('Y-m-d') }}&to={{ $t->format('Y-m-d') }}" class="btn btn-sm btn-light">{{ $l }}</a>
            @endforeach
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Run report</button></div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="Sales volume" :value="short_money($kpis['volume'])" icon="graph-up-arrow" color="success" :hint="$kpis['deals'].' deals closed'" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Average deal" :value="short_money($kpis['avg'])" icon="calculator" color="primary" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Commission generated" :value="short_money($kpis['commission'])" icon="wallet2" color="warning" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Lead conversion" :value="$kpis['conversion'].'%'" icon="bullseye" color="info" :hint="$kpis['leads'].' new leads'" /></div>
    <div class="col-6 col-xl-3"><x-stat label="New listings" :value="$kpis['listings']" icon="buildings" color="secondary" /></div>
    <div class="col-6 col-xl-3"><x-stat label="New clients" :value="$kpis['clients']" icon="person-plus" color="danger" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Terra in-house volume" :value="short_money($channel['terra'])" icon="building" color="success" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Partner network volume" :value="short_money($channel['partner'])" icon="diagram-3" color="warning" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Closed sales & rentals by month</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($salesChart)'></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Volume by property type</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($typeChart)'></canvas></div></div></div></div>
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">New leads & listings</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($activityChart)'></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Lead sources</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($sourceChart)'></canvas></div></div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Agent & partner leaderboard</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>#</th><th>Name</th><th>Leads</th><th>Won</th><th>Conv.</th><th>Deals</th><th>Volume</th><th>Commission</th></tr></thead>
                    <tbody>
                    @foreach ($leaderboard as $i => $a)
                        <tr>
                            <td class="fw-bold text-muted">{{ $i + 1 }}</td>
                            <td><div class="fw-semibold small">{{ $a->name }}</div><div class="small text-muted">{{ label($a->role) }}{{ $a->partner_id ? ' · subcontractor' : '' }}</div></td>
                            <td>{{ $a->leads }}</td><td>{{ $a->won }}</td><td class="small">{{ $a->leads ? round($a->won / $a->leads * 100) : 0 }}%</td>
                            <td>{{ $a->deals }}</td><td class="fw-semibold small">{{ money($a->volume ?? 0) }}</td><td class="small">{{ money($a->earned ?? 0) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Sales by district</div>
            <div class="list-group list-group-flush">
                @php $maxD = max(1, $byDistrict->max('s') ?? 1); @endphp
                @forelse ($byDistrict as $d)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between small"><span class="fw-semibold">{{ $d->d }}</span><span>{{ short_money($d->s) }} · {{ $d->c }} deals</span></div>
                        <div class="progress mt-1" style="height:6px"><div class="progress-bar bg-terra" style="width:{{ $d->s / $maxD * 100 }}%"></div></div>
                    </div>
                @empty
                    <x-empty title="No closed deals in this period" />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
