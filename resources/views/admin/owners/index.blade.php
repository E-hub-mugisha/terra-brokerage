@extends('layouts.portal')
@section('title', 'CRM · Property owners')
@section('subtitle', 'Every listing owner with full contact details — never lose track of who owns what')
@section('actions')
    <a href="{{ route('admin.reports.export', 'owners') }}" class="btn btn-light btn-sm"><i class="bi bi-download"></i> CSV</a>
    <a href="{{ route('admin.owners.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Add owner</a>
@endsection

@section('content')
<form class="card card-body mb-3">
    <div class="row g-2 align-items-center">
        <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name, phone, email or national ID"></div>
        <div class="col-md-2"><select name="sort" class="form-select"><option value="">A–Z</option><option value="recent" @selected(request('sort') === 'recent')>Newest first</option></select></div>
        <div class="col-md-2"><div class="form-check"><input type="checkbox" class="form-check-input" name="stale" value="1" id="stale" @checked(request('stale'))><label class="form-check-label small" for="stale">Not contacted 30+ days</label></div></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Search</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Owner</th><th>Contact</th><th>Listings</th><th>Portfolio value</th><th>Last contacted</th><th></th></tr></thead>
            <tbody>
            @forelse ($owners as $o)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($o->photo_url)
                                <img src="{{ $o->photo_url }}" alt="" class="rounded-circle flex-shrink-0" style="width:36px;height:36px;object-fit:cover">
                            @else
                                <div class="rounded-circle bg-gold-light text-gold fw-bold d-grid small flex-shrink-0" style="width:36px;height:36px;place-items:center">{{ $o->initials }}</div>
                            @endif
                            <div><a href="{{ route('admin.owners.show', $o) }}" class="fw-semibold text-dark">{{ $o->full_name }}</a><div class="small text-muted">{{ $o->national_id ? 'ID '.$o->national_id : '' }} {{ $o->address }}</div></div>
                        </div>
                    </td>
                    <td class="small"><a href="tel:{{ $o->phone }}">{{ $o->phone }}</a>{{ $o->alt_phone ? ' / '.$o->alt_phone : '' }}<div class="text-muted">{{ $o->email }} · prefers {{ $o->preferred_contact }}</div></td>
                    <td class="small">
                        <span class="fw-semibold">{{ $o->properties_count }}</span> total · {{ $o->live_count }} live
                        <div class="text-muted">@foreach ($o->properties->take(2) as $p){{ $p->reference }}@if (! $loop->last), @endif @endforeach{{ $o->properties_count > 2 ? '…' : '' }}</div>
                    </td>
                    <td class="small fw-semibold">{{ money($o->portfolio ?? 0) }}</td>
                    <td class="small {{ ! $o->last_contacted_at || $o->last_contacted_at->lt(now()->subDays(30)) ? 'text-danger' : '' }}">{{ $o->last_contacted_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.owners.show', $o) }}" class="btn btn-sm btn-outline-primary">Open</a>
                        <a href="{{ route('admin.owners.edit', $o) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.owners.destroy', $o) }}" class="d-inline" data-confirm="Delete {{ $o->full_name }} from the CRM?">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-light text-danger" @disabled($o->properties_count) title="{{ $o->properties_count ? 'Has listings: delete or reassign them first' : 'Delete owner' }}"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="person-vcard" title="No owners found" text="Owners are added automatically when agents and partners submit listings." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $owners->links() }}</div>
@endsection
