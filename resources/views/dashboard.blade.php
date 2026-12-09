<x-layouts::app :title="__('Dashboard')" :full-bleed="true">
    {{-- Fixed Full-Screen Interactive Map Layer (stays behind scrolling cards) --}}
    <div aria-label="{{ __('Disaster Mitigation Map') }}" class="fixed inset-0 z-0 overflow-hidden">
        <div id="disaster-map" class="h-full w-full"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-slate-900/15 to-transparent dark:from-black/45"></div>
    </div>

    {{-- Section 1: 100dvh Transparent Viewport Over the Map with Floating Controls --}}
    <section aria-label="{{ __('Map Controls') }}" class="pointer-events-none relative z-10 h-[100dvh] w-full">
        {{-- Floating Top-Left Live Location & Wind Summary Pill --}}
        <div class="pointer-events-auto absolute top-18 sm:top-21 left-3 sm:left-6 max-w-[calc(100%-1.5rem)]">
            <div class="liquid-glass-pill inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-xs font-medium text-zinc-800 dark:text-zinc-100">
                <span class="size-2 shrink-0 rounded-full bg-emerald-500 animate-pulse"></span>
                <span data-map-location class="truncate max-w-[170px] sm:max-w-[260px]">
                    {{ __('Mendeteksi lokasi...') }}
                </span>
                <span class="text-zinc-300 dark:text-zinc-600" aria-hidden="true">|</span>
                <span data-map-wind-pill class="shrink-0 font-semibold text-zinc-950 dark:text-white tabular-nums">
                    -- km/h
                </span>
            </div>
        </div>

        {{-- Floating Right Map Controls --}}
        <div class="pointer-events-auto absolute right-3 sm:right-6 bottom-20 sm:bottom-22 flex flex-col items-end gap-2">
            <button
                type="button"
                data-map-pan-toggle
                aria-pressed="false"
                class="lg:hidden liquid-glass-pill inline-flex h-9 items-center gap-1.5 rounded-full px-3 text-xs font-medium text-zinc-800 dark:text-zinc-100 cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span data-map-pan-label>{{ __('Geser Peta') }}</span>
            </button>

            <button
                type="button"
                data-map-layer-toggle
                aria-label="{{ __('Switch map layer') }}"
                class="liquid-glass-pill inline-flex h-9 items-center gap-1.5 rounded-full px-3 text-xs font-medium text-zinc-800 dark:text-zinc-100 cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m12 2 9 4.5-9 4.5-9-4.5L12 2Zm0 9 9 4.5-9 4.5-9-4.5 9-4.5Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span data-map-layer-label>{{ __('Peta') }}</span>
            </button>

            <button
                type="button"
                data-map-recenter
                title="{{ __('Pusatkan ke Lokasi Saya') }}"
                aria-label="{{ __('Pusatkan ke Lokasi Saya') }}"
                class="liquid-glass-pill inline-flex size-10 items-center justify-center rounded-full text-zinc-800 dark:text-zinc-100 cursor-pointer"
            >
                <svg class="size-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="3" />
                    <path d="M12 2v3m0 14v3M2 12h3m14 0h3" stroke-linecap="round" />
                    <circle cx="12" cy="12" r="7" />
                </svg>
            </button>

            <div class="liquid-glass-pill flex flex-col overflow-hidden rounded-full">
                <button
                    type="button"
                    data-map-zoom-in
                    aria-label="{{ __('Zoom in') }}"
                    class="flex size-10 items-center justify-center text-base font-semibold text-zinc-800 hover:bg-white/60 dark:text-zinc-100 dark:hover:bg-zinc-700/50 transition cursor-pointer"
                >
                    +
                </button>
                <div class="h-px w-full bg-zinc-200/70 dark:bg-zinc-700/70"></div>
                <button
                    type="button"
                    data-map-zoom-out
                    aria-label="{{ __('Zoom out') }}"
                    class="flex size-10 items-center justify-center text-base font-semibold text-zinc-800 hover:bg-white/60 dark:text-zinc-100 dark:hover:bg-zinc-700/50 transition cursor-pointer"
                >
                    &minus;
                </button>
            </div>
        </div>

        {{-- Floating Bottom Scroll Indicator CTA --}}
        <div class="pointer-events-auto absolute bottom-5 left-1/2 -translate-x-1/2">
            <a
                href="#wind-status-section"
                data-scroll-to-wind
                class="liquid-glass-pill inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-medium text-zinc-900 dark:text-white transition hover:scale-[1.03] whitespace-nowrap"
            >
                <span>{{ __('Gulir untuk Melihat') }}</span>
                <svg class="size-4 animate-bounce text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        </div>
    </section>

    {{-- Section 2: Scroll-Over Liquid Glass Overlay Cards (slides directly over the map) --}}
    <section
        id="wind-status-section"
        aria-label="{{ __('Mitigation Overview & Wind Status') }}"
        class="relative z-20 mx-auto w-full max-w-7xl scroll-mt-20 sm:scroll-mt-22 px-3 pt-4 pb-16 sm:px-6 sm:pt-6 sm:pb-24"
    >
        <div class="mb-4 sm:mb-5 flex flex-wrap items-center justify-between gap-2">
            <div class="liquid-glass-pill inline-flex items-center gap-2.5 rounded-full px-4 py-2">
                <span class="size-2 rounded-full bg-emerald-500"></span>
                <h1 class="text-xs sm:text-sm font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ __('Status Cuaca & Mitigasi Bencana') }}
                </h1>
            </div>
        </div>

        <div class="grid gap-3 sm:gap-4 lg:grid-cols-3">
            <div class="liquid-glass relative min-h-[180px] sm:min-h-[240px] overflow-hidden rounded-3xl p-5 flex flex-col justify-between">
                <div>
                    <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-700 dark:text-zinc-200">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                        {{ __('Pemantauan Wilayah') }}
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-zinc-950 dark:text-white">
                        {{ __('Zona Kesiapsiagaan') }}
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-700 dark:text-zinc-300">
                        {{ __('Radius pemantauan 2.5 km aktif mengikuti titik koordinat GPS atau lokasi jaringan Anda secara otomatis.') }}
                    </p>
                </div>
                <x-placeholder-pattern class="pointer-events-none absolute inset-0 size-full stroke-gray-900/10 dark:stroke-neutral-100/10" />
            </div>

            <div class="liquid-glass relative min-h-[180px] sm:min-h-[240px] overflow-hidden rounded-3xl p-5 flex flex-col justify-between">
                <div>
                    <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-700 dark:text-zinc-200">
                        <span class="size-1.5 rounded-full bg-sky-500"></span>
                        {{ __('Panduan Cepat') }}
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-zinc-950 dark:text-white">
                        {{ __('Tindakan Mitigasi') }}
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-700 dark:text-zinc-300">
                        {{ __('Gunakan tombol kompas & menu titik tiga pada kartu Wind Status untuk cek hembusan angin atau pantau wilayah rawan lainnya.') }}
                    </p>
                </div>
                <x-placeholder-pattern class="pointer-events-none absolute inset-0 size-full stroke-gray-900/10 dark:stroke-neutral-100/10" />
            </div>

            {{-- Bottom-Right Wind Status Card (Liquid Glass over Map) --}}
            <x-wind-status-card />
        </div>
    </section>
</x-layouts::app>
