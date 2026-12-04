@extends('layouts.portal')
@php $editing = $plan->exists; @endphp
@section('title', $editing ? 'Edit plan' : 'New plan')
@section('subtitle', $editing ? $plan->name : 'A subscription plan for independent partners or agents')
@section('actions')<a href="{{ route('admin.plans.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:820px">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="row g-3">
            @csrf @if ($editing) @method('PUT') @endif
            <div class="col-md-6"><label class="form-label">Name *</label><input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $plan->name) }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Sold to *</label><select name="audience" class="form-select">@foreach (\App\Models\SubscriptionPlan::AUDIENCES as $key => $label)<option value="{{ $key }}" @selected(old('audience', $plan->audience) === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Price (RWF) *</label><input type="number" min="0" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $plan->price !== null ? (int) $plan->price : '') }}" required>@error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Duration (days) *</label><input type="number" min="1" name="duration_days" class="form-control @error('duration_days') is-invalid @enderror" value="{{ old('duration_days', $plan->duration_days) }}" required>@error('duration_days')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label">Max active listings *</label><input type="number" min="0" name="max_listings" class="form-control" value="{{ old('max_listings', $plan->max_listings) }}" required></div>
            <div class="col-md-4"><label class="form-label">Max subcontractors *</label><input type="number" min="0" name="max_subcontractors" class="form-control" value="{{ old('max_subcontractors', $plan->max_subcontractors) }}" required><div class="form-text">Partners only; agent plans have no team.</div></div>
            <div class="col-md-4"><label class="form-label">Terra platform fee (%) *</label><input type="number" step="0.5" min="0" max="100" name="platform_fee" class="form-control @error('platform_fee') is-invalid @enderror" value="{{ old('platform_fee', $plan->platform_fee) }}" required>@error('platform_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Share of each deal's commission Terra keeps.</div></div>
            <div class="col-12"><label class="form-label">Features (one per line)</label><textarea name="features" rows="4" class="form-control">{{ old('features', $plan->features) }}</textarea></div>
            <div class="col-12"><div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="isActive" @checked(old('is_active', $plan->is_active))><label class="form-check-label" for="isActive">Available for sign-up</label></div></div>
            <div class="col-12"><button class="btn btn-primary">{{ $editing ? 'Save plan' : 'Create plan' }}</button></div>
        </form>
    </div>
</div>
@endsection
