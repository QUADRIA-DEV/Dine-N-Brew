<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$counts = null;
try {
    $counts = bookingStatusCounts(database());
} catch (Throwable $exception) {
    error_log('Administrator dashboard could not read booking counts.');
    http_response_code(503);
}
$summary = [
    'Total' => 'Total booking requests',
    'Pending' => 'Pending requests',
    'Confirmed' => 'Confirmed bookings',
    'Completed' => 'Completed bookings',
];
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-lg-flex align-items-lg-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xl-5 py-4 py-md-5">
    <h1 class="admin-title mb-4">Dashboard</h1>
    <?php if ($counts === null): ?>
        <p class="alert alert-danger" role="alert">Booking counts are unavailable. Reload the page to try again.</p>
    <?php else: ?>
        <section aria-label="Booking activity">
            <dl class="row g-3 mb-4">
                <?php foreach ($summary as $status => $label): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="admin-panel admin-summary h-100 p-3 p-md-4">
                            <dt><?= adminEscape($label) ?></dt>
                            <dd class="mb-0"><?= number_format($counts[$status]) ?></dd>
                        </div>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    <?php endif; ?>
    <a class="btn admin-primary" href="bookings.php">Manage bookings</a>
    </main>
</div>
</body>
</html>
