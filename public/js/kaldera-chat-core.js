(() => {
    const FALLBACK_TEXT =
        'Maaf, belum ada panduan untuk pertanyaan itu. Silakan lihat kanal resmi BMKG, PVMBG, atau BPBD setempat.';
    const KB_STORAGE_KEY = 'kaldera_offline_kb_v1_3';

    let memoryKb = null;
    let loadPromise = null;

    function stopwordsOf(kb) {
        return new Set(kb?.meta?.stopwords || []);
    }

    function tokenize(text, stop = new Set()) {
        const found = String(text || '').toLowerCase().match(/[\p{L}\p{N}]{3,}/gu) || [];
        return [...new Set(found.filter((w) => !stop.has(w)))];
    }

    function isBlocked(q, kb) {
        const s = String(q || '').toLowerCase();
        return (kb?.meta?.blocked_phrases || []).some((p) => p && s.includes(String(p).toLowerCase()));
    }

    /**
     * Retrieve top-k matching knowledge items.
     * Uses the exact scoring rule from Siaga Offline v1.3:
     * question token match = 2, keyword token match = 1.
     */
    function retrieve(q, items, stop, k = 3) {
        const words = tokenize(q, stop);
        if (!words.length || !Array.isArray(items)) {
            return [];
        }

        return items
            .map((item) => {
                const inQ = tokenize(item.question, stop).filter((w) => words.includes(w)).length;
                const inK = tokenize(item.keywords, stop).filter((w) => words.includes(w)).length;
                return { item, score: 2 * inQ + inK };
            })
            .filter((entry) => entry.score > 0)
            .sort((a, b) => b.score - a.score)
            .slice(0, k)
            .map((entry) => entry.item);
    }

    function answerLocal(q, kb) {
        const items = Array.isArray(kb?.items) ? kb.items : [];
        const kbVersion = kb?.meta?.version || '1.3';

        if (isBlocked(q, kb)) {
            const x1 = items.find((i) => i.id === 'X1');
            return {
                answer: x1 ? x1.answer : FALLBACK_TEXT,
                topic: x1?.topic || null,
                sources: x1 ? [{ id: 'X1', source: x1.source }] : [],
                related: [],
                mode: 'tersimpan',
                kb_version: kbVersion,
            };
        }

        const hits = retrieve(q, items, stopwordsOf(kb), 3);
        if (hits.length === 0) {
            return {
                answer: FALLBACK_TEXT,
                topic: null,
                sources: [],
                related: [],
                mode: 'tersimpan',
                kb_version: kbVersion,
            };
        }

        const [top, ...rest] = hits;
        return {
            answer: top.answer,
            topic: top.topic || null,
            sources: [{ id: top.id, source: top.source }],
            related: rest.slice(0, 2).map((item) => ({
                id: item.id,
                question: item.question,
            })),
            mode: 'tersimpan',
            kb_version: kbVersion,
        };
    }

    function readCachedKbFromStorage() {
        try {
            const raw = localStorage.getItem(KB_STORAGE_KEY);
            if (!raw) {
                return null;
            }
            const parsed = JSON.parse(raw);
            if (parsed && Array.isArray(parsed.items) && parsed.items.length > 0) {
                return parsed;
            }
        } catch {
            // Ignore storage errors
        }
        return null;
    }

    function saveKbToStorage(kb) {
        try {
            if (kb && Array.isArray(kb.items) && kb.items.length > 0) {
                localStorage.setItem(KB_STORAGE_KEY, JSON.stringify(kb));
            }
        } catch {
            // Ignore quota/storage errors
        }
    }

    async function loadKnowledgeBase() {
        if (memoryKb) {
            return memoryKb;
        }
        if (loadPromise) {
            return loadPromise;
        }

        loadPromise = (async () => {
            try {
                const response = await fetch('/knowledge.json', {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                const data = await response.json();
                if (data && Array.isArray(data.items)) {
                    memoryKb = data;
                    saveKbToStorage(data);
                    return memoryKb;
                }
            } catch {
                // Fall back to localStorage backup when network/SW cache is unavailable
            }

            const backup = readCachedKbFromStorage();
            if (backup) {
                memoryKb = backup;
                return memoryKb;
            }

            return { meta: { version: '1.3', stopwords: [], blocked_phrases: [] }, items: [] };
        })();

        const result = await loadPromise;
        loadPromise = null;
        return result;
    }

    async function ask(question) {
        const clean = String(question || '').trim();
        if (!clean) {
            return {
                answer: FALLBACK_TEXT,
                topic: null,
                sources: [],
                related: [],
                mode: 'tersimpan',
                offline: !navigator.onLine,
            };
        }

        if (navigator.onLine) {
            try {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), 20000);
                const response = await fetch('/api/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ q: clean }),
                    signal: controller.signal,
                });
                clearTimeout(timer);

                if (response.ok) {
                    const data = await response.json();
                    if (data && typeof data.answer === 'string') {
                        return { ...data, offline: false };
                    }
                }
            } catch {
                // Seamless fallback to local Service Worker / localStorage AI
            }
        }

        const kb = await loadKnowledgeBase();
        return { ...answerLocal(clean, kb), offline: true };
    }

    window.KalderaChatCore = {
        FALLBACK_TEXT,
        stopwordsOf,
        tokenize,
        isBlocked,
        retrieve,
        answerLocal,
        loadKnowledgeBase,
        ask,
    };

    // Pre-warm knowledge base into memory & localStorage while online
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            loadKnowledgeBase();
        }, { once: true });
    } else {
        loadKnowledgeBase();
    }
})();
