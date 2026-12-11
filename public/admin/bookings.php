<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$filters = adminBookingFilters([]);
$result = null;
$error = '';
try {
    $filters = adminBookingFilters($_GET);
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $result = findAdminBookings(database(), $filters, $page ?: 1);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    http_response_code(503);
    error_log('Administrator could not read the booking list.');
    $error = 'Bookings are temporarily unavailable. Reload the page to try again.';
}
$pageTitle = 'Booking Management';
$activePage = 'bookings';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-lg-flex align-items-lg-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xl-5 py-4 py-md-5">
    <h1 class="admin-title mb-4">Booking Management</h1>
    <form class="admin-panel p-3 p-md-4 mb-4" action="bookings.php" method="get" aria-label="Booking filters">
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <label class="form-label" for="q">Search bookings</label>
                <input class="form-control" type="search" id="q" name="q" maxlength="160" placeholder="Name, phone, or reference" value="<?= adminEscape($filters['q']) ?>">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <option value="<?= adminEscape($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= adminEscape($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <label class="form-label" for="preferred_date">Preferred date</label>
                <input class="form-control" type="date" id="preferred_date" name="preferred_date" value="<?= adminEscape($filters['preferred_date']) ?>">
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <label class="form-label" for="submitted_date">Submission date</label>
                <input class="form-control" type="date" id="submitted_date" name="submitted_date" value="<?= adminEscape($filters['submitted_date']) ?>">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button class="btn admin-primary" type="submit">Apply filters</button>
            <a class="btn admin-secondary" href="bookings.php">Clear filters</a>
        </div>
    </form>

    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p>
    <?php elseif (!$result['rows']): ?>
        <p class="admin-panel p-4" role="status"><?= array_filter($filters) ? 'No bookings match these filters.' : 'Booking requests will appear here after customers submit them.' ?></p>
    <?php else: ?>
        <p class="admin-muted mb-3">Showing <?= $result['offset'] + 1 ?>–<?= $result['offset'] + count($result['rows']) ?> of <?= number_format($result['total']) ?>. Times are in Philippine time.</p>
        <div class="admin-panel d-none d-xl-block">
            <table class="table admin-table mb-0">
                <caption class="visually-hidden">Booking requests, newest first</caption>
                <thead>
                    <tr>
                        <th scope="col">Ref.</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Package</th>
                        <th scope="col">Preferred schedule</th>
                        <th scope="col">Guests</th>
                        <th scope="col">Purpose</th>
                        <th scope="col">Status</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['rows'] as $booking): ?>
                        <tr>
                            <th scope="row">#<?= (int) $booking['id'] ?></th>
                            <td>
                                <strong><?= adminEscape($booking['full_name']) ?></strong><br>
                                <span class="admin-muted"><?= adminEscape($booking['contact_number']) ?></span>
                            </td>
                            <td><?= adminEscape($booking['package_name']) ?></td>
                            <td><?= adminDateTime($booking['preferred_date'], 'M j, Y') ?><br><?= adminDateTime($booking['preferred_time'], 'g:i A') ?></td>
                            <td><?= number_format((int) $booking['guest_count']) ?></td>
                            <td><?= adminEscape($booking['booking_purpose']) ?></td>
                            <td><?php adminStatusBadge($booking['status']); ?></td>
                            <td><?= adminDateTime($booking['created_at'], 'M j, Y', true) ?><br><?= adminDateTime($booking['created_at'], 'g:i A', true) ?></td>
                            <td><a class="btn btn-sm admin-secondary" href="booking.php?id=<?= (int) $booking['id'] ?>" aria-label="View details for booking #<?= (int) $booking['id'] ?>">View details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="row g-3 d-xl-none">
            <?php foreach ($result['rows'] as $booking): ?>
                <div class="col-12 col-md-6">
                    <article class="admin-panel p-3 h-100 d-flex flex-column">
                        <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start mb-2">
                            <h2 class="admin-subtitle">#<?= (int) $booking['id'] ?> · <?= adminEscape($booking['full_name']) ?></h2>
                            <?php adminStatusBadge($booking['status']); ?>
                        </div>
                        <p class="admin-muted mb-3"><?= adminEscape($booking['contact_number']) ?></p>
                        <dl class="admin-fields mb-3">
                            <dt>Package</dt><dd><?= adminEscape($booking['package_name']) ?></dd>
                            <dt>Preferred schedule</dt><dd><?= adminDateTime($booking['preferred_date'], 'M j, Y') ?> · <?= adminDateTime($booking['preferred_time'], 'g:i A') ?></dd>
                            <dt>Guests</dt><dd><?= number_format((int) $booking['guest_count']) ?></dd>
                            <dt>Purpose</dt><dd><?= adminEscape($booking['booking_purpose']) ?></dd>
                            <dt>Submitted</dt><dd><?= adminDateTime($booking['created_at'], 'M j, Y · g:i A', true) ?></dd>
                        </dl>
                        <a class="btn admin-secondary align-self-start mt-auto" href="booking.php?id=<?= (int) $booking['id'] ?>" aria-label="View details for booking #<?= (int) $booking['id'] ?>">View details</a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($result['pages'] > 1): ?>
            <nav class="d-flex flex-wrap align-items-center gap-3 mt-4" aria-label="Booking pagination">
                <?php if ($result['page'] > 1): ?>
                    <a class="btn admin-secondary" href="bookings.php?<?= adminEscape(http_build_query($filters + ['page' => $result['page'] - 1])) ?>">Previous</a>
                <?php endif; ?>
                <span>Page <?= $result['page'] ?> of <?= $result['pages'] ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn admin-secondary" href="bookings.php?<?= adminEscape(http_build_query($filters + ['page' => $result['page'] + 1])) ?>">Next</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    </main>
</div>
</body>
</html>
