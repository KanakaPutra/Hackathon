<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MAGMA Indonesia (PVMBG) API Configuration
    |--------------------------------------------------------------------------
    | Credentials must ONLY be used on the backend server via environment
    | variables and never exposed in client-side JavaScript or repositories.
    */
    'base_url' => rtrim((string) env('MAGMA_API_BASE_URL', 'https://vsi.esdm.go.id/data'), '/'),
    'app_id' => env('MAGMA_APP_ID'),
    'secret_key' => env('MAGMA_SECRET_KEY'),
    'token_ttl_minutes' => max(55, (int) env('MAGMA_TOKEN_TTL_MINUTES', 1440)),
    'cache_ttl_seconds' => max(60, (int) env('MAGMA_CACHE_TTL_SECONDS', 120)),
    'alert_radius_km' => max(1.0, (float) env('MAGMA_ALERT_RADIUS_KM', 15.0)),
    'alert_min_level' => max(1, min(4, (int) env('MAGMA_ALERT_MIN_LEVEL', 3))),
    'alert_cooldown_minutes' => max(5, (int) env('MAGMA_ALERT_COOLDOWN_MINUTES', 360)),

    /*
    |--------------------------------------------------------------------------
    | Mandatory Attribution & Non-Official Channel Notice
    |--------------------------------------------------------------------------
    */
    'attribution' => [
        'source' => 'MAGMA Indonesia, PVMBG',
        'official_url' => 'https://magma.esdm.go.id',
        'disclaimer' => 'Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Geographic Reference Coordinates of Indonesian Volcanoes
    |--------------------------------------------------------------------------
    | Used strictly for distance/bearing and ash-wind direction estimation.
    | Official activity levels must always come directly from MAGMA API.
    */
    'volcano_coordinates' => [
        ['slug' => 'merapi', 'name' => 'Gunung Merapi', 'region' => 'DI Yogyakarta & Jawa Tengah', 'latitude' => -7.5407, 'longitude' => 110.4457, 'elevation_m' => 2968],
        ['slug' => 'semeru', 'name' => 'Gunung Semeru', 'region' => 'Jawa Timur', 'latitude' => -8.1077, 'longitude' => 112.9224, 'elevation_m' => 3676],
        ['slug' => 'bromo', 'name' => 'Gunung Bromo', 'region' => 'Jawa Timur', 'latitude' => -7.9425, 'longitude' => 112.9530, 'elevation_m' => 2329],
        ['slug' => 'kelud', 'name' => 'Gunung Kelud', 'region' => 'Jawa Timur', 'latitude' => -7.9300, 'longitude' => 112.3080, 'elevation_m' => 1731],
        ['slug' => 'tangkuban-parahu', 'name' => 'Gunung Tangkuban Parahu', 'region' => 'Jawa Barat', 'latitude' => -6.7596, 'longitude' => 107.6098, 'elevation_m' => 2084],
        ['slug' => 'guntur', 'name' => 'Gunung Guntur', 'region' => 'Jawa Barat', 'latitude' => -7.1430, 'longitude' => 107.8400, 'elevation_m' => 2249],
        ['slug' => 'galunggung', 'name' => 'Gunung Galunggung', 'region' => 'Jawa Barat', 'latitude' => -7.2500, 'longitude' => 108.0580, 'elevation_m' => 2168],
        ['slug' => 'slamet', 'name' => 'Gunung Slamet', 'region' => 'Jawa Tengah', 'latitude' => -7.2420, 'longitude' => 109.2080, 'elevation_m' => 3428],
        ['slug' => 'anak-krakatau', 'name' => 'Gunung Anak Krakatau', 'region' => 'Lampung', 'latitude' => -6.1021, 'longitude' => 105.4230, 'elevation_m' => 157],
        ['slug' => 'marapi', 'name' => 'Gunung Marapi', 'region' => 'Sumatera Barat', 'latitude' => -0.3810, 'longitude' => 100.4730, 'elevation_m' => 2891],
        ['slug' => 'sinabung', 'name' => 'Gunung Sinabung', 'region' => 'Sumatera Utara', 'latitude' => 3.1700, 'longitude' => 98.3920, 'elevation_m' => 2460],
        ['slug' => 'agung', 'name' => 'Gunung Agung', 'region' => 'Bali', 'latitude' => -8.3433, 'longitude' => 115.5071, 'elevation_m' => 3142],
        ['slug' => 'rinjani', 'name' => 'Gunung Rinjani', 'region' => 'Nusa Tenggara Barat', 'latitude' => -8.4111, 'longitude' => 116.4573, 'elevation_m' => 3726],
        ['slug' => 'lewotobi', 'name' => 'Gunung Lewotobi Laki-laki', 'region' => 'Nusa Tenggara Timur', 'latitude' => -8.5420, 'longitude' => 122.7750, 'elevation_m' => 1584],
        ['slug' => 'lokon', 'name' => 'Gunung Lokon', 'region' => 'Sulawesi Utara', 'latitude' => 1.3580, 'longitude' => 124.7920, 'elevation_m' => 1580],
        ['slug' => 'ibu', 'name' => 'Gunung Ibu', 'region' => 'Maluku Utara', 'latitude' => 1.4880, 'longitude' => 127.6300, 'elevation_m' => 1325],
    ],

    /*
    |--------------------------------------------------------------------------
    | National Emergency Contacts (Indonesia)
    |--------------------------------------------------------------------------
    */
    'emergency_contacts' => [
        ['label' => 'Darurat Nasional', 'number' => '112', 'description' => 'Layanan panggilan darurat terpadu bebas pulsa'],
        ['label' => 'Basarnas (SAR)', 'number' => '115', 'description' => 'Pencarian dan pertolongan korban bencana'],
        ['label' => 'BNPB', 'number' => '117', 'description' => 'Badan Nasional Penanggulangan Bencana'],
        ['label' => 'Ambulans / Medis', 'number' => '119', 'description' => 'Layanan gawat darurat medis'],
        ['label' => 'Pemadam Kebakaran', 'number' => '113', 'description' => 'Penanganan kebakaran & penyelamatan'],
    ],
];
