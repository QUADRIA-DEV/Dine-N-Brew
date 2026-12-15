(() => {
    document.querySelector('.admin-sidebar-panel')?.classList.add('pt-xl-3');
    document.querySelector('.admin-main')?.classList.add('flex-xl-fill');

    const sidebar = document.querySelector('#admin-sidebar');
    const menuToggle = document.querySelector('.admin-menu-toggle');
    sidebar?.addEventListener('show.bs.offcanvas', () => menuToggle?.setAttribute('aria-expanded', 'true'));
    sidebar?.addEventListener('shown.bs.offcanvas', () => sidebar.querySelector('[data-bs-dismiss]')?.focus());
    sidebar?.addEventListener('hidden.bs.offcanvas', () => menuToggle?.setAttribute('aria-expanded', 'false'));
    sidebar?.addEventListener('click', event => {
        if (!event.target.closest('.admin-nav a') || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (menuToggle?.getClientRects().length) window.bootstrap?.Offcanvas.getInstance(sidebar)?.hide();
    });

    document.addEventListener('click', event => {
        const activeMenu = event.target.closest('[data-booking-action-menu]');
        for (const menu of document.querySelectorAll('[data-booking-action-menu][open]')) {
            if (menu !== activeMenu || event.target.closest('a')) menu.open = false;
        }
    });
    document.addEventListener('toggle', event => {
        const menu = event.target;
        if (!menu.matches?.('[data-booking-action-menu]') || !menu.open) return;
        menu.classList.remove('admin-action-menu-up');
        menu.style.setProperty('--admin-menu-shift', '0px');
        const items = menu.querySelector('.admin-action-menu-items');
        const drawer = menu.closest('.offcanvas-body')?.getBoundingClientRect();
        const left = drawer ? drawer.left + 8 : 16;
        const right = drawer ? drawer.right - 8 : innerWidth - 16;
        items.style.maxWidth = (right - left) + 'px';
        const bounds = items.getBoundingClientRect();
        const shift = bounds.left < left ? left - bounds.left : Math.min(0, right - bounds.right);
        menu.style.setProperty('--admin-menu-shift', shift + 'px');
        menu.classList.toggle('admin-action-menu-up', bounds.bottom > innerHeight - 16);
    }, true);
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const menu = event.target.closest('[data-booking-action-menu][open]');
        if (!menu) return;
        event.preventDefault();
        event.stopPropagation();
        menu.open = false;
        menu.querySelector('summary').focus();
    }, true);

    window.addEventListener('resize', () => {
        for (const menu of document.querySelectorAll('[data-booking-action-menu][open]')) menu.open = false;
    });

    const deletionForm = document.querySelector('[data-booking-delete-form]');
    if (deletionForm) {
        const password = deletionForm.querySelector('[name="admin_password"]');
        const toggle = deletionForm.querySelector('[data-delete-password-toggle]');
        toggle.addEventListener('click', () => {
            const reveal = password.type === 'password';
            password.type = reveal ? 'text' : 'password';
            toggle.textContent = reveal ? 'Hide' : 'Show';
            toggle.setAttribute('aria-pressed', String(reveal));
        });
        deletionForm.addEventListener('submit', () => {
            const button = deletionForm.querySelector('[type="submit"]');
            button.disabled = true;
            button.textContent = 'Deleting…';
        });
    }

    const loginForm = document.querySelector('[data-admin-login]');
    if (loginForm) enhanceLogin(loginForm);

    const confirmation = document.querySelector('#status-confirmation');
    const cancel = confirmation?.querySelector('[data-admin-cancel]');
    if (typeof confirmation?.showModal === 'function' && cancel) {
        confirmation.addEventListener('cancel', event => {
            event.preventDefault();
            window.location.assign(cancel.href);
        });
        confirmation.close();
        confirmation.showModal();
    }

    const archiveConfirmation = document.querySelector('#feedback-archive-confirmation');
    if (typeof archiveConfirmation?.showModal === 'function') {
        archiveConfirmation.close();
        archiveConfirmation.showModal();
    }

    function enhanceLogin(form) {
        const username = form.querySelector('#username');
        const password = form.querySelector('#password');
        const visibility = form.querySelector('[data-admin-password-toggle]');
        const submit = form.querySelector('[type="submit"]');
        const progress = document.querySelector('#admin-login-progress');
        if (!username || !password || !submit || !progress) return;

        if (visibility) {
            visibility.hidden = false;
            visibility.addEventListener('click', () => {
                const reveal = password.type === 'password';
                password.type = reveal ? 'text' : 'password';
                visibility.textContent = reveal ? 'Hide' : 'Show';
                visibility.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            });
        }

        const fields = [username, password];
        form.addEventListener('invalid', event => {
            if (!fields.includes(event.target)) return;
            event.target.classList.add('is-invalid');
            event.target.setAttribute('aria-invalid', 'true');
        }, true);
        form.addEventListener('input', event => {
            if (!fields.includes(event.target) || !event.target.validity.valid) return;
            event.target.classList.remove('is-invalid');
            event.target.removeAttribute('aria-invalid');
        });

        const submitLabel = submit.textContent;
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            if (form.getAttribute('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }
            form.setAttribute('aria-busy', 'true');
            submit.disabled = true;
            submit.textContent = 'Logging in…';
            progress.textContent = 'Logging in.';
        });

        window.addEventListener('pageshow', () => {
            form.removeAttribute('aria-busy');
            submit.disabled = false;
            submit.textContent = submitLabel;
            progress.textContent = '';
        });
    }
})();
