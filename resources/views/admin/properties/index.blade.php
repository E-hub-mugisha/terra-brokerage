@extends('layouts.portal')
@section('title', 'All properties')
@section('subtitle', 'Every listing on the platform')
@section('actions')
    <a href="{{ route('admin.reports.export', 'properties') }}" class="btn btn-light btn-sm"><i class="bi bi-download"></i> CSV</a>
    <a href="{{ route('admin.properties.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add property</a>
@endsection

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach (\App\Models\Property::STATUSES as $s)
        <a href="{{ request()->fullUrlWithQuery(['status' => request('status') === $s ? null : $s]) }}" class="btn btn-sm {{ request('status') === $s ? 'btn-primary' : 'btn-light' }}">{{ label($s) }} <span class="badge bg-white text-dark">{{ $counts[$s] ?? 0 }}</span></a>
    @endforeach
</div>
<form class="card card-body mb-3">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Title, reference, area"></div>
        <div class="col-md-2"><select name="type" class="form-select"><option value="">Any type</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ label($t) }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="purpose" class="form-select"><option value="">Sale & rent</option><option value="sale" @selected(request('purpose') === 'sale')>Sale</option><option value="rent" @selected(request('purpose') === 'rent')>Rent</option></select></div>
        <div class="col-md-2"><select name="district" class="form-select"><option value="">Any district</option>@foreach (\App\Models\Property::DISTRICTS as $d)<option @selected(request('district') === $d)>{{ $d }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Property</th><th>Price</th><th>Owner (CRM)</th><th>Agent / Partner</th><th>Views</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($properties as $p)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $p->cover_url }}" class="thumb" alt=""><div><a href="{{ route('admin.properties.show', $p) }}" class="fw-semibold text-dark">{{ $p->title }}</a> @if ($p->is_featured)<i class="bi bi-star-fill text-gold"></i>@endif<div class="small text-muted">{{ $p->reference }} · {{ label($p->type) }} · {{ $p->district }}</div></div></div></td>
                    <td class="small fw-semibold text-nowrap">{{ $p->price_label }}</td>
                    <td class="small">@if ($p->owner)<a href="{{ route('admin.owners.show', $p->owner) }}">{{ $p->owner->full_name }}</a><div class="text-muted">{{ $p->owner->phone }}</div>@else — @endif</td>
                    <td class="small">{{ $p->agent?->name ?? '—' }}<div class="text-muted">{{ $p->partner?->company_name ?? 'Terra' }}</div></td>
                    <td class="small">{{ number_format($p->views) }}</td>
                    <td><x-status :value="$p->status" /></td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('admin.properties.feature', $p) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-light" title="Toggle featured"><i class="bi bi-star{{ $p->is_featured ? '-fill text-gold' : '' }}"></i></button></form>
                        <a href="{{ route('admin.properties.edit', $p) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        @if ($p->transactions_count)
                            <span class="d-inline-block" tabindex="0" title="Has deal records, so it cannot be deleted"><button class="btn btn-sm btn-light" disabled aria-label="Delete (not allowed)"><i class="bi bi-trash text-muted"></i></button></span>
                        @else
                            <form method="POST" action="{{ route('admin.properties.destroy', $p) }}" class="d-inline" data-confirm="Delete “{{ $p->title }}” ({{ $p->reference }})? This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="Delete" aria-label="Delete {{ $p->title }}"><i class="bi bi-trash"></i></button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="buildings" title="No properties match" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $properties->links() }}</div>
@endsection
