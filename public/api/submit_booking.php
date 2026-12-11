<?php
require __DIR__ . '/../../src/includes/booking_session.php';
require __DIR__ . '/../../src/bookings.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['message' => 'Submit the booking form using POST.']);
    exit;
}
$input = $_POST;
if (!validBookingToken($input)) {
    http_response_code(403);
    echo json_encode(['message' => 'Your form session has expired. Reload this page before submitting.']);
    exit;
}
try {
    $result = submitPackageBooking(database(), $input, $input['submission_key']);
    http_response_code($result['code']);
    echo json_encode($result);
} catch (Throwable $exception) {
    error_log('Booking submission failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['message' => 'We could not save your request. Your details are still here. Please try again or call 0956 018 7724.']);
}
