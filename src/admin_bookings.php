<?php
require_once __DIR__ . '/bookings.php';
require_once __DIR__ . '/validation.php';

const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Rejected', 'Cancelled', 'Completed'];
const BOOKING_STATUS_ACTIONS = [
    'Pending' => ['Confirmed' => 'Confirm booking', 'Rejected' => 'Reject booking', 'Cancelled' => 'Cancel booking'],
    'Confirmed' => ['Cancelled' => 'Cancel booking', 'Completed' => 'Mark as completed'],
];

function bookingStatusCounts(PDO $db, bool $actualOnly = false): array
{
    $counts = array_fill_keys(BOOKING_STATUSES, 0);
    $total = 0;
    $where = $actualOnly ? " WHERE record_source = 'actual'" : '';
    foreach ($db->query('SELECT status, COUNT(*) AS count FROM bookings' . $where . ' GROUP BY status') as $row) {
        $count = (int) $row['count'];
        $status = $row['status'] === 'Declined' ? 'Rejected' : $row['status'];
        if (isset($counts[$status])) $counts[$status] += $count;
        $total += $count;
    }
    return ['Total' => $total] + $counts;
}

function adminBookingFilters(array $input): array
{
    $filters = [];
    foreach (['q', 'status', 'preferred_date', 'submitted_date'] as $key) {
        $value = $input[$key] ?? '';
        if (!is_string($value)) throw new InvalidArgumentException('Enter valid booking filters.');
        $filters[$key] = trim($value);
    }
    if (strlen($filters['q']) > 160) throw new InvalidArgumentException('Search using up to 160 bytes of text.');
    if ($filters['status'] !== '' && !in_array($filters['status'], BOOKING_STATUSES, true)) {
        throw new InvalidArgumentException('Choose a valid booking status.');
    }
    foreach (['preferred_date', 'submitted_date'] as $key) {
        if ($filters[$key] === '') continue;
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $filters[$key])) {
            throw new InvalidArgumentException('Use a valid date for each date filter.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key], new DateTimeZone('Asia/Manila'));
        if (!$date || $date->format('Y-m-d') !== $filters[$key] || (int) $date->format('Y') < 1) {
            throw new InvalidArgumentException('Use a valid date for each date filter.');
        }
    }
    return $filters;
}

function findAdminBookings(PDO $db, array $filters, int $page): array
{
    $conditions = ['b.is_archived = FALSE'];
    $values = [];
    if ($filters['status'] === 'Rejected') {
        $conditions[] = "b.status IN ('Rejected', 'Declined')";
    } elseif ($filters['status'] !== '') {
        $conditions[] = 'b.status = ?';
        $values[] = $filters['status'];
    }
    if ($filters['preferred_date'] !== '') {
        $conditions[] = 'b.preferred_date = ?';
        $values[] = $filters['preferred_date'];
    }
    if ($filters['submitted_date'] !== '') {
        $date = new DateTimeImmutable($filters['submitted_date'], new DateTimeZone('Asia/Manila'));
        $utc = new DateTimeZone('UTC');
        $conditions[] = 'b.created_at >= ? AND b.created_at < ?';
        $values[] = $date->setTimezone($utc)->format('Y-m-d H:i:s');
        $values[] = $date->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    if ($filters['q'] !== '') {
        $needle = $filters['q'];
        $escape = fn (string $value): string => '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $search = ["LOWER(b.full_name) LIKE LOWER(?) ESCAPE '!'", "b.contact_number LIKE ? ESCAPE '!'"];
        $values[] = $escape($needle);
        $phoneNeedle = preg_match('/\A[+0-9().\s-]+\z/', $needle) ? preg_replace('/[\s().-]/', '', $needle) : $needle;
        if (preg_match('/\A(?:\+?63|0)(9\d{9})\z/', $phoneNeedle, $phone)) $phoneNeedle = $phone[1];
        $values[] = $escape($phoneNeedle ?: $needle);
        $reference = ltrim($needle, '#');
        $id = ctype_digit($reference) ? filter_var($reference, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($id !== false) {
            $search[] = 'b.id = ?';
            $values[] = $id;
        }
        $conditions[] = '(' . implode(' OR ', $search) . ')';
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $count = $db->prepare('SELECT COUNT(*) FROM bookings b' . $where);
    $count->execute($values);
    $total = (int) $count->fetchColumn();
    $perPage = 20;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;

    $query = $db->prepare('SELECT b.id, b.booking_reference, b.full_name, b.contact_number, b.preferred_date, b.preferred_time, b.guest_count,
        b.booking_purpose, b.status, b.created_at, p.name AS package_name
        FROM bookings b JOIN packages p ON p.id = b.package_id' . $where . ' ORDER BY b.created_at DESC, b.id DESC LIMIT ? OFFSET ?');
    $values = [...$values, $perPage, $offset];
    foreach ($values as $index => $value) {
        $query->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $query->execute();
    return ['rows' => $query->fetchAll(), 'page' => $page, 'pages' => $pages, 'total' => $total, 'offset' => $offset];
}

function findAdminBooking(PDO $db, int $id): ?array
{
    $query = $db->prepare('SELECT b.id, b.package_id, b.full_name, b.contact_number, b.email, b.booking_purpose, b.preferred_date, b.preferred_time,
        b.event_end_time, b.event_location, b.guest_count, b.special_requests, b.status, b.created_at, b.booking_reference, b.submission_key,
        CASE WHEN b.is_archived THEN 1 ELSE 0 END AS is_archived, b.archived_at, a.username AS archived_by_name, p.name AS package_name, p.description AS package_description,
        p.details_json AS package_details FROM bookings b JOIN packages p ON p.id = b.package_id
        LEFT JOIN admins a ON a.admin_id = b.archived_by WHERE b.id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function findArchivedBookings(PDO $db): array
{
    return $db->query('SELECT b.id, b.booking_reference, b.full_name, b.contact_number, b.preferred_date, b.preferred_time,
        b.guest_count, b.status, b.created_at, b.archived_at, p.name AS package_name
        FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.is_archived = TRUE ORDER BY b.archived_at DESC, b.id DESC')->fetchAll();
}

function adminEditableBookingValues(array $input, array $existing = []): array
{
    $input += $existing;
    [$values, $errors] = validateBooking($input, administrative: true);
    $values['event_end_time'] = isset($input['event_end_time']) && is_scalar($input['event_end_time']) ? trim((string) $input['event_end_time']) : '';
    if (isset($input['event_end_time']) && (!is_scalar($input['event_end_time'])
        || preg_match('/[\x00-\x1f\x7f]/', (string) $input['event_end_time']))) {
        $errors['event_end_time'] = 'Choose a valid end time.';
    }
    foreach (['event_location', 'event_end_time'] as $field) {
        if (!empty($existing[$field]) && $values[$field] === '') $errors[$field] = 'Keep this existing value or enter a valid correction.';
    }
    if ($values['event_end_time'] !== '' && !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?\z/', $values['event_end_time'])) $errors['event_end_time'] = 'Choose a valid end time.';
    if ($values['event_end_time'] !== '' && !isset($errors['preferred_date'])
        && !isset($errors['preferred_time']) && !isset($errors['event_end_time'])) {
        $start = new DateTimeImmutable($values['preferred_date'] . ' ' . $values['preferred_time'], new DateTimeZone('Asia/Manila'));
        if (bookingEndDateTime($values['preferred_date'], $values['preferred_time'], $values['event_end_time']) == $start) {
            $errors['event_end_time'] = 'End time must differ from the start time; an earlier end time means the next day.';
        }
    }
    return [$values, $errors];
}

function updateAdminBooking(PDO $db, int $id, int $adminId, array $values): void
{
    $statement = $db->prepare('CALL public.sp_update_booking(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([$id, $adminId, $values['full_name'], $values['contact_number'], $values['email'] === '' ? null : $values['email'], (int) $values['package_id'], $values['booking_purpose'], $values['preferred_date'], $values['preferred_time'], $values['event_end_time'] ?: null, $values['event_location'] ?: null, (int) $values['guest_count'], $values['special_requests']]);
}

function archiveAdminBooking(PDO $db, int $id, int $adminId): void { $db->prepare('CALL public.sp_archive_booking(?, ?)')->execute([$id, $adminId]); }
function restoreAdminBooking(PDO $db, int $id, int $adminId): void { $db->prepare('CALL public.sp_restore_booking(?, ?)')->execute([$id, $adminId]); }
function deleteAdminBooking(PDO $db, int $id, int $adminId): void { $db->prepare('CALL public.sp_delete_booking(?, ?)')->execute([$id, $adminId]); }

function changeBookingStatus(PDO $db, int $id, string $expected, string $target, int $adminId): array
{
    if (!isset(BOOKING_STATUS_ACTIONS[$expected][$target])) {
        throw new InvalidArgumentException('That status change is unavailable.');
    }

    $db->beginTransaction();

    try {
        $check = $db->prepare(
            'SELECT status FROM bookings WHERE id = ? AND record_source = ?'
        );
        $check->execute([$id, 'actual']);

        if ($check->fetchColumn() !== $expected) {
            $db->rollBack();
            return ['updated' => false, 'booking' => null, 'rejected_bookings' => []];
        }

        $update = $db->prepare(
            'CALL public.sp_update_booking_status(?, ?, ?)'
        );
        $update->execute([$id, $target, $adminId]);

        $booking = null;
        $sendsBookingEmail = ($expected === 'Pending' && $target === 'Confirmed')
            || ($expected === 'Confirmed' && $target === 'Completed');
        if ($sendsBookingEmail) {
            $details = $db->prepare(
                'SELECT b.full_name, b.email, b.booking_reference, b.submission_key AS feedback_token,
                        b.preferred_date, p.name AS package_name
                 FROM bookings AS b
                 JOIN packages AS p ON p.id = b.package_id
                 WHERE b.id = ?
                   AND b.status = ?
                   AND b.record_source = ?
                   AND b.is_archived = FALSE'
            );
            $details->execute([$id, $target, 'actual']);
            $booking = $details->fetch() ?: null;
        }

        $rejectedBookings = [];
        if ($expected === 'Pending' && $target === 'Confirmed') {
            $rejections = $db->prepare(
                "SELECT b.full_name, b.email, b.booking_reference, b.preferred_date,
                        p.name AS package_name
                 FROM bookings AS b
                 JOIN packages AS p ON p.id = b.package_id
                 WHERE b.id <> ?
                   AND b.preferred_date = (
                       SELECT preferred_date FROM bookings WHERE id = ?
                   )
                   AND b.status = 'Rejected'
                   AND b.record_source = 'actual'
                   AND b.is_archived = FALSE
                   AND b.handled_by = ?
                   AND b.updated_at = transaction_timestamp()"
            );
            $rejections->execute([$id, $id, $adminId]);
            $rejectedBookings = $rejections->fetchAll();
        }

        $db->commit();
        return ['updated' => true, 'booking' => $booking, 'rejected_bookings' => $rejectedBookings];
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}
