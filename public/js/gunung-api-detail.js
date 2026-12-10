(() => {
    if (window.__gunungApiDetailInitialized) {
        return;
    }
    window.__gunungApiDetailInitialized = true;

    const PAGE_SIZE = 10;
    const detailCache = new Map();
    const activityPageState = new Map();
    const sectionPageState = new Map();
    let activeRequestId = 0;

    function isSafeHttpUrl(url) {
        return typeof url === 'string' && /^https?:\/\//i.test(url.trim());
    }

    function levelStyles(levelNumber, statusText) {
        const s = String(statusText || '').toLowerCase();
        const lvl = Number(levelNumber) || (
            s.includes('level iv') || s.includes('awas') ? 4 :
            s.includes('level iii') || s.includes('siaga') ? 3 :
            s.includes('level ii') || s.includes('waspada') ? 2 :
            s.includes('level i') || s.includes('normal') ? 1 : 0
        );

        if (lvl === 4) {
            return {
                dot: 'size-2.5 shrink-0 rounded-full bg-red-500 animate-pulse',
                badge: 'inline-flex items-center rounded-full border border-red-500/45 bg-red-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-red-200',
            };
        }
        if (lvl === 3) {
            return {
                dot: 'size-2.5 shrink-0 rounded-full bg-orange-400',
                badge: 'inline-flex items-center rounded-full border border-orange-500/45 bg-orange-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-orange-200',
            };
        }
        if (lvl === 2) {
            return {
                dot: 'size-2.5 shrink-0 rounded-full bg-amber-400',
                badge: 'inline-flex items-center rounded-full border border-amber-400/40 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-200',
            };
        }
        if (lvl === 1) {
            return {
                dot: 'size-2.5 shrink-0 rounded-full bg-emerald-400',
                badge: 'inline-flex items-center rounded-full border border-emerald-400/35 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-200',
            };
        }

        return {
            dot: 'size-2.5 shrink-0 rounded-full bg-amber-400',
            badge: 'inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-zinc-200',
        };
    }

    /* ---------- Custom Liquid Glass Sort Dropdown ---------- */

    function setSortDropdownOpen(wrapper, open) {
        const trigger = wrapper.querySelector('[data-activity-sort]');
        const menu = wrapper.querySelector('[data-activity-sort-menu]');
        const chevron = wrapper.querySelector('[data-sort-chevron]');

        if (menu) {
            menu.classList.toggle('hidden', !open);
        }
        if (trigger) {
            trigger.setAttribute('aria-expanded', String(open));
        }
        if (chevron) {
            chevron.classList.toggle('rotate-180', open);
        }
    }

    function closeAllSortDropdowns(exceptWrapper = null) {
        document.querySelectorAll('[data-activity-sort-wrapper]').forEach((wrapper) => {
            if (exceptWrapper && wrapper === exceptWrapper) {
                return;
            }
            setSortDropdownOpen(wrapper, false);
        });
    }

    /* ---------- Pagination Renderer (10 items per page) ---------- */

    function computePageNumbers(currentPage, totalPages) {
        if (totalPages <= 7) {
            return Array.from({ length: totalPages }, (_, idx) => idx + 1);
        }

        const pages = [1];
        const start = Math.max(2, currentPage - 1);
        const end = Math.min(totalPages - 1, currentPage + 1);

        if (start > 2) {
            pages.push('ellipsis-left');
        }
        for (let p = start; p <= end; p += 1) {
            pages.push(p);
        }
        if (end < totalPages - 1) {
            pages.push('ellipsis-right');
        }
        pages.push(totalPages);

        return pages;
    }

    function renderPaginationBar(navEl, { totalItems, currentPage, totalPages, startIdx, endIdx, onPageChange }) {
        if (!navEl) {
            return;
        }

        if (totalItems <= PAGE_SIZE || totalPages <= 1) {
            navEl.classList.add('hidden');
            navEl.classList.remove('flex');
            navEl.replaceChildren();
            return;
        }

        navEl.classList.remove('hidden');
        navEl.classList.add('flex');

        const info = document.createElement('div');
        info.className = 'text-xs text-slate-500 tabular-nums';
        info.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} data`;

        const controls = document.createElement('div');
        controls.className = 'flex flex-wrap items-center gap-1';

        const createNavBtn = (label, targetPage, disabled, isActive = false, ariaLabel = null) => {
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
                ? 'inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-slate-900 px-2.5 text-xs font-bold text-white tabular-nums transition'
                : disabled
                    ? 'inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-slate-100 px-2.5 text-xs font-medium text-slate-300 cursor-not-allowed'
                    : 'inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-slate-100 px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-200 hover:text-slate-950 tabular-nums transition cursor-pointer';
            btn.textContent = label;
            if (!disabled && !isActive) {
                btn.addEventListener('click', () => onPageChange(targetPage));
            }
            return btn;
        };

        controls.appendChild(createNavBtn('‹', currentPage - 1, currentPage <= 1, false, 'Halaman sebelumnya'));

        computePageNumbers(currentPage, totalPages).forEach((entry) => {
            if (typeof entry === 'string') {
                const dots = document.createElement('span');
                dots.className = 'inline-flex h-8 min-w-6 items-center justify-center text-xs text-zinc-500';
                dots.textContent = '…';
                controls.appendChild(dots);
                return;
            }
            controls.appendChild(createNavBtn(String(entry), entry, false, entry === currentPage, `Halaman ${entry}`));
        });

        controls.appendChild(createNavBtn('›', currentPage + 1, currentPage >= totalPages, false, 'Halaman berikutnya'));

        navEl.replaceChildren(info, controls);
    }

    /* ---------- 4-Level Activity Tabs, Indicator, Search, Sort & Pagination ---------- */

    function positionActivityIndicator(root, instant = false) {
        const indicator = root.querySelector('[data-activity-indicator]');
        const activeTab = root.querySelector('[data-activity-tab][aria-selected="true"]');
        if (!(indicator instanceof HTMLElement) || !(activeTab instanceof HTMLElement)) {
            return;
        }

        if (instant) {
            indicator.style.transition = 'none';
        }
        indicator.style.width = `${activeTab.offsetWidth}px`;
        indicator.style.transform = `translate3d(${activeTab.offsetLeft}px, ${activeTab.offsetTop}px, 0)`;
        indicator.style.opacity = '1';

        if (instant) {
            void indicator.offsetWidth;
            indicator.style.transition = '';
        }
    }

    function applyActivityFilterAndSort(level, resetPage = false, scrollIntoView = false) {
        const listEl = document.querySelector(`[data-activity-list="${level}"]`);
        if (!listEl) {
            return;
        }

        const searchInput = document.querySelector(`[data-activity-search="${level}"]`);
        const sortTrigger = document.querySelector(`[data-activity-sort="${level}"]`);
        const emptyEl = document.querySelector(`[data-activity-empty="${level}"]`);
        const paginationEl = document.querySelector(`[data-activity-pagination="${level}"]`);

        const query = searchInput instanceof HTMLInputElement ? searchInput.value.trim().toLowerCase() : '';
        const sortMode = sortTrigger ? (sortTrigger.getAttribute('data-sort-value') || 'newest') : 'newest';

        const cards = Array.from(listEl.querySelectorAll('[data-activity-item]'));

        cards.sort((a, b) => {
            const nameA = a.getAttribute('data-sort-name') || '';
            const nameB = b.getAttribute('data-sort-name') || '';
            const dateA = a.getAttribute('data-sort-date') || '';
            const dateB = b.getAttribute('data-sort-date') || '';

            if (sortMode === 'name_asc') {
                return nameA.localeCompare(nameB, 'id');
            }
            if (sortMode === 'name_desc') {
                return nameB.localeCompare(nameA, 'id');
            }
            if (sortMode === 'oldest') {
                return dateA.localeCompare(dateB) || nameA.localeCompare(nameB, 'id');
            }

            return dateB.localeCompare(dateA) || nameA.localeCompare(nameB, 'id');
        });

        cards.forEach((card) => listEl.appendChild(card));

        const matchedCards = cards.filter((card) => {
            const haystack = (card.getAttribute('data-search-text') || '').toLowerCase();
            return query === '' || haystack.includes(query);
        });

        const totalItems = matchedCards.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
        const storedPage = resetPage ? 1 : (activityPageState.get(level) || 1);
        const currentPage = Math.min(Math.max(1, storedPage), totalPages);
        activityPageState.set(level, currentPage);

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const endIdx = Math.min(startIdx + PAGE_SIZE, totalItems);
        const visibleSet = new Set(matchedCards.slice(startIdx, endIdx));

        cards.forEach((card) => {
            card.classList.toggle('hidden', !visibleSet.has(card));
        });

        if (emptyEl) {
            emptyEl.classList.toggle('hidden', totalItems > 0);
        }

        renderPaginationBar(paginationEl, {
            totalItems,
            currentPage,
            totalPages,
            startIdx,
            endIdx,
            onPageChange: (nextPage) => {
                activityPageState.set(level, nextPage);
                applyActivityFilterAndSort(level, false, true);
            },
        });

        if (scrollIntoView) {
            listEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function applySectionPagination(sectionKey, resetPage = false, scrollIntoView = false) {
        const listEl = document.querySelector(`[data-section-paginate="${sectionKey}"]`);
        const paginationEl = document.querySelector(`[data-section-pagination="${sectionKey}"]`);
        if (!listEl) {
            return;
        }

        const items = Array.from(listEl.children);
        const totalItems = items.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
        const storedPage = resetPage ? 1 : (sectionPageState.get(sectionKey) || 1);
        const currentPage = Math.min(Math.max(1, storedPage), totalPages);
        sectionPageState.set(sectionKey, currentPage);

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const endIdx = Math.min(startIdx + PAGE_SIZE, totalItems);

        items.forEach((item, idx) => {
            item.classList.toggle('hidden', idx < startIdx || idx >= endIdx);
        });

        renderPaginationBar(paginationEl, {
            totalItems,
            currentPage,
            totalPages,
            startIdx,
            endIdx,
            onPageChange: (nextPage) => {
                sectionPageState.set(sectionKey, nextPage);
                applySectionPagination(sectionKey, false, true);
            },
        });

        if (scrollIntoView) {
            listEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function initGunungApiLists() {
        document.querySelectorAll('[data-activity-tabs-root]').forEach((root) => {
            positionActivityIndicator(root, true);
        });

        document.querySelectorAll('[data-activity-list]').forEach((listEl) => {
            const level = listEl.getAttribute('data-activity-list');
            if (level) {
                applyActivityFilterAndSort(level, false, false);
            }
        });

        document.querySelectorAll('[data-section-paginate]').forEach((listEl) => {
            const key = listEl.getAttribute('data-section-paginate');
            if (key) {
                applySectionPagination(key, false, false);
            }
        });
    }

    function switchActivityTab(root, level) {
        const prevActive = root.querySelector('[data-activity-tab][aria-selected="true"]');
        const prevLevel = Number(prevActive?.getAttribute('data-activity-tab') || 4);
        const nextLevel = Number(level);
        if (prevActive && prevLevel === nextLevel) {
            return;
        }

        closeAllSortDropdowns();

        // Tabs are ordered 4 -> 3 -> 2 -> 1 (left to right)
        const movingRight = nextLevel < prevLevel;

        root.querySelectorAll('[data-activity-tab]').forEach((tab) => {
            const active = tab.getAttribute('data-activity-tab') === level;
            tab.setAttribute('aria-selected', String(active));
        });

        root.querySelectorAll('[data-activity-panel]').forEach((panel) => {
            const show = panel.getAttribute('data-activity-panel') === level;
            panel.classList.remove('activity-panel-enter-right', 'activity-panel-enter-left');
            panel.classList.toggle('hidden', !show);

            if (show) {
                void panel.offsetWidth;
                panel.classList.add(movingRight ? 'activity-panel-enter-right' : 'activity-panel-enter-left');
            }
        });

        applyActivityFilterAndSort(level, false, false);
    }

    /* ---------- Interactive Volcano Detail Modal ---------- */

    function getModal() {
        return document.querySelector('[data-gunung-detail-modal]');
    }

    function closeModal() {
        const modal = getModal();
        if (modal instanceof HTMLElement) {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        }
        const reportModal = document.querySelector('[data-report-detail-modal]');
        if (reportModal instanceof HTMLElement) {
            reportModal.classList.add('hidden');
            reportModal.setAttribute('aria-hidden', 'true');
        }
        document.body.style.overflow = '';
    }

    function openReportModal(data) {
        const modal = document.querySelector('[data-report-detail-modal]');
        if (!(modal instanceof HTMLElement)) {
            return;
        }
        closeAllSortDropdowns();

        const catEl = modal.querySelector('[data-report-modal-category]');
        const titleEl = modal.querySelector('[data-report-modal-title]');
        const metaEl = modal.querySelector('[data-report-modal-meta]');
        const summaryEl = modal.querySelector('[data-report-modal-summary]');
        const tipBox = modal.querySelector('[data-report-modal-tip-box]');
        const tipEl = modal.querySelector('[data-report-modal-tip]');
        const reporterEl = modal.querySelector('[data-report-modal-reporter]');

        if (catEl) {
            catEl.textContent = data.category || 'Laporan Kebencanaan';
        }
        if (titleEl) {
            titleEl.textContent = data.title || 'Detail Laporan';
        }
        if (metaEl) {
            metaEl.textContent = [data.region, data.datetime].filter(Boolean).join(' • ') || 'PVMBG / MAGMA Indonesia';
        }
        if (summaryEl) {
            summaryEl.textContent = data.summary || 'Belum ada deskripsi lengkap pada laporan ini.';
        }
        if (tipBox && tipEl) {
            const tip = typeof data.safety_tip === 'string' ? data.safety_tip.trim() : '';
            tipEl.textContent = tip;
            tipBox.classList.toggle('hidden', tip === '');
        }
        if (reporterEl) {
            reporterEl.textContent = data.reporter ? `Pelapor: ${data.reporter}` : '';
        }

        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function applyPhoto(modal, photoUrl, captionText, volcanoName) {
        const wrap = modal.querySelector('[data-modal-photo-wrap]');
        const img = modal.querySelector('[data-modal-photo]');
        const caption = modal.querySelector('[data-modal-photo-caption]');
        const link = modal.querySelector('[data-modal-photo-link]');

        if (!wrap || !(img instanceof HTMLImageElement)) {
            return;
        }

        if (isSafeHttpUrl(photoUrl)) {
            img.src = photoUrl;
            img.alt = volcanoName || 'Foto Gunung Api PVMBG';
            if (caption) {
                caption.textContent = captionText || 'Foto Visual PVMBG';
            }
            if (link instanceof HTMLAnchorElement) {
                link.href = photoUrl;
            }
            wrap.classList.remove('hidden');
        } else {
            img.removeAttribute('src');
            wrap.classList.add('hidden');
        }
    }

    function applyTextBox(box, textEl, content) {
        if (!box || !textEl) {
            return;
        }
        const clean = typeof content === 'string' ? content.trim() : '';
        if (clean !== '') {
            textEl.textContent = clean;
            box.classList.remove('hidden');
        } else {
            textEl.textContent = '';
            box.classList.add('hidden');
        }
    }

    function updateModalMapLink(modal, data) {
        const mapLink = modal.querySelector('[data-modal-map-link]');
        if (!(mapLink instanceof HTMLAnchorElement) || !data) {
            return;
        }

        const basePath = mapLink.dataset.baseHref || mapLink.getAttribute('href')?.split('?')[0] || '/';
        mapLink.dataset.baseHref = basePath;

        const params = new URLSearchParams();
        const identifier = data.code || data.slug || data.name || '';
        if (String(identifier).trim() !== '') {
            params.set('gunung', String(identifier).trim());
        }
        if (typeof data.name === 'string' && data.name.trim() !== '') {
            params.set('nama', data.name.trim());
        }
        if (typeof data.latitude === 'number' && Number.isFinite(data.latitude)) {
            params.set('lat', String(data.latitude));
        }
        if (typeof data.longitude === 'number' && Number.isFinite(data.longitude)) {
            params.set('lon', String(data.longitude));
        }

        const query = params.toString();
        mapLink.setAttribute('href', query ? `${basePath}?${query}` : basePath);
    }

    function populateModalBase(modal, data) {
        const nameEl = modal.querySelector('[data-modal-name]');
        const subtitleEl = modal.querySelector('[data-modal-subtitle]');
        const dotEl = modal.querySelector('[data-modal-level-dot]');
        const statusEl = modal.querySelector('[data-modal-status-badge]');
        const elevEl = modal.querySelector('[data-modal-elevation]');
        const coordsEl = modal.querySelector('[data-modal-coords]');
        const extraLabelEl = modal.querySelector('[data-modal-extra-label]');
        const extraValEl = modal.querySelector('[data-modal-extra-value]');
        const eruptionDateEl = modal.querySelector('[data-modal-eruption-date]');
        const eruptionAgeEl = modal.querySelector('[data-modal-eruption-age]');
        const eruptionDescEl = modal.querySelector('[data-modal-eruption-desc]');
        const visualBox = modal.querySelector('[data-modal-visual-box]');
        const visualText = modal.querySelector('[data-modal-visual-text]');
        const recBox = modal.querySelector('[data-modal-rec-box]');
        const recText = modal.querySelector('[data-modal-rec-text]');
        const loadingEl = modal.querySelector('[data-modal-loading]');

        const styles = levelStyles(data.level, data.status);
        if (dotEl) {
            dotEl.className = styles.dot;
        }
        if (statusEl) {
            statusEl.className = styles.badge;
            statusEl.textContent = data.status || 'Pantauan MAGMA PVMBG';
        }
        if (nameEl) {
            nameEl.textContent = data.name || 'Gunung Api';
        }

        const subParts = [];
        if (data.region) {
            subParts.push(data.region);
        }
        if (data.datetime) {
            subParts.push(data.datetime);
        } else if (data.section) {
            subParts.push(data.section);
        }
        if (subtitleEl) {
            subtitleEl.textContent = subParts.join(' • ') || 'MAGMA Indonesia, PVMBG';
        }

        if (elevEl) {
            elevEl.textContent = data.elevation_m ? `${Number(data.elevation_m).toLocaleString('id-ID')} mdpl` : '--';
        }
        if (coordsEl) {
            coordsEl.textContent =
                typeof data.latitude === 'number' && typeof data.longitude === 'number'
                    ? `${data.latitude.toFixed(3)}, ${data.longitude.toFixed(3)}`
                    : '--';
        }
        if (extraLabelEl) {
            extraLabelEl.textContent = data.extra_label || 'Kode MAGMA';
        }
        if (extraValEl) {
            extraValEl.textContent = data.extra_value || (data.code ? String(data.code).toUpperCase() : '--');
        }

        applyPhoto(modal, data.photo_url, data.photo_source, data.name);
        applyTextBox(visualBox, visualText, data.visual);
        applyTextBox(recBox, recText, data.recommendation);
        updateModalMapLink(modal, data);

        if (eruptionAgeEl) {
            eruptionAgeEl.classList.add('hidden');
            eruptionAgeEl.textContent = '';
        }
        if (eruptionDescEl) {
            eruptionDescEl.classList.add('hidden');
            eruptionDescEl.textContent = '';
        }
        if (eruptionDateEl) {
            eruptionDateEl.textContent = data.code
                ? 'Memuat riwayat erupsi resmi dari MAGMA...'
                : 'Riwayat erupsi tersedia melalui kode resmi MAGMA.';
        }
        if (loadingEl) {
            loadingEl.classList.toggle('hidden', !data.code);
            loadingEl.classList.toggle('flex', Boolean(data.code));
        }
    }

    function applyLiveDetail(modal, baseData, detail) {
        const dotEl = modal.querySelector('[data-modal-level-dot]');
        const statusEl = modal.querySelector('[data-modal-status-badge]');
        const subtitleEl = modal.querySelector('[data-modal-subtitle]');
        const elevEl = modal.querySelector('[data-modal-elevation]');
        const coordsEl = modal.querySelector('[data-modal-coords]');
        const eruptionDateEl = modal.querySelector('[data-modal-eruption-date]');
        const eruptionAgeEl = modal.querySelector('[data-modal-eruption-age]');
        const eruptionDescEl = modal.querySelector('[data-modal-eruption-desc]');
        const visualBox = modal.querySelector('[data-modal-visual-box]');
        const visualText = modal.querySelector('[data-modal-visual-text]');
        const recBox = modal.querySelector('[data-modal-rec-box]');
        const recText = modal.querySelector('[data-modal-rec-text]');
        const loadingEl = modal.querySelector('[data-modal-loading]');

        if (loadingEl) {
            loadingEl.classList.add('hidden');
            loadingEl.classList.remove('flex');
        }

        if (!detail || !detail.available) {
            if (eruptionDateEl) {
                eruptionDateEl.textContent = 'Belum ada catatan erupsi terbaru dari API MAGMA.';
            }
            return;
        }

        if (detail.official_status) {
            const styles = levelStyles(detail.level_number, detail.official_status);
            if (dotEl) {
                dotEl.className = styles.dot;
            }
            if (statusEl) {
                statusEl.className = styles.badge;
                statusEl.textContent = detail.official_status;
            }
        }

        const region = baseData.region || detail.region;
        const reportDate = baseData.datetime || detail.report_date;
        const subParts = [region, reportDate].filter(Boolean);
        if (subtitleEl && subParts.length > 0) {
            subtitleEl.textContent = subParts.join(' • ');
        }

        if (elevEl && !baseData.elevation_m && detail.elevation_m) {
            elevEl.textContent = `${Number(detail.elevation_m).toLocaleString('id-ID')} mdpl`;
        }
        if (
            coordsEl &&
            typeof baseData.latitude !== 'number' &&
            typeof detail.latitude === 'number' &&
            typeof detail.longitude === 'number'
        ) {
            coordsEl.textContent = `${detail.latitude.toFixed(3)}, ${detail.longitude.toFixed(3)}`;
        }

        if (!isSafeHttpUrl(baseData.photo_url) && isSafeHttpUrl(detail.photo_url)) {
            applyPhoto(modal, detail.photo_url, detail.photo_source, baseData.name || detail.name);
        }

        if (!baseData.visual && detail.visual_summary) {
            applyTextBox(visualBox, visualText, detail.visual_summary);
        }
        if (!baseData.recommendation && detail.recommendation) {
            applyTextBox(recBox, recText, detail.recommendation);
        }

        updateModalMapLink(modal, {
            ...baseData,
            code: baseData.code || detail.code,
            slug: baseData.slug || detail.slug,
            name: baseData.name || detail.name,
            latitude: typeof baseData.latitude === 'number' ? baseData.latitude : detail.latitude,
            longitude: typeof baseData.longitude === 'number' ? baseData.longitude : detail.longitude,
        });

        const eruption = detail.last_eruption;
        if (eruption && eruption.display_datetime) {
            if (eruptionDateEl) {
                eruptionDateEl.textContent = eruption.display_datetime;
            }
            if (eruptionAgeEl && eruption.relative_label) {
                eruptionAgeEl.textContent = eruption.relative_label;
                eruptionAgeEl.classList.remove('hidden');
            }
            if (eruptionDescEl && eruption.visual_summary) {
                eruptionDescEl.textContent = eruption.visual_summary;
                eruptionDescEl.classList.remove('hidden');
            }
        } else if (eruptionDateEl) {
            eruptionDateEl.textContent = 'Tidak tercatat laporan erupsi (VEN) terbaru di MAGMA.';
        }
    }

    async function openModalWithPayload(data) {
        const modal = getModal();
        if (!(modal instanceof HTMLElement)) {
            return;
        }

        closeAllSortDropdowns();
        populateModalBase(modal, data);
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        const code = typeof data.code === 'string' ? data.code.trim().toUpperCase() : '';
        if (!code) {
            return;
        }

        const reqId = ++activeRequestId;

        if (detailCache.has(code)) {
            applyLiveDetail(modal, data, detailCache.get(code));
            return;
        }

        try {
            const response = await fetch(`/api/mitigation/volcano/${encodeURIComponent(code)}`, {
                headers: { Accept: 'application/json' },
            });
            const json = response.ok ? await response.json() : null;
            if (json && json.available) {
                detailCache.set(code, json);
            }
            if (reqId === activeRequestId) {
                applyLiveDetail(modal, data, json);
            }
        } catch {
            if (reqId === activeRequestId) {
                applyLiveDetail(modal, data, null);
            }
        }
    }

    /* ---------- Event Delegation ---------- */

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const sortTrigger = target.closest('[data-activity-sort]');
        if (sortTrigger) {
            const wrapper = sortTrigger.closest('[data-activity-sort-wrapper]');
            if (wrapper) {
                const isOpen = sortTrigger.getAttribute('aria-expanded') === 'true';
                closeAllSortDropdowns(wrapper);
                setSortDropdownOpen(wrapper, !isOpen);
            }
            return;
        }

        const sortOption = target.closest('[data-activity-sort-option]');
        if (sortOption) {
            const wrapper = sortOption.closest('[data-activity-sort-wrapper]');
            const trigger = wrapper?.querySelector('[data-activity-sort]');
            const labelEl = trigger?.querySelector('[data-sort-label]');
            const level = wrapper?.getAttribute('data-activity-sort-wrapper');
            const value = sortOption.getAttribute('data-activity-sort-option') || 'newest';
            const label = sortOption.getAttribute('data-option-label') || 'Terbaru';

            if (trigger) {
                trigger.setAttribute('data-sort-value', value);
            }
            if (labelEl) {
                labelEl.textContent = label;
            }
            if (wrapper) {
                wrapper.querySelectorAll('[data-activity-sort-option]').forEach((opt) => {
                    const selected = opt === sortOption;
                    opt.setAttribute('aria-selected', String(selected));
                    opt.classList.toggle('bg-slate-100', selected);
                    opt.classList.toggle('text-slate-950', selected);
                    opt.classList.toggle('text-slate-600', !selected);
                    opt.classList.toggle('hover:bg-slate-50', !selected);
                    const check = opt.querySelector('[data-sort-check]');
                    if (check) {
                        check.classList.toggle('opacity-0', !selected);
                    }
                });
                setSortDropdownOpen(wrapper, false);
            }
            if (level) {
                applyActivityFilterAndSort(level, true, false);
            }
            return;
        }

        if (!target.closest('[data-activity-sort-wrapper]')) {
            closeAllSortDropdowns();
        }

        const activityTab = target.closest('[data-activity-tab]');
        if (activityTab) {
            const root = activityTab.closest('[data-activity-tabs-root]');
            const level = activityTab.getAttribute('data-activity-tab');
            if (root && level) {
                switchActivityTab(root, level);
            }
            return;
        }

        const trigger = target.closest('[data-gunung-detail-trigger]');
        if (trigger) {
            const raw = trigger.getAttribute('data-volcano-payload');
            if (!raw) {
                return;
            }
            try {
                const payload = JSON.parse(raw);
                openModalWithPayload(payload);
            } catch {
                // Ignore malformed payload
            }
            return;
        }

        const reportTrigger = target.closest('[data-report-detail-trigger]');
        if (reportTrigger) {
            const raw = reportTrigger.getAttribute('data-report-payload');
            if (!raw) {
                return;
            }
            try {
                openReportModal(JSON.parse(raw));
            } catch {
                // Ignore malformed payload
            }
            return;
        }

        if (
            target.closest('[data-gunung-modal-close]') ||
            target.matches('[data-gunung-modal-backdrop]') ||
            target.closest('[data-report-modal-close]') ||
            target.matches('[data-report-modal-backdrop]')
        ) {
            closeModal();
        }
    });

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement && target.hasAttribute('data-activity-search')) {
            const level = target.getAttribute('data-activity-search');
            if (level) {
                applyActivityFilterAndSort(level, true, false);
            }
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllSortDropdowns();
            closeModal();
        }
    });

    document.addEventListener('livewire:navigating', () => {
        closeAllSortDropdowns();
        closeModal();
    });

    document.addEventListener('livewire:navigated', () => {
        requestAnimationFrame(initGunungApiLists);
    });

    window.addEventListener('resize', () => {
        document.querySelectorAll('[data-activity-tabs-root]').forEach((root) => {
            positionActivityIndicator(root, true);
        });
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => requestAnimationFrame(initGunungApiLists), { once: true });
    } else {
        requestAnimationFrame(initGunungApiLists);
    }
})();
