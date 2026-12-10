@php
    $activeSection = $activeSection ?? (request()->string('bagian')->toString() ?: 'Prakiraan Gerakan Tanah');
    $sections = [
        'Prakiraan Gerakan Tanah',
        'Tanggapan Kejadian',
        'Peta Zona Kerentanan',
    ];
    $connected = (bool) ($magmaData['connected'] ?? false);
    $items = is_array($magmaData['items'] ?? null) ? $magmaData['items'] : [];
    $updatedAt = is_string($magmaData['updated_at'] ?? null) ? $magmaData['updated_at'] : null;
@endphp

<x-layouts::app :title="__('Gerakan Tanah')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200">
                <span class="size-1.5 rounded-full {{ $connected ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                {{ $connected ? __('MAGMA Live • Mitigasi Longsor') : __('Mitigasi Longsor') }}
            </span>
            <h1 class="mt-3 text-lg sm:text-xl font-semibold text-white">
                {{ __('Gerakan Tanah') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-300">
                {{ __('Laporan resmi tanggapan kejadian gerakan tanah dan informasi mitigasi longsor dari PVMBG.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('gerakan-tanah', ['bagian' => $section]) }}"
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
                    <span class="size-2.5 rounded-full bg-amber-400"></span>
                    <p class="text-sm font-semibold text-white">{{ __('Laporan gerakan tanah sedang disinkronkan') }}</p>
                    <p class="max-w-md text-xs text-zinc-400">
                        {{ __('Waspada potensi longsor bila hujan deras berlangsung lebih dari 2 jam di sekitar lereng curam.') }}
                    </p>
                </div>
            @else
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($items as $item)
                        <article class="flex flex-col justify-between gap-2 rounded-2xl border border-white/10 bg-zinc-900/45 p-4">
                            <div>
                                <h2 class="text-sm font-bold text-white leading-snug">{{ $item['title'] }}</h2>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-emerald-300">
                                    <span>{{ $item['region'] }}</span>
                                    @if (! empty($item['datetime']))
                                        <span class="text-zinc-500">•</span>
                                        <span class="text-zinc-400">{{ $item['datetime'] }}</span>
                                    @endif
                                </div>
                                @if (! empty($item['summary']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-300">
                                        {{ \Illuminate\Support\Str::limit($item['summary'], 260) }}
                                    </p>
                                @endif
                            </div>
                            @if (! empty($item['reporter']))
                                <div class="text-[11px] text-zinc-400">{{ __('Pelapor:') }} {{ $item['reporter'] }}</div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <x-magma-attribution :updated-at="$updatedAt" />
    </div>
</x-layouts::app>
