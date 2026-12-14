const bookingHolidays = new Map();

export function registerBookingHolidays(dates) {
    for (const row of dates) {
        if (row.source === 'holiday') bookingHolidays.set(row.date, row.label || 'Recurring holiday closure');
    }
}

export function bookingHoliday(value) {
    return bookingHolidays.get(value) || '';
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
