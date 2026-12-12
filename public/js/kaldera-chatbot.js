(() => {
    if (window.__kalderaChatbotInitialized) {
        return;
    }
    window.__kalderaChatbotInitialized = true;

    const HISTORY_KEY = 'kaldera_chat_history_v2';
    const NEARBY_CACHE_KEY = 'mitigation_last_nearby_v1';
    const KIT_STORAGE_KEY = 'mitigation_kit_checklist_v1';

    let isOpen = false;
    let isReplying = false;

    const DEFAULT_WELCOME = {
        role: 'bot',
        text: 'Halo! Saya KALDERAI, asisten siaga bencana KALDERA. Saat online saya bisa langsung membaca data live API MAGMA PVMBG (status gunung api, erupsi terbaru, VONA, longsor, & gempa), dan saat offline otomatis memakai 114 panduan resmi BNPB, BMKG, PVMBG, & BASARNAS di perangkat Anda.',
        modeLabel: 'Live MAGMA • Offline AI Lokal',
        links: [
            { label: 'Info Gunung Api', href: '/gunung-api' },
            { label: 'Buka Edukasi', href: '/edukasi' },
        ],
    };

    function readHistory() {
        try {
            const raw = sessionStorage.getItem(HISTORY_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            if (Array.isArray(parsed) && parsed.length > 0) {
                return parsed;
            }
        } catch {
            // Ignore storage errors
        }

        return [DEFAULT_WELCOME];
    }

    function saveHistory(messages) {
        try {
            sessionStorage.setItem(HISTORY_KEY, JSON.stringify(messages.slice(-30)));
        } catch {
            // Ignore storage errors
        }
    }

    function getNearbySnapshot() {
        try {
            const raw = localStorage.getItem(NEARBY_CACHE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function getKitProgressCount() {
        try {
            const raw = localStorage.getItem(KIT_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : {};
            return Object.values(parsed).filter(Boolean).length;
        } catch {
            return 0;
        }
    }

    function formatShortSource(rawSource) {
        return String(rawSource || '')
            .replace(/\s*\(https?:\/\/[^)]+\)/gi, '')
            .replace(/\s{2,}/g, ' ')
            .trim();
    }

    function linksForTopic(topic, questionText) {
        const t = String(topic || '').toLowerCase();
        const q = String(questionText || '').toLowerCase();

        if (/(darurat|112|115|117|119|113|basarnas|bnpb|ambulans|tolong|panggil)/.test(q) || t.includes('darurat')) {
            return [
                { label: '112 Terpadu', href: 'tel:112', danger: true },
                { label: '115 SAR', href: 'tel:115', danger: true },
                { label: '117 BNPB', href: 'tel:117', danger: true },
            ];
        }

        if (t.includes('gunung') || t.includes('erupsi') || t.includes('abu') || t.includes('lahar')) {
            return [{ label: 'Info Gunung Api', href: '/gunung-api' }];
        }

        if (t.includes('gempa') || t.includes('tsunami')) {
            return [{ label: 'Gempa & Tsunami', href: '/gempa-bumi-tsunami' }];
        }

        if (t.includes('longsor') || t.includes('gerakan tanah')) {
            return [{ label: 'Gerakan Tanah', href: '/gerakan-tanah' }];
        }

        if (t.includes('kesiapsiagaan') || t.includes('evakuasi') || t.includes('tas siaga')) {
            return [{ label: 'Panduan Edukasi', href: '/edukasi' }];
        }

        return [];
    }

    function tryLiveContextualAnswer(userText) {
        const q = userText.toLowerCase().trim();
        const windPayload = window.__latestWindPayload;
        const nearby = getNearbySnapshot();

        if (/^(halo|hai|hi|hello|pagi|siang|sore|malam|assalam\w*|permisi|p)\s*[!?.]*$/.test(q)) {
            const offlineNote = navigator.onLine
                ? 'Saat ini terhubung online dengan 114 panduan resmi.'
                : 'Saat ini berjalan dalam Mode Offline menggunakan 114 panduan resmi tersimpan di perangkat Anda.';
            return {
                role: 'bot',
                text: `Halo! Semoga Anda selalu dalam keadaan aman. ${offlineNote} Ada informasi kebencanaan atau langkah keselamatan yang ingin dicek?`,
                modeLabel: navigator.onLine ? 'Online • 114 Panduan' : 'Mode Offline • AI Lokal',
                offline: !navigator.onLine,
                links: [
                    { label: 'Panduan Lengkap', href: '/edukasi' },
                ],
            };
        }

        // Real-time GPS + MAGMA proximity & wind direction query
        if (/(gunung terdekat|jarak gunung|arah angin abu|angin abu|sebaran abu|lokasi saya|posisi saya|status angin|kecepatan angin)/.test(q)) {
            const selected = nearby?.selected_volcano;
            const windSpeed = windPayload?.wind?.speed_kmh;
            const windDir = windPayload?.wind?.direction_label;
            const locationName = windPayload?.location?.name || 'lokasi Anda';

            if (selected) {
                const statusInfo = selected.official_status
                    ? `Status MAGMA: ${selected.official_status}.`
                    : 'Pantau status level resmi di portal MAGMA Indonesia (magma.esdm.go.id).';
                const windPart = windSpeed !== undefined
                    ? `Angin di ${locationName} saat ini ${Number(windSpeed).toFixed(1)} km/h (${windDir || '-'}).`
                    : '';
                const ashPart = selected.ash_wind?.description || '';

                return {
                    role: 'bot',
                    text: `${selected.name} (${selected.region}) berjarak ${Number(selected.distance_km).toFixed(1)} km dari lokasi Anda. ${windPart} ${ashPart} ${statusInfo}`.trim(),
                    sources: [{ id: 'MAGMA', source: 'MAGMA Indonesia (PVMBG) & Sensor Angin Lokasi' }],
                    modeLabel: navigator.onLine ? 'Data Live Lokasi & MAGMA' : 'Cache Lokasi Terakhir (Offline)',
                    offline: !navigator.onLine,
                    related: [
                        { question: 'Apa arti tingkat status gunung api?' },
                        { question: 'Bagaimana melindungi air bersih saat hujan abu vulkanik?' },
                    ],
                    links: [
                        { label: 'Info Gunung Api', href: '/gunung-api' },
                    ],
                };
            }

            if (windSpeed !== undefined) {
                return {
                    role: 'bot',
                    text: `Di ${locationName}, kecepatan angin ${Number(windSpeed).toFixed(1)} km/h ke arah ${windDir || '-'}. Gulir ke bagian Status Cuaca & Mitigasi Bencana di halaman Peta untuk melihat jarak gunung api terdekat.`,
                    modeLabel: navigator.onLine ? 'Data Live Lokasi' : 'Cache Lokasi (Offline)',
                    offline: !navigator.onLine,
                    links: [
                        { label: 'Info Gunung Api', href: '/gunung-api' },
                    ],
                };
            }

            return {
                role: 'bot',
                text: 'Aktifkan GPS atau pilih kota di kartu Wind Status untuk menghitung jarak ke gunung api terdekat & arah angin sebaran abu secara langsung.',
                modeLabel: navigator.onLine ? 'Asisten Lokasi' : 'Mode Offline',
                offline: !navigator.onLine,
                links: [
                    { label: 'Buka Gunung Api', href: '/gunung-api' },
                ],
            };
        }

        // Direct 1-tap emergency phone numbers
        if (/^(nomor darurat|kontak darurat|darurat|telepon darurat|hubungi darurat|112|115|117|119|113)$/.test(q)) {
            return {
                role: 'bot',
                text: 'Nomor darurat nasional Indonesia yang bisa langsung dihubungi dari ponsel: 112 (Darurat Terpadu), 115 (BASARNAS), 117 (BNPB), 119 (Ambulans), dan 113 (Pemadam Kebakaran).',
                sources: [{ id: 'DARURAT', source: 'Layanan Darurat Nasional RI (BNPB / BASARNAS / Kemenkes)' }],
                modeLabel: navigator.onLine ? 'Kontak Darurat Resmi' : 'Tersedia Offline',
                offline: !navigator.onLine,
                links: [
                    { label: '112 Terpadu', href: 'tel:112', danger: true },
                    { label: '115 SAR', href: 'tel:115', danger: true },
                    { label: '117 BNPB', href: 'tel:117', danger: true },
                    { label: '119 Ambulans', href: 'tel:119', danger: true },
                ],
            };
        }

        // Live offline Tas Siaga checklist status
        if (/^(tas siaga|checklist tas siaga|cek tas siaga)$/.test(q)) {
            const readyCount = getKitProgressCount();
            return {
                role: 'bot',
                text: `Checklist Tas Siaga Anda saat ini: ${readyCount}/6 item siap. Prioritaskan air minum & makanan siap saji (3 hari), masker N95 & kacamata abu, kotak P3K & obat pribadi, senter & peluit, powerbank penuh, serta dokumen penting dalam plastik kedap air.`,
                sources: [{ id: 'KIT', source: 'BNPB — Panduan Kesiapsiagaan Bencana untuk Keluarga' }],
                modeLabel: navigator.onLine ? 'Checklist Perangkat + BNPB' : 'AI Offline • Checklist Tersimpan',
                offline: !navigator.onLine,
                related: [
                    { question: 'Apa yang harus diprioritaskan saat evakuasi bencana?' },
                    { question: 'Bagaimana keluarga membuat rencana kesiapsiagaan bencana?' },
                ],
                links: [
                    { label: 'Panduan Tas Siaga', href: '/edukasi?bagian=Tas+Siaga+Bencana' },
                ],
            };
        }

        return null;
    }

    function tryCachedVolcanoFallback(userText) {
        const q = String(userText || '').toLowerCase();
        const nearby = window.__latestMitigationPayload || getNearbySnapshot();
        const list = Array.isArray(nearby?.all_volcanoes) ? nearby.all_volcanoes : [];
        if (list.length === 0) {
            return null;
        }

        let best = null;
        let bestLen = 0;
        for (const v of list) {
            const rawName = String(v?.name || '').trim();
            if (!rawName) {
                continue;
            }
            const shortName = rawName.toLowerCase().replace(/^(gunung|g\.)\s+/i, '').trim();
            if (shortName.length < 3) {
                continue;
            }
            const escaped = shortName.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const re = new RegExp(`(^|[^a-z0-9])${escaped}([^a-z0-9]|$)`, 'i');
            if (re.test(q) && shortName.length > bestLen) {
                if (['ibu', 'iya', 'api'].includes(shortName) && !/\b(gunung|kawah|status|erupsi|radius)\b/i.test(q)) {
                    continue;
                }
                best = v;
                bestLen = shortName.length;
            }
        }

        if (!best) {
            return null;
        }

        const elevText = best.elevation_m ? ` • ${Number(best.elevation_m).toLocaleString('id-ID')} mdpl` : '';
        const statusText = best.official_status || 'Pantauan MAGMA PVMBG';
        const hz = best.hazard_zones;
        const radiusLine = hz
            ? `\nRadius Resmi: Bahaya ${hz.danger_km} km • Waspada ${hz.caution_km} km • Aman > ${hz.safe_beyond_km} km.`
            : '';
        const distLine = typeof best.distance_km === 'number'
            ? `\nJarak dari lokasi Anda: ${best.distance_km.toFixed(1)} km.`
            : '';

        return {
            role: 'bot',
            text: `${best.name} (${best.region || 'Indonesia'}${elevText})\nStatus Resmi MAGMA: ${statusText}.${radiusLine}${distLine}`,
            sources: [{ id: 'MAGMA-CACHE', source: 'MAGMA Indonesia — PVMBG (Data Tersimpan di Perangkat)' }],
            modeLabel: navigator.onLine ? 'Data MAGMA Tersimpan' : 'Mode Offline • Data MAGMA Tersimpan',
            offline: !navigator.onLine,
            links: [{ label: 'Info Gunung Api', href: '/gunung-api' }],
        };
    }

    async function buildBotResponse(userText) {
        const core = window.KalderaChatCore;

        // 1. Check blocked prediction guardrail first before anything else
        if (core) {
            const kb = await core.loadKnowledgeBase();
            if (core.isBlocked(userText, kb)) {
                const blockedReply = core.answerLocal(userText, kb);
                return {
                    role: 'bot',
                    text: blockedReply.answer,
                    sources: blockedReply.sources,
                    modeLabel: 'Guardrail Anti-Prediksi • Konten Resmi',
                    offline: !navigator.onLine,
                    links: [{ label: 'Info Gunung Api', href: '/gunung-api' }],
                };
            }
        }

        // 2. Check live contextual intents (GPS proximity, emergency numbers, checklist progress)
        const liveAnswer = tryLiveContextualAnswer(userText);
        if (liveAnswer) {
            return liveAnswer;
        }

        // 3. Query hybrid KALDERAI (Live MAGMA PVMBG API -> automatic Offline Service Worker AI fallback)
        if (core) {
            const res = await core.ask(userText);
            const isMagmaLive = res.mode === 'magma_live';
            const isModel = res.mode === 'model';
            const isOffline = Boolean(res.offline) || !navigator.onLine;

            // If live API wasn't reached, still try answering specific volcano names from cached MAGMA snapshot
            if (!isMagmaLive) {
                const cachedVolcanoReply = tryCachedVolcanoFallback(userText);
                if (cachedVolcanoReply) {
                    return cachedVolcanoReply;
                }
            }
            const modeLabel = isMagmaLive
                ? 'Live • Data Resmi MAGMA PVMBG'
                : isModel
                    ? 'AI Model • Konten Resmi'
                    : isOffline
                        ? 'AI Offline • Panduan Tersimpan'
                        : 'AI Siaga • Panduan Resmi';

            return {
                role: 'bot',
                text: res.answer || core.FALLBACK_TEXT,
                sources: Array.isArray(res.sources) ? res.sources : [],
                related: Array.isArray(res.related) ? res.related : [],
                modeLabel,
                offline: isOffline,
                links: linksForTopic(res.topic, userText),
            };
        }

        return {
            role: 'bot',
            text: 'Maaf, modul panduan belum selesai dimuat. Silakan coba lagi beberapa detik lagi atau buka halaman Edukasi.',
            modeLabel: 'Panduan Siaga',
            links: [{ label: 'Buka Edukasi', href: '/edukasi' }],
        };
    }

    function createBotAvatar() {
        const avatar = document.createElement('div');
        avatar.className = 'kaldera-avatar flex size-8 shrink-0 items-center justify-center rounded-full border border-amber-500/50 shadow-xs';
        avatar.setAttribute('aria-hidden', 'true');

        const mark = document.createElement('img');
        mark.src = '/images/branding/kalderai-mark.png';
        mark.alt = '';
        mark.className = 'h-4.5 w-auto object-contain';
        avatar.appendChild(mark);

        return avatar;
    }

    function createUserAvatar() {
        const avatar = document.createElement('div');
        avatar.className = 'flex size-8 shrink-0 items-center justify-center rounded-full border border-emerald-400/40 bg-sky-950/90 text-emerald-300 shadow-xs';
        avatar.setAttribute('aria-hidden', 'true');

        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('class', 'size-4');

        const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '12');
        circle.setAttribute('r', '9');

        const path1 = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path1.setAttribute('d', 'M3.6 9h16.8M3.6 15h16.8');

        const path2 = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path2.setAttribute('d', 'M12 3a14 14 0 0 1 0 18 14 14 0 0 1 0-18Z');

        svg.append(circle, path1, path2);
        avatar.appendChild(svg);

        return avatar;
    }

    function createMessageNode(msg) {
        const isUser = msg.role === 'user';
        const row = document.createElement('div');
        row.className = `flex items-start gap-2.5 ${isUser ? 'justify-end' : 'justify-start'}`;

        const bubble = document.createElement('div');
        bubble.className = isUser
            ? 'max-w-[78%] rounded-2xl rounded-tr-sm border border-emerald-400/25 bg-emerald-500/18 px-3.5 py-2.5 text-xs sm:text-[13px] leading-relaxed text-white backdrop-blur-md shadow-xs break-words'
            : 'max-w-[82%] rounded-2xl rounded-tl-sm border border-white/12 bg-zinc-900/75 px-3.5 py-2.5 text-xs sm:text-[13px] leading-relaxed text-zinc-100 backdrop-blur-md shadow-xs break-words';

        const textEl = document.createElement('p');
        textEl.className = 'whitespace-pre-line';
        textEl.textContent = msg.text;
        bubble.appendChild(textEl);

        // Source citation + mode metadata (official BNPB / BMKG / PVMBG / BASARNAS attribution)
        if (!isUser && ((Array.isArray(msg.sources) && msg.sources.length > 0) || msg.modeLabel)) {
            const metaBox = document.createElement('div');
            metaBox.className = 'mt-2 flex flex-col gap-1 border-t border-white/10 pt-2 text-[10px] leading-snug text-zinc-400';

            if (Array.isArray(msg.sources) && msg.sources.length > 0) {
                const srcEl = document.createElement('div');
                const formatted = msg.sources
                    .filter((s) => s && (s.id || s.source))
                    .map((s) => `[${s.id}] ${formatShortSource(s.source)}`)
                    .join(' • ');
                if (formatted) {
                    srcEl.textContent = `Sumber ${formatted}`;
                    metaBox.appendChild(srcEl);
                }
            }

            if (msg.modeLabel) {
                const modeRow = document.createElement('div');
                modeRow.className = 'inline-flex items-center gap-1.5 font-medium';

                const dot = document.createElement('span');
                dot.className = msg.offline
                    ? 'size-1.5 shrink-0 rounded-full bg-amber-400'
                    : 'size-1.5 shrink-0 rounded-full bg-emerald-400';

                const label = document.createElement('span');
                label.className = msg.offline ? 'text-amber-300/95' : 'text-emerald-300/90';
                label.textContent = msg.modeLabel;

                modeRow.append(dot, label);
                metaBox.appendChild(modeRow);
            }

            bubble.appendChild(metaBox);
        }

        // Action navigation / emergency dial links
        if (!isUser && Array.isArray(msg.links) && msg.links.length > 0) {
            const actions = document.createElement('div');
            actions.className = 'mt-2 flex flex-wrap gap-1.5';

            msg.links.forEach((item) => {
                const link = document.createElement('a');
                link.href = item.href;
                if (!item.href.startsWith('tel:')) {
                    link.setAttribute('wire:navigate', '');
                }
                link.className = item.danger
                    ? 'inline-flex items-center rounded-full border border-red-500/35 bg-red-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-red-300 hover:bg-red-500/30 transition'
                    : 'inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] font-medium text-emerald-300 hover:bg-white/18 transition';
                link.textContent = item.label;
                actions.appendChild(link);
            });

            bubble.appendChild(actions);
        }

        // Related follow-up question chips (1-tap offline & online)
        if (!isUser && Array.isArray(msg.related) && msg.related.length > 0) {
            const relWrap = document.createElement('div');
            relWrap.className = 'mt-2 flex flex-col gap-1 border-t border-white/10 pt-2';

            const relTitle = document.createElement('div');
            relTitle.className = 'text-[10px] font-medium text-zinc-400';
            relTitle.textContent = 'Pertanyaan terkait:';
            relWrap.appendChild(relTitle);

            msg.related.forEach((rel) => {
                if (!rel || !rel.question) {
                    return;
                }
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-chatbot-quick', rel.question);
                btn.className = 'w-full rounded-xl border border-white/10 bg-white/6 px-2.5 py-1.5 text-left text-[11px] leading-snug text-zinc-200 hover:border-emerald-400/35 hover:bg-white/12 hover:text-white transition cursor-pointer';
                btn.textContent = rel.question;
                relWrap.appendChild(btn);
            });

            bubble.appendChild(relWrap);
        }

        if (isUser) {
            row.append(bubble, createUserAvatar());
        } else {
            row.append(createBotAvatar(), bubble);
        }

        return row;
    }

    function createTypingNode() {
        const row = document.createElement('div');
        row.setAttribute('data-chatbot-typing', 'true');
        row.className = 'flex items-start gap-2.5 justify-start';

        const bubble = document.createElement('div');
        bubble.className = 'inline-flex items-center gap-1.5 rounded-2xl rounded-tl-sm border border-white/12 bg-zinc-900/75 px-3.5 py-3 backdrop-blur-md';

        [0, 150, 300].forEach((delay) => {
            const dot = document.createElement('span');
            dot.className = 'size-1.5 rounded-full bg-emerald-400 animate-bounce';
            dot.style.animationDelay = `${delay}ms`;
            bubble.appendChild(dot);
        });

        row.append(createBotAvatar(), bubble);
        return row;
    }

    function syncConnectionBadge() {
        const online = navigator.onLine;
        document.querySelectorAll('[data-chatbot-status-dot]').forEach((dot) => {
            dot.className = online
                ? 'size-1.5 rounded-full bg-emerald-400 animate-pulse'
                : 'size-1.5 rounded-full bg-amber-400 animate-pulse';
        });
        document.querySelectorAll('[data-chatbot-status-text]').forEach((label) => {
            label.textContent = online
                ? 'Asisten Siaga • 114 Panduan Resmi'
                : 'Mode Offline • AI Lokal Aktif';
        });
        document.querySelectorAll('.kaldera-launcher-dot').forEach((dot) => {
            dot.className = online
                ? 'kaldera-launcher-dot absolute -bottom-0.5 -right-0.5 size-2.5 rounded-full border-2 border-[#fffaf4] bg-emerald-500'
                : 'kaldera-launcher-dot absolute -bottom-0.5 -right-0.5 size-2.5 rounded-full border-2 border-[#fffaf4] bg-amber-500';
        });
    }

    function renderAllMessages() {
        const container = document.querySelector('[data-chatbot-messages]');
        if (!container) {
            return;
        }

        const history = readHistory();
        const fragment = document.createDocumentFragment();
        history.forEach((msg) => fragment.appendChild(createMessageNode(msg)));
        container.replaceChildren(fragment);
        container.scrollTop = container.scrollHeight;
    }

    function setChatbotOpen(open) {
        isOpen = open;
        const panel = document.querySelector('[data-chatbot-panel]');
        const toggle = document.querySelector('[data-chatbot-toggle]');
        const input = document.querySelector('[data-chatbot-input]');

        if (panel instanceof HTMLElement) {
            if (!isOpen && panel.contains(document.activeElement) && toggle instanceof HTMLElement) {
                toggle.focus({ preventScroll: true });
            }
            panel.dataset.open = String(isOpen);
            panel.setAttribute('aria-hidden', String(!isOpen));
            panel.inert = !isOpen;
        }
        if (toggle instanceof HTMLElement) {
            toggle.dataset.open = String(isOpen);
            toggle.setAttribute('aria-expanded', String(isOpen));
            toggle.setAttribute('aria-label', isOpen ? 'Tutup KALDERAI Chatbot' : 'Buka KALDERAI Chatbot');
        }

        if (isOpen) {
            syncConnectionBadge();
            renderAllMessages();
            initPromptScrollers();
            window.KalderaChatCore?.loadKnowledgeBase();
            if (input instanceof HTMLInputElement) {
                setTimeout(() => input.focus({ preventScroll: true }), 120);
            }
        }
    }

    async function submitPrompt(rawText) {
        const clean = rawText.trim();
        if (!clean || isReplying) {
            return;
        }

        const container = document.querySelector('[data-chatbot-messages]');
        const input = document.querySelector('[data-chatbot-input]');
        if (!container) {
            return;
        }

        const history = readHistory();
        const userMessage = { role: 'user', text: clean };
        history.push(userMessage);
        saveHistory(history);

        if (input instanceof HTMLInputElement) {
            input.value = '';
        }

        const userNode = createMessageNode(userMessage);
        userNode.classList.add('kaldera-msg-in');
        container.appendChild(userNode);

        const typingNode = createTypingNode();
        typingNode.classList.add('kaldera-msg-in');
        container.appendChild(typingNode);
        container.scrollTop = container.scrollHeight;

        isReplying = true;
        const startedAt = Date.now();

        try {
            const reply = await buildBotResponse(clean);
            const elapsed = Date.now() - startedAt;
            if (elapsed < 220) {
                await new Promise((resolve) => setTimeout(resolve, 220 - elapsed));
            }

            typingNode.remove();
            const updated = readHistory();
            updated.push(reply);
            saveHistory(updated);

            const replyNode = createMessageNode(reply);
            replyNode.classList.add('kaldera-msg-in');
            container.appendChild(replyNode);
            container.scrollTop = container.scrollHeight;
        } catch {
            typingNode.remove();
        } finally {
            isReplying = false;
        }
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        if (target.closest('[data-chatbot-toggle]')) {
            event.stopPropagation();
            setChatbotOpen(!isOpen);
            return;
        }

        if (target.closest('[data-chatbot-close]')) {
            setChatbotOpen(false);
            return;
        }

        if (target.closest('[data-chatbot-reset]')) {
            saveHistory([DEFAULT_WELCOME]);
            renderAllMessages();
            return;
        }

        const quickBtn = target.closest('[data-chatbot-quick]');
        if (quickBtn) {
            const prompt = quickBtn.getAttribute('data-chatbot-quick') || '';
            if (!isOpen) {
                setChatbotOpen(true);
            }
            submitPrompt(prompt);
            return;
        }

        if (isOpen && !target.closest('[data-chatbot-root]')) {
            setChatbotOpen(false);
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-chatbot-form]')) {
            return;
        }
        event.preventDefault();
        const input = form.querySelector('[data-chatbot-input]');
        if (input instanceof HTMLInputElement) {
            submitPrompt(input.value);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) {
            setChatbotOpen(false);
        }
    });

    /* ---------- Horizontal prompt chips: mouse wheel + drag-to-scroll ---------- */

    function syncPromptFades(scroller) {
        const maxScroll = scroller.scrollWidth - scroller.clientWidth;
        scroller.dataset.fadeLeft = String(scroller.scrollLeft > 2);
        scroller.dataset.fadeRight = String(maxScroll - scroller.scrollLeft > 2);
    }

    document.addEventListener('wheel', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const scroller = target.closest('[data-chatbot-prompts]');
        if (!(scroller instanceof HTMLElement)) {
            return;
        }

        const maxScroll = scroller.scrollWidth - scroller.clientWidth;
        if (maxScroll <= 0) {
            return;
        }

        const rawDelta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY;
        const multiplier = event.deltaMode === 1 ? 32 : event.deltaMode === 2 ? scroller.clientWidth : 1;
        const delta = rawDelta * multiplier;
        if (delta === 0) {
            return;
        }

        event.preventDefault();
        scroller.scrollLeft = Math.max(0, Math.min(maxScroll, scroller.scrollLeft + delta));
        syncPromptFades(scroller);
    }, { passive: false });

    document.addEventListener('scroll', (event) => {
        const target = event.target;
        if (target instanceof HTMLElement && target.matches('[data-chatbot-prompts]')) {
            syncPromptFades(target);
        }
    }, true);

    let dragState = null;
    let suppressNextClick = false;

    document.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0) {
            return;
        }
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const scroller = target.closest('[data-chatbot-prompts]');
        if (!(scroller instanceof HTMLElement) || scroller.scrollWidth <= scroller.clientWidth) {
            return;
        }
        dragState = {
            scroller,
            startX: event.clientX,
            startScroll: scroller.scrollLeft,
            moved: false,
        };
    });

    document.addEventListener('pointermove', (event) => {
        if (!dragState) {
            return;
        }
        const dx = event.clientX - dragState.startX;
        if (!dragState.moved && Math.abs(dx) > 5) {
            dragState.moved = true;
            dragState.scroller.dataset.dragging = 'true';
        }
        if (dragState.moved) {
            dragState.scroller.scrollLeft = dragState.startScroll - dx;
            syncPromptFades(dragState.scroller);
        }
    });

    function endPromptDrag() {
        if (!dragState) {
            return;
        }
        if (dragState.moved) {
            suppressNextClick = true;
            setTimeout(() => {
                suppressNextClick = false;
            }, 0);
        }
        delete dragState.scroller.dataset.dragging;
        dragState = null;
    }

    document.addEventListener('pointerup', endPromptDrag);
    document.addEventListener('pointercancel', endPromptDrag);

    document.addEventListener('click', (event) => {
        if (suppressNextClick) {
            event.preventDefault();
            event.stopPropagation();
            suppressNextClick = false;
        }
    }, true);

    function initPromptScrollers() {
        document.querySelectorAll('[data-chatbot-prompts]').forEach((scroller) => {
            if (scroller instanceof HTMLElement) {
                syncPromptFades(scroller);
            }
        });
    }

    window.addEventListener('resize', initPromptScrollers);
    window.addEventListener('online', syncConnectionBadge);
    window.addEventListener('offline', syncConnectionBadge);

    function syncChatbotMount() {
        syncConnectionBadge();
        setChatbotOpen(isOpen);
        renderAllMessages();
    }

    document.addEventListener('livewire:navigated', syncChatbotMount);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            syncConnectionBadge();
            renderAllMessages();
        }, { once: true });
    } else {
        syncConnectionBadge();
        renderAllMessages();
    }
})();
