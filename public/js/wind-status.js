(() => {
    if (window.__windStatusInitialized) {
        return;
    }
    window.__windStatusInitialized = true;

    const LAST_READING_KEY = 'wind_last_reading_v1';
    const MANUAL_LOCATION_KEY = 'wind_manual_location_v1';

    let currentPayload = null;
    let activeController = null;

    function getManualLocation() {
        try {
            const raw = localStorage.getItem(MANUAL_LOCATION_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function setManualLocation(loc) {
        try {
            if (!loc) {
                localStorage.removeItem(MANUAL_LOCATION_KEY);
            } else {
                localStorage.setItem(MANUAL_LOCATION_KEY, JSON.stringify(loc));
            }
        } catch {
            // Ignore storage errors
        }
    }

    function getLastReading() {
        try {
            const raw = localStorage.getItem(LAST_READING_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function saveLastReading(payload) {
        try {
            localStorage.setItem(LAST_READING_KEY, JSON.stringify(payload));
        } catch {
            // Ignore storage errors
        }
    }

    function getMitigationStyles(level) {
        switch (level) {
            case 'danger':
                return {
                    box: 'bg-rose-500/20 text-rose-950 backdrop-blur-md dark:bg-rose-950/55 dark:text-rose-100',
                    icon: 'text-rose-600 dark:text-rose-400',
                    dot: 'bg-rose-500',
                };
            case 'warning':
                return {
                    box: 'bg-amber-500/20 text-amber-950 backdrop-blur-md dark:bg-amber-950/55 dark:text-amber-100',
                    icon: 'text-amber-600 dark:text-amber-400',
                    dot: 'bg-amber-500',
                };
            case 'moderate':
                return {
                    box: 'bg-sky-500/20 text-sky-950 backdrop-blur-md dark:bg-sky-950/55 dark:text-sky-100',
                    icon: 'text-sky-600 dark:text-sky-400',
                    dot: 'bg-sky-500',
                };
            default:
                return {
                    box: 'bg-white/35 text-zinc-900 backdrop-blur-md dark:bg-zinc-900/40 dark:text-zinc-100',
                    icon: 'text-emerald-600 dark:text-emerald-400',
                    dot: 'bg-emerald-500',
                };
        }
    }

    function formatSourceLabel(source, offline = false) {
        if (offline) {
            return 'Cache Offline';
        }
        if (source === 'gps') {
            return 'Live GPS';
        }
        if (source === 'manual') {
            return 'Lokasi Dipilih';
        }
        return 'Auto IP';
    }

    function renderWindCard(card, payload, offline = false) {
        if (!card || !payload || !payload.available) {
            return;
        }

        const { wind, location, mitigation, source } = payload;

        const speedEl = card.querySelector('[data-wind-speed]');
        const msEl = card.querySelector('[data-wind-ms]');
        const gustsEl = card.querySelector('[data-wind-gusts]');
        const dirEl = card.querySelector('[data-wind-direction]');
        const locationEl = card.querySelector('[data-wind-location]');
        const sourceEl = card.querySelector('[data-wind-source]');
        const dotEl = card.querySelector('[data-wind-badge-dot]');
        const deltaEl = card.querySelector('[data-wind-delta]');
        const needleEl = card.querySelector('[data-wind-needle]');
        const alertBoxEl = card.querySelector('[data-wind-alert-box]');
        const alertIconEl = card.querySelector('[data-wind-alert-icon]');
        const messageEl = card.querySelector('[data-wind-message]');

        if (speedEl) {
            speedEl.textContent = Number(wind.speed_kmh).toFixed(1);
        }
        if (msEl) {
            msEl.textContent = Number(wind.speed_ms).toFixed(1);
        }
        if (gustsEl) {
            gustsEl.textContent = `${Number(wind.gusts_kmh).toFixed(1)} km/h`;
        }
        if (dirEl) {
            dirEl.textContent = `${wind.direction_label} (${wind.direction_deg}°)`;
        }
        if (locationEl) {
            locationEl.textContent = location.name;
        }
        if (sourceEl) {
            sourceEl.textContent = formatSourceLabel(source, offline);
        }

        if (deltaEl) {
            const pct = Number(wind.change_percent || 0);
            const sign = pct > 0 ? '+' : '';
            const arrow = pct >= 0 ? '↗' : '↘';
            deltaEl.textContent = `${sign}${pct}% ${arrow}`;
            deltaEl.className = `inline-flex items-center gap-0.5 font-semibold tabular-nums ${pct > 25 && Number(wind.speed_kmh) >= 25
                ? 'text-amber-600 dark:text-amber-400'
                : 'text-emerald-600 dark:text-emerald-400'
                }`;
        }

        if (needleEl instanceof SVGElement) {
            needleEl.style.transform = `rotate(${Number(wind.direction_deg || 0)}deg)`;
        }

        const styles = getMitigationStyles(mitigation?.level);
        if (dotEl) {
            dotEl.className = `size-1.5 rounded-full ${styles.dot}`;
        }
        if (alertBoxEl) {
            alertBoxEl.className = `flex items-center gap-2.5 rounded-2xl border border-white/60 dark:border-white/10 px-3.5 py-2.5 text-xs ${styles.box}`;
        }
        if (alertIconEl) {
            alertIconEl.className = `size-4 shrink-0 ${styles.icon}`;
        }
        if (messageEl && mitigation?.message) {
            messageEl.textContent = mitigation.message;
        }
    }

    function renderUnavailable(card, message) {
        if (!card) {
            return;
        }
        const locationEl = card.querySelector('[data-wind-location]');
        const sourceEl = card.querySelector('[data-wind-source]');
        const messageEl = card.querySelector('[data-wind-message]');
        if (locationEl) {
            locationEl.textContent = 'Lokasi tidak tersedia';
        }
        if (sourceEl) {
            sourceEl.textContent = 'Offline';
        }
        if (messageEl) {
            messageEl.textContent = message || 'Gagal memuat data angin.';
        }
    }

    function renderAllCards(payload, offline = false) {
        window.__latestWindPayload = payload;
        document.querySelectorAll('[data-wind-card]').forEach((card) => {
            renderWindCard(card, payload, offline);
        });
        window.dispatchEvent(new CustomEvent('wind:updated', { detail: { payload, offline } }));
    }

    async function fetchWindData({ lat = null, lon = null, label = null } = {}) {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const params = new URLSearchParams();
        if (lat !== null && lon !== null) {
            params.set('lat', String(lat));
            params.set('lon', String(lon));
        }
        if (label) {
            params.set('label', label);
        }

        const query = params.toString();
        const url = `/api/weather/wind${query ? `?${query}` : ''}`;

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            if (payload && payload.available) {
                currentPayload = payload;
                saveLastReading(payload);
                renderAllCards(payload, !navigator.onLine);
                return payload;
            }
            throw new Error(payload?.message || 'Wind data unavailable');
        } catch (error) {
            if (error?.name === 'AbortError') {
                return null;
            }
            const cached = getLastReading();
            if (cached && cached.available) {
                currentPayload = cached;
                renderAllCards(cached, true);
                return cached;
            }
            document.querySelectorAll('[data-wind-card]').forEach((card) => {
                renderUnavailable(card, 'Data angin belum tersedia saat offline.');
            });
            return null;
        }
    }

    function requestGpsAndFetch(forceHighAccuracy = false) {
        if (!('geolocation' in navigator)) {
            return fetchWindData();
        }

        // Load IP-based real location immediately while waiting for GPS permission/fix
        if (!currentPayload) {
            fetchWindData();
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                setManualLocation(null);
                fetchWindData({
                    lat: position.coords.latitude.toFixed(5),
                    lon: position.coords.longitude.toFixed(5),
                });
            },
            () => {
                if (!currentPayload) {
                    fetchWindData();
                }
            },
            {
                enableHighAccuracy: forceHighAccuracy,
                timeout: 8000,
                maximumAge: forceHighAccuracy ? 0 : 300000,
            }
        );
    }

    async function searchCities(card, query) {
        const resultsEl = card.querySelector('[data-wind-city-results]');
        if (!resultsEl) {
            return;
        }

        const trimmed = query.trim();
        if (trimmed.length < 2) {
            resultsEl.innerHTML = '';
            return;
        }

        resultsEl.innerHTML = '<div class="px-2 py-1 text-[11px] text-zinc-400">Mencari...</div>';

        try {
            const response = await fetch(`/api/weather/locations?q=${encodeURIComponent(trimmed)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            const items = Array.isArray(data?.results) ? data.results : [];

            if (items.length === 0) {
                resultsEl.innerHTML = '<div class="px-2 py-1 text-[11px] text-zinc-400">Kota tidak ditemukan.</div>';
                return;
            }

            resultsEl.innerHTML = '';
            items.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className =
                    'w-full rounded-lg px-2 py-1.5 text-left text-[11px] font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 truncate cursor-pointer';
                btn.textContent = item.label;
                btn.addEventListener('click', () => {
                    const loc = {
                        lat: item.latitude,
                        lon: item.longitude,
                        label: item.label,
                    };
                    setManualLocation(loc);
                    card.querySelector('[data-wind-menu]')?.classList.add('hidden');
                    card.querySelector('[data-wind-menu-toggle]')?.setAttribute('aria-expanded', 'false');
                    fetchWindData(loc);
                });
                resultsEl.appendChild(btn);
            });
        } catch {
            resultsEl.innerHTML = '<div class="px-2 py-1 text-[11px] text-rose-500">Gagal mencari lokasi.</div>';
        }
    }

    function closeWindMenus() {
        document.querySelectorAll('[data-wind-menu]').forEach((menu) => menu.classList.add('hidden'));
        document.querySelectorAll('[data-wind-menu-toggle]').forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const menuToggle = target.closest('[data-wind-menu-toggle]');
        if (menuToggle) {
            event.stopPropagation();
            const card = menuToggle.closest('[data-wind-card]');
            const menu = card?.querySelector('[data-wind-menu]');
            if (!menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeWindMenus();
            menu.classList.toggle('hidden', !willOpen);
            menuToggle.setAttribute('aria-expanded', String(willOpen));
            return;
        }

        const useGpsBtn = target.closest('[data-wind-use-gps]');
        if (useGpsBtn) {
            setManualLocation(null);
            closeWindMenus();
            requestGpsAndFetch(true);
            return;
        }

        const refreshBtn = target.closest('[data-wind-refresh]');
        if (refreshBtn) {
            closeWindMenus();
            const manual = getManualLocation();
            if (manual) {
                fetchWindData(manual);
            } else {
                requestGpsAndFetch(false);
            }
            return;
        }

        const searchBtn = target.closest('[data-wind-city-search-btn]');
        if (searchBtn) {
            const card = searchBtn.closest('[data-wind-card]');
            const input = card?.querySelector('[data-wind-city-input]');
            if (card && input instanceof HTMLInputElement) {
                searchCities(card, input.value);
            }
            return;
        }

        if (!target.closest('[data-wind-popover]')) {
            closeWindMenus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeWindMenus();
        }
        if (event.key === 'Enter' && event.target instanceof HTMLInputElement && event.target.matches('[data-wind-city-input]')) {
            event.preventDefault();
            const card = event.target.closest('[data-wind-card]');
            if (card) {
                searchCities(card, event.target.value);
            }
        }
    });

    function initWindCards() {
        const cards = document.querySelectorAll('[data-wind-card]');
        if (cards.length === 0) {
            return;
        }

        if (currentPayload && currentPayload.available) {
            renderAllCards(currentPayload, !navigator.onLine);
            return;
        }

        const cached = getLastReading();
        if (cached && cached.available) {
            renderAllCards(cached, !navigator.onLine);
        }

        const manual = getManualLocation();
        if (manual && manual.lat && manual.lon) {
            fetchWindData(manual);
        } else {
            requestGpsAndFetch(false);
        }
    }

    document.addEventListener('livewire:navigated', initWindCards);
    window.addEventListener('online', initWindCards);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWindCards, { once: true });
    } else {
        initWindCards();
    }

    window.WindStatus = {
        useGps() {
            setManualLocation(null);
            requestGpsAndFetch(true);
        },
        setLocation(loc) {
            if (!loc || !Number.isFinite(Number(loc.lat)) || !Number.isFinite(Number(loc.lon))) {
                return;
            }
            const manual = {
                lat: Number(loc.lat),
                lon: Number(loc.lon),
                label: String(loc.label || 'Lokasi Terpilih'),
            };
            setManualLocation(manual);
            return fetchWindData(manual);
        },
        refresh() {
            const manual = getManualLocation();
            if (manual) {
                return fetchWindData(manual);
            }
            return requestGpsAndFetch(false);
        },
    };
})();
