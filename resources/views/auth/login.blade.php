@extends('layouts.guest')
@section('title', 'Sign in')

@section('content')
<h2 class="mb-1">Welcome back</h2>
<p class="text-muted mb-4">Sign in to your Terra room. New here? <a href="{{ route('register') }}">Create an account</a></p>

@if (session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif

<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus autocomplete="username">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <div class="d-flex justify-content-between"><label class="form-label">Password</label>
            @if (Route::has('password.request'))<a class="small" href="{{ route('password.request') }}">Forgot password?</a>@endif</div>
        <input type="password" name="password" class="form-control form-control-lg @error('password') is-invalid @enderror" required autocomplete="current-password">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Keep me signed in</label></div>
    <button class="btn btn-primary btn-lg w-100">Sign in</button>
</form>
@endsection
