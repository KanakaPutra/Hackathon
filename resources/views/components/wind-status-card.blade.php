<section
    data-wind-card
    aria-label="{{ __('Wind Status') }}"
    {{ $attributes->merge([
        'class' => 'liquid-glass relative flex flex-col justify-between gap-3.5 sm:gap-4 rounded-3xl p-4 sm:p-5',
    ]) }}
>
    {{-- Header --}}
    <div class="flex items-start justify-between gap-2.5 sm:gap-3">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm sm:text-base font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ __('Wind Status') }}
                </h2>
                <span
                    data-wind-badge
                    class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:text-zinc-300"
                >
                    <span data-wind-badge-dot class="size-1.5 rounded-full bg-zinc-400"></span>
                    <span data-wind-source>{{ __('Memuat...') }}</span>
                </span>
            </div>

            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('Wind speed and direction.') }}
            </p>

            <div class="mt-1.5 flex items-center gap-1 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                <svg class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="12" cy="11" r="2" />
                </svg>
                <span data-wind-location class="truncate">{{ __('Mendeteksi lokasi Anda...') }}</span>
            </div>
        </div>

        {{-- Action Menu Button (...) --}}
        <div class="relative shrink-0" data-wind-popover>
            <button
                type="button"
                data-wind-menu-toggle
                aria-expanded="false"
                aria-label="{{ __('Wind status options') }}"
                class="liquid-glass-pill inline-flex size-8 items-center justify-center rounded-full text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white cursor-pointer"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <circle cx="6" cy="12" r="1.6" />
                    <circle cx="12" cy="12" r="1.6" />
                    <circle cx="18" cy="12" r="1.6" />
                </svg>
            </button>

            <div
                data-wind-menu
                class="hidden absolute right-0 mt-2 w-64 rounded-2xl border border-white/60 bg-white/95 dark:border-white/10 dark:bg-zinc-900/95 backdrop-blur-xl p-2.5 shadow-lg z-30"
            >
                <button
                    type="button"
                    data-wind-use-gps
                    class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 cursor-pointer"
                >
                    <svg class="size-3.5 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="3" />
                        <path d="M12 2v3m0 14v3M2 12h3m14 0h3" stroke-linecap="round" />
                        <circle cx="12" cy="12" r="7" />
                    </svg>
                    <span>{{ __('Gunakan Lokasi GPS Saya') }}</span>
                </button>

                <button
                    type="button"
                    data-wind-refresh
                    class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 cursor-pointer"
                >
                    <svg class="size-3.5 text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-2.64-6.36" stroke-linecap="round" />
                        <path d="M21 3v6h-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>{{ __('Muat Ulang Data Angin') }}</span>
                </button>

                <div class="my-1.5 border-t border-zinc-100 dark:border-zinc-800"></div>

                <div class="px-1 py-1">
                    <label class="block text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                        {{ __('Cari Lokasi Manual') }}
                    </label>
                    <div class="mt-1 flex items-center gap-1.5">
                        <input
                            type="search"
                            data-wind-city-input
                            placeholder="{{ __('Mis. Jakarta, Bandung...') }}"
                            class="w-full rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-xs text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                        />
                        <button
                            type="button"
                            data-wind-city-search-btn
                            class="shrink-0 rounded-lg bg-zinc-950 px-2.5 py-1.5 text-xs font-medium text-white hover:opacity-90 dark:bg-white dark:text-zinc-950 cursor-pointer"
                        >
                            {{ __('Cari') }}
                        </button>
                    </div>
                    <div data-wind-city-results class="mt-1.5 flex flex-col gap-1"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Body: Speed Readout (Left) + Compass Dial (Right) --}}
    <div class="flex items-center justify-between gap-3 sm:gap-4 py-0.5">
        <div class="min-w-0 flex-1">
            <div class="flex items-baseline gap-1.5">
                <span data-wind-speed class="text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950 dark:text-white tabular-nums">
                    --
                </span>
                <span class="text-xs sm:text-sm font-medium text-zinc-500 dark:text-zinc-400">km/h</span>
            </div>

            <div class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs">
                <span data-wind-delta class="inline-flex items-center gap-0.5 font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">
                    --
                </span>
                <span class="text-zinc-500 dark:text-zinc-400">{{ __('Than last hour') }}</span>
            </div>

            <div class="mt-2 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-0.5 sm:gap-x-2 text-[11px] text-zinc-500 dark:text-zinc-400">
                <span>{{ __('Hembusan:') }} <strong data-wind-gusts class="font-semibold text-zinc-700 dark:text-zinc-200">--</strong></span>
                <span class="hidden sm:inline" aria-hidden="true">•</span>
                <span>{{ __('Arah:') }} <strong data-wind-direction class="font-semibold text-zinc-700 dark:text-zinc-200">--</strong></span>
            </div>
        </div>

        {{-- Compass Dial --}}
        <div class="relative flex size-28 sm:size-36 shrink-0 items-center justify-center">
            <svg viewBox="0 0 160 160" class="size-full" aria-hidden="true">
                {{-- Outer Tick Marks --}}
                @for ($i = 0; $i < 48; $i++)
                    @php
                        $angle = $i * 7.5;
                        $isCardinal = $i % 12 === 0;
                        $isMajor = $i % 6 === 0;
                        $y1 = $isCardinal ? 8 : ($isMajor ? 10 : 12);
                        $y2 = 19;
                    @endphp
                    <line
                        x1="80"
                        y1="{{ $y1 }}"
                        x2="80"
                        y2="{{ $y2 }}"
                        stroke="currentColor"
                        stroke-width="{{ $isCardinal ? '2' : ($isMajor ? '1.3' : '0.9') }}"
                        stroke-linecap="round"
                        transform="rotate({{ $angle }} 80 80)"
                        class="{{ $isCardinal ? 'text-zinc-500 dark:text-zinc-400' : 'text-zinc-300 dark:text-zinc-700' }}"
                    />
                @endfor

                {{-- Cardinal Letters --}}
                <text x="80" y="33" text-anchor="middle" class="fill-zinc-700 dark:fill-zinc-300 text-[11px] font-semibold">N</text>
                <text x="131" y="84" text-anchor="middle" class="fill-zinc-700 dark:fill-zinc-300 text-[11px] font-semibold">E</text>
                <text x="80" y="135" text-anchor="middle" class="fill-zinc-700 dark:fill-zinc-300 text-[11px] font-semibold">S</text>
                <text x="29" y="84" text-anchor="middle" class="fill-zinc-700 dark:fill-zinc-300 text-[11px] font-semibold">W</text>

                {{-- Rotating Dual-Tone Needle --}}
                <g
                    data-wind-needle
                    style="transform-origin: 80px 80px; transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);"
                >
                    <polygon points="80,22 84.5,58 75.5,58" fill="#f43f5e" />
                    <polygon points="80,138 84.5,102 75.5,102" fill="#3b82f6" />
                </g>
            </svg>

            {{-- Center Speed Hub (m/s) --}}
            <div class="liquid-glass-pill absolute inset-0 m-auto flex size-13 sm:size-16 flex-col items-center justify-center rounded-full">
                <span data-wind-ms class="text-sm sm:text-base font-bold leading-none text-zinc-950 dark:text-white tabular-nums">
                    --
                </span>
                <span class="mt-0.5 text-[9px] sm:text-[10px] font-medium leading-none text-zinc-500 dark:text-zinc-400">
                    m/s
                </span>
            </div>
        </div>
    </div>

    {{-- Bottom Mitigation Status Pill --}}
    <div
        data-wind-alert-box
        class="flex items-center gap-2.5 rounded-2xl border border-white/60 bg-white/60 px-3.5 py-2.5 text-xs text-zinc-700 dark:border-white/10 dark:bg-zinc-800/70 dark:text-zinc-200"
    >
        <svg data-wind-alert-icon class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" stroke-linecap="round" />
        </svg>
        <span data-wind-message class="leading-snug">
            {{ __('Memuat status mitigasi angin sesuai lokasi Anda...') }}
        </span>
    </div>
</section>
