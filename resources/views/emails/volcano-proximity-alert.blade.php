<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAHAYA {{ $volcanoName }} — KALDERA</title>
</head>
<body style="margin:0; padding:0; background-color:#fef2f2; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a; -webkit-font-smoothing:antialiased;">
    @php
        $isAwas = $levelNumber >= 4;
        $bannerDark = $isAwas ? '#7f1d1d' : '#991b1b';
        $bannerBright = $isAwas ? '#b91c1c' : '#dc2626';
        $badgeBg = '#450a0a';
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fef2f2; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:#ffffff; border-radius:20px; overflow:hidden; border:2px solid #fca5a5; box-shadow:0 16px 36px rgba(185,28,28,0.18);">

                    {{-- Top Red Emergency Stripe --}}
                    <tr>
                        <td style="background-color:#ef4444; padding:8px 20px; text-align:center; font-size:11px; font-weight:800; letter-spacing:0.12em; text-transform:uppercase; color:#ffffff;">
                            &#9888;&#65039; PERINGATAN BAHAYA DINI &bull; SEGERA WASPADA &#9888;&#65039;
                        </td>
                    </tr>

                    {{-- Deep Red Danger Header Banner --}}
                    <tr>
                        <td style="background-color:{{ $bannerDark }}; background-image:linear-gradient(135deg, {{ $bannerDark }} 0%, {{ $bannerBright }} 100%); padding:26px 28px 24px 28px; color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="font-size:15px; font-weight:800; letter-spacing:0.12em; color:#ffffff;">
                                        KALDERA.
                                    </td>
                                    <td align="right">
                                        <span style="display:inline-block; background-color:{{ $badgeBg }}; color:#fef2f2; font-size:11px; font-weight:800; letter-spacing:0.06em; text-transform:uppercase; padding:5px 12px; border-radius:999px; border:1px solid rgba(254,202,202,0.5);">
                                            &#128680; {{ $status }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px;">
                                <tr>
                                    <td width="56" valign="top">
                                        <div style="width:48px; height:48px; line-height:48px; text-align:center; border-radius:14px; background-color:rgba(255,255,255,0.16); border:2px solid rgba(254,202,202,0.55); font-size:26px;">
                                            &#9888;&#65039;
                                        </div>
                                    </td>
                                    <td valign="middle" style="padding-left:12px;">
                                        <h1 style="margin:0 0 4px 0; font-size:23px; line-height:1.2; font-weight:800; color:#ffffff;">
                                            BAHAYA: {{ $volcanoName }}
                                        </h1>
                                        <p style="margin:0; font-size:13px; line-height:1.45; color:#fee2e2;">
                                            {{ $region }} &bull; Jarak Anda <strong>{{ $distance }} km</strong> dari kawah aktif
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Urgent Red Danger Callout Bar --}}
                    <tr>
                        <td style="background-color:#fee2e2; border-bottom:1px solid #fecaca; padding:12px 28px;">
                            <p style="margin:0; font-size:13px; line-height:1.5; font-weight:700; color:#991b1b;">
                                &#128680; Lokasi Anda ({{ $userLocationName }}) terdeteksi berada di dalam radius {{ $radius }} km dari gunung api berstatus {{ $status }}. Segera bersiap menjauh ke zona aman!
                            </p>
                        </td>
                    </tr>

                    {{-- Greeting & Summary --}}
                    <tr>
                        <td style="padding:22px 28px 14px 28px;">
                            <p style="margin:0 0 8px 0; font-size:15px; font-weight:700; color:#0f172a;">
                                Halo {{ $recipientName }},
                            </p>
                            <p style="margin:0; font-size:14px; line-height:1.65; color:#334155;">
                                Sistem pemantauan <strong>KALDERA</strong> mendeteksi aktivitas <strong>{{ $volcanoName }}</strong> pada tingkat <strong>{{ $status }}</strong> (MAGMA Indonesia, PVMBG). Tetap tenang, ikuti arahan evakuasi di bawah ini, dan prioritaskan keselamatan keluarga Anda.
                            </p>
                        </td>
                    </tr>

                    {{-- 3-Column Radius Metrics --}}
                    <tr>
                        <td style="padding:4px 28px 20px 28px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="32%" style="background-color:#fee2e2; border:1px solid #fca5a5; border-radius:14px; padding:12px 10px; text-align:center;">
                                        <div style="font-size:11px; font-weight:700; color:#b91c1c; text-transform:uppercase; letter-spacing:0.04em;">&#128308; Zona Bahaya</div>
                                        <div style="margin-top:4px; font-size:18px; font-weight:800; color:#7f1d1d;">{{ $dangerKm }} km</div>
                                    </td>
                                    <td width="2%">&nbsp;</td>
                                    <td width="32%" style="background-color:#fef3c7; border:1px solid #fcd34d; border-radius:14px; padding:12px 10px; text-align:center;">
                                        <div style="font-size:11px; font-weight:700; color:#b45309; text-transform:uppercase; letter-spacing:0.04em;">&#128993; Waspada</div>
                                        <div style="margin-top:4px; font-size:18px; font-weight:800; color:#78350f;">{{ $cautionKm }} km</div>
                                    </td>
                                    <td width="2%">&nbsp;</td>
                                    <td width="32%" style="background-color:#d1fae5; border:1px solid #6ee7b7; border-radius:14px; padding:12px 10px; text-align:center;">
                                        <div style="font-size:11px; font-weight:700; color:#047857; text-transform:uppercase; letter-spacing:0.04em;">&#128994; Zona Aman</div>
                                        <div style="margin-top:4px; font-size:18px; font-weight:800; color:#065f46;">&gt; {{ $safeBeyondKm }} km</div>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin-top:8px; font-size:11px; color:#64748b; text-align:center;">
                                Sumber radius: {{ $zoneSourceLabel }}
                            </div>
                        </td>
                    </tr>

                    {{-- Safe Zone Map & Evacuation Direction Card --}}
                    <tr>
                        <td style="padding:0 28px 20px 28px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border-radius:16px; border:1px solid #e2e8f0; overflow:hidden;">
                                <tr>
                                    <td style="padding:16px 18px 12px 18px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="font-size:14px; font-weight:800; color:#0f172a;">
                                                    Peta &amp; Arah Tempat Aman
                                                </td>
                                                <td align="right">
                                                    <span style="display:inline-block; background-color:#d1fae5; color:#065f46; font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px;">
                                                        Arah {{ $evacCompass }} ({{ $evacBearing }}&deg;)
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                        <p style="margin:8px 0 0 0; font-size:13px; line-height:1.55; color:#334155;">
                                            Jauhi kawah ke arah <strong>{{ $evacCompass }}</strong> sejauh minimal <strong>{{ $moveDistanceKm }} km</strong> agar berada di luar radius aman (<strong>&gt; {{ $safeBeyondKm }} km</strong>).
                                        </p>
                                    </td>
                                </tr>

                                @if (! empty($staticMapUrl))
                                    <tr>
                                        <td style="padding:0 18px;">
                                            <a href="{{ $googleMapsRouteUrl ?? $kalderaMapUrl }}" target="_blank" rel="noopener noreferrer" style="display:block; text-decoration:none;">
                                                <img
                                                    src="{{ $staticMapUrl }}"
                                                    alt="Peta lokasi {{ $volcanoName }} dan titik aman di arah {{ $evacCompass }}"
                                                    width="508"
                                                    style="display:block; width:100%; max-width:508px; height:auto; border-radius:12px; border:1px solid #cbd5e1; background-color:#e2e8f0;"
                                                />
                                            </a>
                                        </td>
                                    </tr>
                                @endif

                                <tr>
                                    <td style="padding:12px 18px 16px 18px;">
                                        {{-- Map Legend --}}
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:14px;">
                                            <tr>
                                                <td style="font-size:11px; color:#475569; line-height:1.6;">
                                                    <span style="display:inline-block; width:8px; height:8px; border-radius:999px; background-color:#ef4444; margin-right:4px;"></span><strong>Merah:</strong> Kawah {{ $volcanoName }}
                                                    &nbsp;&nbsp;
                                                    <span style="display:inline-block; width:8px; height:8px; border-radius:999px; background-color:#2563eb; margin-right:4px;"></span><strong>Biru:</strong> Posisi Anda
                                                    &nbsp;&nbsp;
                                                    <span style="display:inline-block; width:8px; height:8px; border-radius:999px; background-color:#10b981; margin-right:4px;"></span><strong>Hijau:</strong> Titik Zona Aman
                                                </td>
                                            </tr>
                                            @if (is_array($safePoint))
                                                <tr>
                                                    <td style="padding-top:4px; font-size:11px; color:#64748b;">
                                                        Koordinat Titik Aman: <strong>{{ number_format($safePoint['lat'], 4, '.', '') }}, {{ number_format($safePoint['lon'], 4, '.', '') }}</strong>
                                                    </td>
                                                </tr>
                                            @endif
                                        </table>

                                        {{-- Primary Action Buttons --}}
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                @if (! empty($googleMapsRouteUrl))
                                                    <td width="49%" align="center" style="background-color:#059669; border-radius:12px;">
                                                        <a href="{{ $googleMapsRouteUrl }}" target="_blank" rel="noopener noreferrer" style="display:block; padding:12px 10px; font-size:13px; font-weight:700; color:#ffffff; text-decoration:none;">
                                                            Rute ke Tempat Aman &rarr;
                                                        </a>
                                                    </td>
                                                    <td width="2%">&nbsp;</td>
                                                @endif
                                                <td width="{{ ! empty($googleMapsRouteUrl) ? '49%' : '100%' }}" align="center" style="background-color:#b91c1c; border-radius:12px;">
                                                    <a href="{{ $kalderaMapUrl }}" target="_blank" rel="noopener noreferrer" style="display:block; padding:12px 10px; font-size:13px; font-weight:700; color:#ffffff; text-decoration:none;">
                                                        Buka Peta Radius KALDERA
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>

                                        @if (! empty($googleMapsShelterUrl))
                                            <div style="margin-top:10px; text-align:center;">
                                                <a href="{{ $googleMapsShelterUrl }}" target="_blank" rel="noopener noreferrer" style="font-size:12px; font-weight:600; color:#047857; text-decoration:underline;">
                                                    Cari Posko Pengungsian &amp; Rumah Sakit di Area Aman (Google Maps) &rarr;
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Ash Wind Direction --}}
                    @if (! empty($ashWindLabel))
                        <tr>
                            <td style="padding:0 28px 16px 28px;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fffbeb; border-radius:14px; border:1px solid #fde68a;">
                                    <tr>
                                        <td style="padding:14px 16px;">
                                            <div style="font-size:12px; font-weight:700; color:#92400e; text-transform:uppercase; letter-spacing:0.04em;">
                                                &#9888;&#65039; Arah Angin &amp; Sebaran Abu: {{ $ashWindLabel }}
                                            </div>
                                            @if (! empty($ashWindDescription))
                                                <p style="margin:6px 0 0 0; font-size:13px; line-height:1.55; color:#78350f;">
                                                    {{ $ashWindDescription }}
                                                </p>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endif

                    {{-- Official PVMBG Recommendation --}}
                    @if (! empty($recommendation))
                        <tr>
                            <td style="padding:0 28px 18px 28px;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fef2f2; border-left:4px solid #dc2626; border-radius:0 12px 12px 0;">
                                    <tr>
                                        <td style="padding:14px 16px;">
                                            <div style="font-size:12px; font-weight:700; color:#991b1b; text-transform:uppercase; letter-spacing:0.04em;">
                                                Rekomendasi Resmi PVMBG
                                            </div>
                                            <p style="margin:6px 0 0 0; font-size:13px; line-height:1.6; color:#334155;">
                                                {{ $recommendation }}
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endif

                    {{-- Quick Safety Checklist & Emergency Numbers --}}
                    <tr>
                        <td style="padding:0 28px 24px 28px;">
                            <div style="font-size:13px; font-weight:800; color:#0f172a; margin-bottom:8px;">
                                Langkah Cepat Keselamatan
                            </div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px; line-height:1.6; color:#334155;">
                                <tr>
                                    <td valign="top" width="20" style="color:#dc2626; font-weight:800;">1.</td>
                                    <td style="padding-bottom:4px;">Gunakan masker N95/medis &amp; kacamata pelindung bila terjadi hujan abu.</td>
                                </tr>
                                <tr>
                                    <td valign="top" width="20" style="color:#dc2626; font-weight:800;">2.</td>
                                    <td style="padding-bottom:4px;">Bawa <strong>Tas Siaga Bencana</strong> (air minum, obat, senter, dokumen penting) dan utamakan lansia &amp; anak-anak.</td>
                                </tr>
                                <tr>
                                    <td valign="top" width="20" style="color:#dc2626; font-weight:800;">3.</td>
                                    <td>Jauhi lembah dan aliran sungai yang berhulu di puncak gunung untuk menghindari ancaman lahar.</td>
                                </tr>
                            </table>

                            {{-- Red Emergency Numbers --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px; background-color:#fee2e2; border:1px solid #fca5a5; border-radius:14px;">
                                <tr>
                                    <td style="padding:14px 16px; text-align:center;">
                                        <div style="font-size:11px; font-weight:800; color:#991b1b; text-transform:uppercase; letter-spacing:0.06em; margin-bottom:8px;">
                                            &#128680; Nomor Darurat Nasional (Ketuk untuk Panggil)
                                        </div>
                                        <a href="tel:112" style="display:inline-block; background-color:#dc2626; color:#ffffff; font-size:12px; font-weight:700; text-decoration:none; padding:6px 11px; border-radius:999px; margin:2px;">112 Darurat</a>
                                        <a href="tel:115" style="display:inline-block; background-color:#dc2626; color:#ffffff; font-size:12px; font-weight:700; text-decoration:none; padding:6px 11px; border-radius:999px; margin:2px;">115 BASARNAS</a>
                                        <a href="tel:117" style="display:inline-block; background-color:#dc2626; color:#ffffff; font-size:12px; font-weight:700; text-decoration:none; padding:6px 11px; border-radius:999px; margin:2px;">117 BNPB</a>
                                        <a href="tel:119" style="display:inline-block; background-color:#dc2626; color:#ffffff; font-size:12px; font-weight:700; text-decoration:none; padding:6px 11px; border-radius:999px; margin:2px;">119 Ambulans</a>
                                        <a href="tel:113" style="display:inline-block; background-color:#dc2626; color:#ffffff; font-size:12px; font-weight:700; text-decoration:none; padding:6px 11px; border-radius:999px; margin:2px;">113 Damkar</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#fef2f2; border-top:1px solid #fecaca; padding:16px 28px; text-align:center; font-size:11px; line-height:1.6; color:#7f1d1d;">
                            Sumber data: <strong>MAGMA Indonesia, PVMBG (Badan Geologi ESDM)</strong> &bull; Pembaruan: {{ $updatedAt }}<br>
                            Aplikasi KALDERA merupakan alat bantu mitigasi bencana dan bukan kanal peringatan resmi PVMBG.
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
