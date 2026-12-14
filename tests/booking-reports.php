<?php
require_once __DIR__ . '/../src/reports.php';

function checkBookingReport(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

foreach ([[], ['start_date' => '2024-02-29'], ['end_date' => '0001-01-01'],
    ['start_date' => '2090-06-01', 'end_date' => '2090-06-01'], ['status' => 'Cancelled']] as $input) {
    [, $errors] = validateBookingReportFilters($input);
    checkBookingReport(!$errors, 'Valid filters must pass.');
}
foreach ([['start_date' => '2025-02-29'], ['start_date' => '0000-01-01'], ['end_date' => "2090-01-01\0"],
    ['start_date' => ['2090-01-01']], ['status' => ['Pending']], ['status' => "Pending' OR 1=1--"],
    ['start_date' => '2090-06-02', 'end_date' => '2090-06-01']] as $input) {
    [, $errors] = validateBookingReportFilters($input);
    checkBookingReport((bool) $errors, 'Invalid filters must fail.');
}
checkBookingReport(bookingReportPeso('15000.00') === '₱15,000.00', 'Peso formatting must retain cents.');
checkBookingReport(bookingReportPeso('9007199254740993.25') === '₱9,007,199,254,740,993.25', 'Formatting must avoid floating-point precision loss.');
checkBookingReport(bookingReportPeso(null) === 'Not available', 'Missing price must not become zero.');
checkBookingReport(bookingReportPeso(null, 0) === '₱0.00', 'An empty report has zero booking value.');
echo "PASS: report filter validation and exact currency formatting; no database connection.\n";

function verifyBookingReportDatabase(PDO $db): void
{
    $db->exec('BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY');
    try {
        $baseline = $db->query("SELECT b.id, b.preferred_date, b.status, p.base_price
            FROM bookings b LEFT JOIN packages p ON p.id = b.package_id WHERE b.record_source = 'actual'")->fetchAll();
        $cases = [[]];
        foreach (BOOKING_STATUSES as $status) $cases[] = ['status' => $status];
        $cases[] = ['start_date' => '9999-12-31', 'end_date' => '9999-12-31'];
        if ($baseline) {
            $date = $baseline[0]['preferred_date'];
            $cases[] = ['start_date' => $date, 'end_date' => $date];
            $cases[] = ['start_date' => $date];
            $cases[] = ['end_date' => $date];
        }
        foreach ($cases as $input) {
            [$filters] = validateBookingReportFilters($input);
            $expected = array_values(array_filter($baseline, function ($row) use ($filters) {
                $status = $row['status'] === 'Declined' ? 'Rejected' : $row['status'];
                return ($filters['status'] === '' || $status === $filters['status'])
                    && ($filters['start_date'] === '' || $row['preferred_date'] >= $filters['start_date'])
                    && ($filters['end_date'] === '' || $row['preferred_date'] <= $filters['end_date']);
            }));
            $report = findBookingReport($db, $filters);
            $summary = $report['summary'];
            checkBookingReport($summary['total'] === count($expected), 'SQL count must match independent records.');
            foreach (['total' => null, 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'completed' => 'Completed', 'rejected' => 'Rejected'] as $key => $status) {
                $rows = array_filter($expected, fn ($row) => $status === null || ($row['status'] === 'Declined' ? 'Rejected' : $row['status']) === $status);
                checkBookingReport($summary[$key] === count($rows), 'Wrong status count: ' . $key);
                if (!in_array($key, ['total', 'pending', 'confirmed'], true)) continue;
                $cents = 0;
                $priced = 0;
                foreach ($rows as $row) {
                    if ($row['base_price'] === null) continue;
                    $cents += (int) str_replace('.', '', $row['base_price']);
                    $priced++;
                }
                $actual = $summary[$key . '_value'];
                checkBookingReport($priced ? $actual !== null && (int) str_replace('.', '', $actual) === $cents : $actual === null, 'Wrong package value: ' . $key);
            }
            $ids = array_column($expected, 'id');
            $allIds = [];
            for ($page = 1; $page <= $report['pages']; $page++) {
                $part = $page === 1 ? $report : findBookingReport($db, $filters, $page);
                checkBookingReport(count($part['rows']) <= 20, 'Page size exceeded.');
                foreach ($part['rows'] as $row) {
                    checkBookingReport(in_array($row['id'], $ids, true), 'Record does not match filters.');
                    $allIds[] = $row['id'];
                }
            }
            sort($ids); sort($allIds);
            checkBookingReport($ids === $allIds, 'Pagination must return each matching booking exactly once.');
        }
        checkBookingReport($db->query('SHOW transaction_read_only')->fetchColumn() === 'on', 'Checks must remain read-only.');
        echo 'PASS: ' . count($cases) . " SQL filter cases, status counts, package values and pagination matched independent actual records in one read-only snapshot.\n";
    } finally {
        $db->rollBack();
    }
}

class BookingReportFixtureDatabase extends PDO
{
    public function __construct(private PDO $connection) {}
    public function inTransaction(): bool { return $this->connection->inTransaction(); }
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $fixtures = "WITH fixture_packages(id, name, base_price) AS (
                VALUES (1, 'First package', 100.00::numeric), (2, 'Second package', 200.00::numeric), (3, 'Unpriced package', NULL::numeric)
            ), fixture_bookings AS (
                SELECT n::bigint AS id, 'TEST-' || n AS booking_reference, 'Test customer' AS full_name,
                    DATE '2090-06-01' + (n % 3) AS preferred_date, TIME '10:00' AS preferred_time,
                    10 AS guest_count, n % 3 + 1 AS package_id, n = 1 AS is_archived,
                    CASE n % 5 WHEN 0 THEN 'Pending' WHEN 1 THEN 'Confirmed' WHEN 2 THEN 'Cancelled'
                        WHEN 3 THEN 'Completed' ELSE 'Declined' END AS status,
                    CASE WHEN n = 46 THEN 'generated' ELSE 'actual' END AS record_source
                FROM generate_series(1, 46) AS n
            ), report_bookings AS";
        $query = str_replace('WITH report_bookings AS', $fixtures, $query);
        $query = str_replace(['public.bookings', 'public.packages'], ['fixture_bookings', 'fixture_packages'], $query);
        return $this->connection->prepare($query, $options);
    }
}

function verifyBookingReportFixtures(PDO $db): void
{
    $db->exec('BEGIN READ ONLY');
    try {
        $fixture = new BookingReportFixtureDatabase($db);
        $report = findBookingReport($fixture, []);
        checkBookingReport($report['summary']['total'] === 45 && $report['summary']['unpriced'] === 15, 'Exclude generated rows and retain unknown prices.');
        foreach (['pending', 'confirmed', 'cancelled', 'completed', 'rejected'] as $status) {
            checkBookingReport($report['summary'][$status] === 9, 'Fixture status categorization failed.');
        }
        checkBookingReport($report['summary']['total_value'] === '4500.00', 'Unknown prices must be excluded from SQL sums.');
        checkBookingReport($report['summary']['pending_value'] === '900.00' && $report['summary']['confirmed_value'] === '900.00', 'Conditional SQL sums failed.');
        checkBookingReport($report['summary']['pending_unpriced'] === 3 && $report['summary']['confirmed_unpriced'] === 3, 'Status-specific missing-price counts failed.');
        $ids = [];
        foreach ([1 => 20, 2 => 20, 3 => 5] as $page => $size) {
            $part = findBookingReport($fixture, [], $page);
            checkBookingReport(count($part['rows']) === $size, 'Wrong pagination size.');
            $ids = [...$ids, ...array_column($part['rows'], 'id')];
        }
        checkBookingReport(count(array_unique($ids)) === 45, 'Pagination must not duplicate records.');
        $cancelled = findBookingReport($fixture, ['status' => 'Cancelled'], 99);
        checkBookingReport($cancelled['page'] === 1 && $cancelled['summary']['cancelled'] === 9
            && $cancelled['summary']['pending'] === 0 && $cancelled['summary']['confirmed'] === 0, 'Status filtering and page clamping failed.');
        $empty = findBookingReport($fixture, ['start_date' => '2091-01-01']);
        checkBookingReport($empty['summary']['total'] === 0 && $empty['rows'] === [] && $empty['summary']['total_value'] === null, 'Empty SQL report failed.');
        echo "PASS: nonzero Cancelled/Pending counts, generated-row exclusion, missing prices, legacy status, empty results and three-page SQL pagination using SELECT-only fixtures; no records written.\n";
    } finally {
        $db->rollBack();
    }
}
