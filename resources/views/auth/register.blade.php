@extends('layouts.guest')
@section('title', 'Create account')

@section('content')
@php $type = old('account_type', request('as') === 'partner' ? 'partner' : 'client'); @endphp
<h2 class="mb-1">Create your account</h2>
<p class="text-muted mb-4">Already registered? <a href="{{ route('login') }}">Sign in</a></p>

<form method="POST" action="{{ route('register') }}">
    @csrf
    <div class="row g-2 mb-3">
        @foreach (['client' => ['house-heart', 'I want to buy or rent', 'Free client account'], 'partner' => ['diagram-3', 'Independent Partner', 'Run your own brokerage']] as $val => [$icon, $title, $sub])
            <div class="col-6">
                <input type="radio" class="btn-check" name="account_type" id="t_{{ $val }}" value="{{ $val }}" @checked($type === $val) onchange="document.getElementById('partnerFields').classList.toggle('d-none', this.value !== 'partner')">
                <label class="btn btn-outline-primary w-100 text-start p-3 h-100" for="t_{{ $val }}">
                    <i class="bi bi-{{ $icon }} fs-4 d-block mb-1"></i><span class="fw-semibold d-block">{{ $title }}</span><span class="small opacity-75">{{ $sub }}</span>
                </label>
            </div>
        @endforeach
    </div>

    <div class="mb-3"><label class="form-label">Full name</label><input name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="row g-2 mb-3">
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="+250 7..." required>@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div>

    <div id="partnerFields" class="{{ $type === 'partner' ? '' : 'd-none' }}">
        <div class="mb-3"><label class="form-label">Business / brokerage name</label><input name="company_name" value="{{ old('company_name') }}" class="form-control @error('company_name') is-invalid @enderror">@error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3">
            <label class="form-label">Subscription plan</label>
            <select name="plan_id" class="form-select @error('plan_id') is-invalid @enderror">
                @foreach ($plans as $plan)<option value="{{ $plan->id }}" @selected(old('plan_id', request('plan')) == $plan->id)>{{ $plan->name }} — {{ money($plan->price) }} / {{ $plan->duration_days }} days</option>@endforeach
            </select>
            <div class="form-text">Your partner room is activated once Terra confirms your subscription payment.</div>
        </div>
    </div>

    <div class="row g-2 mb-4">
        <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label">Confirm password</label><input type="password" name="password_confirmation" class="form-control" required></div>
    </div>
    <button class="btn btn-primary btn-lg w-100">Create account</button>
    <p class="small text-muted text-center mt-3 mb-0">Are you an agent? Your account is created by Terra admin or your partner.</p>
</form>
@endsection
