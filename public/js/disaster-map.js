(() => {
    if (window.__disasterMapInitialized) {
        return;
    }
    window.__disasterMapInitialized = true;

    let mapInstance = null;
    let activeTileLayer = null;
    let userMarker = null;
    let monitoringCircle = null;
    let currentLayerMode = 'auto'; // 'auto' | 'terrain' | 'osm'
    let hasCenteredOnUser = false;
    let lastCenteredKey = null;
    let mobilePanUnlocked = true;

    const DEFAULT_CENTER = [-6.2088, 106.8456];
    const DEFAULT_ZOOM = 12;

    function isDarkTheme() {
        return document.documentElement.classList.contains('dark');
    }

    function buildTileLayer(L, mode) {
        if (mode === 'osm') {
            return L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            });
        }

        if (mode === 'terrain') {
            return L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                maxZoom: 17,
                attribution: '&copy; OpenStreetMap &copy; OpenTopoMap',
            });
        }

        return L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            subdomains: 'abcd',
            maxZoom: 20,
            attribution: '&copy; OpenStreetMap &copy; CARTO',
        });
    }

    function syncMapTone() {
        const hasMap = Boolean(document.getElementById('disaster-map'));
        const isLightLayer = hasMap && (currentLayerMode === 'terrain' || currentLayerMode === 'osm');
        document.documentElement.dataset.mapTone = isLightLayer ? 'light' : 'dark';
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

        const labelEl = document.querySelector('[data-map-layer-label]');
        if (labelEl) {
            labelEl.textContent =
                currentLayerMode === 'osm'
                    ? 'OSM'
                    : currentLayerMode === 'terrain'
                      ? 'Medan'
                      : 'Peta';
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

    function mountMap() {
        syncMapTone();
        const container = document.getElementById('disaster-map');
        if (!container || !window.L) {
            return;
        }

        if (mapInstance && mapInstance.getContainer() === container) {
            mapInstance.invalidateSize();
            return;
        }

        if (mapInstance) {
            mapInstance.remove();
            mapInstance = null;
            activeTileLayer = null;
            userMarker = null;
            monitoringCircle = null;
            hasCenteredOnUser = false;
            lastCenteredKey = null;
        }

        const L = window.L;
        mobilePanUnlocked = true;

        mapInstance = L.map(container, {
            center: DEFAULT_CENTER,
            zoom: DEFAULT_ZOOM,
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

        applyTileLayer();
        syncPanLockUi();

        if (window.__latestWindPayload) {
            updateMapWithWindPayload(window.__latestWindPayload);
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

        if (target.closest('[data-map-layer-toggle]')) {
            const order = ['auto', 'terrain', 'osm'];
            const nextIndex = (order.indexOf(currentLayerMode) + 1) % order.length;
            currentLayerMode = order[nextIndex];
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

    window.addEventListener('wind:updated', (event) => {
        if (event?.detail?.payload) {
            updateMapWithWindPayload(event.detail.payload);
        }
    });

    window.addEventListener('theme:changed', () => {
        if (currentLayerMode === 'auto') {
            applyTileLayer();
        }
    });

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
