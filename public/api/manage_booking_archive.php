<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
$administrator = requireAdministrator();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); $action = $_POST['action'] ?? '';
if ($id === false || !in_array($action, ['archive', 'restore', 'delete'], true) || !validAdminCsrf($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid booking action.'); }
try { $db = adminDatabase(); if ($action === 'archive') archiveAdminBooking($db, $id, (int) $administrator['id']); elseif ($action === 'restore') restoreAdminBooking($db, $id, (int) $administrator['id']); else deleteAdminBooking($db, $id, (int) $administrator['id']); $_SESSION['booking_feedback'] = ['id' => $id, 'success' => true, 'message' => $action === 'delete' ? 'Booking was permanently deleted.' : 'Booking was ' . ($action === 'archive' ? 'archived.' : 'restored.')]; } catch (Throwable $exception) { error_log('Administrator could not manage booking archive.'); $_SESSION['booking_feedback'] = ['id' => $id, 'success' => false, 'message' => 'That booking action could not be completed.']; }
header('Location: ' . ($action === 'delete' ? '../admin/archived-bookings.php' : '../admin/booking.php?id=' . $id), true, 303);
