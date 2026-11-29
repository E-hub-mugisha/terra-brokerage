@extends('layouts.portal')
@php $editing = $agent->exists; @endphp
@section('title', $editing ? 'Edit subcontractor' : 'Add subcontractor')
@section('subtitle', 'They sign in to the Agents Room and work on your listings and leads')
@section('actions')<a href="{{ route('partner.subcontractors.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('partner.subcontractors.update', $agent) : route('partner.subcontractors.store') }}" class="row g-3">
            @csrf @if ($editing) @method('PUT') @endif
            <div class="col-md-6"><label class="form-label">Full name *</label><input name="name" class="form-control" value="{{ old('name', $agent->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Phone *</label><input name="phone" class="form-control" value="{{ old('phone', $agent->phone) }}" required></div>
            <div class="col-md-6"><label class="form-label">Email (login) *</label><input type="email" name="email" class="form-control" value="{{ old('email', $agent->email) }}" required></div>
            <div class="col-md-6"><label class="form-label">{{ $editing ? 'New password (leave blank to keep)' : 'Password *' }}</label><input type="text" name="password" class="form-control" {{ $editing ? '' : 'required' }} autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label">Specialization</label><input name="specialization" class="form-control" value="{{ old('specialization', $agent->specialization) }}"></div>
            <div class="col-md-6"><label class="form-label">Location</label><input name="location" class="form-control" value="{{ old('location', $agent->location) }}"></div>
            <div class="col-md-6">
                <label class="form-label">Commission share (%) *</label>
                <input type="number" step="0.5" name="commission_rate" class="form-control" value="{{ old('commission_rate', $agent->commission_rate) }}" required>
                <div class="form-text">Percentage of <em>your</em> partner share they earn on deals they close.</div>
            </div>
            <div class="col-12"><button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create account' }}</button></div>
        </form>
    </div>
</div>
@endsection
