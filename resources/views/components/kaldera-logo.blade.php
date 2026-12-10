@props([
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'text-xs',
        'lg' => 'text-lg sm:text-xl',
        default => 'text-base sm:text-lg',
    };
@endphp

<span
    role="img"
    aria-label="HaloKALDERA."
    {{ $attributes->merge(['class' => "kaldera-logo inline-flex items-baseline font-extrabold leading-none tracking-tight whitespace-nowrap {$sizeClass}"]) }}
>
    <span class="kaldera-logo-halo" aria-hidden="true">Halo</span><span class="kaldera-logo-k" aria-hidden="true">K</span><span class="kaldera-logo-rest" aria-hidden="true">ALDERA.</span>
</span>
