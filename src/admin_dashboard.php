<?php
require_once __DIR__ . '/admin_bookings.php';

function findAdminDashboard(PDO $db, ?DateTimeImmutable $now = null): array
{
    $manila = new DateTimeZone('Asia/Manila');
    $now = ($now ?? new DateTimeImmutable('now', $manila))->setTimezone($manila);
    $today = $now->setTime(0, 0);
    $start = $today->modify('-6 days');
    $utc = new DateTimeZone('UTC');
    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) $db->exec('BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY');
    try {
        $counts = bookingStatusCounts($db, actualOnly: true);
        // Use Philippine calendar days with explicit UTC bounds for the timestamp index.
        $activityQuery = $db->prepare("SELECT
            (created_at AT TIME ZONE 'Asia/Manila')::date AS day,
            COUNT(*) AS count FROM bookings
            WHERE record_source = 'actual' AND created_at >= ? AND created_at < ?
            GROUP BY day ORDER BY day");
        $activityQuery->execute([
            $start->setTimezone($utc)->format('Y-m-d H:i:sP'),
            $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:sP'),
        ]);
        $dailyCounts = $activityQuery->fetchAll(PDO::FETCH_KEY_PAIR);
        $activity = [];
        for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $activity[] = ['date' => $key, 'label' => $day->format('M j'), 'count' => (int) ($dailyCounts[$key] ?? 0)];
        }
        $columns = "SELECT b.id, b.booking_reference, b.full_name, b.preferred_date,
            b.preferred_time, b.guest_count, b.status, b.created_at, p.name AS package_name
            FROM bookings b LEFT JOIN packages p ON p.id = b.package_id
            WHERE b.record_source = 'actual' AND b.is_archived = FALSE";
        $recent = $db->query($columns . ' ORDER BY b.created_at DESC, b.id DESC LIMIT 5')->fetchAll();
        $upcomingQuery = $db->prepare($columns . " AND b.status = 'Confirmed'
            AND b.preferred_date >= ?
            AND (b.preferred_date::date + b.preferred_time::time) >= CAST(? AS timestamp)
            ORDER BY b.preferred_date, b.preferred_time, b.id LIMIT 4");
        $upcomingQuery->execute([$today->format('Y-m-d'), $now->format('Y-m-d H:i:s')]);
        $upcoming = $upcomingQuery->fetchAll();
        if ($ownsTransaction) $db->commit();
        return ['counts' => $counts, 'activity' => $activity, 'recent' => $recent, 'upcoming' => $upcoming];
    } catch (Throwable $exception) {
        if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
        throw $exception;
    }
}
