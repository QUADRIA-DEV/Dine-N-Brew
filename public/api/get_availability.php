<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/booking_availability.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['message' => 'Use GET to view date availability.']);
        exit;
    }
    echo json_encode(bookingAvailability(database(), $_GET['month'] ?? null));
} catch (InvalidArgumentException $exception) {
    http_response_code(422);
    echo json_encode(['message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Booking availability could not be retrieved.');
    http_response_code(503);
    echo json_encode(['message' => 'Date availability is temporarily unavailable. Please retry.']);
}
