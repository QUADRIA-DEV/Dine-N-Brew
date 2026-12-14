<?php
$path = tempnam(sys_get_temp_dir(), 'dnb-booking-');
putenv('DB_DSN=sqlite:' . $path);
require __DIR__ . '/../src/bookings.php';
function checkBookingTest(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
try {
    $db = database();
    $db->exec("INSERT INTO packages (name, booking_purpose, is_active, is_bookable) VALUES ('Integration test fixture', 'Test gathering', 1, 1)");
    $input = ['full_name' => 'Integration Test', 'contact_number' => '0917 123 4567', 'email' => 'test@example.com', 'package_id' => '1', 'booking_purpose' => '', 'preferred_date' => (new DateTimeImmutable('tomorrow', new DateTimeZone('Asia/Manila')))->format('Y-m-d'), 'preferred_time' => '14:30', 'guest_count' => '8', 'special_requests' => 'Backend test only'];
    $result = submitPackageBooking($db, $input, str_repeat('a', 64));
    checkBookingTest($result['code'] === 201 && $result['status'] === 'Pending', 'Valid submission must be Pending.');
    $stored = listBookings($db);
    checkBookingTest(count($stored) === 1 && $stored[0]['booking_purpose'] === 'Test gathering' && $stored[0]['special_requests'] === 'Backend test only', 'Admin repository must retrieve the stored data.');
    checkBookingTest(submitPackageBooking($db, $input, str_repeat('a', 64))['code'] === 200, 'Retries must return the existing request.');
    $changed = $input;
    $changed['guest_count'] = '9';
    checkBookingTest(submitPackageBooking($db, $changed, str_repeat('a', 64))['code'] === 409, 'A reused key with changed data must be rejected.');
    $missingEmail = $input;
    $missingEmail['email'] = '   ';
    checkBookingTest(submitPackageBooking($db, $missingEmail, bin2hex(random_bytes(32)))['code'] === 422, 'Missing email must be rejected.');
    foreach (['full_name' => '', 'contact_number' => 'abc', 'email' => 'bad', 'package_id' => '999', 'guest_count' => '-2', 'preferred_date' => '2000-01-01', 'preferred_time' => '25:90', 'special_requests' => str_repeat('x', 3001)] as $field => $value) {
        $bad = $input;
        $bad[$field] = $value;
        $response = submitPackageBooking($db, $bad, bin2hex(random_bytes(32)));
        checkBookingTest($response['code'] === 422 && isset($response['errors'][$field]), 'Invalid field should fail: ' . $field);
    }
    $db->exec('UPDATE packages SET is_bookable = 0 WHERE id = 1');
    checkBookingTest(submitPackageBooking($db, $input, str_repeat('b', 64))['code'] === 422, 'Inactive package must not be bookable.');
    checkBookingTest((int) $db->query('SELECT COUNT(*) FROM bookings')->fetchColumn() === 1, 'Invalid requests and retries must not create records.');
    echo "PASS: persistence, Pending status, admin retrieval, idempotency, validation, package eligibility.\n";
} finally {
    unset($db);
    unlink($path);
}
