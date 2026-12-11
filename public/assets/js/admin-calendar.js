import { dateKey, daysInMonth, parseDate, startOfMonth } from './calendar-dates.js';

const calendar = document.querySelector('.admin-calendar');
const bookingList = document.querySelector('[data-admin-bookings-list]');
const url = new URL(window.location.href);
const signInMessage = 'Your admin session has ended. Sign in to view booking requests.';
const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
const dayFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
const manilaDate = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
});

if (calendar && bookingList && url.searchParams.get('view') === 'calendar') {
    initializeCalendar(calendar, bookingList);
}

function initializeCalendar(root, list) {
    const monthTitle = root.querySelector('#admin-calendar-month');
    const monthly = root.querySelector('#admin-calendar-monthly');
    const grid = root.querySelector('#admin-calendar-grid');
    const selectedDay = root.querySelector('#admin-calendar-selected-day');
    const agenda = root.querySelector('#admin-calendar-agenda');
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
    const controls = [monthTitle, monthly, grid, selectedDay, agenda, filter, results, feedback, message, retry, signIn, previous, next, todayButton];
    if (controls.some(control => !control) || viewButtons.length === 0) return;

    const today = () => manilaDate.format(new Date());
    const initialMonth = url.searchParams.get('month') ?? '';
    let month = startOfMonth(/^(?!0000)\d{4}-(0[1-9]|1[0-2])$/.test(initialMonth) ? initialMonth + '-01' : today());
    let view = url.searchParams.get('display') === 'agenda' ? 'agenda' : 'month';
    let bookings = [];
    let activeDate = '';
    let request;
    let loaded = false;

    const initialStatus = url.searchParams.get('calendar_status');
    if ([...filter.options].some(option => option.value === initialStatus)) filter.value = initialStatus;

    root.hidden = false;
    list.hidden = true;
    document.title = 'Booking Calendar · Dine N’ Brew';
    navLink?.parentElement.querySelector('[aria-current="page"]')?.removeAttribute('aria-current');
    navLink?.setAttribute('aria-current', 'page');

    function updateUrl() {
        url.searchParams.set('month', dateKey(month).slice(0, 7));
        if (view === 'agenda') url.searchParams.set('display', view);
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
        const showAgenda = view === 'agenda';
        monthly.hidden = showAgenda;
        agenda.hidden = !showAgenda;
        for (const button of viewButtons) {
            const isSelected = button.dataset.calendarView === view;
            button.setAttribute('aria-pressed', String(isSelected));
            button.classList.toggle('admin-primary', isSelected);
            button.classList.toggle('admin-secondary', !isSelected);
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
        agenda.replaceChildren();
        selectedDay.replaceChildren();
        if (view === 'month') {
            renderMonth(grid, month, dates, byDate, activeDate, currentDate);
            selectedDay.replaceChildren(dayAgenda(activeDate, byDate.get(activeDate) ?? []));
            selectedDay.hidden = !visibleBookings.length;
        } else {
            for (const [day, entries] of byDate) agenda.append(dayAgenda(day, entries));
        }

        const status = filter.selectedOptions[0].textContent.toLowerCase();
        const requestLabel = filter.value ? status + ' booking requests' : 'booking requests';
        showMessage(visibleBookings.length ? '' : 'No ' + requestLabel + ' for ' + monthTitle.textContent + '.');
    }

    async function loadMonth() {
        request?.abort();
        const pending = new AbortController();
        request = pending;
        loaded = false;
        bookings = [];
        grid.replaceChildren();
        agenda.replaceChildren();
        selectedDay.replaceChildren();
        results.setAttribute('aria-busy', 'true');
        showMessage('Loading booking requests…');
        updatePeriod();

        try {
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
            if (error.message === signInMessage) showMessage(signInMessage, 'signin');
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
    todayButton.addEventListener('click', () => {
        const nextDate = today();
        const nextMonth = startOfMonth(nextDate);
        activeDate = nextDate;
        if (dateKey(month) === dateKey(nextMonth) && loaded) {
            render();
            return;
        }
        month = nextMonth;
        loadMonth();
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
    grid.addEventListener('click', event => {
        const more = event.target.closest('[data-calendar-more]');
        if (more) {
            const date = more.dataset.calendarMore;
            view = 'agenda';
            updateView();
            updateUrl();
            render();
            const section = agenda.querySelector('[data-calendar-agenda-day="' + date + '"]');
            section?.focus({ preventScroll: true });
            section?.scrollIntoView({ block: 'start' });
            return;
        }
        const button = event.target.closest('[data-calendar-day]');
        if (!button) return;
        activeDate = button.dataset.calendarDay;
        grid.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed', 'false');
        button.setAttribute('aria-pressed', 'true');
        const entries = bookings.filter(booking => booking.date === activeDate && (!filter.value || booking.status === filter.value));
        selectedDay.replaceChildren(dayAgenda(activeDate, entries));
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

function monthDates(month) {
    return Array.from({ length: daysInMonth(month) }, (_, index) => {
        const date = new Date(month);
        date.setDate(index + 1);
        return dateKey(date);
    });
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
        const cell = element('div', 'admin-calendar-day');
        const desktop = element('div', 'admin-calendar-day-desktop d-none d-xl-block');
        desktop.setAttribute('role', 'group');
        desktop.setAttribute('aria-label', label);
        const day = element('time', 'admin-calendar-day-number', number);
        day.dateTime = date;
        if (date === today) day.setAttribute('aria-current', 'date');
        desktop.append(day);
        if (entries.length) desktop.append(bookingEntries(entries.slice(0, visiblePerDay), 'mt-2'));
        if (entries.length > visiblePerDay) {
            const more = element('button', 'admin-calendar-more admin-text-link mt-2', '+' + (entries.length - visiblePerDay) + ' more');
            more.type = 'button';
            more.dataset.calendarMore = date;
            more.setAttribute('aria-label', 'View all ' + entries.length + ' booking requests for ' + label);
            desktop.append(more);
        }

        const button = element('button', 'admin-calendar-day-button d-flex d-xl-none');
        button.type = 'button';
        button.dataset.calendarDay = date;
        button.setAttribute('aria-pressed', String(date === activeDate));
        button.setAttribute('aria-label', label + ', ' + entries.length + (entries.length === 1 ? ' booking request' : ' booking requests'));
        if (date === today) button.setAttribute('aria-current', 'date');
        button.append(element('span', 'admin-calendar-day-number', number));
        if (entries.length) button.append(element('span', 'admin-calendar-day-count', String(entries.length)));
        cell.append(desktop, button);
        grid.append(cell);
    }
    const blanks = (7 - (offset + dates.length) % 7) % 7;
    for (let index = 0; index < blanks; index += 1) grid.append(calendarBlank());
}

function calendarBlank() {
    const blank = element('span', 'admin-calendar-blank');
    blank.setAttribute('aria-hidden', 'true');
    return blank;
}

function dayAgenda(date, bookings) {
    const section = element('section', 'admin-panel admin-agenda-panel mt-3');
    section.dataset.calendarAgendaDay = date;
    section.tabIndex = -1;
    section.append(element('h3', 'admin-subtitle mb-3', dayFormat.format(parseDate(date))));
    if (bookings.length) section.append(bookingEntries(bookings));
    else section.append(element('p', 'admin-muted', 'No matching booking requests for this date.'));
    return section;
}

function bookingEntries(bookings, classes = '') {
    const list = element('ul', 'list-unstyled d-grid gap-2 mb-0 ' + classes);
    for (const booking of bookings) {
        const entry = element('li');
        const link = element('a', 'admin-calendar-event');
        link.href = booking.href;
        const time = element('time', 'admin-calendar-event-time', booking.timeLabel);
        time.dateTime = booking.time;
        link.append(
            element('span', 'admin-calendar-event-name', booking.name),
            time,
            element('span', booking.badgeClass, booking.statusLabel),
        );
        entry.append(link);
        list.append(entry);
    }
    return list;
}

function element(tag, classes = '', text = '') {
    const node = document.createElement(tag);
    node.className = classes;
    node.textContent = text;
    return node;
}
