<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';
$administrator = requireAdministrator();
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$error = '';
$errors = [];
try {
    $booking = $id === false ? null : findAdminBooking(adminDatabase(), $id);
} catch (Throwable $exception) {
    $booking = null;
    $error = 'Booking details are temporarily unavailable.';
}
if (!$booking || !in_array($booking['status'], ['Pending', 'Confirmed'], true) || $booking['is_archived']) {
    http_response_code(404);
    $error = 'Only active pending or confirmed bookings can be edited.';
}
$values = $booking ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    if (!validAdminCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token is invalid. Reload and try again.';
    } else {
        [$values, $errors] = adminEditableBookingValues($_POST, $booking);
        if (!$errors) {
            try {
                updateAdminBooking(adminDatabase(), $id, (int) $administrator['id'], $values);
                $_SESSION['booking_feedback'] = ['id' => $id, 'success' => true, 'message' => 'Booking details updated.'];
                header('Location: booking.php?id=' . $id, true, 303);
                exit;
            } catch (Throwable $exception) {
                error_log('Administrator could not edit booking.');
                $error = 'Booking could not be updated. Its status or availability may have changed.';
            }
        }
    }
}
try {
    $packages = bookablePackages(adminDatabase());
} catch (Throwable $exception) {
    $packages = [];
    $error = $error ?: 'Packages are temporarily unavailable.';
}
$pageTitle = 'Edit Booking';
$activePage = 'bookings';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main admin-booking-edit container-fluid px-3 px-md-4 px-xxl-5 py-4">
        <header class="admin-page-heading">
            <a class="admin-back-link" href="booking.php?id=<?= (int) $id ?>"><?= adminIcon('arrow-left') ?> Back to booking</a>
            <h1 class="admin-title mt-3">Edit Booking</h1>
        </header>
        <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p><?php endif; ?>
        <?php if (!$error): ?>
            <form method="post" class="admin-panel admin-booking-editor p-3 p-md-4">
                <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <?php foreach ([
                    'Customer details' => ['full_name' => 'Customer name', 'contact_number' => 'Contact number', 'email' => 'Email'],
                    'Event details' => ['booking_purpose' => 'Booking purpose', 'package_id' => 'Party package', 'event_location' => 'Event location'],
                ] as $heading => $fields): ?>
                    <fieldset>
                        <legend><?= $heading ?></legend>
                        <div class="row g-3">
                            <?php foreach ($fields as $field => $label): ?>
                                <div class="col-12<?= $field === 'event_location' ? '' : ' col-md-6' ?><?= in_array($field, ['full_name', 'contact_number', 'email'], true) ? ' col-lg-4' : '' ?>">
                                    <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                                    <?php if ($field === 'package_id'): ?>
                                        <select class="form-select<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= $field ?>" name="<?= $field ?>" aria-describedby="<?= $field ?>-error"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>>
                                            <?php foreach ($packages as $package): ?>
                                                <option value="<?= (int) $package['id'] ?>"<?= (int) ($values[$field] ?? 0) === (int) $package['id'] ? ' selected' : '' ?>><?= adminEscape($package['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= $field ?>" name="<?= $field ?>" value="<?= adminEscape($values[$field] ?? '') ?>"<?= $field === 'email' ? ' type="email"' : '' ?> aria-describedby="<?= $field ?>-error"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>>
                                    <?php endif; ?>
                                    <small class="text-danger" id="<?= $field ?>-error"><?= adminEscape($errors[$field] ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
                <fieldset>
                    <legend>Schedule</legend>
                    <div class="row g-3">
                        <?php foreach (['preferred_date' => 'Event date', 'preferred_time' => 'Start time', 'event_end_time' => 'End time', 'guest_count' => 'Guests'] as $field => $label): ?>
                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                                <input class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= $field ?>" name="<?= $field ?>" type="<?= str_contains($field, 'time') ? 'time' : ($field === 'preferred_date' ? 'date' : 'number') ?>" value="<?= adminEscape($values[$field] ?? '') ?>"<?= $field === 'guest_count' ? ' min="1" max="2147483647" step="1"' : (str_contains($field, 'time') ? ' step="1"' : '') ?> aria-describedby="<?= $field ?>-error"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>>
                                <small class="text-danger" id="<?= $field ?>-error"><?= adminEscape($errors[$field] ?? '') ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-text mt-3 mb-0">An end time earlier than the start time ends on the following day. Administrators may correct holiday dates, guest counts, and schedules within valid field limits.</p>
                </fieldset>
                <fieldset>
                    <legend>Additional information</legend>
                    <label class="form-label" for="special_requests">Special requests</label>
                    <textarea class="form-control<?= isset($errors['special_requests']) ? ' is-invalid' : '' ?>" id="special_requests" name="special_requests" rows="4" aria-describedby="special_requests-error"<?= isset($errors['special_requests']) ? ' aria-invalid="true"' : '' ?>><?= adminEscape($values['special_requests'] ?? '') ?></textarea>
                    <small class="text-danger" id="special_requests-error"><?= adminEscape($errors['special_requests'] ?? '') ?></small>
                </fieldset>
                <div class="admin-editor-actions d-flex flex-wrap align-items-center gap-3">
                    <button class="btn admin-primary" type="submit"><?= adminIcon('save') ?> Save booking</button>
                    <a class="admin-text-link" href="booking.php?id=<?= (int) $id ?>">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
