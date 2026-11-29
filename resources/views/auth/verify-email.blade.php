@extends('layouts.guest')
@section('title', 'Verify email')

@section('content')
<h2 class="mb-2">Verify your email</h2>
<p class="text-muted">Thanks for signing up! Please verify your email address by clicking the link we just emailed to you.</p>
@if (session('status') == 'verification-link-sent')<div class="alert alert-success small">A new verification link has been sent to your email.</div>@endif
<div class="d-flex gap-2">
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary">Resend verification email</button></form>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-link">Log out</button></form>
</div>
@endsection
