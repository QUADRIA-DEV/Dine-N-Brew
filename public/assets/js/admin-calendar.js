import { createAvailabilityManager } from './admin-availability.js';
import { createElement } from './dom.js';
import { dateKey, monthDates, parseDate, startOfMonth } from './calendar-dates.js';
import { createBookingDrawer, enableLiveBookingDrawer } from './admin-booking-drawer.js?v=booking-workspace-2';
import { renderBookingStatusStrip } from './admin-booking-list.js';

const calendar = document.querySelector('.admin-calendar');
const bookingList = document.querySelector('[data-admin-bookings-list]');
const url = new URL(window.location.href);
const signInMessage = 'Your admin session has ended. Sign in to view booking requests.';
const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
const dayFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
const shortDate = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric' });
const weekDayFormat = new Intl.DateTimeFormat('en-PH', { weekday: 'short', day: 'numeric' });
const manilaDate = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
});

if (calendar && bookingList) {
    const calendarView = url.searchParams.get('view') === 'calendar';
    const activeView = calendarView ? calendar : bookingList;
    const drawer = createBookingDrawer();
    if (drawer) enableLiveBookingDrawer(activeView, drawer);
    if (calendarView) {
        initializeCalendar(calendar, bookingList);
    } else {
        const strip = bookingList.querySelector('[data-booking-status-strip]');
        if (strip) {
            const statuses = [...bookingList.querySelectorAll('[data-calendar-booking]')].map(row => row.dataset.calendarStatus);
            renderBookingStatusStrip(strip, statuses, bookingList.querySelector('#status'));
        }
    }
}

function initializeCalendar(root, list) {
    const monthTitle = root.querySelector('#admin-calendar-month');
    const monthly = root.querySelector('#admin-calendar-monthly');
    const grid = root.querySelector('#admin-calendar-grid');
    const mini = root.querySelector('#admin-calendar-mini');
    const selectedDay = root.querySelector('#admin-calendar-selected-day');
    const agenda = root.querySelector('#admin-calendar-agenda');
    const range = root.querySelector('#admin-calendar-range');
    const rangeTitle = root.querySelector('#admin-calendar-range-title');
    const rangeButtons = [...root.querySelectorAll('[data-calendar-range-step]')];
    const filter = root.querySelector('#admin-calendar-filter');
    const results = root.querySelector('#admin-calendar-results');
    const feedback = root.querySelector('#admin-calendar-feedback');
    const message = root.querySelector('#admin-calendar-message');
    const retry = root.querySelector('[data-calendar-retry]');
    const signIn = root.querySelector('[data-calendar-signin]');
    const previous = root.querySelector('[data-calendar-step="-1"]');
    const next = root.querySelector('[data-calendar-step="1"]');
    const todayButton = root.querySelector('[data-calendar-today]');
    const viewButtons = [...root.querySelectorAll('[data-calendar-view]')];
    const navLink = document.querySelector('[data-admin-calendar-link]');
    const controls = [monthTitle, monthly, grid, mini, selectedDay, agenda, range, rangeTitle, filter, results, feedback, message, retry, signIn, previous, next, todayButton];
    if (controls.some(control => !control) || viewButtons.length === 0 || rangeButtons.length !== 2) return;

    const today = () => manilaDate.format(new Date());
    const initialMonth = url.searchParams.get('month') ?? '';
    let month = startOfMonth(/^(?!0000)\d{4}-(0[1-9]|1[0-2])$/.test(initialMonth) ? initialMonth + '-01' : today());
    const initialView = url.searchParams.get('display');
    let view = viewButtons.some(button => button.dataset.calendarView === initialView) ? initialView : 'month';
    let bookings = [];
    const initialDate = url.searchParams.get('date');
    let activeDate = monthDates(month).includes(initialDate) ? initialDate : '';
    let request;
    let loaded = false;
    const availability = createAvailabilityManager(root.querySelector('#admin-availability-panel'), loadMonth);

    const initialStatus = url.searchParams.get('calendar_status');
    if ([...filter.options].some(option => option.value === initialStatus)) filter.value = initialStatus;

    root.hidden = false;
    list.hidden = true;
    document.title = 'Booking Calendar · Dine N’ Brew';
    navLink?.parentElement.querySelector('[aria-current="page"]')?.removeAttribute('aria-current');
    navLink?.setAttribute('aria-current', 'page');

    function updateUrl() {
        url.searchParams.set('month', dateKey(month).slice(0, 7));
        if (activeDate) url.searchParams.set('date', activeDate);
        else url.searchParams.delete('date');
        if (view !== 'month') url.searchParams.set('display', view);
        else url.searchParams.delete('display');
        if (filter.value) url.searchParams.set('calendar_status', filter.value);
        else url.searchParams.delete('calendar_status');
        history.replaceState(history.state, '', url);
    }

    function showMessage(text = '', action = '') {
        message.textContent = text;
        feedback.hidden = !text;
        retry.hidden = action !== 'retry';
        signIn.hidden = action !== 'signin';
    }

    function updatePeriod() {
        const monthKey = dateKey(month).slice(0, 7);
        monthTitle.textContent = monthFormat.format(month);
        previous.disabled = monthKey === '0001-01';
        next.disabled = monthKey === '9999-12';
        updateUrl();
    }

    function updateView() {
        monthly.hidden = view !== 'month';
        agenda.hidden = view === 'month';
        range.hidden = !loaded || (view !== 'week' && view !== 'day');
        for (const button of viewButtons) {
            button.setAttribute('aria-pressed', String(button.dataset.calendarView === view));
        }
    }

    function render() {
        if (!loaded) return;
        const visibleBookings = filter.value ? bookings.filter(booking => booking.status === filter.value) : bookings;
        const byDate = new Map();
        for (const booking of visibleBookings) {
            if (!byDate.has(booking.date)) byDate.set(booking.date, []);
            byDate.get(booking.date).push(booking);
        }

        const dates = monthDates(month);
        const currentDate = today();
        if (!dates.includes(activeDate)) {
            activeDate = dates.includes(currentDate) ? currentDate : byDate.keys().next().value ?? dates[0];
        }

        grid.replaceChildren();
        mini.replaceChildren();
        agenda.replaceChildren();
        selectedDay.replaceChildren();
        updateView();
        renderMiniCalendar(mini, month, dates, byDate, activeDate, currentDate);
        selectedDay.hidden = view === 'day';
        if (view !== 'day') selectedDay.append(dayAgenda(activeDate, byDate.get(activeDate) ?? [], 'Selected date'));

        if (view === 'month') {
            renderMonth(grid, month, dates, byDate, activeDate, currentDate);
        } else if (view === 'agenda') {
            for (const [day, entries] of byDate) agenda.append(dayAgenda(day, entries));
        } else {
            renderRange(dates, byDate);
        }

        availability.select(activeDate);
        availability.decorate(root);
        const status = filter.selectedOptions[0].textContent.toLowerCase();
        const requestLabel = filter.value ? status + ' booking requests' : 'booking requests';
        showMessage(!visibleBookings.length && (view === 'agenda' || view === 'month')
            ? 'No ' + requestLabel + ' for ' + monthTitle.textContent + '.' : '');
    }

    function renderRange(dates, byDate) {
        const displayed = view === 'week' ? weekWithinMonth(dates, activeDate) : [activeDate];
        const first = displayed[0];
        const last = displayed.at(-1);
        const rangeName = view === 'week' ? 'week' : 'day';
        rangeTitle.textContent = view === 'week'
            ? (first === last ? shortDate.format(parseDate(first)) : shortDate.formatRange(parseDate(first), parseDate(last)))
            : dayFormat.format(parseDate(first));
        for (const button of rangeButtons) {
            const previousRange = button.dataset.calendarRangeStep === '-1';
            button.setAttribute('aria-label', (previousRange ? 'Previous ' : 'Next ') + rangeName);
            button.disabled = previousRange ? first === '0001-01-01' : last === '9999-12-31';
        }
        if (view === 'day') {
            agenda.append(dayAgenda(first, byDate.get(first) ?? []));
            return;
        }
        const week = createElement('div', 'admin-calendar-week');
        week.style.setProperty('--admin-week-days', displayed.length);
        for (const day of displayed) {
            const entries = byDate.get(day) ?? [];
            const section = dayAgenda(day, entries);
            const date = parseDate(day);
            section.querySelector('h3').replaceChildren(dayButton(
                day, weekDayFormat.format(date), dayFormat.format(date), entries.length, activeDate, today(), 'admin-calendar-week-day',
            ));
            if (!entries.length) section.querySelector('p').textContent = 'No requests';
            section.classList.toggle('admin-calendar-period-active', day === activeDate);
            week.append(section);
        }
        agenda.append(week);
    }

    async function loadMonth() {
        request?.abort();
        const pending = new AbortController();
        request = pending;
        loaded = false;
        bookings = [];
        grid.replaceChildren();
        mini.replaceChildren();
        agenda.replaceChildren();
        selectedDay.replaceChildren();
        results.setAttribute('aria-busy', 'true');
        updateView();
        showMessage('Loading booking requests…');
        updatePeriod();

        try {
            await availability.load(dateKey(month).slice(0, 7), pending.signal);
            const entries = [];
            const dates = monthDates(month);
            for (let index = 0; index < dates.length; index += 6) {
                const batch = dates.slice(index, index + 6);
                const days = await Promise.all(batch.map(date => fetchBookingDay(date, pending.signal)));
                for (const day of days) entries.push(...day);
            }
            if (pending.signal.aborted) return;
            bookings = entries;
            loaded = true;
            render();
        } catch (error) {
            if (pending.signal.aborted) return;
            pending.abort();
            if (error.status === 401 || error.message === signInMessage) showMessage(signInMessage, 'signin');
            else showMessage('Booking requests could not be loaded for this period.', 'retry');
        } finally {
            if (request === pending) results.setAttribute('aria-busy', 'false');
        }
    }

    function changeMonth(step) {
        month.setMonth(month.getMonth() + step);
        activeDate = '';
        loadMonth();
    }

    previous.addEventListener('click', () => changeMonth(-1));
    next.addEventListener('click', () => changeMonth(1));
    function goToDate(nextDate) {
        const nextMonth = startOfMonth(nextDate);
        activeDate = nextDate;
        if (dateKey(month) === dateKey(nextMonth) && loaded) {
            updateUrl();
            render();
            return;
        }
        month = nextMonth;
        loadMonth();
    }

    todayButton.addEventListener('click', () => goToDate(today()));
    range.addEventListener('click', event => {
        const control = event.target.closest('[data-calendar-range-step]');
        if (!control || !loaded || !activeDate) return;
        const step = Number(control.dataset.calendarRangeStep);
        const days = view === 'week' ? weekWithinMonth(monthDates(month), activeDate) : [activeDate];
        const edge = parseDate(step === -1 ? days[0] : days.at(-1));
        edge.setDate(edge.getDate() + step);
        goToDate(dateKey(edge));
    });
    for (const button of viewButtons) {
        button.addEventListener('click', () => {
            view = button.dataset.calendarView;
            updateView();
            updateUrl();
            render();
        });
    }
    filter.addEventListener('change', () => {
        updateUrl();
        render();
    });

    function selectCalendarDay(event) {
        const button = event.target.closest('[data-calendar-day]');
        if (!button) return;
        activeDate = button.dataset.calendarDay;
        availability.select(activeDate);
        if (view === 'week' || view === 'day') {
            const source = mini.contains(button) ? mini : agenda;
            updateUrl();
            render();
            source.querySelector(`[data-calendar-day="${activeDate}"]`)?.focus({ preventScroll: true });
            return;
        }
        for (const group of [grid, mini]) {
            for (const dateButton of group.querySelectorAll('[data-calendar-day]')) {
                dateButton.setAttribute('aria-pressed', String(dateButton.dataset.calendarDay === activeDate));
            }
        }
        grid.querySelector('[data-active]')?.removeAttribute('data-active');
        grid.querySelector(`[data-calendar-cell="${activeDate}"]`)?.setAttribute('data-active', '');
        const entries = bookings.filter(booking => booking.date === activeDate && (!filter.value || booking.status === filter.value));
        selectedDay.replaceChildren(dayAgenda(activeDate, entries, 'Selected date'));
        selectedDay.hidden = false;
        availability.decorate(root);
        updateUrl();
    }

    mini.addEventListener('click', selectCalendarDay);
    agenda.addEventListener('click', selectCalendarDay);
    grid.addEventListener('click', event => {
        const more = event.target.closest('[data-calendar-more]');
        if (more) {
            const date = more.dataset.calendarMore;
            activeDate = date;
            view = 'agenda';
            updateView();
            updateUrl();
            render();
            const section = agenda.querySelector('[data-calendar-agenda-day="' + date + '"]');
            section?.focus({ preventScroll: true });
            section?.scrollIntoView({ block: 'start' });
            return;
        }
        selectCalendarDay(event);
    });
    retry.addEventListener('click', loadMonth);
    window.addEventListener('pageshow', event => {
        if (event.persisted) loadMonth();
    });

    updateView();
    loadMonth();
}

async function fetchBookingDay(date, signal) {
    let pageUrl = new URL('bookings.php', window.location.href);
    pageUrl.searchParams.set('preferred_date', date);
    const bookings = new Map();
    const visited = new Set();

    while (pageUrl) {
        if (visited.has(pageUrl.href)) throw new Error('Unexpected booking pagination.');
        visited.add(pageUrl.href);
        const response = await fetch(pageUrl, { signal, cache: 'no-store' });
        if (response.redirected && new URL(response.url).pathname.endsWith('/login.php')) throw new Error(signInMessage);
        if (!response.ok) throw new Error('Could not read booking requests.');
        const document = new DOMParser().parseFromString(await response.text(), 'text/html');
        const list = document.querySelector('[data-admin-bookings-list]');
        if (!list) throw new Error('Booking list was missing from the response.');

        for (const row of list.querySelectorAll('[data-calendar-booking]')) {
            const time = row.querySelector('[data-calendar-time]');
            const badge = row.querySelector('.admin-badge');
            const href = row.querySelector('[data-calendar-booking-link]')?.getAttribute('href');
            const name = row.querySelector('[data-calendar-name]')?.textContent.trim();
            if (!time || !badge || !href || !name || row.dataset.calendarDate !== date) continue;
            const status = row.dataset.calendarStatus === 'Declined' ? 'Rejected' : row.dataset.calendarStatus;
            bookings.set(href, {
                date,
                name,
                href,
                status,
                time: time.dateTime,
                timeLabel: time.textContent.trim(),
                statusLabel: badge.textContent.trim(),
                badgeClass: badge.className,
            });
        }

        const next = list.querySelector('a[rel="next"]')?.getAttribute('href');
        pageUrl = next ? new URL(next, pageUrl) : null;
    }
    return [...bookings.values()].sort((first, second) =>
        first.time.localeCompare(second.time) || first.name.localeCompare(second.name));
}

function renderMonth(grid, month, dates, byDate, activeDate, today) {
    const offset = month.getDay();
    const visiblePerDay = 3;
    for (let index = 0; index < offset; index += 1) grid.append(calendarBlank());
    for (const date of dates) {
        const entries = byDate.get(date) ?? [];
        const preferredDate = parseDate(date);
        const number = String(preferredDate.getDate());
        const label = dayFormat.format(preferredDate);
        const cell = createElement('div', 'admin-calendar-day');
        cell.dataset.calendarCell = date;
        cell.toggleAttribute('data-active', date === activeDate);
        const desktop = createElement('div', 'admin-calendar-day-desktop d-none d-xl-block');
        desktop.setAttribute('role', 'group');
        desktop.setAttribute('aria-label', label);
        const day = dayButton(date, number, label, entries.length, activeDate, today, 'admin-calendar-desktop-day');
        desktop.append(day);
        if (entries.length) desktop.append(bookingEntries(entries.slice(0, visiblePerDay), 'mt-2'));
        if (entries.length > visiblePerDay) {
            const more = createElement('button', 'admin-calendar-more admin-text-link mt-2', '+' + (entries.length - visiblePerDay) + ' more');
            more.type = 'button';
            more.dataset.calendarMore = date;
            more.setAttribute('aria-label', 'View all ' + entries.length + ' booking requests for ' + label);
            desktop.append(more);
        }

        const button = dayButton(date, number, label, entries.length, activeDate, today, 'admin-calendar-day-button d-flex d-xl-none');
        if (entries.length) button.append(createElement('span', 'admin-calendar-day-count', String(entries.length)));
        cell.append(desktop, button);
        grid.append(cell);
    }
    const blanks = (7 - (offset + dates.length) % 7) % 7;
    for (let index = 0; index < blanks; index += 1) grid.append(calendarBlank());
}

function weekWithinMonth(dates, activeDate) {
    const index = dates.indexOf(activeDate);
    const weekday = parseDate(activeDate).getDay();
    return dates.slice(Math.max(0, index - weekday), index + 7 - weekday);
}

function renderMiniCalendar(mini, month, dates, byDate, activeDate, today) {
    for (let index = 0; index < month.getDay(); index += 1) mini.append(calendarBlank());
    for (const date of dates) {
        const day = parseDate(date);
        const entries = byDate.get(date)?.length ?? 0;
        const button = dayButton(date, String(day.getDate()), dayFormat.format(day), entries, activeDate, today, 'admin-calendar-mini-day');
        button.toggleAttribute('data-has-bookings', entries > 0);
        mini.append(button);
    }
}

function dayButton(date, number, label, count, activeDate, today, classes) {
    const button = createElement('button', classes);
    button.type = 'button';
    button.dataset.calendarDay = date;
    button.setAttribute('aria-pressed', String(date === activeDate));
    button.setAttribute('aria-label', label + ', ' + count + (count === 1 ? ' booking request' : ' booking requests'));
    if (date === today) button.setAttribute('aria-current', 'date');
    button.append(createElement('span', 'admin-calendar-day-number', number));
    return button;
}

function calendarBlank() {
    const blank = createElement('span', 'admin-calendar-blank');
    blank.setAttribute('aria-hidden', 'true');
    return blank;
}

function dayAgenda(date, bookings, title) {
    const section = createElement('section', 'admin-panel admin-agenda-panel');
    section.dataset.calendarAgendaDay = date;
    section.tabIndex = -1;
    const formatted = dayFormat.format(parseDate(date));
    section.append(createElement('h3', 'admin-subtitle mb-2', title ?? formatted));
    if (title) section.append(createElement('p', 'admin-calendar-selected-label mb-3', formatted));
    if (bookings.length) section.append(bookingEntries(bookings));
    else section.append(createElement('p', 'admin-muted', 'No matching booking requests for this date.'));
    return section;
}

function bookingEntries(bookings, classes = '') {
    const list = createElement('ul', 'list-unstyled d-grid gap-2 mb-0 ' + classes);
    for (const booking of bookings) {
        const entry = createElement('li');
        const link = createElement('a', 'admin-calendar-event');
        link.dataset.status = booking.status;
        link.href = booking.href;
        link.dataset.calendarBookingLink = '';
        link.setAttribute('aria-haspopup', 'dialog');
        const time = createElement('time', 'admin-calendar-event-time', booking.timeLabel);
        time.dateTime = booking.time;
        link.append(
            createElement('span', 'admin-calendar-event-name', booking.name),
            time,
            createElement('span', booking.badgeClass, booking.statusLabel),
        );
        entry.append(link);
        list.append(entry);
    }
    return list;
}
