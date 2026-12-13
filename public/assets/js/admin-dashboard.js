import { createElement } from './dom.js';
import { dateKey, monthDates, parseDate, startOfMonth } from './calendar-dates.js';
import { createBookingDrawer, enableLiveBookingDrawer } from './admin-booking-drawer.js';

const recent = document.querySelector('#admin-recent-bookings');
const status = document.querySelector('#admin-recent-status');
const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
const dayFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
const submittedFormat = new Intl.DateTimeFormat('en-PH', {
    timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short',
});
const todayFormat = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
});

renderCalendarPreview();
loadRecentBookings();

async function loadRecentBookings() {
    status.textContent = 'Loading recent bookings…';
    try {
        const response = await fetch('bookings.php', { cache: 'no-store' });
        if (response.redirected && new URL(response.url).pathname.endsWith('/login.php')) {
            const signIn = createElement('a', 'admin-text-link', 'Sign in');
            signIn.href = response.url;
            status.replaceChildren('Your admin session has ended. ', signIn);
            return;
        }
        if (!response.ok) throw new Error('Booking list unavailable.');

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const list = page.querySelector('[data-admin-bookings-list]');
        if (!list) throw new Error('Booking list unavailable.');
        const rows = [...list.querySelectorAll('[data-calendar-booking]')].slice(0, 5);
        const entries = rows.map(recentEntry).filter(Boolean);
        if (!entries.length) {
            if (rows.length) throw new Error('Booking information unavailable.');
            status.textContent = 'No booking requests yet.';
            return;
        }
        recent.replaceChildren(...entries);
        recent.hidden = false;
        status.hidden = true;
        const drawer = createBookingDrawer();
        if (drawer) enableLiveBookingDrawer(recent, drawer);
    } catch {
        status.textContent = 'Recent bookings are temporarily unavailable.';
    }
}

function recentEntry(row) {
    const href = row.querySelector('[data-calendar-booking-link]')?.getAttribute('href');
    const reference = row.querySelector('.admin-reference')?.textContent.trim();
    const name = row.querySelector('[data-calendar-name]')?.textContent.trim();
    const badge = row.querySelector('.admin-badge');
    const submitted = row.querySelector('[data-booking-submitted]')?.dateTime;
    if (!href || !reference || !name || !badge || !submitted) return null;

    const entry = createElement('li');
    const link = createElement('a', 'admin-recent-link');
    link.href = href;
    link.dataset.calendarBookingLink = '';
    const customer = createElement('div');
    customer.append(createElement('span', 'd-block fw-semibold', name), createElement('span', 'admin-table-note', reference));
    const metadata = createElement('div', 'text-end');
    const time = createElement('time', 'd-block admin-table-note mt-1', submittedFormat.format(new Date(submitted)));
    time.dateTime = submitted;
    metadata.append(createElement('span', badge.className, badge.textContent.trim()), time);
    link.append(customer, metadata);
    entry.append(link);
    return entry;
}

function renderCalendarPreview() {
    const today = todayFormat.format(new Date());
    const month = startOfMonth(today);
    const days = document.querySelector('#admin-dashboard-calendar-days');
    document.querySelector('#admin-dashboard-calendar-month').textContent = monthFormat.format(month);

    for (let index = 0; index < month.getDay(); index += 1) {
        const blank = createElement('span');
        blank.setAttribute('aria-hidden', 'true');
        days.append(blank);
    }
    for (const key of monthDates(month)) {
        const date = parseDate(key);
        const params = new URLSearchParams({ view: 'calendar', month: dateKey(month).slice(0, 7), date: key });
        const day = createElement('a', 'admin-calendar-mini-day admin-dashboard-calendar-day', String(date.getDate()));
        day.href = 'bookings.php?' + params;
        day.setAttribute('aria-label', 'Open booking calendar for ' + dayFormat.format(date));
        if (key === today) day.setAttribute('aria-current', 'date');
        days.append(day);
    }
    document.querySelector('#admin-dashboard-calendar-preview').hidden = false;
}
