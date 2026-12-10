(() => {
    if (window.__navbarInitialized) {
        return;
    }
    window.__navbarInitialized = true;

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
        setTimeout(enforceDarkTheme, 0);
    });

    document.addEventListener('livewire:navigated', () => {
        closeAllPopovers();
        enforceDarkTheme();
        bindDesktopHoverDropdowns();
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
        }, { once: true });
    } else {
        enforceDarkTheme();
        bindDesktopHoverDropdowns();
    }
})();
