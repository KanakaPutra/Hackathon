@php
    $pvmbgLevels = [
        [
            'level' => 4,
            'code' => 'Level IV',
            'label' => 'Awas',
            'hint' => 'Segera evakuasi dari zona bahaya',
            'cardClass' => 'border-red-500/35 bg-red-500/12 hover:border-red-400/60 hover:bg-red-500/18',
            'dotClass' => 'bg-red-500',
            'badgeClass' => 'text-red-300',
        ],
        [
            'level' => 3,
            'code' => 'Level III',
            'label' => 'Siaga',
            'hint' => 'Siapkan tas siaga & pantau arahan',
            'cardClass' => 'border-orange-500/35 bg-orange-500/12 hover:border-orange-400/60 hover:bg-orange-500/18',
            'dotClass' => 'bg-orange-400',
            'badgeClass' => 'text-orange-300',
        ],
        [
            'level' => 2,
            'code' => 'Level II',
            'label' => 'Waspada',
            'hint' => 'Jauhi radius larangan kawah',
            'cardClass' => 'border-amber-400/35 bg-amber-400/12 hover:border-amber-300/60 hover:bg-amber-400/18',
            'dotClass' => 'bg-amber-300',
            'badgeClass' => 'text-amber-300',
        ],
        [
            'level' => 1,
            'code' => 'Level I',
            'label' => 'Normal',
            'hint' => 'Aktivitas dasar stabil & aman',
            'cardClass' => 'border-emerald-500/35 bg-emerald-500/12 hover:border-emerald-400/60 hover:bg-emerald-500/18',
            'dotClass' => 'bg-emerald-400',
            'badgeClass' => 'text-emerald-300',
        ],
    ];

    $initialVolcanoes = array_slice(config('magma.volcano_coordinates', []), 0, 8);
@endphp

<section
    data-volcano-status-board
    aria-label="{{ __('Status Gunung Api Indonesia (4 Level PVMBG)') }}"
    {{ $attributes->merge([
        'class' => 'liquid-glass relative mt-3 sm:mt-4 flex flex-col gap-4 rounded-3xl p-4 sm:p-6',
    ]) }}
>
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-white">
                    {{ __('Perubahan Tingkat Aktivitas') }}
                </h2>
                <span class="rounded-full border border-white/15 bg-white/8 px-2.5 py-0.5 text-[11px] font-medium text-zinc-300">
                    {{ __('Status Gunung Api Indonesia') }}
                </span>
                <span
                    data-board-api-badge
                    class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium text-zinc-200"
                >
                    <span data-board-api-dot class="size-1.5 rounded-full bg-amber-400"></span>
                    <span data-board-api-label>{{ __('Menunggu API Resmi MAGMA') }}</span>
                </span>
            </div>
            <p class="mt-1 text-xs text-zinc-400">
                {{ __('Ketuk level untuk menyaring, atau ketuk nama gunung untuk langsung mengarahkan peta ke kawah.') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                data-board-clear-filter
                class="hidden liquid-glass-pill rounded-full px-3 py-1.5 text-[11px] font-medium text-zinc-200 hover:bg-white/12 hover:text-white transition cursor-pointer"
            >
                {{ __('Semua Level') }}
            </button>
            <a
                href="{{ route('gunung-api') }}"
                wire:navigate
                class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[11px] font-semibold text-emerald-300 hover:bg-white/12 hover:text-emerald-200 transition whitespace-nowrap"
            >
                <span>{{ __('Halaman Gunung Api') }}</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>

    {{-- 4 PVMBG Status Level Filter Cards --}}
    <div class="grid min-w-0 grid-cols-2 gap-2.5 lg:grid-cols-4">
        @foreach ($pvmbgLevels as $item)
            <button
                type="button"
                data-board-level-filter="{{ $item['level'] }}"
                aria-pressed="false"
                class="group flex min-w-0 flex-col justify-between gap-2.5 rounded-2xl border p-3.5 text-left transition-all duration-200 cursor-pointer {{ $item['cardClass'] }}"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide {{ $item['badgeClass'] }}">
                        <span class="size-2 shrink-0 rounded-full {{ $item['dotClass'] }}"></span>
                        <span>{{ $item['code'] }}</span>
                    </span>
                    <span
                        data-level-count="{{ $item['level'] }}"
                        class="text-xl sm:text-2xl font-bold leading-none text-white tabular-nums"
                    >
                        &mdash;
                    </span>
                </div>

                <div>
                    <div class="text-sm font-bold text-white">{{ $item['label'] }}</div>
                    <p class="mt-0.5 text-[11px] leading-snug text-zinc-300/90">
                        {{ $item['hint'] }}
                    </p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- Plain-Language Guidance + Quick Search Toolbar --}}
    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
        <div
            data-board-guidance
            class="flex flex-1 min-w-0 items-center gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/50 px-3.5 py-2.5 text-xs text-zinc-200"
        >
            <span data-board-guidance-dot class="size-2 shrink-0 rounded-full bg-emerald-400"></span>
            <span data-board-list-caption class="leading-snug">
                {{ __('Menampilkan prioritas gunung api dari level tertinggi & terdekat dari lokasi Anda.') }}
            </span>
        </div>

        <div class="relative w-full sm:w-64 shrink-0">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="m20 20-3.5-3.5" stroke-linecap="round" />
            </svg>
            <input
                type="search"
                data-board-search
                placeholder="{{ __('Cari gunung atau provinsi...') }}"
                aria-label="{{ __('Cari gunung api di dashboard') }}"
                class="w-full rounded-2xl border border-white/12 bg-zinc-950/65 py-2.5 pl-10 pr-3.5 text-xs text-white placeholder:text-zinc-400 focus:border-emerald-400/60 focus:ring-2 focus:ring-emerald-400/20 focus:outline-none transition"
            />
        </div>
    </div>

    {{-- Volcano Cards Grid (max 8 per page with numbered pagination) --}}
    <div
        data-board-volcano-list
        class="grid min-w-0 grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4"
    >
        @foreach ($initialVolcanoes as $volcano)
            <button
                type="button"
                data-focus-volcano
                data-slug="{{ $volcano['slug'] }}"
                data-name="{{ $volcano['name'] }}"
                data-region="{{ $volcano['region'] }}"
                data-lat="{{ $volcano['latitude'] }}"
                data-lon="{{ $volcano['longitude'] }}"
                class="group flex min-w-0 flex-col justify-between gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/45 p-3.5 text-left hover:border-emerald-400/45 hover:bg-white/10 transition cursor-pointer"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="size-2 shrink-0 rounded-full bg-amber-400/80"></span>
                            <span class="truncate text-sm font-bold text-white">{{ $volcano['name'] }}</span>
                        </div>
                        <div class="mt-0.5 truncate text-[11px] text-zinc-400">{{ $volcano['region'] }}</div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 border-t border-white/8 pt-2 text-[11px]">
                    <span class="rounded-full border border-white/12 bg-white/8 px-2 py-0.5 font-medium text-zinc-300">
                        {{ __('Pantauan') }}
                    </span>
                    <span class="inline-flex items-center gap-1 font-semibold text-emerald-300 group-hover:translate-x-0.5 transition-transform">
                        <span>{{ __('Peta') }}</span>
                        <span aria-hidden="true">&rarr;</span>
                    </span>
                </div>
            </button>
        @endforeach
    </div>

    {{-- Numbered Pagination Footer --}}
    <nav
        data-board-pagination
        aria-label="{{ __('Navigasi halaman gunung api dashboard') }}"
        class="hidden flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3"
    ></nav>
</section>
