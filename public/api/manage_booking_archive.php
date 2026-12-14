<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';

$administrator = requireAdministrator();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = $_POST['action'] ?? '';
if ($id === false || !in_array($action, ['archive', 'restore', 'delete'], true) || !validAdminCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid booking action.');
}
try {
    $db = adminDatabase();
    if ($action === 'delete') {
        $challenge = $_SESSION['booking_deletion'] ?? [];
        unset($_SESSION['booking_deletion']);
        $token = $_POST['deletion_token'] ?? null;
        if (($challenge['id'] ?? null) !== $id || ($challenge['expires'] ?? 0) < time()
            || !is_string($token) || !isset($challenge['token']) || !hash_equals($challenge['token'], $token)) {
            throw new InvalidArgumentException('Start the deletion confirmation again. Nothing was deleted.');
        }
        $password = $_POST['admin_password'] ?? null;
        if (!is_string($password) || $password === '' || strlen($password) > 4096
            || !verifyAdministratorPassword($db, (int) $administrator['id'], $password)) {
            throw new InvalidArgumentException('Incorrect admin password or account temporarily locked. Nothing was deleted.');
        }
        deleteAdminBooking($db, $id, (int) $administrator['id']);
    } elseif ($action === 'archive') {
        archiveAdminBooking($db, $id, (int) $administrator['id']);
    } else {
        restoreAdminBooking($db, $id, (int) $administrator['id']);
    }
    $_SESSION['booking_feedback'] = ['id' => $id, 'success' => true, 'message' => $action === 'delete'
        ? 'Booking was permanently deleted. Audit history and customer feedback were retained.'
        : 'Booking was ' . ($action === 'archive' ? 'archived.' : 'restored.')];
    if ($action === 'delete') {
        $_SESSION['booking_list_feedback'] = $_SESSION['booking_feedback'];
        unset($_SESSION['booking_feedback']);
    }
    $destination = $action === 'delete' ? '../admin/bookings.php' : '../admin/booking.php?id=' . $id;
} catch (Throwable $exception) {
    $message = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'That booking action could not be completed. Reload and try again.';
    $_SESSION['booking_feedback'] = ['id' => $id, 'success' => false, 'message' => $message];
    $destination = '../admin/booking.php?id=' . $id . ($action === 'delete' ? '&action=delete' : '');
}
header('Location: ' . $destination, true, 303);
