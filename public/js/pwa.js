(() => {
    if (window.__pwaInitialized) {
        return;
    }
    window.__pwaInitialized = true;

    const DISMISS_INSTALL_KEY = 'pwa_install_dismissed_at';
    const DISMISS_COOLDOWN_MS = 7 * 24 * 60 * 60 * 1000;

    let swRegistration = null;
    let deferredInstallPrompt = null;
    let refreshing = false;

    function isDismissedRecently() {
        try {
            const raw = localStorage.getItem(DISMISS_INSTALL_KEY);
            if (!raw) {
                return false;
            }
            const dismissedAt = Number(raw);
            return Number.isFinite(dismissedAt) && Date.now() - dismissedAt < DISMISS_COOLDOWN_MS;
        } catch {
            return false;
        }
    }

    function markInstallDismissed() {
        try {
            localStorage.setItem(DISMISS_INSTALL_KEY, String(Date.now()));
        } catch {
            // Ignore storage restrictions
        }
    }

    function sendSwMessage(payload, expectReply = false) {
        return new Promise((resolve) => {
            const target = navigator.serviceWorker?.controller || swRegistration?.active;
            if (!target) {
                resolve(null);
                return;
            }

            if (!expectReply) {
                target.postMessage(payload);
                resolve({ ok: true });
                return;
            }

            const channel = new MessageChannel();
            const timer = setTimeout(() => resolve(null), 2500);
            channel.port1.onmessage = (event) => {
                clearTimeout(timer);
                resolve(event.data);
            };
            target.postMessage(payload, [channel.port2]);
        });
    }

    let hostResizeObserver = null;

    function ensureUiStyles() {
        if (document.getElementById('pwa-ui-styles')) {
            return;
        }
        const style = document.createElement('style');
        style.id = 'pwa-ui-styles';
        style.textContent = `
            #pwa-ui-host{position:fixed;bottom:16px;right:16px;z-index:9999;display:flex;flex-direction:column;align-items:flex-end;gap:8px;pointer-events:none;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;}
            #pwa-ui-host > div{max-width:340px;}
            @media (max-width: 639.98px){
                #pwa-ui-host{left:12px;right:12px;bottom:10px;align-items:center;}
                #pwa-ui-host > div{box-sizing:border-box;max-width:calc(100vw - 24px);overflow:hidden;font-size:11.5px !important;padding:7px 12px !important;border-radius:9999px !important;}
            }
        `;
        document.head.appendChild(style);
    }

    /**
     * Publish the height occupied by PWA pills as a CSS variable so other
     * floating UI (chatbot launcher, map CTA, etc.) can lift above it.
     */
    function syncUiOffset() {
        const host = document.getElementById('pwa-ui-host');
        const height = host && host.childElementCount > 0 ? Math.ceil(host.getBoundingClientRect().height) + 6 : 0;
        document.documentElement.style.setProperty('--pwa-ui-offset', `${height}px`);
    }

    function ensureUiHost() {
        ensureUiStyles();
        let host = document.getElementById('pwa-ui-host');
        if (host) {
            return host;
        }

        host = document.createElement('div');
        host.id = 'pwa-ui-host';
        host.setAttribute('data-pwa-ui', 'true');
        document.body.appendChild(host);

        if ('ResizeObserver' in window) {
            hostResizeObserver?.disconnect();
            hostResizeObserver = new ResizeObserver(syncUiOffset);
            hostResizeObserver.observe(host);
        }

        return host;
    }

    function createPill(id, html, accentBg = '#18181b', accentBorder = '#3f3f46') {
        const host = ensureUiHost();
        let el = document.getElementById(id);
        if (!el) {
            el = document.createElement('div');
            el.id = id;
            host.appendChild(el);
        }
        el.style.cssText = `pointer-events:auto;display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:14px;background:${accentBg};color:#fafafa;border:1px solid ${accentBorder};backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);box-shadow:0 10px 25px rgba(0,0,0,0.4);font-size:12.5px;line-height:1.3;`;
        el.innerHTML = html;
        syncUiOffset();
        return el;
    }

    function removePill(id) {
        document.getElementById(id)?.remove();
        syncUiOffset();
    }

    let offlineBannerDismissed = false;
    let wasOffline = !navigator.onLine;
    let onlineToastTimer = null;

    function showOnlineNotice() {
        if (!document.body) {
            return;
        }
        if (onlineToastTimer) {
            clearTimeout(onlineToastTimer);
            onlineToastTimer = null;
        }

        const pill = createPill(
            'pwa-online-pill',
            '<span style="width:7px;height:7px;border-radius:9999px;background:#10b981;flex-shrink:0;"></span><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><strong>Kembali Online</strong> &bull; Koneksi tersambung</span><button type="button" id="pwa-online-dismiss" aria-label="Tutup" style="margin-left:4px;padding:0 4px;border:0;background:transparent;color:#a1a1aa;font-size:15px;line-height:1;cursor:pointer;flex-shrink:0;">&times;</button>',
            'rgba(15, 16, 22, 0.88)',
            'rgba(16, 185, 129, 0.5)'
        );

        pill.querySelector('#pwa-online-dismiss')?.addEventListener('click', () => {
            if (onlineToastTimer) {
                clearTimeout(onlineToastTimer);
                onlineToastTimer = null;
            }
            removePill('pwa-online-pill');
        });

        onlineToastTimer = setTimeout(() => {
            onlineToastTimer = null;
            removePill('pwa-online-pill');
        }, 4000);
    }

    function updateOfflineBanner(notifyIfReconnected = false) {
        if (!document.body) {
            return;
        }

        if (navigator.onLine) {
            offlineBannerDismissed = false;
            removePill('pwa-offline-pill');
            if (notifyIfReconnected && wasOffline) {
                wasOffline = false;
                showOnlineNotice();
            } else {
                wasOffline = false;
            }
            return;
        }

        wasOffline = true;
        if (onlineToastTimer) {
            clearTimeout(onlineToastTimer);
            onlineToastTimer = null;
        }
        removePill('pwa-online-pill');

        if (offlineBannerDismissed) {
            return;
        }

        const pill = createPill(
            'pwa-offline-pill',
            '<span style="width:7px;height:7px;border-radius:9999px;background:#f59e0b;flex-shrink:0;"></span><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><strong>Anda dalam Mode Offline</strong></span><button type="button" id="pwa-offline-dismiss" aria-label="Tutup" style="margin-left:4px;padding:0 4px;border:0;background:transparent;color:#a1a1aa;font-size:15px;line-height:1;cursor:pointer;flex-shrink:0;">&times;</button>',
            'rgba(15, 16, 22, 0.86)',
            'rgba(245, 158, 11, 0.45)'
        );

        pill.querySelector('#pwa-offline-dismiss')?.addEventListener('click', () => {
            offlineBannerDismissed = true;
            removePill('pwa-offline-pill');
        });
    }

    function showUpdateBanner(worker) {
        if (!document.body) {
            return;
        }

        const pill = createPill(
            'pwa-update-pill',
            '<span style="flex:1;">Pembaruan aplikasi tersedia.</span><button type="button" id="pwa-update-btn" style="padding:5px 10px;border-radius:8px;border:0;background:#fafafa;color:#09090b;font-weight:600;font-size:12px;cursor:pointer;">Muat Ulang</button><button type="button" id="pwa-update-dismiss" aria-label="Tutup" style="padding:2px 6px;border-radius:6px;border:0;background:transparent;color:#a1a1aa;font-size:14px;cursor:pointer;">&times;</button>',
            '#09090b',
            '#27272a'
        );

        pill.querySelector('#pwa-update-btn')?.addEventListener('click', () => {
            worker.postMessage({ type: 'SKIP_WAITING' });
        });

        pill.querySelector('#pwa-update-dismiss')?.addEventListener('click', () => {
            removePill('pwa-update-pill');
        });
    }

    function showInstallBanner() {
        if (!document.body || !deferredInstallPrompt || isDismissedRecently()) {
            return;
        }

        const pill = createPill(
            'pwa-install-pill',
            '<span style="flex:1;">Install sebagai aplikasi untuk akses cepat &amp; offline.</span><button type="button" id="pwa-install-btn" style="padding:5px 10px;border-radius:8px;border:0;background:#ff2d20;color:#ffffff;font-weight:600;font-size:12px;cursor:pointer;">Install</button><button type="button" id="pwa-install-dismiss" aria-label="Tutup" style="padding:2px 6px;border-radius:6px;border:0;background:transparent;color:#a1a1aa;font-size:14px;cursor:pointer;">&times;</button>',
            '#09090b',
            '#27272a'
        );

        pill.querySelector('#pwa-install-btn')?.addEventListener('click', () => {
            window.PWA.install();
        });

        pill.querySelector('#pwa-install-dismiss')?.addEventListener('click', () => {
            markInstallDismissed();
            removePill('pwa-install-pill');
        });
    }

    async function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            return null;
        }

        try {
            const registration = await navigator.serviceWorker.register('/sw.js', {
                scope: '/',
                updateViaCache: 'none',
            });

            swRegistration = registration;

            if (registration.waiting && navigator.serviceWorker.controller) {
                showUpdateBanner(registration.waiting);
            }

            registration.addEventListener('updatefound', () => {
                const newWorker = registration.installing;
                if (!newWorker) {
                    return;
                }

                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                        showUpdateBanner(newWorker);
                    }
                });
            });

            navigator.serviceWorker.addEventListener('controllerchange', () => {
                if (refreshing) {
                    return;
                }
                refreshing = true;
                window.location.reload();
            });

            return registration;
        } catch (error) {
            console.warn('[PWA] Service Worker registration failed:', error);
            return null;
        }
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        window.dispatchEvent(new CustomEvent('pwa:installable'));
        showInstallBanner();
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        removePill('pwa-install-pill');
        window.dispatchEvent(new CustomEvent('pwa:installed'));
    });

    window.addEventListener('online', () => {
        updateOfflineBanner(true);
        window.dispatchEvent(new CustomEvent('pwa:online'));
    });

    window.addEventListener('offline', () => {
        updateOfflineBanner(false);
        window.dispatchEvent(new CustomEvent('pwa:offline'));
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        try {
            const actionUrl = new URL(form.action || window.location.href, window.location.origin);
            if (actionUrl.pathname === '/logout') {
                sendSwMessage({ type: 'CLEAR_USER_CACHE' });
            }
        } catch {
            // Ignore malformed form actions
        }
    });

    document.addEventListener('livewire:navigated', () => {
        updateOfflineBanner();
        if (deferredInstallPrompt && !isDismissedRecently()) {
            showInstallBanner();
        }
    });

    window.PWA = {
        canInstall() {
            return deferredInstallPrompt !== null;
        },
        async install() {
            if (!deferredInstallPrompt) {
                return { outcome: 'unavailable' };
            }
            const promptEvent = deferredInstallPrompt;
            deferredInstallPrompt = null;
            removePill('pwa-install-pill');
            await promptEvent.prompt();
            return promptEvent.userChoice;
        },
        async getCacheStats() {
            return sendSwMessage({ type: 'GET_CACHE_STATS' }, true);
        },
        async clearCache() {
            return sendSwMessage({ type: 'CLEAR_CACHE' }, true);
        },
        async clearUserCache() {
            return sendSwMessage({ type: 'CLEAR_USER_CACHE' }, true);
        },
        async cacheUrls(urls) {
            if (!Array.isArray(urls) || urls.length === 0) {
                return { ok: false };
            }
            return sendSwMessage({ type: 'CACHE_URLS', urls }, true);
        },
        async checkForUpdates() {
            if (!swRegistration) {
                return null;
            }
            return swRegistration.update();
        },
    };

    const boot = () => {
        updateOfflineBanner();
        registerServiceWorker();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
