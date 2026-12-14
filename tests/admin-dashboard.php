<?php
require_once __DIR__ . '/../src/admin_dashboard.php';

function checkAdminDashboard(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function verifyAdminDashboard(PDO $db): void
{
    $db->exec('BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY');
    try {
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        $rows = $db->query('SELECT id, status, record_source, is_archived, created_at,
            preferred_date, preferred_time FROM bookings')->fetchAll();
        $actual = array_values(array_filter($rows, fn ($row) => $row['record_source'] === 'actual'));
        $dashboard = findAdminDashboard($db, $now);
        checkAdminDashboard($dashboard['counts']['Total'] === count($actual), 'Total must match actual records, including archives.');
        foreach (BOOKING_STATUSES as $status) {
            $matching = array_filter($actual, fn ($row) => ($row['status'] === 'Declined' ? 'Rejected' : $row['status']) === $status);
            checkAdminDashboard($dashboard['counts'][$status] === count($matching), 'Incorrect count for ' . $status);
        }
        checkAdminDashboard(count($dashboard['activity']) === 7, 'Chart must contain exactly seven dates.');
        $manila = new DateTimeZone('Asia/Manila');
        foreach ($dashboard['activity'] as $index => $day) {
            $expectedDate = $now->modify('-' . (6 - $index) . ' days')->format('Y-m-d');
            $matching = array_filter($actual, fn ($row) => (new DateTimeImmutable($row['created_at']))->setTimezone($manila)->format('Y-m-d') === $expectedDate);
            checkAdminDashboard($day['date'] === $expectedDate && $day['count'] === count($matching), 'Chart must group actual submission dates in Philippine time.');
        }
        $active = array_values(array_filter($actual, fn ($row) => !$row['is_archived']));
        usort($active, fn ($a, $b) => (new DateTimeImmutable($b['created_at']) <=> new DateTimeImmutable($a['created_at'])) ?: ($b['id'] <=> $a['id']));
        checkAdminDashboard(array_column($dashboard['recent'], 'id') === array_column(array_slice($active, 0, 5), 'id'), 'Recent bookings must use submission order and exclude archives.');
        $upcoming = array_values(array_filter($active, fn ($row) => $row['status'] === 'Confirmed'
            && new DateTimeImmutable($row['preferred_date'] . ' ' . $row['preferred_time'], $manila) >= $now));
        usort($upcoming, fn ($a, $b) => [$a['preferred_date'], $a['preferred_time'], $a['id']] <=> [$b['preferred_date'], $b['preferred_time'], $b['id']]);
        checkAdminDashboard(array_column($dashboard['upcoming'], 'id') === array_column(array_slice($upcoming, 0, 4), 'id'), 'Upcoming events must be future confirmed bookings, in schedule order.');
        echo "PASS: metrics, seven Philippine calendar days, recent submission order, and upcoming confirmed events match actual records; no writes.\n";

        $empty = findAdminDashboard(new DashboardReadOnlyFixture($db, true), $now);
        checkAdminDashboard($empty['counts']['Total'] === 0 && array_sum(array_column($empty['activity'], 'count')) === 0
            && count($empty['activity']) === 7 && !$empty['recent'] && !$empty['upcoming'], 'Empty dashboard must retain seven zero dates and empty lists.');
        $newYear = findAdminDashboard(new DashboardReadOnlyFixture($db, true), new DateTimeImmutable('2027-01-03', $manila));
        checkAdminDashboard(array_column($newYear['activity'], 'date') === ['2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02', '2027-01-03'], 'Seven-day range must cross the year boundary correctly.');
        $fixture = findAdminDashboard(new DashboardReadOnlyFixture($db), new DateTimeImmutable('2026-12-15 00:30:00', $manila));
        checkAdminDashboard($fixture['counts']['Total'] === 5 && $fixture['counts']['Rejected'] === 1, 'Generated rows must be excluded and legacy Declined counted as Rejected.');
        checkAdminDashboard(array_column($fixture['activity'], 'count') === [1, 0, 0, 0, 0, 1, 2], 'Chart must include start midnight, exclude earlier and next-day rows, and use Philippine date rollover.');
        checkAdminDashboard(array_column($fixture['upcoming'], 'id') === [2], 'Past times, unconfirmed events, and archived events must be excluded.');
        echo "PASS: empty datasets, generated-row exclusion, legacy status, Philippine midnight boundaries, and event-time restrictions using SELECT-only fixtures; no writes.\n";
    } finally {
        $db->rollBack();
    }
}

class DashboardReadOnlyFixture extends PDO
{
    public function __construct(private PDO $connection, private bool $empty = false) {}
    public function inTransaction(): bool { return $this->connection->inTransaction(); }
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return $this->connection->prepare($this->source() . $query, $options);
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return $fetchMode === null ? $this->connection->query($this->source() . $query)
            : $this->connection->query($this->source() . $query, $fetchMode, ...$fetchModeArgs);
    }
    private function source(): string
    {
        if ($this->empty) return 'WITH bookings AS (SELECT * FROM public.bookings WHERE FALSE), packages AS (SELECT * FROM public.packages WHERE FALSE) ';
        return "WITH bookings AS (
            SELECT id, 'DNB-' || id AS booking_reference, 'Fixture' AS full_name,
                1 AS package_id, '2026-12-15'::date AS preferred_date,
                CASE WHEN id IN (1, 3) THEN '00:15'::time ELSE '01:00'::time END AS preferred_time,
                10 AS guest_count, id = 4 AS is_archived,
                CASE WHEN id = 5 THEN 'Declined' ELSE 'Confirmed' END AS status,
                CASE WHEN id = 6 THEN 'generated' ELSE 'actual' END AS record_source,
                created_at::timestamptz AS created_at
            FROM (VALUES (1, '2026-12-08 15:59:59+00'), (2, '2026-12-08 16:00:00+00'),
                (3, '2026-12-14 15:59:59+00'), (4, '2026-12-14 16:00:00+00'),
                (5, '2026-12-14 16:29:59+00'), (6, '2026-12-14 17:00:00+00')) AS dates(id, created_at)
        ), packages AS (SELECT 1 AS id, 'Fixture package' AS name) ";
    }
}
