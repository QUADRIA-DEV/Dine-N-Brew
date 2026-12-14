(() => {
    const header = document.querySelector('.site-header');
    const pageLinks = document.querySelector('#page-links');
    const navToggle = document.querySelector('.nav-toggle');
    const closeButton = pageLinks?.querySelector('[data-bs-dismiss="offcanvas"]');

    function updateHeaderHeight() {
        if (header) {
            document.documentElement.style.setProperty('--site-header-height', header.offsetHeight + 'px');
        }
    }

    updateHeaderHeight();
    if (header && typeof ResizeObserver === 'function') new ResizeObserver(updateHeaderHeight).observe(header);

    function setNavigationExpanded(expanded) {
        navToggle?.setAttribute('aria-expanded', String(expanded));
        navToggle?.setAttribute('aria-label', expanded ? 'Close navigation' : 'Open navigation');
    }

    pageLinks?.addEventListener('show.bs.offcanvas', () => setNavigationExpanded(true));
    pageLinks?.addEventListener('shown.bs.offcanvas', () => closeButton?.focus({ preventScroll: true }));
    pageLinks?.addEventListener('hidden.bs.offcanvas', () => setNavigationExpanded(false));

    function navigationIsOpen() {
        return pageLinks?.matches('.show, .showing, .hiding');
    }

    function closeNavigation() {
        const drawer = window.bootstrap?.Offcanvas?.getInstance(pageLinks);
        if (!drawer || !navigationIsOpen()) return;

        return new Promise(resolve => {
            pageLinks.addEventListener('hidden.bs.offcanvas', resolve, { once: true });
            if (pageLinks.classList.contains('hiding')) return;
            if (pageLinks.classList.contains('showing')) {
                pageLinks.addEventListener('shown.bs.offcanvas', () => drawer.hide(), { once: true });
            } else {
                drawer.hide();
            }
        });
    }

    document.addEventListener('click', async event => {
        const link = event.target?.closest?.('a[href]');
        if (!link || event.defaultPrevented || link.hasAttribute('data-bs-toggle') || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const localAnchor = link.getAttribute('href').startsWith('#');
        const target = localAnchor ? document.getElementById(link.hash.slice(1)) : null;
        const fromDrawer = pageLinks?.contains(link) && navigationIsOpen();
        if (!target && !fromDrawer) return;

        event.preventDefault();
        if (fromDrawer) await closeNavigation();
        if (!target) {
            window.location.assign(link.href);
            return;
        }

        updateHeaderHeight();
        history.replaceState(null, '', link.hash);
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.scrollIntoView({ behavior: reducedMotion ? 'instant' : 'smooth' });

        if (fromDrawer || link.classList.contains('skip-link')) {
            if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
        }
    });
})();
