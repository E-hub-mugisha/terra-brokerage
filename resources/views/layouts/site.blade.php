<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>@yield('title', 'Find your next property') · {{ setting('site_name', 'Terra Brokerage') }}</title>
    @include('partials.head')
</head>
<body>
<div class="topstrip d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center py-2">
        <div class="d-flex gap-4">
            <a href="tel:{{ preg_replace('/\s+/', '', setting('company_phone', '+250 788 000 000')) }}"><i class="bi bi-telephone me-1"></i>{{ setting('company_phone', '+250 788 000 000') }}</a>
            <a href="mailto:{{ setting('company_email', 'info@terra.rw') }}"><i class="bi bi-envelope me-1"></i>{{ setting('company_email', 'info@terra.rw') }}</a>
        </div>
        <div class="d-flex gap-4">
            <span><i class="bi bi-patch-check me-1"></i>Verified listings across Rwanda</span>
            <a href="{{ route('partners-program') }}">Partner program</a>
        </div>
    </div>
</div>

<nav class="navbar navbar-expand-lg site-nav sticky-top py-2" data-scroll-shadow>
    <div class="container">
        <a class="navbar-brand me-4" href="{{ route('home') }}" aria-label="Terra Brokerage home"><x-logo :size="38" /></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-controls="siteNav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list fs-4 text-navy"></i></button>
        <div class="collapse navbar-collapse" id="siteNav">
            <ul class="navbar-nav me-auto gap-lg-1">
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('properties.*') && request('purpose') === 'sale') active @endif" href="{{ route('properties.index', ['purpose' => 'sale']) }}">Buy</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('properties.*') && request('purpose') === 'rent') active @endif" href="{{ route('properties.index', ['purpose' => 'rent']) }}">Rent</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('properties.*') && ! request('purpose')) active @endif" href="{{ route('properties.index') }}">All listings</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('valuation.*')) active @endif" href="{{ route('valuation.create') }}">Sell</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('services')) active @endif" href="{{ route('services') }}">Services</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('agents.*')) active @endif" href="{{ route('agents.index') }}">Agents</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('partners-program')) active @endif" href="{{ route('partners-program') }}">Partners</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('contact')) active @endif" href="{{ route('contact') }}">Contact</a></li>
            </ul>
            <div class="d-flex gap-2 mt-3 mt-lg-0">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary"><i class="bi bi-grid-1x2"></i> My dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-link">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-accent">Get started <i class="bi bi-arrow-right"></i></a>
                @endauth
            </div>
        </div>
    </div>
</nav>

@include('partials.flash', ['floating' => true])

<main>@yield('content')</main>

@php $compareCount = count(\App\Http\Controllers\Site\CompareController::ids()); @endphp
@if ($compareCount && ! request()->routeIs('compare.index'))
    <div class="compare-tray" role="region" aria-label="Comparison">
        <i class="bi bi-layout-three-columns"></i>
        <span><strong>{{ $compareCount }}</strong> of {{ \App\Http\Controllers\Site\CompareController::MAX }} selected to compare</span>
        <a href="{{ route('compare.index') }}" class="btn btn-accent btn-sm">Compare now</a>
        <form method="POST" action="{{ route('compare.clear') }}">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-white-50" aria-label="Clear comparison"><i class="bi bi-x-lg"></i></button></form>
    </div>
@endif

<footer class="site-footer pt-5 mt-5">
    <div class="container pt-4">
        <div class="row g-5">
            <div class="col-lg-4">
                <x-logo variant="light" :size="40" class="mb-3" />
                <p class="mt-3 mb-4" style="max-width:340px">{{ setting('site_tagline', 'Trusted real-estate brokerage connecting buyers, sellers, agents and independent partners across Rwanda.') }}</p>
                <div class="social d-flex gap-2">
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                    <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Explore</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="{{ route('properties.index', ['purpose' => 'sale']) }}">Buy property</a></li>
                    <li><a href="{{ route('properties.index', ['purpose' => 'rent']) }}">Rent property</a></li>
                    <li><a href="{{ route('properties.index', ['type' => 'land']) }}">Land & plots</a></li>
                    <li><a href="{{ route('valuation.create') }}">Free valuation</a></li>
                    <li><a href="{{ route('compare.index') }}">Compare listings</a></li>
                    <li><a href="{{ route('agents.index') }}">Find an agent</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Company</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="{{ route('services') }}">Our services</a></li>
                    <li><a href="{{ route('partners-program') }}">Partner program</a></li>
                    <li><a href="{{ route('contact') }}">Contact us</a></li>
                    <li><a href="{{ route('login') }}">Sign in</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6>Get in touch</h6>
                <ul class="list-unstyled d-grid gap-3">
                    <li class="d-flex gap-2"><i class="bi bi-geo-alt text-orange"></i>{{ setting('company_address', 'KG 7 Ave, Kigali, Rwanda') }}</li>
                    <li class="d-flex gap-2"><i class="bi bi-telephone text-orange"></i>{{ setting('company_phone', '+250 788 000 000') }}</li>
                    <li class="d-flex gap-2"><i class="bi bi-envelope text-orange"></i>{{ setting('company_email', 'info@terra.rw') }}</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom small d-flex flex-wrap justify-content-between gap-2 py-4 mt-5">
            <span>&copy; {{ date('Y') }} Terra Brokerage. All rights reserved.</span>
            <span>Built for buyers, sellers, agents & partners.</span>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
