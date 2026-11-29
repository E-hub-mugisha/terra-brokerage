<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>@yield('title', 'Welcome') · Terra Brokerage</title>
    @include('partials.head')
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <a href="{{ route('home') }}" aria-label="Terra Brokerage home"><x-logo variant="light" :size="40" /></a>
        <div style="max-width:460px">
            <div class="eyebrow">One platform · every side of the deal</div>
            <h2 class="display-6 mb-3">Real estate, brokered with confidence.</h2>
            <p class="mb-4" style="color:rgba(255,255,255,.7)">Clients find homes, agents close deals, independent partners grow their own brokerage, and Terra keeps everything connected.</p>
            <div class="d-grid gap-3">
                <div class="auth-feature"><span class="ico"><i class="bi bi-house-heart"></i></span><div><strong>Client Portal</strong><span>Save listings, book viewings, make offers and track your deal live.</span></div></div>
                <div class="auth-feature"><span class="ico"><i class="bi bi-briefcase"></i></span><div><strong>Agents Room</strong><span>Listings, leads, appointments, transactions and commissions in one place.</span></div></div>
                <div class="auth-feature"><span class="ico"><i class="bi bi-diagram-3"></i></span><div><strong>Partners Room</strong><span>Run your own brokerage with subcontractors under the Terra brand.</span></div></div>
            </div>
        </div>
        <div class="small d-flex justify-content-between" style="color:rgba(255,255,255,.45)">
            <span>&copy; {{ date('Y') }} Terra Brokerage</span>
            <span><i class="bi bi-shield-lock me-1"></i>Secure sign-in</span>
        </div>
    </div>
    <div class="auth-form">
        <a href="{{ route('home') }}" class="d-lg-none mb-4" aria-label="Terra Brokerage home"><x-logo :size="36" /></a>
        @yield('content')
        <div class="mt-5 small text-muted d-none d-lg-block"><a href="{{ route('home') }}" class="text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to website</a></div>
    </div>
</div>
</body>
</html>
