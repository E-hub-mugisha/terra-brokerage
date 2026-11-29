{{-- Terra "TR" roof mark + wordmark. variant: dark (navy text, for light backgrounds) | light (white text, for navy backgrounds) --}}
@props(['variant' => 'dark', 'size' => 36, 'wordmark' => true, 'tagline' => 'Brokerage'])
@php $ink = $variant === 'light' ? '#FFFFFF' : '#19265D'; @endphp
<span {{ $attributes->merge(['class' => 'terra-logo d-inline-flex align-items-center gap-2']) }}>
    <svg width="{{ $size }}" height="{{ round($size * 52 / 64) }}" viewBox="0 0 64 52" fill="none" aria-hidden="true" focusable="false">
        <path d="M1 23 L30 2 V11.5 L13.5 23 Z" fill="{{ $ink }}"/>
        <rect x="17" y="18" width="8" height="32" fill="{{ $ink }}"/>
        <rect x="17" y="12" width="13" height="7" fill="{{ $ink }}"/>
        <path d="M34 2 L63 23 H50.5 L34 11.5 Z" fill="#D05208"/>
        <rect x="34" y="14" width="7.5" height="36" fill="#D05208"/>
        <path d="M41 16 H45 A9 9 0 0 1 45 34 H41 V28 H45 A3 3 0 0 0 45 22 H41 Z" fill="#D05208"/>
        <path d="M43.5 31.5 H51 L59.5 50 H51.5 Z" fill="#D05208"/>
    </svg>
    @if ($wordmark)
        <span class="terra-logo-text" style="color: {{ $ink }}">
            <span class="terra-logo-name">TERRA</span>
            @if ($tagline)<span class="terra-logo-tag">{{ $tagline }}</span>@endif
        </span>
    @endif
</span>
