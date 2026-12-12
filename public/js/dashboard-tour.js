(() => {
    if (window.__kalderaDashboardTourInitialized) {
        return;
    }
    window.__kalderaDashboardTourInitialized = true;

    const STORAGE_KEY = 'kaldera_dashboard_tour_done_v1';

    const STEPS = [
        {
            badge: 'Selamat Datang di KALDERA',
            title: 'Peta Gunung Api & Radius Bahaya',
            body: 'Seluruh gunung api aktif Indonesia dari MAGMA PVMBG tampil langsung di peta ini. Ketuk titik gunung mana saja untuk melihat foto kawah, riwayat erupsi, serta 3 lingkaran radius Bahaya, Waspada, dan Aman.',
            target: null,
            scrollToTop: true,
        },
        {
            badge: 'Kontrol Peta',
            title: 'Layer Satelit, Lokasi Saya & Zoom',
            body: 'Ganti tampilan peta antara Relief, Satelit (terlihat rumah & jalan), Modern, dan Topografi. Ketuk ikon target hijau untuk memusatkan peta ke lokasi GPS Anda, atau "Gunung RI" untuk kembali melihat seluruh Indonesia.',
            target: '[data-map-controls]',
            scrollToTop: true,
        },
        {
            badge: 'Pencarian Cepat',
            title: 'Cari Gunung, Kota & Panduan Darurat',
            body: 'Ketik nama gunung api (mis. Merapi, Bromo), nama kota, atau topik bencana di kolom Search (pintasan Ctrl+K). Klik hasilnya untuk langsung zoom-in di peta atau membuka panduan terkait.',
            target: '[data-navbar-search]',
            scrollToTop: true,
        },
        {
            badge: 'Dashboard Mitigasi',
            title: 'Wind Status, Jarak & Tas Siaga',
            body: 'Gulir ke bawah untuk melihat kecepatan & arah angin real-time, jarak lokasi Anda ke gunung api terdekat, potensi arah sebaran abu vulkanik, Checklist Tas Siaga, dan tombol 1-ketuk Nomor Darurat.',
            target: '#wind-status-section',
            scrollIntoView: true,
        },
        {
            badge: 'Asisten AI Offline & Online',
            title: 'Tanya ask-KAI+ Kapan Saja',
            body: 'Butuh panduan cepat saat darurat? Ketuk tombol K di pojok kiri bawah untuk bertanya ke ask-KAI+. Didukung 114 panduan resmi BNPB, BMKG, PVMBG, & BASARNAS yang tetap aktif meski tanpa internet!',
            target: '[data-chatbot-toggle]',
            scrollToTop: true,
        },
    ];

    let activeIndex = -1;
    let isRunning = false;
    let autoStartTimer = null;

    function isTourDone() {
        try {
            return localStorage.getItem(STORAGE_KEY) === '1';
        } catch {
            return false;
        }
    }

    function markTourDone() {
        try {
            localStorage.setItem(STORAGE_KEY, '1');
        } catch {
            // Ignore storage errors
        }
    }

    function getElements() {
        const root = document.querySelector('[data-dashboard-tour]');
        if (!(root instanceof HTMLElement)) {
            return null;
        }
        return {
            root,
            backdrop: root.querySelector('[data-tour-backdrop]'),
            spotlight: root.querySelector('[data-tour-spotlight]'),
            card: root.querySelector('[data-tour-card]'),
            badge: root.querySelector('[data-tour-badge]'),
            stepCount: root.querySelector('[data-tour-step-count]'),
            title: root.querySelector('[data-tour-title]'),
            body: root.querySelector('[data-tour-body]'),
            dots: root.querySelector('[data-tour-dots]'),
            prevBtn: root.querySelector('[data-tour-prev]'),
            nextBtn: root.querySelector('[data-tour-next]'),
        };
    }

    function isElementVisible(el) {
        if (!(el instanceof HTMLElement)) {
            return false;
        }
        const rect = el.getBoundingClientRect();
        const style = window.getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
    }

    function positionSpotlightAndCard(els, step) {
        if (!els || !(els.card instanceof HTMLElement) || !(els.spotlight instanceof HTMLElement)) {
            return;
        }

        const targetEl = step.target ? document.querySelector(step.target) : null;
        const hasVisibleTarget = isElementVisible(targetEl);

        if (hasVisibleTarget && targetEl instanceof HTMLElement) {
            const rect = targetEl.getBoundingClientRect();
            const pad = 8;
            const top = Math.max(8, rect.top - pad);
            const left = Math.max(8, rect.left - pad);
            const width = Math.min(window.innerWidth - left - 8, rect.width + pad * 2);
            const height = Math.min(window.innerHeight - top - 8, rect.height + pad * 2);

            els.spotlight.style.top = `${top}px`;
            els.spotlight.style.left = `${left}px`;
            els.spotlight.style.width = `${Math.max(36, width)}px`;
            els.spotlight.style.height = `${Math.max(36, height)}px`;
            els.spotlight.classList.remove('hidden');
            // Let the spotlight cutout handle dimming outside so the highlighted area stays 100% sharp
            els.backdrop?.classList.remove('bg-slate-950/55');
            els.backdrop?.classList.add('bg-transparent');
        } else {
            els.spotlight.classList.add('hidden');
            els.backdrop?.classList.add('bg-slate-950/55');
            els.backdrop?.classList.remove('bg-transparent');
        }
    }

    function renderStep(index) {
        const els = getElements();
        if (!els) {
            return;
        }

        activeIndex = Math.max(0, Math.min(index, STEPS.length - 1));
        const step = STEPS[activeIndex];
        const isFirst = activeIndex === 0;
        const isLast = activeIndex === STEPS.length - 1;

        if (els.badge) {
            els.badge.textContent = step.badge;
        }
        if (els.stepCount) {
            els.stepCount.textContent = `${activeIndex + 1} / ${STEPS.length}`;
        }
        if (els.title) {
            els.title.textContent = step.title;
        }
        if (els.body) {
            els.body.textContent = step.body;
        }
        if (els.prevBtn instanceof HTMLButtonElement) {
            els.prevBtn.classList.toggle('hidden', isFirst);
        }
        if (els.nextBtn instanceof HTMLButtonElement) {
            els.nextBtn.textContent = isLast ? 'Mulai Jelajahi' : 'Lanjut →';
        }
        if (els.dots) {
            els.dots.innerHTML = STEPS.map((_, idx) => {
                const active = idx === activeIndex;
                return `<span class="h-1.5 rounded-full transition-all duration-200 ${
                    active ? 'w-5 bg-emerald-400' : 'w-1.5 bg-white/25'
                }"></span>`;
            }).join('');
        }

        if (step.scrollIntoView && step.target) {
            const targetEl = document.querySelector(step.target);
            if (targetEl instanceof HTMLElement) {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            setTimeout(() => positionSpotlightAndCard(els, step), 380);
        } else if (step.scrollToTop) {
            if (window.scrollY > 40) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                setTimeout(() => positionSpotlightAndCard(els, step), 360);
            } else {
                positionSpotlightAndCard(els, step);
            }
        } else {
            positionSpotlightAndCard(els, step);
        }
    }

    function startTour(force = false) {
        if (!document.getElementById('disaster-map')) {
            return;
        }
        if (!force && isTourDone()) {
            return;
        }
        const els = getElements();
        if (!els) {
            return;
        }

        isRunning = true;
        els.root.classList.remove('hidden');
        els.root.classList.add('flex');
        els.root.setAttribute('aria-hidden', 'false');
        renderStep(0);
    }

    function stopTour(saveCompleted = true) {
        const els = getElements();
        isRunning = false;
        activeIndex = -1;

        if (saveCompleted) {
            markTourDone();
        }
        if (els) {
            els.root.classList.add('hidden');
            els.root.classList.remove('flex');
            els.root.setAttribute('aria-hidden', 'true');
            els.spotlight?.classList.add('hidden');
        }
    }

    function scheduleAutoStart() {
        if (autoStartTimer) {
            clearTimeout(autoStartTimer);
            autoStartTimer = null;
        }
        if (!document.getElementById('disaster-map') || isTourDone()) {
            return;
        }
        autoStartTimer = setTimeout(() => {
            if (!isRunning && document.getElementById('disaster-map') && !isTourDone()) {
                startTour(false);
            }
        }, 800);
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        if (target.closest('[data-tour-replay]')) {
            event.preventDefault();
            startTour(true);
            return;
        }

        if (!isRunning) {
            return;
        }

        if (target.closest('[data-tour-skip]') || target.matches('[data-tour-backdrop]')) {
            event.preventDefault();
            stopTour(true);
            return;
        }

        if (target.closest('[data-tour-prev]')) {
            event.preventDefault();
            if (activeIndex > 0) {
                renderStep(activeIndex - 1);
            }
            return;
        }

        if (target.closest('[data-tour-next]')) {
            event.preventDefault();
            if (activeIndex < STEPS.length - 1) {
                renderStep(activeIndex + 1);
            } else {
                stopTour(true);
            }
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!isRunning) {
            return;
        }
        if (event.key === 'Escape') {
            stopTour(true);
        } else if (event.key === 'ArrowRight') {
            if (activeIndex < STEPS.length - 1) {
                renderStep(activeIndex + 1);
            } else {
                stopTour(true);
            }
        } else if (event.key === 'ArrowLeft' && activeIndex > 0) {
            renderStep(activeIndex - 1);
        }
    });

    window.addEventListener('resize', () => {
        if (isRunning && activeIndex >= 0) {
            const els = getElements();
            if (els) {
                positionSpotlightAndCard(els, STEPS[activeIndex]);
            }
        }
    });

    window.addEventListener('scroll', () => {
        if (isRunning && activeIndex >= 0) {
            const els = getElements();
            if (els) {
                positionSpotlightAndCard(els, STEPS[activeIndex]);
            }
        }
    }, { passive: true });

    document.addEventListener('livewire:navigating', () => {
        if (isRunning) {
            stopTour(false);
        }
    });

    document.addEventListener('livewire:navigated', () => {
        scheduleAutoStart();
    });

    window.KalderaTour = {
        start: (force = true) => startTour(force),
        stop: () => stopTour(true),
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleAutoStart, { once: true });
    } else {
        scheduleAutoStart();
    }
})();
