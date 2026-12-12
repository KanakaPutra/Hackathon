(() => {
    if (window.__navbarInitialized) {
        return;
    }
    window.__navbarInitialized = true;

    const NEARBY_CACHE_KEY = 'mitigation_last_nearby_v1';

    let activeSearchScope = 'All';
    let searchDebounceTimer = null;
    let searchFetchController = null;
    let volcanoPrefetchPromise = null;
    let cachedVolcanoes = null;
    let currentSearchItems = [];
    let highlightedIndex = -1;

    const STATIC_PAGES = [
        { title: 'Peta Interaktif Indonesia', subtitle: 'Pantau gunung api, radius bahaya & arah angin', href: '/', scope: 'Peta', keywords: 'peta map indonesia radar angin wind status satelit relief' },
        { title: 'Gunung Api — Perubahan Tingkat Aktivitas', subtitle: 'Daftar 69 gunung api Level IV Awas hingga Level I Normal', href: '/gunung-api?bagian=Perubahan+Tingkat+Aktivitas', scope: 'Gunung Api', keywords: 'gunung api awas siaga waspada normal level aktivitas pvmbg magma' },
        { title: 'VAR (Laporan Aktivitas Gunung Api)', subtitle: 'Laporan harian pengamatan visual & kegempaan', href: '/gunung-api?bagian=VAR+%28Laporan+Aktivitas%29', scope: 'Gunung Api', keywords: 'var laporan aktivitas harian visual kawah' },
        { title: 'VEN (Laporan Erupsi)', subtitle: 'Catatan letusan & tinggi kolom abu vulkanik', href: '/gunung-api?bagian=VEN+%28Laporan+Erupsi%29', scope: 'Gunung Api', keywords: 'ven erupsi letusan kolom abu vulkanik' },
        { title: 'VONA (Industri Penerbangan)', subtitle: 'Kode warna penerbangan RED / ORANGE / YELLOW / GREEN', href: '/gunung-api?bagian=VONA+%28Industri+Penerbangan%29', scope: 'Gunung Api', keywords: 'vona penerbangan pesawat red orange yellow green abu' },
        { title: 'Peta KRB (Kawasan Rawan Bencana)', subtitle: 'Zona bahaya gunung api PVMBG', href: '/gunung-api?bagian=Peta+KRB', scope: 'Gunung Api', keywords: 'krb kawasan rawan bencana peta zona bahaya' },
        { title: 'Pengamatan Visual Kamera', subtitle: 'Foto kamera CCTV pengamatan gunung api', href: '/gunung-api?bagian=Pengamatan+Visual', scope: 'Gunung Api', keywords: 'visual kamera cctv foto kawah' },
        { title: 'Live Seismograf (Helicorder)', subtitle: 'Rekaman getaran seismik real-time PVMBG', href: '/gunung-api?bagian=Live+Seismograf', scope: 'Gunung Api', keywords: 'seismograf helicorder gempa vulkanik getaran' },
        { title: 'Gerakan Tanah — Prakiraan & Tanggapan', subtitle: 'Laporan resmi longsor & tanda awal gerakan tanah', href: '/gerakan-tanah', scope: 'Gerakan Tanah', keywords: 'gerakan tanah longsor lereng hujan retakan tanah' },
        { title: 'Tanggapan Kejadian Gerakan Tanah', subtitle: 'Laporan kejadian longsor terbaru PVMBG', href: '/gerakan-tanah?bagian=Tanggapan+Kejadian', scope: 'Gerakan Tanah', keywords: 'tanggapan kejadian longsor laporan pvmbg' },
        { title: 'Peta Zona Kerentanan Gerakan Tanah', subtitle: 'Pemantauan wilayah rawan longsor', href: '/gerakan-tanah?bagian=Peta+Zona+Kerentanan', scope: 'Gerakan Tanah', keywords: 'zona kerentanan longsor lereng' },
        { title: 'Gempa Bumi & Tsunami', subtitle: 'Kajian kejadian gempabumi & protokol 20-20-20', href: '/gempa-bumi-tsunami', scope: 'Gempa Bumi & Tsunami', keywords: 'gempa bumi tsunami magnitudo guncangan pesisir 20-20-20' },
        { title: 'Kajian Kejadian Gempabumi', subtitle: 'Analisis geologi kejadian gempa bumi PVMBG', href: '/gempa-bumi-tsunami?bagian=Kajian+Kejadian', scope: 'Gempa Bumi & Tsunami', keywords: 'kajian kejadian gempa geologi pvmbg' },
        { title: 'Edukasi — Panduan Kesiapsiagaan', subtitle: '3 langkah utama saat gempa, erupsi & longsor', href: '/edukasi', scope: 'Edukasi', keywords: 'edukasi panduan kesiapsiagaan bencana darurat nomor 112 115 117' },
        { title: 'Edukasi — Dampak Bencana Geologi', subtitle: 'Dampak erupsi, gempa, tsunami & longsor beserta cara meminimalkannya', href: '/edukasi?bagian=Dampak+Bencana', scope: 'Edukasi', keywords: 'dampak bencana akibat erupsi abu ispa gempa tsunami longsor kerugian' },
        { title: 'Tas Siaga Bencana (72 Jam)', subtitle: 'Checklist perlengkapan darurat keluarga', href: '/edukasi?bagian=Tas+Siaga+Bencana', scope: 'Edukasi', keywords: 'tas siaga bencana checklist p3k masker n95 senter dokumen' },
        { title: 'Prosedur Evakuasi Cepat', subtitle: 'Langkah prioritas sebelum & saat menuju titik kumpul', href: '/edukasi?bagian=Prosedur+Evakuasi', scope: 'Edukasi', keywords: 'evakuasi titik kumpul jalur aman peluit' },
        { title: 'Video & Infografis Level Gunung Api', subtitle: 'Arti Level I Normal sampai Level IV Awas', href: '/edukasi?bagian=Video+%26+Infografis', scope: 'Edukasi', keywords: 'infografis level gunung api normal waspada siaga awas' },
    ];

    function enforceDarkTheme() {
        try {
            localStorage.setItem('flux.appearance', 'dark');
        } catch {
            // Ignore storage errors
        }

        document.documentElement.classList.add('dark');
        document.documentElement.classList.remove('light');

        if (window.Flux && 'appearance' in window.Flux) {
            window.Flux.appearance = 'dark';
        }

        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) {
            meta.setAttribute('content', '#0a0a0a');
        }
    }

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function closeSearchResults() {
        const box = document.querySelector('[data-navbar-search-results]');
        if (box) {
            box.classList.add('hidden');
        }
        highlightedIndex = -1;
    }

    function closeAllPopovers(except = null) {
        const mobileMenu = document.getElementById('mobile-navbar-menu');
        const mobileBtn = document.querySelector('[data-navbar-mobile-toggle]');
        const userMenu = document.querySelector('[data-navbar-user-menu]');
        const userBtn = document.querySelector('[data-navbar-user-toggle]');
        const notifMenu = document.querySelector('[data-navbar-notif-menu]');
        const filterMenu = document.querySelector('[data-navbar-filter-menu]');

        document.querySelectorAll('[data-navbar-dropdown-menu]').forEach((menu) => {
            if (except !== menu) {
                menu.classList.add('hidden');
            }
        });
        document.querySelectorAll('[data-navbar-dropdown-toggle]').forEach((btn) => {
            const targetId = btn.getAttribute('aria-controls');
            const targetMenu = targetId ? document.getElementById(targetId) : null;
            if (except !== targetMenu) {
                btn.setAttribute('aria-expanded', 'false');
            }
        });

        if (except !== 'mobile' && mobileMenu) {
            mobileMenu.classList.add('hidden');
            mobileBtn?.setAttribute('aria-expanded', 'false');
            mobileBtn?.querySelector('[data-icon-open]')?.classList.remove('hidden');
            mobileBtn?.querySelector('[data-icon-close]')?.classList.add('hidden');
        }

        if (except !== 'user' && userMenu) {
            userMenu.classList.add('hidden');
            userBtn?.setAttribute('aria-expanded', 'false');
        }

        if (except !== 'notif' && notifMenu) {
            notifMenu.classList.add('hidden');
        }

        if (except !== 'filter' && filterMenu) {
            filterMenu.classList.add('hidden');
        }

        if (except !== 'search') {
            closeSearchResults();
        }
    }

    function getVolcanoListSync() {
        if (Array.isArray(window.__latestMitigationPayload?.all_volcanoes) && window.__latestMitigationPayload.all_volcanoes.length > 0) {
            cachedVolcanoes = window.__latestMitigationPayload.all_volcanoes;
            return cachedVolcanoes;
        }
        if (Array.isArray(cachedVolcanoes) && cachedVolcanoes.length > 0) {
            return cachedVolcanoes;
        }
        try {
            const raw = localStorage.getItem(NEARBY_CACHE_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            if (Array.isArray(parsed?.all_volcanoes) && parsed.all_volcanoes.length > 0) {
                cachedVolcanoes = parsed.all_volcanoes;
                return cachedVolcanoes;
            }
        } catch {
            // Ignore cache read error
        }
        return [];
    }

    async function ensureVolcanoList() {
        const existing = getVolcanoListSync();
        if (existing.length > 0) {
            return existing;
        }
        if (volcanoPrefetchPromise) {
            return volcanoPrefetchPromise;
        }
        volcanoPrefetchPromise = fetch('/api/mitigation/nearby?lat=-6.2088&lon=106.8456', {
            headers: { Accept: 'application/json' },
        })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (Array.isArray(data?.all_volcanoes)) {
                    cachedVolcanoes = data.all_volcanoes;
                    return cachedVolcanoes;
                }
                return [];
            })
            .catch(() => [])
            .finally(() => {
                volcanoPrefetchPromise = null;
            });

        return volcanoPrefetchPromise;
    }

    function levelBadgeHtml(levelNumber, officialStatus) {
        const lvl = Number(levelNumber);
        if (lvl === 4) {
            return `<span class="shrink-0 rounded-full bg-rose-500/20 px-2 py-0.5 text-[10px] font-semibold text-rose-300">Level IV Awas</span>`;
        }
        if (lvl === 3) {
            return `<span class="shrink-0 rounded-full bg-orange-500/20 px-2 py-0.5 text-[10px] font-semibold text-orange-300">Level III Siaga</span>`;
        }
        if (lvl === 2) {
            return `<span class="shrink-0 rounded-full bg-amber-500/20 px-2 py-0.5 text-[10px] font-semibold text-amber-300">Level II Waspada</span>`;
        }
        if (lvl === 1) {
            return `<span class="shrink-0 rounded-full bg-emerald-500/20 px-2 py-0.5 text-[10px] font-semibold text-emerald-300">Level I Normal</span>`;
        }
        if (officialStatus) {
            return `<span class="shrink-0 rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-medium text-zinc-300">${escapeHtml(officialStatus)}</span>`;
        }
        return '';
    }

    function navigateTo(url) {
        if (window.Livewire && typeof window.Livewire.navigate === 'function') {
            window.Livewire.navigate(url);
        } else {
            window.location.href = url;
        }
    }

    function openChatbotWithQuery(question) {
        const toggle = document.querySelector('[data-chatbot-toggle]');
        const panel = document.querySelector('[data-chatbot-panel]');
        const input = document.querySelector('[data-chatbot-input]');
        const form = document.querySelector('[data-chatbot-form]');

        if (panel && panel.getAttribute('data-open') !== 'true' && toggle instanceof HTMLElement) {
            toggle.click();
        }

        setTimeout(() => {
            if (input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement) {
                input.value = question;
                input.focus();
                if (form instanceof HTMLFormElement) {
                    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                }
            }
        }, 120);
    }

    function executeSearchItem(item) {
        const searchInput = document.querySelector('[data-navbar-search]');
        closeAllPopovers();

        if (item.type === 'volcano') {
            const v = item.payload;
            if (document.getElementById('disaster-map')) {
                window.dispatchEvent(new CustomEvent('map:focus-volcano', { detail: v }));
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                const params = new URLSearchParams();
                if (v.code || v.slug) {
                    params.set('gunung', v.code || v.slug);
                }
                if (v.name) {
                    params.set('nama', v.name);
                }
                if (Number.isFinite(Number(v.latitude))) {
                    params.set('lat', String(v.latitude));
                }
                if (Number.isFinite(Number(v.longitude))) {
                    params.set('lon', String(v.longitude));
                }
                navigateTo(`/?${params.toString()}`);
            }
            if (searchInput instanceof HTMLInputElement) {
                searchInput.value = '';
            }
            return;
        }

        if (item.type === 'location') {
            const loc = item.payload;
            if (window.WindStatus && typeof window.WindStatus.setLocation === 'function') {
                window.WindStatus.setLocation({
                    lat: loc.latitude,
                    lon: loc.longitude,
                    label: loc.label || loc.name,
                });
            }
            if (!document.getElementById('disaster-map')) {
                navigateTo('/');
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            if (searchInput instanceof HTMLInputElement) {
                searchInput.value = '';
            }
            return;
        }

        if (item.type === 'kb') {
            openChatbotWithQuery(item.payload.question);
            if (searchInput instanceof HTMLInputElement) {
                searchInput.value = '';
            }
            return;
        }

        if (item.type === 'page' && item.href) {
            navigateTo(item.href);
            if (searchInput instanceof HTMLInputElement) {
                searchInput.value = '';
            }
        }
    }

    function renderSearchDropdown(query, sections, isLoadingLocations = false) {
        const box = document.querySelector('[data-navbar-search-results]');
        if (!box) {
            return;
        }

        currentSearchItems = [];
        highlightedIndex = -1;

        const htmlParts = [];
        if (activeSearchScope !== 'All') {
            htmlParts.push(`
                <div class="mb-1.5 flex items-center justify-between gap-2 rounded-xl bg-white/6 px-2.5 py-1.5 text-[11px] text-zinc-300">
                    <span>Filter aktif: <strong class="text-white">${escapeHtml(activeSearchScope)}</strong></span>
                    <button type="button" data-navbar-filter-option="All" class="text-[11px] font-semibold text-emerald-400 hover:text-emerald-300 cursor-pointer">Reset</button>
                </div>
            `);
        }

        sections.forEach((section) => {
            if (!section.items || section.items.length === 0) {
                return;
            }
            htmlParts.push(
                `<div class="px-2.5 pt-2 pb-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">${escapeHtml(section.label)}</div>`
            );

            section.items.forEach((item) => {
                const idx = currentSearchItems.length;
                currentSearchItems.push(item);

                htmlParts.push(`
                    <button
                        type="button"
                        role="option"
                        data-navbar-search-idx="${idx}"
                        aria-selected="false"
                        class="flex w-full items-center justify-between gap-2.5 rounded-xl px-2.5 py-2 text-left transition cursor-pointer hover:bg-white/10 focus:outline-none"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-semibold text-white">${escapeHtml(item.title)}</span>
                            ${item.subtitle ? `<span class="mt-0.5 block truncate text-[11px] text-zinc-400">${escapeHtml(item.subtitle)}</span>` : ''}
                        </span>
                        ${item.badgeHtml || ''}
                    </button>
                `);
            });
        });

        if (isLoadingLocations) {
            htmlParts.push(`<div class="px-2.5 py-2 text-[11px] text-zinc-400">Mencari wilayah Indonesia...</div>`);
        }

        if (currentSearchItems.length === 0 && !isLoadingLocations) {
            htmlParts.push(`
                <div class="px-3 py-4 text-center">
                    <div class="text-xs font-semibold text-zinc-200">Tidak ada hasil untuk "${escapeHtml(query)}"</div>
                    <div class="mt-1 text-[11px] text-zinc-400">Coba nama gunung (mis. Merapi, Bromo), kota, atau topik bencana.</div>
                </div>
            `);
        }

        box.innerHTML = htmlParts.join('');
        box.classList.remove('hidden');
    }

    function updateHighlightedOption() {
        const box = document.querySelector('[data-navbar-search-results]');
        if (!box) {
            return;
        }
        box.querySelectorAll('[data-navbar-search-idx]').forEach((el) => {
            const idx = Number(el.getAttribute('data-navbar-search-idx'));
            const active = idx === highlightedIndex;
            el.setAttribute('aria-selected', String(active));
            el.classList.toggle('bg-white/15', active);
            if (active) {
                el.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    async function runGlobalSearch(rawQuery) {
        const query = String(rawQuery || '').trim();
        if (query === '') {
            closeSearchResults();
            return;
        }

        const qLower = query.toLowerCase();
        const scope = activeSearchScope;

        const includeVolcanoes = scope === 'All' || scope === 'Peta' || scope === 'Gunung Api';
        const includePages = true;
        const includeKb = scope === 'All' || scope === 'Edukasi' || scope === 'Gunung Api' || scope === 'Gerakan Tanah' || scope === 'Gempa Bumi & Tsunami';
        const includeLocations = (scope === 'All' || scope === 'Peta') && query.length >= 2 && navigator.onLine;

        const sections = [];

        // 1. Volcanoes (MAGMA)
        if (includeVolcanoes) {
            const volcanoes = getVolcanoListSync();
            const matchedVolcanoes = volcanoes
                .filter((v) => {
                    const hay = `${v.name || ''} ${v.region || ''} ${v.code || ''} ${v.official_status || ''}`.toLowerCase();
                    return hay.includes(qLower);
                })
                .slice(0, 5)
                .map((v) => ({
                    type: 'volcano',
                    title: v.name || 'Gunung Api',
                    subtitle: `${v.region || 'Indonesia'}${typeof v.distance_km === 'number' ? ` • ${v.distance_km.toFixed(0)} km` : ''}`,
                    badgeHtml: levelBadgeHtml(v.level_number, v.official_status),
                    payload: v,
                }));

            if (matchedVolcanoes.length > 0) {
                sections.push({ label: 'Gunung Api (Peta MAGMA)', items: matchedVolcanoes });
            }
        }

        // 2. Pages & Sections
        if (includePages) {
            const matchedPages = STATIC_PAGES
                .filter((page) => {
                    if (scope !== 'All' && page.scope !== scope) {
                        return false;
                    }
                    const hay = `${page.title} ${page.subtitle} ${page.keywords}`.toLowerCase();
                    return hay.includes(qLower);
                })
                .slice(0, 4)
                .map((page) => ({
                    type: 'page',
                    title: page.title,
                    subtitle: page.subtitle,
                    href: page.href,
                    badgeHtml: `<span class="shrink-0 rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-medium text-zinc-300">${escapeHtml(page.scope)}</span>`,
                }));

            if (matchedPages.length > 0) {
                sections.push({ label: 'Halaman & Fitur', items: matchedPages });
            }
        }

        // 3. Offline Knowledge Base (ask-KAI+)
        if (includeKb && window.KalderaChatCore) {
            try {
                const kb = await window.KalderaChatCore.loadKnowledgeBase();
                const stop = window.KalderaChatCore.stopwordsOf(kb);
                const hits = window.KalderaChatCore.retrieve(query, kb.items || [], stop, 3);
                if (hits.length > 0) {
                    sections.push({
                        label: 'Panduan Siaga (KALDERAI)',
                        items: hits.map((hit) => ({
                            type: 'kb',
                            title: hit.question || 'Panduan Kebencanaan',
                            subtitle: (hit.answer || '').slice(0, 90),
                            badgeHtml: `<span class="shrink-0 rounded-full bg-amber-500/20 px-2 py-0.5 text-[10px] font-semibold text-amber-300">Tanya AI</span>`,
                            payload: hit,
                        })),
                    });
                }
            } catch {
                // Ignore KB errors
            }
        }

        closeAllPopovers('search');
        renderSearchDropdown(query, sections, includeLocations);

        // If volcano list wasn't cached yet, prefetch it and refresh results
        if (includeVolcanoes && getVolcanoListSync().length === 0) {
            ensureVolcanoList().then((loaded) => {
                const input = document.querySelector('[data-navbar-search]');
                if (loaded.length > 0 && input instanceof HTMLInputElement && input.value.trim() === query) {
                    runGlobalSearch(query);
                }
            });
        }

        // 4. Async City / Location Search (Open-Meteo Geocoding)
        if (includeLocations) {
            if (searchFetchController) {
                searchFetchController.abort();
            }
            searchFetchController = new AbortController();

            try {
                const res = await fetch(`/api/weather/locations?q=${encodeURIComponent(query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: searchFetchController.signal,
                });
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }
                const data = await res.json();
                const input = document.querySelector('[data-navbar-search]');
                if (!(input instanceof HTMLInputElement) || input.value.trim() !== query) {
                    return;
                }

                const locs = Array.isArray(data?.results) ? data.results.slice(0, 4) : [];
                const nextSections = [...sections];
                if (locs.length > 0) {
                    nextSections.push({
                        label: 'Lokasi & Wilayah (Cek Angin)',
                        items: locs.map((loc) => ({
                            type: 'location',
                            title: loc.name || loc.label || query,
                            subtitle: loc.label || `${Number(loc.latitude).toFixed(2)}, ${Number(loc.longitude).toFixed(2)}`,
                            badgeHtml: `<span class="shrink-0 rounded-full bg-sky-500/20 px-2 py-0.5 text-[10px] font-semibold text-sky-300">Lokasi</span>`,
                            payload: loc,
                        })),
                    });
                }
                renderSearchDropdown(query, nextSections, false);
            } catch (error) {
                if (error?.name === 'AbortError') {
                    return;
                }
                const input = document.querySelector('[data-navbar-search]');
                if (input instanceof HTMLInputElement && input.value.trim() === query) {
                    renderSearchDropdown(query, sections, false);
                }
            }
        }
    }

    function syncFilterOptionStyles() {
        document.querySelectorAll('[data-navbar-filter-option]').forEach((btn) => {
            const val = btn.getAttribute('data-navbar-filter-option') || 'All';
            const isSelected = val === activeSearchScope;
            btn.classList.toggle('bg-zinc-100', isSelected);
            btn.classList.toggle('dark:bg-zinc-800', isSelected);
            btn.classList.toggle('font-semibold', isSelected);
        });
    }

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || !target.hasAttribute('data-navbar-search')) {
            return;
        }
        const val = target.value;
        if (searchDebounceTimer) {
            clearTimeout(searchDebounceTimer);
        }
        if (val.trim() === '') {
            closeSearchResults();
            return;
        }
        searchDebounceTimer = setTimeout(() => {
            runGlobalSearch(val);
        }, 200);
    });

    document.addEventListener('focusin', (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement && target.hasAttribute('data-navbar-search')) {
            if (target.value.trim() !== '') {
                runGlobalSearch(target.value);
            }
        }
    });

    function focusEmergencyWidget() {
        const widget = document.getElementById('emergency-widget');
        if (!(widget instanceof HTMLElement)) {
            return false;
        }

        const contactsTab = widget.querySelector('[data-emergency-tab="contacts"]');
        if (contactsTab instanceof HTMLButtonElement && contactsTab.getAttribute('aria-pressed') !== 'true') {
            contactsTab.click();
        }

        widget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        widget.classList.add('ring-2', 'ring-red-500/80');
        setTimeout(() => {
            widget.classList.remove('ring-2', 'ring-red-500/80');
        }, 1800);

        return true;
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const emergencyBtn = target.closest('[data-navbar-emergency-btn]');
        if (emergencyBtn) {
            event.preventDefault();
            closeAllPopovers();
            if (!focusEmergencyWidget()) {
                navigateTo('/#emergency-widget');
            }
            return;
        }

        const searchOption = target.closest('[data-navbar-search-idx]');
        if (searchOption) {
            event.preventDefault();
            event.stopPropagation();
            const idx = Number(searchOption.getAttribute('data-navbar-search-idx'));
            if (Number.isInteger(idx) && currentSearchItems[idx]) {
                executeSearchItem(currentSearchItems[idx]);
            }
            return;
        }

        const dropdownBtn = target.closest('[data-navbar-dropdown-toggle]');
        if (dropdownBtn) {
            const menuId = dropdownBtn.getAttribute('aria-controls');
            const menu = menuId ? document.getElementById(menuId) : null;
            if (!menu) {
                return;
            }
            const supportsHover = window.matchMedia('(hover: hover)').matches;
            if (!supportsHover && menu.classList.contains('hidden')) {
                event.preventDefault();
                event.stopPropagation();
                closeAllPopovers(menu);
                menu.classList.remove('hidden');
                dropdownBtn.setAttribute('aria-expanded', 'true');
            }
            return;
        }

        const mobileSubBtn = target.closest('[data-mobile-submenu-toggle]');
        if (mobileSubBtn) {
            event.stopPropagation();
            const subId = mobileSubBtn.getAttribute('aria-controls');
            const subMenu = subId ? document.getElementById(subId) : null;
            if (!subMenu) {
                return;
            }
            const willOpen = subMenu.classList.contains('hidden');
            subMenu.classList.toggle('hidden', !willOpen);
            mobileSubBtn.setAttribute('aria-expanded', String(willOpen));
            mobileSubBtn.querySelector('[data-mobile-chevron]')?.classList.toggle('rotate-180', willOpen);
            return;
        }

        const mobileBtn = target.closest('[data-navbar-mobile-toggle]');
        if (mobileBtn) {
            event.stopPropagation();
            const menu = document.getElementById('mobile-navbar-menu');
            if (!menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeAllPopovers(willOpen ? 'mobile' : null);
            menu.classList.toggle('hidden', !willOpen);
            mobileBtn.setAttribute('aria-expanded', String(willOpen));
            mobileBtn.querySelector('[data-icon-open]')?.classList.toggle('hidden', willOpen);
            mobileBtn.querySelector('[data-icon-close]')?.classList.toggle('hidden', !willOpen);
            return;
        }

        const userBtn = target.closest('[data-navbar-user-toggle]');
        if (userBtn) {
            event.stopPropagation();
            const menu = document.querySelector('[data-navbar-user-menu]');
            if (!menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeAllPopovers(willOpen ? 'user' : null);
            menu.classList.toggle('hidden', !willOpen);
            userBtn.setAttribute('aria-expanded', String(willOpen));
            return;
        }

        const notifBtn = target.closest('[data-navbar-notif-toggle]');
        if (notifBtn) {
            event.stopPropagation();
            const menu = document.querySelector('[data-navbar-notif-menu]');
            if (!menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeAllPopovers(willOpen ? 'notif' : null);
            menu.classList.toggle('hidden', !willOpen);
            return;
        }

        const filterBtn = target.closest('[data-navbar-filter-toggle]');
        if (filterBtn) {
            event.stopPropagation();
            const menu = document.querySelector('[data-navbar-filter-menu]');
            if (!menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeAllPopovers(willOpen ? 'filter' : null);
            menu.classList.toggle('hidden', !willOpen);
            syncFilterOptionStyles();
            return;
        }

        const filterOption = target.closest('[data-navbar-filter-option]');
        if (filterOption) {
            event.stopPropagation();
            const label = filterOption.getAttribute('data-navbar-filter-option') || 'All';
            activeSearchScope = label;
            syncFilterOptionStyles();
            const input = document.querySelector('[data-navbar-search]');
            if (input instanceof HTMLInputElement) {
                input.placeholder = label === 'All' ? 'Search...' : `Search ${label}...`;
                input.focus();
                if (input.value.trim() !== '') {
                    runGlobalSearch(input.value);
                    return;
                }
            }
            closeAllPopovers();
            return;
        }

        if (!target.closest('[data-navbar-popover]')) {
            closeAllPopovers();
        }
    });

    document.addEventListener('keydown', (event) => {
        const activeEl = document.activeElement;
        const isSearchFocused = activeEl instanceof HTMLInputElement && activeEl.hasAttribute('data-navbar-search');

        if (isSearchFocused && currentSearchItems.length > 0) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                highlightedIndex = (highlightedIndex + 1) % currentSearchItems.length;
                updateHighlightedOption();
                return;
            }
            if (event.key === 'ArrowUp') {
                event.preventDefault();
                highlightedIndex = (highlightedIndex - 1 + currentSearchItems.length) % currentSearchItems.length;
                updateHighlightedOption();
                return;
            }
            if (event.key === 'Enter') {
                event.preventDefault();
                const chosen = highlightedIndex >= 0 ? currentSearchItems[highlightedIndex] : currentSearchItems[0];
                if (chosen) {
                    executeSearchItem(chosen);
                }
                return;
            }
        }

        if (event.key === 'Escape') {
            closeAllPopovers();
        }

        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            const searchInput = document.querySelector('[data-navbar-search]');
            if (searchInput instanceof HTMLInputElement) {
                event.preventDefault();
                searchInput.focus();
            }
        }
    });

    const hoverTimers = new WeakMap();

    function bindDesktopHoverDropdowns() {
        if (!window.matchMedia('(hover: hover)').matches) {
            return;
        }

        document.querySelectorAll('[data-navbar-dropdown-wrapper]').forEach((wrapper) => {
            if (wrapper.dataset.hoverBound === 'true') {
                return;
            }
            wrapper.dataset.hoverBound = 'true';

            const btn = wrapper.querySelector('[data-navbar-dropdown-toggle]');
            const menu = wrapper.querySelector('[data-navbar-dropdown-menu]');
            if (!btn || !menu) {
                return;
            }

            wrapper.addEventListener('mouseenter', () => {
                const existingTimer = hoverTimers.get(wrapper);
                if (existingTimer) {
                    clearTimeout(existingTimer);
                    hoverTimers.delete(wrapper);
                }
                closeAllPopovers(menu);
                menu.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
            });

            wrapper.addEventListener('mouseleave', () => {
                const timer = setTimeout(() => {
                    menu.classList.add('hidden');
                    btn.setAttribute('aria-expanded', 'false');
                }, 130);
                hoverTimers.set(wrapper, timer);
            });
        });
    }

    document.addEventListener('alpine:init', () => {
        setTimeout(enforceDarkTheme, 0);
    });

    document.addEventListener('livewire:navigated', () => {
        closeAllPopovers();
        enforceDarkTheme();
        bindDesktopHoverDropdowns();
        if (window.location.hash === '#emergency-widget') {
            setTimeout(focusEmergencyWidget, 140);
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === 'flux.appearance') {
            enforceDarkTheme();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            enforceDarkTheme();
            bindDesktopHoverDropdowns();
            if (window.location.hash === '#emergency-widget') {
                setTimeout(focusEmergencyWidget, 220);
            }
        }, { once: true });
    } else {
        enforceDarkTheme();
        bindDesktopHoverDropdowns();
        if (window.location.hash === '#emergency-widget') {
            setTimeout(focusEmergencyWidget, 220);
        }
    }
})();
