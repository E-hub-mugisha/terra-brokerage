@extends('layouts.portal')
@section('title', 'Account settings')
@section('subtitle', 'Your login details, photo and public profile')

@section('content')
@php $u = auth()->user(); @endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">Profile information</div>
            <div class="card-body">
                @if (session('status') === 'profile-updated')<div class="alert alert-success small">Profile saved.</div>@endif
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf @method('patch')
                    <div class="col-12 d-flex align-items-center gap-3">
                        <img src="{{ $u->avatar_url }}" class="rounded-circle" width="72" height="72" style="object-fit:cover" alt="">
                        <div><label class="form-label small mb-1">Profile photo</label><input type="file" name="avatar" accept="image/*" class="form-control form-control-sm"></div>
                    </div>
                    <div class="col-md-6"><label class="form-label">Full name</label><input name="name" value="{{ old('name', $u->name) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $u->email) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" value="{{ old('phone', $u->phone) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Location</label><input name="location" value="{{ old('location', $u->location) }}" class="form-control"></div>
                    @if (! $u->isClient())
                        <div class="col-md-6"><label class="form-label">Specialization</label><input name="specialization" value="{{ old('specialization', $u->specialization) }}" class="form-control" placeholder="e.g. Residential sales"></div>
                        <div class="col-md-6"><label class="form-label">License number</label><input name="license_no" value="{{ old('license_no', $u->license_no) }}" class="form-control"></div>
                        @if ($u->isPartner())<div class="col-12"><label class="form-label">Business name</label><input name="company_name" value="{{ old('company_name', $u->company_name) }}" class="form-control"></div>@endif
                        <div class="col-12"><label class="form-label">Public bio</label><textarea name="bio" rows="3" class="form-control">{{ old('bio', $u->bio) }}</textarea></div>
                    @endif
                    <div class="col-12"><button class="btn btn-primary">Save changes</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Change password</div>
            <div class="card-body">
                @if (session('status') === 'password-updated')<div class="alert alert-success small">Password updated.</div>@endif
                <form method="POST" action="{{ route('password.update') }}" class="row g-3">
                    @csrf @method('put')
                    <div class="col-md-4"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror">@error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-4"><label class="form-label">New password</label><input type="password" name="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror">@error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-4"><label class="form-label">Confirm</label><input type="password" name="password_confirmation" class="form-control"></div>
                    <div class="col-12"><button class="btn btn-outline-primary">Update password</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border border-danger-subtle">
            <div class="card-header text-danger">Delete account</div>
            <div class="card-body">
                <p class="small text-muted">Once deleted, all of your data will be permanently removed.</p>
                <form method="POST" action="{{ route('profile.destroy') }}" data-confirm="Permanently delete your account?">
                    @csrf @method('delete')
                    <input type="password" name="password" class="form-control mb-2 @error('password', 'userDeletion') is-invalid @enderror" placeholder="Confirm with your password">
                    @error('password', 'userDeletion')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-danger w-100">Delete my account</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
