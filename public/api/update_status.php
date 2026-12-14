<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';

startAdminSession();
header('Content-Type: text/plain; charset=utf-8');
if (!isset($_SESSION['administrator'])) {
    http_response_code(401);
    exit('Administrator login required.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Submit a status change using POST.');
}
if (!validAdminCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Your session token is invalid. Reload the booking details and try again.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$expected = $_POST['expected_status'] ?? null;
$target = $_POST['target_status'] ?? null;
if ($id === false || !is_string($expected) || !is_string($target) || !isset(BOOKING_STATUS_ACTIONS[$expected][$target])) {
    http_response_code(422);
    exit('That booking status change is invalid.');
}

try {
    $statusChange = changeBookingStatus(
        adminDatabase(),
        $id,
        $expected,
        $target,
        (int) $_SESSION['administrator']['id']
    );
    $success = $statusChange['updated'];
    if ($success && $expected === 'Pending' && $target === 'Confirmed' && is_array($statusChange['booking'])) {
        attemptBookingApproval($statusChange['booking']);
        foreach ($statusChange['rejected_bookings'] as $rejectedBooking) {
            attemptBookingDateUnavailable($rejectedBooking);
        }
    }
    if ($success && $expected === 'Confirmed' && $target === 'Completed' && is_array($statusChange['booking'])) {
        attemptPostEventFeedbackInvitation($statusChange['booking']);
    }
    $message = $success
        ? 'Booking updated to ' . $target . '.'
        : 'The booking status has changed or the request is unavailable. Review the current details and try again.';
} catch (PDOException $exception) {
    $detail = $exception->getMessage() . "\n" . (string) ($exception->errorInfo[2] ?? '');
    if ((string) $exception->getCode() === 'P2701') {
        $success = false;
        $message = 'This event date is unavailable. Review the calendar availability before confirming.';
    } elseif ((string) $exception->getCode() === '23505' && str_contains($detail, 'uq_bookings_active_confirmed_date')) {
        $success = false;
        $message = 'Another booking is already confirmed for this event date. Please choose a different date.';
    } else {
        error_log('Administrator could not update a booking status.');
        $success = false;
        $message = 'Could not save the status change. Please try again.';
    }
} catch (Throwable $exception) {
    error_log('Administrator could not update a booking status.');
    $success = false;
    $message = 'Could not save the status change. Please try again.';
}
$_SESSION['booking_feedback'] = ['id' => $id, 'success' => $success, 'message' => $message];
if (($_POST['return_to'] ?? '') === 'bookings') {
    $_SESSION['booking_list_feedback'] = ['success' => $success, 'message' => $message];
    header('Location: ../admin/bookings.php', true, 303);
    exit;
}
header('Location: ../admin/booking.php?id=' . $id, true, 303);
