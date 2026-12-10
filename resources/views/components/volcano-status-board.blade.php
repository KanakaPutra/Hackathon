@php
    $pvmbgLevels = [
        [
            'level' => 4,
            'code' => 'Level IV',
            'label' => 'Awas',
            'hint' => 'Evakuasi segera dari zona bahaya',
            'cardClass' => 'border-red-500/30 bg-red-500/12 hover:border-red-400/50 hover:bg-red-500/18',
            'dotClass' => 'bg-red-500',
            'badgeClass' => 'text-red-300',
        ],
        [
            'level' => 3,
            'code' => 'Level III',
            'label' => 'Siaga',
            'hint' => 'Siapkan tas siaga & pantau arahan',
            'cardClass' => 'border-orange-500/30 bg-orange-500/12 hover:border-orange-400/50 hover:bg-orange-500/18',
            'dotClass' => 'bg-orange-400',
            'badgeClass' => 'text-orange-300',
        ],
        [
            'level' => 2,
            'code' => 'Level II',
            'label' => 'Waspada',
            'hint' => 'Jauhi radius kawah yang dilarang',
            'cardClass' => 'border-amber-400/30 bg-amber-400/12 hover:border-amber-300/50 hover:bg-amber-400/18',
            'dotClass' => 'bg-amber-300',
            'badgeClass' => 'text-amber-300',
        ],
        [
            'level' => 1,
            'code' => 'Level I',
            'label' => 'Normal',
            'hint' => 'Aktivitas dasar normal',
            'cardClass' => 'border-emerald-500/30 bg-emerald-500/12 hover:border-emerald-400/50 hover:bg-emerald-500/18',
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
        'class' => 'liquid-glass relative mt-3 sm:mt-4 flex flex-col gap-4 rounded-3xl p-4 sm:p-5',
    ]) }}
>
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-2.5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm sm:text-base font-semibold tracking-tight text-white">
                    {{ __('Status Gunung Api Indonesia') }}
                </h2>
                <span
                    data-board-api-badge
                    class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium text-zinc-200"
                >
                    <span data-board-api-dot class="size-1.5 rounded-full bg-amber-400"></span>
                    <span data-board-api-label>{{ __('Menunggu API Resmi MAGMA') }}</span>
                </span>
            </div>
            <p class="mt-0.5 text-xs text-zinc-400">
                {{ __('Ringkasan 4 tingkat aktivitas PVMBG. Ketuk gunung api untuk langsung mengarahkan peta ke lokasi kawah.') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                data-board-clear-filter
                class="hidden liquid-glass-pill rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200 hover:bg-white/12 hover:text-white transition cursor-pointer"
            >
                {{ __('Tampilkan Semua') }}
            </button>
            <a
                href="{{ route('gunung-api') }}"
                wire:navigate
                class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-[11px] font-medium text-emerald-300 hover:bg-white/10 hover:text-emerald-200 transition whitespace-nowrap"
            >
                <span>{{ __('Detail Gunung Api') }}</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>

    {{-- 4 PVMBG Status Level Summary Cards --}}
    <div class="grid min-w-0 grid-cols-2 gap-2 sm:gap-2.5 lg:grid-cols-4">
        @foreach ($pvmbgLevels as $item)
            <button
                type="button"
                data-board-level-filter="{{ $item['level'] }}"
                aria-pressed="false"
                class="group flex min-w-0 flex-col justify-between gap-2 rounded-2xl border p-3 text-left transition cursor-pointer {{ $item['cardClass'] }}"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide {{ $item['badgeClass'] }}">
                        <span class="size-2 shrink-0 rounded-full {{ $item['dotClass'] }}"></span>
                        <span>{{ $item['code'] }}</span>
                    </span>
                    <span
                        data-level-count="{{ $item['level'] }}"
                        class="text-lg sm:text-xl font-bold leading-none text-white tabular-nums"
                    >
                        &mdash;
                    </span>
                </div>

                <div>
                    <div class="text-xs font-semibold text-white">{{ $item['label'] }}</div>
                    <p class="mt-0.5 text-[11px] leading-snug text-zinc-300/90">
                        {{ $item['hint'] }}
                    </p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- Quick-Jump Volcano List (Click to flyTo on main Leaflet map) --}}
    <div class="flex flex-col gap-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-[11px] font-medium text-zinc-400" data-board-list-caption>
                {{ __('Pantauan gunung api terdekat dari lokasi Anda — ketuk untuk melihat di peta:') }}
            </div>

            <button
                type="button"
                data-board-toggle-all
                aria-expanded="false"
                class="text-[11px] font-medium text-emerald-400 hover:text-emerald-300 transition cursor-pointer"
            >
                {{ __('Lihat semua (16)') }}
            </button>
        </div>

        <div
            data-board-volcano-list
            class="grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4"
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
                    class="group flex min-w-0 items-center justify-between gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/40 px-3 py-2.5 text-left hover:border-emerald-400/40 hover:bg-white/10 transition cursor-pointer"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="size-2 shrink-0 rounded-full bg-amber-400/80"></span>
                            <span class="truncate text-xs font-semibold text-white">{{ $volcano['name'] }}</span>
                        </div>
                        <div class="mt-0.5 truncate text-[11px] text-zinc-400">{{ $volcano['region'] }}</div>
                    </div>
                    <span class="flex shrink-0 items-center gap-1 text-[11px] font-medium text-emerald-300">
                        <span>{{ __('Peta') }}</span>
                        <svg class="size-3.5 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" stroke-linecap="round" stroke-linejoin="round" />
                            <circle cx="12" cy="11" r="2" />
                        </svg>
                    </span>
                </button>
            @endforeach
        </div>
    </div>
</section>
