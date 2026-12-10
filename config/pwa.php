<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Progressive Web App (PWA) Status
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('PWA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Web App Manifest Metadata
    |--------------------------------------------------------------------------
    */
    'name' => env('PWA_NAME', env('APP_NAME', 'Laravel')),
    'short_name' => env('PWA_SHORT_NAME', env('APP_NAME', 'Laravel')),
    'description' => env('PWA_DESCRIPTION', 'Progressive Web Application built with Laravel.'),
    'start_url' => '/',
    'scope' => '/',
    'display' => env('PWA_DISPLAY', 'standalone'),
    'orientation' => env('PWA_ORIENTATION', 'any'),
    'theme_color' => env('PWA_THEME_COLOR', '#0a0a0a'),
    'background_color' => env('PWA_BACKGROUND_COLOR', '#0a0a0a'),
    'lang' => str_replace('_', '-', (string) env('APP_LOCALE', 'en')),

    'icons' => [
        [
            'src' => '/images/icons/icon-192x192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => '/images/icons/icon-512x512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => '/images/icons/icon-maskable-512x512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
        [
            'src' => '/favicon.svg',
            'sizes' => 'any',
            'type' => 'image/svg+xml',
            'purpose' => 'any',
        ],
    ],

    'shortcuts' => [
        [
            'name' => 'Peta',
            'short_name' => 'Peta',
            'description' => 'Buka peta mitigasi bencana',
            'url' => '/',
            'icons' => [
                [
                    'src' => '/images/icons/icon-192x192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
            ],
        ],
        [
            'name' => 'Gunung Api',
            'short_name' => 'Gunung Api',
            'description' => 'Pantau aktivitas gunung api',
            'url' => '/gunung-api',
            'icons' => [
                [
                    'src' => '/images/icons/icon-192x192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Service Worker & Caching Strategy Configuration
    |--------------------------------------------------------------------------
    */
    'service_worker' => [
        'cache_prefix' => env('PWA_CACHE_PREFIX', 'laravel-pwa'),
        'cache_version' => env('PWA_CACHE_VERSION', 'v1'),
        'offline_url' => '/offline',
        'skip_waiting' => (bool) env('PWA_SKIP_WAITING', true),
        'navigation_preload' => (bool) env('PWA_NAVIGATION_PRELOAD', true),
        'network_timeout_ms' => (int) env('PWA_NETWORK_TIMEOUT_MS', 3500),
        'precache_vite_assets' => (bool) env('PWA_PRECACHE_VITE_ASSETS', true),

        'precache_urls' => [
            '/offline',
            '/manifest.webmanifest',
            '/knowledge.json',
            '/js/pwa.js',
            '/js/navbar.js',
            '/js/wind-status.js',
            '/js/disaster-map.js',
            '/js/mitigation-hub.js',
            '/js/kaldera-chat-core.js',
            '/js/kaldera-chatbot.js',
            '/js/gunung-api-detail.js',
            '/favicon.ico',
            '/favicon.svg',
            '/apple-touch-icon.png',
            '/images/branding/kaldera-logo.png',
            '/images/branding/kaldera-mark.png',
            '/images/branding/kalderai-logo.png',
            '/images/branding/kalderai-mark.png',
            '/images/icons/icon-192x192.png',
            '/images/icons/icon-512x512.png',
            '/images/icons/icon-maskable-512x512.png',
        ],

        /*
        | Public HTML pages to warm-cache into the runtime pages cache on install.
        | Cleared automatically on logout via CLEAR_USER_CACHE.
        */
        'warm_page_urls' => [
            '/',
        ],

        /*
        | Paths that must never be cached into runtime page/API caches.
        | Requests to these paths still fall back to /offline when navigating offline.
        */
        'excluded_paths' => [
            '/sw.js',
            '/up',
            '/login',
            '/register',
            '/logout',
            '/forgot-password',
            '/reset-password',
            '/verify-email',
            '/email',
            '/confirm-password',
            '/user',
            '/two-factor-challenge',
            '/settings',
            '/passkeys',
            '/sanctum',
            '/storage',
            '/.well-known',
        ],

        /*
        | Path prefixes treated as immutable build artifacts (Cache-First).
        */
        'immutable_asset_prefixes' => [
            '/build/assets/',
        ],

        /*
        | Path prefixes treated as runtime-cached static framework scripts/styles (Stale-While-Revalidate).
        */
        'framework_asset_prefixes' => [
            '/flux/',
        ],

        /*
        | File extensions treated as static assets (Stale-While-Revalidate).
        */
        'static_asset_extensions' => [
            'css',
            'js',
            'mjs',
            'json',
            'woff',
            'woff2',
            'ttf',
            'otf',
            'eot',
            'png',
            'jpg',
            'jpeg',
            'gif',
            'webp',
            'avif',
            'svg',
            'ico',
            'webmanifest',
        ],

        /*
        | API route prefixes eligible for Network-First offline fallback (GET only, non-auth).
        */
        'api_cache_prefixes' => [
            '/api/',
        ],

        'max_entries' => [
            'pages' => 40,
            'assets' => 120,
            'api' => 40,
        ],
    ],
];
