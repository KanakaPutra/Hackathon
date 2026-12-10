@php
    $activeSection = $activeSection ?? (request()->string('bagian')->toString() ?: 'Gempabumi Terkini');
    $sections = [
        'Gempabumi Terkini',
        'Kajian Kejadian',
        'Peta Guncangan & Tsunami',
    ];
    $connected = (bool) ($magmaData['connected'] ?? false);
    $items = is_array($magmaData['items'] ?? null) ? $magmaData['items'] : [];
    $updatedAt = is_string($magmaData['updated_at'] ?? null) ? $magmaData['updated_at'] : null;
@endphp

<x-layouts::app :title="__('Gempa Bumi & Tsunami')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200">
                <span class="size-1.5 rounded-full {{ $connected ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>
                {{ $connected ? __('MAGMA Live • Seismologi & Tsunami') : __('Seismologi & Peringatan Dini') }}
            </span>
            <h1 class="mt-3 text-lg sm:text-xl font-semibold text-white">
                {{ __('Gempa Bumi & Tsunami') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-300">
                {{ __('Kajian geologi kejadian gempabumi dan potensi tsunami resmi dari MAGMA Indonesia, PVMBG.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('gempa-bumi-tsunami', ['bagian' => $section]) }}"
                        wire:navigate
                        @class([
                            'rounded-full px-3 py-1.5 text-xs font-medium transition',
                            'bg-white text-zinc-950 shadow-xs' => $activeSection === $section,
                            'liquid-glass-pill text-zinc-200 hover:bg-white/15' => $activeSection !== $section,
                        ])
                    >
                        {{ $section }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="liquid-glass relative flex-1 rounded-3xl p-4 sm:p-5">
            @if (! $connected || count($items) === 0)
                <div class="flex min-h-[200px] flex-col items-center justify-center gap-2 text-center">
                    <span class="size-2.5 rounded-full bg-rose-400"></span>
                    <p class="text-sm font-semibold text-white">{{ __('Kajian gempabumi sedang disinkronkan') }}</p>
                    <p class="max-w-md text-xs text-zinc-400">
                        {{ __('Jika merasakan gempa kuat >20 detik di wilayah pesisir, segera menjauh dari pantai menuju tempat tinggi minimal 20 meter.') }}
                    </p>
                </div>
            @else
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($items as $item)
                        <article class="flex flex-col justify-between gap-2 rounded-2xl border border-white/10 bg-zinc-900/45 p-4">
                            <div>
                                <h2 class="text-sm font-bold text-white leading-snug">{{ $item['title'] }}</h2>
                                @if (! empty($item['datetime']))
                                    <div class="mt-1 text-[11px] text-rose-300">{{ $item['datetime'] }}</div>
                                @endif
                                @if (! empty($item['summary']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-300">
                                        {{ \Illuminate\Support\Str::limit($item['summary'], 300) }}
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <x-magma-attribution :updated-at="$updatedAt" />
    </div>
</x-layouts::app>
