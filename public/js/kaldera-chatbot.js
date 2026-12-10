(() => {
    if (window.__kalderaChatbotInitialized) {
        return;
    }
    window.__kalderaChatbotInitialized = true;

    const HISTORY_KEY = 'kaldera_chat_history_v1';
    const NEARBY_CACHE_KEY = 'mitigation_last_nearby_v1';
    const KIT_STORAGE_KEY = 'mitigation_kit_checklist_v1';

    let isOpen = false;
    let isReplying = false;

    const DEFAULT_WELCOME = {
        role: 'bot',
        text: 'Halo! Saya HaloKALDERA., asisten siaga bencana Anda. Saya bisa bantu cek jarak gunung api terdekat, arah angin abu saat ini, nomor darurat, checklist tas siaga, dan langkah evakuasi cepat.',
        links: [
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

    function buildBotResponse(userText) {
        const q = userText.toLowerCase();
        const windPayload = window.__latestWindPayload;
        const nearby = getNearbySnapshot();

        if (/^(halo|hai|hi|hello|pagi|siang|sore|malam|assalam|p)\b/.test(q)) {
            return {
                role: 'bot',
                text: 'Halo! Semoga Anda selalu dalam keadaan aman. Ada informasi kebencanaan atau langkah kesiapsiagaan yang ingin dicek sekarang?',
                links: [
                    { label: 'Panduan Lengkap', href: '/edukasi' },
                ],
            };
        }

        if (/(darurat|tolong|panggil|telepon|basarnas|bnpb|ambulans|damkar|112|115|117|119|113)/.test(q)) {
            return {
                role: 'bot',
                text: 'Berikut nomor darurat nasional Indonesia yang bisa langsung dihubungi (ketuk tombol di bawah dari ponsel): 112 (Darurat Terpadu), 115 (BASARNAS), 117 (BNPB), 119 (Ambulans), dan 113 (Pemadam).',
                links: [
                    { label: '112 Terpadu', href: 'tel:112', danger: true },
                    { label: '115 SAR', href: 'tel:115', danger: true },
                    { label: '117 BNPB', href: 'tel:117', danger: true },
                ],
            };
        }

        if (/(gunung|terdekat|jarak|kawah|abu|angin|erupsi|letusan|kaldera|merapi)/.test(q)) {
            const selected = nearby?.selected_volcano;
            const windSpeed = windPayload?.wind?.speed_kmh;
            const windDir = windPayload?.wind?.direction_label;
            const locationName = windPayload?.location?.name || 'lokasi Anda';

            if (selected) {
                const statusInfo = selected.official_status
                    ? `Status resmi MAGMA: ${selected.official_status}.`
                    : 'Status resmi level aktivitas masih menunggu koneksi kredensial MAGMA API (cek portal resmi magma.esdm.go.id).';
                const windPart = windSpeed !== undefined
                    ? `Angin di ${locationName} saat ini ${Number(windSpeed).toFixed(1)} km/h (${windDir || '-'}).`
                    : '';
                const ashPart = selected.ash_wind?.description || '';

                return {
                    role: 'bot',
                    text: `${selected.name} (${selected.region}) berjarak ${Number(selected.distance_km).toFixed(1)} km dari Anda. ${windPart} ${ashPart} ${statusInfo}`.trim(),
                    links: [
                        { label: 'Info Gunung Api', href: '/gunung-api' },
                    ],
                };
            }

            if (windSpeed !== undefined) {
                return {
                    role: 'bot',
                    text: `Saat ini di ${locationName}, kecepatan angin ${Number(windSpeed).toFixed(1)} km/h ke arah ${windDir || '-'}. Gulir ke bagian Status Cuaca & Mitigasi Bencana di halaman Peta untuk melihat jarak gunung api terdekat.`,
                    links: [
                        { label: 'Info Gunung Api', href: '/gunung-api' },
                    ],
                };
            }

            return {
                role: 'bot',
                text: 'Aktifkan GPS atau pilih kota di kartu Wind Status untuk menghitung jarak lokasi Anda ke gunung api terdekat & arah angin sebaran abu secara real-time.',
                links: [
                    { label: 'Buka Gunung Api', href: '/gunung-api' },
                ],
            };
        }

        if (/(gempa|tsunami|guncangan|pantai|lindung)/.test(q)) {
            return {
                role: 'bot',
                text: 'Saat gempa: (1) Merunduk, lindungi kepala di bawah meja kokoh & jauhi kaca. (2) Jangan pakai lift. (3) Jika berada di pesisir dan gempa kuat (>20 detik), segera mengungsi ke tempat tinggi minimal 20 m tanpa menunggu sirine.',
                links: [
                    { label: 'Gempa & Tsunami', href: '/gempa-bumi-tsunami' },
                ],
            };
        }

        if (/(longsor|gerakan tanah|lereng|retak|banjir bandang)/.test(q)) {
            return {
                role: 'bot',
                text: 'Waspada gerakan tanah jika hujan deras turun >2 jam di sekitar lereng, muncul retakan tanah baru, air keruh tiba-tiba dari lereng, atau pohon/tiang miring. Segera menjauh dari alur lembah dan lereng curam.',
                links: [
                    { label: 'Gerakan Tanah', href: '/gerakan-tanah' },
                ],
            };
        }

        if (/(tas siaga|siaga|perlengkapan|bawa|persiapan|checklist|logistik)/.test(q)) {
            const readyCount = getKitProgressCount();
            return {
                role: 'bot',
                text: `Checklist Tas Siaga Anda saat ini: ${readyCount}/6 item siap. Prioritaskan air & makanan 3 hari, masker N95, kotak P3K, senter & peluit, powerbank penuh, serta dokumen penting kedap air.`,
                links: [
                    { label: 'Panduan Tas Siaga', href: '/edukasi?bagian=Tas+Siaga+Bencana' },
                ],
            };
        }

        return {
            role: 'bot',
            text: 'Saya bisa membantu info gunung terdekat, arah angin abu, langkah cepat gempa/tsunami/longsor, nomor darurat, dan checklist Tas Siaga. Ketuk salah satu tombol topik di bawah agar lebih cepat. Catatan: peringatan resmi tetap mengacu pada MAGMA Indonesia (PVMBG), BMKG, dan BNPB.',
            links: [
                { label: 'Buka Edukasi', href: '/edukasi' },
            ],
        };
    }

    function createBotAvatar() {
        const avatar = document.createElement('div');
        avatar.className = 'kaldera-avatar flex size-8 shrink-0 items-center justify-center rounded-full border border-amber-500/40 text-sm shadow-xs';
        avatar.setAttribute('aria-hidden', 'true');

        const letter = document.createElement('span');
        letter.className = 'kaldera-logo-k font-extrabold';
        letter.textContent = 'K';
        avatar.appendChild(letter);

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
            ? 'max-w-[78%] rounded-2xl rounded-tr-sm border border-emerald-400/25 bg-emerald-500/18 px-3.5 py-2.5 text-xs sm:text-[13px] leading-relaxed text-white backdrop-blur-md shadow-xs'
            : 'max-w-[80%] rounded-2xl rounded-tl-sm border border-white/12 bg-zinc-900/75 px-3.5 py-2.5 text-xs sm:text-[13px] leading-relaxed text-zinc-100 backdrop-blur-md shadow-xs';

        const textEl = document.createElement('p');
        textEl.className = 'whitespace-pre-line';
        textEl.textContent = msg.text;
        bubble.appendChild(textEl);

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
            toggle.setAttribute('aria-label', isOpen ? 'Tutup HaloKALDERA Chatbot' : 'Buka HaloKALDERA Chatbot');
        }

        if (isOpen) {
            renderAllMessages();
            initPromptScrollers();
            if (input instanceof HTMLInputElement) {
                setTimeout(() => input.focus({ preventScroll: true }), 120);
            }
        }
    }

    function submitPrompt(rawText) {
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
        setTimeout(() => {
            typingNode.remove();
            const reply = buildBotResponse(clean);
            const updated = readHistory();
            updated.push(reply);
            saveHistory(updated);
            const replyNode = createMessageNode(reply);
            replyNode.classList.add('kaldera-msg-in');
            container.appendChild(replyNode);
            container.scrollTop = container.scrollHeight;
            isReplying = false;
        }, 320);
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

        // Use the dominant axis so both normal mouse wheels and trackpads work.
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

    // Prevent a chip from being "clicked" right after the user dragged the row.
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

    function syncChatbotMount() {
        setChatbotOpen(isOpen);
        renderAllMessages();
    }

    document.addEventListener('livewire:navigated', syncChatbotMount);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderAllMessages, { once: true });
    } else {
        renderAllMessages();
    }
})();
