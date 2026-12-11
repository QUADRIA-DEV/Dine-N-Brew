const dateInput = document.querySelector('#preferred_date');
const calendar = document.querySelector('#booking-calendar');

if (dateInput && calendar) {
    const dateKey = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const parseDate = (value) => {
        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(0);
        date.setFullYear(year, month - 1, day);
        date.setHours(12, 0, 0, 0);
        return date;
    };
    const today = document.querySelector('#booking-form').dataset.today;
    let month = parseDate(dateInput.value || today);
    month.setDate(1);
    const days = document.querySelector('#calendar-days');
    const previous = document.querySelector('#calendar-previous');
    const next = document.querySelector('#calendar-next');
    const selection = document.querySelector('#calendar-selection');
    const fullDate = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });

    function renderCalendar() {
        document.querySelector('#calendar-month').textContent = month.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' });
        days.replaceChildren();
        previous.disabled = dateKey(month).slice(0, 7) <= today.slice(0, 7) || dateInput.matches(':disabled');
        next.disabled = month.getFullYear() >= 9999 && month.getMonth() === 11 || dateInput.matches(':disabled');
        for (let offset = 0; offset < month.getDay(); offset += 1) {
            days.append(document.createElement('span'));
        }
        const count = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
        for (let day = 1; day <= count; day += 1) {
            const date = new Date(month);
            date.setDate(day);
            const key = dateKey(date);
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = day;
            button.dataset.date = key;
            button.className = 'calendar-day';
            button.disabled = key < today || dateInput.matches(':disabled');
            button.setAttribute('aria-label', fullDate.format(date));
            button.setAttribute('aria-pressed', String(dateInput.value === key));
            if (key === today) button.setAttribute('aria-current', 'date');
            button.addEventListener('click', () => {
                dateInput.value = key;
                dateInput.dispatchEvent(new Event('change', { bubbles: true }));
                days.querySelector(`[data-date="${key}"]`)?.focus();
            });
            days.append(button);
        }
        selection.textContent = dateInput.value ? `Preferred date: ${fullDate.format(parseDate(dateInput.value))}` : 'Choose a preferred date.';
    }

    previous.addEventListener('click', () => { month.setMonth(month.getMonth() - 1); renderCalendar(); });
    next.addEventListener('click', () => { month.setMonth(month.getMonth() + 1); renderCalendar(); });
    dateInput.addEventListener('change', () => {
        if (dateInput.value && dateInput.validity.valid) {
            month = parseDate(dateInput.value);
            month.setDate(1);
        }
        renderCalendar();
    });
    days.addEventListener('keydown', (event) => {
        const changes = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        if (!(event.key in changes) || !event.target.dataset.date) return;
        event.preventDefault();
        const target = parseDate(event.target.dataset.date);
        target.setDate(target.getDate() + changes[event.key]);
        const key = dateKey(target);
        if (key < today || target.getFullYear() > 9999) return;
        month = new Date(target);
        month.setDate(1);
        renderCalendar();
        days.querySelector(`[data-date="${key}"]`)?.focus();
    });
    if (dateInput.closest('fieldset').disabled) {
        calendar.querySelectorAll('button').forEach(button => { button.disabled = true; });
    }
    calendar.hidden = false;
    renderCalendar();
}
