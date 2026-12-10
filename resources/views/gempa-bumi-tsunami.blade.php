@php
    $activeSection = request()->string('bagian')->toString() ?: 'Gempabumi Terkini';
    $sections = [
        'Gempabumi Terkini',
        'Kajian Kejadian',
        'Peta Guncangan & Tsunami',
    ];
@endphp

<x-layouts::app :title="__('Gempa Bumi & Tsunami')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-700 dark:text-zinc-200">
                <span class="size-1.5 rounded-full bg-rose-500"></span>
                {{ __('Seismologi & Peringatan Dini') }}
            </span>
            <h1 class="mt-3 text-lg sm:text-xl font-semibold text-zinc-950 dark:text-white">
                {{ __('Gempa Bumi & Tsunami') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-600 dark:text-zinc-300">
                {{ __('Pemantauan aktivitas gempabumi terkini, kajian kejadian geologi, dan informasi potensi tsunami.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('gempa-bumi-tsunami', ['bagian' => $section]) }}"
                        wire:navigate
                        @class([
                            'rounded-full px-3 py-1.5 text-xs font-medium transition',
                            'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950' => $activeSection === $section,
                            'liquid-glass-pill text-zinc-700 dark:text-zinc-200 hover:bg-white/80' => $activeSection !== $section,
                        ])
                    >
                        {{ $section }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="liquid-glass relative flex-1 overflow-hidden rounded-3xl min-h-[240px] sm:min-h-[300px] p-5">
            <x-placeholder-pattern class="pointer-events-none absolute inset-0 size-full stroke-gray-900/10 dark:stroke-neutral-100/10" />
        </div>

        <x-magma-attribution />
    </div>
</x-layouts::app>
