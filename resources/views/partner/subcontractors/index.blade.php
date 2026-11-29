@extends('layouts.portal')
@section('title', 'Subcontractors')
@section('subtitle', 'Agents working under your partner workspace · '.$subcontractors->count().' of '.$limit.' seats used')
@section('actions')<a href="{{ route('partner.subcontractors.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Add subcontractor</a>@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Agent</th><th>Contact</th><th>Commission share</th><th>Listings</th><th>Open leads</th><th>Deals</th><th>Earned</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($subcontractors as $s)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $s->avatar_url }}" class="avatar-sm" alt=""><div><div class="fw-semibold">{{ $s->name }}</div><div class="small text-muted">{{ $s->specialization }}</div></div></div></td>
                    <td class="small">{{ $s->email }}<div class="text-muted">{{ $s->phone }}</div></td>
                    <td>{{ rtrim(rtrim(number_format($s->commission_rate, 2), '0'), '.') }}% <span class="small text-muted">of your share</span></td>
                    <td>{{ $s->listings }}</td><td>{{ $s->open_leads }}</td><td>{{ $s->deals }}</td>
                    <td class="small fw-semibold">{{ money($s->earned ?? 0) }}</td>
                    <td><x-status :value="$s->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('partner.subcontractors.edit', $s) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('partner.subcontractors.toggle', $s) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-light" title="{{ $s->status === 'active' ? 'Suspend' : 'Activate' }}"><i class="bi bi-{{ $s->status === 'active' ? 'pause-circle text-warning' : 'play-circle text-success' }}"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty icon="person-workspace" title="No subcontractors yet" text="Create accounts for agents who sell under your brokerage. They get their own Agents Room." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
