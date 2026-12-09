(() => {
    if (window.__navbarInitialized) {
        return;
    }
    window.__navbarInitialized = true;

    const THEME_COLORS = {
        light: '#f8fafc',
        dark: '#0a0a0a',
    };

    function getPreference() {
        try {
            return localStorage.getItem('flux.appearance') || 'system';
        } catch {
            return 'system';
        }
    }

    function isDarkActive() {
        return document.documentElement.classList.contains('dark');
    }

    function updateMetaThemeColor(dark) {
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) {
            meta.setAttribute('content', dark ? THEME_COLORS.dark : THEME_COLORS.light);
        }
    }

    function syncThemeUi() {
        const dark = isDarkActive();
        const pref = getPreference();

        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.setAttribute('aria-pressed', String(dark));
            btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
            btn.querySelector('[data-theme-icon="sun"]')?.classList.toggle('hidden', !dark);
            btn.querySelector('[data-theme-icon="moon"]')?.classList.toggle('hidden', dark);
        });

        document.querySelectorAll('[data-theme-option]').forEach((btn) => {
            const val = btn.getAttribute('data-theme-option');
            const active = val === pref;
            btn.setAttribute('aria-pressed', String(active));
            btn.classList.toggle('bg-zinc-950', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('dark:bg-white', active);
            btn.classList.toggle('dark:text-zinc-950', active);
            btn.classList.toggle('shadow-xs', active);
            btn.classList.toggle('text-zinc-600', !active);
            btn.classList.toggle('dark:text-zinc-300', !active);
        });

        updateMetaThemeColor(dark);
    }

    function applyTheme(mode) {
        const nextMode = mode === 'light' || mode === 'dark' || mode === 'system' ? mode : 'system';

        if (window.Flux && typeof window.Flux.applyAppearance === 'function') {
            window.Flux.applyAppearance(nextMode);
        } else {
            try {
                if (nextMode === 'system') {
                    localStorage.removeItem('flux.appearance');
                } else {
                    localStorage.setItem('flux.appearance', nextMode);
                }
            } catch {
                // Ignore storage errors
            }
            const shouldBeDark =
                nextMode === 'dark' ||
                (nextMode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', shouldBeDark);
        }

        if (window.Flux && 'appearance' in window.Flux) {
            window.Flux.appearance = nextMode;
        }

        syncThemeUi();
        window.dispatchEvent(new CustomEvent('theme:changed', { detail: { appearance: nextMode, dark: isDarkActive() } }));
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
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const themeToggleBtn = target.closest('[data-theme-toggle]');
        if (themeToggleBtn) {
            applyTheme(isDarkActive() ? 'light' : 'dark');
            return;
        }

        const themeOptionBtn = target.closest('[data-theme-option]');
        if (themeOptionBtn) {
            const mode = themeOptionBtn.getAttribute('data-theme-option') || 'system';
            applyTheme(mode);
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
            return;
        }

        const filterOption = target.closest('[data-navbar-filter-option]');
        if (filterOption) {
            const label = filterOption.getAttribute('data-navbar-filter-option') || 'Search...';
            const input = document.querySelector('[data-navbar-search]');
            if (input instanceof HTMLInputElement) {
                input.placeholder = label === 'All' ? 'Search...' : `Search ${label}...`;
                input.focus();
            }
            closeAllPopovers();
            return;
        }

        if (!target.closest('[data-navbar-popover]')) {
            closeAllPopovers();
        }
    });

    document.addEventListener('keydown', (event) => {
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
        setTimeout(syncThemeUi, 0);
    });

    document.addEventListener('livewire:navigated', () => {
        closeAllPopovers();
        syncThemeUi();
        bindDesktopHoverDropdowns();
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (getPreference() === 'system') {
            setTimeout(syncThemeUi, 0);
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === 'flux.appearance') {
            applyTheme(event.newValue || 'system');
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            syncThemeUi();
            bindDesktopHoverDropdowns();
        }, { once: true });
    } else {
        syncThemeUi();
        bindDesktopHoverDropdowns();
    }

    window.Theme = {
        get: getPreference,
        isDark: isDarkActive,
        set: applyTheme,
        toggle() {
            applyTheme(isDarkActive() ? 'light' : 'dark');
        },
    };
})();
