@php
    $activeSection = $activeSection ?? (request()->string('bagian')->toString() ?: 'Gempabumi Terkini');
    $sections = [
        'Gempabumi Terkini',
        'Kajian Kejadian',
        'Peta Guncangan & Tsunami',
    ];
    $connected = (bool) ($magmaData['connected'] ?? false);
    $items = is_array($magmaData['items'] ?? null) ? $magmaData['items'] : [];
    $totalReports = count($items);

    $sortOptions = [
        ['value' => 'newest', 'label' => 'Terbaru', 'hint' => 'Kajian kejadian terbaru'],
        ['value' => 'oldest', 'label' => 'Terlama', 'hint' => 'Kajian kejadian terlama'],
        ['value' => 'name_asc', 'label' => 'Judul A–Z', 'hint' => 'Urutan abjad naik'],
        ['value' => 'name_desc', 'label' => 'Judul Z–A', 'hint' => 'Urutan abjad turun'],
    ];

    $safetyGuides = [
        [
            'title' => 'Drop, Cover & Hold On',
            'desc' => 'Saat guncangan kuat, berlindung di bawah meja kokoh, lindungi kepala & leher, jauhi kaca.',
            'bg' => 'bg-rose-50',
            'badge' => 'bg-rose-600 text-white',
            'titleColor' => 'text-rose-900',
        ],
        [
            'title' => 'Aturan 20-20-20 Tsunami',
            'desc' => 'Gempa kuat > 20 detik di pesisir: segera evakuasi dalam 20 menit ke tempat tinggi ≥ 20 meter.',
            'bg' => 'bg-orange-50',
            'badge' => 'bg-orange-500 text-white',
            'titleColor' => 'text-orange-900',
        ],
        [
            'title' => 'Waspada Gempa Susulan',
            'desc' => 'Keluar lewat tangga darurat, hindari lift, bangunan retak, serta tiang listrik yang miring.',
            'bg' => 'bg-sky-50',
            'badge' => 'bg-sky-600 text-white',
            'titleColor' => 'text-sky-900',
        ],
    ];
@endphp

<x-layouts::app :title="__('Gempa Bumi & Tsunami')">
    <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-6 py-2">
        {{-- Unified Header (langsung di atas latar putih, tanpa kotak/border) --}}
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-medium text-slate-700">
                    <span class="size-1.5 rounded-full {{ $connected ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    {{ $connected ? __('MAGMA Live • Seismologi & Tsunami') : __('Seismologi & Peringatan Dini') }}
                </span>

                <a
                    href="{{ route('home') }}"
                    wire:navigate
                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                >
                    <span>{{ __('Lihat di Peta') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <h1 class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                {{ __('Gempa Bumi & Tsunami') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 max-w-3xl text-xs sm:text-sm text-slate-500">
                {{ __('Kajian geologi kejadian gempabumi dan potensi tsunami resmi dari MAGMA Indonesia, PVMBG. Ketuk laporan untuk membaca kajian lengkap.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('gempa-bumi-tsunami', ['bagian' => $section]) }}"
                        wire:navigate
                        @class([
                            'rounded-full px-3.5 py-1.5 text-xs font-medium transition',
                            'bg-slate-900 text-white' => $activeSection === $section,
                            'bg-slate-100 text-slate-600 hover:bg-slate-200/80 hover:text-slate-900' => $activeSection !== $section,
                        ])
                    >
                        {{ $section }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- 3 Protokol Cepat Gempa & Tsunami --}}
        <div class="grid min-w-0 gap-3 sm:grid-cols-3">
            @foreach ($safetyGuides as $idx => $guide)
                <div class="flex items-start gap-3 rounded-2xl p-4 {{ $guide['bg'] }}">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl text-xs font-bold tabular-nums {{ $guide['badge'] }}">
                        0{{ $idx + 1 }}
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-bold {{ $guide['titleColor'] }}">{{ __($guide['title']) }}</div>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-600">{{ __($guide['desc']) }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Daftar Kajian Gempa Bumi & Tsunami --}}
        <div class="relative z-20 flex-1 space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        {{ __('Kajian Resmi PVMBG') }}
                    </div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-bold tabular-nums text-slate-900">{{ $totalReports }}</span>
                        <span class="text-sm text-slate-500">
                            {{ __('kajian kejadian gempabumi & tsunami') }}
                        </span>
                    </div>
                </div>
            </div>

            @if (! $connected || $totalReports === 0)
                <div class="flex flex-col items-center justify-center gap-2 rounded-2xl bg-rose-50 px-5 py-10 text-center">
                    <span class="size-2.5 rounded-full bg-rose-500"></span>
                    <p class="text-sm font-semibold text-slate-900">{{ __('Kajian gempabumi sedang disinkronkan') }}</p>
                    <p class="max-w-md text-xs leading-relaxed text-slate-600">
                        {{ __('Jika merasakan gempa kuat >20 detik di wilayah pesisir, segera menjauh dari pantai menuju tempat tinggi minimal 20 meter.') }}
                    </p>
                </div>
            @else
                {{-- Toolbar Pencarian & Urutan --}}
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="relative min-w-0 flex-1">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                        </svg>
                        <input
                            type="search"
                            data-activity-search="eq"
                            placeholder="{{ __('Cari wilayah, magnitudo, atau judul kajian gempa...') }}"
                            aria-label="{{ __('Cari kajian gempa bumi dan tsunami') }}"
                            class="w-full rounded-xl bg-slate-100 py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-slate-50 focus:ring-2 focus:ring-slate-900/15 focus:outline-none transition"
                        />
                    </div>

                    <div class="relative shrink-0" data-activity-sort-wrapper="eq">
                        <button
                            type="button"
                            data-activity-sort="eq"
                            data-sort-value="newest"
                            aria-expanded="false"
                            aria-haspopup="listbox"
                            aria-controls="activity-sort-menu-eq"
                            aria-label="{{ __('Urutkan kajian gempa bumi') }}"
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
                            id="activity-sort-menu-eq"
                            role="listbox"
                            data-activity-sort-menu
                            class="hidden absolute right-0 top-full z-50 mt-2 w-full rounded-2xl bg-white p-1.5 shadow-xl shadow-slate-900/12 ring-1 ring-slate-900/5 sm:w-56"
                        >
                            <div class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                {{ __('Urutkan Kajian') }}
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

                {{-- Daftar Baris Kajian (borderless di atas kanvas putih) --}}
                <div>
                    <div class="hidden grid-cols-[minmax(0,1fr)_9.5rem_5rem] gap-4 px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:grid">
                        <span>{{ __('Kajian Kejadian') }}</span>
                        <span>{{ __('Waktu Laporan') }}</span>
                        <span class="text-right">&nbsp;</span>
                    </div>

                    <div data-activity-list="eq" class="flex flex-col gap-1.5">
                        @foreach ($items as $item)
                            @php
                                $magText = isset($item['magnitude']) && is_numeric($item['magnitude'])
                                    ? 'M '.number_format((float) $item['magnitude'], 1)
                                    : null;
                                $regionLabel = trim(implode(' • ', array_filter([
                                    $magText,
                                    $item['region'] ?? '',
                                ])));
                                $reportPayload = [
                                    'title' => $item['title'] ?? 'Kajian Gempa Bumi',
                                    'region' => $regionLabel !== '' ? $regionLabel : 'Indonesia',
                                    'datetime' => $item['datetime'] ?? '',
                                    'reporter' => $item['reporter'] ?? '',
                                    'summary' => $item['summary'] ?? '',
                                    'category' => 'Gempa Bumi & Tsunami • '.$activeSection,
                                    'safety_tip' => 'Jika merasakan gempa kuat lebih dari 20 detik di wilayah pesisir, segera menjauh dari pantai menuju dataran tinggi minimal 20 meter tanpa menunggu sirine.',
                                ];
                            @endphp
                            <button
                                type="button"
                                data-report-detail-trigger
                                data-activity-item
                                data-search-text="{{ strtolower(trim(($item['title'] ?? '').' '.($item['region'] ?? '').' '.($item['summary'] ?? ''))) }}"
                                data-sort-name="{{ strtolower((string) ($item['title'] ?? '')) }}"
                                data-sort-date="{{ $item['sort_date'] ?? ($item['datetime'] ?? '') }}"
                                data-report-payload='@json($reportPayload)'
                                class="group grid w-full grid-cols-[minmax(0,1fr)_auto] items-start gap-3 rounded-2xl bg-slate-50/70 px-3.5 py-3.5 text-left transition cursor-pointer hover:bg-slate-100 sm:grid-cols-[minmax(0,1fr)_9.5rem_5rem] sm:items-center"
                            >
                                <span class="flex min-w-0 items-start gap-3">
                                    <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-rose-600 text-white">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M2 12h4l2.5-6 4 12 3-8 2 2H22" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold leading-snug text-slate-900">{{ $item['title'] }}</span>
                                        <span class="mt-0.5 block truncate text-xs font-medium text-rose-700">
                                            {{ $regionLabel !== '' ? $regionLabel : __('Kajian Geologi PVMBG') }}
                                            @if (! empty($item['datetime']))
                                                <span class="font-normal text-slate-400 sm:hidden">• {{ $item['datetime'] }}</span>
                                            @endif
                                        </span>
                                        @if (! empty($item['summary']))
                                            <span class="mt-1 line-clamp-2 block text-xs leading-relaxed text-slate-500">
                                                {{ \Illuminate\Support\Str::limit($item['summary'], 180) }}
                                            </span>
                                        @endif
                                    </span>
                                </span>

                                <span class="hidden text-xs tabular-nums text-slate-600 sm:block">
                                    @if (! empty($item['datetime']))
                                        <span class="inline-block rounded-lg bg-white px-2.5 py-1 font-medium text-slate-700">{{ $item['datetime'] }}</span>
                                    @else
                                        —
                                    @endif
                                </span>

                                <span class="self-center text-right text-xs font-semibold text-emerald-600 transition-transform group-hover:translate-x-0.5">
                                    {{ __('Detail') }} &rarr;
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div
                    data-activity-empty="eq"
                    class="hidden rounded-2xl bg-slate-50 px-4 py-8 text-center text-xs text-slate-500"
                >
                    {{ __('Tidak ditemukan kajian gempa bumi yang sesuai dengan kata kunci pencarian.') }}
                </div>

                <nav
                    data-activity-pagination="eq"
                    aria-label="{{ __('Navigasi halaman gempa bumi dan tsunami') }}"
                    class="hidden flex-wrap items-center justify-between gap-2.5 pt-2"
                ></nav>
            @endif
        </div>
    </div>

    {{-- Modal Detail Kajian Gempa Bumi & Tsunami --}}
    <div
        data-report-detail-modal
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="report-modal-title"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6"
    >
        <div data-report-modal-backdrop class="fixed inset-0 bg-slate-950/65 backdrop-blur-xs"></div>

        <div class="liquid-glass relative z-10 flex max-h-[86dvh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-zinc-950/95 shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-white/10 px-5 py-4">
                <div class="min-w-0 flex-1">
                    <span data-report-modal-category class="inline-flex items-center rounded-full bg-rose-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-rose-300">
                        {{ __('Gempa Bumi & Tsunami') }}
                    </span>
                    <h2 id="report-modal-title" data-report-modal-title class="mt-2 text-base sm:text-lg font-bold leading-snug text-white">
                        --
                    </h2>
                    <p data-report-modal-meta class="mt-1 text-xs text-zinc-400">--</p>
                </div>

                <button
                    type="button"
                    data-report-modal-close
                    aria-label="{{ __('Tutup detail kajian') }}"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-zinc-300 hover:bg-white/20 hover:text-white transition cursor-pointer"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                <div class="rounded-2xl bg-white/6 p-4">
                    <div class="text-xs font-semibold text-emerald-300">{{ __('Kajian Geologi & Ringkasan Kejadian') }}</div>
                    <p data-report-modal-summary class="mt-1.5 whitespace-pre-line text-xs sm:text-sm leading-relaxed text-zinc-200">--</p>
                </div>

                <div data-report-modal-tip-box class="rounded-2xl bg-rose-500/15 p-4">
                    <div class="text-xs font-semibold text-rose-300">{{ __('Langkah Keselamatan Cepat') }}</div>
                    <p data-report-modal-tip class="mt-1 text-xs leading-relaxed text-zinc-200"></p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-white/10 px-5 py-3">
                <span data-report-modal-reporter class="text-xs text-zinc-400"></span>
                <button
                    type="button"
                    data-report-modal-close
                    class="rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-zinc-950 hover:bg-zinc-200 transition cursor-pointer"
                >
                    {{ __('Tutup') }}
                </button>
            </div>
        </div>
    </div>
</x-layouts::app>
