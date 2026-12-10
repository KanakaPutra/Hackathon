@props([
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'h-5',
        'lg' => 'h-7 sm:h-8',
        default => 'h-6',
    };
@endphp

<img
    src="/images/branding/kalderai-logo.png"
    alt="ask-KAI+"
    {{ $attributes->merge(['class' => "kalderai-wordmark w-auto object-contain select-none {$sizeClass}"]) }}
/>
