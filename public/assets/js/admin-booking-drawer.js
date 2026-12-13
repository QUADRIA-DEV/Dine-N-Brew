import { createDetailDrawer } from './admin-detail-drawer.js';

export function createBookingDrawer() {
    const drawer = createDetailDrawer(document.querySelector('#admin-booking-drawer'));
    drawer?.element.addEventListener('hidden.bs.offcanvas', () => drawer.body.replaceChildren());
    return drawer;
}

export function enableLiveBookingDrawer(list, drawer) {
    let request;
    drawer.element.addEventListener('hide.bs.offcanvas', () => request?.abort());
    for (const link of list.querySelectorAll('[data-calendar-booking-link]')) {
        link.setAttribute('aria-haspopup', 'dialog');
    }

    list.addEventListener('click', async event => {
        const link = event.target.closest('[data-calendar-booking-link]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        request?.abort();
        const pending = new AbortController();
        request = pending;
        drawer.title.textContent = 'Booking details';
        showMessage(drawer.body, 'Loading booking details…');
        drawer.show(link);

        try {
            const response = await fetch(link.href, { signal: pending.signal, cache: 'no-store' });
            if (response.redirected && new URL(response.url).pathname.endsWith('/login.php')) {
                if (!pending.signal.aborted) showMessage(drawer.body, 'Your admin session has ended.', response.url, 'Sign in');
                return;
            }
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (pending.signal.aborted) return;
            const error = doc.querySelector('[data-booking-detail-error]');
            const heading = doc.querySelector('[data-booking-detail-heading]');
            const sections = doc.querySelector('[data-booking-detail-sections]');
            if (error) {
                showMessage(drawer.body, error.textContent.trim(), link.href, 'Open booking page');
            } else if (response.ok && heading && sections) {
                showBooking(drawer, heading, sections, doc.querySelector('[data-booking-detail-actions]'));
            } else {
                showMessage(drawer.body, 'Booking details could not be loaded.', link.href, 'Open booking page');
            }
        } catch {
            if (!pending.signal.aborted) {
                showMessage(drawer.body, 'Booking details could not be loaded.', link.href, 'Open booking page');
            }
        } finally {
            if (request === pending) request = null;
        }
    });
}

function showBooking(drawer, heading, sections, actions) {
    drawer.title.textContent = heading.querySelector('h1').textContent.trim();
    const badge = heading.querySelector('.admin-badge');
    drawer.body.replaceChildren();
    if (badge) {
        const summary = document.createElement('p');
        summary.className = 'mb-3';
        summary.append(badge);
        drawer.body.append(summary);
    }
    for (const section of [...sections.children]) {
        section.className = 'admin-booking-drawer-section';
        section.replaceChildren(...section.firstElementChild.childNodes);
        drawer.body.append(section);
    }
    if (actions) {
        actions.classList.add('admin-booking-drawer-actions');
        drawer.body.append(actions);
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
