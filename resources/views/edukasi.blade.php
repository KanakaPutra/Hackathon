@php
    $activeSection = request()->string('bagian')->toString() ?: 'Panduan Kesiapsiagaan';
    $sections = [
        'Panduan Kesiapsiagaan',
        'Dampak Bencana',
        'Tas Siaga Bencana',
        'Prosedur Evakuasi',
        'Video & Infografis',
    ];
    $emergencyContacts = config('magma.emergency_contacts', []);

    $disasterImpacts = [
        [
            'badge' => '01',
            'title' => 'Erupsi & Hujan Abu Vulkanik',
            'subtitle' => 'Ancaman di sekitar kawah, jalur sungai, & wilayah searah angin.',
            'bg' => 'bg-amber-50',
            'badgeBg' => 'bg-amber-500 text-white',
            'titleColor' => 'text-amber-950',
            'impacts' => [
                'Kesehatan: Gangguan pernapasan (ISPA), iritasi mata, dan gatal kulit akibat partikel abu halus.',
                'Infrastruktur & Air: Atap bangunan rawan roboh jika abu basah menumpuk, air sumur/tandon tercemar, serta gangguan penerbangan (VONA).',
                'Bahaya Sekunder: Awan panas guguran dan banjir lahar hujan di lembah sungai berhulu puncak gunung.',
            ],
            'mitigation' => 'Gunakan masker N95 & kacamata pelindung, tutup penampungan air bersih, dan pantau arah angin abu di Dashboard KALDERA.',
        ],
        [
            'badge' => '02',
            'title' => 'Gempa Bumi',
            'subtitle' => 'Guncangan mendadak akibat pergeseran sesar atau subduksi lempeng.',
            'bg' => 'bg-rose-50',
            'badgeBg' => 'bg-rose-600 text-white',
            'titleColor' => 'text-rose-950',
            'impacts' => [
                'Bangunan & Utilitas: Kerusakan dinding/struktur rumah, jalan retak, serta padamnya listrik, air PDAM, dan jaringan seluler.',
                'Bahaya Sekunder: Kebakaran akibat korsleting listrik atau kebocoran gas, longsor lereng, dan likuifaksi pada tanah jenuh air.',
                'Sosial: Risiko cedera akibat tertimpa benda jatuh serta kebutuhan evakuasi darurat akibat gempa susulan.',
            ],
            'mitigation' => 'Terapkan Drop, Cover, Hold On, amankan lemari berat ke dinding, dan siapkan Tas Siaga 72 jam serta aplikasi offline KALDERA.',
        ],
        [
            'badge' => '03',
            'title' => 'Tsunami',
            'subtitle' => 'Gelombang laut berenergi besar pascagempa bawah laut atau erupsi pesisir.',
            'bg' => 'bg-sky-50',
            'badgeBg' => 'bg-sky-600 text-white',
            'titleColor' => 'text-sky-950',
            'impacts' => [
                'Kawasan Pesisir: Sapuan gelombang berulang yang menghancurkan permukiman, pelabuhan, perahu, dan membawa puing berat ke daratan.',
                'Lingkungan & Ekonomi: Intrusi air laut merusak lahan pertanian, tambak, serta mencemari sumber air tawar warga.',
                'Akses Terputus: Jalan pesisir terendam dan akses bantuan darat bisa terisolasi sementara.',
            ],
            'mitigation' => 'Gunakan Aturan 20-20-20: jika gempa kuat > 20 detik di pesisir, segera mengungsi ke ketinggian minimal 20 meter tanpa menunggu sirine.',
        ],
        [
            'badge' => '04',
            'title' => 'Gerakan Tanah / Longsor',
            'subtitle' => 'Sering dipicu hujan deras berkepanjangan (> 2 jam) di lereng curam.',
            'bg' => 'bg-orange-50',
            'badgeBg' => 'bg-orange-500 text-white',
            'titleColor' => 'text-orange-950',
            'impacts' => [
                'Permukiman & Akses: Material tanah dan batuan menimbun rumah, memutus jalan raya, serta menghambat distribusi logistik antardaerah.',
                'Bahaya Sekunder: Timbunan longsor dapat membendung aliran sungai sementara dan memicu banjir bandang saat jebol.',
                'Struktur Lahan: Retaknya fondasi bangunan, tiang listrik miring, dan bergesernya lahan pertanian di perbukitan.',
            ],
            'mitigation' => 'Kenali tanda awal (retakan tanah baru, air sumur mendadak keruh, pohon miring) dan mengungsi lebih awal menjauhi kaki lereng.',
        ],
    ];

    $kitItems = [
        ['title' => 'Air Minum & Makanan Tahan Lama', 'desc' => 'Siapkan persediaan untuk minimal 3 hari (72 jam) per anggota keluarga.'],
        ['title' => 'Masker N95 / Medis & Kacamata', 'desc' => 'Melindungi saluran pernapasan dan mata saat hujan abu vulkanik atau debu reruntuhan.'],
        ['title' => 'Kotak P3K & Obat Rutin', 'desc' => 'Lengkapi perban, cairan antiseptik, dan obat resep anggota keluarga.'],
        ['title' => 'Senter, Baterai & Peluit Darurat', 'desc' => 'Peluit membantu tim SAR menemukan posisi Anda bila terjebak di ruangan gelap.'],
        ['title' => 'Powerbank Penuh & Uang Tunai', 'desc' => 'Antisipasi listrik padam dan jaringan perbankan/ATM yang belum pulih.'],
        ['title' => 'Dokumen Penting Kedap Air', 'desc' => 'Simpan fotokopi KTP, KK, akta, dan sertifikat dalam map plastik kedap air.'],
    ];

    $evacuationSteps = [
        [
            'title' => 'Sebelum Berangkat',
            'desc' => 'Matikan kompor, listrik, dan kunci rumah. Bawa Tas Siaga Bencana dan utamakan anak-anak, lansia, serta disabilitas.',
            'bg' => 'bg-amber-50',
            'badge' => 'bg-amber-500 text-white',
            'titleColor' => 'text-amber-900',
        ],
        [
            'title' => 'Saat Menuju Titik Kumpul',
            'desc' => 'Ikuti rambu jalur evakuasi resmi. Hindari jembatan rapuh, tiang listrik miring, dan aliran sungai saat potensi lahar/longsor.',
            'bg' => 'bg-emerald-50',
            'badge' => 'bg-emerald-600 text-white',
            'titleColor' => 'text-emerald-900',
        ],
        [
            'title' => 'Jika Terjebak di Dalam Ruangan',
            'desc' => 'Tiup peluit secara berkala atau ketuk dinding/pipa agar tim SAR mudah menemukan posisi Anda.',
            'bg' => 'bg-sky-50',
            'badge' => 'bg-sky-600 text-white',
            'titleColor' => 'text-sky-900',
        ],
    ];

    $volcanoLevels = [
        [
            'badge' => 'I',
            'title' => 'Level I (Normal)',
            'desc' => 'Aktivitas dasar stabil, tetap ikuti batas aman wisata di sekitar kawah.',
            'bg' => 'bg-emerald-50',
            'badgeBg' => 'bg-emerald-600 text-white',
            'titleColor' => 'text-emerald-900',
        ],
        [
            'badge' => 'II',
            'title' => 'Level II (Waspada)',
            'desc' => 'Terjadi peningkatan aktivitas vulkanik. Hindari radius larangan di sekitar kawah.',
            'bg' => 'bg-amber-50',
            'badgeBg' => 'bg-amber-500 text-white',
            'titleColor' => 'text-amber-900',
        ],
        [
            'badge' => 'III',
            'title' => 'Level III (Siaga)',
            'desc' => 'Potensi erupsi meningkat nyata. Siapkan Tas Siaga & ikuti arahan BPBD setempat.',
            'bg' => 'bg-orange-50',
            'badgeBg' => 'bg-orange-500 text-white',
            'titleColor' => 'text-orange-900',
        ],
        [
            'badge' => 'IV',
            'title' => 'Level IV (Awas)',
            'desc' => 'Ancaman erupsi besar yang mengancam permukiman. Segera evakuasi dari zona bahaya.',
            'bg' => 'bg-rose-50',
            'badgeBg' => 'bg-rose-600 text-white',
            'titleColor' => 'text-rose-900',
        ],
    ];

    $mainGuides = [
        [
            'title' => 'Gempa Bumi (Drop, Cover, Hold On)',
            'desc' => 'Merunduk, berlindung di bawah meja kuat, pegangi kaki meja sampai guncangan berhenti. Jangan gunakan lift.',
            'bg' => 'bg-rose-50',
            'badge' => 'bg-rose-600 text-white',
            'titleColor' => 'text-rose-900',
        ],
        [
            'title' => 'Erupsi & Hujan Abu Vulkanik',
            'desc' => 'Cek arah angin di kartu Wind Status, gunakan masker N95, tutup celah pintu, dan hindari mengemudi saat jarak pandang buruk.',
            'bg' => 'bg-amber-50',
            'badge' => 'bg-amber-500 text-white',
            'titleColor' => 'text-amber-900',
        ],
        [
            'title' => 'Gerakan Tanah / Longsor',
            'desc' => 'Waspadai retakan tanah baru, air sumur keruh tiba-tiba, atau pohon miring saat hujan lebat. Mengungsi lebih awal.',
            'bg' => 'bg-sky-50',
            'badge' => 'bg-sky-600 text-white',
            'titleColor' => 'text-sky-900',
        ],
    ];
@endphp

<x-layouts::app :title="__('Edukasi')">
    <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-6 py-2">
        {{-- Unified Header (langsung di atas latar putih, tanpa kotak/border) --}}
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-medium text-slate-700">
                    <span class="size-1.5 rounded-full bg-sky-500"></span>
                    {{ __('Edukasi Kebencanaan') }}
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
                {{ __('Edukasi') }} — {{ $activeSection }}
            </h1>
            <p class="mt-1 max-w-3xl text-xs sm:text-sm text-slate-500">
                {{ __('Materi kesiapsiagaan bencana yang ringkas, praktis, dan mudah dipahami saat situasi darurat.') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($sections as $section)
                    <a
                        href="{{ route('edukasi', ['bagian' => $section]) }}"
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

        {{-- Konten Utama & Nomor Darurat Nasional (tanpa kotak pembungkus/border) --}}
        <div class="grid min-w-0 gap-6 lg:grid-cols-3">
            <div class="min-w-0 space-y-4 lg:col-span-2">
                @if ($activeSection === 'Dampak Bencana')
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ __('Memahami Risiko Geologi') }}
                        </div>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            {{ __('Dampak Bencana & Cara Meminimalkannya') }}
                        </h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                            {{ __('Kenali dampak kesehatan, lingkungan, dan infrastruktur dari 4 bencana geologi utama agar keluarga lebih siap sebelum terjadi keadaan darurat.') }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-3.5">
                        @foreach ($disasterImpacts as $impact)
                            <article class="rounded-2xl p-4 sm:p-5 {{ $impact['bg'] }}">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold tabular-nums {{ $impact['badgeBg'] }}">
                                        {{ $impact['badge'] }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-sm sm:text-base font-bold {{ $impact['titleColor'] }}">
                                            {{ __($impact['title']) }}
                                        </h3>
                                        <p class="mt-0.5 text-xs text-slate-600">{{ __($impact['subtitle']) }}</p>

                                        <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-slate-700">
                                            @foreach ($impact['impacts'] as $point)
                                                <li class="flex items-start gap-2">
                                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-slate-400"></span>
                                                    <span>{{ __($point) }}</span>
                                                </li>
                                            @endforeach
                                        </ul>

                                        <div class="mt-3 rounded-xl bg-white/75 px-3 py-2 text-xs leading-relaxed text-slate-700">
                                            <span class="font-semibold text-emerald-700">{{ __('Minimalisir Dampak:') }}</span>
                                            {{ __($impact['mitigation']) }}
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'Tas Siaga Bencana')
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ __('Persiapan 72 Jam') }}
                        </div>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            {{ __('Checklist Perlengkapan Darurat Keluarga') }}
                        </h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                            {{ __('Simpan di tempat yang mudah dijangkau untuk bertahan minimal 72 jam.') }}
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($kitItems as $idx => $kit)
                            <div class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-xs font-bold tabular-nums text-white">
                                    0{{ $idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs sm:text-sm font-bold text-slate-900">{{ __($kit['title']) }}</div>
                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600">{{ __($kit['desc']) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'Prosedur Evakuasi')
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ __('Protokol Keselamatan') }}
                        </div>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            {{ __('Langkah Evakuasi Cepat') }}
                        </h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                            {{ __('Urutan tindakan prioritas sebelum berangkat hingga tiba di titik kumpul aman.') }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-3">
                        @foreach ($evacuationSteps as $idx => $step)
                            <div class="flex items-start gap-3.5 rounded-2xl p-4 {{ $step['bg'] }}">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold tabular-nums {{ $step['badge'] }}">
                                    0{{ $idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold {{ $step['titleColor'] }}">{{ __($step['title']) }}</div>
                                    <p class="mt-1 text-xs sm:text-sm leading-relaxed text-slate-600">{{ __($step['desc']) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'Video & Infografis')
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ __('Panduan Status Resmi') }}
                        </div>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            {{ __('Ringkasan Tingkat Aktivitas Gunung Api (PVMBG)') }}
                        </h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                            {{ __('Kenali arti 4 level status gunung api agar tahu kapan harus waspada dan kapan wajib evakuasi.') }}
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($volcanoLevels as $lvl)
                            <div class="flex items-start gap-3 rounded-2xl p-4 {{ $lvl['bg'] }}">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $lvl['badgeBg'] }}">
                                    {{ $lvl['badge'] }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold {{ $lvl['titleColor'] }}">{{ $lvl['title'] }}</div>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $lvl['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ __('Aksi Darurat Inti') }}
                        </div>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            {{ __('3 Langkah Utama Saat Bencana Geologi') }}
                        </h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                            {{ __('Panduan cepat yang mudah diingat saat gempa bumi, erupsi gunung api, maupun tanah longsor.') }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-3">
                        @foreach ($mainGuides as $idx => $guide)
                            <div class="flex items-start gap-3.5 rounded-2xl p-4 {{ $guide['bg'] }}">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold tabular-nums {{ $guide['badge'] }}">
                                    0{{ $idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold {{ $guide['titleColor'] }}">{{ __($guide['title']) }}</div>
                                    <p class="mt-1 text-xs sm:text-sm leading-relaxed text-slate-600">{{ __($guide['desc']) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: Nomor Darurat Nasional (1-Tap Call) --}}
            <div class="min-w-0 space-y-4">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-red-500">
                        {{ __('Panggilan 1 Ketuk') }}
                    </div>
                    <h2 class="mt-1 text-lg font-bold text-slate-900">{{ __('Nomor Darurat Nasional') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('Ketuk untuk memanggil langsung dari ponsel.') }}</p>
                </div>

                <div class="flex flex-col gap-2">
                    @foreach ($emergencyContacts as $contact)
                        <a
                            href="tel:{{ $contact['number'] }}"
                            class="group flex items-center justify-between gap-3 rounded-2xl bg-rose-50/75 px-3.5 py-3 transition hover:bg-rose-100/80"
                        >
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-semibold text-slate-900">{{ $contact['label'] }}</div>
                                <div class="truncate text-[11px] text-slate-600">{{ $contact['description'] }}</div>
                            </div>
                            <span class="shrink-0 rounded-full bg-red-600 px-3 py-1 text-xs font-bold text-white tabular-nums transition group-hover:bg-red-700">
                                {{ $contact['number'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>
