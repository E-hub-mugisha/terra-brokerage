@extends('layouts.site')
@section('title', $property->title)

@section('content')
@php
    $images = $property->images->isNotEmpty() ? $property->images->map->url : collect([$property->cover_url]);
    $contact = $property->contact_person;
    $user = auth()->user();
@endphp
<section class="py-4 bg-surface border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item"><a href="{{ route('properties.index') }}">Properties</a></li><li class="breadcrumb-item active" aria-current="page">{{ $property->reference }}</li></ol></nav>
        @if ($property->status !== 'approved')
            <div class="alert alert-warning"><i class="bi bi-eye-slash me-1"></i> Preview — this listing is <strong>{{ label($property->status) }}</strong> and not publicly visible.</div>
        @endif
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <span class="badge {{ $property->purpose === 'rent' ? 'badge-rent border' : 'badge-sale' }} mb-2">For {{ label($property->purpose) }}</span>
                <span class="badge bg-light text-dark border mb-2">{{ label($property->type) }}</span>
                <h1 class="h2 mb-1">{{ $property->title }}</h1>
                <div class="text-muted"><i class="bi bi-geo-alt"></i> {{ collect([$property->address, $property->location_label])->filter()->implode(', ') }}</div>
            </div>
            <div class="text-lg-end">
                <div class="fs-2 fw-bold text-terra" style="font-family:var(--font-display)">{{ $property->price_label }}</div>
                <div class="small text-muted">Ref: {{ $property->reference }} · {{ number_format($property->views) }} views</div>
                <div class="d-flex flex-wrap gap-2 justify-content-lg-end mt-2">
                    @if ($property->status === 'approved')
                        <form method="POST" action="{{ route('compare.toggle', $property) }}">@csrf
                            <button class="btn btn-light btn-sm {{ $inCompare ? 'active' : '' }}"><i class="bi bi-layout-three-columns"></i> {{ $inCompare ? 'In comparison' : 'Compare' }}</button>
                        </form>
                    @endif
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-share"></i> Share</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($property->title.' — '.$property->price_label.' '.url()->current()) }}"><i class="bi bi-whatsapp me-2"></i>WhatsApp</a></li>
                            <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"><i class="bi bi-facebook me-2"></i>Facebook</a></li>
                            <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($property->title) }}"><i class="bi bi-twitter-x me-2"></i>X</a></li>
                            <li><a class="dropdown-item" href="mailto:?subject={{ rawurlencode($property->title) }}&body={{ rawurlencode(url()->current()) }}"><i class="bi bi-envelope me-2"></i>Email</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button type="button" class="dropdown-item" data-copy="{{ url()->current() }}"><i class="bi bi-link-45deg me-2"></i>Copy link</button></li>
                        </ul>
                    </div>
                    <button type="button" class="btn btn-light btn-sm" onclick="window.print()" aria-label="Print"><i class="bi bi-printer"></i></button>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <img id="mainImg" src="{{ $images->first() }}" class="gallery-main mb-2" alt="">
                @if ($images->count() > 1)
                    <div class="row g-2 mb-4">
                        @foreach ($images as $img)<div class="col-3 col-md-2"><img src="{{ $img }}" class="gallery-thumb @if($loop->first) active @endif" data-gallery-thumb="#mainImg" alt=""></div>@endforeach
                    </div>
                @endif

                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row text-center g-3">
                            @foreach ([['door-closed', $property->bedrooms, 'Bedrooms'], ['droplet', $property->bathrooms, 'Bathrooms'], ['arrows-fullscreen', $property->area_sqm ? number_format($property->area_sqm).' m²' : null, 'Built area'], ['bounding-box', $property->plot_sqm ? number_format($property->plot_sqm).' m²' : null, 'Plot size'], ['calendar3', $property->year_built, 'Year built']] as [$icon, $val, $lbl])
                                @if ($val)<div class="col spec-tile"><i class="bi bi-{{ $icon }}"></i><div class="v">{{ $val }}</div><div class="l">{{ $lbl }}</div></div>@endif
                            @endforeach
                        </div>
                    </div>
                </div>

                <h4 class="mb-3">About this property</h4>
                <div class="text-muted mb-4" style="white-space:pre-line">{{ $property->description }}</div>

                @if (! empty($property->features))
                    <h5 class="mb-3">Features & amenities</h5>
                    <div class="row g-2 mb-4">
                        @foreach ($property->features as $f)<div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-orange me-1"></i> {{ $f }}</div>@endforeach
                    </div>
                @endif

                @if ($property->video_embed_url)
                    <h5 class="mb-3"><i class="bi bi-play-btn text-orange me-1"></i> Video tour</h5>
                    <div class="ratio ratio-16x9 rounded-4 overflow-hidden mb-4 bg-navy">
                        <iframe src="{{ $property->video_embed_url }}" title="Video tour of {{ $property->title }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </div>
                @endif

                @if ($marker)
                    <h5 class="mb-3"><i class="bi bi-geo-alt text-orange me-1"></i> Location</h5>
                    <div class="card overflow-hidden mb-2"><div id="propertyMap" class="property-map" data-marker='@json($marker)'></div></div>
                    <p class="small text-muted mb-4">
                        @if ($marker['exact'])<i class="bi bi-pin-map"></i> {{ collect([$property->address, $property->location_label])->filter()->implode(', ') }}
                        @else<i class="bi bi-info-circle"></i> Approximate area in {{ $property->district }}. The agent will share the exact address when you book a viewing.@endif
                    </p>
                @endif

                @if ($property->purpose === 'sale')
                    <div class="card mb-4 mortgage" data-mortgage data-price="{{ (int) $property->price }}">
                        <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-calculator me-1"></i> Mortgage calculator</span><span class="small text-muted fw-normal">Estimate only</span></div>
                        <div class="card-body">
                            <div class="row g-4 align-items-center">
                                <div class="col-md-7">
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between"><label class="form-label" for="mDown">Down payment</label><span class="small fw-semibold text-navy"><span data-out="downPct">20</span>% · <span data-out="downAmt"></span></span></div>
                                        <input type="range" class="form-range" id="mDown" data-in="down" min="0" max="80" step="5" value="20">
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6"><label class="form-label" for="mRate">Interest rate (%)</label><input type="number" class="form-control form-control-sm" id="mRate" data-in="rate" value="{{ $mortgageRate }}" min="0" max="40" step="0.25"></div>
                                        <div class="col-6"><label class="form-label" for="mYears">Term (years)</label>
                                            <select class="form-select form-select-sm" id="mYears" data-in="years">@foreach ([5, 10, 15, 20, 25] as $y)<option value="{{ $y }}" @selected($y === 20)>{{ $y }} years</option>@endforeach</select></div>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="mortgage-result">
                                        <div class="small text-muted">Estimated monthly payment</div>
                                        <div class="mr-amount" data-out="monthly">—</div>
                                        <div class="d-flex justify-content-between small mt-2"><span class="text-muted">Loan amount</span><span class="fw-semibold" data-out="loan"></span></div>
                                        <div class="d-flex justify-content-between small"><span class="text-muted">Total interest</span><span class="fw-semibold" data-out="interest"></span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="small text-muted mt-3"><i class="bi bi-info-circle"></i> Indicative figures. Actual terms depend on your bank. Ask your agent about partner lenders.</div>
                        </div>
                    </div>
                @endif

                @if ($similar->isNotEmpty())
                    <h4 class="mt-5 mb-3">Similar properties</h4>
                    <div class="row g-3">@foreach ($similar as $s)<div class="col-md-4"><x-property-card :property="$s" /></div>@endforeach</div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="position-sticky" style="top:90px">
                    @if ($contact)
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ $contact->avatar_url }}" class="rounded-circle" width="60" height="60" alt="">
                                    <div class="min-w-0">
                                        <div class="small text-muted">{{ $contact->isPartner() ? 'Terra Partner' : 'Listing agent' }}</div>
                                        <div class="fw-bold text-navy">{{ $contact->name }}</div>
                                        @if ($rating && $rating['count'])
                                            <div class="small">{!! stars($rating['avg']) !!} <span class="fw-semibold">{{ number_format($rating['avg'], 1) }}</span> <span class="text-muted">({{ $rating['count'] }})</span></div>
                                        @else
                                            <div class="small"><i class="bi bi-telephone"></i> {{ $contact->phone }}</div>
                                        @endif
                                    </div>
                                    <a href="{{ route('agents.show', $contact) }}" class="ms-auto btn btn-sm btn-light" aria-label="Agent profile"><i class="bi bi-arrow-right"></i></a>
                                </div>
                                <div class="d-flex gap-2 mt-3">
                                    @if ($contact->phone)
                                        <a href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" class="btn btn-light btn-sm flex-fill"><i class="bi bi-telephone"></i> Call</a>
                                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $contact->phone) }}?text={{ urlencode('Hello, I\'m interested in '.$property->title.' ('.$property->reference.') — '.url()->current()) }}" target="_blank" rel="noopener" class="btn btn-light btn-sm flex-fill"><i class="bi bi-whatsapp text-success"></i> WhatsApp</a>
                                    @endif
                                    @if ($user?->isClient() && $property->status === 'approved')
                                        <form method="POST" action="{{ route('messages.start') }}" class="flex-fill d-grid">@csrf<input type="hidden" name="property_id" value="{{ $property->id }}"><button class="btn btn-primary btn-sm"><i class="bi bi-chat-left-text"></i> Message</button></form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($user?->isClient() && $property->status === 'approved')
                        <div class="card mb-3">
                            <div class="card-body d-grid gap-2">
                                <form method="POST" action="{{ route('client.saved.toggle', $property) }}" class="d-grid">@csrf
                                    <button class="btn {{ $saved ? 'btn-danger' : 'btn-outline-danger' }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }} me-1"></i> {{ $saved ? 'Saved' : 'Save property' }}</button>
                                </form>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#viewingModal"><i class="bi bi-calendar-plus me-1"></i> Book a viewing</button>
                                <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#offerModal"><i class="bi bi-cash-coin me-1"></i> Make an offer</button>
                            </div>
                        </div>
                    @elseif (! $user)
                        <div class="alert alert-light border small"><i class="bi bi-info-circle me-1"></i> <a href="{{ route('register') }}">Create a free client account</a> to save this property, book a viewing or make an offer.</div>
                    @endif

                    <div class="card">
                        <div class="card-header"><i class="bi bi-chat-dots me-1"></i> Ask about this property</div>
                        <div class="card-body">
                            @if ($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif
                            <form method="POST" action="{{ route('properties.inquire', $property) }}">@csrf
                                <input name="name" class="form-control mb-2" placeholder="Full name" value="{{ old('name', $user?->name) }}" required>
                                <input name="email" type="email" class="form-control mb-2" placeholder="Email" value="{{ old('email', $user?->email) }}" required>
                                <input name="phone" class="form-control mb-2" placeholder="Phone" value="{{ old('phone', $user?->phone) }}" required>
                                <textarea name="message" rows="3" class="form-control mb-2" required>{{ old('message', 'Hello, I am interested in '.$property->title.' ('.$property->reference.'). Please contact me.') }}</textarea>
                                <button class="btn btn-primary w-100">Send inquiry</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if ($user?->isClient())
<div class="modal fade" id="viewingModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route('client.appointments.store', $property) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Book a viewing</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label">Preferred date & time</label>
            <input type="datetime-local" name="scheduled_at" class="form-control mb-3" min="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" required>
            <label class="form-label">Notes for the agent (optional)</label>
            <textarea name="client_notes" rows="3" class="form-control" placeholder="e.g. I'd like to see the garden and parking."></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Request viewing</button></div>
    </form></div>
</div>
<div class="modal fade" id="offerModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route('client.offers.store', $property) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Make an offer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="small text-muted">Asking price: <strong>{{ $property->price_label }}</strong></p>
            <label class="form-label">Your offer (RWF)</label>
            <input type="number" name="amount" class="form-control mb-3" value="{{ (int) $property->price }}" min="1" required>
            <label class="form-label">Payment method</label>
            <select name="payment_method" class="form-select mb-3"><option value="cash">Cash</option><option value="mortgage">Mortgage / bank loan</option><option value="installments">Installments</option></select>
            <label class="form-label">Message (optional)</label>
            <textarea name="message" rows="3" class="form-control"></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-gold">Submit offer</button></div>
    </form></div>
</div>
@endif
@include('partials.leaflet')
@endsection
