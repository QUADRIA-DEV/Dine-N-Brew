<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/booking_availability.php';
startAdminSession();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['administrator'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Sign in to manage availability.']);
    exit;
}
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(bookingAvailability(adminDatabase(), $_GET['month'] ?? null, true));
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validAdminCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo json_encode(['message' => 'Your session token is invalid. Refresh and try again.']);
            exit;
        }
        $changed = manageBookingAvailability(adminDatabase(), $_POST, (int) $_SESSION['administrator']['id']);
        if (!$changed) http_response_code(409);
        echo json_encode(['message' => $changed ? 'Date availability updated.' : 'Availability has already changed. Review the selected date again.']);
    } else {
        http_response_code(405);
        header('Allow: GET, POST');
        echo json_encode(['message' => 'Use GET or POST.']);
    }
} catch (InvalidArgumentException $exception) {
    http_response_code(422);
    echo json_encode(['message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Administrator availability action failed.');
    http_response_code(503);
    echo json_encode(['message' => 'Availability could not be updated. Please try again.']);
}
