export function enhanceBookingCalendar(form) {
    const dateInput = form.querySelector('#preferred_date');
    const dateLabel = dateInput?.labels?.[0];
    const calendar = form.querySelector('#booking-calendar');
    const days = calendar?.querySelector('#calendar-days');
    const monthLabel = calendar?.querySelector('#calendar-month');
    const previous = calendar?.querySelector('#calendar-previous');
    const next = calendar?.querySelector('#calendar-next');
    const summary = form.querySelector('#schedule-date');
    const selection = summary?.querySelector('#calendar-selection');
    if (!dateInput?.min || !dateInput.max || !dateLabel || !days || !monthLabel || !previous || !next || !selection) return null;

    const today = dateInput.min;
    const lastDate = dateInput.max;
    const firstMonth = today.slice(0, 7);
    const lastMonth = lastDate.slice(0, 7);
    const dateFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
    const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
    const arrowDays = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
    let month = startOfMonth(selectedDate() || today);

    function selectedDate() {
        return dateInput.validity.valid ? dateInput.value : '';
    }

    function renderCalendar(focusDate) {
        const disabled = dateInput.matches(':disabled');
        const monthKey = dateKey(month).slice(0, 7);
        const selected = selectedDate();
        const activeDate = focusDate ?? selected;
        monthLabel.textContent = monthFormat.format(month);
        days.replaceChildren();
        previous.disabled = disabled || monthKey <= firstMonth;
        next.disabled = disabled || monthKey >= lastMonth;

        for (let offset = 0; offset < month.getDay(); offset += 1) {
            const blank = document.createElement('span');
            blank.setAttribute('aria-hidden', 'true');
            days.append(blank);
        }

        const count = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
        let active;
        for (let day = 1; day <= count; day += 1) {
            const date = new Date(month);
            date.setDate(day);
            const key = dateKey(date);
            const isPast = key < today;
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = day;
            button.dataset.date = key;
            button.className = 'calendar-day';
            button.classList.toggle('is-past', isPast);
            button.disabled = disabled || isPast || key > lastDate;
            button.tabIndex = -1;
            const label = dateFormat.format(date);
            button.setAttribute('aria-label', isPast ? label + ', past date' : label);
            if (key === today) button.setAttribute('aria-current', 'date');
            if (!button.disabled) {
                button.setAttribute('aria-pressed', String(key === selected));
                if (!active || key === activeDate) active = button;
            }
            days.append(button);
        }

        if (active) active.tabIndex = 0;
        return active;
    }

    function updateSummary() {
        const selected = selectedDate();
        selection.textContent = selected ? dateFormat.format(parseDate(selected)) : 'Select your preferred date.';
        selection.classList.toggle('has-date', Boolean(selected));
    }

    function changeMonth(direction, button) {
        month.setMonth(month.getMonth() + direction);
        const active = renderCalendar();
        if (button.disabled) (active ?? (direction < 0 ? next : previous)).focus();
    }

    previous.addEventListener('click', () => changeMonth(-1, previous));
    next.addEventListener('click', () => changeMonth(1, next));

    dateInput.addEventListener('input', () => {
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
        days.querySelector('[aria-pressed="true"]')?.focus();
    });

    days.addEventListener('keydown', event => {
        const date = event.target.dataset?.date;
        const step = arrowDays[event.key];
        if (!date || !Number.isInteger(step)) return;
        event.preventDefault();
        const target = parseDate(date);
        target.setDate(target.getDate() + step);
        const key = dateKey(target);
        if (key < today || key > lastDate || target.getFullYear() > 9999) return;
        month = startOfMonth(key);
        renderCalendar(key)?.focus();
    });

    dateLabel.hidden = true;
    dateInput.hidden = true;
    calendar.hidden = false;
    summary.hidden = false;
    updateSummary();
    renderCalendar();
    return { target: summary, focusTarget: days };
}

function parseDate(value) {
    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(0);
    date.setFullYear(year, month - 1, day);
    date.setHours(12, 0, 0, 0);
    return date;
}

function startOfMonth(value) {
    const date = parseDate(value);
    date.setDate(1);
    return date;
}

function dateKey(date) {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return date.getFullYear() + '-' + month + '-' + day;
}
