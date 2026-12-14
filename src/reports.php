<?php
require_once __DIR__ . '/admin_bookings.php';

function validateBookingReportFilters(array $input): array
{
    $filters = [];
    $errors = [];
    foreach (['start_date', 'end_date', 'status'] as $field) {
        $raw = $input[$field] ?? '';
        $filters[$field] = is_string($raw) ? trim($raw) : '';
        if (!is_string($raw) || preg_match('/[\x00-\x1f\x7f]/', $raw)) $errors[$field] = 'Enter a valid filter value.';
    }
    foreach (['start_date', 'end_date'] as $field) {
        $value = $filters[$field];
        if ($value === '') continue;
        $date = preg_match('/\A(?!0000)\d{4}-\d{2}-\d{2}\z/', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Manila')) : false;
        if (!$date || $date->format('Y-m-d') !== $value) $errors[$field] = 'Enter a valid event date.';
    }
    if (!isset($errors['start_date']) && !isset($errors['end_date']) && $filters['start_date'] !== ''
        && $filters['end_date'] !== '' && $filters['start_date'] > $filters['end_date']) {
        $errors['end_date'] = 'End date must be on or after the start date.';
    }
    if ($filters['status'] !== '' && !in_array($filters['status'], BOOKING_STATUSES, true)) {
        $errors['status'] = 'Choose a valid booking status.';
    }
    return [$filters, $errors];
}

function findBookingReport(PDO $db, array $filters, int $page = 1): array
{
    [$filters, $errors] = validateBookingReportFilters($filters);
    if ($errors) throw new InvalidArgumentException('Check the report filters.');

    $conditions = ["b.record_source = 'actual'"];
    $parameters = [];
    foreach (['start_date' => '>=', 'end_date' => '<='] as $field => $operator) {
        if ($filters[$field] === '') continue;
        $conditions[] = 'b.preferred_date ' . $operator . ' ?';
        $parameters[] = $filters[$field];
    }
    $status = "CASE WHEN b.status = 'Declined' THEN 'Rejected' ELSE b.status END";
    if ($filters['status'] !== '') {
        $conditions[] = $status . ' = ?';
        $parameters[] = $filters['status'];
    }
    $source = 'WITH report_bookings AS (
        SELECT b.id, b.booking_reference, b.full_name, b.preferred_date, b.preferred_time,
            b.guest_count, p.name AS package_name, p.base_price AS package_price, ' . $status . ' AS status
        FROM public.bookings b LEFT JOIN public.packages p ON p.id = b.package_id
        WHERE ' . implode(' AND ', $conditions) . ') ';

    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) $db->exec('BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY');
    try {
        $query = $db->prepare($source . "SELECT COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status = 'Pending') AS pending,
            COUNT(*) FILTER (WHERE status = 'Confirmed') AS confirmed,
            COUNT(*) FILTER (WHERE status = 'Cancelled') AS cancelled,
            COUNT(*) FILTER (WHERE status = 'Completed') AS completed,
            COUNT(*) FILTER (WHERE status = 'Rejected') AS rejected,
            SUM(package_price) AS total_value,
            SUM(package_price) FILTER (WHERE status = 'Confirmed') AS confirmed_value,
            SUM(package_price) FILTER (WHERE status = 'Pending') AS pending_value,
            COUNT(*) FILTER (WHERE package_price IS NULL) AS unpriced,
            COUNT(*) FILTER (WHERE status = 'Confirmed' AND package_price IS NULL) AS confirmed_unpriced,
            COUNT(*) FILTER (WHERE status = 'Pending' AND package_price IS NULL) AS pending_unpriced
            FROM report_bookings");
        $query->execute($parameters);
        $summary = $query->fetch();
        foreach (['total', 'pending', 'confirmed', 'cancelled', 'completed', 'rejected', 'unpriced', 'confirmed_unpriced', 'pending_unpriced'] as $key) {
            $summary[$key] = (int) $summary[$key];
        }
        $perPage = 20;
        $pages = max(1, (int) ceil($summary['total'] / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $records = $db->prepare($source . 'SELECT * FROM report_bookings
            ORDER BY preferred_date DESC, preferred_time DESC, id DESC LIMIT ? OFFSET ?');
        foreach ([...$parameters, $perPage, $offset] as $index => $value) {
            $records->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $records->execute();
        $rows = $records->fetchAll();
        if ($ownsTransaction) $db->commit();
        return ['summary' => $summary, 'rows' => $rows, 'page' => $page, 'pages' => $pages, 'offset' => $offset];
    } catch (Throwable $exception) {
        if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
        throw $exception;
    }
}

function bookingReportPeso(?string $amount, int $bookingCount = 1): string
{
    if ($amount === null) return $bookingCount === 0 ? '₱0.00' : 'Not available';
    if (!preg_match('/\A(\d+)(?:\.(\d{1,2}))?\z/', $amount, $parts)) return 'Not available';
    $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $parts[1]);
    return '₱' . $whole . '.' . str_pad($parts[2] ?? '', 2, '0');
}
