import { createDetailDrawer } from './admin-detail-drawer.js';
import { renderAuditChanges } from './admin-audit-changes.js';

const filters = document.querySelector('#audit-filters');
const fields = filters.querySelector('fieldset');
const reference = document.querySelector('#audit-reference');
const action = document.querySelector('#audit-action');
const fromDate = document.querySelector('#audit-from');
const toDate = document.querySelector('#audit-to');
const status = document.querySelector('#audit-status');
const resultsCount = document.querySelector('#audit-results-count');
const results = document.querySelector('#audit-results');
const rows = results.querySelector('tbody');
const cards = document.querySelector('#audit-cards');
const cardTemplate = document.querySelector('#audit-card-template');
const details = document.querySelector('#audit-details');
const drawer = createDetailDrawer(details);
const detailFields = details.querySelectorAll('[data-audit-field]');
const changeComparison = details.querySelector('#audit-change-comparison');
const displayTime = new Intl.DateTimeFormat('en-PH', {
    timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short',
});
const filterDate = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
});
const changeFields = new Set(['old_values', 'new_values']);
let logs = [];
let loadVersion = 0;

export async function loadAuditLogs(readLogs) {
    const version = ++loadVersion;
    fields.disabled = true;
    results.setAttribute('aria-busy', 'true');
    showStatus('Loading audit logs…');

    try {
        const records = await readLogs();
        if (version !== loadVersion) return;
        if (!Array.isArray(records) || records.some(record => !record || typeof record !== 'object' || Array.isArray(record))) {
            throw new TypeError('Expected an array of audit log records.');
        }

        logs = records.map(record => ({
            ...record,
            action_at: parseTimestamp(record.action_at),
            old_values: parseChange(record.old_values),
            new_values: parseChange(record.new_values),
        }));
        const selectedAction = action.value;
        const actions = new Set(logs.map(log => log.action).filter(value => typeof value === 'string' && value.trim()));
        action.replaceChildren(new Option('All actions', ''));
        for (const value of [...actions].sort((a, b) => actionLabel(a).localeCompare(actionLabel(b)))) {
            action.add(new Option(actionLabel(value), value));
        }
        action.value = actions.has(selectedAction) ? selectedAction : '';
        fields.disabled = logs.length === 0;
        renderResults();
    } catch {
        if (version === loadVersion) showStatus('Audit logs could not be loaded.');
    } finally {
        if (version === loadVersion) results.setAttribute('aria-busy', 'false');
    }
}

loadAuditLogs(async () => {
    const response = await fetch('../api/get_audit_logs.php', { cache: 'no-store' });
    if (!response.ok) throw new Error('Could not read audit logs.');
    return response.json();
});

filters.addEventListener('submit', event => {
    event.preventDefault();
    if (!fields.disabled) renderResults();
});

function validateDateRange() {
    const invalid = fromDate.value && toDate.value && fromDate.value > toDate.value;
    toDate.setCustomValidity(invalid ? 'Choose an end date on or after the start date.' : '');
}

fromDate.addEventListener('input', validateDateRange);
toDate.addEventListener('input', validateDateRange);
document.querySelector('#audit-reset').addEventListener('click', () => {
    filters.reset();
    validateDateRange();
    renderResults();
});

function showStatus(message, hasRows = false) {
    status.textContent = message;
    status.classList.toggle('visually-hidden', hasRows);
    results.hidden = !hasRows;
    if (!hasRows) resultsCount.textContent = 'Philippine time';
}

function renderResults() {
    const query = reference.value.trim().toLowerCase();
    const selectedAction = action.value;
    const from = fromDate.value;
    const to = toDate.value;
    const filtered = logs.filter(log => {
        const bookingReference = String(log.booking_reference ?? '').toLowerCase();
        if (!bookingReference.includes(query) || (selectedAction && log.action !== selectedAction)) return false;
        if (!from && !to) return true;
        if (!log.action_at) return false;
        const date = filterDate.format(log.action_at);
        return (!from || date >= from) && (!to || date <= to);
    });

    rows.replaceChildren(...filtered.map(logRow));
    cards.replaceChildren(...filtered.map(logCard));
    if (filtered.length) {
        resultsCount.textContent = `${filtered.length} of ${logs.length} logs · Philippine time`;
        showStatus(`${filtered.length} audit ${filtered.length === 1 ? 'log' : 'logs'} found.`, true);
    } else {
        showStatus(logs.length ? 'No audit logs match these filters.' : 'No audit logs have been recorded yet.');
    }
}

function parseTimestamp(value) {
    if (typeof value !== 'string' || !/T.+(?:Z|[+-]\d{2}:\d{2})$/i.test(value)) return null;
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
}

function parseChange(value) {
    if (typeof value !== 'string') return value;
    try {
        return JSON.parse(value);
    } catch {
        return value;
    }
}

function actionLabel(value) {
    if (typeof value !== 'string' || !value.trim()) return '—';
    const label = value.trim().replace(/[_-]+/g, ' ');
    return label === label.toUpperCase()
        ? label.toLowerCase().replace(/\b\w/g, letter => letter.toUpperCase())
        : label.charAt(0).toUpperCase() + label.slice(1);
}

function changeSummary(value) {
    if (value === undefined) return '—';
    if (value === null) return 'None';
    if (typeof value !== 'object') return 'Available';
    const count = Object.keys(value).length;
    if (!count) return 'None';
    const unit = Array.isArray(value) ? 'item' : 'field';
    return `${count} ${unit}${count === 1 ? '' : 's'}`;
}

function summaryContent(field, value) {
    return changeFields.has(field) ? changeSummary(value) : fieldContent(field, value);
}

function fieldContent(field, value) {
    if (field === 'action_at' && value) {
        const time = document.createElement('time');
        time.dateTime = value.toISOString();
        time.textContent = displayTime.format(value);
        return time;
    }
    if (field === 'action' && typeof value === 'string' && value.trim()) {
        const badge = document.createElement('span');
        badge.className = 'admin-badge admin-audit-action';
        badge.dataset.action = value;
        badge.textContent = actionLabel(value);
        return badge;
    }
    return value == null || value === '' ? '—' : String(value);
}

function logRow(log) {
    const row = document.createElement('tr');
    const id = document.createElement('th');
    id.scope = 'row';
    id.className = 'admin-reference';
    id.append(fieldContent('audit_id', log.audit_id));
    row.append(id);
    for (const field of ['booking_reference', 'admin_id', 'action', 'old_values', 'new_values', 'action_at']) {
        const cell = row.insertCell();
        if (changeFields.has(field)) cell.className = 'admin-table-note';
        if (field === 'booking_reference') cell.className = 'fw-semibold';
        cell.append(summaryContent(field, log[field]));
    }

    row.insertCell().append(detailsButton(log));
    return row;
}

function logCard(log) {
    const card = cardTemplate.content.cloneNode(true);
    for (const element of card.querySelectorAll('[data-audit-field]')) {
        const field = element.dataset.auditField;
        element.append(summaryContent(field, log[field]));
    }
    card.querySelector('.admin-list-card-actions').append(detailsButton(log));
    return card;
}

function detailsButton(log) {
    const button = document.createElement('button');
    button.className = 'btn btn-sm admin-secondary';
    button.type = 'button';
    button.textContent = 'View Details';
    button.setAttribute('aria-haspopup', 'dialog');
    if (log.audit_id != null) button.setAttribute('aria-label', `View Details for log ${log.audit_id}`);
    button.addEventListener('click', () => openDetails(log, button));
    return button;
}

function openDetails(log, trigger) {
    if (!drawer) return;
    for (const element of detailFields) {
        const field = element.dataset.auditField;
        element.replaceChildren(fieldContent(field, log[field]));
    }
    changeComparison.replaceChildren(renderAuditChanges(log.old_values, log.new_values));
    drawer.title.textContent = log.audit_id == null ? 'Audit log details' : `Audit log #${log.audit_id}`;
    drawer.show(trigger);
}
