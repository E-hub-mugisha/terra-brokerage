@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', $p === 'partner' ? 'Lead tracking' : 'My leads')
@section('subtitle', 'Your sales pipeline — follow up, qualify and convert')
@section('actions')<a href="{{ route('crm.board') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-kanban"></i> Board view</a><a href="{{ route($p.'.leads.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New lead</a>@endsection

@section('content')
<div class="row g-2 mb-3">
    @foreach (\App\Models\Lead::STATUSES as $s)
        <div class="col-4 col-md-2">
            <a href="{{ request()->fullUrlWithQuery(['status' => request('status') === $s ? null : $s]) }}" class="card text-center p-2 text-decoration-none {{ request('status') === $s ? 'border-2 border-primary' : '' }}">
                <div class="fs-4 fw-bold text-{{ status_color($s) }}">{{ $counts[$s] ?? 0 }}</div><div class="small text-muted">{{ label($s) }}</div>
            </a>
        </div>
    @endforeach
</div>
<form class="card card-body mb-3">
    <div class="row g-2">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, phone, email"></div>
        <div class="col-md-4"><select name="source" class="form-select"><option value="">All sources</option>@foreach (\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ label($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Lead</th><th>Interest</th><th>Budget</th><th>Source</th>@if ($p === 'partner')<th>Assigned</th>@endif<th>Follow-up</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($leads as $lead)
                <tr>
                    <td><div class="fw-semibold"><a href="{{ route('crm.leads.show', $lead) }}" class="text-navy text-decoration-none">{{ $lead->name }}</a> @if ($lead->priority === 'high')<i class="bi bi-fire text-danger" title="High priority"></i>@endif</div><div class="small text-muted">{{ $lead->phone }} {{ $lead->email ? '· '.$lead->email : '' }}</div></td>
                    <td class="small">{{ label($lead->interest) }} {{ $lead->property_type ? '· '.label($lead->property_type) : '' }}<div class="text-muted">{{ $lead->property?->reference ?? $lead->preferred_location }}</div></td>
                    <td class="small">{{ $lead->budget ? money($lead->budget) : '—' }}</td>
                    <td class="small">{{ label($lead->source) }}</td>
                    @if ($p === 'partner')<td class="small">{{ $lead->assignee?->name ?? 'Unassigned' }}</td>@endif
                    <td class="small {{ $lead->next_follow_up?->isPast() && ! in_array($lead->status, ['won', 'lost']) ? 'text-danger fw-semibold' : '' }}">{{ $lead->next_follow_up?->format('d M Y') ?? '—' }}</td>
                    <td><x-status :value="$lead->status" /></td>
                    <td class="text-end text-nowrap"><a href="{{ route('crm.leads.show', $lead) }}" class="btn btn-sm btn-light" title="Open lead"><i class="bi bi-eye"></i></a> <a href="{{ route($p.'.leads.edit', $lead) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="funnel" title="No leads" text="Leads from inquiries, referrals and walk-ins will appear here." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $leads->links() }}</div>
@endsection
