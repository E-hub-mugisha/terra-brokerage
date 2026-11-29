@extends('layouts.portal')
@section('title', 'Leads & assignment')
@section('subtitle', 'Every lead on the platform — assign Terra leads to in-house agents')
@section('actions')
    <a href="{{ route('crm.board') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-kanban"></i> Board view</a>
    <a href="{{ route('admin.reports.export', 'leads') }}" class="btn btn-light btn-sm"><i class="bi bi-download"></i> CSV</a>
    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newLead"><i class="bi bi-plus-lg"></i> New lead</button>
    @if ($unassigned)<form method="POST" action="{{ route('admin.leads.auto-assign') }}" class="d-inline">@csrf<button class="btn btn-primary btn-sm"><i class="bi bi-shuffle"></i> Auto-assign {{ $unassigned }}</button></form>@endif
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-9">
        <ul class="nav nav-pills mb-3 gap-1">
            @foreach (['' => 'All', 'unassigned' => 'Unassigned ('.$unassigned.')', 'terra' => 'Terra in-house', 'partner' => 'Partner workspaces'] as $v => $l)
                <li class="nav-item"><a class="nav-link {{ request('scope', '') === $v ? 'active bg-terra' : '' }}" href="{{ request()->fullUrlWithQuery(['scope' => $v ?: null, 'page' => null]) }}">{{ $l }}</a></li>
            @endforeach
        </ul>
        <form class="card card-body mb-3">
            <input type="hidden" name="scope" value="{{ request('scope') }}">
            <div class="row g-2">
                <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, phone, email"></div>
                <div class="col-md-3"><select name="status" class="form-select"><option value="">Any stage</option>@foreach (\App\Models\Lead::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }} ({{ $counts[$s] ?? 0 }})</option>@endforeach</select></div>
                <div class="col-md-3"><select name="source" class="form-select"><option value="">Any source</option>@foreach (\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ label($s) }}</option>@endforeach</select></div>
                <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
            </div>
        </form>
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Lead</th><th>Interest</th><th>Source</th><th>Workspace</th><th>Stage</th><th style="width:240px">Assigned to</th></tr></thead>
                    <tbody>
                    @forelse ($leads as $l)
                        <tr>
                            <td><div class="fw-semibold"><a href="{{ route('crm.leads.show', $l) }}" class="text-navy text-decoration-none">{{ $l->name }}</a> @if ($l->priority === 'high')<i class="bi bi-fire text-danger"></i>@endif</div><div class="small text-muted">{{ $l->phone }} · {{ $l->created_at->diffForHumans() }}</div></td>
                            <td class="small">{{ label($l->interest) }} {{ $l->budget ? '· '.short_money($l->budget) : '' }}<div class="text-muted">{{ $l->property?->reference ?? $l->preferred_location }}</div></td>
                            <td class="small">{{ label($l->source) }}@if ($l->referrer)<div class="text-muted">by {{ $l->referrer->name }}</div>@endif</td>
                            <td class="small">{{ $l->partner?->company_name ?? 'Terra' }}</td>
                            <td><x-status :value="$l->status" /></td>
                            <td>
                                @if ($l->partner_id)
                                    <span class="small">{{ $l->assignee?->name ?? 'Partner handles' }}</span>
                                @else
                                    <form method="POST" action="{{ route('admin.leads.assign', $l) }}" class="d-flex gap-1">@csrf @method('PATCH')
                                        <select name="assigned_to" class="form-select form-select-sm">
                                            <option value="">— Choose agent —</option>
                                            @foreach ($agents as $a)<option value="{{ $a->id }}" @selected($l->assigned_to === $a->id)>{{ $a->name }} ({{ $a->open_leads }})</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-primary"><i class="bi bi-check"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="funnel" title="No leads match" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $leads->links() }}</div>
    </div>
    <div class="col-xl-3">
        <div class="card">
            <div class="card-header">Agent workload</div>
            <div class="list-group list-group-flush">
                @foreach ($agents as $a)
                    <a href="{{ route('admin.leads.index', ['agent' => $a->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <img src="{{ $a->avatar_url }}" class="avatar-sm" alt=""><span class="small flex-grow-1">{{ $a->name }}</span><span class="badge bg-terra-light text-terra">{{ $a->open_leads }} open</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newLead" tabindex="-1">
    <div class="modal-dialog modal-lg"><form method="POST" action="{{ route('admin.leads.store') }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">New lead</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-2">
            <div class="col-md-4"><label class="form-label small">Name *</label><input name="name" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label small">Phone *</label><input name="phone" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label small">Email</label><input name="email" type="email" class="form-control"></div>
            <div class="col-md-3"><label class="form-label small">Interest</label><select name="interest" class="form-select">@foreach (['buy', 'rent', 'sell', 'invest'] as $v)<option value="{{ $v }}">{{ label($v) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label small">Source</label><select name="source" class="form-select">@foreach (\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}">{{ label($s) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label small">Priority</label><select name="priority" class="form-select"><option value="medium">Medium</option><option value="high">High</option><option value="low">Low</option></select></div>
            <div class="col-md-3"><label class="form-label small">Budget</label><input type="number" name="budget" class="form-control"></div>
            <div class="col-md-6"><label class="form-label small">Assign to</label><select name="assigned_to" class="form-select"><option value="">Unassigned</option>@foreach ($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label small">Preferred location</label><input name="preferred_location" class="form-control"></div>
            <div class="col-12"><label class="form-label small">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            <input type="hidden" name="status" value="new">
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Create lead</button></div>
    </form></div>
</div>
@endsection
