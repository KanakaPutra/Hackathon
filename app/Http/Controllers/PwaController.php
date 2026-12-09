<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class PwaController extends Controller
{
    /**
     * Serve the Web App Manifest for Progressive Web App installation.
     */
    public function manifest(): JsonResponse
    {
        if (! config('pwa.enabled', true)) {
            abort(404);
        }

        /** @var array<int, array<string, mixed>> $icons */
        $icons = config('pwa.icons', []);
        /** @var array<int, array<string, mixed>> $shortcuts */
        $shortcuts = config('pwa.shortcuts', []);

        $payload = [
            'id' => (string) config('pwa.start_url', '/'),
            'name' => (string) config('pwa.name', config('app.name', 'Laravel')),
            'short_name' => (string) config('pwa.short_name', config('app.name', 'Laravel')),
            'description' => (string) config('pwa.description', ''),
            'start_url' => (string) config('pwa.start_url', '/'),
            'scope' => (string) config('pwa.scope', '/'),
            'display' => (string) config('pwa.display', 'standalone'),
            'orientation' => (string) config('pwa.orientation', 'any'),
            'theme_color' => (string) config('pwa.theme_color', '#0a0a0a'),
            'background_color' => (string) config('pwa.background_color', '#0a0a0a'),
            'lang' => (string) config('pwa.lang', 'en'),
            'icons' => $icons,
            'shortcuts' => $shortcuts,
        ];

        return response()
            ->json($payload, 200, [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                'Cache-Control' => 'public, max-age=3600',
            ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Serve the dynamically configured Service Worker script at /sw.js.
     */
    public function serviceWorker(): Response
    {
        if (! config('pwa.enabled', true)) {
            $unregisterScript = <<<'JS'
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', async () => {
    const cacheNames = await caches.keys();
    await Promise.all(cacheNames.map((name) => caches.delete(name)));
    await self.registration.unregister();
});
JS;

            return response($unregisterScript, 200, [
                'Content-Type' => 'application/javascript; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
                'Service-Worker-Allowed' => '/',
            ]);
        }

        $swPath = resource_path('js/sw.js');
        $swTemplate = File::exists($swPath) ? File::get($swPath) : '';

        $precacheUrls = $this->resolvePrecacheUrls();
        $version = $this->resolveCacheVersion($swTemplate, $precacheUrls);

        /** @var array<string, mixed> $swConfig */
        $swConfig = config('pwa.service_worker', []);
        /** @var array<string, int> $maxEntries */
        $maxEntries = is_array($swConfig['max_entries'] ?? null) ? $swConfig['max_entries'] : [];

        $runtimeConfig = [
            'cachePrefix' => (string) ($swConfig['cache_prefix'] ?? 'laravel-pwa'),
            'version' => $version,
            'offlineUrl' => (string) ($swConfig['offline_url'] ?? '/offline'),
            'skipWaiting' => (bool) ($swConfig['skip_waiting'] ?? true),
            'navigationPreload' => (bool) ($swConfig['navigation_preload'] ?? true),
            'networkTimeoutMs' => (int) ($swConfig['network_timeout_ms'] ?? 3500),
            'precacheUrls' => $precacheUrls,
            'warmPageUrls' => array_values(array_filter(
                is_array($swConfig['warm_page_urls'] ?? null) ? $swConfig['warm_page_urls'] : [],
                static fn (mixed $url): bool => is_string($url) && $url !== ''
            )),
            'excludedPaths' => array_values(array_filter(
                is_array($swConfig['excluded_paths'] ?? null) ? $swConfig['excluded_paths'] : [],
                static fn (mixed $path): bool => is_string($path) && $path !== ''
            )),
            'immutableAssetPrefixes' => array_values(array_filter(
                is_array($swConfig['immutable_asset_prefixes'] ?? null) ? $swConfig['immutable_asset_prefixes'] : [],
                static fn (mixed $prefix): bool => is_string($prefix) && $prefix !== ''
            )),
            'frameworkAssetPrefixes' => array_values(array_filter(
                is_array($swConfig['framework_asset_prefixes'] ?? null) ? $swConfig['framework_asset_prefixes'] : [],
                static fn (mixed $prefix): bool => is_string($prefix) && $prefix !== ''
            )),
            'staticAssetExtensions' => array_values(array_filter(
                is_array($swConfig['static_asset_extensions'] ?? null) ? $swConfig['static_asset_extensions'] : [],
                static fn (mixed $ext): bool => is_string($ext) && $ext !== ''
            )),
            'apiCachePrefixes' => array_values(array_filter(
                is_array($swConfig['api_cache_prefixes'] ?? null) ? $swConfig['api_cache_prefixes'] : [],
                static fn (mixed $prefix): bool => is_string($prefix) && $prefix !== ''
            )),
            'maxEntries' => [
                'pages' => (int) ($maxEntries['pages'] ?? 40),
                'assets' => (int) ($maxEntries['assets'] ?? 120),
                'api' => (int) ($maxEntries['api'] ?? 40),
            ],
        ];

        $encodedConfig = json_encode($runtimeConfig, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $script = "const __PWA_CONFIG__ = {$encodedConfig};\n\n{$swTemplate}";

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    /**
     * Render the offline fallback view.
     */
    public function offline(): Response|View
    {
        return response()
            ->view('pwa.offline')
            ->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * Collect precacheable URLs including static assets and built Vite bundles.
     *
     * @return list<string>
     */
    private function resolvePrecacheUrls(): array
    {
        /** @var array<int, mixed> $configuredUrls */
        $configuredUrls = config('pwa.service_worker.precache_urls', []);
        $urls = [];

        foreach ($configuredUrls as $url) {
            if (! is_string($url) || $url === '') {
                continue;
            }

            if ($this->shouldSkipMissingPublicAsset($url)) {
                continue;
            }

            $urls[] = $url;
        }

        if (config('pwa.service_worker.precache_vite_assets', true) && ! File::exists(public_path('hot'))) {
            $urls = array_merge($urls, $this->resolveViteBuildAssets());
        }

        return array_values(array_unique($urls));
    }

    /**
     * Discover built Vite assets from public/build/manifest.json.
     *
     * @return list<string>
     */
    private function resolveViteBuildAssets(): array
    {
        $manifestPath = public_path('build/manifest.json');
        if (! File::exists($manifestPath)) {
            return [];
        }

        try {
            /** @var mixed $manifest */
            $manifest = json_decode(File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [];
        }

        if (! is_array($manifest)) {
            return [];
        }

        $assets = [];

        foreach ($manifest as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $files = [];
            if (is_string($entry['file'] ?? null)) {
                $files[] = $entry['file'];
            }

            foreach (['css', 'assets'] as $listKey) {
                if (is_array($entry[$listKey] ?? null)) {
                    foreach ($entry[$listKey] as $nestedFile) {
                        if (is_string($nestedFile)) {
                            $files[] = $nestedFile;
                        }
                    }
                }
            }

            foreach ($files as $file) {
                $relativePath = ltrim($file, '/');
                if (File::exists(public_path('build/'.$relativePath))) {
                    $assets[] = '/build/'.$relativePath;
                }
            }
        }

        return array_values(array_unique($assets));
    }

    /**
     * Skip static file URLs that do not exist in public/ so SW install never 404s.
     */
    private function shouldSkipMissingPublicAsset(string $url): bool
    {
        $staticPrefixes = ['/images/', '/js/', '/css/', '/build/', '/favicon.', '/apple-touch-icon'];
        foreach ($staticPrefixes as $prefix) {
            if (str_starts_with($url, $prefix)) {
                return ! File::exists(public_path(ltrim($url, '/')));
            }
        }

        return false;
    }

    /**
     * Compute a deterministic cache version hash based on config, SW source, and Vite manifest.
     *
     * @param  list<string>  $precacheUrls
     */
    private function resolveCacheVersion(string $swTemplate, array $precacheUrls): string
    {
        $baseVersion = (string) config('pwa.service_worker.cache_version', 'v1');
        $manifestPath = public_path('build/manifest.json');
        $manifestHash = File::exists($manifestPath) && ! File::exists(public_path('hot'))
            ? md5_file($manifestPath)
            : 'dev';

        $assetHashes = [];
        foreach ($precacheUrls as $url) {
            $publicFile = public_path(ltrim($url, '/'));
            if (is_file($publicFile)) {
                $assetHashes[] = $url.':'.md5_file($publicFile);
            }
        }

        $fingerprint = md5(implode('|', [
            $baseVersion,
            md5($swTemplate),
            (string) $manifestHash,
            (string) json_encode($precacheUrls),
            implode(',', $assetHashes),
        ]));

        return "{$baseVersion}-".substr($fingerprint, 0, 10);
    }
}
