(() => {
    document.querySelector('.admin-sidebar-panel')?.classList.add('pt-xl-3');
    document.querySelector('.admin-main')?.classList.add('flex-xl-fill');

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
