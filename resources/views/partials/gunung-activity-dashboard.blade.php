@php
    $levelUi = [
        4 => [
            'short' => 'Awas',
            'tile' => 'bg-rose-600 text-white',
            'bar' => 'bg-rose-500',
            'alert' => 'bg-rose-50 text-rose-700',
            'icon' => 'text-rose-500',
        ],
        3 => [
            'short' => 'Siaga',
            'tile' => 'bg-orange-500 text-white',
            'bar' => 'bg-orange-500',
            'alert' => 'bg-orange-50 text-orange-800',
            'icon' => 'text-orange-500',
        ],
        2 => [
            'short' => 'Waspada',
            'tile' => 'bg-amber-400 text-slate-950',
            'bar' => 'bg-amber-400',
            'alert' => 'bg-amber-50 text-amber-900',
            'icon' => 'text-amber-500',
        ],
        1 => [
            'short' => 'Normal',
            'tile' => 'bg-emerald-500 text-white',
            'bar' => 'bg-emerald-500',
            'alert' => 'bg-emerald-50 text-emerald-900',
            'icon' => 'text-emerald-600',
        ],
    ];

    $sortOptions = [
        ['value' => 'newest', 'label' => 'Terbaru', 'hint' => 'Perubahan status terbaru'],
        ['value' => 'oldest', 'label' => 'Terlama', 'hint' => 'Perubahan status terlama'],
        ['value' => 'name_asc', 'label' => 'Nama A–Z', 'hint' => 'Urutan abjad naik'],
        ['value' => 'name_desc', 'label' => 'Nama Z–A', 'hint' => 'Urutan abjad turun'],
    ];

    $totalVolcanoes = 0;
    foreach ($activityGroupsByLevel as $g) {
        $totalVolcanoes += (int) $g['count'];
    }

    $defaultLevel = 4;
    foreach ([4, 3, 2, 1] as $candidate) {
        if ((int) $activityGroupsByLevel[$candidate]['count'] > 0) {
            $defaultLevel = $candidate;
            break;
        }
    }
@endphp

<div data-activity-tabs-root class="flex flex-col gap-7">
    {{-- Ringkasan Nasional (langsung di atas kanvas putih, tanpa kotak terpisah) --}}
    <div>
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Ringkasan Nasional') }}</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tabular-nums text-slate-900">{{ $totalVolcanoes }}</span>
                    <span class="text-sm text-slate-500">{{ __('gunung api dipantau PVMBG') }}</span>
                </div>
            </div>
            <p class="text-xs text-slate-400">{{ __('Ketuk bagian bar atau level di bawah untuk melihat daftar.') }}</p>
        </div>

        @if ($totalVolcanoes > 0)
            <div class="mt-3.5 flex h-3 w-full gap-0.5 overflow-hidden rounded-full bg-slate-100">
                @foreach ([4, 3, 2, 1] as $lvlKey)
                    @php
                        $count = (int) $activityGroupsByLevel[$lvlKey]['count'];
                    @endphp
                    @if ($count > 0)
                        <button
                            type="button"
                            data-activity-tab="{{ $lvlKey }}"
                            aria-selected="{{ $lvlKey === $defaultLevel ? 'true' : 'false' }}"
                            aria-label="{{ $activityLevelMeta[$lvlKey]['label'] }}: {{ $count }} gunung"
                            title="{{ $activityLevelMeta[$lvlKey]['label'] }} — {{ $count }}"
                            style="flex: {{ $count }} 1 0%"
                            class="min-w-2 cursor-pointer opacity-45 transition-all duration-300 hover:opacity-90 aria-selected:opacity-100 {{ $levelUi[$lvlKey]['bar'] }}"
                        ></button>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-slate-500">
            @foreach ([4, 3, 2, 1] as $lvlKey)
                @php
                    $count = (int) $activityGroupsByLevel[$lvlKey]['count'];
                @endphp
                <span class="inline-flex items-center gap-1.5">
                    <span class="size-2 rounded-full {{ $levelUi[$lvlKey]['bar'] }}"></span>
                    {{ $levelUi[$lvlKey]['short'] }}
                    <strong class="font-semibold tabular-nums text-slate-900">{{ $count }}</strong>
                    @if ($totalVolcanoes > 0)
                        <span class="tabular-nums text-slate-400">({{ round($count / $totalVolcanoes * 100) }}%)</span>
                    @endif
                </span>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
        {{-- Pemilih Level (samping di desktop, 2x2 di HP) --}}
        <div role="tablist" aria-label="{{ __('Pilih tingkat aktivitas') }}" class="grid grid-cols-2 gap-2 lg:w-60 lg:shrink-0 lg:grid-cols-1">
            @foreach ([4, 3, 2, 1] as $lvlKey)
                @php
                    $meta = $activityLevelMeta[$lvlKey];
                    $group = $activityGroupsByLevel[$lvlKey];
                @endphp
                <button
                    type="button"
                    role="tab"
                    data-activity-tab="{{ $lvlKey }}"
                    aria-selected="{{ $lvlKey === $defaultLevel ? 'true' : 'false' }}"
                    class="group flex min-w-0 items-center gap-3 rounded-2xl bg-slate-50 p-3 text-left transition-all duration-200 cursor-pointer hover:bg-slate-100 aria-selected:bg-slate-900 aria-selected:text-white aria-selected:shadow-md"
                >
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl text-lg font-bold tabular-nums {{ $levelUi[$lvlKey]['tile'] }}">
                        {{ $group['count'] }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-slate-900 group-aria-selected:text-white">{{ $levelUi[$lvlKey]['short'] }}</span>
                        <span class="block truncate text-[11px] text-slate-500 group-aria-selected:text-slate-300">Level {{ ['', 'I', 'II', 'III', 'IV'][$lvlKey] }}</span>
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Panel Daftar Gunung Api per Level --}}
        <div class="min-w-0 flex-1">
            @foreach ([4, 3, 2, 1] as $lvlKey)
                @php
                    $meta = $activityLevelMeta[$lvlKey];
                    $group = $activityGroupsByLevel[$lvlKey];
                @endphp
                <div
                    data-activity-panel="{{ $lvlKey }}"
                    role="tabpanel"
                    @class(['space-y-4', 'hidden' => $lvlKey !== $defaultLevel])
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">
                            {{ __('Data Aktivitas Gunung Api') }} {{ $meta['label'] }}
                        </h2>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold tabular-nums text-slate-700">
                            {{ $group['count'] }} {{ __('gunung') }}
                        </span>
                    </div>

                    <div class="flex items-start gap-2.5 rounded-2xl px-4 py-3 text-xs sm:text-sm leading-relaxed {{ $levelUi[$lvlKey]['alert'] }}">
                        <svg class="mt-0.5 size-4 shrink-0 {{ $levelUi[$lvlKey]['icon'] }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M12 9v4m0 4h.01" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <p>{{ $meta['description'] }}</p>
                    </div>

                    {{-- Search & Sort --}}
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative min-w-0 flex-1">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                            </svg>
                            <input
                                type="search"
                                data-activity-search="{{ $lvlKey }}"
                                placeholder="{{ __('Cari nama gunung atau provinsi...') }}"
                                aria-label="{{ __('Cari gunung api') }}"
                                class="w-full rounded-xl bg-slate-100 py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-slate-50 focus:ring-2 focus:ring-slate-900/15 focus:outline-none transition"
                            />
                        </div>

                        <div class="relative shrink-0" data-activity-sort-wrapper="{{ $lvlKey }}">
                            <button
                                type="button"
                                data-activity-sort="{{ $lvlKey }}"
                                data-sort-value="newest"
                                aria-expanded="false"
                                aria-haspopup="listbox"
                                aria-controls="activity-sort-menu-{{ $lvlKey }}"
                                aria-label="{{ __('Urutkan gunung api') }}"
                                class="flex w-full items-center justify-between gap-2.5 rounded-xl bg-slate-100 px-3.5 py-2.5 text-sm font-medium text-slate-800 transition cursor-pointer hover:bg-slate-200/70 focus:outline-none focus:ring-2 focus:ring-slate-900/15 sm:w-44"
                            >
                                <span class="flex min-w-0 items-center gap-2">
                                    <svg class="size-4 shrink-0 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M3 6h18M6 12h12M10 18h4" stroke-linecap="round" />
                                    </svg>
                                    <span data-sort-label class="truncate">{{ __('Terbaru') }}</span>
                                </span>
                                <svg data-sort-chevron class="size-4 shrink-0 text-slate-500 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                            <div
                                id="activity-sort-menu-{{ $lvlKey }}"
                                role="listbox"
                                data-activity-sort-menu
                                class="hidden absolute right-0 top-full z-50 mt-2 w-full rounded-2xl bg-white p-1.5 shadow-xl shadow-slate-900/12 ring-1 ring-slate-900/5 sm:w-56"
                            >
                                <div class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Urutkan Daftar') }}</div>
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
                                                'bg-slate-100 text-slate-950' => $isSelected,
                                                'text-slate-600 hover:bg-slate-50 hover:text-slate-950' => ! $isSelected,
                                            ])
                                        >
                                            <span class="min-w-0">
                                                <span class="block truncate font-semibold text-slate-900">{{ __($opt['label']) }}</span>
                                                <span class="block truncate text-[10px] text-slate-500">{{ __($opt['hint']) }}</span>
                                            </span>
                                            <svg data-sort-check @class(['size-4 shrink-0 text-emerald-600 transition-opacity', 'opacity-0' => ! $isSelected]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Daftar Baris (langsung di atas kanvas putih, tanpa border) --}}
                    @if (count($group['volcanoes']) === 0)
                        <div class="rounded-2xl bg-slate-50 px-4 py-10 text-center">
                            <p class="text-sm font-semibold text-slate-700">
                                {{ __('Saat ini tidak ada gunung api pada status') }} {{ $meta['label'] }}.
                            </p>
                            <p class="mt-1 text-xs text-slate-500">{{ __('Itu kabar baik — pilih level lain untuk melihat gunung api lainnya.') }}</p>
                        </div>
                    @else
                        <div>
                            <div class="hidden grid-cols-[minmax(0,1fr)_7rem_7.5rem_4.5rem] gap-3 px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:grid">
                                <span>{{ __('Gunung Api') }}</span>
                                <span>{{ __('Ketinggian') }}</span>
                                <span>{{ __('Status Sejak') }}</span>
                                <span class="text-right">&nbsp;</span>
                            </div>

                            <div data-activity-list="{{ $lvlKey }}" class="flex flex-col gap-1">
                                @foreach ($group['volcanoes'] as $v)
                                    @php
                                        $vName = is_array($v) ? ($v['name'] ?? '') : (string) $v;
                                        $vDate = is_array($v) ? ($v['date'] ?? null) : null;
                                        $vRegion = is_array($v) ? ($v['region'] ?? null) : null;
                                        $vElev = is_array($v) ? ($v['elevation_m'] ?? null) : null;
                                        $payload = [
                                            'code' => is_array($v) ? ($v['code'] ?? '') : '',
                                            'name' => $vName,
                                            'region' => $vRegion,
                                            'elevation_m' => $vElev,
                                            'latitude' => is_array($v) ? ($v['latitude'] ?? null) : null,
                                            'longitude' => is_array($v) ? ($v['longitude'] ?? null) : null,
                                            'status' => $meta['label'],
                                            'level' => $lvlKey,
                                            'datetime' => $vDate,
                                            'section' => $activeSection,
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        data-gunung-detail-trigger
                                        data-activity-item
                                        data-search-text="{{ strtolower(trim($vName.' '.($vRegion ?? '').' '.(is_array($v) ? ($v['code'] ?? '') : ''))) }}"
                                        data-sort-name="{{ strtolower($vName) }}"
                                        data-sort-date="{{ $vDate ?? '' }}"
                                        data-volcano-payload='@json($payload)'
                                        class="group grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-2xl px-3 py-3 text-left transition cursor-pointer hover:bg-slate-50 sm:grid-cols-[minmax(0,1fr)_7rem_7.5rem_4.5rem]"
                                    >
                                        <span class="flex min-w-0 items-center gap-3">
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $levelUi[$lvlKey]['tile'] }}">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z" /></svg>
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-semibold text-slate-900">{{ $vName }}</span>
                                                <span class="block truncate text-xs text-slate-500">
                                                    {{ $vRegion ?: __('Indonesia') }}
                                                    @if ($vDate)
                                                        <span class="sm:hidden">• {{ $vDate }}</span>
                                                    @endif
                                                </span>
                                            </span>
                                        </span>

                                        <span class="hidden text-xs tabular-nums text-slate-600 sm:block">
                                            {{ $vElev ? number_format((int) $vElev, 0, ',', '.').' mdpl' : '—' }}
                                        </span>
                                        <span class="hidden text-xs tabular-nums text-slate-600 sm:block">
                                            @if ($vDate)
                                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $vDate }}</span>
                                            @else
                                                —
                                            @endif
                                        </span>
                                        <span class="text-right text-xs font-semibold text-emerald-600 transition-transform group-hover:translate-x-0.5">
                                            {{ __('Detail') }} &rarr;
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div
                            data-activity-empty="{{ $lvlKey }}"
                            class="hidden rounded-2xl bg-slate-50 px-4 py-6 text-center text-xs text-slate-500"
                        >
                            {{ __('Tidak ditemukan gunung api yang sesuai dengan kata kunci pencarian.') }}
                        </div>

                        <nav
                            data-activity-pagination="{{ $lvlKey }}"
                            aria-label="{{ __('Navigasi halaman gunung api') }}"
                            class="hidden flex-wrap items-center justify-between gap-2.5 pt-2"
                        ></nav>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
