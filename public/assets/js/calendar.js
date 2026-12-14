import { loadBookingAvailability } from './booking-availability.js';
import { bookingHoliday, dateKey, daysInMonth, parseDate, startOfMonth } from './calendar-dates.js?v=managed-availability';

export function enhanceBookingCalendar(form) {
    const dateInput = form.querySelector('#preferred_date');
    const dateLabel = dateInput?.labels?.[0];
    const dateError = form.querySelector('#preferred_date-error');
    const calendar = form.querySelector('#booking-calendar');
    const days = calendar?.querySelector('#calendar-days');
    const monthLabel = calendar?.querySelector('#calendar-month');
    const previous = calendar?.querySelector('#calendar-previous');
    const next = calendar?.querySelector('#calendar-next');
    const summary = form.querySelector('#schedule-date');
    const selection = summary?.querySelector('#calendar-selection');
    if (!dateInput?.min || !dateInput.max || !dateLabel || !dateError || !days || !monthLabel || !previous || !next || !selection) return null;

    const today = dateInput.min;
    const lastDate = dateInput.max;
    const firstMonth = today.slice(0, 7);
    const lastMonth = lastDate.slice(0, 7);
    const dateFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
    const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
    const arrowDays = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
    const restrictions = new Map();
    const loadedMonths = new Set();
    let request;
    let month = startOfMonth(dateInput.value || today);
    const availabilityStatus = document.createElement('p');
    availabilityStatus.className = 'form-text mt-3';
    availabilityStatus.setAttribute('role', 'status');
    const retryAvailability = document.createElement('button');
    retryAvailability.type = 'button';
    retryAvailability.className = 'btn button button-outline mt-2';
    retryAvailability.textContent = 'Retry date availability';
    retryAvailability.hidden = true;
    calendar.append(availabilityStatus, retryAvailability);
    retryAvailability.addEventListener('click', refreshAvailability);

    function dateRestriction(key) {
        return bookingHoliday(key) || (restrictions.has(key) ? 'Unavailable for new requests' : '');
    }
    function syncDateValidity() {
        const key = dateInput.value;
        let error = '';
        if (key && !loadedMonths.has(key.slice(0, 7))) {
            error = 'Please wait for date availability to load, or retry.';
        } else if (key && dateRestriction(key)) {
            error = 'This date is unavailable. Please choose another date.';
        }
        dateInput.setCustomValidity(error);
    }
    async function refreshAvailability(focusDate) {
        request?.abort();
        const pending = new AbortController();
        request = pending;
        const key = dateKey(month).slice(0, 7);
        loadedMonths.delete(key);
        syncDateValidity();
        renderCalendar();
        availabilityStatus.textContent = 'Checking date availability…';
        retryAvailability.hidden = true;
        try {
            const data = await loadBookingAvailability(key, false, pending.signal);
            if (pending.signal.aborted) return;
            for (const date of restrictions.keys()) if (date.startsWith(key)) restrictions.delete(date);
            for (const row of data.dates) restrictions.set(row.date, row.source);
            loadedMonths.add(key);
            availabilityStatus.textContent = 'Availability checked. Requests remain subject to staff confirmation.';
        } catch {
            if (pending.signal.aborted) return;
            availabilityStatus.textContent = 'Date availability could not load. Please retry before choosing a date.';
            retryAvailability.hidden = false;
        } finally {
            if (request === pending) {
                syncDateValidity();
                updateSummary();
                const active = renderCalendar(typeof focusDate === 'string' ? focusDate : undefined);
                if (typeof focusDate === 'string') active?.focus();
                dateInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
    }

    function selectedDate() {
        return dateInput.validity.valid && !dateRestriction(dateInput.value) ? dateInput.value : '';
    }

    function describeDateError(button = days.querySelector('[tabindex="0"]')) {
        if (!button) return;
        if (dateError.textContent) button.setAttribute('aria-describedby', dateError.id);
        else button.removeAttribute('aria-describedby');
    }

    function renderCalendar(focusDate) {
        const disabled = dateInput.matches(':disabled') || !loadedMonths.has(dateKey(month).slice(0, 7));
        const monthKey = dateKey(month).slice(0, 7);
        const selected = selectedDate();
        const activeDate = focusDate ?? selected;
        monthLabel.textContent = monthFormat.format(month);
        days.replaceChildren();
        previous.disabled = dateInput.matches(':disabled') || monthKey <= firstMonth;
        next.disabled = dateInput.matches(':disabled') || monthKey >= lastMonth;

        for (let offset = 0; offset < month.getDay(); offset += 1) {
            const blank = document.createElement('span');
            blank.setAttribute('aria-hidden', 'true');
            days.append(blank);
        }

        const count = daysInMonth(month);
        let active;
        for (let day = 1; day <= count; day += 1) {
            const date = new Date(month);
            date.setDate(day);
            const key = dateKey(date);
            const isPast = key < today;
            const holiday = dateRestriction(key);
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = day;
            button.dataset.date = key;
            button.className = 'calendar-day';
            button.classList.toggle('is-past', isPast);
            button.classList.toggle('is-unavailable', !isPast && Boolean(holiday));
            button.disabled = disabled || isPast || Boolean(holiday) || key > lastDate;
            button.tabIndex = -1;
            const label = dateFormat.format(date);
            button.setAttribute('aria-label', isPast ? label + ', past date' :
                holiday ? label + ', unavailable, ' + holiday : label + ', open for requests');
            if (holiday) button.title = holiday;
            if (key === today) button.setAttribute('aria-current', 'date');
            if (!button.disabled) {
                button.setAttribute('aria-pressed', String(key === selected));
                if (!active || key === activeDate) active = button;
            }
            days.append(button);
        }

        if (active) {
            active.tabIndex = 0;
            describeDateError(active);
        }
        return active;
    }

    function updateSummary() {
        const selected = selectedDate();
        selection.textContent = selected ? dateFormat.format(parseDate(selected)) : 'Select your preferred date.';
        selection.classList.toggle('has-date', Boolean(selected));
    }

    function changeMonth(direction, button) {
        month.setMonth(month.getMonth() + direction);
        refreshAvailability();
        if (button.disabled) (direction < 0 ? next : previous).focus();
    }

    previous.addEventListener('click', () => changeMonth(-1, previous));
    next.addEventListener('click', () => changeMonth(1, next));

    dateInput.addEventListener('input', () => {
        syncDateValidity();
        const selected = selectedDate();
        if (selected) month = startOfMonth(selected);
        updateSummary();
        renderCalendar();
    });

    days.addEventListener('click', event => {
        const button = event.target;
        if (!(button instanceof HTMLButtonElement) || !button.dataset.date || button.disabled) return;
        dateInput.value = button.dataset.date;
        dateInput.dispatchEvent(new Event('input', { bubbles: true }));
        const selected = days.querySelector('[aria-pressed="true"]');
        describeDateError(selected);
        selected?.focus();
    });

    days.addEventListener('keydown', event => {
        const date = event.target.dataset?.date;
        const step = arrowDays[event.key];
        if (!date || !Number.isInteger(step)) return;
        event.preventDefault();
        const target = parseDate(date);
        target.setDate(target.getDate() + step);
        while (dateRestriction(dateKey(target)) && target.getFullYear() <= 9999) {
            target.setDate(target.getDate() + Math.sign(step));
        }
        const key = dateKey(target);
        if (key < today || key > lastDate || target.getFullYear() > 9999) return;
        month = startOfMonth(key);
        if (!loadedMonths.has(key.slice(0, 7))) refreshAvailability(key);
        else renderCalendar(key)?.focus();
    });
    days.addEventListener('focus', () => {
        const active = days.querySelector('[tabindex="0"]');
        describeDateError(active);
        active?.focus();
    });

    dateLabel.hidden = true;
    dateInput.hidden = true;
    days.removeAttribute('aria-describedby');
    new MutationObserver(() => describeDateError()).observe(dateError, { childList: true, characterData: true, subtree: true });
    calendar.append(dateError);
    calendar.hidden = false;
    summary.hidden = false;
    updateSummary();
    refreshAvailability();
    return { target: calendar, focusTarget: days, describedControls: [days] };
}
