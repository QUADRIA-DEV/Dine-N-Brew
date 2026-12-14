<?php

function recurringBookingHoliday(string $date): string
{
    static $holidays = [
        '12-24' => 'Christmas Eve',
        '12-25' => 'Christmas Day',
        '12-31' => "New Year's Eve",
        '01-01' => "New Year's Day",
    ];
    return $holidays[substr($date, 5)] ?? '';
}

function availabilityDate(mixed $value): string
{
    if (!is_string($value) || !preg_match('/\A(?!0000)\d{4}-\d{2}-\d{2}\z/', $value)) {
        throw new InvalidArgumentException('Choose a valid date.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Manila'));
    if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Choose a valid date.');
    return $value;
}

function availabilityMonth(mixed $month): array
{
    if (!is_string($month) || !preg_match('/\A(?!0000)\d{4}-(?:0[1-9]|1[0-2])\z/', $month)) {
        throw new InvalidArgumentException('Choose a valid calendar month.');
    }
    $start = new DateTimeImmutable($month . '-01', new DateTimeZone('Asia/Manila'));
    return [$start->format('Y-m-d'), $start->modify('+1 month')->format('Y-m-d')];
}

function bookingAvailability(PDO $db, mixed $month, bool $administrative = false): array
{
    [$start, $end] = availabilityMonth($month);
    $query = $db->prepare('SELECT date, source FROM public.v_booking_unavailable_dates WHERE date >= ? AND date < ? ORDER BY date, source');
    $query->execute([$start, $end]);
    $dates = $query->fetchAll();
    $zone = new DateTimeZone('Asia/Manila');
    $firstDay = new DateTimeImmutable($start, $zone);
    $monthEnd = $firstDay->modify('+1 month');
    for ($day = $firstDay; $day < $monthEnd; $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        $holiday = recurringBookingHoliday($date);
        if ($holiday !== '') $dates[] = ['date' => $date, 'source' => 'holiday', 'label' => $holiday];
    }
    $result = ['month' => $month, 'dates' => $dates];
    if ($administrative) {
        $query = $db->prepare('SELECT unavailable_date AS date, reason, description, created_at FROM public.booking_unavailable_dates WHERE unavailable_date >= ? AND unavailable_date < ? ORDER BY unavailable_date');
        $query->execute([$start, $end]);
        $result['restrictions'] = $query->fetchAll();
    }
    return $result;
}

function manageBookingAvailability(PDO $db, array $input, int $adminId): bool
{
    $date = availabilityDate($input['date'] ?? null);
    $action = $input['action'] ?? '';
    if (!in_array($action, ['block', 'restore'], true)) throw new InvalidArgumentException('Choose a valid availability action.');
    if ($action === 'restore') {
        $query = $db->prepare('DELETE FROM public.booking_unavailable_dates WHERE unavailable_date = ?');
        $query->execute([$date]);
    } else {
        if ($date < (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d')) {
            throw new InvalidArgumentException('Choose today or a future date to mark unavailable.');
        }
        $values = [];
        foreach (['reason' => 80, 'description' => 240] as $field => $limit) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !preg_match('//u', $value)) throw new InvalidArgumentException('Enter valid availability details.');
            $value = trim(preg_replace('/\s+/u', ' ', $value));
            if (!preg_match('/\A[^\x00-\x1f\x7f]{0,' . $limit . '}\z/u', $value)) {
                throw new InvalidArgumentException('Use up to ' . $limit . ' characters for ' . $field . '.');
            }
            $values[] = $value === '' ? null : $value;
        }
        $query = $db->prepare('INSERT INTO public.booking_unavailable_dates (unavailable_date, reason, description, created_by) VALUES (?, ?, ?, ?) ON CONFLICT (unavailable_date) DO NOTHING');
        $query->execute([$date, ...$values, $adminId]);
    }
    return $query->rowCount() === 1;
}
