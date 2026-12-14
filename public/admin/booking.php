<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$booking = null;
$error = '';
try {
    $booking = $id === false ? null : findAdminBooking(adminDatabase(), $id);
    if ($booking === null) {
        http_response_code(404);
        $error = 'This booking request could not be found.';
    }
} catch (Throwable $exception) {
    http_response_code(503);
    error_log('Administrator could not read a booking request.');
    $error = 'Booking details are temporarily unavailable. Reload the page to try again.';
}

$feedback = $_SESSION['booking_feedback'] ?? null;
if (($feedback['id'] ?? null) === $id) {
    unset($_SESSION['booking_feedback']);
} else {
    $feedback = null;
}
$actions = ($booking && !$booking['is_archived']) ? (BOOKING_STATUS_ACTIONS[$booking['status'] ?? ''] ?? []) : [];
$archiveAction = $booking ? ($booking['is_archived'] ? 'restore' : (in_array($booking['status'], ['Cancelled', 'Completed'], true) ? 'archive' : '')) : '';
$destructiveAction = $booking ? 'delete' : '';
$target = $_GET['action'] ?? '';
$returnToList = ($_GET['return'] ?? '') === 'bookings';
$confirmation = is_string($target) ? ($actions[$target] ?? null) : null;
$archiveConfirmation = is_string($target) && in_array($target, array_filter([$archiveAction, $destructiveAction]), true) ? $target : '';
if ($booking !== null && $target !== '' && $confirmation === null && $archiveConfirmation === '') {
    http_response_code(409);
    $feedback = ['success' => false, 'message' => 'That action is no longer available for this booking.'];
}
$deleteVerification = false;
if ($archiveConfirmation === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validAdminCsrf($_POST['csrf_token'] ?? null) || ($_POST['delete_step'] ?? '') !== 'continue') {
        http_response_code(403);
        $error = 'Your session token is invalid. Reload and try again.';
    } else {
        $_SESSION['booking_deletion'] = ['id' => $id, 'token' => bin2hex(random_bytes(32)), 'expires' => time() + 300];
        $deleteVerification = true;
    }
} else {
    unset($_SESSION['booking_deletion']);
}
$package = $booking ? (json_decode($booking['package_details'], true) ?: []) : [];
$pageTitle = $booking ? 'Booking #' . $id : 'Booking details';
$activePage = 'bookings';

require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xxl-5 py-3 py-md-4">
        <header class="admin-page-heading">
            <a class="admin-back-link mb-3" href="bookings.php"><?= adminIcon('arrow-left') ?> Back to bookings</a>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2" data-booking-detail-heading>
                    <h1 class="admin-title"><?= adminEscape($pageTitle) ?></h1>
                    <?php if ($booking) adminStatusBadge($booking['status']); ?>
                </div>
                <?php if (!$confirmation && !$archiveConfirmation && $booking): ?>
                    <div class="d-flex flex-wrap gap-2" data-booking-detail-actions>
                        <?php adminBookingActions($booking, detail: true, returnToList: $returnToList); ?>
                    </div>
                <?php endif; ?>
            </div>
        </header>
        <?php if ($feedback && $archiveConfirmation !== 'delete'): ?>
            <p class="alert <?= $feedback['success'] ? 'alert-success' : 'alert-danger' ?>" role="<?= $feedback['success'] ? 'status' : 'alert' ?>"><?= adminEscape($feedback['message']) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="alert alert-danger" role="alert" data-booking-detail-error><?= adminEscape($error) ?></p>
        <?php else: ?>
            <?php if ($confirmation): ?>
                <dialog open id="status-confirmation" class="admin-panel admin-confirm p-3 p-md-4" aria-labelledby="confirm-title" aria-describedby="confirm-description">
                    <h2 class="admin-subtitle mb-2" id="confirm-title"><?= adminEscape(adminActionLabel($target, $confirmation)) ?>?</h2>
                    <p class="mb-3" id="confirm-description">Change booking #<?= $id ?> for <?= adminEscape($booking['full_name']) ?> from <strong><?= adminEscape(adminStatusLabel($booking['status'])) ?></strong> to <strong><?= adminEscape(adminStatusLabel($target)) ?></strong>?</p>
                    <form action="../api/update_status.php" method="post" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="expected_status" value="<?= adminEscape($booking['status']) ?>">
                        <input type="hidden" name="target_status" value="<?= adminEscape($target) ?>">
                        <?php if ($returnToList): ?><input type="hidden" name="return_to" value="bookings"><?php endif; ?>
                        <button class="btn <?= in_array($target, ['Confirmed', 'Completed'], true) ? 'admin-primary' : 'admin-danger' ?>" type="submit"><?= adminEscape(adminActionLabel($target, $confirmation)) ?></button>
                        <a class="btn admin-secondary" href="booking.php?id=<?= $id ?>" data-admin-cancel autofocus>Keep current status</a>
                    </form>
                </dialog>
            <?php endif; ?>
            <?php if ($archiveConfirmation === 'delete'): ?>
                <dialog open id="status-confirmation" class="admin-panel admin-confirm admin-delete-confirm p-3 p-md-4" aria-labelledby="delete-title" aria-describedby="delete-description">
                    <header class="admin-delete-heading">
                        <h2 class="admin-subtitle" id="delete-title">Permanently Delete Booking?</h2>
                        <a class="admin-icon-control" href="booking.php?id=<?= $id ?>" data-admin-cancel aria-label="Close deletion confirmation"><?= adminIcon('x') ?></a>
                    </header>
                    <?php if ($feedback): ?><p class="alert alert-danger" role="alert"><?= adminEscape($feedback['message']) ?></p><?php endif; ?>
                    <div class="admin-delete-booking">
                        <div><strong><?= adminEscape($booking['full_name']) ?></strong><span><?= adminEscape($booking['booking_reference']) ?></span></div>
                        <p><?= adminEscape($booking['contact_number']) ?></p>
                    </div>
                    <div class="admin-delete-description" id="delete-description">
                        <p><strong>This action cannot be undone.</strong> This booking will be removed from booking management and historical reports.</p>
                        <p>Existing customer feedback and audit history will be retained.</p>
                    </div>
                    <?php if ($deleteVerification): ?>
                        <form action="../api/manage_booking_archive.php" method="post" data-booking-delete-form>
                            <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="deletion_token" value="<?= adminEscape($_SESSION['booking_deletion']['token']) ?>">
                            <label class="form-label" for="delete-password">Admin Password</label>
                            <div class="input-group mb-3">
                                <input class="form-control" id="delete-password" name="admin_password" type="password" autocomplete="current-password" required autofocus>
                                <button class="btn admin-secondary" type="button" data-delete-password-toggle aria-controls="delete-password" aria-pressed="false">Show</button>
                            </div>
                            <div class="admin-delete-footer d-flex flex-wrap gap-2">
                                <a class="btn admin-secondary" href="booking.php?id=<?= $id ?>" data-admin-cancel>Cancel</a>
                                <button class="btn admin-danger admin-delete-submit" type="submit">Delete Permanently</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <form action="booking.php?id=<?= $id ?>&amp;action=delete" method="post" class="admin-delete-footer d-flex flex-wrap gap-2">
                            <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                            <input type="hidden" name="delete_step" value="continue">
                            <a class="btn admin-secondary" href="booking.php?id=<?= $id ?>" data-admin-cancel autofocus>Cancel</a>
                            <button class="btn admin-primary" type="submit">Continue</button>
                        </form>
                    <?php endif; ?>
                </dialog>
            <?php elseif ($archiveConfirmation): ?>
                <dialog open id="status-confirmation" class="admin-panel admin-confirm p-3 p-md-4" aria-labelledby="archive-title">
                    <h2 class="admin-subtitle mb-2" id="archive-title"><?= ucfirst($archiveConfirmation) ?> this booking?</h2>
                    <p class="mb-3"><?= $archiveConfirmation === 'archive' ? 'This booking will leave the active list and remain available in archived bookings and historical reports.' : 'This booking will return to the active list with its original status.' ?></p>
                    <form action="../api/manage_booking_archive.php" method="post" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="action" value="<?= adminEscape($archiveConfirmation) ?>">
                        <a class="btn admin-secondary" href="booking.php?id=<?= $id ?>" data-admin-cancel autofocus>Cancel</a>
                        <button class="btn admin-primary" type="submit"><?= ucfirst($archiveConfirmation) ?></button>
                    </form>
                </dialog>
            <?php endif; ?>
            <div class="admin-panel row g-0" data-booking-detail-sections>
                <section class="col-12 col-md-6" aria-labelledby="booking-info">
                    <div class="admin-booking-detail-content p-3 p-md-4">
                        <h2 id="booking-info" class="admin-subtitle mb-3">Booking information</h2>
                        <dl class="admin-fields admin-detail-fields mb-0">
                            <dt>Preferred schedule</dt>
                            <dd><?= adminDateTime($booking['preferred_date'], 'M j, Y') ?> · <?= adminDateTime($booking['preferred_time'], 'g:i A') ?> PHT</dd>
                            <?php if (!empty($booking['event_end_time'])): ?>
                                <?php
                                $serviceEnd = bookingEndDateTime($booking['preferred_date'], $booking['preferred_time'], $booking['event_end_time']);
                                ?>
                                <dt>Estimated end time</dt>
                                <dd><?= adminEscape($serviceEnd->format('M j, Y · g:i A')) ?> PHT</dd>
                            <?php endif; ?>
                            <dt>Guests</dt><dd><?= number_format((int) $booking['guest_count']) ?></dd>
                            <dt>Purpose</dt><dd><?= adminEscape($booking['booking_purpose']) ?></dd>
                            <dt>Event location</dt><dd class="text-break"><?= adminEscape($booking['event_location'] ?: 'Not provided') ?></dd>
                            <dt>Submitted</dt><dd><?= adminDateTime($booking['created_at'], 'M j, Y · g:i A', true) ?> PHT</dd>
                            <?php if ($booking['status'] === 'Completed' && !$booking['is_archived']): ?>
                                <dt>Customer feedback</dt><dd><a class="admin-text-link" href="../feedback.php#token=<?= adminEscape($booking['submission_key']) ?>" target="_blank" rel="noopener">Open eligible catering feedback link</a></dd>
                            <?php endif; ?>
                            <?php if ($booking['is_archived']): ?><dt>Archived</dt><dd><?= adminDateTime($booking['archived_at'], 'M j, Y g:i A', true) ?> PHT<?= $booking['archived_by_name'] ? ' by ' . adminEscape($booking['archived_by_name']) : '' ?></dd><?php endif; ?>
                        </dl>
                    </div>
                </section>
                <section class="col-12 col-md-6" aria-labelledby="customer-info">
                    <div class="admin-booking-detail-content p-3 p-md-4">
                        <h2 id="customer-info" class="admin-subtitle mb-3">Customer information</h2>
                        <dl class="admin-fields admin-detail-fields mb-0">
                            <dt>Full name</dt><dd><?= adminEscape($booking['full_name']) ?></dd>
                            <dt>Phone</dt><dd><?= adminEscape($booking['contact_number']) ?></dd>
                            <?php if ($booking['email'] !== ''): ?>
                                <dt>Email</dt><dd><?= adminEscape($booking['email']) ?></dd>
                            <?php endif; ?>
                        </dl>
                    </div>
                </section>
                <section class="col-12<?= $booking['special_requests'] !== '' ? ' col-md-6' : '' ?>" aria-labelledby="package-info">
                    <div class="admin-booking-detail-content p-3 p-md-4">
                        <h2 id="package-info" class="admin-subtitle mb-3">Package</h2>
                        <p class="fw-bold mb-2"><?= adminEscape($booking['package_name']) ?></p>
                        <?php if ($booking['package_description'] !== ''): ?>
                            <p class="mb-3"><?= adminEscape($booking['package_description']) ?></p>
                        <?php endif; ?>
                        <dl class="admin-fields admin-detail-fields mb-0">
                            <?php if (is_numeric($package['base_price'] ?? null)): ?>
                                <dt>Catalog base price</dt><dd>PHP <?= number_format((float) $package['base_price'], 2) ?></dd>
                            <?php endif; ?>
                            <?php foreach (['drink_category' => 'Drinks', 'servings' => 'Cups included', 'cup_size' => 'Cup size', 'service_hours' => 'Hours of service', 'baristas' => 'On-site baristas'] as $key => $label): ?>
                                <?php if (is_scalar($package[$key] ?? null)): ?>
                                    <dt><?= $label ?></dt><dd><?= adminEscape($package[$key]) ?></dd>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if (is_numeric($package['on_site_percent'] ?? null) && is_numeric($package['pre_made_percent'] ?? null)): ?>
                                <dt>Preparation</dt><dd><?= adminEscape($package['on_site_percent']) ?>% on-site · <?= adminEscape($package['pre_made_percent']) ?>% pre-made</dd>
                            <?php endif; ?>
                            <?php if (is_array($package['flavor_options'] ?? null) && $flavors = array_filter($package['flavor_options'], 'is_string')): ?>
                                <dt>Inclusions</dt><dd><?= adminEscape(implode(', ', $flavors)) ?></dd>
                            <?php endif; ?>
                        </dl>
                    </div>
                </section>
                <?php if ($booking['special_requests'] !== ''): ?>
                    <section class="col-12 col-md-6" aria-labelledby="special-requests">
                        <div class="admin-booking-detail-content p-3 p-md-4">
                            <h2 id="special-requests" class="admin-subtitle mb-3">Special requests</h2>
                            <p class="admin-preserve-lines"><?= adminEscape($booking['special_requests']) ?></p>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
