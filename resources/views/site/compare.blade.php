@extends('layouts.site')
@section('title', 'Compare properties')

@section('content')
<section class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item"><a href="{{ route('properties.index') }}">Properties</a></li><li class="breadcrumb-item active" aria-current="page">Compare</li></ol></nav>
        <h1 class="mb-1">Compare properties</h1>
        <p class="mb-0">Line up to {{ \App\Http\Controllers\Site\CompareController::MAX }} listings side by side — price, space, features and price per m².</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        @if ($properties->isEmpty())
            <div class="card">
                <x-empty icon="layout-three-columns" title="Nothing to compare yet" text="Tap the compare icon on any listing to add it here.">
                    <a href="{{ route('properties.index') }}" class="btn btn-primary btn-sm mt-3">Browse listings</a>
                </x-empty>
            </div>
        @else
            @php
                $rows = [
                    ['Price', fn ($p) => '<strong class="text-navy">'.e($p->price_label).'</strong>', 'price'],
                    ['Price per m²', fn ($p) => ($p->area_sqm ?: $p->plot_sqm) ? money($p->price / ($p->area_sqm ?: $p->plot_sqm)) : '—', 'ppsqm'],
                    ['Purpose', fn ($p) => 'For '.label($p->purpose), null],
                    ['Type', fn ($p) => label($p->type), null],
                    ['Location', fn ($p) => e($p->location_label), null],
                    ['Bedrooms', fn ($p) => $p->bedrooms ?? '—', 'bedrooms'],
                    ['Bathrooms', fn ($p) => $p->bathrooms ?? '—', 'bathrooms'],
                    ['Built area', fn ($p) => $p->area_sqm ? number_format($p->area_sqm).' m²' : '—', 'area_sqm'],
                    ['Plot size', fn ($p) => $p->plot_sqm ? number_format($p->plot_sqm).' m²' : '—', 'plot_sqm'],
                    ['Year built', fn ($p) => $p->year_built ?? '—', null],
                    ['Listed by', fn ($p) => e($p->contact_person?->name ?? '—'), null],
                ];
                // Highlight the best value per numeric row
                $best = [
                    'price' => $properties->min('price'),
                    'ppsqm' => $properties->map(fn ($p) => ($p->area_sqm ?: $p->plot_sqm) ? $p->price / ($p->area_sqm ?: $p->plot_sqm) : null)->filter()->min(),
                    'bedrooms' => $properties->max('bedrooms'), 'bathrooms' => $properties->max('bathrooms'),
                    'area_sqm' => $properties->max('area_sqm'), 'plot_sqm' => $properties->max('plot_sqm'),
                ];
                $value = fn ($p, $key) => match ($key) {
                    'price' => $p->price, 'ppsqm' => ($p->area_sqm ?: $p->plot_sqm) ? $p->price / ($p->area_sqm ?: $p->plot_sqm) : null,
                    default => $p->{$key},
                };
                $allFeatures = $properties->flatMap(fn ($p) => $p->features ?? [])->unique()->sort()->values();
            @endphp
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="small text-muted"><i class="bi bi-trophy text-orange"></i> Best value in each row is highlighted.</div>
                <form method="POST" action="{{ route('compare.clear') }}">@csrf @method('DELETE')<button class="btn btn-link btn-sm">Clear all</button></form>
            </div>
            <div class="card">
                <div class="table-responsive">
                    <table class="table compare-table mb-0">
                        <thead>
                            <tr>
                                <th class="ct-label"></th>
                                @foreach ($properties as $p)
                                    <th>
                                        <div class="ct-head">
                                            <form method="POST" action="{{ route('compare.toggle', $p) }}" class="ct-remove">@csrf<button class="btn btn-light btn-sm icon-btn" title="Remove"><i class="bi bi-x-lg"></i></button></form>
                                            <a href="{{ route('properties.show', $p) }}"><img src="{{ $p->cover_url }}" alt=""></a>
                                            <a href="{{ route('properties.show', $p) }}" class="ct-title">{{ $p->title }}</a>
                                            <span class="small text-muted fw-normal text-transform-none">{{ $p->reference }}</span>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as [$label, $fn, $key])
                                <tr>
                                    <th class="ct-label">{{ $label }}</th>
                                    @foreach ($properties as $p)
                                        @php $isBest = $key && $properties->count() > 1 && isset($best[$key]) && $best[$key] !== null && $value($p, $key) !== null && (float) $value($p, $key) === (float) $best[$key]; @endphp
                                        <td class="{{ $isBest ? 'ct-best' : '' }}">{!! $fn($p) !!}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            @if ($allFeatures->isNotEmpty())
                                <tr><th class="ct-label ct-section" colspan="{{ $properties->count() + 1 }}">Features & amenities</th></tr>
                                @foreach ($allFeatures as $f)
                                    <tr>
                                        <th class="ct-label fw-normal">{{ $f }}</th>
                                        @foreach ($properties as $p)
                                            <td>@if (in_array($f, $p->features ?? []))<i class="bi bi-check-circle-fill text-success"></i>@else<i class="bi bi-dash text-muted"></i>@endif</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endif
                            <tr>
                                <th class="ct-label"></th>
                                @foreach ($properties as $p)<td><a href="{{ route('properties.show', $p) }}" class="btn btn-primary btn-sm w-100">View details</a></td>@endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
