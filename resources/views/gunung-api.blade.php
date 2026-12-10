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
    $fallbackDirectory = config('magma.volcano_coordinates', []);

    $activityLevelMeta = [
        4 => [
            'level' => 4,
            'label' => 'Level IV (Awas)',
            'badgeClass' => 'bg-rose-600 text-white',
            'alertClass' => 'border-rose-500/35 bg-rose-500/14 text-rose-200',
            'iconClass' => 'text-rose-400',
            'dotClass' => 'bg-rose-500',
            'description' => 'Berdasarkan hasil pengamatan secara visual dan/atau instrumental teramati peningkatan kegiatan yang semakin nyata atau dapat berupa erupsi yang mengancam pemukiman di sekitar gunungapi berdasarkan karakteristik masing-masing gunungapi.',
        ],
        3 => [
            'level' => 3,
            'label' => 'Level III (Siaga)',
            'badgeClass' => 'bg-orange-500 text-white',
            'alertClass' => 'border-orange-500/35 bg-orange-500/14 text-orange-200',
            'iconClass' => 'text-orange-400',
            'dotClass' => 'bg-orange-400',
            'description' => 'Hasil pengamatan visual dan/atau instrumental memperlihatkan peningkatan aktivitas yang semakin nyata atau erupsi yang berpotensi mengancam kawasan di sekitar gunungapi.',
        ],
        2 => [
            'level' => 2,
            'label' => 'Level II (Waspada)',
            'badgeClass' => 'bg-amber-400 text-zinc-950',
            'alertClass' => 'border-amber-400/35 bg-amber-500/14 text-amber-200',
            'iconClass' => 'text-amber-300',
            'dotClass' => 'bg-amber-400',
            'description' => 'Hasil pengamatan visual dan/atau instrumental mulai memperlihatkan peningkatan aktivitas di atas tingkat normal pada gunungapi. Masyarakat diimbau mematuhi radius rekomendasi PVMBG.',
        ],
        1 => [
            'level' => 1,
            'label' => 'Level I (Normal)',
            'badgeClass' => 'bg-emerald-500 text-white',
            'alertClass' => 'border-emerald-500/35 bg-emerald-500/14 text-emerald-200',
            'iconClass' => 'text-emerald-400',
            'dotClass' => 'bg-emerald-400',
            'description' => 'Aktivitas dasar gunungapi dalam keadaan normal. Tidak teramati perubahan aktivitas secara visual, seismik, maupun kejadian vulkanik yang signifikan.',
        ],
    ];

    $activityGroupsByLevel = [];
    foreach ([4, 3, 2, 1] as $lvlKey) {
        $activityGroupsByLevel[$lvlKey] = [
            'level' => $lvlKey,
            'status' => $activityLevelMeta[$lvlKey]['label'],
            'count' => 0,
            'volcanoes' => [],
        ];
    }

    if ($activeSection === 'Perubahan Tingkat Aktivitas' && $connected) {
        foreach ($items as $group) {
            $lvl = (int) ($group['level'] ?? 0);
            if (isset($activityGroupsByLevel[$lvl])) {
                $volcanoes = is_array($group['volcanoes'] ?? null) ? $group['volcanoes'] : [];
                $activityGroupsByLevel[$lvl] = [
                    'level' => $lvl,
                    'status' => is_string($group['status'] ?? null) && $group['status'] !== ''
                        ? $group['status']
                        : $activityLevelMeta[$lvl]['label'],
                    'count' => (int) ($group['count'] ?? count($volcanoes)),
                    'volcanoes' => $volcanoes,
                ];
            }
        }
    }
@endphp

<x-layouts::app :title="__('Gunung Api')">
    <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span
                    class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200">
                    <span class="size-1.5 rounded-full {{ $connected ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                    {{ $connected ? __('MAGMA Live • PVMBG') : __('Pemantauan Vulkanologi') }}
                </span>

                <a href="{{ route('home') }}" wire:navigate
                    class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-medium text-emerald-300 hover:bg-white/10 transition">
                    <span>{{ __('Lihat di Peta') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <h1 class="mt-3 text-lg sm:text-xl font-semibold text-white">
                {{ __('Gunung Api') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-300">
                {{ __('Data resmi aktivitas gunung api, laporan erupsi (VEN), VONA, visual kamera, dan seismograf (helicorder) dari MAGMA Indonesia, PVMBG. Ketuk gunung api atau kartu laporan untuk melihat detail lengkap.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a href="{{ route('gunung-api', ['bagian' => $section]) }}" wire:navigate @class([
                        'rounded-full px-3 py-1.5 text-xs font-medium transition',
                        'bg-white text-zinc-950 shadow-xs' => $activeSection === $section,
                        'liquid-glass-pill text-zinc-200 hover:bg-white/15' => $activeSection !== $section,
                    ])>
                        {{ $section }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="liquid-glass relative z-20 flex-1 rounded-3xl p-4 sm:p-5">
            @if (!$connected || count($items) === 0)
                <div class="flex flex-col gap-4">
                    <div
                        class="flex flex-col items-center justify-center gap-1.5 rounded-2xl border border-white/10 bg-zinc-900/40 px-4 py-6 text-center">
                        <span class="size-2.5 rounded-full bg-amber-400"></span>
                        <p class="text-sm font-semibold text-white">{{ __('Data MAGMA sedang disinkronkan') }}</p>
                        <p class="max-w-md text-xs text-zinc-400">
                            {{ __('Belum ada data live untuk bagian ini atau sedang dalam batas cache/cooldown. Anda tetap dapat mengetuk gunung api di bawah untuk melihat profil & koordinat.') }}
                        </p>
                    </div>

                    @if (count($fallbackDirectory) > 0)
                        <div data-section-paginate="fallback" class="grid min-w-0 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($fallbackDirectory as $vol)
                                @php
                                    $payload = [
                                        'code' => strtoupper((string) ($vol['slug'] ?? '')),
                                        'name' => $vol['name'] ?? 'Gunung Api',
                                        'region' => $vol['region'] ?? 'Indonesia',
                                        'elevation_m' => $vol['elevation_m'] ?? null,
                                        'latitude' => $vol['latitude'] ?? null,
                                        'longitude' => $vol['longitude'] ?? null,
                                        'section' => $activeSection,
                                    ];
                                @endphp
                                <button type="button" data-gunung-detail-trigger data-volcano-payload='@json($payload)'
                                    class="group flex min-w-0 items-center justify-between gap-2 rounded-2xl border border-white/10 bg-zinc-900/45 p-3.5 text-left hover:border-emerald-400/40 hover:bg-white/10 transition cursor-pointer">
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-xs font-bold text-white">{{ $vol['name'] }}</div>
                                        <div class="mt-0.5 truncate text-[11px] text-zinc-400">{{ $vol['region'] }}</div>
                                    </div>
                                    <span
                                        class="shrink-0 text-[11px] font-medium text-emerald-300 group-hover:translate-x-0.5 transition-transform">
                                        {{ __('Detail') }} &rarr;
                                    </span>
                                </button>
                            @endforeach
                        </div>
                        <nav data-section-pagination="fallback" aria-label="{{ __('Navigasi halaman') }}" class="hidden flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3.5"></nav>
                    @endif
                </div>
            @elseif ($activeSection === 'Perubahan Tingkat Aktivitas')
                <div data-activity-tabs-root class="-m-4 sm:-m-5 overflow-visible rounded-3xl"
                    aria-label="{{ __('Data Perubahan Tingkat Aktivitas Gunung Api') }}">
                    {{-- 4 Horizontal PVMBG Level Tabs (Dark Glass with smooth sliding indicator) --}}
                    <div role="tablist" data-activity-tablist class="relative grid grid-cols-2 overflow-hidden rounded-t-3xl border-b border-white/10 bg-black/30 lg:grid-cols-4">
                        <span
                            data-activity-indicator
                            aria-hidden="true"
                            class="activity-tab-indicator pointer-events-none absolute top-0 left-0 z-10 h-[3px] rounded-full bg-blue-500 shadow-[0_0_12px_rgba(59,130,246,0.75)]"
                        ></span>
                        @foreach ([4, 3, 2, 1] as $lvlKey)
                            @php
                                $meta = $activityLevelMeta[$lvlKey];
                                $group = $activityGroupsByLevel[$lvlKey];
                                $isDefaultActive = $lvlKey === 4;
                            @endphp
                            <button type="button" role="tab" data-activity-tab="{{ $lvlKey }}"
                                aria-selected="{{ $isDefaultActive ? 'true' : 'false' }}" @class([
                                    'relative flex items-center justify-center gap-2 px-3 py-3.5 text-xs sm:text-sm transition-colors duration-200 cursor-pointer border-r border-white/10 last:border-r-0',
                                    'bg-zinc-900/90 text-white font-semibold' => $isDefaultActive,
                                    'text-zinc-400 font-medium hover:bg-white/5 hover:text-zinc-200' => ! $isDefaultActive,
                                ])
                            >
                                <span class="truncate">{{ $meta['label'] }}</span>
                                <span class="inline-flex min-w-6 items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums transition-transform duration-200 {{ $meta['badgeClass'] }}">
                                    {{ $group['count'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Active Level Panel Content --}}
                    <div class="p-4 sm:p-6">
                        @foreach ([4, 3, 2, 1] as $lvlKey)
                            @php
                                $meta = $activityLevelMeta[$lvlKey];
                                $group = $activityGroupsByLevel[$lvlKey];
                                $isDefaultActive = $lvlKey === 4;
                            @endphp
                            <div data-activity-panel="{{ $lvlKey }}" role="tabpanel" @class(['space-y-4', 'hidden' => !$isDefaultActive])>
                                <h2 class="text-base sm:text-lg font-bold text-white">
                                    {{ __('Data Aktivitas Gunung Api') }} {{ $meta['label'] }}
                                </h2>

                                {{-- Official Level Definition Alert Box --}}
                                <div
                                    class="flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-xs sm:text-sm leading-relaxed {{ $meta['alertClass'] }}">
                                    <svg class="mt-0.5 size-5 shrink-0 {{ $meta['iconClass'] }}" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path
                                            d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M12 9v4m0 4h.01" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <p>{{ $meta['description'] }}</p>
                                </div>

                                {{-- Search & Sort Toolbar --}}
                                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                                    <div class="relative flex-1 min-w-0">
                                        <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            aria-hidden="true">
                                            <circle cx="11" cy="11" r="7" />
                                            <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                                        </svg>
                                        <input type="search" data-activity-search="{{ $lvlKey }}"
                                            placeholder="{{ __('Cari...') }}" aria-label="{{ __('Cari gunung api') }}"
                                            class="w-full rounded-xl border border-white/15 bg-zinc-950/70 py-2.5 pl-10 pr-4 text-sm text-white placeholder:text-zinc-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-500/25 focus:outline-none transition" />
                                    </div>

                                    @php
                                        $sortOptions = [
                                            ['value' => 'newest', 'label' => 'Terbaru', 'hint' => 'Perubahan status terbaru'],
                                            ['value' => 'oldest', 'label' => 'Terlama', 'hint' => 'Perubahan status terlama'],
                                            ['value' => 'name_asc', 'label' => 'Nama A–Z', 'hint' => 'Urutan abjad naik'],
                                            ['value' => 'name_desc', 'label' => 'Nama Z–A', 'hint' => 'Urutan abjad turun'],
                                        ];
                                    @endphp
                                    <div class="relative shrink-0" data-activity-sort-wrapper="{{ $lvlKey }}">
                                        <button
                                            type="button"
                                            data-activity-sort="{{ $lvlKey }}"
                                            data-sort-value="newest"
                                            aria-expanded="false"
                                            aria-haspopup="listbox"
                                            aria-controls="activity-sort-menu-{{ $lvlKey }}"
                                            aria-label="{{ __('Urutkan gunung api') }}"
                                            class="liquid-glass-pill flex w-full sm:w-44 items-center justify-between gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium text-zinc-100 hover:bg-white/10 focus:ring-2 focus:ring-blue-500/35 focus:outline-none transition cursor-pointer"
                                        >
                                            <span class="flex min-w-0 items-center gap-2">
                                                <svg class="size-4 shrink-0 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="M3 6h18M6 12h12M10 18h4" stroke-linecap="round" />
                                                </svg>
                                                <span data-sort-label class="truncate">{{ __('Terbaru') }}</span>
                                            </span>
                                            <svg
                                                data-sort-chevron
                                                class="size-4 shrink-0 text-zinc-400 transition-transform duration-200"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                aria-hidden="true"
                                            >
                                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>

                                        <div
                                            id="activity-sort-menu-{{ $lvlKey }}"
                                            role="listbox"
                                            data-activity-sort-menu
                                            class="hidden absolute right-0 top-full mt-2 z-50 w-full sm:w-56 rounded-2xl border border-white/15 bg-zinc-950/95 backdrop-blur-xl p-1.5 shadow-2xl"
                                        >
                                            <div class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                                                {{ __('Urutkan Daftar') }}
                                            </div>
                                            <div class="flex flex-col gap-0.5">
                                                @foreach ($sortOptions as $opt)
                                                    @php
                                                        $isSelected = $opt['value'] === 'newest';
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        role="option"
                                                        data-activity-sort-option="{{ $opt['value'] }}"
                                                        data-option-label="{{ $opt['label'] }}"
                                                        aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                                                        @class([
                                                            'flex w-full items-center justify-between gap-2.5 rounded-xl px-2.5 py-2 text-left text-xs transition cursor-pointer',
                                                            'bg-white/12 text-white' => $isSelected,
                                                            'text-zinc-300 hover:bg-white/8 hover:text-white' => ! $isSelected,
                                                        ])
                                                    >
                                                        <span class="min-w-0">
                                                            <span class="block truncate font-semibold text-white">{{ __($opt['label']) }}</span>
                                                            <span class="block truncate text-[10px] text-zinc-400">{{ __($opt['hint']) }}</span>
                                                        </span>
                                                        <svg
                                                            data-sort-check
                                                            @class(['size-4 shrink-0 text-emerald-400 transition-opacity', 'opacity-0' => ! $isSelected])
                                                            viewBox="0 0 24 24"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            stroke-width="2.2"
                                                            aria-hidden="true"
                                                        >
                                                            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                                        </svg>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Volcano Cards Grid --}}
                                @if (count($group['volcanoes']) === 0)
                                    <div
                                        class="rounded-2xl border border-dashed border-white/15 bg-zinc-900/40 px-4 py-8 text-center">
                                        <p class="text-sm font-medium text-zinc-300">
                                            {{ __('Saat ini tidak ada gunung api pada status') }} {{ $meta['label'] }}.
                                        </p>
                                    </div>
                                @else
                                    <div data-activity-list="{{ $lvlKey }}"
                                        class="grid min-w-0 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($group['volcanoes'] as $v)
                                            @php
                                                $vName = is_array($v) ? ($v['name'] ?? '') : (string) $v;
                                                $vDate = is_array($v) ? ($v['date'] ?? null) : null;
                                                $vRegion = is_array($v) ? ($v['region'] ?? null) : null;
                                                $payload = [
                                                    'code' => is_array($v) ? ($v['code'] ?? '') : '',
                                                    'name' => $vName,
                                                    'region' => $vRegion,
                                                    'elevation_m' => is_array($v) ? ($v['elevation_m'] ?? null) : null,
                                                    'latitude' => is_array($v) ? ($v['latitude'] ?? null) : null,
                                                    'longitude' => is_array($v) ? ($v['longitude'] ?? null) : null,
                                                    'status' => $meta['label'],
                                                    'level' => $lvlKey,
                                                    'datetime' => $vDate,
                                                    'section' => $activeSection,
                                                ];
                                            @endphp
                                            <button type="button" data-gunung-detail-trigger data-activity-item
                                                data-search-text="{{ strtolower(trim($vName . ' ' . ($vRegion ?? '') . ' ' . ($v['code'] ?? ''))) }}"
                                                data-sort-name="{{ strtolower($vName) }}" data-sort-date="{{ $vDate ?? '' }}"
                                                data-volcano-payload='@json($payload)'
                                                class="group flex min-w-0 items-center justify-between gap-3 rounded-2xl border border-white/10 bg-zinc-900/55 p-3.5 text-left hover:border-emerald-400/45 hover:bg-white/10 transition cursor-pointer">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2">
                                                        <span class="size-2 shrink-0 rounded-full {{ $meta['dotClass'] }}"></span>
                                                        <span class="truncate text-sm font-semibold text-white">{{ $vName }}</span>
                                                    </div>
                                                    <div
                                                        class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-zinc-400">
                                                        @if ($vRegion)
                                                            <span class="truncate">{{ $vRegion }}</span>
                                                        @endif
                                                        @if ($vDate)
                                                            <span
                                                                class="rounded-md bg-white/10 px-1.5 py-0.5 text-[11px] font-medium text-zinc-200 tabular-nums">
                                                                {{ $vDate }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <span
                                                    class="shrink-0 text-xs font-semibold text-emerald-300 group-hover:translate-x-0.5 transition-transform">
                                                    {{ __('Detail') }} &rarr;
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div data-activity-empty="{{ $lvlKey }}"
                                        class="hidden rounded-2xl border border-dashed border-white/15 bg-zinc-900/40 px-4 py-6 text-center text-xs text-zinc-400">
                                        {{ __('Tidak ditemukan gunung api yang sesuai dengan kata kunci pencarian.') }}
                                    </div>

                                    <nav
                                        data-activity-pagination="{{ $lvlKey }}"
                                        aria-label="{{ __('Navigasi halaman gunung api') }}"
                                        class="hidden flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3.5"
                                    ></nav>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($activeSection === 'VEN (Laporan Erupsi)')
                <div data-section-paginate="ven" class="grid min-w-0 gap-3 md:grid-cols-2">
                    @foreach ($items as $item)
                        @php
                            $payload = [
                                'code' => $item['code'] ?? '',
                                'name' => $item['name'] ?? 'Gunung Api',
                                'region' => $item['region'] ?? null,
                                'elevation_m' => $item['elevation_m'] ?? null,
                                'latitude' => $item['latitude'] ?? null,
                                'longitude' => $item['longitude'] ?? null,
                                'status' => $item['status'] ?? null,
                                'datetime' => $item['datetime'] ?? null,
                                'visual' => $item['visual'] ?? null,
                                'recommendation' => $item['recommendation'] ?? null,
                                'photo_url' => $item['photo'] ?? null,
                                'photo_source' => !empty($item['photo']) ? 'Foto Erupsi VEN PVMBG' : null,
                                'section' => $activeSection,
                            ];
                        @endphp
                        <article
                            class="flex min-w-0 flex-col justify-between gap-2.5 overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/45 p-4 hover:border-white/25 transition">
                            <div>
                                @if (!empty($item['photo']))
                                    <div class="mb-3 h-36 w-full overflow-hidden rounded-xl border border-white/10 bg-zinc-950">
                                        <img src="{{ $item['photo'] }}" alt="{{ $item['name'] }}" loading="lazy"
                                            class="h-full w-full object-cover" />
                                    </div>
                                @endif
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                    <span
                                        class="rounded-full border border-amber-400/35 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                                <div class="mt-1 text-[11px] text-zinc-400">{{ $item['datetime'] }}</div>
                                @if (!empty($item['visual']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-200">
                                        {{ \Illuminate\Support\Str::limit($item['visual'], 220) }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex flex-col gap-2">
                                @if (!empty($item['recommendation']))
                                    <div
                                        class="rounded-xl border border-white/10 bg-zinc-950/50 p-2.5 text-[11px] leading-relaxed text-zinc-300">
                                        <strong class="text-emerald-300">{{ __('Rekomendasi:') }}</strong>
                                        {{ \Illuminate\Support\Str::limit($item['recommendation'], 180) }}
                                    </div>
                                @endif

                                <div class="flex justify-end pt-0.5">
                                    <button type="button" data-gunung-detail-trigger data-volcano-payload='@json($payload)'
                                        class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold text-emerald-300 hover:bg-white/15 hover:text-emerald-200 transition cursor-pointer">
                                        <span>{{ __('Lihat Detail Lengkap') }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <nav data-section-pagination="ven" aria-label="{{ __('Navigasi halaman') }}" class="hidden mt-4 flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3.5"></nav>
            @elseif ($activeSection === 'VONA (Industri Penerbangan)')
                <div data-section-paginate="vona" class="grid min-w-0 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        @php
                            $colorBadge = match ($item['color_code'] ?? '') {
                                'RED' => 'border-red-500/40 bg-red-500/20 text-red-300',
                                'ORANGE' => 'border-orange-500/40 bg-orange-500/20 text-orange-300',
                                'YELLOW' => 'border-amber-400/40 bg-amber-400/20 text-amber-300',
                                'GREEN' => 'border-emerald-500/40 bg-emerald-500/20 text-emerald-300',
                                default => 'border-white/15 bg-white/10 text-zinc-200',
                            };
                            $payload = [
                                'code' => $item['code'] ?? '',
                                'name' => $item['name'] ?? 'Gunung Api',
                                'region' => $item['region'] ?? null,
                                'elevation_m' => $item['elevation_m'] ?? null,
                                'latitude' => $item['latitude'] ?? null,
                                'longitude' => $item['longitude'] ?? null,
                                'status' => 'VONA ' . $item['color_code'],
                                'datetime' => trim(($item['issued'] ?? '') . ' • #' . ($item['notice_number'] ?? '')),
                                'visual' => $item['summary'] ?? null,
                                'extra_label' => 'No. Notice',
                                'extra_value' => $item['notice_number'] ?? '-',
                                'section' => $activeSection,
                            ];
                        @endphp
                        <article
                            class="flex min-w-0 flex-col justify-between gap-3 rounded-2xl border border-white/10 bg-zinc-900/45 p-4 hover:border-white/25 transition">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                    <span
                                        class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $colorBadge }}">
                                        {{ $item['color_code'] }}
                                    </span>
                                </div>
                                <div class="mt-1 text-[11px] text-zinc-400">{{ $item['issued'] }} •
                                    #{{ $item['notice_number'] }}</div>
                                @if (!empty($item['summary']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-200">
                                        {{ \Illuminate\Support\Str::limit($item['summary'], 200) }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex justify-end">
                                <button type="button" data-gunung-detail-trigger data-volcano-payload='@json($payload)'
                                    class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold text-emerald-300 hover:bg-white/15 hover:text-emerald-200 transition cursor-pointer">
                                    <span>{{ __('Lihat Detail Lengkap') }}</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
                <nav data-section-pagination="vona" aria-label="{{ __('Navigasi halaman') }}" class="hidden mt-4 flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3.5"></nav>
            @elseif ($activeSection === 'Pengamatan Visual' || $activeSection === 'Live Seismograf')
                <div data-section-paginate="visual" class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        @php
                            $stationInfo = trim(implode(' • ', array_filter([
                                !empty($item['station']) ? 'Stasiun ' . $item['station'] : null,
                                $item['sensor'] ?? null,
                                $item['scnl'] ?? null,
                            ])));
                            $payload = [
                                'code' => $item['code'] ?? '',
                                'name' => $item['name'] ?? 'Gunung Api',
                                'region' => $item['region'] ?? null,
                                'elevation_m' => $item['elevation_m'] ?? null,
                                'latitude' => $item['latitude'] ?? null,
                                'longitude' => $item['longitude'] ?? null,
                                'datetime' => $item['captured_at'] ?? null,
                                'photo_url' => $item['image_url'] ?? null,
                                'photo_source' => $activeSection === 'Live Seismograf' ? 'Live Seismograf (Helicorder PVMBG)' : 'Kamera Pengamatan Visual PVMBG',
                                'extra_label' => $activeSection === 'Live Seismograf' ? 'Stasiun / SCNL' : 'Stasiun / Sensor',
                                'extra_value' => $stationInfo !== '' ? $stationInfo : '-',
                                'section' => $activeSection,
                            ];
                        @endphp
                        <button type="button" data-gunung-detail-trigger data-volcano-payload='@json($payload)'
                            class="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/45 text-left hover:border-emerald-400/40 hover:bg-zinc-900/70 transition cursor-pointer">
                            @if (!empty($item['image_url']))
                                <div class="relative h-44 w-full overflow-hidden bg-zinc-950">
                                    <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }} - {{ $item['station'] }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" />
                                    <span
                                        class="absolute right-2.5 bottom-2 rounded-full border border-white/15 bg-black/65 px-2.5 py-0.5 text-[10px] font-medium text-emerald-300 backdrop-blur-md">
                                        {{ __('Perbesar & Detail') }} &rarr;
                                    </span>
                                </div>
                            @endif
                            <div class="p-3.5 w-full">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="truncate text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                    @if (empty($item['image_url']))
                                        <span class="shrink-0 text-[11px] font-medium text-emerald-300">{{ __('Detail') }}
                                            &rarr;</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-[11px] text-zinc-400">
                                    {{ __('Stasiun:') }} {{ $item['station'] }}
                                    @if (!empty($item['sensor']))
                                        • {{ $item['sensor'] }}
                                    @elseif (!empty($item['scnl']))
                                        • {{ $item['scnl'] }}
                                    @endif
                                </p>
                            </div>
                        </button>
                    @endforeach
                </div>
                <nav data-section-pagination="visual" aria-label="{{ __('Navigasi halaman') }}" class="hidden mt-4 flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3.5"></nav>
            @else
                {{-- VAR (Laporan Aktivitas) & Peta KRB --}}
                <div data-section-paginate="var" class="grid min-w-0 gap-3 md:grid-cols-2">
                    @foreach ($items as $item)
                        @php
                            $payload = [
                                'code' => $item['code'] ?? '',
                                'name' => $item['name'] ?? 'Gunung Api',
                                'region' => $item['region'] ?? null,
                                'elevation_m' => $item['elevation_m'] ?? null,
                                'latitude' => $item['latitude'] ?? null,
                                'longitude' => $item['longitude'] ?? null,
                                'status' => $item['status'] ?? null,
                                'level' => $item['level'] ?? null,
                                'datetime' => trim(($item['date'] ?? '') . (!empty($item['reporter']) ? ' • ' . $item['reporter'] : '')),
                                'visual' => $item['visual'] ?? null,
                                'recommendation' => $item['recommendation'] ?? null,
                                'photo_url' => $item['photo'] ?? null,
                                'photo_source' => !empty($item['photo']) ? 'Foto Visual VAR PVMBG' : null,
                                'section' => $activeSection,
                            ];
                        @endphp
                        <article
                            class="flex min-w-0 flex-col justify-between gap-2.5 overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/45 p-4 hover:border-white/25 transition">
                            <div>
                                @if (!empty($item['photo']))
                                    <div class="mb-3 h-36 w-full overflow-hidden rounded-xl border border-white/10 bg-zinc-950">
                                        <img src="{{ $item['photo'] }}" alt="{{ $item['name'] }}" loading="lazy"
                                            class="h-full w-full object-cover" />
                                    </div>
                                @endif
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-sm font-bold text-white">{{ $item['name'] }}</h2>
                                    <span
                                        class="rounded-full border border-emerald-400/30 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                                        {{ $item['status'] ?? __('Aktif') }}
                                    </span>
                                </div>
                                <div class="mt-1 text-[11px] text-zinc-400">
                                    {{ $item['date'] }}
                                    @if (!empty($item['reporter']))
                                        • {{ $item['reporter'] }}
                                    @endif
                                </div>
                                @if (!empty($item['visual']))
                                    <p class="mt-2 text-xs leading-relaxed text-zinc-200">
                                        {{ \Illuminate\Support\Str::limit($item['visual'], 220) }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex flex-col gap-2">
                                @if (!empty($item['recommendation']))
                                    <div
                                        class="rounded-xl border border-white/10 bg-zinc-950/50 p-2.5 text-[11px] leading-relaxed text-zinc-300">
                                        <strong class="text-amber-300">{{ __('Rekomendasi PVMBG:') }}</strong>
                                        {{ \Illuminate\Support\Str::limit($item['recommendation'], 190) }}
                                    </div>
                                @endif

                                <div class="flex justify-end pt-0.5">
                                    <button type="button" data-gunung-detail-trigger data-volcano-payload='@json($payload)'
                                        class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold text-emerald-300 hover:bg-white/15 hover:text-emerald-200 transition cursor-pointer">
                                        <span>{{ __('Lihat Detail Lengkap') }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <nav data-section-pagination="var" aria-label="{{ __('Navigasi halaman') }}" class="hidden mt-4 flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3.5"></nav>
            @endif
        </div>

        <x-magma-attribution :updated-at="$updatedAt" />
    </div>

    {{-- Interactive Volcano Detail Modal --}}
    <div data-gunung-detail-modal role="dialog" aria-modal="true" aria-hidden="true"
        aria-labelledby="gunung-modal-title"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6">
        {{-- Backdrop --}}
        <div data-gunung-modal-backdrop class="fixed inset-0 bg-black/75 backdrop-blur-sm transition-opacity"></div>

        {{-- Modal Card --}}
        <div
            class="liquid-glass relative z-10 flex max-h-[88dvh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/15 bg-zinc-950/90 shadow-2xl">
            {{-- Modal Header --}}
            <div class="flex items-start justify-between gap-3 border-b border-white/10 px-4 py-3.5 sm:px-6 sm:py-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span data-modal-level-dot class="size-2.5 shrink-0 rounded-full bg-amber-400"></span>
                        <h2 id="gunung-modal-title" data-modal-name
                            class="truncate text-base sm:text-lg font-bold text-white">
                            --
                        </h2>
                        <span data-modal-status-badge
                            class="inline-flex items-center rounded-full border border-amber-400/35 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">
                            --
                        </span>
                    </div>
                    <p data-modal-subtitle class="mt-1 truncate text-xs text-zinc-400">
                        --
                    </p>
                </div>

                <button type="button" data-gunung-modal-close aria-label="{{ __('Tutup detail gunung api') }}"
                    class="liquid-glass-pill inline-flex size-8 shrink-0 items-center justify-center rounded-full text-zinc-300 hover:bg-white/15 hover:text-white transition cursor-pointer">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            {{-- Modal Scrollable Body --}}
            <div class="flex-1 space-y-3.5 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5">
                {{-- Official Photo Preview --}}
                <div data-modal-photo-wrap
                    class="hidden relative overflow-hidden rounded-2xl border border-white/15 bg-zinc-950">
                    <img data-modal-photo src="" alt="" class="max-h-72 w-full object-cover" />
                    <div
                        class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-black/80 via-black/30 to-transparent">
                    </div>
                    <div class="absolute inset-x-3 bottom-2.5 flex items-center justify-between gap-2">
                        <span data-modal-photo-caption
                            class="rounded-full border border-white/15 bg-black/60 px-2.5 py-0.5 text-[11px] font-medium text-zinc-100 backdrop-blur-md">
                            {{ __('Foto Visual PVMBG') }}
                        </span>
                        <a data-modal-photo-link href="#" target="_blank" rel="noopener noreferrer"
                            class="rounded-full border border-white/15 bg-black/60 px-2.5 py-0.5 text-[11px] font-medium text-emerald-300 hover:text-emerald-200 backdrop-blur-md transition">
                            {{ __('Buka Gambar') }} &#8599;
                        </a>
                    </div>
                </div>

                {{-- Loading indicator for live MAGMA detail enrichment --}}
                <div data-modal-loading
                    class="hidden items-center gap-2 rounded-2xl border border-white/10 bg-zinc-900/60 px-3.5 py-2.5 text-xs text-zinc-300">
                    <span class="size-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>{{ __('Memuat detail resmi VAR & riwayat erupsi VEN dari MAGMA PVMBG...') }}</span>
                </div>

                {{-- Key Metrics Grid --}}
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-zinc-900/55 px-3.5 py-2.5">
                        <div class="text-[11px] text-zinc-400">{{ __('Ketinggian') }}</div>
                        <div data-modal-elevation class="mt-0.5 text-sm font-bold text-white tabular-nums">--</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-zinc-900/55 px-3.5 py-2.5">
                        <div class="text-[11px] text-zinc-400">{{ __('Koordinat') }}</div>
                        <div data-modal-coords
                            class="mt-0.5 truncate text-xs sm:text-sm font-bold text-white tabular-nums">--</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-zinc-900/55 px-3.5 py-2.5">
                        <div data-modal-extra-label class="text-[11px] text-zinc-400">{{ __('Kode MAGMA') }}</div>
                        <div data-modal-extra-value class="mt-0.5 truncate text-xs sm:text-sm font-bold text-white">--
                        </div>
                    </div>
                </div>

                {{-- Last Eruption Record (VEN) --}}
                <div data-modal-eruption-box
                    class="rounded-2xl border border-rose-400/25 bg-rose-500/10 px-4 py-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-rose-300">{{ __('Erupsi Terakhir (VEN MAGMA)') }}</span>
                        <span data-modal-eruption-age
                            class="hidden rounded-full bg-rose-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-rose-200"></span>
                    </div>
                    <div data-modal-eruption-date class="mt-1 font-semibold text-white">
                        {{ __('Memuat riwayat erupsi...') }}
                    </div>
                    <p data-modal-eruption-desc class="mt-1.5 hidden whitespace-pre-line leading-relaxed text-zinc-200">
                    </p>
                </div>

                {{-- Full Visual Observation / Report Summary --}}
                <div data-modal-visual-box
                    class="hidden rounded-2xl border border-white/10 bg-zinc-900/55 px-4 py-3 text-xs">
                    <div class="font-semibold text-emerald-300">{{ __('Pengamatan Visual & Laporan') }}</div>
                    <p data-modal-visual-text class="mt-1.5 whitespace-pre-line leading-relaxed text-zinc-200"></p>
                </div>

                {{-- Full PVMBG Official Recommendation --}}
                <div data-modal-rec-box
                    class="hidden rounded-2xl border border-amber-400/25 bg-amber-500/10 px-4 py-3 text-xs">
                    <div class="font-semibold text-amber-300">{{ __('Rekomendasi Resmi PVMBG') }}</div>
                    <p data-modal-rec-text class="mt-1.5 whitespace-pre-line leading-relaxed text-zinc-100"></p>
                </div>

                <p class="text-[11px] leading-relaxed text-zinc-400">
                    {{ __('Sumber informasi: MAGMA Indonesia, PVMBG (Badan Geologi ESDM). Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG.') }}
                </p>
            </div>

            {{-- Modal Footer --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-white/10 px-4 py-3 sm:px-6">
                <a href="https://magma.esdm.go.id" target="_blank" rel="noopener noreferrer"
                    class="text-xs font-medium text-zinc-300 hover:text-white underline underline-offset-2 transition">
                    {{ __('Portal Resmi MAGMA') }} &#8599;
                </a>

                <div class="flex items-center gap-2">
                    <a data-modal-map-link href="{{ route('home') }}" wire:navigate
                        class="inline-flex items-center gap-1 rounded-full bg-emerald-400 px-3.5 py-1.5 text-xs font-semibold text-zinc-950 hover:bg-emerald-300 transition">
                        <span>{{ __('Lihat di Peta') }}</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <button type="button" data-gunung-modal-close
                        class="liquid-glass-pill rounded-full px-3.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-white/15 hover:text-white transition cursor-pointer">
                        {{ __('Tutup') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>