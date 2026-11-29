@extends('layouts.site')
@section('title', 'Contact us')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">@yield('title')</li></ol></nav><h1 class="mb-1">Contact Terra</h1><p class="mb-0 opacity-75">Questions, services or partnerships — we respond within 24 hours.</p></div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                @foreach ([['geo-alt', 'Visit us', setting('company_address', 'KG 7 Ave, Kigali, Rwanda')], ['telephone', 'Call us', setting('company_phone', '+250 788 000 000')], ['envelope', 'Email', setting('company_email', 'info@terra.rw')], ['clock', 'Office hours', 'Mon – Sat, 8:00 – 18:00']] as [$icon, $t, $v])
                    <div class="d-flex gap-3 mb-4"><div class="service-icon flex-shrink-0"><i class="bi bi-{{ $icon }}"></i></div><div><div class="fw-bold">{{ $t }}</div><div class="text-muted">{{ $v }}</div></div></div>
                @endforeach
            </div>
            <div class="col-lg-8">
                <div class="card p-4">
                    @if ($errors->any())<div class="alert alert-danger small mb-3">{{ $errors->first() }}</div>@endif
                    <form method="POST" action="{{ route('contact.send') }}" class="row g-3">@csrf
                        <div class="col-md-6"><label class="form-label">Full name</label><input name="name" class="form-control" value="{{ old('name', auth()->user()?->name) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="{{ old('email', auth()->user()?->email) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', auth()->user()?->phone) }}"></div>
                        <div class="col-md-6"><label class="form-label">I'm contacting about</label>
                            <select name="type" class="form-select"><option value="general">General question</option><option value="service" @selected(request('type') === 'service' || old('type') === 'service')>A brokerage service (sell, buy, rent, valuation)</option></select></div>
                        <div class="col-12"><label class="form-label">Subject</label><input name="subject" class="form-control" value="{{ old('subject') }}" required></div>
                        <div class="col-12"><label class="form-label">Message</label><textarea name="message" rows="5" class="form-control" required>{{ old('message') }}</textarea></div>
                        <div class="col-12"><button class="btn btn-primary btn-lg"><i class="bi bi-send me-1"></i> Send message</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
