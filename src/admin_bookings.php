<?php
require_once __DIR__ . '/bookings.php';

const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Rejected', 'Cancelled', 'Completed'];
const BOOKING_STATUS_ACTIONS = [
    'Pending' => ['Confirmed' => 'Confirm booking', 'Rejected' => 'Reject booking'],
    'Confirmed' => ['Cancelled' => 'Cancel booking', 'Completed' => 'Mark as completed'],
];

function bookingStatusCounts(PDO $db): array
{
    $counts = array_fill_keys(BOOKING_STATUSES, 0);
    $total = 0;
    foreach ($db->query('SELECT status, COUNT(*) AS count FROM bookings GROUP BY status') as $row) {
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
    $conditions = [];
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

    $query = $db->prepare('SELECT b.id, b.full_name, b.contact_number, b.preferred_date, b.preferred_time, b.guest_count,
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
    $query = $db->prepare('SELECT b.id, b.full_name, b.contact_number, b.email, b.booking_purpose, b.preferred_date, b.preferred_time,
        b.guest_count, b.special_requests, b.status, b.created_at, p.name AS package_name, p.description AS package_description,
        p.details_json AS package_details FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function changeBookingStatus(PDO $db, int $id, string $expected, string $target, int $adminId): bool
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
            return false;
        }

        $update = $db->prepare(
            'CALL public.sp_update_booking_status(?, ?, ?)'
        );
        $update->execute([$id, $target, $adminId]);

        $db->commit();
        return true;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}
