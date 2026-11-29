@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', $p === 'partner' ? 'Property submissions' : 'My properties')
@section('subtitle', 'Listings you manage — new and edited listings go to admin for approval')
@section('actions')<a href="{{ route($p.'.properties.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add property</a>@endsection

@section('content')
@isset($quota)
    <div class="alert alert-light border small d-flex align-items-center gap-2"><i class="bi bi-info-circle"></i> Plan usage: <strong>{{ $quota['used'] }} / {{ $quota['max'] }}</strong> active listings on your {{ $quota['plan'] }} plan.</div>
@endisset
<form class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search title, reference, area"></div>
        <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option>@foreach (\App\Models\Property::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="type" class="form-select"><option value="">Any type</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ label($t) }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="purpose" class="form-select"><option value="">Sale & rent</option><option value="sale" @selected(request('purpose') === 'sale')>Sale</option><option value="rent" @selected(request('purpose') === 'rent')>Rent</option></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Property</th><th>Price</th><th>Owner</th>@if ($p === 'partner')<th>Handled by</th>@endif<th>Activity</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($properties as $property)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $property->cover_url }}" class="thumb" alt=""><div><div class="fw-semibold">{{ $property->title }}</div><div class="small text-muted">{{ $property->reference }} · {{ label($property->type) }} · {{ $property->district }}</div></div></div></td>
                    <td class="fw-semibold text-nowrap">{{ $property->price_label }}</td>
                    <td class="small">{{ $property->owner?->full_name ?? '—' }}<div class="text-muted">{{ $property->owner?->phone }}</div></td>
                    @if ($p === 'partner')<td class="small">{{ $property->agent?->id === auth()->id() ? 'Me' : ($property->agent?->name ?? '—') }}</td>@endif
                    <td class="small text-nowrap"><i class="bi bi-eye"></i> {{ $property->views }} · <i class="bi bi-chat"></i> {{ $property->inquiries_count }} · <i class="bi bi-calendar"></i> {{ $property->appointments_count }} · <i class="bi bi-cash"></i> {{ $property->offers_count }}</td>
                    <td><x-status :value="$property->status" />@if ($property->status === 'rejected' && $property->rejection_reason)<div class="small text-danger mt-1">{{ $property->rejection_reason }}</div>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('properties.show', $property) }}" class="btn btn-sm btn-light" title="Preview" target="_blank"><i class="bi bi-eye"></i></a>
                        <a href="{{ route($p.'.properties.edit', $property) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route($p.'.properties.destroy', $property) }}" class="d-inline" data-confirm="Delete this property?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="buildings" title="No properties yet" text="Add your first listing — it goes live after admin approval." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $properties->links() }}</div>
@endsection
