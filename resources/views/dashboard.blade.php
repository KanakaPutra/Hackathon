<x-layouts::app :title="__('Dashboard')" :full-bleed="true">
    {{-- Fixed Full-Screen Interactive Map Layer (stays behind scrolling cards) --}}
    <div aria-label="{{ __('Disaster Mitigation Map') }}" class="fixed inset-0 z-0 overflow-hidden">
        <div id="disaster-map" class="h-full w-full"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-slate-900/15 to-transparent dark:from-black/45"></div>
    </div>

    {{-- Section 1: 100dvh Transparent Viewport Over the Map with Floating Controls --}}
    <section aria-label="{{ __('Map Controls') }}" class="pointer-events-none relative z-10 h-[100dvh] w-full">
        {{-- Floating Top-Left Live Location & Wind Summary Pill --}}
        <div class="pointer-events-auto absolute top-17 sm:top-21 left-3 right-3 sm:right-auto sm:left-6 flex">
            <div class="liquid-glass-pill inline-flex max-w-full min-w-0 items-center gap-2 rounded-full px-3 sm:px-3.5 py-1.5 sm:py-2 text-xs font-medium text-zinc-800 dark:text-zinc-100">
                <span class="size-2 shrink-0 rounded-full bg-emerald-500 animate-pulse"></span>
                <span data-map-location class="min-w-0 truncate max-w-[160px] sm:max-w-[260px]">
                    {{ __('Mendeteksi lokasi...') }}
                </span>
                <span class="text-zinc-300 dark:text-zinc-600" aria-hidden="true">|</span>
                <span data-map-wind-pill class="shrink-0 font-semibold text-zinc-950 dark:text-white tabular-nums">
                    -- km/h
                </span>
            </div>
        </div>

        {{-- Floating Interactive Volcano Detail Card (appears when a volcano marker on map is clicked) --}}
        <aside
            data-map-volcano-detail
            aria-label="{{ __('Detail Gunung Api Terpilih') }}"
            style="width: min(372px, calc(100vw - 1.5rem)); max-width: 372px; max-height: calc(100dvh - 12.5rem);"
            class="pointer-events-auto liquid-glass hidden absolute top-29 sm:top-33 left-3 sm:left-6 z-20 flex-col overflow-hidden rounded-3xl shadow-2xl"
        >
            {{-- Sticky Header --}}
            <div class="shrink-0 border-b border-white/10 px-4 pt-4 pb-3">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span data-detail-level-dot class="size-2.5 shrink-0 rounded-full bg-amber-400"></span>
                            <h2 data-detail-name class="truncate text-base font-bold tracking-tight text-white">
                                --
                            </h2>
                        </div>
                        <p data-detail-region class="mt-0.5 truncate text-xs text-zinc-400">
                            --
                        </p>
                    </div>

                    <button
                        type="button"
                        data-detail-close
                        aria-label="{{ __('Tutup detail gunung api') }}"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-zinc-300 hover:bg-white/20 hover:text-white transition cursor-pointer"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-1.5">
                    <span
                        data-detail-status-badge
                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/35 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300"
                    >
                        {{ __('Menunggu API Resmi MAGMA') }}
                    </span>
                    <span
                        data-detail-user-zone
                        class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-300"
                    >{{ __('Zona Aman') }}</span>
                </div>
            </div>

            {{-- Scrollable Body --}}
            <div class="flex-1 space-y-3 overflow-y-auto px-4 py-3.5 no-scrollbar">
                {{-- Official Volcano Photo Preview (from MAGMA VAR / VEN) --}}
                <div data-detail-photo-wrap style="height: 152px;" class="hidden relative h-36 sm:h-40 w-full shrink-0 overflow-hidden rounded-2xl bg-zinc-950/70">
                    <img
                        data-detail-photo
                        src=""
                        alt=""
                        loading="lazy"
                        style="width: 100%; height: 100%; object-fit: cover;"
                        class="h-full w-full object-cover"
                    />
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
                    <span
                        data-detail-photo-caption
                        class="absolute bottom-2 left-2.5 rounded-full bg-black/60 px-2.5 py-0.5 text-[10px] font-medium text-zinc-200 backdrop-blur-md"
                    >
                        {{ __('Foto Visual PVMBG') }}
                    </span>
                </div>

                {{-- Unified 3-Column Metrics Strip --}}
                <div class="grid grid-cols-3 divide-x divide-white/10 rounded-2xl bg-white/6 py-2.5 text-center">
                    <div class="px-2">
                        <div class="text-[10px] font-medium text-zinc-400">{{ __('Jarak') }}</div>
                        <div data-detail-distance class="mt-0.5 text-xs font-bold text-white tabular-nums">-- km</div>
                    </div>
                    <div class="px-2">
                        <div class="text-[10px] font-medium text-zinc-400">{{ __('Ketinggian') }}</div>
                        <div data-detail-elevation class="mt-0.5 text-xs font-bold text-white tabular-nums">-- mdpl</div>
                    </div>
                    <div class="px-2">
                        <div class="text-[10px] font-medium text-zinc-400">{{ __('Koordinat') }}</div>
                        <div data-detail-coords class="mt-0.5 truncate text-[11px] font-semibold text-zinc-200 tabular-nums">--</div>
                    </div>
                </div>

                {{-- Hazard & Safe Radius Legend (MAGMA PVMBG) --}}
                <div data-detail-zones-box class="rounded-2xl bg-white/6 p-3 text-[11px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-white">{{ __('Radius Bahaya & Aman') }}</span>
                        <span class="text-[10px] text-zinc-400">MAGMA PVMBG</span>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-1.5 text-center">
                        <div class="rounded-xl bg-rose-500/18 px-1.5 py-2">
                            <div class="flex items-center justify-center gap-1 text-[10px] font-medium text-rose-300">
                                <span class="size-1.5 rounded-full bg-rose-500"></span>
                                <span>{{ __('Bahaya') }}</span>
                            </div>
                            <div data-detail-zone-danger class="mt-0.5 text-xs font-bold text-white tabular-nums">-- km</div>
                        </div>
                        <div class="rounded-xl bg-amber-500/18 px-1.5 py-2">
                            <div class="flex items-center justify-center gap-1 text-[10px] font-medium text-amber-300">
                                <span class="size-1.5 rounded-full bg-amber-400"></span>
                                <span>{{ __('Waspada') }}</span>
                            </div>
                            <div data-detail-zone-caution class="mt-0.5 text-xs font-bold text-white tabular-nums">-- km</div>
                        </div>
                        <div class="rounded-xl bg-emerald-500/18 px-1.5 py-2">
                            <div class="flex items-center justify-center gap-1 text-[10px] font-medium text-emerald-300">
                                <span class="size-1.5 rounded-full bg-emerald-400"></span>
                                <span>{{ __('Aman') }}</span>
                            </div>
                            <div data-detail-zone-safe class="mt-0.5 text-xs font-bold text-white tabular-nums">&gt; -- km</div>
                        </div>
                    </div>
                    <div data-detail-zone-source class="mt-2 text-[10px] text-zinc-400">
                        {{ __('Sumber: Rekomendasi Resmi MAGMA PVMBG') }}
                    </div>
                </div>

                {{-- Last Eruption Record (VEN MAGMA) --}}
                <div data-detail-eruption-box class="rounded-2xl bg-rose-500/12 p-3 text-[11px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-rose-300">{{ __('Erupsi Terakhir (VEN)') }}</span>
                        <span
                            data-detail-eruption-age
                            class="hidden rounded-full bg-rose-500/25 px-2 py-0.5 text-[10px] font-semibold text-rose-200"
                        ></span>
                    </div>
                    <div data-detail-eruption-date class="mt-1 text-xs font-semibold text-white">
                        {{ __('Memuat riwayat erupsi...') }}
                    </div>
                    <p data-detail-eruption-desc class="mt-1 hidden line-clamp-3 leading-relaxed text-zinc-300"></p>
                </div>

                {{-- Ash Wind Direction --}}
                <div data-detail-ash-box class="rounded-2xl bg-white/6 p-3 text-[11px]">
                    <div data-detail-ash-title class="font-semibold text-white">{{ __('Arah Angin Abu') }}</div>
                    <p data-detail-ash-desc class="mt-0.5 leading-relaxed text-zinc-300">--</p>
                </div>

                {{-- Official PVMBG Recommendation --}}
                <div data-detail-rec-box class="hidden rounded-2xl bg-amber-500/12 p-3 text-[11px]">
                    <div class="font-semibold text-amber-300">{{ __('Rekomendasi PVMBG') }}</div>
                    <p data-detail-rec-text class="mt-1 line-clamp-4 leading-relaxed text-zinc-200"></p>
                </div>
            </div>

            {{-- Sticky Bottom Action Bar --}}
            <div class="flex shrink-0 items-center gap-2 border-t border-white/10 px-4 py-3">
                <button
                    type="button"
                    data-detail-pin
                    class="flex-1 rounded-full bg-white/12 px-3.5 py-2 text-xs font-semibold text-white hover:bg-white/20 transition cursor-pointer"
                >
                    {{ __('Pantau Gunung Ini') }}
                </button>
                <a
                    href="{{ route('gunung-api', ['bagian' => 'VAR (Laporan Aktivitas)']) }}"
                    wire:navigate
                    class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-emerald-300 transition"
                >
                    <span>{{ __('Detail') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </aside>

        {{-- Floating Right Map Controls --}}
        <div data-map-controls class="pointer-events-auto absolute right-3 sm:right-6 bottom-[calc(4.25rem_+_var(--pwa-ui-offset,0px))] sm:bottom-22 flex flex-col items-end gap-1.5 sm:gap-2 transition-[bottom] duration-200">
            <button
                type="button"
                data-tour-replay
                title="{{ __('Panduan Fitur Dashboard') }}"
                aria-label="{{ __('Panduan Fitur Dashboard') }}"
                class="liquid-glass-pill inline-flex size-8 sm:size-9 items-center justify-center rounded-full text-xs font-bold text-zinc-800 dark:text-zinc-100 hover:text-emerald-400 transition cursor-pointer"
            >
                ?
            </button>
            <button
                type="button"
                data-map-pan-toggle
                aria-pressed="true"
                class="lg:hidden liquid-glass-pill inline-flex h-8 sm:h-9 items-center gap-1.5 rounded-full px-2.5 sm:px-3 text-[11px] sm:text-xs font-medium text-zinc-800 dark:text-zinc-100 cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span data-map-pan-label>{{ __('Kunci Peta') }}</span>
            </button>

            <button
                type="button"
                data-map-overview
                title="{{ __('Lihat Sebaran Gunung Api Indonesia') }}"
                aria-label="{{ __('Lihat Sebaran Gunung Api Indonesia') }}"
                class="liquid-glass-pill inline-flex h-8 sm:h-9 items-center gap-1.5 rounded-full px-2.5 sm:px-3 text-[11px] sm:text-xs font-medium text-zinc-800 dark:text-zinc-100 cursor-pointer"
            >
                <svg class="size-3.5 text-amber-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 3 2 20h20L12 3Z" />
                </svg>
                <span>{{ __('Gunung RI') }}</span>
            </button>

            <button
                type="button"
                data-map-layer-toggle
                aria-label="{{ __('Switch map layer') }}"
                class="liquid-glass-pill inline-flex h-8 sm:h-9 items-center gap-1.5 rounded-full px-2.5 sm:px-3 text-[11px] sm:text-xs font-medium text-zinc-800 dark:text-zinc-100 cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m12 2 9 4.5-9 4.5-9-4.5L12 2Zm0 9 9 4.5-9 4.5-9-4.5 9-4.5Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span data-map-layer-label>{{ __('Relief') }}</span>
            </button>

            <button
                type="button"
                data-map-recenter
                title="{{ __('Pusatkan ke Lokasi Saya') }}"
                aria-label="{{ __('Pusatkan ke Lokasi Saya') }}"
                class="liquid-glass-pill inline-flex size-9 sm:size-10 items-center justify-center rounded-full text-zinc-800 dark:text-zinc-100 cursor-pointer"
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
                    class="flex size-9 sm:size-10 items-center justify-center text-base font-semibold text-zinc-800 hover:bg-white/60 dark:text-zinc-100 dark:hover:bg-zinc-700/50 transition cursor-pointer"
                >
                    +
                </button>
                <div class="h-px w-full bg-zinc-200/70 dark:bg-zinc-700/70"></div>
                <button
                    type="button"
                    data-map-zoom-out
                    aria-label="{{ __('Zoom out') }}"
                    class="flex size-9 sm:size-10 items-center justify-center text-base font-semibold text-zinc-800 hover:bg-white/60 dark:text-zinc-100 dark:hover:bg-zinc-700/50 transition cursor-pointer"
                >
                    &minus;
                </button>
            </div>
        </div>

        {{-- Floating Bottom Scroll Indicator CTA --}}
        <div class="pointer-events-auto absolute bottom-[calc(1rem_+_var(--pwa-ui-offset,0px))] sm:bottom-5 left-1/2 -translate-x-1/2 transition-[bottom] duration-200">
            <a
                href="#wind-status-section"
                data-scroll-to-wind
                class="liquid-glass-pill inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-zinc-900 dark:text-white transition hover:scale-[1.03] whitespace-nowrap"
            >
                <span>{{ __('Gulir untuk Melihat') }}</span>
                <svg class="size-4 animate-bounce text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        </div>
    </section>

    {{-- First-Visit Interactive Dashboard Onboarding Tour --}}
    <div
        data-dashboard-tour
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="dashboard-tour-title"
        class="hidden fixed inset-0 z-[70] items-end justify-center p-3 sm:items-center sm:p-6"
    >
        <div data-tour-backdrop class="fixed inset-0 bg-slate-950/55 transition-colors duration-300"></div>

        {{-- Crisp Spotlight Cutout (element inside stays 100% sharp & unblurred, outside is dimmed) --}}
        <div
            data-tour-spotlight
            aria-hidden="true"
            class="pointer-events-none fixed z-10 hidden rounded-3xl border-2 border-emerald-400 shadow-[0_0_0_9999px_rgba(2,6,23,0.62),0_0_0_5px_rgba(16,185,129,0.28),0_0_28px_rgba(16,185,129,0.5)] transition-all duration-300"
        ></div>

        {{-- Liquid Glass Tour Card --}}
        <div
            data-tour-card
            class="liquid-glass relative z-20 w-full max-w-md rounded-3xl bg-zinc-950/92 p-5 sm:p-6 text-white shadow-2xl"
        >
            <div class="flex items-center justify-between gap-2">
                <span data-tour-badge class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-2.5 py-1 text-[11px] font-semibold text-emerald-300">
                    {{ __('Selamat Datang di KALDERA') }}
                </span>

                <div class="flex items-center gap-2">
                    <span data-tour-step-count class="text-[11px] font-semibold tabular-nums text-zinc-400">1 / 5</span>
                    <button
                        type="button"
                        data-tour-skip
                        aria-label="{{ __('Lewati panduan') }}"
                        class="inline-flex size-7 items-center justify-center rounded-full bg-white/10 text-zinc-300 hover:bg-white/20 hover:text-white transition cursor-pointer"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            </div>

            <h2 id="dashboard-tour-title" data-tour-title class="mt-3 text-base sm:text-lg font-bold leading-snug text-white">
                {{ __('Peta Gunung Api & Radius Bahaya') }}
            </h2>
            <p data-tour-body class="mt-2 text-xs sm:text-sm leading-relaxed text-zinc-300">
                --
            </p>

            <div class="mt-5 flex items-center justify-between gap-3 border-t border-white/10 pt-4">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        data-tour-skip
                        class="text-xs font-medium text-zinc-400 hover:text-white transition cursor-pointer"
                    >
                        {{ __('Lewati') }}
                    </button>
                    <div data-tour-dots class="flex items-center gap-1.5"></div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-tour-prev
                        class="hidden rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium text-zinc-200 hover:bg-white/20 transition cursor-pointer"
                    >
                        {{ __('Kembali') }}
                    </button>
                    <button
                        type="button"
                        data-tour-next
                        class="rounded-full bg-emerald-400 px-4 py-1.5 text-xs font-bold text-zinc-950 hover:bg-emerald-300 transition cursor-pointer"
                    >
                        {{ __('Lanjut') }} &rarr;
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Section 2: Scroll-Over Liquid Glass Overlay Cards (slides directly over the map) --}}
    <section
        id="wind-status-section"
        aria-label="{{ __('Mitigation Overview & Wind Status') }}"
        class="relative z-20 mx-auto w-full max-w-7xl scroll-mt-20 sm:scroll-mt-22 px-3 pt-4 pb-16 sm:px-6 sm:pt-6 sm:pb-24"
    >
        <div class="mb-4 sm:mb-5 flex flex-wrap items-center justify-between gap-2">
            <div class="liquid-glass-pill inline-flex max-w-full min-w-0 items-center gap-2.5 rounded-full px-3.5 sm:px-4 py-2">
                <span class="size-2 shrink-0 rounded-full bg-emerald-500"></span>
                <h1 class="truncate text-xs sm:text-sm font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ __('Status Cuaca & Mitigasi Bencana') }}
                </h1>
            </div>
        </div>

        {{-- Level III (Siaga) / Level IV (Awas) Proximity Danger Alert Banner --}}
        <div
            data-danger-zone-banner
            role="alert"
            class="hidden mb-3 sm:mb-4 liquid-glass rounded-3xl border border-red-500/45 bg-red-950/60 px-4 py-3.5 sm:px-5 sm:py-4"
        >
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2.5 sm:gap-3">
                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                    <span class="mt-1 flex size-2.5 shrink-0 rounded-full bg-red-500 animate-pulse"></span>
                    <div class="min-w-0 flex-1">
                        <div data-danger-zone-title class="break-words text-xs sm:text-sm font-bold text-red-200">
                            {{ __('Peringatan Radius Bahaya Gunung Api') }}
                        </div>
                        <p data-danger-zone-desc class="mt-0.5 break-words text-xs leading-relaxed text-zinc-200"></p>
                    </div>
                </div>
                <span
                    data-danger-zone-email-badge
                    class="inline-flex w-fit max-w-full items-center gap-1.5 rounded-full border border-red-400/40 bg-red-500/20 px-3 py-1 text-[11px] font-semibold text-red-200"
                ></span>
            </div>
        </div>

        <div class="grid min-w-0 gap-3 sm:gap-4 lg:grid-cols-3">
            {{-- Left: Proximity & Ash Wind Direction Card --}}
            <x-disaster-proximity-card class="min-w-0" />

            {{-- Middle: Quick Disaster Action, Emergency Contacts & Offline Kit --}}
            <x-emergency-guide-card class="min-w-0" />

            {{-- Bottom-Right Wind Status Card (Liquid Glass over Map) --}}
            <x-wind-status-card class="min-w-0" />
        </div>

        {{-- Below 3 Widgets: PVMBG 4-Level Volcano Status Board + Quick Map Jump --}}
        <x-volcano-status-board class="min-w-0" />
    </section>
</x-layouts::app>
