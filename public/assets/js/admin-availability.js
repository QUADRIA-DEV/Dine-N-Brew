import { loadBookingAvailability } from './booking-availability.js';
import { bookingHoliday } from './calendar-dates.js?v=managed-availability';

export function createAvailabilityManager(panel, onChange) {
    const form = panel.querySelector('form');
    const dateInput = form.elements.date;
    const reason = form.elements.reason;
    const description = form.elements.description;
    const button = form.querySelector('button[type="submit"]');
    const status = panel.querySelector('[data-availability-status]');
    const details = panel.querySelector('[data-availability-details]');
    let data;
    let busy = false;
    let selected = '';
    const todayFormat = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Manila' });
    const today = () => todayFormat.format(new Date());

    reason.addEventListener('change', () => {
        description.closest('div').hidden = reason.value !== 'Other';
        if (reason.value !== 'Other') description.value = '';
    });

    function select(date) {
        if (selected !== date) status.textContent = '';
        selected = date;
        dateInput.value = date;
        panel.querySelector('[data-availability-date]').textContent = date;
        const closure = data?.restrictions.find(row => row.date === date);
        const confirmed = data?.dates.some(row => row.date === date && row.source === 'confirmed');
        const fixedClosure = bookingHoliday(date);
        const past = date < today();
        if (closure) {
            details.textContent = 'Unavailable — ' + ([closure.reason, closure.description].filter(Boolean).join(': ') || 'No reason provided.');
        } else if (fixedClosure) {
            details.textContent = 'Recurring holiday closure — ' + fixedClosure;
        } else if (confirmed) {
            details.textContent = 'This date has an existing confirmed booking.';
        } else {
            details.textContent = past ? 'Past date.' : 'Open for booking requests.';
        }
        if (closure && (confirmed || fixedClosure || past)) {
            details.textContent += (details.textContent.endsWith('.') ? ' ' : '. ')
                + 'Restoring removes only the administrator closure; other restrictions remain.';
        }
        form.elements.action.value = closure ? 'restore' : 'block';
        button.textContent = closure ? 'Restore Availability' : 'Mark as Unavailable';
        reason.closest('div').hidden = Boolean(closure);
        description.closest('div').hidden = Boolean(closure) || reason.value !== 'Other';
        button.disabled = busy || !data || (!closure && past);
    }

    function decorate(root) {
        const currentDate = today();
        for (const element of root.querySelectorAll('[data-calendar-day], [data-calendar-cell]')) {
            const date = element.dataset.calendarDay || element.dataset.calendarCell;
            const closure = data?.restrictions.some(row => row.date === date);
            const confirmed = data?.dates.some(row => row.date === date && row.source === 'confirmed');
            element.classList.toggle('admin-date-unavailable', Boolean(closure));
            element.classList.toggle('admin-date-confirmed', Boolean(confirmed));
            element.classList.toggle('admin-date-holiday', Boolean(bookingHoliday(date)));
            element.classList.toggle('admin-date-past', date < currentDate);
            if (element.dataset.calendarDay) {
                const label = element.getAttribute('aria-label').split(';')[0];
                element.setAttribute('aria-label', label + (closure ? '; administrator unavailable' : '') + (confirmed ? '; confirmed booking' : '') + (bookingHoliday(date) ? '; recurring holiday closure' : '') + (date < currentDate ? '; past date' : ''));
            }
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || button.disabled) return;
        const restoring = form.elements.action.value === 'restore';
        const text = restoring
            ? 'Remove the administrator closure for ' + selected + '? Existing bookings and other restrictions will remain.'
            : 'Mark ' + selected + ' unavailable for new requests? Existing bookings will remain unchanged.';
        if (!window.confirm(text)) return;
        busy = true;
        button.disabled = true;
        panel.setAttribute('aria-busy', 'true');
        const payload = new FormData(form);
        reason.disabled = description.disabled = true;
        status.textContent = 'Saving date availability…';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch('../api/manage_availability.php', { method: 'POST', body: payload, signal: controller.signal });
            const result = await response.json();
            status.textContent = result.message || 'Availability could not be updated.';
            if (response.ok || response.status === 409) await onChange();
        } catch {
            status.textContent = 'Could not verify the update. Refresh the calendar before trying again.';
        } finally {
            clearTimeout(timeout);
            busy = false;
            reason.disabled = description.disabled = false;
            panel.removeAttribute('aria-busy');
            select(selected);
        }
    });

    return {
        select, decorate,
        async load(month, signal) {
            data = null;
            button.disabled = true;
            data = await loadBookingAvailability(month, true, signal);
        },
    };
}
