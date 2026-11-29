@extends('layouts.site')
@section('title', 'Property listings')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">@yield('title')</li></ol></nav>
        <h1 class="mb-1">Property listings</h1>
        <p class="mb-0 opacity-75">{{ $properties->total() }} verified properties match your search</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <aside class="col-lg-3">
                <button class="btn btn-outline-primary w-100 d-lg-none mb-1" type="button" data-bs-toggle="collapse" data-bs-target="#filters" aria-expanded="false" aria-controls="filters"><i class="bi bi-sliders"></i> Filters @if (count(array_filter(collect($filters)->except('sort')->all())))<span class="badge bg-gold">{{ count(array_filter(collect($filters)->except('sort')->all())) }}</span>@endif</button>
                <form id="filters" class="card filter-card p-3 position-sticky collapse d-lg-block" style="top:90px">
                    <h6 class="fw-bold mb-3"><i class="bi bi-sliders me-1"></i> Search filters</h6>
                    <div class="mb-3"><label class="form-label small">Keyword</label><input name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Title, area, reference"></div>
                    <div class="mb-3">
                        <label class="form-label small">Purpose</label>
                        <div class="btn-group w-100" role="group">
                            @foreach (['' => 'Any', 'sale' => 'Buy', 'rent' => 'Rent'] as $v => $l)
                                <input type="radio" class="btn-check" name="purpose" id="p{{ $v }}" value="{{ $v }}" @checked(($filters['purpose'] ?? '') === $v)>
                                <label class="btn btn-outline-primary btn-sm" for="p{{ $v }}">{{ $l }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label small">Property type</label>
                        <select name="type" class="form-select"><option value="">All types</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ label($t) }}</option>@endforeach</select></div>
                    <div class="mb-3"><label class="form-label small">District</label>
                        <select name="district" class="form-select"><option value="">All districts</option>@foreach (\App\Models\Property::DISTRICTS as $d)<option @selected(($filters['district'] ?? '') === $d)>{{ $d }}</option>@endforeach</select></div>
                    <div class="mb-3"><label class="form-label small">Price range (RWF)</label>
                        <div class="d-flex gap-2"><input name="min_price" type="number" value="{{ $filters['min_price'] ?? '' }}" class="form-control" placeholder="Min"><input name="max_price" type="number" value="{{ $filters['max_price'] ?? '' }}" class="form-control" placeholder="Max"></div></div>
                    <div class="mb-3"><label class="form-label small">Bedrooms (min)</label>
                        <select name="bedrooms" class="form-select"><option value="">Any</option>@foreach ([1, 2, 3, 4, 5] as $b)<option value="{{ $b }}" @selected(($filters['bedrooms'] ?? '') == $b)>{{ $b }}+</option>@endforeach</select></div>
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    @if ($view === 'map')<input type="hidden" name="view" value="map">@endif
                    <button class="btn btn-primary w-100">Apply filters</button>
                    <a href="{{ route('properties.index') }}" class="btn btn-link btn-sm w-100 mt-1">Reset</a>
                </form>
            </aside>
            <div class="col-lg-9">
                @php $qs = array_filter($filters + ['sort' => $sort !== 'latest' ? $sort : null]); @endphp
                <div class="listing-toolbar">
                    <div class="small text-muted me-auto">
                        @if ($view === 'map')
                            <strong class="text-navy">{{ $markers->count() }}</strong> on the map
                        @else
                            Showing {{ $properties->firstItem() ?? 0 }}–{{ $properties->lastItem() ?? 0 }} of <strong class="text-navy">{{ $properties->total() }}</strong>
                        @endif
                    </div>
                    @auth
                        @if (auth()->user()->isClient())
                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#saveSearch"><i class="bi bi-bookmark-plus"></i> Save search</button>
                        @endif
                    @else
                        <a href="{{ route('register') }}" class="btn btn-light btn-sm" title="Create a free account to save searches"><i class="bi bi-bookmark-plus"></i> Save search</a>
                    @endauth
                    <div class="btn-group btn-group-sm" role="group" aria-label="View">
                        <a href="{{ route('properties.index', $qs) }}" class="btn btn-outline-primary {{ $view === 'grid' ? 'active' : '' }}"><i class="bi bi-grid-3x2-gap"></i> Grid</a>
                        <a href="{{ route('properties.index', $qs + ['view' => 'map']) }}" class="btn btn-outline-primary {{ $view === 'map' ? 'active' : '' }}"><i class="bi bi-map"></i> Map</a>
                    </div>
                    @if ($view === 'grid')
                        <form class="d-flex align-items-center gap-2">
                            @foreach ($filters as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                            <label class="small text-muted text-nowrap visually-hidden" for="sortSel">Sort by</label>
                            <select id="sortSel" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach (['latest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'popular' => 'Most viewed'] as $v => $l)<option value="{{ $v }}" @selected($sort === $v)>{{ $l }}</option>@endforeach
                            </select>
                        </form>
                    @endif
                </div>

                @if ($view === 'map')
                    <div class="card overflow-hidden">
                        <div id="listingMap" class="listing-map" data-markers='@json($markers)'></div>
                    </div>
                    <p class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Pins with a dashed outline show the approximate area — exact addresses are shared by the agent.</p>
                @else
                    <div class="row g-4">
                        @forelse ($properties as $property)
                            <div class="col-md-6 col-xl-4"><x-property-card :property="$property" /></div>
                        @empty
                            <div class="col-12"><div class="card"><x-empty icon="search" title="No properties match your filters" text="Try widening your price range or choosing another district." /></div></div>
                        @endforelse
                    </div>
                    <div class="mt-4">{{ $properties->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</section>

@auth
    @if (auth()->user()->isClient())
        <div class="modal fade" id="saveSearch" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('client.searches.store') }}" class="modal-content">@csrf
                @foreach ($filters as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div class="modal-header"><h5 class="modal-title">Save this search</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label" for="ssName">Name <span class="text-muted fw-normal">(optional)</span></label>
                    <input id="ssName" name="name" class="form-control" maxlength="80" placeholder="e.g. 3-bed houses in Gasabo">
                    <div class="small text-muted mt-2"><i class="bi bi-bell"></i> New listings matching these filters will be highlighted on your dashboard.</div>
                </div>
                <div class="modal-footer"><button class="btn btn-accent"><i class="bi bi-bookmark-check"></i> Save search</button></div>
            </form></div>
        </div>
    @endif
@endauth

@if ($view === 'map')
    @include('partials.leaflet')
@endif
@endsection
