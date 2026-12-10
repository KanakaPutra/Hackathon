@php
    $activeSection = request()->string('bagian')->toString() ?: 'Panduan Kesiapsiagaan';
    $sections = [
        'Panduan Kesiapsiagaan',
        'Tas Siaga Bencana',
        'Prosedur Evakuasi',
        'Video & Infografis',
    ];
    $emergencyContacts = config('magma.emergency_contacts', []);
@endphp

<x-layouts::app :title="__('Edukasi')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200">
                <span class="size-1.5 rounded-full bg-sky-500"></span>
                {{ __('Edukasi Kebencanaan') }}
            </span>
            <h1 class="mt-3 text-lg sm:text-xl font-semibold text-white">
                {{ __('Edukasi') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-300">
                {{ __('Materi kesiapsiagaan bencana yang ringkas, praktis, dan mudah dipahami saat situasi darurat.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('edukasi', ['bagian' => $section]) }}"
                        wire:navigate
                        @class([
                            'rounded-full px-3 py-1.5 text-xs font-medium transition',
                            'bg-white text-zinc-950' => $activeSection === $section,
                            'liquid-glass-pill text-zinc-200 hover:bg-white/20' => $activeSection !== $section,
                        ])
                    >
                        {{ $section }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid gap-3 sm:gap-4 lg:grid-cols-3">
            @if ($activeSection === 'Tas Siaga Bencana')
                <div class="liquid-glass rounded-3xl p-5 lg:col-span-2">
                    <h2 class="text-base font-semibold text-white">{{ __('Checklist Perlengkapan Darurat Keluarga') }}</h2>
                    <p class="mt-1 text-xs text-zinc-400">{{ __('Simpan di tempat yang mudah dijangkau untuk bertahan minimal 72 jam.') }}</p>
                    <ul class="mt-4 grid gap-2 sm:grid-cols-2 text-xs text-zinc-200">
                        <li class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3">1. Air minum & makanan tahan lama untuk 3 hari</li>
                        <li class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3">2. Masker N95 / medis & kacamata pelindung abu</li>
                        <li class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3">3. Kotak P3K, obat rutin, dan cairan antiseptik</li>
                        <li class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3">4. Senter, baterai cadangan, dan peluit darurat</li>
                        <li class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3">5. Powerbank penuh & uang tunai secukupnya</li>
                        <li class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3">6. Fotokopi KTP, KK, sertifikat dalam map kedap air</li>
                    </ul>
                </div>
            @elseif ($activeSection === 'Prosedur Evakuasi')
                <div class="liquid-glass rounded-3xl p-5 lg:col-span-2">
                    <h2 class="text-base font-semibold text-white">{{ __('Langkah Evakuasi Cepat') }}</h2>
                    <div class="mt-3 grid gap-2.5 text-xs text-zinc-200">
                        <div class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3.5">
                            <div class="font-semibold text-amber-300">{{ __('Sebelum Berangkat') }}</div>
                            <p class="mt-1 text-zinc-300">{{ __('Matikan kompor, listrik, dan kunci rumah. Bawa Tas Siaga Bencana dan utamakan anak-anak, lansia, serta disabilitas.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3.5">
                            <div class="font-semibold text-emerald-300">{{ __('Saat Menuju Titik Kumpul') }}</div>
                            <p class="mt-1 text-zinc-300">{{ __('Ikuti rambu jalur evakuasi resmi. Hindari jembatan rapuh, tiang listrik miring, dan aliran sungai saat potensi lahar/longsor.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3.5">
                            <div class="font-semibold text-sky-300">{{ __('Jika Terjebak di Dalam Ruangan') }}</div>
                            <p class="mt-1 text-zinc-300">{{ __('Tiup peluit secara berkala atau ketuk dinding/pipa agar tim SAR mudah menemukan posisi Anda.') }}</p>
                        </div>
                    </div>
                </div>
            @elseif ($activeSection === 'Video & Infografis')
                <div class="liquid-glass rounded-3xl p-5 lg:col-span-2">
                    <h2 class="text-base font-semibold text-white">{{ __('Ringkasan Tingkat Aktivitas Gunung Api (PVMBG)') }}</h2>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2 text-xs">
                        <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-3.5">
                            <div class="font-semibold text-emerald-300">Level I (Normal)</div>
                            <p class="mt-1 text-zinc-300">Aktivitas dasar stabil, ikuti batas aman wisata kawah.</p>
                        </div>
                        <div class="rounded-2xl border border-sky-500/30 bg-sky-500/10 p-3.5">
                            <div class="font-semibold text-sky-300">Level II (Waspada)</div>
                            <p class="mt-1 text-zinc-300">Peningkatan aktivitas. Hindari radius larangan sekitar kawah.</p>
                        </div>
                        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5">
                            <div class="font-semibold text-amber-300">Level III (Siaga)</div>
                            <p class="mt-1 text-zinc-300">Potensi erupsi meningkat. Siapkan Tas Siaga & ikuti arahan BPBD.</p>
                        </div>
                        <div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-3.5">
                            <div class="font-semibold text-rose-300">Level IV (Awas)</div>
                            <p class="mt-1 text-zinc-300">Ancaman erupsi besar. Segera evakuasi dari zona bahaya.</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="liquid-glass rounded-3xl p-5 lg:col-span-2">
                    <h2 class="text-base font-semibold text-white">{{ __('3 Langkah Utama Saat Bencana Geologi') }}</h2>
                    <div class="mt-3 grid gap-2.5 text-xs">
                        <div class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3.5">
                            <div class="font-semibold text-amber-300">1. {{ __('Gempa Bumi (Drop, Cover, Hold On)') }}</div>
                            <p class="mt-1 text-zinc-300">{{ __('Merunduk, berlindung di bawah meja kuat, pegangi kaki meja sampai guncangan berhenti. Jangan gunakan lift.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3.5">
                            <div class="font-semibold text-emerald-300">2. {{ __('Erupsi & Hujan Abu Vulkanik') }}</div>
                            <p class="mt-1 text-zinc-300">{{ __('Cek arah angin di kartu Wind Status, gunakan masker N95, tutup celah pintu, dan hindari mengemudi saat jarak pandang buruk.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-zinc-900/40 p-3.5">
                            <div class="font-semibold text-sky-300">3. {{ __('Gerakan Tanah / Longsor') }}</div>
                            <p class="mt-1 text-zinc-300">{{ __('Waspadai retakan tanah baru, air sumur keruh tiba-tiba, atau pohon miring saat hujan lebat. Mengungsi lebih awal.') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Right Column: 1-Tap Emergency Numbers --}}
            <div class="liquid-glass rounded-3xl p-5 flex flex-col justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-white">{{ __('Nomor Darurat Nasional') }}</h2>
                    <p class="mt-0.5 text-xs text-zinc-400">{{ __('Ketuk untuk memanggil langsung dari ponsel.') }}</p>

                    <div class="mt-3 flex flex-col gap-2">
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
                </div>
            </div>
        </div>

        <x-magma-attribution />
    </div>
</x-layouts::app>
