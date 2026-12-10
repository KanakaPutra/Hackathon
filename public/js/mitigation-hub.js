(() => {
    if (window.__mitigationHubInitialized) {
        return;
    }
    window.__mitigationHubInitialized = true;

    const KIT_STORAGE_KEY = 'mitigation_kit_checklist_v1';
    const PINNED_VOLCANO_KEY = 'mitigation_pinned_volcano_v1';
    const LAST_NEARBY_KEY = 'mitigation_last_nearby_v1';

    const BOARD_PAGE_SIZE = 8;

    let latestOverview = null;
    let activeController = null;
    let activeBoardLevelFilter = null;
    let boardSearchQuery = '';
    let boardCurrentPage = 1;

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

    function getLevelPillClass(levelNumber) {
        if (levelNumber === 4) {
            return 'border-red-500/40 bg-red-500/20 text-red-200';
        }
        if (levelNumber === 3) {
            return 'border-orange-500/40 bg-orange-500/20 text-orange-200';
        }
        if (levelNumber === 2) {
            return 'border-amber-400/35 bg-amber-500/15 text-amber-200';
        }
        if (levelNumber === 1) {
            return 'border-emerald-500/35 bg-emerald-500/15 text-emerald-200';
        }
        return 'border-white/12 bg-white/8 text-zinc-300';
    }

    function getBoardGuidance(level) {
        if (level === 4) {
            return {
                dot: 'size-2 shrink-0 rounded-full bg-red-500 animate-pulse',
                text: 'Level IV (Awas): Erupsi berpotensi mengancam pemukiman — wajib patuhi zona evakuasi resmi PVMBG & BPBD.',
            };
        }
        if (level === 3) {
            return {
                dot: 'size-2 shrink-0 rounded-full bg-orange-400',
                text: 'Level III (Siaga): Aktivitas meningkat signifikan — siapkan Tas Siaga, masker N95, dan pantau radius bahaya.',
            };
        }
        if (level === 2) {
            return {
                dot: 'size-2 shrink-0 rounded-full bg-amber-300',
                text: 'Level II (Waspada): Aktivitas di atas normal — jauhi area kawah yang dilarang dan ikuti pembaruan PVMBG.',
            };
        }
        if (level === 1) {
            return {
                dot: 'size-2 shrink-0 rounded-full bg-emerald-400',
                text: 'Level I (Normal): Aktivitas dasar stabil — tetap jaga kesiapsiagaan dasar saat beraktivitas di sekitar gunung.',
            };
        }
        return {
            dot: 'size-2 shrink-0 rounded-full bg-emerald-400',
            text: 'Menampilkan prioritas gunung api dari level tertinggi & terdekat dari lokasi Anda. Ketuk kartu untuk melihat di peta.',
        };
    }

    function computeBoardPages(currentPage, totalPages) {
        if (totalPages <= 7) {
            return Array.from({ length: totalPages }, (_, idx) => idx + 1);
        }
        const pages = [1];
        const start = Math.max(2, currentPage - 1);
        const end = Math.min(totalPages - 1, currentPage + 1);
        if (start > 2) {
            pages.push('ellipsis-l');
        }
        for (let p = start; p <= end; p += 1) {
            pages.push(p);
        }
        if (end < totalPages - 1) {
            pages.push('ellipsis-r');
        }
        pages.push(totalPages);
        return pages;
    }

    function renderBoardPagination(navEl, totalItems, totalPages, startIdx, endIdx) {
        if (!navEl) {
            return;
        }
        if (totalItems <= BOARD_PAGE_SIZE || totalPages <= 1) {
            navEl.classList.add('hidden');
            navEl.classList.remove('flex');
            navEl.replaceChildren();
            return;
        }

        navEl.classList.remove('hidden');
        navEl.classList.add('flex');

        const info = document.createElement('div');
        info.className = 'text-xs text-zinc-400 tabular-nums';
        info.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} gunung api`;

        const controls = document.createElement('div');
        controls.className = 'flex flex-wrap items-center gap-1';

        const makeBtn = (label, targetPage, disabled, isActive = false, ariaLabel = null) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = disabled;
            if (ariaLabel) {
                btn.setAttribute('aria-label', ariaLabel);
            }
            if (isActive) {
                btn.setAttribute('aria-current', 'page');
            }
            btn.className = isActive
                ? 'inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-white px-2.5 text-xs font-bold text-zinc-950 shadow-xs tabular-nums transition'
                : disabled
                    ? 'inline-flex h-8 min-w-8 items-center justify-center rounded-full border border-white/10 bg-zinc-900/40 px-2.5 text-xs font-medium text-zinc-600 cursor-not-allowed'
                    : 'inline-flex h-8 min-w-8 items-center justify-center rounded-full border border-white/15 bg-zinc-900/65 px-2.5 text-xs font-medium text-zinc-200 hover:border-emerald-400/45 hover:bg-white/12 hover:text-white tabular-nums transition cursor-pointer';
            btn.textContent = label;
            if (!disabled && !isActive) {
                btn.addEventListener('click', () => {
                    boardCurrentPage = targetPage;
                    if (latestOverview) {
                        renderVolcanoStatusBoard(latestOverview, !navigator.onLine);
                    }
                });
            }
            return btn;
        };

        controls.appendChild(makeBtn('‹', boardCurrentPage - 1, boardCurrentPage <= 1, false, 'Halaman sebelumnya'));

        computeBoardPages(boardCurrentPage, totalPages).forEach((entry) => {
            if (typeof entry === 'string') {
                const dots = document.createElement('span');
                dots.className = 'inline-flex h-8 min-w-6 items-center justify-center text-xs text-zinc-500';
                dots.textContent = '…';
                controls.appendChild(dots);
                return;
            }
            controls.appendChild(makeBtn(String(entry), entry, false, entry === boardCurrentPage, `Halaman ${entry}`));
        });

        controls.appendChild(makeBtn('›', boardCurrentPage + 1, boardCurrentPage >= totalPages, false, 'Halaman berikutnya'));

        navEl.replaceChildren(info, controls);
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

        const byLevel = activeBoardLevelFilter !== null
            ? sorted.filter((v) => v.level_number === activeBoardLevelFilter)
            : sorted;

        const q = boardSearchQuery.trim().toLowerCase();
        const filtered = q === ''
            ? byLevel
            : byLevel.filter((v) => `${v.name || ''} ${v.region || ''} ${v.official_status || ''}`.toLowerCase().includes(q));

        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / BOARD_PAGE_SIZE));
        boardCurrentPage = Math.min(Math.max(1, boardCurrentPage), totalPages);
        const startIdx = (boardCurrentPage - 1) * BOARD_PAGE_SIZE;
        const endIdx = Math.min(startIdx + BOARD_PAGE_SIZE, totalItems);
        const visible = filtered.slice(startIdx, endIdx);

        boards.forEach((board) => {
            const badgeLabel = board.querySelector('[data-board-api-label]');
            const badgeDot = board.querySelector('[data-board-api-dot]');
            const clearBtn = board.querySelector('[data-board-clear-filter]');
            const captionEl = board.querySelector('[data-board-list-caption]');
            const guidanceDot = board.querySelector('[data-board-guidance-dot]');
            const listEl = board.querySelector('[data-board-volcano-list]');
            const paginationEl = board.querySelector('[data-board-pagination]');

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
                    filterBtn.classList.toggle('ring-white/75', isActive);
                    filterBtn.classList.toggle('scale-[1.01]', isActive);
                }
            });

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', activeBoardLevelFilter === null);
            }

            const guidance = getBoardGuidance(activeBoardLevelFilter);
            if (captionEl) {
                captionEl.textContent = guidance.text;
            }
            if (guidanceDot) {
                guidanceDot.className = guidance.dot;
            }

            if (!listEl) {
                return;
            }

            if (visible.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-span-full rounded-2xl border border-dashed border-white/15 bg-zinc-900/40 px-4 py-6 text-center text-xs text-zinc-300';
                empty.textContent = q !== ''
                    ? `Tidak ditemukan gunung api yang cocok dengan "${boardSearchQuery.trim()}".`
                    : apiConnected
                        ? 'Tidak ada gunung api pada tingkat aktivitas yang dipilih saat ini.'
                        : 'Status level resmi per gunung belum tersedia karena kredensial MAGMA API belum dikonfigurasi.';
                listEl.replaceChildren(empty);
                renderBoardPagination(paginationEl, 0, 1, 0, 0);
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
                btn.className = 'group flex min-w-0 flex-col justify-between gap-2.5 rounded-2xl border border-white/10 bg-zinc-900/45 p-3.5 text-left hover:border-emerald-400/45 hover:bg-white/10 transition cursor-pointer';

                const top = document.createElement('div');
                top.className = 'min-w-0';

                const titleRow = document.createElement('div');
                titleRow.className = 'flex items-center gap-1.5';

                const dot = document.createElement('span');
                dot.className = `size-2 shrink-0 rounded-full ${getLevelDotClass(v.level_number)}`;

                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate text-sm font-bold text-white';
                nameSpan.textContent = v.name || '';

                titleRow.append(dot, nameSpan);

                const regionDiv = document.createElement('div');
                regionDiv.className = 'mt-0.5 truncate text-[11px] text-zinc-400';
                regionDiv.textContent = v.region || 'Indonesia';

                top.append(titleRow, regionDiv);

                const bottom = document.createElement('div');
                bottom.className = 'flex items-center justify-between gap-2 border-t border-white/8 pt-2 text-[11px]';

                const statusPill = document.createElement('span');
                statusPill.className = `truncate rounded-full border px-2 py-0.5 font-semibold ${getLevelPillClass(v.level_number)}`;
                statusPill.textContent = v.official_status || 'Pantauan';

                const right = document.createElement('span');
                right.className = 'flex shrink-0 items-center gap-1 font-semibold tabular-nums text-emerald-300 group-hover:translate-x-0.5 transition-transform';

                const distSpan = document.createElement('span');
                distSpan.textContent = v.distance_km !== undefined && v.distance_km !== null
                    ? `${Number(v.distance_km).toFixed(0)} km`
                    : 'Peta';

                right.append(distSpan, createMapPinIcon());
                bottom.append(statusPill, right);
                btn.append(top, bottom);
                fragment.appendChild(btn);
            });

            listEl.replaceChildren(fragment);
            renderBoardPagination(paginationEl, totalItems, totalPages, startIdx, endIdx);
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
                boardCurrentPage = 1;
                if (latestOverview) {
                    renderVolcanoStatusBoard(latestOverview, !navigator.onLine);
                }
            }
            return;
        }

        if (target.closest('[data-board-clear-filter]')) {
            activeBoardLevelFilter = null;
            boardCurrentPage = 1;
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

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement && target.matches('[data-board-search]')) {
            boardSearchQuery = target.value;
            boardCurrentPage = 1;
            if (latestOverview) {
                renderVolcanoStatusBoard(latestOverview, !navigator.onLine);
            }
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
