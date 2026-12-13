export function renderBookingStatusStrip(strip, statuses, filter) {
    const counts = new Map();
    for (const value of statuses) {
        const key = value === 'Declined' ? 'Rejected' : value;
        counts.set(key, (counts.get(key) ?? 0) + 1);
    }

    const label = document.createElement('span');
    label.className = 'admin-booking-status-label';
    label.textContent = 'On this page';
    const badges = [...filter.options].filter(option => counts.has(option.value)).map(option => {
        const badge = document.createElement('span');
        const name = option.textContent.trim();
        badge.className = 'admin-badge admin-badge-' + name.toLowerCase();
        badge.textContent = name + ' ' + counts.get(option.value);
        return badge;
    });
    strip.replaceChildren(label, ...badges);
    strip.hidden = !badges.length;
}
