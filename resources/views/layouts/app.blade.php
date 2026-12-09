@props([
    'title' => null,
    'fullBleed' => false,
])

<x-layouts::app.header :title="$title" :full-bleed="$fullBleed">
    <flux:main class="!p-0">
        {{ $slot }}
    </flux:main>
</x-layouts::app.header>
