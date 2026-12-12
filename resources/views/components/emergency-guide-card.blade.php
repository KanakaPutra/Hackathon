@php
    $emergencyContacts = config('magma.emergency_contacts', []);
    $kitItems = [
        ['id' => 'water', 'label' => 'Air minum & makanan siap saji (3 hari)'],
        ['id' => 'mask', 'label' => 'Masker N95 / kain & kacamata pelindung abu'],
        ['id' => 'firstaid', 'label' => 'Kotak P3K & obat-obatan pribadi'],
        ['id' => 'flashlight', 'label' => 'Senter, peluit darurat & baterai cadangan'],
        ['id' => 'powerbank', 'label' => 'Powerbank penuh & kabel pengisi daya'],
        ['id' => 'docs', 'label' => 'Dokumen penting dalam plastik kedap air'],
    ];
@endphp

<section
    id="emergency-widget"
    data-emergency-card
    aria-label="{{ __('Panduan Darurat & Tas Siaga') }}"
    {{ $attributes->merge([
        'class' => 'liquid-glass relative flex flex-col justify-between gap-3.5 rounded-3xl p-4 sm:p-5 scroll-mt-24 transition-shadow duration-300',
    ]) }}
>
    {{-- Header + Symmetrical Segmented Tabs --}}
    <div class="flex flex-col gap-3">
        <div>
            <h2 class="text-sm sm:text-base font-semibold tracking-tight text-white">
                {{ __('Aksi Cepat Saat Bencana') }}
            </h2>
            <p class="mt-0.5 text-xs text-zinc-400">
                {{ __('Panduan singkat & nomor darurat (tersedia offline).') }}
            </p>
        </div>

        <div class="liquid-glass-pill grid w-full grid-cols-3 items-center gap-1 rounded-full p-1">
            <button
                type="button"
                data-emergency-tab="contacts"
                aria-pressed="true"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-full bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-950 shadow-xs transition cursor-pointer"
            >
                {{ __('Darurat') }}
            </button>
            <button
                type="button"
                data-emergency-tab="guide"
                aria-pressed="false"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-full px-2.5 py-1.5 text-xs font-medium text-zinc-300 hover:bg-white/10 hover:text-white transition cursor-pointer"
            >
                {{ __('Aksi') }}
            </button>
            <button
                type="button"
                data-emergency-tab="kit"
                aria-pressed="false"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-full px-2.5 py-1.5 text-xs font-medium text-zinc-300 hover:bg-white/10 hover:text-white transition cursor-pointer"
            >
                {{ __('Tas Siaga') }}
            </button>
        </div>
    </div>

    {{-- Panel 1: 1-Tap National Emergency Contacts (Default Active) --}}
    <div data-emergency-panel="contacts" class="flex flex-col gap-1.5">
        @foreach ($emergencyContacts as $contact)
            <a
                href="tel:{{ $contact['number'] }}"
                class="flex items-center justify-between gap-2 rounded-2xl border border-white/10 bg-zinc-900/40 px-3 py-2 hover:border-red-500/30 hover:bg-red-500/10 transition"
            >
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-white">{{ $contact['label'] }}</div>
                    <div class="truncate text-[11px] text-zinc-400">{{ $contact['description'] }}</div>
                </div>
                <span class="shrink-0 rounded-full border border-red-500/30 bg-red-500/20 px-2.5 py-1 text-xs font-bold text-red-300 tabular-nums">
                    {{ $contact['number'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Panel 2: 3-Step Quick Action Guide --}}
    <div data-emergency-panel="guide" class="hidden flex-col gap-2">
        <div class="rounded-2xl border border-white/10 bg-zinc-900/35 px-3 py-2.5">
            <div class="text-xs font-semibold text-amber-300">{{ __('Jika Terjadi Gempa') }}</div>
            <p class="mt-0.5 text-[11px] leading-snug text-zinc-300">
                {{ __('Merunduk, lindungi kepala di bawah meja kokoh, jauhi kaca. Setelah reda, keluar ke area terbuka & jauhi pantai jika berpotensi tsunami.') }}
            </p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-zinc-900/35 px-3 py-2.5">
            <div class="text-xs font-semibold text-emerald-300">{{ __('Jika Erupsi / Hujan Abu') }}</div>
            <p class="mt-0.5 text-[11px] leading-snug text-zinc-300">
                {{ __('Gunakan masker & kacamata, tutup ventilasi serta bak air bersih, hindari lembah sungai berhulu puncak gunung.') }}
            </p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-zinc-900/35 px-3 py-2.5">
            <div class="text-xs font-semibold text-sky-300">{{ __('Jika Tanah Bergerak / Retak') }}</div>
            <p class="mt-0.5 text-[11px] leading-snug text-zinc-300">
                {{ __('Segera mengungsi dari lereng curam saat hujan deras berlangsung lama (>2 jam) menuju titik kumpul aman.') }}
            </p>
        </div>
    </div>

    {{-- Panel 3: Offline Emergency Bag Checklist --}}
    <div data-emergency-panel="kit" class="hidden flex-col gap-1.5">
        <div class="mb-0.5 flex items-center justify-between text-[11px] text-zinc-400">
            <span>{{ __('Tersimpan otomatis di perangkat (Offline)') }}</span>
            <span data-kit-progress class="font-semibold text-emerald-300 tabular-nums">0/6 {{ __('siap') }}</span>
        </div>

        @foreach ($kitItems as $item)
            <label class="group flex items-center gap-3 rounded-xl border border-white/10 bg-zinc-900/35 px-3 py-2 text-xs text-zinc-200 cursor-pointer hover:border-white/20 hover:bg-white/8 has-checked:border-emerald-500/30 has-checked:bg-emerald-500/10 transition">
                <input
                    type="checkbox"
                    data-kit-item="{{ $item['id'] }}"
                    class="peer sr-only"
                />
                <span
                    aria-hidden="true"
                    class="flex size-4.5 shrink-0 items-center justify-center rounded-md border border-white/25 bg-white/8 text-zinc-950 transition-all duration-150 group-hover:border-white/40 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400/70 peer-checked:border-emerald-400 peer-checked:bg-emerald-400 peer-checked:shadow-xs peer-checked:shadow-emerald-500/30 peer-checked:[&_svg]:scale-100 peer-checked:[&_svg]:opacity-100"
                >
                    <svg class="size-3 scale-75 opacity-0 transition-all duration-150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                        <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <span class="leading-snug transition peer-checked:text-zinc-400 peer-checked:line-through">{{ $item['label'] }}</span>
            </label>
        @endforeach
    </div>

    {{-- Footer Link --}}
    <div class="flex items-center justify-between pt-0.5 text-[11px]">
        <span class="text-zinc-400">{{ __('Siap digunakan saat offline') }}</span>
        <a href="{{ route('edukasi') }}" wire:navigate class="font-medium text-emerald-400 hover:text-emerald-300 transition">
            {{ __('Lihat Panduan Lengkap') }} &rarr;
        </a>
    </div>
</section>
