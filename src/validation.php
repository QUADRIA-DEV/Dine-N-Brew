<?php
require_once __DIR__ . '/booking_availability.php';
const BOOKING_GUEST_MIN = 5;
const BOOKING_GUEST_MAX = 5000;

function bookingNameHasInvalidPeriods(string $value): bool
{
    $words = explode(' ', trim($value));
    $isNameWord = fn (string $word): bool => !str_contains($word, '.') && preg_match('/\p{L}/u', $word);
    $firstName = null;
    foreach ($words as $index => $word) {
        if ($isNameWord($word)) { $firstName = $index; break; }
    }
    foreach ($words as $index => $word) {
        if (!str_contains($word, '.')) continue;
        if ($index === 0 && preg_match('/\A(?:dr|mr|mrs|ms|mx|prof|rev)\.\z/i', $word)) {
            if ($firstName === null) return true;
            continue;
        }
        if ($firstName === null || $index <= $firstName) return true;
        if (preg_match('/\A(?:jr|sr)\.\z/i', $word)) {
            if ($index !== count($words) - 1) return true;
            continue;
        }
        if (!preg_match('/\A\p{L}\p{M}*\.\z/u', $word)
            || !array_filter(array_slice($words, $index + 1), $isNameWord)) return true;
    }
    return false;
}

function bookingEndDateTime(string $date, string $startTime, string $endTime): DateTimeImmutable
{
    $timezone = new DateTimeZone('Asia/Manila');
    $start = new DateTimeImmutable($date . ' ' . $startTime, $timezone);
    $end = new DateTimeImmutable($date . ' ' . $endTime, $timezone);
    return $end < $start ? $end->modify('+1 day') : $end;
}

function validateBooking(array $input, bool $administrative = false): array
{
    $values = [];
    $errors = [];
    foreach (['full_name', 'contact_number', 'email', 'package_id', 'booking_purpose', 'preferred_date', 'preferred_time', 'guest_count', 'special_requests', 'event_location'] as $field) {
        $values[$field] = isset($input[$field]) && is_scalar($input[$field]) ? trim((string) $input[$field]) : '';
        $raw = $input[$field] ?? '';
        $controlPattern = $field === 'special_requests' ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u' : '/[\x00-\x1f\x7f]/u';
        if (!is_scalar($raw) || !preg_match('//u', (string) $raw) || preg_match($controlPattern, (string) $raw)) {
            $errors[$field] = 'Enter a valid value for this field.';
        }
    }
    if (!preg_match('/^.{0,255}$/us', $values['event_location']) || preg_match('/[\x00-\x1f\x7f]/u', $values['event_location'])) {
        $errors['event_location'] = 'Keep the complete event location within 255 characters.';
    }
    if (!preg_match('/\A[\p{L}\p{M} .\x{2019}\x{27}-]{2,160}\z/u', $values['full_name'])
        || !preg_match('/\p{L}/u', $values['full_name']) || bookingNameHasInvalidPeriods($values['full_name'])) {
        $errors['full_name'] = 'Enter a name using 2–160 characters: letters, spaces, hyphens, apostrophes, and valid initials or titles.';
    }
    $phone = preg_replace('/[\s().-]/', '', $values['contact_number']);
    if (!preg_match('/^(?:09\d{9}|\+639\d{9}|639\d{9})$/', $phone)) $errors['contact_number'] = 'Enter a Philippine mobile number, such as 0917 123 4567 or +63 917 123 4567.';
    $values['contact_number'] = $phone;
    if ($values['email'] === '') {
        if (!$administrative) $errors['email'] = 'Email address is required to submit a booking request.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254
        || preg_match('/[^a-z0-9._+%@-]/i', $values['email'])
        || !preg_match('/\A[^@]{1,64}@[^@]+\.(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})\z/i', $values['email'])) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!ctype_digit($values['package_id']) || (int) $values['package_id'] < 1 || (int) $values['package_id'] > 2147483647) $errors['package_id'] = 'Choose an available package.';
    if (!ctype_digit($values['guest_count']) || (int) $values['guest_count'] < 1 || (int) $values['guest_count'] > 2147483647) $errors['guest_count'] = 'Enter a valid positive whole number of guests.';
    if (!$administrative && !isset($errors['guest_count'])
        && ((int) $values['guest_count'] < BOOKING_GUEST_MIN || (int) $values['guest_count'] > BOOKING_GUEST_MAX)) {
        $errors['guest_count'] = 'Enter a guest count from 5 to 5,000.';
    }
    if (!preg_match('/\A[^\x00-\x1f\x7f]{1,160}\z/u', $values['booking_purpose'])) {
        $errors['booking_purpose'] = 'Tell us the purpose of your gathering (up to 160 characters).';
    }
    $date = preg_match('/\A(?!0000)\d{4}-\d{2}-\d{2}\z/', $values['preferred_date'])
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $values['preferred_date'], new DateTimeZone('Asia/Manila')) : false;
    if (!$date || $date->format('Y-m-d') !== $values['preferred_date']) {
        $errors['preferred_date'] = 'Choose a valid booking date.';
    } elseif (!$administrative && $date < new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'))) {
        $errors['preferred_date'] = 'Choose today or a future date.';
    } elseif (!$administrative && recurringBookingHoliday($values['preferred_date']) !== '') {
        $errors['preferred_date'] = 'This date is unavailable. Please choose another date.';
    }
    $timePattern = $administrative ? '/\A(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?\z/' : '/\A(?:[01]\d|2[0-3]):[0-5]\d\z/';
    if (!preg_match($timePattern, $values['preferred_time'])) $errors['preferred_time'] = 'Choose a valid preferred time.';
    elseif (!$administrative && !in_array(substr($values['preferred_time'], 3, 2), ['00', '30'], true)) {
        $errors['preferred_time'] = 'Choose a start time in 30-minute intervals.';
    }
    if (strlen($values['special_requests']) > 3000) $errors['special_requests'] = 'Keep special requests within 3,000 characters.';
    return [$values, $errors];
}
