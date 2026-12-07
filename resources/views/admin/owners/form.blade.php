@extends('layouts.portal')
@php $editing = $owner->exists; @endphp
@section('title', $editing ? 'Edit owner' : 'Add owner')
@section('subtitle', 'Owner details are private to Terra admins')
@section('actions')<a href="{{ $editing ? route('admin.owners.show', $owner) : route('admin.owners.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:900px">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.owners.update', $owner) : route('admin.owners.store') }}" class="row g-3" enctype="multipart/form-data">
            @csrf @if ($editing) @method('PUT') @endif
            <div class="col-12 d-flex align-items-center gap-3">
                <div id="ownerPhotoPreview" class="rounded-circle overflow-hidden bg-gold-light text-gold fw-bold d-grid flex-shrink-0" style="width:84px;height:84px;place-items:center;font-size:1.5rem">
                    @if ($owner->photo_url)<img src="{{ $owner->photo_url }}" alt="{{ $owner->full_name }}" style="width:100%;height:100%;object-fit:cover">@else{{ $owner->initials ?: '?' }}@endif
                </div>
                <div class="flex-grow-1">
                    <label class="form-label mb-1">Owner photo</label>
                    <input type="file" name="photo" id="ownerPhoto" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror">
                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">JPG, PNG or WebP, up to 4 MB.</div>
                    @if ($owner->photo)
                        <div class="form-check mt-1"><input type="checkbox" class="form-check-input" name="remove_photo" value="1" id="removePhoto"><label class="form-check-label small" for="removePhoto">Remove current photo</label></div>
                    @endif
                </div>
            </div>
            <div class="col-md-6"><label class="form-label">Full name *</label><input name="full_name" class="form-control" value="{{ old('full_name', $owner->full_name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Occupation</label><input name="occupation" class="form-control" value="{{ old('occupation', $owner->occupation) }}"></div>
            <div class="col-md-4"><label class="form-label">Phone *</label><input name="phone" class="form-control" value="{{ old('phone', $owner->phone) }}" required></div>
            <div class="col-md-4"><label class="form-label">Alternative phone</label><input name="alt_phone" class="form-control" value="{{ old('alt_phone', $owner->alt_phone) }}"></div>
            <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $owner->email) }}"></div>
            <div class="col-md-4"><label class="form-label">National ID</label><input name="national_id" class="form-control" value="{{ old('national_id', $owner->national_id) }}"></div>
            <div class="col-md-8"><label class="form-label">Address</label><input name="address" class="form-control" value="{{ old('address', $owner->address) }}"></div>
            <div class="col-md-4"><label class="form-label">Preferred contact *</label><select name="preferred_contact" class="form-select">@foreach (['phone', 'whatsapp', 'email', 'visit'] as $c)<option value="{{ $c }}" @selected(old('preferred_contact', $owner->preferred_contact) === $c)>{{ label($c) }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-label">Best time to call</label><input name="best_time_to_call" class="form-control" value="{{ old('best_time_to_call', $owner->best_time_to_call) }}"></div>
            <div class="col-md-6"><label class="form-label">Bank name</label><input name="bank_name" class="form-control" value="{{ old('bank_name', $owner->bank_name) }}"></div>
            <div class="col-md-6"><label class="form-label">Bank account</label><input name="bank_account" class="form-control" value="{{ old('bank_account', $owner->bank_account) }}"></div>
            <div class="col-12"><label class="form-label">Notes to remember</label><textarea name="notes" rows="5" class="form-control">{{ old('notes', $owner->notes) }}</textarea></div>
            <div class="col-12 d-flex justify-content-between">
                <button class="btn btn-primary">{{ $editing ? 'Save owner' : 'Add owner' }}</button>
            </div>
        </form>
        @if ($editing)
            @if ($owner->properties()->doesntExist())
                <form method="POST" action="{{ route('admin.owners.destroy', $owner) }}" data-confirm="Delete {{ $owner->full_name }} from the CRM?" class="mt-3">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete owner</button></form>
            @else
                <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> This owner has listings, so they can't be deleted until those listings are deleted or assigned to another owner.</p>
            @endif
        @endif
    </div>
</div>
@push('scripts')
<script>
document.getElementById('ownerPhoto')?.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.alt = '';
    img.style.cssText = 'width:100%;height:100%;object-fit:cover';
    document.getElementById('ownerPhotoPreview').replaceChildren(img);
});
</script>
@endpush
@endsection
