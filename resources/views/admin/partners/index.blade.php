@extends('layouts.portal')
@section('title', 'Independent partners')
@section('subtitle', 'Brokerages running their own business on Terra')
@section('actions')<a href="{{ route('admin.partners.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add partner</a>@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat label="All partners" :value="$stats['total']" icon="diagram-3" color="primary" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Active" :value="$stats['active']" icon="check2-circle" color="success" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Awaiting activation" :value="$stats['pending']" icon="hourglass-split" color="warning" :href="route('admin.partners.index', ['status' => 'pending'])" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Plan expiring in 7 days" :value="$stats['expiring']" icon="calendar-x" color="danger" /></div>
</div>

<form class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search company, name, email, phone, location"></div>
        <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option>@foreach (['active', 'pending', 'suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="plan" class="form-select"><option value="">Any plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}" @selected(request('plan') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="sort" class="form-select"><option value="">A–Z</option><option value="recent" @selected(request('sort') === 'recent')>Newest first</option></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Partner</th><th>Plan</th><th class="text-center">Live listings</th><th class="text-center">Team</th><th class="text-end">Closed deals</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($partners as $p)
                @php $sub = $p->activeSubscription; @endphp
                <tr>
                    <td>
                        <div class="d-flex gap-2 align-items-center">
                            <img src="{{ $p->avatar_url }}" class="avatar-sm" alt="">
                            <div>
                                <a href="{{ route('admin.partners.show', $p) }}" class="fw-semibold text-dark">{{ $p->company_name ?? $p->name }}</a>
                                <div class="small text-muted">{{ $p->name }} · {{ $p->phone ?? $p->email }}@if ($p->location) · {{ $p->location }}@endif</div>
                            </div>
                        </div>
                    </td>
                    <td class="small">
                        @if ($sub)
                            <div class="fw-semibold">{{ $sub->plan->name }}</div><div class="text-muted">until {{ $sub->ends_at?->format('d M Y') }} ({{ $sub->daysLeft() }}d)</div>
                        @elseif ($p->latestSubscription)
                            <div>{{ $p->latestSubscription->plan->name }}</div><x-status :value="$p->latestSubscription->status" />
                        @else
                            <span class="text-muted">No subscription</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $p->live_listings }}@if ($sub)<span class="text-muted small"> / {{ $sub->plan->max_listings }}</span>@endif</td>
                    <td class="text-center">{{ $p->team_count }}@if ($sub)<span class="text-muted small"> / {{ $sub->plan->max_subcontractors }}</span>@endif</td>
                    <td class="text-end">{{ $p->deals_count }}<div class="small text-muted">{{ short_money($p->volume ?? 0) }}</div></td>
                    <td><x-status :value="$p->status" />@if ($p->auto_publish)<i class="bi bi-lightning-charge text-success ms-1" title="Listings go live without approval"></i>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.partners.show', $p) }}" class="btn btn-sm btn-light" title="View"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.partners.edit', $p) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.users.status', $p) }}" class="d-inline">@csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $p->status === 'suspended' ? 'active' : 'suspended' }}">
                            <button class="btn btn-sm btn-light" title="{{ $p->status === 'suspended' ? 'Reactivate' : 'Suspend' }}"><i class="bi bi-{{ $p->status === 'suspended' ? 'unlock text-success' : 'lock text-warning' }}"></i></button>
                        </form>
                        <form method="POST" action="{{ route('admin.partners.destroy', $p) }}" class="d-inline" data-confirm="Delete {{ $p->company_name ?? $p->name }}? Their listings and subscription history will be deleted too. This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="diagram-3" title="No partners found" text="Add an independent partner, or change the filters." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body py-2">{{ $partners->links() }}</div>
</div>
@endsection
