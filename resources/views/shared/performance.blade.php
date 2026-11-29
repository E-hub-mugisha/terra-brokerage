@extends('layouts.portal')
@section('title', $title)
@section('subtitle', 'Key metrics for the last 12 months')

@section('content')
<div class="row g-3 mb-4">
    @foreach ($kpis as [$label, $value, $icon, $color, $hint])
        <div class="col-6 col-xl-3"><x-stat :label="$label" :value="$value" :icon="$icon" :color="$color" :hint="$hint" /></div>
    @endforeach
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-6"><div class="card"><div class="card-header">Deals closed per month</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($dealsChart)'></canvas></div></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Sales volume per month</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($volumeChart)'></canvas></div></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Leads by source</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($sourceChart)'></canvas></div></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Lead pipeline</div><div class="card-body"><div class="chart-box"><canvas data-chart='@json($funnelChart)'></canvas></div></div></div></div>
</div>
@if ($team)
    <div class="card">
        <div class="card-header">Team performance</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Member</th><th>Listings</th><th>Leads</th><th>Won</th><th>Deals closed</th><th>Volume</th><th>Commission</th></tr></thead>
                <tbody>
                @foreach ($team as $m)
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><img src="{{ $m['user']->avatar_url }}" class="avatar-sm" alt=""><div>{{ $m['user']->name }}<div class="small text-muted">{{ $m['label'] }}</div></div></div></td>
                        <td>{{ $m['listings'] }}</td><td>{{ $m['leads'] }}</td><td>{{ $m['won'] }}</td><td>{{ $m['deals'] }}</td>
                        <td class="fw-semibold">{{ money($m['volume']) }}</td><td>{{ money($m['commission']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
