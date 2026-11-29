@extends('layouts.site')
@section('title', $agent->name)

@section('content')
<section class="page-header">
    <div class="container d-flex flex-wrap align-items-center gap-4">
        <img src="{{ $agent->avatar_url }}" class="rounded-circle border border-4 border-white" width="110" height="110" alt="">
        <div>
            <span class="badge bg-light text-dark mb-2">{{ $agent->isPartner() ? 'Independent Partner' : 'Terra Agent' }}</span>
            <h1 class="mb-1">{{ $agent->name }}</h1>
            <div class="opacity-75">{{ $agent->company_name ?? $agent->partner?->company_name }} {{ $agent->specialization ? '· '.$agent->specialization : '' }}</div>
        </div>
        <div class="ms-md-auto d-flex gap-4 text-center">
            <div><div class="fs-3 fw-bold">{{ $properties->total() }}</div><div class="small opacity-75">Listings</div></div>
            <div><div class="fs-3 fw-bold">{{ $deals }}</div><div class="small opacity-75">Deals closed</div></div>
            <div><div class="fs-3 fw-bold">{{ $rating['avg'] ? number_format($rating['avg'], 1) : '—' }}<i class="bi bi-star-fill fs-6 text-orange ms-1"></i></div><div class="small opacity-75">{{ $rating['count'] }} {{ \Illuminate\Support\Str::plural('review', $rating['count']) }}</div></div>
        </div>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card p-4">
                    <h6 class="fw-bold">Contact</h6>
                    <div class="small d-grid gap-2 mb-3">
                        <div><i class="bi bi-telephone me-2 text-terra"></i>{{ $agent->phone ?? '—' }}</div>
                        <div><i class="bi bi-envelope me-2 text-terra"></i>{{ $agent->email }}</div>
                        <div><i class="bi bi-geo-alt me-2 text-terra"></i>{{ $agent->location ?? 'Kigali' }}</div>
                        @if ($agent->license_no)<div><i class="bi bi-patch-check me-2 text-terra"></i>License {{ $agent->license_no }}</div>@endif
                    </div>
                    @if ($agent->bio)<h6 class="fw-bold">About</h6><p class="small text-muted mb-0">{{ $agent->bio }}</p>@endif
                    @if ($agent->phone)
                        <div class="d-flex gap-2 mt-3">
                            <a href="tel:{{ preg_replace('/\s+/', '', $agent->phone) }}" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-telephone"></i> Call</a>
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $agent->phone) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm flex-fill"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                        </div>
                    @endif
                </div>

                <div class="card p-4 mt-4">
                    <h6 class="fw-bold mb-3">Client reviews</h6>
                    @if ($rating['count'])
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="display-6 fw-bold text-navy" style="font-family:var(--font-display)">{{ number_format($rating['avg'], 1) }}</div>
                            <div>{!! stars($rating['avg']) !!}<div class="small text-muted">{{ $rating['count'] }} verified {{ \Illuminate\Support\Str::plural('review', $rating['count']) }}</div></div>
                        </div>
                        @for ($i = 5; $i >= 1; $i--)
                            @php $c = $breakdown[$i] ?? 0; @endphp
                            <div class="d-flex align-items-center gap-2 small mb-1">
                                <span class="text-muted" style="width:14px">{{ $i }}</span><i class="bi bi-star-fill text-orange" style="font-size:.7rem"></i>
                                <div class="progress flex-grow-1" style="height:6px"><div class="progress-bar bg-orange" style="width:{{ $rating['count'] ? $c / $rating['count'] * 100 : 0 }}%"></div></div>
                                <span class="text-muted" style="width:18px;text-align:right">{{ $c }}</span>
                            </div>
                        @endfor
                    @else
                        <p class="small text-muted mb-0">No reviews yet. Reviews come from clients who completed a deal with {{ strtok($agent->name, ' ') }}.</p>
                    @endif
                </div>
            </div>
            <div class="col-lg-8">
                <h4 class="mb-3">Active listings</h4>
                <div class="row g-3">
                    @forelse ($properties as $property)
                        <div class="col-md-6"><x-property-card :property="$property" /></div>
                    @empty
                        <div class="col-12"><x-empty icon="buildings" title="No active listings" /></div>
                    @endforelse
                </div>
                <div class="mt-3">{{ $properties->links() }}</div>

                @if ($reviews->isNotEmpty())
                    <h4 class="mt-5 mb-3">What clients say</h4>
                    <div class="row g-3">
                        @foreach ($reviews as $r)
                            <div class="col-md-6">
                                <div class="card review h-100 p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">{!! stars($r->rating) !!}<span class="small text-muted">{{ $r->created_at->format('M Y') }}</span></div>
                                    @if ($r->comment)<p class="small mb-3">“{{ $r->comment }}”</p>@endif
                                    <div class="d-flex align-items-center gap-2 mt-auto small">
                                        <img src="{{ $r->client->avatar_url }}" class="avatar-sm" style="width:28px;height:28px" alt="">
                                        <span class="fw-semibold text-navy">{{ \Illuminate\Support\Str::of($r->client->name)->explode(' ')->first() }} {{ mb_substr(\Illuminate\Support\Str::afterLast($r->client->name, ' '), 0, 1) }}.</span>
                                        <span class="text-muted ms-auto"><i class="bi bi-patch-check-fill text-success"></i> Verified deal</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
