@props([
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'h-[18px]',
        'lg' => 'h-6 sm:h-7',
        default => 'h-5',
    };
@endphp

<img
    src="/images/branding/kalderai-logo.png"
    alt="KALDERAI"
    {{ $attributes->merge(['class' => "kalderai-wordmark w-auto object-contain select-none {$sizeClass}"]) }}
/>
