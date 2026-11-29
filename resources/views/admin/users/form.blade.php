@extends('layouts.portal')
@php $editing = $user->exists; @endphp
@section('title', $editing ? 'Edit user' : 'New user')
@section('subtitle', $editing ? $user->email : 'Create an admin, agent, partner or client account')
@section('actions')<a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<div class="card" style="max-width:900px">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="row g-3">
            @csrf @if ($editing) @method('PUT') @endif
            <div class="col-md-4"><label class="form-label">Role *</label><select name="role" class="form-select" @disabled($editing && $user->id === auth()->id())>@foreach (\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ label($r) }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Status *</label><select name="status" class="form-select" @disabled($editing && $user->id === auth()->id())>@foreach (['active', 'pending', 'suspended'] as $s)<option value="{{ $s }}" @selected(old('status', $user->status) === $s)>{{ label($s) }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Commission share (%) *</label><input type="number" step="0.5" name="commission_rate" class="form-control" value="{{ old('commission_rate', $user->commission_rate) }}" required><div class="form-text">Agents: share of the deal commission.</div></div>
            <div class="col-md-6"><label class="form-label">Full name *</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
            <div class="col-md-6"><label class="form-label">{{ $editing ? 'New password (optional)' : 'Password *' }}</label><input type="text" name="password" class="form-control" {{ $editing ? '' : 'required' }} autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label">Works under partner (subcontractor)</label><select name="partner_id" class="form-select"><option value="">— None / Terra in-house —</option>@foreach ($partners as $p)<option value="{{ $p->id }}" @selected(old('partner_id', $user->partner_id) == $p->id)>{{ $p->company_name ?? $p->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Company / brokerage name</label><input name="company_name" class="form-control" value="{{ old('company_name', $user->company_name) }}"></div>
            <div class="col-md-4"><label class="form-label">License no.</label><input name="license_no" class="form-control" value="{{ old('license_no', $user->license_no) }}"></div>
            <div class="col-md-4"><label class="form-label">Specialization</label><input name="specialization" class="form-control" value="{{ old('specialization', $user->specialization) }}"></div>
            <div class="col-md-4"><label class="form-label">Location</label><input name="location" class="form-control" value="{{ old('location', $user->location) }}"></div>
            <div class="col-12"><label class="form-label">Bio</label><textarea name="bio" rows="3" class="form-control">{{ old('bio', $user->bio) }}</textarea></div>
            @if ($editing && $user->id === auth()->id())<input type="hidden" name="role" value="{{ $user->role }}"><input type="hidden" name="status" value="{{ $user->status }}">@endif
            <div class="col-12"><button class="btn btn-primary">{{ $editing ? 'Save user' : 'Create user' }}</button></div>
        </form>
    </div>
</div>
@endsection
