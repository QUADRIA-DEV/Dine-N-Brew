import { registerBookingHolidays } from './calendar-dates.js?v=managed-availability';

export async function loadBookingAvailability(month, administrative = false, signal) {
    const endpoint = administrative ? 'manage_availability.php' : 'get_availability.php';
    const url = new URL('../../api/' + endpoint, import.meta.url);
    url.searchParams.set('month', month);
    const controller = new AbortController();
    const abort = () => controller.abort();
    signal?.addEventListener('abort', abort, { once: true });
    if (signal?.aborted) controller.abort();
    const timeout = setTimeout(abort, 15000);
    try {
        const response = await fetch(url, { cache: 'no-store', signal: controller.signal });
        const result = await response.json();
        if (!response.ok || !Array.isArray(result.dates)) {
            const error = new Error(result.message || 'Date availability could not be loaded.');
            error.status = response.status;
            throw error;
        }
        registerBookingHolidays(result.dates);
        return result;
    } finally {
        clearTimeout(timeout);
        signal?.removeEventListener('abort', abort);
    }
}
