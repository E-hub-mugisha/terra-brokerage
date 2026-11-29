@extends('layouts.guest')
@section('title', 'Confirm password')

@section('content')
<h2 class="mb-2">Confirm your password</h2>
<p class="text-muted">This is a secure area. Please confirm your password before continuing.</p>
<form method="POST" action="{{ route('password.confirm') }}">
    @csrf
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <button class="btn btn-primary w-100">Confirm</button>
</form>
@endsection
