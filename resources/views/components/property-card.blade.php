@props(['property'])
<article class="card property-card">
    <a href="{{ route('properties.show', $property) }}" class="cover d-block" aria-label="{{ $property->title }}">
        <img src="{{ $property->cover_url }}" alt="{{ $property->title }}" loading="lazy">
        <span class="tag d-flex gap-1">
            <span class="badge {{ $property->purpose === 'rent' ? 'badge-rent' : 'badge-sale' }}">For {{ $property->purpose === 'rent' ? 'Rent' : 'Sale' }}</span>
            @if ($property->is_featured)<span class="badge badge-featured"><i class="bi bi-star-fill"></i> Featured</span>@endif
        </span>
        <span class="cover-ref">{{ $property->reference }}</span>
    </a>
    <div class="save-btn d-flex gap-1">
        @if ($property->status === 'approved')
            @php $inCompare = in_array($property->id, \App\Http\Controllers\Site\CompareController::ids(), true); @endphp
            <form method="POST" action="{{ route('compare.toggle', $property) }}">@csrf
                <button class="btn btn-light shadow-sm {{ $inCompare ? 'is-on' : '' }}" title="{{ $inCompare ? 'Remove from comparison' : 'Add to comparison' }}" aria-label="{{ $inCompare ? 'Remove from comparison' : 'Add to comparison' }}"><i class="bi bi-layout-three-columns"></i></button>
            </form>
        @endif
        @auth
            @if (auth()->user()->isClient())
                <form method="POST" action="{{ route('client.saved.toggle', $property) }}">@csrf
                    @php $isSaved = auth()->user()->savedProperties->contains($property->id); @endphp
                    <button class="btn btn-light shadow-sm" title="{{ $isSaved ? 'Remove from saved' : 'Save' }}" aria-label="{{ $isSaved ? 'Remove from saved' : 'Save property' }}"><i class="bi {{ $isSaved ? 'bi-heart-fill text-danger' : 'bi-heart' }}"></i></button>
                </form>
            @endif
        @endauth
    </div>
    <div class="card-body">
        <div class="price mb-1">{{ $property->price_label }}</div>
        <h3 class="title h6 fw-semibold mb-1 text-truncate" style="font-family:var(--font-ui)"><a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a></h3>
        <div class="small text-muted mb-3 text-truncate"><i class="bi bi-geo-alt"></i> {{ $property->location_label }}</div>
        <div class="property-meta">
            <span><i class="bi bi-house-door"></i>{{ label($property->type) }}</span>
            @if ($property->bedrooms)<span><i class="bi bi-door-closed"></i>{{ $property->bedrooms }} bd</span>@endif
            @if ($property->bathrooms)<span><i class="bi bi-droplet"></i>{{ $property->bathrooms }} ba</span>@endif
            @if ($property->area_sqm ?: $property->plot_sqm)<span><i class="bi bi-arrows-fullscreen"></i>{{ number_format($property->area_sqm ?: $property->plot_sqm) }} m²</span>@endif
        </div>
    </div>
</article>
