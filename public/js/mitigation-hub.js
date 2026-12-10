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
    let activeBoardLevelFilter = null;
    let showAllBoardVolcanoes = false;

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

    function setDropdownOpenState(wrapper, isOpen) {
        const card = wrapper.closest('[data-proximity-card]');
        const toggleBtn = wrapper.querySelector('[data-proximity-dropdown-toggle]');
        const menu = wrapper.querySelector('[data-proximity-dropdown-menu]');
        const chevron = wrapper.querySelector('[data-proximity-dropdown-chevron]');

        if (menu) {
            menu.classList.toggle('hidden', !isOpen);
        }
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
        }
        if (chevron) {
            chevron.classList.toggle('rotate-180', isOpen);
        }
        if (card) {
            card.classList.toggle('z-30', isOpen);
        }
    }

    function closeProximityDropdowns(exceptMenu = null) {
        document.querySelectorAll('[data-proximity-dropdown-wrapper]').forEach((wrapper) => {
            const menu = wrapper.querySelector('[data-proximity-dropdown-menu]');
            if (exceptMenu && menu === exceptMenu) {
                return;
            }
            setDropdownOpenState(wrapper, false);
        });
    }

    function createCheckIcon(isSelected) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2.2');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('class', `size-4 shrink-0 text-emerald-400 ${isSelected ? '' : 'opacity-0'}`);

        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', 'M5 13l4 4L19 7');
        path.setAttribute('stroke-linecap', 'round');
        path.setAttribute('stroke-linejoin', 'round');
        svg.appendChild(path);

        return svg;
    }

    function buildOptionButton({ slug, title, subtitle, distanceText, isSelected }) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('role', 'option');
        btn.setAttribute('data-proximity-option', slug);
        btn.setAttribute('aria-selected', String(isSelected));
        btn.className = `flex w-full items-center justify-between gap-2.5 rounded-xl px-2.5 py-2 text-left text-xs transition cursor-pointer ${
            isSelected
                ? 'bg-white/12 text-white'
                : 'text-zinc-200 hover:bg-white/8 hover:text-white'
        }`;

        const left = document.createElement('span');
        left.className = 'min-w-0 flex-1';

        const titleSpan = document.createElement('span');
        titleSpan.className = 'block truncate font-medium text-white';
        titleSpan.textContent = title;

        const subtitleSpan = document.createElement('span');
        subtitleSpan.className = 'block truncate text-[11px] text-zinc-400';
        subtitleSpan.textContent = subtitle;

        left.append(titleSpan, subtitleSpan);
        btn.appendChild(left);

        const right = document.createElement('span');
        right.className = 'flex shrink-0 items-center gap-2';

        if (distanceText) {
            const distBadge = document.createElement('span');
            distBadge.className = 'rounded-full bg-white/8 px-2 py-0.5 text-[11px] font-medium tabular-nums text-emerald-300';
            distBadge.textContent = distanceText;
            right.appendChild(distBadge);
        }

        right.appendChild(createCheckIcon(isSelected));
        btn.appendChild(right);

        return btn;
    }

    function renderDropdownOptions(listEl, allVolcanoes, pinnedSlug) {
        const fragment = document.createDocumentFragment();

        fragment.appendChild(buildOptionButton({
            slug: '',
            title: 'Otomatis: Terdekat dari Lokasi Saya',
            subtitle: 'Gunakan koordinat lokasi aktif',
            distanceText: null,
            isSelected: !pinnedSlug,
        }));

        if (allVolcanoes.length > 0) {
            const divider = document.createElement('div');
            divider.className = 'my-1 border-t border-white/10';
            fragment.appendChild(divider);

            allVolcanoes.forEach((v) => {
                fragment.appendChild(buildOptionButton({
                    slug: v.slug,
                    title: v.name,
                    subtitle: v.region,
                    distanceText: `${Number(v.distance_km).toFixed(1)} km`,
                    isSelected: pinnedSlug === v.slug,
                }));
            });
        }

        listEl.replaceChildren(fragment);
    }

    function getLevelDotClass(levelNumber) {
        if (levelNumber === 4) {
            return 'bg-red-500';
        }
        if (levelNumber === 3) {
            return 'bg-orange-400';
        }
        if (levelNumber === 2) {
            return 'bg-amber-300';
        }
        if (levelNumber === 1) {
            return 'bg-emerald-400';
        }
        return 'bg-amber-400/80';
    }

    function createMapPinIcon() {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('class', 'size-3.5 transition-transform group-hover:translate-x-0.5');

        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', 'M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z');
        path.setAttribute('stroke-linecap', 'round');
        path.setAttribute('stroke-linejoin', 'round');

        const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '11');
        circle.setAttribute('r', '2');

        svg.append(path, circle);
        return svg;
    }

    function renderDangerZoneAlert(alert) {
        const banner = document.querySelector('[data-danger-zone-banner]');
        const titleEl = document.querySelector('[data-danger-zone-title]');
        const descEl = document.querySelector('[data-danger-zone-desc]');
        const badgeEl = document.querySelector('[data-danger-zone-email-badge]');
        const notifDot = document.querySelector('[data-notif-dot]');
        const notifTitle = document.querySelector('[data-notif-title]');
        const notifBody = document.querySelector('[data-notif-body]');

        if (!alert || !alert.in_danger_radius || !alert.volcano) {
            banner?.classList.add('hidden');
            if (notifDot) {
                notifDot.className = 'absolute top-2 right-2.5 size-1.5 rounded-full bg-emerald-500';
            }
            if (notifTitle) {
                notifTitle.textContent = 'Peringatan Radius Siaga';
            }
            if (notifBody) {
                const rad = alert?.radius_km ?? 15;
                notifBody.textContent = `Lokasi Anda aman di luar radius ${rad} km gunung api Level III (Siaga) / Level IV (Awas).`;
            }
            return;
        }

        const v = alert.volcano;
        const dist = Number(v.distance_km).toFixed(1);
        const rad = Number(alert.radius_km || 15).toFixed(0);
        let emailText = 'Email peringatan aktif';

        if (alert.email_status === 'sent') {
            emailText = 'Notifikasi email terkirim ✓';
        } else if (alert.email_status === 'cooldown') {
            emailText = 'Email peringatan sudah dikirim';
        } else if (alert.email_status === 'login_required') {
            emailText = 'Login untuk terima email peringatan';
        } else if (alert.email_status === 'failed') {
            emailText = 'Pengiriman email gagal sementara';
        }

        if (titleEl) {
            titleEl.textContent = `PERINGATAN RADIUS ${v.official_status} — ${v.name}`;
        }
        if (descEl) {
            descEl.textContent = `Lokasi Anda terdeteksi ${dist} km dari kawah ${v.name} (${v.region}), berada dalam radius waspada ≤ ${rad} km. Ikuti rekomendasi resmi PVMBG dan siapkan evakuasi.`;
        }
        if (badgeEl) {
            badgeEl.textContent = emailText;
        }
        banner?.classList.remove('hidden');

        if (notifDot) {
            notifDot.className = 'absolute top-1.5 right-2 size-2 rounded-full bg-red-500 animate-pulse';
        }
        if (notifTitle) {
            notifTitle.textContent = `Peringatan: ${v.name} (${v.official_status})`;
        }
        if (notifBody) {
            notifBody.textContent = `Anda berada ${dist} km dari kawah (≤ ${rad} km). ${emailText}.`;
        }
    }

    function renderVolcanoStatusBoard(payload, isCachedOffline = false) {
        const boards = document.querySelectorAll('[data-volcano-status-board]');
        if (boards.length === 0 || !payload || !payload.available) {
            return;
        }

        const allVolcanoes = Array.isArray(payload.all_volcanoes) ? payload.all_volcanoes : [];
        const summary = payload.level_summary || {};
        const apiConnected = Boolean(payload.api_connected);

        const sorted = [...allVolcanoes].sort((a, b) => {
            const levelA = typeof a.level_number === 'number' ? a.level_number : 0;
            const levelB = typeof b.level_number === 'number' ? b.level_number : 0;
            if (levelA !== levelB) {
                return levelB - levelA;
            }
            return Number(a.distance_km ?? 99999) - Number(b.distance_km ?? 99999);
        });

        const filtered = activeBoardLevelFilter !== null
            ? sorted.filter((v) => v.level_number === activeBoardLevelFilter)
            : sorted;

        const visible = showAllBoardVolcanoes ? filtered : filtered.slice(0, 8);

        boards.forEach((board) => {
            const badgeLabel = board.querySelector('[data-board-api-label]');
            const badgeDot = board.querySelector('[data-board-api-dot]');
            const clearBtn = board.querySelector('[data-board-clear-filter]');
            const toggleAllBtn = board.querySelector('[data-board-toggle-all]');
            const captionEl = board.querySelector('[data-board-list-caption]');
            const listEl = board.querySelector('[data-board-volcano-list]');

            if (badgeLabel && badgeDot) {
                if (isCachedOffline) {
                    badgeLabel.textContent = 'Data Cache';
                    badgeDot.className = 'size-1.5 rounded-full bg-amber-400';
                } else if (apiConnected) {
                    badgeLabel.textContent = `MAGMA Live • ${summary.total_monitored || allVolcanoes.length} Pantauan`;
                    badgeDot.className = 'size-1.5 rounded-full bg-emerald-400';
                } else {
                    badgeLabel.textContent = 'Menunggu API Resmi MAGMA';
                    badgeDot.className = 'size-1.5 rounded-full bg-amber-400';
                }
            }

            [4, 3, 2, 1].forEach((lvl) => {
                const countEl = board.querySelector(`[data-level-count="${lvl}"]`);
                const val = summary[`level_${lvl}`];
                if (countEl) {
                    countEl.textContent = typeof val === 'number' ? String(val) : '—';
                }

                const filterBtn = board.querySelector(`[data-board-level-filter="${lvl}"]`);
                if (filterBtn) {
                    const isActive = activeBoardLevelFilter === lvl;
                    filterBtn.setAttribute('aria-pressed', String(isActive));
                    filterBtn.classList.toggle('ring-2', isActive);
                    filterBtn.classList.toggle('ring-white/70', isActive);
                }
            });

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', activeBoardLevelFilter === null);
            }

            if (captionEl) {
                if (activeBoardLevelFilter !== null) {
                    const labels = { 4: 'Level IV (Awas)', 3: 'Level III (Siaga)', 2: 'Level II (Waspada)', 1: 'Level I (Normal)' };
                    captionEl.textContent = `Filter aktif: ${labels[activeBoardLevelFilter]} — ketuk gunung api untuk melihat di peta:`;
                } else {
                    captionEl.textContent = 'Pantauan gunung api terdekat dari lokasi Anda — ketuk untuk melihat di peta:';
                }
            }

            if (toggleAllBtn) {
                const canExpand = filtered.length > 8;
                toggleAllBtn.classList.toggle('hidden', !canExpand);
                toggleAllBtn.setAttribute('aria-expanded', String(showAllBoardVolcanoes));
                toggleAllBtn.textContent = showAllBoardVolcanoes
                    ? 'Tampilkan ringkas'
                    : `Lihat semua (${filtered.length})`;
            }

            if (!listEl) {
                return;
            }

            if (visible.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-span-full rounded-2xl border border-white/10 bg-zinc-900/35 px-4 py-3 text-xs text-zinc-300';
                empty.textContent = apiConnected
                    ? 'Tidak ada gunung api pada tingkat aktivitas yang dipilih saat ini.'
                    : 'Status level resmi per gunung belum tersedia karena kredensial MAGMA API belum dikonfigurasi. Klik "Tampilkan Semua" untuk melihat semua titik gunung api di peta.';
                listEl.replaceChildren(empty);
                return;
            }

            const fragment = document.createDocumentFragment();
            visible.forEach((v) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-focus-volcano', '');
                btn.dataset.slug = v.slug || '';
                btn.dataset.name = v.name || '';
                btn.dataset.region = v.region || '';
                btn.dataset.lat = String(v.latitude ?? '');
                btn.dataset.lon = String(v.longitude ?? '');
                btn.dataset.distance = String(v.distance_km ?? '');
                btn.dataset.status = v.official_status || '';
                btn.dataset.level = v.level_number !== null && v.level_number !== undefined ? String(v.level_number) : '';
                btn.className = 'group flex min-w-0 items-center justify-between gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/40 px-3 py-2.5 text-left hover:border-emerald-400/40 hover:bg-white/10 transition cursor-pointer';

                const left = document.createElement('div');
                left.className = 'min-w-0 flex-1';

                const titleRow = document.createElement('div');
                titleRow.className = 'flex items-center gap-1.5';

                const dot = document.createElement('span');
                dot.className = `size-2 shrink-0 rounded-full ${getLevelDotClass(v.level_number)}`;

                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate text-xs font-semibold text-white';
                nameSpan.textContent = v.name || '';

                titleRow.append(dot, nameSpan);

                const regionDiv = document.createElement('div');
                regionDiv.className = 'mt-0.5 truncate text-[11px] text-zinc-400';
                regionDiv.textContent = v.official_status
                    ? `${v.region} • ${v.official_status}`
                    : v.region || '';

                left.append(titleRow, regionDiv);

                const right = document.createElement('span');
                right.className = 'flex shrink-0 items-center gap-1 text-[11px] font-medium tabular-nums text-emerald-300';

                const distSpan = document.createElement('span');
                distSpan.textContent = v.distance_km !== undefined && v.distance_km !== null
                    ? `${Number(v.distance_km).toFixed(0)} km`
                    : 'Peta';

                right.append(distSpan, createMapPinIcon());
                btn.append(left, right);
                fragment.appendChild(btn);
            });

            listEl.replaceChildren(fragment);
        });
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
            const dropdownLabelEl = card.querySelector('[data-proximity-dropdown-label]');
            const dropdownDistEl = card.querySelector('[data-proximity-dropdown-distance]');
            const dropdownDotEl = card.querySelector('[data-proximity-dropdown-dot]');
            const dropdownListEl = card.querySelector('[data-proximity-dropdown-list]');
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

            if (dropdownLabelEl && dropdownDistEl && dropdownDotEl) {
                if (pinned && selected) {
                    dropdownLabelEl.textContent = `${selected.name} (${selected.region})`;
                    dropdownDistEl.textContent = `${Number(selected.distance_km).toFixed(1)} km`;
                    dropdownDistEl.classList.remove('hidden');
                    dropdownDotEl.className = 'size-2 shrink-0 rounded-full bg-sky-400';
                } else {
                    dropdownLabelEl.textContent = 'Otomatis: Terdekat dari Lokasi Saya';
                    dropdownDistEl.classList.add('hidden');
                    dropdownDotEl.className = 'size-2 shrink-0 rounded-full bg-emerald-400';
                }
            }

            if (dropdownListEl) {
                renderDropdownOptions(dropdownListEl, allVolcanoes, pinned);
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

        renderVolcanoStatusBoard(payload, isCachedOffline);
        renderDangerZoneAlert(payload.danger_zone_alert || null);

        window.__latestMitigationPayload = payload;
        window.dispatchEvent(new CustomEvent('mitigation:updated', {
            detail: { payload, isCachedOffline },
        }));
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
                btn.classList.toggle('shadow-xs', active);
                btn.classList.toggle('text-zinc-300', !active);
                btn.classList.toggle('hover:text-white', !active);
                btn.classList.toggle('hover:bg-white/10', !active);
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
            return;
        }

        const dropdownToggle = target.closest('[data-proximity-dropdown-toggle]');
        if (dropdownToggle) {
            event.stopPropagation();
            const wrapper = dropdownToggle.closest('[data-proximity-dropdown-wrapper]');
            const menu = wrapper?.querySelector('[data-proximity-dropdown-menu]');
            if (!wrapper || !menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeProximityDropdowns(willOpen ? menu : null);
            setDropdownOpenState(wrapper, willOpen);
            return;
        }

        const levelBtn = target.closest('[data-board-level-filter]');
        if (levelBtn) {
            const parsed = Number(levelBtn.getAttribute('data-board-level-filter'));
            if (Number.isFinite(parsed)) {
                activeBoardLevelFilter = activeBoardLevelFilter === parsed ? null : parsed;
                if (latestOverview) {
                    renderVolcanoStatusBoard(latestOverview, !navigator.onLine);
                }
            }
            return;
        }

        if (target.closest('[data-board-clear-filter]')) {
            activeBoardLevelFilter = null;
            if (latestOverview) {
                renderVolcanoStatusBoard(latestOverview, !navigator.onLine);
            }
            return;
        }

        if (target.closest('[data-board-toggle-all]')) {
            showAllBoardVolcanoes = !showAllBoardVolcanoes;
            if (latestOverview) {
                renderVolcanoStatusBoard(latestOverview, !navigator.onLine);
            }
            return;
        }

        const focusVolcanoBtn = target.closest('[data-focus-volcano]');
        if (focusVolcanoBtn instanceof HTMLElement) {
            const lat = Number(focusVolcanoBtn.dataset.lat);
            const lon = Number(focusVolcanoBtn.dataset.lon);
            if (Number.isFinite(lat) && Number.isFinite(lon)) {
                window.dispatchEvent(new CustomEvent('map:focus-volcano', {
                    detail: {
                        slug: focusVolcanoBtn.dataset.slug || '',
                        name: focusVolcanoBtn.dataset.name || 'Gunung Api',
                        region: focusVolcanoBtn.dataset.region || '',
                        latitude: lat,
                        longitude: lon,
                        distance_km: focusVolcanoBtn.dataset.distance ? Number(focusVolcanoBtn.dataset.distance) : null,
                        official_status: focusVolcanoBtn.dataset.status || null,
                        level_number: focusVolcanoBtn.dataset.level ? Number(focusVolcanoBtn.dataset.level) : null,
                    },
                }));
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            return;
        }

        const optionBtn = target.closest('[data-proximity-option]');
        if (optionBtn) {
            event.stopPropagation();
            const slug = optionBtn.getAttribute('data-proximity-option') || '';
            setPinnedVolcano(slug);
            closeProximityDropdowns();
            const loc = window.__latestWindPayload?.location;
            fetchNearbyOverview(loc?.latitude ?? null, loc?.longitude ?? null);
            return;
        }

        if (!target.closest('[data-proximity-dropdown-wrapper]')) {
            closeProximityDropdowns();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeProximityDropdowns();
        }
    });

    document.addEventListener('change', (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement && target.matches('[data-kit-item]')) {
            const id = target.getAttribute('data-kit-item') || '';
            saveKitState(id, target.checked);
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

    window.addEventListener('mitigation:pin-volcano', (event) => {
        const slug = event?.detail?.slug;
        if (typeof slug === 'string') {
            setPinnedVolcano(slug);
            const loc = window.__latestWindPayload?.location;
            fetchNearbyOverview(loc?.latitude ?? null, loc?.longitude ?? null);
        }
    });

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
