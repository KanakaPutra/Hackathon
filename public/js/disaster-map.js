(() => {
    if (window.__disasterMapInitialized) {
        return;
    }
    window.__disasterMapInitialized = true;

    let mapInstance = null;
    let activeTileLayer = null;
    let userMarker = null;
    let monitoringCircle = null;
    let volcanoMarkersLayer = null;
    let volcanoRadiusCircle = null;
    let activeDetailSlug = null;
    let detailFetchController = null;
    const volcanoDetailCache = new Map();
    const LAYER_STORAGE_KEY = 'disaster_map_layer_v2';
    const LAYER_ORDER = ['dark', 'modern', 'relief', 'topo'];
    const LAYER_LABELS = {
        dark: 'Gelap',
        modern: 'Modern',
        relief: 'Relief',
        topo: 'Topografi',
    };

    function readSavedLayerMode() {
        try {
            const saved = localStorage.getItem(LAYER_STORAGE_KEY);
            if (saved && LAYER_ORDER.includes(saved)) {
                return saved;
            }
        } catch {
            // Ignore storage errors
        }

        return 'dark';
    }

    function saveLayerMode(mode) {
        try {
            localStorage.setItem(LAYER_STORAGE_KEY, mode);
        } catch {
            // Ignore storage errors
        }
    }

    let currentLayerMode = readSavedLayerMode(); // 'dark' | 'modern' | 'relief' | 'topo'
    let hasCenteredOnUser = false;
    let lastCenteredKey = null;
    let mobilePanUnlocked = true;

    const DEFAULT_CENTER = [-6.2088, 106.8456];
    const DEFAULT_ZOOM = 12;
    const WORLD_BOUNDS = [
        [-85.05112878, -180],
        [85.05112878, 180],
    ];

    function getSafeMinZoom(container) {
        const width = container?.clientWidth || window.innerWidth || 1024;
        const height = container?.clientHeight || window.innerHeight || 768;
        const requiredZoom = Math.ceil(Math.log2(Math.max(width, height, 256) / 256));

        return Math.max(3, requiredZoom);
    }

    function buildTileLayer(L, mode) {
        const commonOptions = {
            noWrap: true,
            bounds: WORLD_BOUNDS,
        };

        if (mode === 'relief') {
            return L.tileLayer('https://{s}.tile-cyclosm.openstreetmap.fr/cyclosm/{z}/{x}/{y}.png', {
                ...commonOptions,
                subdomains: 'abc',
                maxZoom: 20,
                attribution: '&copy; OpenStreetMap &copy; CyclOSM',
            });
        }

        if (mode === 'topo') {
            return L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                ...commonOptions,
                subdomains: 'abc',
                maxZoom: 17,
                attribution: '&copy; OpenStreetMap &copy; OpenTopoMap',
            });
        }

        // 'dark' and 'modern' both use Humanitarian OpenStreetMap (HOT) — 100% open-source, no API key.
        // 'dark' applies a midnight-navy CSS tile filter in app.css while keeping markers true-color.
        return L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
            ...commonOptions,
            subdomains: 'abc',
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap &copy; Humanitarian OSM',
        });
    }

    function syncMapTone() {
        const hasMap = Boolean(document.getElementById('disaster-map'));
        const isLightLayer = hasMap && currentLayerMode !== 'dark';
        document.documentElement.dataset.mapTone = isLightLayer ? 'light' : 'dark';
        document.documentElement.dataset.mapLayer = hasMap ? currentLayerMode : '';
    }

    function applyTileLayer() {
        syncMapTone();
        if (!mapInstance || !window.L) {
            return;
        }
        const L = window.L;
        if (activeTileLayer) {
            mapInstance.removeLayer(activeTileLayer);
        }
        activeTileLayer = buildTileLayer(L, currentLayerMode);
        activeTileLayer.addTo(mapInstance);
        syncZoomButtons();

        const labelEl = document.querySelector('[data-map-layer-label]');
        if (labelEl) {
            labelEl.textContent = LAYER_LABELS[currentLayerMode] || 'Gelap';
        }
    }

    function updateMapWithWindPayload(payload) {
        if (!payload || !payload.available || !payload.location) {
            return;
        }

        const lat = Number(payload.location.latitude);
        const lon = Number(payload.location.longitude);
        const locationName = payload.location.name || 'Lokasi Terdeteksi';
        const windSpeed = payload.wind?.speed_kmh;
        const windDir = payload.wind?.direction_label;

        const locationHud = document.querySelector('[data-map-location]');
        if (locationHud) {
            locationHud.textContent = locationName;
        }

        const windHud = document.querySelector('[data-map-wind-pill]');
        if (windHud && windSpeed !== undefined) {
            windHud.textContent = `${Number(windSpeed).toFixed(1)} km/h ${windDir || ''}`.trim();
        }

        if (!mapInstance || !window.L || !Number.isFinite(lat) || !Number.isFinite(lon)) {
            return;
        }

        const L = window.L;
        const coords = [lat, lon];

        if (!userMarker) {
            const icon = L.divIcon({
                className: '',
                html: `<div style="position:relative;width:24px;height:24px;display:flex;align-items:center;justify-content:center;">
                    <span class="user-location-pulse" style="position:absolute;inset:0;border-radius:9999px;background:rgba(16,185,129,0.45);"></span>
                    <span style="position:relative;width:13px;height:13px;border-radius:9999px;background:#10b981;border:2.5px solid #ffffff;box-shadow:0 2px 8px rgba(0,0,0,0.35);"></span>
                </div>`,
                iconSize: [24, 24],
                iconAnchor: [12, 12],
            });
            userMarker = L.marker(coords, { icon }).addTo(mapInstance);
        } else {
            userMarker.setLatLng(coords);
        }

        userMarker.bindTooltip(`${locationName}`, {
            direction: 'top',
            offset: [0, -10],
        });

        if (!monitoringCircle) {
            monitoringCircle = L.circle(coords, {
                radius: 2500,
                color: '#10b981',
                weight: 1.5,
                opacity: 0.45,
                fillColor: '#10b981',
                fillOpacity: 0.08,
            }).addTo(mapInstance);
        } else {
            monitoringCircle.setLatLng(coords);
        }

        const coordKey = `${lat.toFixed(4)},${lon.toFixed(4)}`;

        if (!hasCenteredOnUser) {
            hasCenteredOnUser = true;
            lastCenteredKey = coordKey;
            mapInstance.setView(coords, 13, { animate: false });
        } else if (lastCenteredKey !== coordKey) {
            lastCenteredKey = coordKey;
            mapInstance.flyTo(coords, Math.max(mapInstance.getZoom(), 13), { duration: 0.9 });
        }
    }

    function syncPanLockUi() {
        const btn = document.querySelector('[data-map-pan-toggle]');
        const label = document.querySelector('[data-map-pan-label]');
        if (!btn) {
            return;
        }
        btn.setAttribute('aria-pressed', String(mobilePanUnlocked));
        if (label) {
            label.textContent = mobilePanUnlocked ? 'Kunci Peta' : 'Geser Peta';
        }
    }

    function syncZoomButtons() {
        if (!mapInstance) {
            return;
        }
        const zoomInBtn = document.querySelector('[data-map-zoom-in]');
        const zoomOutBtn = document.querySelector('[data-map-zoom-out]');
        const currentZoom = mapInstance.getZoom();
        const minZoom = mapInstance.getMinZoom();
        const maxZoom = mapInstance.getMaxZoom();

        if (zoomOutBtn instanceof HTMLButtonElement) {
            const atMin = currentZoom <= minZoom;
            zoomOutBtn.disabled = atMin;
            zoomOutBtn.classList.toggle('opacity-40', atMin);
            zoomOutBtn.classList.toggle('cursor-not-allowed', atMin);
            zoomOutBtn.classList.toggle('cursor-pointer', !atMin);
        }

        if (zoomInBtn instanceof HTMLButtonElement) {
            const atMax = currentZoom >= maxZoom;
            zoomInBtn.disabled = atMax;
            zoomInBtn.classList.toggle('opacity-40', atMax);
            zoomInBtn.classList.toggle('cursor-not-allowed', atMax);
            zoomInBtn.classList.toggle('cursor-pointer', !atMax);
        }
    }

    function syncMapZoomLimits() {
        if (!mapInstance) {
            return;
        }
        const safeMin = getSafeMinZoom(mapInstance.getContainer());
        mapInstance.setMinZoom(safeMin);
        if (mapInstance.getZoom() < safeMin) {
            mapInstance.setZoom(safeMin, { animate: false });
        }
        syncZoomButtons();
    }

    function mountMap() {
        syncMapTone();
        const container = document.getElementById('disaster-map');
        if (!container || !window.L) {
            return;
        }

        if (mapInstance && mapInstance.getContainer() === container) {
            mapInstance.invalidateSize();
            syncMapZoomLimits();
            return;
        }

        if (mapInstance) {
            mapInstance.remove();
            mapInstance = null;
            activeTileLayer = null;
            userMarker = null;
            monitoringCircle = null;
            volcanoMarkersLayer = null;
            volcanoRadiusCircle = null;
            activeDetailSlug = null;
            hasCenteredOnUser = false;
            lastCenteredKey = null;
        }

        const L = window.L;
        const safeMinZoom = getSafeMinZoom(container);
        mobilePanUnlocked = true;

        mapInstance = L.map(container, {
            center: DEFAULT_CENTER,
            zoom: Math.max(DEFAULT_ZOOM, safeMinZoom),
            minZoom: safeMinZoom,
            maxBounds: WORLD_BOUNDS,
            maxBoundsViscosity: 1.0,
            worldCopyJump: false,
            zoomControl: false,
            scrollWheelZoom: false,
            dragging: true,
            touchZoom: true,
            doubleClickZoom: true,
            boxZoom: true,
            tapHold: false,
            inertia: true,
        });
        mapInstance.dragging.enable();
        mapInstance.on('zoomend', syncZoomButtons);

        applyTileLayer();
        syncPanLockUi();
        syncZoomButtons();

        if (window.__latestWindPayload) {
            updateMapWithWindPayload(window.__latestWindPayload);
        }

        if (window.__latestMitigationPayload?.all_volcanoes) {
            renderAllVolcanoMarkers(window.__latestMitigationPayload.all_volcanoes);
        }
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        if (target.closest('[data-map-zoom-in]') && mapInstance) {
            mapInstance.zoomIn();
            return;
        }

        if (target.closest('[data-map-zoom-out]') && mapInstance) {
            mapInstance.zoomOut();
            return;
        }

        if (target.closest('[data-map-recenter]')) {
            if (window.WindStatus && typeof window.WindStatus.useGps === 'function') {
                window.WindStatus.useGps();
            }
            if (mapInstance && window.__latestWindPayload?.location) {
                const { latitude, longitude } = window.__latestWindPayload.location;
                mapInstance.flyTo([Number(latitude), Number(longitude)], 14, { duration: 0.8 });
            }
            return;
        }

        if (target.closest('[data-map-overview]') && mapInstance) {
            const minZoom = mapInstance.getMinZoom();
            const targetZoom = window.innerWidth < 640 ? Math.max(4, minZoom) : Math.max(5, minZoom);
            mapInstance.flyTo([-2.5, 118.0], targetZoom, { duration: 1.0 });
            return;
        }

        if (target.closest('[data-detail-close]')) {
            closeVolcanoDetailPanel();
            return;
        }

        const pinBtn = target.closest('[data-detail-pin]');
        if (pinBtn instanceof HTMLButtonElement && activeDetailSlug) {
            window.dispatchEvent(new CustomEvent('mitigation:pin-volcano', {
                detail: { slug: activeDetailSlug },
            }));
            pinBtn.textContent = 'Dipantau ✓';
            return;
        }

        if (target.closest('[data-map-layer-toggle]')) {
            const nextIndex = (LAYER_ORDER.indexOf(currentLayerMode) + 1) % LAYER_ORDER.length;
            currentLayerMode = LAYER_ORDER[nextIndex];
            saveLayerMode(currentLayerMode);
            applyTileLayer();
            return;
        }

        if (target.closest('[data-map-pan-toggle]') && mapInstance) {
            mobilePanUnlocked = !mobilePanUnlocked;
            if (mobilePanUnlocked) {
                mapInstance.dragging.enable();
            } else {
                mapInstance.dragging.disable();
            }
            syncPanLockUi();
            return;
        }

        const scrollLink = target.closest('[data-scroll-to-wind]');
        if (scrollLink) {
            event.preventDefault();
            const section = document.getElementById('wind-status-section');
            section?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    function getLevelVisuals(levelNumber) {
        if (levelNumber === 4) {
            return {
                color: '#ef4444',
                dotClass: 'size-2.5 shrink-0 rounded-full bg-red-500',
                badgeClass: 'inline-flex items-center gap-1.5 rounded-full border border-red-500/40 bg-red-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-red-300',
            };
        }
        if (levelNumber === 3) {
            return {
                color: '#f97316',
                dotClass: 'size-2.5 shrink-0 rounded-full bg-orange-400',
                badgeClass: 'inline-flex items-center gap-1.5 rounded-full border border-orange-500/40 bg-orange-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-orange-300',
            };
        }
        if (levelNumber === 2) {
            return {
                color: '#f59e0b',
                dotClass: 'size-2.5 shrink-0 rounded-full bg-amber-300',
                badgeClass: 'inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-amber-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300',
            };
        }
        if (levelNumber === 1) {
            return {
                color: '#10b981',
                dotClass: 'size-2.5 shrink-0 rounded-full bg-emerald-400',
                badgeClass: 'inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300',
            };
        }

        return {
            color: '#f59e0b',
            dotClass: 'size-2.5 shrink-0 rounded-full bg-amber-400',
            badgeClass: 'inline-flex items-center gap-1.5 rounded-full border border-amber-400/35 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300',
        };
    }

    function createVolcanoIcon(L, levelNumber, isHighlighted = false) {
        const { color } = getLevelVisuals(levelNumber);
        const size = isHighlighted ? 32 : 24;
        const inner = isHighlighted ? 24 : 20;
        const svgSize = isHighlighted ? 12 : 10;

        return L.divIcon({
            className: '',
            html: `<div style="position:relative;width:${size}px;height:${size}px;display:flex;align-items:center;justify-content:center;cursor:pointer;">
                ${isHighlighted ? `<span class="user-location-pulse" style="position:absolute;inset:0;border-radius:9999px;background:${color}55;"></span>` : ''}
                <span style="position:relative;display:flex;align-items:center;justify-content:center;width:${inner}px;height:${inner}px;border-radius:9999px;background:${color};border:2px solid #ffffff;box-shadow:0 3px 10px rgba(0,0,0,0.45);">
                    <svg width="${svgSize}" height="${svgSize}" viewBox="0 0 24 24" fill="#ffffff" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/></svg>
                </span>
            </div>`,
            iconSize: [size, size],
            iconAnchor: [size / 2, size / 2],
        });
    }

    function closeVolcanoDetailPanel() {
        const card = document.querySelector('[data-map-volcano-detail]');
        if (card) {
            card.classList.add('hidden');
            card.classList.remove('flex');
        }
        if (volcanoRadiusCircle && mapInstance) {
            mapInstance.removeLayer(volcanoRadiusCircle);
            volcanoRadiusCircle = null;
        }
        activeDetailSlug = null;
    }

    function formatIndonesianDate(dateStr, timeStr, timeZone) {
        if (!dateStr) {
            return '';
        }
        try {
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const dateObj = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
                if (!Number.isNaN(dateObj.getTime())) {
                    const formatted = dateObj.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    });
                    return [formatted, timeStr ? `• ${timeStr}` : '', timeZone || ''].filter(Boolean).join(' ');
                }
            }
        } catch {
            // Fall back to raw date string
        }

        return [dateStr, timeStr, timeZone].filter(Boolean).join(' ');
    }

    function applyDetailPhoto(card, photoUrl, photoSource, volcanoName) {
        const photoWrap = card.querySelector('[data-detail-photo-wrap]');
        const photoImg = card.querySelector('[data-detail-photo]');
        const photoCaption = card.querySelector('[data-detail-photo-caption]');

        if (!photoWrap || !(photoImg instanceof HTMLImageElement)) {
            return;
        }

        if (typeof photoUrl === 'string' && photoUrl.trim() !== '') {
            photoImg.onerror = () => {
                photoWrap.classList.add('hidden');
            };
            photoImg.src = photoUrl.trim();
            photoImg.alt = volcanoName ? `Foto ${volcanoName}` : 'Foto Gunung Api';
            if (photoCaption) {
                photoCaption.textContent = photoSource || 'Foto Visual PVMBG';
            }
            photoWrap.classList.remove('hidden');
        } else {
            photoImg.removeAttribute('src');
            photoWrap.classList.add('hidden');
        }
    }

    function applyRichVolcanoDetail(card, data, volcanoName) {
        if (!card || !data) {
            return;
        }

        if (data.photo_url) {
            applyDetailPhoto(card, data.photo_url, data.photo_source, volcanoName);
        }

        const eruptionDateEl = card.querySelector('[data-detail-eruption-date]');
        const eruptionAgeEl = card.querySelector('[data-detail-eruption-age]');
        const eruptionDescEl = card.querySelector('[data-detail-eruption-desc]');
        const recBoxEl = card.querySelector('[data-detail-rec-box]');
        const recTextEl = card.querySelector('[data-detail-rec-text]');

        const eruption = data.last_eruption;
        if (eruption && eruptionDateEl) {
            eruptionDateEl.textContent =
                formatIndonesianDate(eruption.date, eruption.time, eruption.time_zone) ||
                eruption.display_datetime ||
                'Tercatat di VEN MAGMA';

            if (eruptionAgeEl) {
                if (eruption.relative_label) {
                    eruptionAgeEl.textContent = eruption.relative_label;
                    eruptionAgeEl.classList.remove('hidden');
                } else {
                    eruptionAgeEl.classList.add('hidden');
                }
            }

            if (eruptionDescEl) {
                if (typeof eruption.visual_summary === 'string' && eruption.visual_summary.trim() !== '') {
                    eruptionDescEl.textContent = eruption.visual_summary.trim();
                    eruptionDescEl.classList.remove('hidden');
                } else {
                    eruptionDescEl.classList.add('hidden');
                }
            }
        } else if (eruptionDateEl) {
            eruptionDateEl.textContent = 'Belum ada catatan erupsi di database VEN MAGMA';
            eruptionAgeEl?.classList.add('hidden');
            eruptionDescEl?.classList.add('hidden');
        }

        if (recBoxEl && recTextEl && typeof data.recommendation === 'string' && data.recommendation.trim() !== '') {
            recTextEl.textContent = data.recommendation.trim();
            recBoxEl.classList.remove('hidden');
        }
    }

    async function fetchAndRenderVolcanoDetail(code, volcanoName, expectedSlug) {
        const card = document.querySelector('[data-map-volcano-detail]');
        if (!card || !code) {
            return;
        }

        const normalizedCode = String(code).trim().toUpperCase();
        if (volcanoDetailCache.has(normalizedCode)) {
            applyRichVolcanoDetail(card, volcanoDetailCache.get(normalizedCode), volcanoName);
            return;
        }

        if (detailFetchController) {
            detailFetchController.abort();
        }
        detailFetchController = new AbortController();

        const eruptionDateEl = card.querySelector('[data-detail-eruption-date]');
        const eruptionAgeEl = card.querySelector('[data-detail-eruption-age]');
        const eruptionDescEl = card.querySelector('[data-detail-eruption-desc]');
        if (eruptionDateEl) {
            eruptionDateEl.textContent = 'Memuat riwayat erupsi...';
        }
        eruptionAgeEl?.classList.add('hidden');
        eruptionDescEl?.classList.add('hidden');

        try {
            const response = await fetch(`/api/mitigation/volcano/${encodeURIComponent(normalizedCode)}`, {
                headers: { Accept: 'application/json' },
                signal: detailFetchController.signal,
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const data = await response.json();
            if (data && data.available) {
                volcanoDetailCache.set(normalizedCode, data);
                if (activeDetailSlug === expectedSlug) {
                    applyRichVolcanoDetail(card, data, volcanoName);
                }
            } else if (activeDetailSlug === expectedSlug && eruptionDateEl) {
                eruptionDateEl.textContent = 'Riwayat erupsi belum tersedia saat ini.';
            }
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }
            if (activeDetailSlug === expectedSlug && eruptionDateEl) {
                eruptionDateEl.textContent = 'Tidak dapat memuat riwayat erupsi (offline/jaringan).';
            }
        }
    }

    function openVolcanoDetailPanel(detail) {
        const card = document.querySelector('[data-map-volcano-detail]');
        if (!card || !detail) {
            return;
        }

        activeDetailSlug = detail.slug || null;
        const visuals = getLevelVisuals(Number(detail.level_number));

        applyDetailPhoto(card, detail.photo_url || null, 'Foto Visual VAR PVMBG', detail.name || 'Gunung Api');

        const dotEl = card.querySelector('[data-detail-level-dot]');
        const nameEl = card.querySelector('[data-detail-name]');
        const regionEl = card.querySelector('[data-detail-region]');
        const statusBadgeEl = card.querySelector('[data-detail-status-badge]');
        const distEl = card.querySelector('[data-detail-distance]');
        const elevEl = card.querySelector('[data-detail-elevation]');
        const coordsEl = card.querySelector('[data-detail-coords]');
        const ashBoxEl = card.querySelector('[data-detail-ash-box]');
        const ashTitleEl = card.querySelector('[data-detail-ash-title]');
        const ashDescEl = card.querySelector('[data-detail-ash-desc]');
        const recBoxEl = card.querySelector('[data-detail-rec-box]');
        const recTextEl = card.querySelector('[data-detail-rec-text]');
        const pinBtn = card.querySelector('[data-detail-pin]');

        if (dotEl) {
            dotEl.className = visuals.dotClass;
        }
        if (nameEl) {
            nameEl.textContent = detail.name || 'Gunung Api';
        }
        if (regionEl) {
            regionEl.textContent = detail.region || 'Indonesia';
        }
        if (statusBadgeEl) {
            statusBadgeEl.className = visuals.badgeClass;
            statusBadgeEl.textContent = detail.official_status || 'Menunggu API Resmi MAGMA';
        }
        if (distEl) {
            distEl.textContent = typeof detail.distance_km === 'number' && Number.isFinite(detail.distance_km)
                ? `${detail.distance_km.toFixed(1)} km`
                : '-- km';
        }
        if (elevEl) {
            elevEl.textContent = typeof detail.elevation_m === 'number' && detail.elevation_m > 0
                ? `${detail.elevation_m.toLocaleString('id-ID')} mdpl`
                : '-- mdpl';
        }
        if (coordsEl) {
            const lat = Number(detail.latitude);
            const lon = Number(detail.longitude);
            coordsEl.textContent = Number.isFinite(lat) && Number.isFinite(lon)
                ? `${lat.toFixed(2)}, ${lon.toFixed(2)}`
                : '--';
        }

        const ash = detail.ash_wind;
        if (ash && ashTitleEl && ashDescEl && ashBoxEl) {
            ashTitleEl.textContent = ash.label || 'Arah Angin Abu';
            ashDescEl.textContent = ash.description || '';
            const isDownwind = ash.status === 'downwind';
            ashBoxEl.className = `rounded-2xl border px-3 py-2 text-[11px] ${
                isDownwind
                    ? 'border-amber-400/40 bg-amber-500/15 text-amber-100'
                    : 'border-white/10 bg-zinc-900/40 text-zinc-200'
            }`;
        } else if (ashTitleEl && ashDescEl) {
            ashTitleEl.textContent = 'Arah Angin Abu';
            ashDescEl.textContent = 'Mengikuti data arah angin real-time lokasi Anda.';
        }

        if (recBoxEl && recTextEl) {
            if (typeof detail.recommendation === 'string' && detail.recommendation.trim() !== '') {
                recTextEl.textContent = detail.recommendation.trim();
                recBoxEl.classList.remove('hidden');
            } else {
                recBoxEl.classList.add('hidden');
            }
        }

        if (pinBtn) {
            pinBtn.textContent = 'Pantau Gunung Ini';
        }

        card.classList.remove('hidden');
        card.classList.add('flex');

        const volcanoCode = detail.code || detail.slug;
        if (volcanoCode) {
            fetchAndRenderVolcanoDetail(volcanoCode, detail.name || 'Gunung Api', activeDetailSlug);
        }
    }

    function renderAllVolcanoMarkers(volcanoes) {
        if (!mapInstance || !window.L || !Array.isArray(volcanoes)) {
            return;
        }
        const L = window.L;

        if (!volcanoMarkersLayer) {
            volcanoMarkersLayer = L.layerGroup().addTo(mapInstance);
        } else {
            volcanoMarkersLayer.clearLayers();
        }

        volcanoes.forEach((v) => {
            const lat = Number(v.latitude);
            const lon = Number(v.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
                return;
            }

            const marker = L.marker([lat, lon], {
                icon: createVolcanoIcon(L, Number(v.level_number), v.slug === activeDetailSlug),
            });

            const distLabel = typeof v.distance_km === 'number' ? ` • ${v.distance_km.toFixed(0)} km` : '';
            marker.bindTooltip(`${v.name}${distLabel}`, {
                direction: 'top',
                offset: [0, -10],
            });

            marker.on('click', () => {
                focusVolcanoOnMap(v);
            });

            marker.addTo(volcanoMarkersLayer);
        });
    }

    function focusVolcanoOnMap(detail) {
        if (!mapInstance || !window.L || !detail) {
            return;
        }

        // Enrich with full record from latest payload if available (includes elevation, recommendation, ash_wind)
        const all = window.__latestMitigationPayload?.all_volcanoes;
        const matched = Array.isArray(all) && detail.slug
            ? all.find((item) => item.slug === detail.slug)
            : null;
        const fullDetail = matched ? { ...detail, ...matched } : detail;

        const lat = Number(fullDetail.latitude);
        const lon = Number(fullDetail.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
            return;
        }

        const L = window.L;
        const coords = [lat, lon];
        const { color: accentColor } = getLevelVisuals(Number(fullDetail.level_number));

        if (volcanoRadiusCircle) {
            mapInstance.removeLayer(volcanoRadiusCircle);
        }

        volcanoRadiusCircle = L.circle(coords, {
            radius: 5000,
            color: accentColor,
            weight: 1.5,
            dashArray: '5 5',
            opacity: 0.75,
            fillColor: accentColor,
            fillOpacity: 0.14,
        }).addTo(mapInstance);

        openVolcanoDetailPanel(fullDetail);

        if (Array.isArray(all)) {
            renderAllVolcanoMarkers(all);
        }

        const targetZoom = Math.max(mapInstance.getZoom(), 10);
        mapInstance.flyTo(coords, Math.min(targetZoom, 12), { duration: 1.0 });
    }

    window.addEventListener('mitigation:updated', (event) => {
        const all = event?.detail?.payload?.all_volcanoes;
        if (Array.isArray(all)) {
            renderAllVolcanoMarkers(all);
            if (activeDetailSlug) {
                const updated = all.find((item) => item.slug === activeDetailSlug);
                if (updated) {
                    openVolcanoDetailPanel(updated);
                }
            }
        }
    });

    window.addEventListener('map:focus-volcano', (event) => {
        if (event?.detail) {
            focusVolcanoOnMap(event.detail);
        }
    });

    window.addEventListener('wind:updated', (event) => {
        if (event?.detail?.payload) {
            updateMapWithWindPayload(event.detail.payload);
        }
    });

    window.addEventListener('resize', syncMapZoomLimits);

    window.addEventListener('leaflet:ready', mountMap);
    document.addEventListener('livewire:navigated', () => {
        setTimeout(mountMap, 20);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountMap, { once: true });
    } else {
        mountMap();
    }
})();
