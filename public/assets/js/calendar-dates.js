export function bookingHoliday(value) {
    return {
        '12-24': 'Christmas Eve',
        '12-25': 'Christmas Day',
        '12-31': "New Year's Eve",
        '01-01': "New Year's Day",
    }[value.slice(5)] || '';
}

export function parseDate(value) {
    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(0);
    date.setFullYear(year, month - 1, day);
    date.setHours(12, 0, 0, 0);
    return date;
}

export function startOfMonth(value) {
    const date = parseDate(value);
    date.setDate(1);
    return date;
}

export function dateKey(date) {
    const year = String(date.getFullYear()).padStart(4, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return year + '-' + month + '-' + day;
}

export function daysInMonth(month) {
    const lastDay = new Date(month);
    lastDay.setMonth(lastDay.getMonth() + 1, 0);
    return lastDay.getDate();
}

export function monthDates(month) {
    return Array.from({ length: daysInMonth(month) }, (_, index) => {
        const date = new Date(month);
        date.setDate(index + 1);
        return dateKey(date);
    });
}
