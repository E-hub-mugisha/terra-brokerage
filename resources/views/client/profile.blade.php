@extends('layouts.portal')
@section('title', 'My buyer profile')
@section('subtitle', 'Helps your agent find properties that match what you need')

@section('content')
<form method="POST" action="{{ route('client.profile.update') }}">
    @csrf @method('PUT')
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-person-vcard me-1"></i> Personal details</div>
                <div class="card-body row g-3">
                    <div class="col-12"><label class="form-label">Full name</label><input class="form-control" value="{{ auth()->user()->name }}" disabled><div class="form-text">Change name/email in <a href="{{ route('profile.edit') }}">account settings</a>.</div></div>
                    <div class="col-md-6"><label class="form-label">Phone *</label><input name="phone" class="form-control" value="{{ old('phone', auth()->user()->phone) }}" required></div>
                    <div class="col-md-6"><label class="form-label">National ID / Passport</label><input name="national_id" class="form-control" value="{{ old('national_id', $profile->national_id) }}"></div>
                    <div class="col-md-6"><label class="form-label">Occupation</label><input name="occupation" class="form-control" value="{{ old('occupation', $profile->occupation) }}"></div>
                    <div class="col-md-6"><label class="form-label">Preferred contact</label>
                        <select name="preferred_contact" class="form-select">@foreach (['phone' => 'Phone call', 'whatsapp' => 'WhatsApp', 'email' => 'Email'] as $v => $l)<option value="{{ $v }}" @selected($profile->preferred_contact === $v)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label">Current address</label><input name="address" class="form-control" value="{{ old('address', $profile->address) }}"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-house-heart me-1"></i> What I'm looking for</div>
                <div class="card-body row g-3">
                    <div class="col-md-6"><label class="form-label">I want to</label>
                        <select name="purpose" class="form-select">@foreach (['buy' => 'Buy a home', 'rent' => 'Rent', 'invest' => 'Invest'] as $v => $l)<option value="{{ $v }}" @selected($profile->purpose === $v)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Property type</label>
                        <select name="preferred_type" class="form-select"><option value="">Any</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected($profile->preferred_type === $t)>{{ label($t) }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label">Preferred district</label>
                        <select name="preferred_location" class="form-select"><option value="">Any</option>@foreach (\App\Models\Property::DISTRICTS as $d)<option @selected($profile->preferred_location === $d)>{{ $d }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Budget from (RWF)</label><input type="number" name="budget_min" class="form-control" value="{{ old('budget_min', $profile->budget_min ? (int) $profile->budget_min : '') }}"></div>
                    <div class="col-md-6"><label class="form-label">Budget up to (RWF)</label><input type="number" name="budget_max" class="form-control" value="{{ old('budget_max', $profile->budget_max ? (int) $profile->budget_max : '') }}"></div>
                    <div class="col-12"><label class="form-label">Financing</label>
                        <div class="d-flex gap-3">@foreach (['cash' => 'Cash', 'mortgage' => 'Mortgage', 'undecided' => 'Not sure yet'] as $v => $l)<div class="form-check"><input class="form-check-input" type="radio" name="financing" value="{{ $v }}" id="f{{ $v }}" @checked($profile->financing === $v)><label class="form-check-label" for="f{{ $v }}">{{ $l }}</label></div>@endforeach</div></div>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-4"><button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> Save profile</button></div>
</form>
@endsection
