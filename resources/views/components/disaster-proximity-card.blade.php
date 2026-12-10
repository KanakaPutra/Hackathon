<section
    data-proximity-card
    aria-label="{{ __('Pantau Bahaya Terdekat') }}"
    {{ $attributes->merge([
        'class' => 'liquid-glass relative flex flex-col justify-between gap-3.5 sm:gap-4 rounded-3xl p-4 sm:p-5',
    ]) }}
>
    {{-- Header --}}
    <div class="flex items-start justify-between gap-2.5">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm sm:text-base font-semibold tracking-tight text-white">
                    {{ __('Pantau Bahaya Terdekat') }}
                </h2>
                <span
                    data-proximity-api-badge
                    class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium text-zinc-200"
                >
                    <span data-proximity-api-dot class="size-1.5 rounded-full bg-amber-400"></span>
                    <span data-proximity-api-label>{{ __('Memuat...') }}</span>
                </span>
            </div>
            <p class="mt-0.5 text-xs text-zinc-400">
                {{ __('Jarak lokasi Anda ke gunung api & arah sebaran abu.') }}
            </p>
        </div>

        <button
            type="button"
            data-share-mitigation
            title="{{ __('Bagikan info cepat') }}"
            class="liquid-glass-pill inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1.5 text-[11px] font-medium text-zinc-100 hover:bg-zinc-800/80 transition cursor-pointer"
        >
            <svg class="size-3.5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="18" cy="5" r="3" />
                <circle cx="6" cy="12" r="3" />
                <circle cx="18" cy="19" r="3" />
                <path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98" stroke-linecap="round" />
            </svg>
            <span data-share-label>{{ __('Bagikan') }}</span>
        </button>
    </div>

    {{-- Family Watch Selector + Distance Readout --}}
    <div class="flex flex-col gap-3">
        <div class="flex items-end justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-medium text-zinc-400" data-proximity-volcano-region>
                    {{ __('Wilayah Pantauan') }}
                </div>
                <div class="mt-0.5 truncate text-base sm:text-lg font-semibold text-white" data-proximity-volcano-name>
                    --
                </div>
                <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-300">
                    <span>{{ __('Status MAGMA:') }}</span>
                    <strong data-proximity-official-status class="font-semibold text-amber-300">--</strong>
                </div>
            </div>

            <div class="shrink-0 text-right">
                <div class="flex items-baseline justify-end gap-1">
                    <span data-proximity-distance class="text-2xl sm:text-3xl font-bold tracking-tight text-white tabular-nums">
                        --
                    </span>
                    <span class="text-xs font-medium text-zinc-400">km</span>
                </div>
                <div class="text-[11px] text-zinc-400">{{ __('dari lokasi Anda') }}</div>
            </div>
        </div>

        {{-- Watch Family / Pin Region Custom Liquid Glass Dropdown --}}
        <div class="relative" data-proximity-dropdown-wrapper>
            <span class="mb-1.5 block text-[11px] font-medium text-zinc-400">
                {{ __('Pantau wilayah keluarga') }}
            </span>

            <button
                type="button"
                data-proximity-dropdown-toggle
                aria-expanded="false"
                aria-haspopup="listbox"
                aria-controls="family-volcano-listbox"
                class="liquid-glass-pill flex w-full items-center justify-between gap-2.5 rounded-2xl px-3.5 py-2.5 text-left text-xs text-zinc-100 hover:bg-white/10 transition cursor-pointer"
            >
                <span class="flex min-w-0 items-center gap-2">
                    <span data-proximity-dropdown-dot class="size-2 shrink-0 rounded-full bg-emerald-400"></span>
                    <span data-proximity-dropdown-label class="truncate font-medium text-white">
                        {{ __('Otomatis: Terdekat dari Lokasi Saya') }}
                    </span>
                </span>
                <span class="flex shrink-0 items-center gap-2">
                    <span
                        data-proximity-dropdown-distance
                        class="hidden rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-medium tabular-nums text-emerald-300"
                    ></span>
                    <svg
                        data-proximity-dropdown-chevron
                        class="size-4 text-zinc-300 transition-transform duration-200"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            </button>

            <div
                id="family-volcano-listbox"
                role="listbox"
                aria-label="{{ __('Pilih wilayah keluarga atau gunung api') }}"
                data-proximity-dropdown-menu
                class="hidden absolute left-0 right-0 top-full mt-1.5 z-50 max-h-60 overflow-y-auto rounded-2xl border border-white/15 bg-zinc-950/95 backdrop-blur-xl p-1.5 shadow-2xl"
            >
                <div class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                    {{ __('Pilih Lokasi Pantauan') }}
                </div>
                <div data-proximity-dropdown-list class="flex flex-col gap-0.5">
                    <button
                        type="button"
                        role="option"
                        data-proximity-option=""
                        aria-selected="true"
                        class="flex w-full items-center justify-between gap-2.5 rounded-xl bg-white/10 px-2.5 py-2 text-left text-xs text-white transition cursor-pointer"
                    >
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ __('Otomatis: Terdekat dari Lokasi Saya') }}</span>
                            <span class="block truncate text-[11px] text-zinc-400">{{ __('Gunakan koordinat lokasi aktif') }}</span>
                        </span>
                        <svg class="size-4 shrink-0 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Ash Wind Trajectory Alert Pill --}}
    <div
        data-proximity-ash-box
        class="flex items-start gap-2.5 rounded-2xl border border-white/15 bg-zinc-900/40 backdrop-blur-md px-3.5 py-2.5 text-xs text-zinc-100"
    >
        <svg data-proximity-ash-icon class="mt-0.5 size-4 shrink-0 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12H2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <div class="min-w-0">
            <div data-proximity-ash-title class="font-semibold text-white">
                {{ __('Menghitung arah sebaran abu...') }}
            </div>
            <p data-proximity-ash-desc class="mt-0.5 leading-snug text-zinc-300">
                {{ __('Menggabungkan titik gunung api dengan arah angin real-time.') }}
            </p>
        </div>
    </div>
</section>
