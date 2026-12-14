import { loadBookingAvailability } from './booking-availability.js';
import { createElement } from './dom.js';
import { dateKey, monthDates, parseDate, startOfMonth } from './calendar-dates.js';
import { createBookingDrawer, enableLiveBookingDrawer } from './admin-booking-drawer.js?v=booking-workspace-2';

const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
const dayFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
const todayFormat = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
});

if (document.querySelector('#admin-dashboard-calendar-days')) renderCalendarPreview();
const drawer = createBookingDrawer();
const main = document.querySelector('#main');
if (drawer && main) enableLiveBookingDrawer(main, drawer);

async function renderCalendarPreview() {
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
        day.dataset.availabilityDate = key;
        day.setAttribute('aria-label', 'Open booking calendar for ' + dayFormat.format(date));
        if (key === today) day.setAttribute('aria-current', 'date');
        days.append(day);
    }
    document.querySelector('#admin-dashboard-calendar-preview').hidden = false;
    try {
        const availability = await loadBookingAvailability(today.slice(0, 7));
        for (const day of days.querySelectorAll('[data-availability-date]')) {
            const states = availability.dates.filter(row => row.date === day.dataset.availabilityDate);
            day.classList.toggle('admin-date-unavailable', states.some(row => row.source === 'administrator'));
            day.classList.toggle('admin-date-confirmed', states.some(row => row.source === 'confirmed'));
            day.classList.toggle('admin-date-holiday', states.some(row => row.source === 'holiday'));
            if (states.length) day.setAttribute('aria-label', day.getAttribute('aria-label') + ', ' + states.map(row => row.source === 'administrator' ? 'administrator unavailable' : row.source === 'confirmed' ? 'confirmed booking' : 'recurring holiday closure').join(', '));
        }
    } catch {
        document.querySelector('#admin-dashboard-calendar-month').textContent += ' · Availability unavailable; open calendar to retry.';
    }
}
