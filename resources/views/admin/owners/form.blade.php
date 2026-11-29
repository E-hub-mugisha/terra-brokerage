@extends('layouts.portal')
@php $editing = $owner->exists; @endphp
@section('title', $editing ? 'Edit owner' : 'Add owner')
@section('subtitle', 'Owner details are private to Terra admins')
@section('actions')<a href="{{ $editing ? route('admin.owners.show', $owner) : route('admin.owners.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:900px">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.owners.update', $owner) : route('admin.owners.store') }}" class="row g-3">
            @csrf @if ($editing) @method('PUT') @endif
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
        @if ($editing && $owner->properties()->doesntExist())
            <form method="POST" action="{{ route('admin.owners.destroy', $owner) }}" data-confirm="Remove this owner from the CRM?" class="mt-2">@csrf @method('DELETE')<button class="btn btn-link text-danger p-0 small">Delete owner</button></form>
        @endif
    </div>
</div>
@endsection
