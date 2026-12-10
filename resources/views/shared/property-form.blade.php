@extends('layouts.portal')
@php
    $p = auth()->user()->role;
    $editing = $property->exists;
    $owner = $property->owner;
    $features = old('features', $property->features ?? []);
@endphp
@section('title', $editing ? 'Edit property' : 'Add a property')
@section('subtitle', $editing ? $property->reference.' · '.$property->title : 'Listing details, photos and the owner\'s contact (kept private in the CRM)')
@section('actions')<a href="{{ route($p.'.properties.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<form method="POST" action="{{ $editing ? route($p.'.properties.update', $property) : route($p.'.properties.store') }}" enctype="multipart/form-data">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">Listing details</div>
                <div class="card-body row g-3">
                    <div class="col-12"><label class="form-label">Title *</label><input name="title" class="form-control" value="{{ old('title', $property->title) }}" placeholder="e.g. Modern 4-bedroom villa with garden in Kibagabaga" required></div>
                    <div class="col-md-4"><label class="form-label">Purpose *</label><select name="purpose" class="form-select">@foreach (\App\Models\Property::PURPOSES as $v)<option value="{{ $v }}" @selected(old('purpose', $property->purpose) === $v)>For {{ $v }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Type *</label><select name="type" class="form-select">@foreach (\App\Models\Property::TYPES as $v)<option value="{{ $v }}" @selected(old('type', $property->type) === $v)>{{ label($v) }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Price (RWF) *</label><input type="number" name="price" class="form-control" value="{{ old('price', $property->price ? (int) $property->price : '') }}" required><div class="form-text">Monthly rent for rentals.</div></div>
                    <div class="col-12"><label class="form-label">Description *</label><textarea name="description" rows="5" class="form-control" required>{{ old('description', $property->description) }}</textarea></div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">Location & specifications</div>
                <div class="card-body row g-3">
                    <div class="col-md-4"><label class="form-label">District *</label><select name="district" class="form-select">@foreach (\App\Models\Property::DISTRICTS as $d)<option @selected(old('district', $property->district) === $d)>{{ $d }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Sector / neighbourhood</label><input name="sector" class="form-control" value="{{ old('sector', $property->sector) }}"></div>
                    <div class="col-md-4"><label class="form-label">Street address</label><input name="address" class="form-control" value="{{ old('address', $property->address) }}"></div>
                    <div class="col-6 col-md-2"><label class="form-label">Bedrooms</label><input type="number" name="bedrooms" class="form-control" value="{{ old('bedrooms', $property->bedrooms) }}"></div>
                    <div class="col-6 col-md-2"><label class="form-label">Bathrooms</label><input type="number" name="bathrooms" class="form-control" value="{{ old('bathrooms', $property->bathrooms) }}"></div>
                    <div class="col-6 col-md-3"><label class="form-label">Built area (m²)</label><input type="number" name="area_sqm" class="form-control" value="{{ old('area_sqm', $property->area_sqm) }}"></div>
                    <div class="col-6 col-md-3"><label class="form-label">Plot size (m²)</label><input type="number" name="plot_sqm" class="form-control" value="{{ old('plot_sqm', $property->plot_sqm) }}"></div>
                    <div class="col-6 col-md-2"><label class="form-label">Year built</label><input type="number" name="year_built" class="form-control" value="{{ old('year_built', $property->year_built) }}"></div>
                    <div class="col-12"><hr class="my-1"></div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Latitude <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="number" step="0.0000001" name="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ old('latitude', $property->latitude) }}" placeholder="-1.9441">
                        @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Longitude <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="number" step="0.0000001" name="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ old('longitude', $property->longitude) }}" placeholder="30.0619">
                        @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Video tour URL <span class="text-muted fw-normal">(YouTube or Vimeo)</span></label>
                        <input type="url" name="video_url" class="form-control @error('video_url') is-invalid @enderror" value="{{ old('video_url', $property->video_url) }}" placeholder="https://youtu.be/…">
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><div class="form-text mt-0"><i class="bi bi-geo"></i> Tip: in Google Maps, right-click the plot and click the coordinates to copy them. Without coordinates the map shows the approximate district area.</div></div>
                    <div class="col-12"><label class="form-label">Features</label>
                        <div class="row g-1">@foreach (\App\Models\Property::FEATURES as $f)<div class="col-6 col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="features[]" value="{{ $f }}" id="f{{ $loop->index }}" @checked(in_array($f, $features))><label class="form-check-label small" for="f{{ $loop->index }}">{{ $f }}</label></div></div>@endforeach</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Photos</div>
                <div class="card-body">
                    @if ($editing && $property->images->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach ($property->images as $img)
                                <div class="position-relative">
                                    <img src="{{ $img->url }}" class="rounded border" style="width:120px;height:88px;object-fit:cover" alt="Photo {{ $loop->iteration }}">
                                    @if ($property->cover_image === $img->path)<span class="badge bg-dark position-absolute bottom-0 start-0 m-1">Cover</span>@endif
                                    <button type="submit" form="delete-photo-{{ $img->id }}" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 py-0 px-1" title="Delete photo" aria-label="Delete photo {{ $loop->iteration }}"><i class="bi bi-trash"></i></button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <input type="file" name="images[]" accept="image/*" multiple class="form-control" data-preview="#imgPreview">
                    <div class="form-text">Up to 10 images, 4MB each. The first image becomes the cover.</div>
                    <div id="imgPreview" class="mt-2"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4 border border-warning-subtle">
                <div class="card-header"><i class="bi bi-person-vcard me-1"></i> Property owner <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Private · CRM</span></div>
                <div class="card-body row g-2">
                    @if ($p === 'admin' && isset($owners))
                        <div class="col-12"><label class="form-label small">Existing owner</label>
                            <select name="owner_id" class="form-select form-select-sm" data-autofill><option value="">— Enter new owner below —</option>@foreach ($owners as $o)<option value="{{ $o->id }}" data-fill="{{ json_encode(collect(['full_name', 'phone', 'alt_phone', 'email', 'national_id', 'preferred_contact', 'address', 'best_time_to_call', 'notes'])->mapWithKeys(fn ($f) => ['owner['.$f.']' => $o->$f])) }}" @selected(old('owner_id', $property->owner_id) == $o->id)>{{ $o->full_name }} · {{ $o->phone }}</option>@endforeach</select>
                            <div class="form-text">Picking an owner fills in their details below. Changes you make there are saved to that owner.</div></div>
                    @endif
                    <div class="col-12"><label class="form-label small">Full name *</label><input name="owner[full_name]" class="form-control form-control-sm" value="{{ old('owner.full_name', $owner?->full_name) }}"></div>
                    <div class="col-6"><label class="form-label small">Phone *</label><input name="owner[phone]" class="form-control form-control-sm" value="{{ old('owner.phone', $owner?->phone) }}"></div>
                    <div class="col-6"><label class="form-label small">Alt. phone</label><input name="owner[alt_phone]" class="form-control form-control-sm" value="{{ old('owner.alt_phone', $owner?->alt_phone) }}"></div>
                    <div class="col-12"><label class="form-label small">Email</label><input name="owner[email]" type="email" class="form-control form-control-sm" value="{{ old('owner.email', $owner?->email) }}"></div>
                    <div class="col-6"><label class="form-label small">National ID</label><input name="owner[national_id]" class="form-control form-control-sm" value="{{ old('owner.national_id', $owner?->national_id) }}"></div>
                    <div class="col-6"><label class="form-label small">Prefers</label><select name="owner[preferred_contact]" class="form-select form-select-sm">@foreach (['phone', 'whatsapp', 'email', 'visit'] as $c)<option value="{{ $c }}" @selected(old('owner.preferred_contact', $owner?->preferred_contact) === $c)>{{ label($c) }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label small">Owner address</label><input name="owner[address]" class="form-control form-control-sm" value="{{ old('owner.address', $owner?->address) }}"></div>
                    <div class="col-12"><label class="form-label small">Best time to call</label><input name="owner[best_time_to_call]" class="form-control form-control-sm" value="{{ old('owner.best_time_to_call', $owner?->best_time_to_call) }}" placeholder="e.g. Weekdays after 17:00"></div>
                    <div class="col-12"><label class="form-label small">Notes to remember</label><textarea name="owner[notes]" rows="3" class="form-control form-control-sm" placeholder="Motivation for selling, negotiation flexibility, family details...">{{ old('owner.notes', $owner?->notes) }}</textarea></div>
                </div>
            </div>

            @if ($p === 'partner' && isset($subcontractors))
                <div class="card mb-4">
                    <div class="card-header">Handled by</div>
                    <div class="card-body">
                        <select name="agent_id" class="form-select"><option value="">Me ({{ auth()->user()->name }})</option>@foreach ($subcontractors as $s)<option value="{{ $s->id }}" @selected(old('agent_id', $property->agent_id) == $s->id)>{{ $s->name }}</option>@endforeach</select>
                        <div class="form-text">Viewings & offers go to this person.</div>
                    </div>
                </div>
            @endif

            @if ($p === 'admin' && isset($agents))
                <div class="card mb-4">
                    <div class="card-header">Assignment & publishing</div>
                    <div class="card-body row g-2">
                        <div class="col-12"><label class="form-label small">Listing agent</label><select name="agent_id" class="form-select form-select-sm" data-autofill><option value="">—</option>@foreach ($agents as $a)<option value="{{ $a->id }}" data-fill="{{ json_encode(['partner_id' => $a->partner_id ?? '']) }}" @selected(old('agent_id', $property->agent_id) == $a->id)>{{ $a->name }}{{ $a->partner_id ? ' (partner agent)' : '' }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label small">Partner workspace</label><select name="partner_id" class="form-select form-select-sm"><option value="">— Terra in-house —</option>@foreach ($partners as $pt)<option value="{{ $pt->id }}" @selected(old('partner_id', $property->partner_id) == $pt->id)>{{ $pt->company_name ?? $pt->name }}</option>@endforeach</select></div>
                        <div class="col-6"><label class="form-label small">Status</label><select name="status" class="form-select form-select-sm">@foreach (\App\Models\Property::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $property->status ?? 'approved') === $s)>{{ label($s) }}</option>@endforeach</select></div>
                        <div class="col-6"><label class="form-label small">Commission %</label><input type="number" step="0.1" name="commission_rate" class="form-control form-control-sm" value="{{ old('commission_rate', $property->commission_rate ?? setting('default_commission', 5)) }}"></div>
                        <div class="col-12"><div class="form-check"><input type="hidden" name="is_featured" value="0"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" @checked(old('is_featured', $property->is_featured))><label class="form-check-label small" for="feat">Featured on homepage</label></div></div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg">{{ $p === 'admin' ? 'Save property' : ($editing ? 'Save & resubmit for approval' : 'Submit for approval') }}</button>
                    @if ($p !== 'admin')<button name="draft" value="1" class="btn btn-outline-secondary">Save as draft</button>@endif
                </div>
            </div>
        </div>
    </div>
</form>
{{-- Photo delete forms live outside the main form (forms cannot be nested); buttons above target them via form="…" --}}
@if ($editing)
    @foreach ($property->images as $img)
        <form id="delete-photo-{{ $img->id }}" method="POST" action="{{ route('properties.images.destroy', [$property, $img]) }}" data-confirm="Delete this photo? This cannot be undone.">@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection
