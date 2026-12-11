(() => {
    const pageLinks = document.querySelector('#page-links');
    const navToggle = document.querySelector('.nav-toggle');

    function waitForNavigationTransition() {
        return new Promise((resolve) => {
            const finish = () => {
                pageLinks.removeEventListener('shown.bs.collapse', finish);
                pageLinks.removeEventListener('hidden.bs.collapse', finish);
                resolve();
            };

            pageLinks.addEventListener('shown.bs.collapse', finish);
            pageLinks.addEventListener('hidden.bs.collapse', finish);
        });
    }

    async function closeNavigation(restoreFocus = false) {
        const collapse = window.bootstrap?.Collapse;
        if (!pageLinks || !collapse) return;

        if (pageLinks.classList.contains('collapsing')) {
            await waitForNavigationTransition();
        }

        if (!pageLinks.classList.contains('show')) return;

        const hidden = waitForNavigationTransition();
        collapse.getOrCreateInstance(pageLinks, { toggle: false }).hide();
        await hidden;

        if (restoreFocus) navToggle?.focus();
    }

    function scrollToSection(target) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.scrollIntoView({ behavior: reducedMotion ? 'instant' : 'smooth' });
    }

    document.addEventListener('click', async (event) => {
        const link = event.target?.closest?.('a[href^="#"]');
        if (!link || link.hasAttribute('data-bs-toggle') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const target = document.getElementById(link.hash.slice(1));
        if (!target) return;

        event.preventDefault();
        await closeNavigation();
        history.replaceState(null, '', link.hash);
        scrollToSection(target);

        if (link.classList.contains('skip-link')) {
            target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeNavigation(true);
    });
})();
