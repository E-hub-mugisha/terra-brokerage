@extends('layouts.site')
@section('title', 'Free property valuation')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">Valuation</li></ol></nav>
        <div class="eyebrow">For owners & landlords</div>
        <h1 class="mb-1">What's your property worth?</h1>
        <p class="mb-0">Get a free, market-backed valuation from a licensed Terra specialist — whether you're selling or renting out.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-body p-4 p-lg-5">
                        <h2 class="h4 mb-1">Tell us about your property</h2>
                        <p class="text-muted small mb-4">Takes about a minute. We'll call you within one business day.</p>
                        @if ($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif
                        <form method="POST" action="{{ route('valuation.store') }}">@csrf
                            <div class="mb-3">
                                <label class="form-label">I want to</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="purpose" id="vp-sell" value="sell" @checked(old('purpose', 'sell') === 'sell')><label class="btn btn-outline-primary" for="vp-sell"><i class="bi bi-house-check"></i> Sell</label>
                                    <input type="radio" class="btn-check" name="purpose" id="vp-rent" value="rent_out" @checked(old('purpose') === 'rent_out')><label class="btn btn-outline-primary" for="vp-rent"><i class="bi bi-key"></i> Rent it out</label>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label">Property type</label>
                                    <select name="type" class="form-select" required>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(old('type') === $t)>{{ label($t) }}</option>@endforeach</select></div>
                                <div class="col-md-6"><label class="form-label">District</label>
                                    <select name="district" class="form-select" required>@foreach (\App\Models\Property::DISTRICTS as $d)<option @selected(old('district') === $d)>{{ $d }}</option>@endforeach</select></div>
                                <div class="col-md-6"><label class="form-label">Sector / neighbourhood <span class="text-muted fw-normal">(optional)</span></label><input name="sector" value="{{ old('sector') }}" class="form-control" placeholder="e.g. Kimihurura"></div>
                                <div class="col-6 col-md-3"><label class="form-label">Bedrooms</label><input type="number" min="0" name="bedrooms" value="{{ old('bedrooms') }}" class="form-control"></div>
                                <div class="col-6 col-md-3"><label class="form-label">Size (m²)</label><input type="number" min="0" name="size_sqm" value="{{ old('size_sqm') }}" class="form-control"></div>
                                <div class="col-12"><label class="form-label">Your expected price (RWF) <span class="text-muted fw-normal">(optional)</span></label><input type="number" min="0" name="expected_price" value="{{ old('expected_price') }}" class="form-control" placeholder="Leave blank if unsure"></div>
                                <div class="col-12"><hr class="my-1"></div>
                                <div class="col-md-6"><label class="form-label">Full name</label><input name="name" value="{{ old('name', auth()->user()?->name) }}" class="form-control" required></div>
                                <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" class="form-control" placeholder="+250 7xx xxx xxx" required></div>
                                <div class="col-12"><label class="form-label">Email <span class="text-muted fw-normal">(optional)</span></label><input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="form-control"></div>
                                <div class="col-12"><label class="form-label">Anything else? <span class="text-muted fw-normal">(optional)</span></label><textarea name="message" rows="3" class="form-control" placeholder="Condition, recent renovations, title status, best time to call…">{{ old('message') }}</textarea></div>
                            </div>
                            <button class="btn btn-accent btn-lg w-100 mt-4"><i class="bi bi-clipboard-data"></i> Request my free valuation</button>
                            <p class="small text-muted text-center mt-2 mb-0"><i class="bi bi-shield-lock"></i> Your details are only shared with your Terra specialist.</p>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="eyebrow">How it works</div>
                <h2 class="section-title h3 mb-4">From request to offer in three steps</h2>
                <ol class="howto mb-5">
                    <li><strong>We call you</strong><span>A specialist confirms the details and books a short visit.</span></li>
                    <li><strong>On-site assessment</strong><span>Location, condition, size and recent comparable sales across Terra's network.</span></li>
                    <li><strong>Your valuation report</strong><span>A clear price range with a recommended listing strategy — no obligation.</span></li>
                </ol>
                @if ($medians->isNotEmpty())
                    <div class="card">
                        <div class="card-header"><i class="bi bi-graph-up me-1"></i> Live market snapshot</div>
                        <ul class="list-group list-group-flush small">
                            @foreach ($medians as $type => $m)
                                <li class="list-group-item d-flex justify-content-between"><span>{{ label($type) }} <span class="text-muted">· {{ $m->n }} for sale</span></span><strong class="text-navy">avg {{ short_money($m->avg_price) }}</strong></li>
                            @endforeach
                        </ul>
                        <div class="card-footer small text-muted">Average asking prices of live Terra listings. Your valuation considers your specific property.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
