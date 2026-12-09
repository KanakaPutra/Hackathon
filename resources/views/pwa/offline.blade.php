<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ __('Offline') }} - {{ config('pwa.name', config('app.name', 'Laravel')) }}</title>
        <meta name="theme-color" content="{{ config('pwa.theme_color', '#0a0a0a') }}" />
        <link rel="icon" href="/favicon.ico" sizes="any" />
        <link rel="icon" href="/favicon.svg" type="image/svg+xml" />
        <script>
            (() => {
                try {
                    const pref = localStorage.getItem('flux.appearance') || 'system';
                    const isDark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.classList.toggle('light', !isDark);
                } catch {}
            })();
        </script>
        <style>
            :root {
                color-scheme: light dark;
                --bg: #fdfdfc;
                --card: #ffffff;
                --border: #e4e4e7;
                --text: #18181b;
                --muted: #71717a;
                --btn-bg: #18181b;
                --btn-text: #ffffff;
                --badge-bg: #fef3c7;
                --badge-text: #92400e;
                --chip-bg: #f4f4f5;
            }
            html.dark {
                color-scheme: dark;
                --bg: #0a0a0a;
                --card: #161615;
                --border: #27272a;
                --text: #ededec;
                --muted: #a1a1aa;
                --btn-bg: #ededec;
                --btn-text: #18181b;
                --badge-bg: rgba(245, 158, 11, 0.14);
                --badge-text: #fbbf24;
                --chip-bg: #27272a;
            }
            @media (prefers-color-scheme: dark) {
                :root:not(.light) {
                    --bg: #0a0a0a;
                    --card: #161615;
                    --border: #27272a;
                    --text: #ededec;
                    --muted: #a1a1aa;
                    --btn-bg: #ededec;
                    --btn-text: #18181b;
                    --badge-bg: rgba(245, 158, 11, 0.14);
                    --badge-text: #fbbf24;
                    --chip-bg: #27272a;
                }
            }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                padding: 1.5rem;
                background: var(--bg);
                color: var(--text);
                font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, sans-serif;
                line-height: 1.5;
            }
            .card {
                width: 100%;
                max-width: 28rem;
                background: var(--card);
                border: 1px solid var(--border);
                border-radius: 1rem;
                padding: 2rem;
                box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
            }
            .brand {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                margin-bottom: 1.25rem;
            }
            .logo-box {
                width: 2.5rem;
                height: 2.5rem;
                border-radius: 0.625rem;
                background: #0a0a0a;
                color: #ff2d20;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: 1px solid #27272a;
            }
            .badge {
                display: inline-flex;
                align-items: center;
                gap: 0.4rem;
                padding: 0.25rem 0.65rem;
                border-radius: 9999px;
                font-size: 0.75rem;
                font-weight: 600;
                background: var(--badge-bg);
                color: var(--badge-text);
                margin-bottom: 0.75rem;
            }
            .dot {
                width: 0.45rem;
                height: 0.45rem;
                border-radius: 9999px;
                background: currentColor;
            }
            h1 {
                margin: 0 0 0.5rem;
                font-size: 1.35rem;
                font-weight: 600;
            }
            p {
                margin: 0 0 1.5rem;
                color: var(--muted);
                font-size: 0.925rem;
            }
            .actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.65rem;
            }
            .btn {
                appearance: none;
                border: 1px solid transparent;
                border-radius: 0.5rem;
                padding: 0.6rem 1rem;
                font-size: 0.875rem;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .btn-primary {
                background: var(--btn-bg);
                color: var(--btn-text);
            }
            .btn-secondary {
                background: transparent;
                border-color: var(--border);
                color: var(--text);
            }
            .cached-section {
                margin-top: 1.5rem;
                padding-top: 1.25rem;
                border-top: 1px solid var(--border);
                display: none;
            }
            .cached-title {
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: var(--muted);
                margin: 0 0 0.65rem;
            }
            .cached-links {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .cached-link {
                font-size: 0.8rem;
                padding: 0.3rem 0.65rem;
                border-radius: 0.45rem;
                background: var(--chip-bg);
                color: var(--text);
                text-decoration: none;
            }
        </style>
    </head>
    <body>
        <main class="card">
            <div class="brand">
                <span class="logo-box" aria-hidden="true">
                    <x-app-logo-icon style="width: 1.25rem; height: 1.25rem;" />
                </span>
                <strong>{{ config('pwa.name', config('app.name', 'Laravel')) }}</strong>
            </div>

            <div class="badge" id="network-badge">
                <span class="dot"></span>
                <span id="network-badge-text">{{ __('Offline') }}</span>
            </div>

            <h1>{{ __('Anda sedang offline') }}</h1>
            <p>
                {{ __('Koneksi internet tidak tersedia saat ini. Halaman ini belum tersimpan di cache lokal, atau silakan periksa jaringan Anda lalu coba lagi.') }}
            </p>

            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">
                    {{ __('Coba Lagi') }}
                </button>
                <a href="/" class="btn btn-secondary">
                    {{ __('Kembali ke Beranda') }}
                </a>
            </div>

            <section class="cached-section" id="cached-pages-section">
                <h2 class="cached-title">{{ __('Halaman tersedia offline') }}</h2>
                <div class="cached-links" id="cached-pages-list"></div>
            </section>
        </main>

        <script>
            window.addEventListener('online', () => {
                const badgeText = document.getElementById('network-badge-text');
                if (badgeText) {
                    badgeText.textContent = 'Online — memuat ulang...';
                }
                window.location.reload();
            });

            (async () => {
                if (!('caches' in window)) {
                    return;
                }
                try {
                    const cacheNames = await caches.keys();
                    const pageCaches = cacheNames.filter((name) => name.includes('-pages-'));
                    const urls = new Set();

                    for (const cacheName of pageCaches) {
                        const cache = await caches.open(cacheName);
                        const requests = await cache.keys();
                        for (const req of requests) {
                            const path = new URL(req.url).pathname;
                            if (path !== '/offline') {
                                urls.add(path);
                            }
                        }
                    }

                    if (urls.size > 0) {
                        const section = document.getElementById('cached-pages-section');
                        const list = document.getElementById('cached-pages-list');
                        if (section && list) {
                            urls.forEach((path) => {
                                const link = document.createElement('a');
                                link.href = path;
                                link.className = 'cached-link';
                                link.textContent = path === '/' ? '/ (Beranda)' : path;
                                list.appendChild(link);
                            });
                            section.style.display = 'block';
                        }
                    }
                } catch {
                    // Ignore cache inspection errors
                }
            })();
        </script>
    </body>
</html>
