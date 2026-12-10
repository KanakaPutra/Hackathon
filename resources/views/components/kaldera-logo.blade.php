@props([
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'h-3.5',
        'lg' => 'h-5 sm:h-6',
        default => 'h-4 sm:h-5',
    };
@endphp

<img
    src="/images/branding/kalderai-logo.png"
    alt="KALDERAI"
    {{ $attributes->merge(['class' => "kalderai-wordmark w-auto object-contain select-none {$sizeClass}"]) }}
/>
