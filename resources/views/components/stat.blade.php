@props(['label', 'value', 'icon' => 'bar-chart', 'color' => 'success', 'hint' => null, 'href' => null])
<div class="card h-100">
    <div class="stat-card">
        <div class="icon bg-{{ $color }}-subtle text-{{ $color }}"><i class="bi bi-{{ $icon }}"></i></div>
        <div class="min-w-0 flex-grow-1">
            <div class="label">{{ $label }}</div>
            <div class="value text-truncate">{{ $value }}</div>
            @if ($hint)<div class="hint">{{ $hint }}</div>@endif
        </div>
        @if ($href)<i class="bi bi-arrow-up-right go"></i><a href="{{ $href }}" class="stretched-link" aria-label="{{ $label }}"></a>@endif
    </div>
</div>
