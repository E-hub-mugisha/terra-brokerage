@extends('layouts.guest')
@section('title', 'Forgot password')

@section('content')
<h2 class="mb-1">Reset your password</h2>
<p class="text-muted mb-4">Enter your email and we'll send you a reset link.</p>
@if (session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <button class="btn btn-primary btn-lg w-100">Email reset link</button>
    <a href="{{ route('login') }}" class="btn btn-link w-100 mt-2">Back to sign in</a>
</form>
@endsection
