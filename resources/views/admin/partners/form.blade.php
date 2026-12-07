@extends('layouts.portal')
@php $editing = $partner->exists; @endphp
@section('title', $editing ? 'Edit partner' : 'Add partner')
@section('subtitle', $editing ? ($partner->company_name ?? $partner->name) : 'Create an independent partner account and, optionally, their first subscription')
@section('actions')<a href="{{ $editing ? route('admin.partners.show', $partner) : route('admin.partners.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<form method="POST" action="{{ $editing ? route('admin.partners.update', $partner) : route('admin.partners.store') }}" style="max-width:900px">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="card mb-4">
        <div class="card-header">Business</div>
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Company / brokerage name *</label><input name="company_name" class="form-control @error('company_name') is-invalid @enderror" value="{{ old('company_name', $partner->company_name) }}" required>@error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">License no.</label><input name="license_no" class="form-control" value="{{ old('license_no', $partner->license_no) }}"></div>
            <div class="col-md-6"><label class="form-label">Location</label><input name="location" class="form-control" value="{{ old('location', $partner->location) }}" placeholder="e.g. Musanze"></div>
            <div class="col-md-6"><label class="form-label">Specialization</label><input name="specialization" class="form-control" value="{{ old('specialization', $partner->specialization) }}" placeholder="e.g. Residential & land"></div>
            <div class="col-12"><label class="form-label">About the business</label><textarea name="bio" rows="3" class="form-control">{{ old('bio', $partner->bio) }}</textarea></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Account owner</div>
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Full name *</label><input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $partner->name) }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Phone *</label><input name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $partner->phone) }}" required>@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Email (sign-in) *</label><input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $partner->email) }}" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">{{ $editing ? 'New password (optional)' : 'Password *' }}</label><input type="text" name="password" class="form-control @error('password') is-invalid @enderror" {{ $editing ? '' : 'required' }} autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            @if ($editing)
                <div class="col-md-6"><label class="form-label">Account status *</label><select name="status" class="form-select @error('status') is-invalid @enderror">@foreach (['active', 'pending', 'suspended'] as $s)<option value="{{ $s }}" @selected(old('status', $partner->status) === $s)>{{ label($s) }}</option>@endforeach</select>@error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Active needs an active subscription.</div></div>
            @endif
            @if (auth()->user()->isSuperAdmin())
                <div class="col-12"><div class="form-check"><input type="checkbox" class="form-check-input" name="auto_publish" value="1" id="fAuto" @checked(old('auto_publish', $partner->auto_publish))><label class="form-check-label" for="fAuto">Listings go live without Terra approval</label></div></div>
            @endif
        </div>
    </div>

    @unless ($editing)
        <div class="card mb-4">
            <div class="card-header">First subscription <span class="text-muted small fw-normal">(optional)</span></div>
            <div class="card-body row g-3">
                <div class="col-md-5"><label class="form-label">Plan</label><select name="plan_id" class="form-select @error('plan_id') is-invalid @enderror"><option value="">— No subscription yet —</option>@foreach ($plans as $plan)<option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} — {{ money($plan->price) }} / {{ $plan->duration_days }}d</option>@endforeach</select>@error('plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-3"><label class="form-label">Status</label><select name="subscription_status" class="form-select"><option value="active" @selected(old('subscription_status', 'active') === 'active')>Paid · activate now</option><option value="pending" @selected(old('subscription_status') === 'pending')>Awaiting payment</option></select></div>
                <div class="col-md-4"><label class="form-label">Payment reference</label><input name="payment_reference" class="form-control" value="{{ old('payment_reference') }}" placeholder="MoMo / bank ID"></div>
                <div class="col-12 small text-muted"><i class="bi bi-info-circle"></i> Without an active subscription the partner can sign in but only sees their Subscription page.</div>
            </div>
        </div>
    @else
        <p class="small text-muted"><i class="bi bi-info-circle"></i> Subscriptions are managed on the partner's profile or the <a href="{{ route('admin.subscriptions.index', ['q' => $partner->email]) }}">Subscriptions</a> page.</p>
    @endunless

    <button class="btn btn-primary">{{ $editing ? 'Save partner' : 'Create partner' }}</button>
</form>
@endsection
