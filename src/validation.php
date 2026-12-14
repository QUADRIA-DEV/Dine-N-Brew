<?php
function validateBooking(array $input): array
{
    $values = [];
    foreach (['full_name', 'contact_number', 'email', 'package_id', 'booking_purpose', 'preferred_date', 'preferred_time', 'guest_count', 'special_requests'] as $field) {
        $values[$field] = isset($input[$field]) && is_scalar($input[$field]) ? trim((string) $input[$field]) : '';
    }
    $errors = [];
    if (strlen($values['full_name']) < 2 || strlen($values['full_name']) > 160) $errors['full_name'] = 'Enter your full name (2–160 characters).';
    $phone = preg_replace('/[\s().-]/', '', $values['contact_number']);
    if (!preg_match('/^(?:09\d{9}|\+639\d{9}|639\d{9})$/', $phone)) $errors['contact_number'] = 'Enter a Philippine mobile number, such as 0917 123 4567 or +63 917 123 4567.';
    $values['contact_number'] = $phone;
    if ($values['email'] === '') $errors['email'] = 'Email address is required to submit a booking request.';
    elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) $errors['email'] = 'Please enter a valid email address.';
    if (!ctype_digit($values['package_id']) || (int) $values['package_id'] < 1) $errors['package_id'] = 'Choose an available package.';
    if (!ctype_digit($values['guest_count']) || (int) $values['guest_count'] < 1 || (int) $values['guest_count'] > 2147483647) $errors['guest_count'] = 'Enter a valid positive whole number of guests.';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['preferred_date'], new DateTimeZone('Asia/Manila'));
    if (!$date || $date->format('Y-m-d') !== $values['preferred_date'] || $date < new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'))) $errors['preferred_date'] = 'Choose today or a future date.';
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $values['preferred_time'])) $errors['preferred_time'] = 'Choose a valid preferred time.';
    if (strlen($values['special_requests']) > 3000) $errors['special_requests'] = 'Keep special requests within 3,000 characters.';
    return [$values, $errors];
}
