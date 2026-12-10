/* eslint-disable no-restricted-globals */

const CONFIG =
    typeof __PWA_CONFIG__ !== 'undefined'
        ? __PWA_CONFIG__
        : {
              cachePrefix: 'laravel-pwa',
              version: 'v1',
              offlineUrl: '/offline',
              skipWaiting: true,
              navigationPreload: true,
              networkTimeoutMs: 3500,
              precacheUrls: ['/offline'],
              warmPageUrls: ['/'],
              excludedPaths: ['/sw.js', '/login', '/register', '/logout', '/settings', '/up'],
              immutableAssetPrefixes: ['/build/assets/'],
              frameworkAssetPrefixes: ['/flux/'],
              staticAssetExtensions: ['css', 'js', 'json', 'woff2', 'woff', 'png', 'svg', 'ico', 'webp', 'webmanifest'],
              apiCachePrefixes: ['/api/'],
              maxEntries: {
                  pages: 40,
                  assets: 120,
                  api: 40,
              },
          };

const CACHE_NAMES = {
    precache: `${CONFIG.cachePrefix}-precache-${CONFIG.version}`,
    assets: `${CONFIG.cachePrefix}-assets-${CONFIG.version}`,
    pages: `${CONFIG.cachePrefix}-pages-${CONFIG.version}`,
    api: `${CONFIG.cachePrefix}-api-${CONFIG.version}`,
};

const ACTIVE_CACHES = new Set(Object.values(CACHE_NAMES));

/**
 * Determine whether a pathname matches any configured prefix safely.
 */
function matchesPrefix(pathname, prefixes) {
    return prefixes.some((prefix) => pathname === prefix || pathname.startsWith(prefix.endsWith('/') ? prefix : `${prefix}/`) || pathname.startsWith(prefix));
}

function isExcludedPath(pathname) {
    if (matchesPrefix(pathname, CONFIG.excludedPaths)) {
        return true;
    }

    return /^\/livewire-[a-z0-9]+\/(preview-file|update|upload-file)/i.test(pathname);
}

function isLivewireStaticAsset(pathname) {
    return /^\/livewire-[a-z0-9]+\/(livewire(\.csp)?(\.min)?\.js(\.map)?|(css|js)\/.+\.(css|js))$/i.test(pathname);
}

function isImmutableAsset(pathname) {
    return matchesPrefix(pathname, CONFIG.immutableAssetPrefixes);
}

function isStaticAsset(pathname) {
    if (matchesPrefix(pathname, CONFIG.frameworkAssetPrefixes) || isLivewireStaticAsset(pathname)) {
        return true;
    }

    const lastDot = pathname.lastIndexOf('.');
    if (lastDot === -1) {
        return false;
    }

    const extension = pathname.slice(lastDot + 1).toLowerCase();
    return CONFIG.staticAssetExtensions.includes(extension);
}

function isApiRequest(pathname) {
    return matchesPrefix(pathname, CONFIG.apiCachePrefixes);
}

function isNavigationRequest(request) {
    if (request.mode === 'navigate' || request.headers.has('X-Livewire-Navigate')) {
        return true;
    }

    const accept = request.headers.get('Accept') || '';
    return accept.includes('text/html');
}

function isCacheableResponse(response) {
    if (!response || response.status !== 200 || response.redirected) {
        return false;
    }

    if (response.type !== 'basic' && response.type !== 'cors') {
        return false;
    }

    const cacheControl = (response.headers.get('Cache-Control') || '').toLowerCase();
    return !cacheControl.includes('no-store');
}

function isCacheableApiResponse(response) {
    if (!isCacheableResponse(response)) {
        return false;
    }

    const cacheControl = (response.headers.get('Cache-Control') || '').toLowerCase();
    return !cacheControl.includes('private');
}

async function trimCache(cacheName, maxEntries) {
    if (!maxEntries || maxEntries <= 0) {
        return;
    }

    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    if (keys.length <= maxEntries) {
        return;
    }

    const deleteCount = keys.length - maxEntries;
    await Promise.all(keys.slice(0, deleteCount).map((key) => cache.delete(key)));
}

async function putInCache(cacheName, request, response, maxEntries = 0) {
    const cache = await caches.open(cacheName);
    await cache.put(request, response);
    if (maxEntries > 0) {
        await trimCache(cacheName, maxEntries);
    }
}

async function precacheUrls() {
    const cache = await caches.open(CACHE_NAMES.precache);
    const urls = Array.isArray(CONFIG.precacheUrls) ? CONFIG.precacheUrls : [];

    await Promise.allSettled(
        urls.map(async (url) => {
            const request = new Request(url, { cache: 'reload' });
            const response = await fetch(request);
            if (isCacheableResponse(response)) {
                await cache.put(url, response);
            }
        })
    );

    const warmPages = Array.isArray(CONFIG.warmPageUrls) ? CONFIG.warmPageUrls : [];
    if (warmPages.length > 0) {
        const pagesCache = await caches.open(CACHE_NAMES.pages);
        await Promise.allSettled(
            warmPages.map(async (url) => {
                const response = await fetch(new Request(url, { credentials: 'same-origin' }));
                if (isCacheableResponse(response)) {
                    await pagesCache.put(url, response);
                }
            })
        );
    }
}

async function getOfflineFallbackResponse() {
    const precache = await caches.open(CACHE_NAMES.precache);
    const cachedOffline = await precache.match(CONFIG.offlineUrl);
    if (cachedOffline) {
        return cachedOffline;
    }

    try {
        const networkOffline = await fetch(CONFIG.offlineUrl);
        if (isCacheableResponse(networkOffline)) {
            await precache.put(CONFIG.offlineUrl, networkOffline.clone());
            return networkOffline;
        }
    } catch {
        // Ignore network error when offline
    }

    return new Response(
        '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title></head><body style="font-family:sans-serif;background:#0a0a0a;color:#fafafa;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem;text-align:center"><div><h1 style="margin:0 0 .5rem">You are offline</h1><p style="color:#a1a1aa;margin:0 0 1.25rem">Please check your internet connection and try again.</p><button onclick="location.reload()" style="padding:.6rem 1.2rem;border-radius:.5rem;border:0;background:#fafafa;color:#0a0a0a;font-weight:600;cursor:pointer">Retry</button></div></body></html>',
        {
            status: 503,
            headers: { 'Content-Type': 'text/html; charset=utf-8' },
        }
    );
}

/**
 * Match a request across runtime assets cache first, then precache.
 * Checking runtime assets first ensures background revalidations are never shadowed by precache.
 */
async function matchAssetCaches(request) {
    const assetsCache = await caches.open(CACHE_NAMES.assets);
    const runtimeMatch = await assetsCache.match(request);
    if (runtimeMatch) {
        return runtimeMatch;
    }

    const precache = await caches.open(CACHE_NAMES.precache);
    const exactPrecache = await precache.match(request);
    if (exactPrecache) {
        return exactPrecache;
    }

    return precache.match(request, { ignoreSearch: true });
}

/**
 * Cache-First strategy for immutable Vite hashed assets (/build/assets/*).
 */
async function cacheFirst(request, cacheName, maxEntries) {
    const cached = await matchAssetCaches(request);
    if (cached) {
        return cached;
    }

    const response = await fetch(request);
    if (isCacheableResponse(response)) {
        await putInCache(cacheName, request, response.clone(), maxEntries);
    }
    return response;
}

/**
 * Stale-While-Revalidate strategy for runtime static assets, icons, Flux & Livewire scripts.
 */
async function staleWhileRevalidate(event, request, cacheName, maxEntries) {
    const cached = await matchAssetCaches(request);

    const networkPromise = fetch(request)
        .then(async (response) => {
            if (isCacheableResponse(response)) {
                await putInCache(cacheName, request, response.clone(), maxEntries);
            }
            return response;
        })
        .catch(() => null);

    if (cached) {
        event.waitUntil(networkPromise);
        return cached;
    }

    const networkResponse = await networkPromise;
    if (networkResponse) {
        return networkResponse;
    }

    return new Response('', { status: 504, statusText: 'Gateway Timeout' });
}

/**
 * Network-Only with offline page fallback for auth/settings navigation routes.
 */
async function networkOnlyWithOfflineFallback(event) {
    try {
        const preloaded = event.preloadResponse ? await event.preloadResponse : null;
        if (preloaded) {
            return preloaded;
        }
        return await fetch(event.request);
    } catch {
        return getOfflineFallbackResponse();
    }
}

/**
 * Network-First with Navigation Preload, timeout fallback (when cached), and offline fallback.
 */
async function networkFirstPage(event) {
    const request = event.request;
    const pagesCache = await caches.open(CACHE_NAMES.pages);
    const cachedPage = await pagesCache.match(request);

    const fetchAndUpdate = async () => {
        const preloaded = event.preloadResponse ? await event.preloadResponse : null;
        const response = preloaded || (await fetch(request));

        // Do not store redirects or opaqueredirect (e.g. unauthenticated -> /login).
        if (response.type === 'opaqueredirect' || response.redirected) {
            await pagesCache.delete(request);
            return response;
        }

        if (isCacheableResponse(response)) {
            const contentType = (response.headers.get('Content-Type') || '').toLowerCase();
            if (contentType.includes('text/html')) {
                await putInCache(CACHE_NAMES.pages, request, response.clone(), CONFIG.maxEntries.pages);
            }
        }

        return response;
    };

    if (cachedPage && CONFIG.networkTimeoutMs > 0) {
        const networkPromise = fetchAndUpdate();
        event.waitUntil(networkPromise.catch(() => null));

        const timeoutPromise = new Promise((resolve) => {
            setTimeout(() => resolve(null), CONFIG.networkTimeoutMs);
        });

        try {
            const winner = await Promise.race([networkPromise, timeoutPromise]);
            if (winner) {
                return winner;
            }
            return cachedPage;
        } catch {
            return cachedPage;
        }
    }

    try {
        return await fetchAndUpdate();
    } catch {
        if (cachedPage) {
            return cachedPage;
        }
        return getOfflineFallbackResponse();
    }
}

/**
 * Network-First with cache fallback for public GET /api/* requests.
 */
async function networkFirstApi(request) {
    const apiCache = await caches.open(CACHE_NAMES.api);
    const canCacheRequest = !request.headers.has('Authorization');

    try {
        const response = await fetch(request);
        if (canCacheRequest && isCacheableApiResponse(response)) {
            await putInCache(CACHE_NAMES.api, request, response.clone(), CONFIG.maxEntries.api);
        }
        return response;
    } catch {
        if (canCacheRequest) {
            const cached = await apiCache.match(request);
            if (cached) {
                return cached;
            }
        }

        return new Response(
            JSON.stringify({
                error: 'offline',
                message: 'You are currently offline and no cached response is available.',
            }),
            {
                status: 503,
                headers: { 'Content-Type': 'application/json; charset=utf-8' },
            }
        );
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        precacheUrls().then(() => {
            if (CONFIG.skipWaiting) {
                return self.skipWaiting();
            }
        })
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();
            await Promise.all(
                keys.map((key) => {
                    if (!ACTIVE_CACHES.has(key)) {
                        return caches.delete(key);
                    }
                    return Promise.resolve(false);
                })
            );

            if (CONFIG.navigationPreload && self.registration.navigationPreload) {
                try {
                    await self.registration.navigationPreload.enable();
                } catch {
                    // Navigation preload not supported or failed
                }
            }

            await self.clients.claim();

            const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            clients.forEach((client) => {
                client.postMessage({
                    type: 'SW_ACTIVATED',
                    version: CONFIG.version,
                });
            });
        })()
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET' || request.headers.has('range')) {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin || (url.protocol !== 'http:' && url.protocol !== 'https:')) {
        return;
    }

    const { pathname } = url;

    if (pathname === '/sw.js') {
        return;
    }

    if (isExcludedPath(pathname)) {
        if (isNavigationRequest(request)) {
            event.respondWith(networkOnlyWithOfflineFallback(event));
        }
        return;
    }

    if (isImmutableAsset(pathname)) {
        event.respondWith(cacheFirst(request, CACHE_NAMES.assets, CONFIG.maxEntries.assets));
        return;
    }

    if (isStaticAsset(pathname)) {
        event.respondWith(staleWhileRevalidate(event, request, CACHE_NAMES.assets, CONFIG.maxEntries.assets));
        return;
    }

    if (isApiRequest(pathname)) {
        event.respondWith(networkFirstApi(request));
        return;
    }

    if (isNavigationRequest(request)) {
        if (pathname === CONFIG.offlineUrl) {
            event.respondWith(
                fetch(request).catch(() => getOfflineFallbackResponse())
            );
            return;
        }

        event.respondWith(networkFirstPage(event));
    }
});

self.addEventListener('message', (event) => {
    const data = event.data;
    if (!data || typeof data !== 'object') {
        return;
    }

    if (data.type === 'SKIP_WAITING') {
        self.skipWaiting();
        return;
    }

    if (data.type === 'CLEAR_USER_CACHE') {
        event.waitUntil(
            Promise.all([caches.delete(CACHE_NAMES.pages), caches.delete(CACHE_NAMES.api)]).then(() => {
                event.ports[0]?.postMessage({ ok: true });
            })
        );
        return;
    }

    if (data.type === 'CLEAR_CACHE') {
        event.waitUntil(
            Promise.all(Object.values(CACHE_NAMES).map((name) => caches.delete(name))).then(() => {
                event.ports[0]?.postMessage({ ok: true });
            })
        );
        return;
    }

    if (data.type === 'CACHE_URLS' && Array.isArray(data.urls)) {
        event.waitUntil(
            (async () => {
                const pagesCache = await caches.open(CACHE_NAMES.pages);
                const assetsCache = await caches.open(CACHE_NAMES.assets);

                await Promise.allSettled(
                    data.urls
                        .filter((u) => typeof u === 'string' && u.startsWith('/'))
                        .map(async (u) => {
                            const urlObj = new URL(u, self.location.origin);
                            if (isExcludedPath(urlObj.pathname)) {
                                return;
                            }
                            const response = await fetch(new Request(urlObj.href, { credentials: 'same-origin' }));
                            if (!isCacheableResponse(response)) {
                                return;
                            }
                            const targetCache = isStaticAsset(urlObj.pathname) ? assetsCache : pagesCache;
                            await targetCache.put(urlObj.href, response);
                        })
                );
                event.ports[0]?.postMessage({ ok: true });
            })()
        );
        return;
    }

    if (data.type === 'GET_CACHE_STATS') {
        event.waitUntil(
            (async () => {
                const stats = {};
                let totalEntries = 0;

                for (const [bucket, cacheName] of Object.entries(CACHE_NAMES)) {
                    const cache = await caches.open(cacheName);
                    const keys = await cache.keys();
                    stats[bucket] = {
                        name: cacheName,
                        count: keys.length,
                        urls: keys.map((req) => new URL(req.url).pathname),
                    };
                    totalEntries += keys.length;
                }

                event.ports[0]?.postMessage({
                    version: CONFIG.version,
                    totalEntries,
                    caches: stats,
                });
            })()
        );
    }
});
