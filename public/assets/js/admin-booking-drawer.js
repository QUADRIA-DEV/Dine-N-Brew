import { createDetailDrawer } from './admin-detail-drawer.js';
import { enhanceAdminDatePickers } from './admin-date-picker.js?v=booking-workspace-2';

export function createBookingDrawer() {
    return createDetailDrawer(document.querySelector('#admin-booking-drawer'));
}

export function enableLiveBookingDrawer(list, drawer) {
    let request;
    let changed = false;
    let saving = false;
    const isBookingPage = url => url.origin === location.origin && /\/admin\/(?:edit-)?booking\.php$/.test(url.pathname);

    drawer.element.addEventListener('hide.bs.offcanvas', event => {
        if (saving) { event.preventDefault(); return; }
        for (const picker of drawer.body.querySelectorAll('.admin-date-picker')) picker.hidePopover();
        request?.abort();
    });
    drawer.element.addEventListener('hidden.bs.offcanvas', () => {
        drawer.body.replaceChildren();
        if (changed) location.reload();
    });
    for (const link of list.querySelectorAll('[data-calendar-booking-link]')) link.setAttribute('aria-haspopup', 'dialog');

    function navigate(event) {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (!isBookingPage(url)) return;
        event.preventDefault();
        if (saving) return;
        if (!drawer.element.classList.contains('show')) {
            drawer.title.textContent = 'Booking details';
            drawer.body.textContent = 'Loading booking details…';
            drawer.show(link);
        }
        load(url.href);
    }
    list.addEventListener('click', navigate);
    if (!list.contains(drawer.element)) drawer.body.addEventListener('click', navigate);

    drawer.body.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        event.preventDefault();
        if (saving) return;
        const data = new FormData(form);
        data.delete('return_to');
        load(form.getAttribute('action'), { method: 'POST', body: data });
    });
    drawer.body.addEventListener('click', event => {
        const toggle = event.target.closest('[data-delete-password-toggle]');
        if (!toggle) return;
        const password = drawer.body.querySelector('[name="admin_password"]');
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.textContent = reveal ? 'Hide' : 'Show';
        toggle.setAttribute('aria-pressed', String(reveal));
    });

    async function load(url, options = {}) {
        request?.abort();
        const pending = new AbortController();
        request = pending;
        saving = options.method === 'POST';
        drawer.body.setAttribute('aria-busy', 'true');
        const buttons = [...drawer.body.querySelectorAll('[type="submit"]:not(:disabled)')];
        if (saving) buttons.forEach(button => { button.disabled = true; });
        try {
            const response = await fetch(url, { ...options, signal: pending.signal, cache: 'no-store' });
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (pending.signal.aborted) return;
            if (new URL(response.url).pathname.endsWith('/login.php')) {
                showMessage(drawer.body, 'Your admin session has ended.', response.url, 'Sign in');
                return;
            }
            const success = doc.querySelector('.alert-success');
            if (saving && success) changed = true;
            const heading = doc.querySelector('[data-booking-detail-heading]');
            const sections = doc.querySelector('[data-booking-detail-sections]');
            const editor = doc.querySelector('.admin-booking-editor');
            const confirmation = doc.querySelector('#status-confirmation');
            const error = doc.querySelector('[data-booking-detail-error], main > .alert-danger');
            if (doc.querySelector('[data-booking-detail-error]') || ((!heading || !sections) && !editor && !confirmation && !success)) {
                throw new Error(error?.textContent.trim() || 'Booking could not be loaded.');
            }
            for (const link of doc.querySelectorAll('a[href]')) link.href = new URL(link.getAttribute('href'), response.url).href;
            for (const form of doc.querySelectorAll('form')) form.setAttribute('action', new URL(form.getAttribute('action') || response.url, response.url).href);
            for (const picker of drawer.body.querySelectorAll('.admin-date-picker')) picker.hidePopover();
            drawer.body.querySelector('dialog[open]')?.close();
            drawer.body.replaceChildren();
            if (heading) drawer.title.textContent = heading.querySelector('h1').textContent.trim();
            if (confirmation) {
                if (heading && sections) showBooking(drawer, heading, sections, null);
                confirmation.removeAttribute('open');
                drawer.body.append(confirmation);
                confirmation.addEventListener('cancel', event => {
                    event.preventDefault();
                    event.stopPropagation();
                    if (saving) return;
                    const cancel = confirmation.querySelector('[data-admin-cancel]');
                    if (cancel) load(cancel.href);
                });
                confirmation.showModal();
            } else if (editor) {
                drawer.title.textContent = 'Edit booking';
                const back = doc.querySelector('.admin-back-link');
                if (back) drawer.body.append(back);
                editor.classList.remove('admin-panel', 'p-3', 'p-md-4');
                editor.classList.add('mt-4');
                for (const column of editor.querySelectorAll('.col-lg-4, .col-lg-3')) column.classList.remove('col-lg-4', 'col-lg-3');
                const ids = new Map([...editor.querySelectorAll('[id]')].map(node => [node.id, 'drawer-' + node.id]));
                for (const node of editor.querySelectorAll('[id]')) node.id = ids.get(node.id);
                for (const node of editor.querySelectorAll('[for]')) node.htmlFor = ids.get(node.htmlFor) || node.htmlFor;
                for (const node of editor.querySelectorAll('[aria-describedby]')) {
                    node.setAttribute('aria-describedby', node.getAttribute('aria-describedby').split(' ').map(id => ids.get(id) || id).join(' '));
                }
                drawer.body.append(editor);
                enhanceAdminDatePickers(editor);
            } else if (heading && sections) {
                showBooking(drawer, heading, sections, doc.querySelector('[data-booking-detail-actions]'));
            } else if (success) {
                showMessage(drawer.body, success.textContent.trim());
            }
            if (success && heading) drawer.body.prepend(success);
            if (error && heading && sections) drawer.body.prepend(error);
            drawer.body.scrollTop = 0;
            const focusTarget = drawer.body.querySelector('[aria-invalid="true"], [name="admin_password"]');
            (focusTarget || confirmation?.querySelector('[autofocus], button, a') || drawer.title).focus();
        } catch (error) {
            if (pending.signal.aborted) return;
            if (saving) changed = true;
            const alert = document.createElement('p');
            alert.className = 'alert alert-danger';
            alert.setAttribute('role', 'alert');
            alert.textContent = saving ? 'The result could not be confirmed. Reopen the booking to check before trying again.' : error.message;
            (drawer.body.querySelector('dialog[open]') || drawer.body).prepend(alert);
        } finally {
            if (request === pending) {
                request = null;
                saving = false;
                drawer.body.removeAttribute('aria-busy');
                buttons.forEach(button => { button.disabled = false; });
            }
        }
    }
}

function showBooking(drawer, heading, sections, actions) {
    const toolbar = document.createElement('div');
    toolbar.className = 'admin-booking-drawer-actions';
    const badge = heading.querySelector('.admin-badge');
    if (badge) toolbar.append(badge);
    if (actions) toolbar.append(actions);
    drawer.body.append(toolbar);
    for (const section of [...sections.children]) {
        const packageSection = section.getAttribute('aria-labelledby') === 'package-info';
        const content = section.firstElementChild;
        section.className = 'admin-booking-drawer-section';
        if (packageSection) {
            const details = document.createElement('details');
            const summary = document.createElement('summary');
            summary.className = 'admin-subtitle';
            summary.textContent = 'Package details';
            details.append(summary);
            content.querySelector('h2').remove();
            details.append(...content.childNodes);
            section.removeAttribute('aria-labelledby');
            section.replaceChildren(details);
        } else section.replaceChildren(...content.childNodes);
        drawer.body.append(section);
    }
}

function showMessage(body, message, href, label) {
    const text = document.createElement('p');
    text.setAttribute('role', 'status');
    text.textContent = message;
    body.replaceChildren(text);
    if (href) {
        const link = document.createElement('a');
        link.className = 'btn admin-secondary mt-3';
        link.href = href;
        link.textContent = label;
        body.append(link);
    }
}
