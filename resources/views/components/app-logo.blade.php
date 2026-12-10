@props([
    'sidebar' => false,
])

<a {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <img
        src="/images/branding/kaldera-logo.png"
        alt="{{ config('app.name', 'KALDERA') }}"
        class="h-5 sm:h-6 w-auto object-contain"
    />
</a>
