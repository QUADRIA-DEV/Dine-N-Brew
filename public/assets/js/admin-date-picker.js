import { dateKey, monthDates, parseDate, startOfMonth } from './calendar-dates.js';

const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
const dateFormat = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });
const parts = Object.fromEntries(new Intl.DateTimeFormat('en', {
    timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
}).formatToParts(new Date()).map(part => [part.type, part.value]));
const today = `${parts.year}-${parts.month}-${parts.day}`;
const icon = paths => `<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">${paths}</svg>`;

export function enhanceAdminDatePickers(root = document) {
    if (!('showPopover' in HTMLElement.prototype)) return;
    root.querySelectorAll('input[type="date"]').forEach(input => {
        if (!input.closest('.admin-date-field')) enhanceDateField(input);
    });
}

if (document.body.classList.contains('admin-body')) enhanceAdminDatePickers();

function enhanceDateField(input) {
    const field = document.createElement('div');
    field.className = 'admin-date-field';
    input.before(field);
    field.append(input);
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'admin-date-trigger';
    trigger.innerHTML = icon('<path d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="2"/>');
    const label = input.labels?.[0]?.textContent.trim() || 'date';
    trigger.setAttribute('aria-label', 'Choose ' + label);
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    const picker = document.createElement('div');
    picker.className = 'admin-date-picker';
    picker.id = input.id + '-picker';
    picker.popover = 'auto';
    picker.setAttribute('role', 'dialog');
    picker.setAttribute('aria-label', 'Choose ' + label);
    trigger.setAttribute('aria-controls', picker.id);
    picker.innerHTML = `<div class="calendar-toolbar">
        <button class="calendar-nav" type="button" data-step="-1" aria-label="Previous month">${icon('<path d="m15 18-6-6 6-6"/>')}</button>
        <h3 aria-live="polite"></h3>
        <button class="calendar-nav" type="button" data-step="1" aria-label="Next month">${icon('<path d="m9 18 6-6-6-6"/>')}</button>
        </div><div class="calendar-weekdays" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
        <div class="calendar-days"></div><div class="admin-date-picker-footer"><button class="btn admin-secondary btn-sm" type="button" data-today>Today</button><button class="btn admin-secondary btn-sm" type="button" data-clear>Clear</button></div>`;
    field.append(trigger, picker);
    const days = picker.querySelector('.calendar-days');
    let month;
    const minimum = () => input.min || '0001-01-01';
    const maximum = () => input.max || '9999-12-31';
    const allowed = key => key >= minimum() && key <= maximum();

    function position() {
        const rect = input.getBoundingClientRect();
        picker.style.left = Math.max(8, Math.min(rect.left, innerWidth - picker.offsetWidth - 8)) + 'px';
        picker.style.top = Math.max(8, Math.min(rect.bottom + 4, innerHeight - picker.offsetHeight - 8)) + 'px';
    }
    function render(focusKey) {
        picker.querySelector('h3').textContent = monthFormat.format(month);
        const keys = monthDates(month);
        const active = focusKey || (keys.includes(input.value) && allowed(input.value) ? input.value : keys.includes(today) && allowed(today) ? today : keys.find(allowed));
        days.replaceChildren();
        for (let index = 0; index < month.getDay(); index++) days.append(document.createElement('span'));
        for (const key of keys) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'calendar-day';
            button.textContent = String(Number(key.slice(8)));
            button.dataset.date = key;
            button.disabled = !allowed(key);
            button.tabIndex = key === active ? 0 : -1;
            button.setAttribute('aria-label', dateFormat.format(parseDate(key)));
            button.setAttribute('aria-pressed', String(key === input.value));
            if (key === today) button.setAttribute('aria-current', 'date');
            days.append(button);
        }
        const key = dateKey(month).slice(0, 7);
        picker.querySelector('[data-step="-1"]').disabled = key <= minimum().slice(0, 7);
        picker.querySelector('[data-step="1"]').disabled = key >= maximum().slice(0, 7);
        picker.querySelector('[data-today]').disabled = !allowed(today);
        position();
        if (focusKey) days.querySelector(`[data-date="${focusKey}"]`)?.focus();
    }
    function open() {
        if (input.matches(':disabled') || input.readOnly) return;
        const initial = input.value && allowed(input.value) ? input.value : allowed(today) ? today : minimum();
        month = startOfMonth(initial);
        picker.showPopover();
        trigger.setAttribute('aria-expanded', 'true');
        render();
        days.querySelector('[tabindex="0"]')?.focus();
    }
    function choose(value) {
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        picker.hidePopover();
        input.focus();
    }
    trigger.addEventListener('click', () => {
        if (picker.matches(':popover-open')) picker.hidePopover();
        else open();
    });
    input.addEventListener('click', event => { event.preventDefault(); open(); });
    input.addEventListener('keydown', event => {
        if ((event.altKey && event.key === 'ArrowDown') || event.key === 'Enter') {
            event.preventDefault();
            open();
        }
    });
    function repositionOnScroll(event) {
        if (!picker.contains(event.target)) position();
    }
    picker.addEventListener('toggle', event => {
        const open = event.newState === 'open';
        trigger.setAttribute('aria-expanded', String(open));
        if (open) {
            window.addEventListener('resize', position);
            window.addEventListener('scroll', repositionOnScroll, true);
        } else {
            window.removeEventListener('resize', position);
            window.removeEventListener('scroll', repositionOnScroll, true);
        }
    });
    picker.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || button.disabled) return;
        if (button.dataset.date) choose(button.dataset.date);
        else if (button.hasAttribute('data-clear')) choose('');
        else if (button.hasAttribute('data-today')) choose(today);
        else if (button.dataset.step) {
            month.setMonth(month.getMonth() + Number(button.dataset.step));
            render();
        }
    });
    picker.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            picker.hidePopover();
            trigger.focus();
            return;
        }
        const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        if (!event.target.dataset.date || !(event.key in steps)) return;
        event.preventDefault();
        const date = parseDate(event.target.dataset.date);
        date.setDate(date.getDate() + steps[event.key]);
        const key = dateKey(date);
        if (allowed(key)) { month = startOfMonth(key); render(key); }
    });
}
