@extends('layouts.portal')
@section('title', 'Property approvals')
@section('subtitle', $properties->total().' listing(s) waiting for review — oldest first')

@section('content')
@forelse ($properties as $p)
    <div class="card mb-3">
        <div class="row g-0">
            <div class="col-md-3"><img src="{{ $p->cover_url }}" class="w-100 h-100 rounded-start" style="object-fit:cover;min-height:200px" alt=""></div>
            <div class="col-md-9">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <h5 class="mb-1">{{ $p->title }}</h5>
                            <div class="small text-muted">{{ $p->reference }} · {{ label($p->type) }} for {{ $p->purpose }} · {{ $p->location_label }} · submitted {{ $p->created_at->diffForHumans() }}</div>
                        </div>
                        <div class="fs-5 fw-bold text-terra">{{ $p->price_label }}</div>
                    </div>
                    <p class="small mt-2 mb-2">{{ \Illuminate\Support\Str::limit($p->description, 260) }}</p>
                    <div class="row small g-2 mb-3">
                        <div class="col-md-4"><span class="text-muted">Submitted by:</span> {{ $p->submitter?->name }} <span class="badge bg-light text-dark">{{ label($p->submitter?->role) }}</span></div>
                        <div class="col-md-4"><span class="text-muted">Agent:</span> {{ $p->agent?->name ?? '—' }} @if ($p->partner)<br><span class="text-muted">Partner:</span> {{ $p->partner->company_name }}@endif</div>
                        <div class="col-md-4"><span class="text-muted">Owner:</span> {{ $p->owner?->full_name ?? '—' }} · {{ $p->owner?->phone }}</div>
                        <div class="col-12 text-muted">{{ $p->bedrooms ? $p->bedrooms.' bd · ' : '' }}{{ $p->bathrooms ? $p->bathrooms.' ba · ' : '' }}{{ $p->area_sqm ? $p->area_sqm.' m² · ' : '' }}{{ $p->images->count() }} photo(s) · {{ implode(', ', $p->features ?? []) }}</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-end">
                        <form method="POST" action="{{ route('admin.properties.approve', $p) }}" class="d-flex gap-2 align-items-end">@csrf @method('PATCH')
                            <div><label class="form-label small mb-0">Commission %</label><input type="number" step="0.1" name="commission_rate" value="{{ $p->commission_rate }}" class="form-control form-control-sm" style="width:90px"></div>
                            <div class="form-check mb-1"><input type="checkbox" class="form-check-input" name="is_featured" value="1" id="ft{{ $p->id }}"><label class="form-check-label small" for="ft{{ $p->id }}">Feature</label></div>
                            <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> Approve & publish</button>
                        </form>
                        <form method="POST" action="{{ route('admin.properties.reject', $p) }}" class="d-flex gap-2 ms-md-auto">@csrf @method('PATCH')
                            <input name="rejection_reason" class="form-control form-control-sm" placeholder="Reason for rejection" required style="min-width:220px">
                            <button class="btn btn-outline-danger btn-sm">Reject</button>
                        </form>
                        <a href="{{ route('admin.properties.show', $p) }}" class="btn btn-light btn-sm">Details</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="card"><x-empty icon="check2-all" title="Nothing to review" text="New and edited listings from agents and partners will appear here." /></div>
@endforelse
{{ $properties->links() }}
@endsection
