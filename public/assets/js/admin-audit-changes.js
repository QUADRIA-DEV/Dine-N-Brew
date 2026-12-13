import { createElement } from './dom.js';
import { dateKey, parseDate } from './calendar-dates.js';

const calendarDate = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' });
const statusTones = new Map([
    ['pending', 'pending'],
    ['approved', 'approved'],
    ['confirmed', 'approved'],
    ['declined', 'declined'],
    ['rejected', 'declined'],
    ['completed', 'completed'],
]);

export function renderAuditChanges(previous, updated) {
    const { changes, valuesRecorded } = compareValues(previous, updated);
    if (!changes.length) {
        return createElement('p', 'admin-audit-empty', valuesRecorded
            ? 'No fields changed.'
            : 'No change values were recorded for this action.');
    }

    const comparisons = createElement('div', 'admin-audit-comparisons');
    for (const { field, before, after } of changes) {
        const group = createElement('section', 'admin-audit-comparison');
        const sides = createElement('div', 'admin-audit-sides');
        const arrow = createElement('span', 'admin-audit-transition');
        arrow.setAttribute('aria-hidden', 'true');
        sides.append(
            valueSide('Previous', before, field, 'admin-audit-side-previous'),
            arrow,
            valueSide('Updated', after, field, 'admin-audit-side-updated'),
        );
        group.append(createElement('h4', 'admin-audit-field-label', field ? fieldLabel(field) : 'Value'), sides);
        comparisons.append(group);
    }
    return comparisons;
}

function compareValues(previous, updated) {
    const previousRecord = isRecord(previous) ? previous : null;
    const updatedRecord = isRecord(updated) ? updated : null;
    if ((previousRecord || previous == null) && (updatedRecord || updated == null)) {
        const fields = new Set([...Object.keys(previousRecord ?? {}), ...Object.keys(updatedRecord ?? {})]);
        const changes = [];
        for (const field of fields) {
            const hadPrevious = previousRecord !== null && Object.hasOwn(previousRecord, field);
            const hasUpdated = updatedRecord !== null && Object.hasOwn(updatedRecord, field);
            const before = hadPrevious ? previousRecord[field] : previous === null ? null : undefined;
            const after = hasUpdated ? updatedRecord[field] : updated === null ? null : undefined;
            if (hadPrevious !== hasUpdated || !sameValue(before, after)) changes.push({ field, before, after });
        }
        return { changes, valuesRecorded: fields.size > 0 };
    }

    return {
        changes: sameValue(previous, updated) ? [] : [{ before: previous, after: updated }],
        valuesRecorded: true,
    };
}

function sameValue(previous, updated) {
    if (previous === updated) return true;
    if (Array.isArray(previous) && Array.isArray(updated)) {
        return previous.length === updated.length && previous.every((value, index) => sameValue(value, updated[index]));
    }
    if (!isRecord(previous) || !isRecord(updated)) return false;
    const keys = Object.keys(previous);
    return keys.length === Object.keys(updated).length &&
        keys.every(key => Object.hasOwn(updated, key) && sameValue(previous[key], updated[key]));
}

function isRecord(value) {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

function fieldLabel(field) {
    const words = field.replace(/([a-z\d])([A-Z])/g, '$1 $2').trim().split(/[\s_-]+/).filter(Boolean);
    return words.map((word, index) => {
        const lower = word.toLowerCase();
        if (lower === 'id') return 'ID';
        return index === 0 ? lower.charAt(0).toUpperCase() + lower.slice(1) : lower;
    }).join(' ') || 'Value';
}

function valueSide(label, value, field, classes) {
    const side = createElement('dl', 'admin-audit-side mb-0 ' + classes);
    const valueElement = createElement('dd', 'mb-0');
    valueElement.append(valueContent(value, field));
    side.append(createElement('dt', '', label), valueElement);
    return side;
}

function valueContent(value, field) {
    if (value === null) return createElement('span', 'admin-muted', 'None');
    if (value === undefined) return createElement('span', 'admin-muted', 'Not provided');
    if (value === '') return createElement('span', 'admin-muted', 'Empty');
    if (Array.isArray(value)) {
        if (!value.length) return createElement('span', 'admin-muted', 'None');
        const list = createElement('ul', 'admin-audit-values-list');
        for (const item of value) {
            const entry = createElement('li');
            entry.append(valueContent(item, field));
            list.append(entry);
        }
        return list;
    }
    if (isRecord(value)) {
        const fields = Object.entries(value);
        if (!fields.length) return createElement('span', 'admin-muted', 'None');
        const list = createElement('dl', 'admin-audit-nested');
        for (const [key, item] of fields) {
            const content = createElement('dd', 'mb-0');
            content.append(valueContent(item, key));
            list.append(createElement('dt', '', fieldLabel(key)), content);
        }
        return list;
    }
    if (typeof value === 'string') {
        const label = field ? fieldLabel(field).toLowerCase() : '';
        const tone = /^(booking )?status$/.test(label) && statusTones.get(value.trim().toLowerCase());
        if (tone) return createElement('span', 'admin-badge admin-badge-' + tone, value);
        if (/(^| )date$/.test(label) && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
            const date = parseDate(value);
            if (dateKey(date) === value) {
                const time = createElement('time', '', calendarDate.format(date));
                time.dateTime = value;
                return time;
            }
        }
        return createElement('span', 'admin-preserve-lines', value);
    }
    return document.createTextNode(typeof value === 'boolean' ? (value ? 'Yes' : 'No') : String(value));
}
