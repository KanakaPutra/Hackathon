<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ __('Offline') }} - {{ config('pwa.name', config('app.name', 'Laravel')) }}</title>
        <meta name="theme-color" content="{{ config('pwa.theme_color', '#0a0a0a') }}" />
        <link rel="icon" href="/favicon.ico" sizes="any" />
        <link rel="icon" href="/favicon.svg" type="image/svg+xml" />
        <style>
            :root {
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
            * { box-sizing: border-box; }
            html, body { max-width: 100%; overflow-x: clip; }
            body {
                margin: 0;
                min-height: 100dvh;
                display: grid;
                place-items: center;
                padding: 1rem;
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
                padding: 1.5rem;
                box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
            }
            @media (min-width: 640px) {
                body { padding: 1.5rem; }
                .card { padding: 2rem; }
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
            .ai-box {
                margin-top: 1.5rem;
                padding-top: 1.25rem;
                border-top: 1px solid var(--border);
            }
            .ai-title {
                margin: 0 0 0.35rem;
                font-size: 0.9rem;
                font-weight: 600;
                color: var(--text);
            }
            .ai-subtitle {
                margin: 0 0 0.75rem;
                font-size: 0.78rem;
                color: var(--muted);
            }
            .ai-chips {
                display: flex;
                flex-wrap: wrap;
                gap: 0.4rem;
                margin-bottom: 0.75rem;
            }
            .ai-chip {
                appearance: none;
                border: 1px solid var(--border);
                background: var(--chip-bg);
                color: var(--text);
                border-radius: 9999px;
                padding: 0.32rem 0.7rem;
                font-size: 0.75rem;
                cursor: pointer;
            }
            .ai-form {
                display: flex;
                gap: 0.5rem;
            }
            .ai-input {
                flex: 1;
                min-width: 0;
                border: 1px solid var(--border);
                border-radius: 0.6rem;
                background: #0a0a0a;
                color: var(--text);
                padding: 0.55rem 0.75rem;
                font-size: 0.85rem;
            }
            .ai-answer {
                margin-top: 0.85rem;
                padding: 0.85rem;
                border-radius: 0.75rem;
                border: 1px solid var(--border);
                background: rgba(255, 255, 255, 0.03);
                font-size: 0.84rem;
                display: none;
            }
            .ai-answer-text {
                margin: 0;
                color: var(--text);
                white-space: pre-line;
            }
            .ai-answer-meta {
                margin-top: 0.55rem;
                padding-top: 0.5rem;
                border-top: 1px solid var(--border);
                font-size: 0.72rem;
                color: var(--muted);
            }
            .emergency-row {
                display: flex;
                flex-wrap: wrap;
                gap: 0.4rem;
                margin-top: 0.75rem;
            }
            .emergency-pill {
                display: inline-flex;
                align-items: center;
                padding: 0.3rem 0.65rem;
                border-radius: 9999px;
                border: 1px solid rgba(239, 68, 68, 0.4);
                background: rgba(239, 68, 68, 0.16);
                color: #fca5a5;
                font-size: 0.75rem;
                font-weight: 600;
                text-decoration: none;
            }
        </style>
        <script src="/js/kaldera-chat-core.js" defer></script>
    </head>
    <body>
        <main class="card">
            <div class="brand">
                <img
                    src="/images/branding/kaldera-logo.png"
                    alt="{{ config('pwa.name', config('app.name', 'KALDERA')) }}"
                    style="height: 1.5rem; width: auto; object-fit: contain;"
                />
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

            <section class="ai-box" aria-label="{{ __('KALDERAI Mode Offline') }}">
                <div style="display: flex; align-items: center; gap: 0.55rem; margin-bottom: 0.45rem;">
                    <img
                        src="/images/branding/kalderai-logo.png"
                        alt="KALDERAI"
                        style="height: 1.25rem; width: auto; object-fit: contain; filter: drop-shadow(0 0 1px rgba(255,248,240,0.7));"
                    />
                    <span style="font-size: 0.72rem; font-weight: 600; color: #fbbf24;">• {{ __('AI Mode Offline') }}</span>
                </div>
                <p class="ai-subtitle">
                    {{ __('Tetap aktif tanpa internet dengan 114 panduan resmi BNPB, BMKG, PVMBG, dan BASARNAS. Bukan kanal peringatan resmi PVMBG.') }}
                </p>

                <div class="ai-chips">
                    <button type="button" class="ai-chip" data-offline-q="Apa yang harus dilakukan saat gempa?">{{ __('Saat gempa') }}</button>
                    <button type="button" class="ai-chip" data-offline-q="Bagaimana cara mengetahui tsunami akan terjadi?">{{ __('Tanda tsunami') }}</button>
                    <button type="button" class="ai-chip" data-offline-q="Apa arti tingkat status gunung api?">{{ __('Status gunung api') }}</button>
                    <button type="button" class="ai-chip" data-offline-q="Bagaimana melindungi air bersih saat hujan abu vulkanik?">{{ __('Hujan abu') }}</button>
                    <button type="button" class="ai-chip" data-offline-q="Apa yang perlu dilakukan saat hujan lebat berlangsung lama di daerah lereng?">{{ __('Tanda longsor') }}</button>
                </div>

                <form class="ai-form" id="offline-ai-form">
                    <input
                        id="offline-ai-input"
                        type="text"
                        class="ai-input"
                        maxlength="400"
                        placeholder="{{ __('Tanya langkah saat gempa, erupsi, longsor...') }}"
                        aria-label="{{ __('Pertanyaan mitigasi bencana') }}"
                    />
                    <button type="submit" class="btn btn-primary">{{ __('Tanya') }}</button>
                </form>

                <div class="ai-answer" id="offline-ai-answer" aria-live="polite">
                    <p class="ai-answer-text" id="offline-ai-text"></p>
                    <div class="ai-answer-meta" id="offline-ai-meta"></div>
                </div>

                <div class="emergency-row">
                    <a href="tel:112" class="emergency-pill">112 Darurat</a>
                    <a href="tel:115" class="emergency-pill">115 BASARNAS</a>
                    <a href="tel:117" class="emergency-pill">117 BNPB</a>
                    <a href="tel:119" class="emergency-pill">119 Ambulans</a>
                </div>
            </section>

            <section class="cached-section" id="cached-pages-section">
                <h2 class="cached-title">{{ __('Halaman tersedia offline') }}</h2>
                <div class="cached-links" id="cached-pages-list"></div>
            </section>
        </main>

        <script>
            window.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('offline-ai-form');
                const input = document.getElementById('offline-ai-input');
                const answerBox = document.getElementById('offline-ai-answer');
                const answerText = document.getElementById('offline-ai-text');
                const answerMeta = document.getElementById('offline-ai-meta');

                async function runOfflineAi(question) {
                    const clean = String(question || '').trim();
                    if (clean.length < 2 || !window.KalderaChatCore) {
                        return;
                    }
                    const kb = await window.KalderaChatCore.loadKnowledgeBase();
                    const res = window.KalderaChatCore.answerLocal(clean, kb);
                    if (answerText) {
                        answerText.textContent = res.answer;
                    }
                    if (answerMeta) {
                        const src = (res.sources || [])
                            .map((s) => `[${s.id}] ${String(s.source || '').replace(/\s*\(https?:\/\/[^)]+\)/gi, '')}`)
                            .join(' • ');
                        answerMeta.textContent = src
                            ? `Sumber ${src} • AI Offline (Panduan Tersimpan)`
                            : 'AI Offline • Panduan Tersimpan';
                    }
                    if (answerBox) {
                        answerBox.style.display = 'block';
                    }
                }

                form?.addEventListener('submit', (event) => {
                    event.preventDefault();
                    if (input instanceof HTMLInputElement) {
                        runOfflineAi(input.value);
                    }
                });

                document.querySelectorAll('[data-offline-q]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const q = btn.getAttribute('data-offline-q') || '';
                        if (input instanceof HTMLInputElement) {
                            input.value = q;
                        }
                        runOfflineAi(q);
                    });
                });
            });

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
