(() => {
    if (window.__mitigationHubInitialized) {
        return;
    }
    window.__mitigationHubInitialized = true;

    const KIT_STORAGE_KEY = 'mitigation_kit_checklist_v1';
    const PINNED_VOLCANO_KEY = 'mitigation_pinned_volcano_v1';
    const LAST_NEARBY_KEY = 'mitigation_last_nearby_v1';

    let latestOverview = null;
    let activeController = null;

    function getPinnedVolcano() {
        try {
            return localStorage.getItem(PINNED_VOLCANO_KEY) || '';
        } catch {
            return '';
        }
    }

    function setPinnedVolcano(slug) {
        try {
            if (!slug) {
                localStorage.removeItem(PINNED_VOLCANO_KEY);
            } else {
                localStorage.setItem(PINNED_VOLCANO_KEY, slug);
            }
        } catch {
            // Ignore storage errors
        }
    }

    function saveNearbyCache(payload) {
        try {
            localStorage.setItem(LAST_NEARBY_KEY, JSON.stringify(payload));
        } catch {
            // Ignore storage errors
        }
    }

    function getNearbyCache() {
        try {
            const raw = localStorage.getItem(LAST_NEARBY_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function formatTimeLabel(isoString) {
        if (!isoString) {
            return 'Belum tersedia';
        }
        try {
            const date = new Date(isoString);
            if (Number.isNaN(date.getTime())) {
                return String(isoString);
            }
            return date.toLocaleString('id-ID', {
                day: '2-digit',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
            });
        } catch {
            return String(isoString);
        }
    }

    function renderProximityCards(payload, isCachedOffline = false) {
        if (!payload || !payload.available) {
            return;
        }

        latestOverview = payload;

        document.querySelectorAll('[data-magma-updated-at]').forEach((el) => {
            const timeStr = formatTimeLabel(payload.attribution?.updated_at);
            el.textContent = isCachedOffline ? `${timeStr} (Data Cache Offline)` : timeStr;
        });

        const selected = payload.selected_volcano;
        const allVolcanoes = Array.isArray(payload.all_volcanoes) ? payload.all_volcanoes : [];
        const pinned = getPinnedVolcano();

        document.querySelectorAll('[data-proximity-card]').forEach((card) => {
            const apiLabel = card.querySelector('[data-proximity-api-label]');
            const apiDot = card.querySelector('[data-proximity-api-dot]');
            const nameEl = card.querySelector('[data-proximity-volcano-name]');
            const regionEl = card.querySelector('[data-proximity-volcano-region]');
            const statusEl = card.querySelector('[data-proximity-official-status]');
            const distEl = card.querySelector('[data-proximity-distance]');
            const selectEl = card.querySelector('[data-proximity-select]');
            const ashBoxEl = card.querySelector('[data-proximity-ash-box]');
            const ashIconEl = card.querySelector('[data-proximity-ash-icon]');
            const ashTitleEl = card.querySelector('[data-proximity-ash-title]');
            const ashDescEl = card.querySelector('[data-proximity-ash-desc]');

            if (apiLabel && apiDot) {
                if (isCachedOffline) {
                    apiLabel.textContent = 'Data Cache';
                    apiDot.className = 'size-1.5 rounded-full bg-amber-400';
                } else if (payload.api_connected) {
                    apiLabel.textContent = 'MAGMA Live';
                    apiDot.className = 'size-1.5 rounded-full bg-emerald-400';
                } else {
                    apiLabel.textContent = 'Jarak & Angin Aktif';
                    apiDot.className = 'size-1.5 rounded-full bg-sky-400';
                }
            }

            if (selectEl instanceof HTMLSelectElement && allVolcanoes.length > 0) {
                const currentOptionsCount = selectEl.options.length;
                if (currentOptionsCount <= 1) {
                    allVolcanoes.forEach((v) => {
                        const opt = document.createElement('option');
                        opt.value = v.slug;
                        opt.textContent = `${v.name} (${v.region}) • ${Number(v.distance_km).toFixed(1)} km`;
                        selectEl.appendChild(opt);
                    });
                }
                selectEl.value = pinned;
            }

            if (selected) {
                if (nameEl) {
                    nameEl.textContent = selected.name;
                }
                if (regionEl) {
                    regionEl.textContent = pinned ? `Wilayah Keluarga • ${selected.region}` : `Terdekat • ${selected.region}`;
                }
                if (distEl) {
                    distEl.textContent = Number(selected.distance_km).toFixed(1);
                }
                if (statusEl) {
                    statusEl.textContent = selected.official_status || 'Menunggu API Resmi MAGMA';
                    statusEl.className = selected.official_status
                        ? 'font-semibold text-emerald-300'
                        : 'font-semibold text-amber-300';
                }

                const ash = selected.ash_wind;
                if (ash) {
                    if (ashTitleEl) {
                        ashTitleEl.textContent = ash.label;
                    }
                    if (ashDescEl) {
                        ashDescEl.textContent = ash.description;
                    }

                    const isDownwindNear = ash.status === 'downwind';
                    if (ashBoxEl) {
                        ashBoxEl.className = `flex items-start gap-2.5 rounded-2xl border px-3.5 py-2.5 text-xs backdrop-blur-md ${
                            isDownwindNear
                                ? 'border-amber-400/40 bg-amber-500/15 text-amber-100'
                                : 'border-white/15 bg-zinc-900/40 text-zinc-100'
                        }`;
                    }
                    if (ashIconEl) {
                        ashIconEl.className = `mt-0.5 size-4 shrink-0 ${
                            isDownwindNear ? 'text-amber-400' : 'text-emerald-400'
                        }`;
                    }
                }
            }
        });
    }

    async function fetchNearbyOverview(lat = null, lon = null) {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const params = new URLSearchParams();
        if (lat !== null && lon !== null) {
            params.set('lat', String(lat));
            params.set('lon', String(lon));
        }

        const pinned = getPinnedVolcano();
        if (pinned) {
            params.set('volcano', pinned);
        }

        const query = params.toString();
        try {
            const response = await fetch(`/api/mitigation/nearby${query ? `?${query}` : ''}`, {
                headers: { Accept: 'application/json' },
                signal: activeController.signal,
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const payload = await response.json();
            if (payload && payload.available) {
                saveNearbyCache(payload);
                renderProximityCards(payload, !navigator.onLine);
                return payload;
            }
        } catch (error) {
            if (error?.name === 'AbortError') {
                return null;
            }
            const cached = getNearbyCache();
            if (cached && cached.available) {
                renderProximityCards(cached, true);
                return cached;
            }
        }

        return null;
    }

    function loadKitChecklist() {
        let saved = {};
        try {
            const raw = localStorage.getItem(KIT_STORAGE_KEY);
            saved = raw ? JSON.parse(raw) : {};
        } catch {
            saved = {};
        }

        document.querySelectorAll('[data-emergency-card]').forEach((card) => {
            const boxes = Array.from(card.querySelectorAll('[data-kit-item]'));
            let checkedCount = 0;

            boxes.forEach((box) => {
                if (!(box instanceof HTMLInputElement)) {
                    return;
                }
                const key = box.getAttribute('data-kit-item') || '';
                box.checked = Boolean(saved[key]);
                if (box.checked) {
                    checkedCount++;
                }
            });

            const progress = card.querySelector('[data-kit-progress]');
            if (progress) {
                progress.textContent = `${checkedCount}/${boxes.length} siap`;
            }
        });
    }

    function saveKitState(id, checked) {
        let saved = {};
        try {
            const raw = localStorage.getItem(KIT_STORAGE_KEY);
            saved = raw ? JSON.parse(raw) : {};
            saved[id] = checked;
            localStorage.setItem(KIT_STORAGE_KEY, JSON.stringify(saved));
        } catch {
            // Ignore storage errors
        }
        loadKitChecklist();
    }

    async function shareMitigationSummary(btn) {
        const labelEl = btn.querySelector('[data-share-label]');
        const volcanoName = latestOverview?.selected_volcano?.name || 'Wilayah Pantauan';
        const distanceKm = latestOverview?.selected_volcano?.distance_km ?? '--';
        const officialStatus = latestOverview?.selected_volcano?.official_status || 'Pantau status resmi di magma.esdm.go.id';
        const windText = latestOverview?.wind?.speed_kmh !== null && latestOverview?.wind?.speed_kmh !== undefined
            ? `${Number(latestOverview.wind.speed_kmh).toFixed(1)} km/h (${latestOverview.wind.direction_label || ''})`
            : '--';
        const ashText = latestOverview?.selected_volcano?.ash_wind?.label || '';
        const updatedAt = formatTimeLabel(latestOverview?.attribution?.updated_at);

        const text = [
            `Info Mitigasi Kebencanaan`,
            `Gunung Api: ${volcanoName} (${distanceKm} km dari lokasi)`,
            `Status MAGMA: ${officialStatus}`,
            `Angin: ${windText}${ashText ? ` • ${ashText}` : ''}`,
            `Pembaruan: ${updatedAt}`,
            `Sumber: MAGMA Indonesia, PVMBG (Aplikasi ini bukan kanal peringatan resmi PVMBG).`,
        ].join('\n');

        try {
            if (navigator.share) {
                await navigator.share({ title: 'Info Mitigasi Bencana', text });
                return;
            }
            if (navigator.clipboard) {
                await navigator.clipboard.writeText(text);
                if (labelEl) {
                    const prev = labelEl.textContent;
                    labelEl.textContent = 'Tersalin!';
                    setTimeout(() => {
                        labelEl.textContent = prev || 'Bagikan';
                    }, 2000);
                }
                return;
            }
        } catch {
            // User cancelled share or clipboard blocked
        }

        window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank', 'noopener,noreferrer');
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const tabBtn = target.closest('[data-emergency-tab]');
        if (tabBtn) {
            const card = tabBtn.closest('[data-emergency-card]');
            const tab = tabBtn.getAttribute('data-emergency-tab');
            if (!card || !tab) {
                return;
            }

            card.querySelectorAll('[data-emergency-tab]').forEach((btn) => {
                const active = btn.getAttribute('data-emergency-tab') === tab;
                btn.setAttribute('aria-pressed', String(active));
                btn.classList.toggle('bg-white', active);
                btn.classList.toggle('text-zinc-950', active);
                btn.classList.toggle('text-zinc-300', !active);
            });

            card.querySelectorAll('[data-emergency-panel]').forEach((panel) => {
                const show = panel.getAttribute('data-emergency-panel') === tab;
                panel.classList.toggle('hidden', !show);
                panel.classList.toggle('flex', show);
            });
            return;
        }

        const shareBtn = target.closest('[data-share-mitigation]');
        if (shareBtn) {
            shareMitigationSummary(shareBtn);
        }
    });

    document.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        if (target.matches('[data-kit-item]') && target instanceof HTMLInputElement) {
            const id = target.getAttribute('data-kit-item') || '';
            saveKitState(id, target.checked);
            return;
        }

        if (target.matches('[data-proximity-select]') && target instanceof HTMLSelectElement) {
            setPinnedVolcano(target.value);
            const loc = window.__latestWindPayload?.location;
            fetchNearbyOverview(loc?.latitude ?? null, loc?.longitude ?? null);
        }
    });

    function initMitigationHub() {
        loadKitChecklist();

        const hasCard = document.querySelector('[data-proximity-card]') !== null;
        if (!hasCard) {
            return;
        }

        const cached = getNearbyCache();
        if (cached && cached.available) {
            renderProximityCards(cached, !navigator.onLine);
        }

        const loc = window.__latestWindPayload?.location;
        if (loc && loc.latitude !== undefined && loc.longitude !== undefined) {
            fetchNearbyOverview(loc.latitude, loc.longitude);
        } else {
            fetchNearbyOverview();
        }
    }

    window.addEventListener('wind:updated', (event) => {
        const loc = event?.detail?.payload?.location;
        if (document.querySelector('[data-proximity-card]')) {
            fetchNearbyOverview(loc?.latitude ?? null, loc?.longitude ?? null);
        }
    });

    document.addEventListener('livewire:navigated', initMitigationHub);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMitigationHub, { once: true });
    } else {
        initMitigationHub();
    }
})();
