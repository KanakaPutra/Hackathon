@php
    $activeSection = $activeSection ?? (request()->string('bagian')->toString() ?: 'Perubahan Tingkat Aktivitas');
    $sections = [
        'Perubahan Tingkat Aktivitas',
        'VAR (Laporan Aktivitas)',
        'VEN (Laporan Erupsi)',
        'VONA (Industri Penerbangan)',
        'Peta KRB',
        'Pengamatan Visual',
        'Live Seismograf',
    ];
    $connected = (bool) ($magmaData['connected'] ?? false);
    $items = is_array($magmaData['items'] ?? null) ? $magmaData['items'] : [];
    $updatedAt = is_string($magmaData['updated_at'] ?? null) ? $magmaData['updated_at'] : null;
@endphp

<x-layouts::app :title="__('Gunung Api')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200">
                    <span class="size-1.5 rounded-full {{ $connected ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                    {{ $connected ? __('MAGMA Live • PVMBG') : __('Pemantauan Vulkanologi') }}
                </span>

                <a
                    href="{{ route('home') }}"
                    wire:navigate
                    class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-medium text-emerald-300 hover:bg-white/10 transition"
                >
                    <span>{{ __('Lihat di Peta') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <h1 class="mt-3 text-lg sm:text-xl font-semibold text-white">
                {{ __('Gunung Api') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-300">
                {{ __('Data resmi aktivitas gunung api, laporan erupsi (VEN), VONA, visual kamera, dan seismograf (helicorder) dari MAGMA Indonesia, PVMBG.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('gunung-api', ['bagian' => $section]) }}"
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
                    <p class="text-sm font-semibold text-white">{{ __('Data MAGMA sedang disinkronkan') }}</p>
                    <p class="max-w-md text-xs text-zinc-400">
                        {{ __('Belum ada data yang dimuat untuk bagian ini atau koneksi ke MAGMA API sedang dalam batas cache/cooldown. Pantau juga portal resmi di magma.esdm.go.id.') }}
                    </p>
                </div>
            @elseif ($activeSection === 'Perubahan Tingkat Aktivitas')
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($items as $group)
                        @php
                            $lvl = (int) ($group['level'] ?? 0);
                            $style = match ($lvl) {
                                4 => 'border-red-500/35 bg-red-500/12 text-red-300',
                                3 => 'border-orange-500/35 bg-orange-500/12 text-orange-300',
                                2 => 'border-amber-400/35 bg-amber-400/12 text-amber-300',
                                default => 'border-emerald-500/35 bg-emerald-500/12 text-emerald-300',
                            };
                        @endphp
                        <div class="rounded-2xl border p-4 {{ $style }}">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-sm font-bold text-white">{{ $group['status'] }}</h2>
                                <span class="rounded-full bg-black/30 px-2.5 py-0.5 text-xs font-bold tabular-nums text-white">
                                    {{ $group['count'] }} {{ __('Gunung') }}
                                </span>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach (($group['volcanoes'] ?? []) as $v)
                                    @php
                                        $vName = is_array($v) ? ($v['name'] ?? '') : (string) $v;
                                        $vDate = is_array($v) ? ($v['date'] ?? null) : null;
                                    @endphp
                                    <span class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-zinc-950/55 px-2.5 py-1 text-[11px] text-zinc-100">
                                        <span class="font-medium">{{ $vName }}</span>
                                        @if ($vDate)
                                            <span class="text-[10px] text-zinc-400">({{ $vDate }})</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif ($activeSection === 'VEN (Laporan Erupsi)')
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($items as $item)
                        <article class="flex flex-col justify-between gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/45 p-4">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                    <span class="rounded-full border border-amber-400/35 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                                <div class="mt-1 text-[11px] text-zinc-400">{{ $item['datetime'] }}</div>
                                @if (! empty($item['visual']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-200">{{ \Illuminate\Support\Str::limit($item['visual'], 240) }}</p>
                                @endif
                            </div>

                            @if (! empty($item['recommendation']))
                                <div class="rounded-xl border border-white/10 bg-zinc-950/50 p-2.5 text-[11px] leading-relaxed text-zinc-300">
                                    <strong class="text-emerald-300">{{ __('Rekomendasi:') }}</strong>
                                    {{ \Illuminate\Support\Str::limit($item['recommendation'], 220) }}
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @elseif ($activeSection === 'VONA (Industri Penerbangan)')
                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        @php
                            $colorBadge = match ($item['color_code'] ?? '') {
                                'RED' => 'border-red-500/40 bg-red-500/20 text-red-300',
                                'ORANGE' => 'border-orange-500/40 bg-orange-500/20 text-orange-300',
                                'YELLOW' => 'border-amber-400/40 bg-amber-400/20 text-amber-300',
                                'GREEN' => 'border-emerald-500/40 bg-emerald-500/20 text-emerald-300',
                                default => 'border-white/15 bg-white/10 text-zinc-200',
                            };
                        @endphp
                        <article class="rounded-2xl border border-white/10 bg-zinc-900/45 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $colorBadge }}">
                                    {{ $item['color_code'] }}
                                </span>
                            </div>
                            <div class="mt-1 text-[11px] text-zinc-400">{{ $item['issued'] }} • #{{ $item['notice_number'] }}</div>
                            @if (! empty($item['summary']))
                                <p class="mt-2 text-xs leading-relaxed text-zinc-200">{{ \Illuminate\Support\Str::limit($item['summary'], 220) }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @elseif ($activeSection === 'Pengamatan Visual' || $activeSection === 'Live Seismograf')
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <article class="overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/45">
                            @if (! empty($item['image_url']))
                                <img
                                    src="{{ $item['image_url'] }}"
                                    alt="{{ $item['name'] }} - {{ $item['station'] }}"
                                    loading="lazy"
                                    class="h-44 w-full object-cover bg-zinc-950"
                                />
                            @endif
                            <div class="p-3.5">
                                <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                <p class="mt-0.5 text-[11px] text-zinc-400">
                                    {{ __('Stasiun:') }} {{ $item['station'] }}
                                    @if (! empty($item['sensor']))
                                        • {{ $item['sensor'] }}
                                    @elseif (! empty($item['scnl']))
                                        • {{ $item['scnl'] }}
                                    @endif
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                {{-- VAR (Laporan Aktivitas) & Peta KRB --}}
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($items as $item)
                        <article class="flex flex-col justify-between gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/45 p-4">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                    <span class="rounded-full border border-emerald-400/30 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                                        {{ $item['status'] ?? __('Aktif') }}
                                    </span>
                                </div>
                                <div class="mt-1 text-[11px] text-zinc-400">
                                    {{ $item['date'] }}
                                    @if (! empty($item['reporter']))
                                        • {{ $item['reporter'] }}
                                    @endif
                                </div>
                                @if (! empty($item['visual']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-200">{{ \Illuminate\Support\Str::limit($item['visual'], 240) }}</p>
                                @endif
                            </div>

                            @if (! empty($item['recommendation']))
                                <div class="rounded-xl border border-white/10 bg-zinc-950/50 p-2.5 text-[11px] leading-relaxed text-zinc-300">
                                    <strong class="text-amber-300">{{ __('Rekomendasi PVMBG:') }}</strong>
                                    {{ \Illuminate\Support\Str::limit($item['recommendation'], 240) }}
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <x-magma-attribution :updated-at="$updatedAt" />
    </div>
</x-layouts::app>
