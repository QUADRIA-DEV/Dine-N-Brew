<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$counts = null;
try {
    $counts = bookingStatusCounts(adminDatabase());
} catch (Throwable $exception) {
    error_log('Administrator dashboard could not read booking counts.');
    http_response_code(503);
}
$summary = [
    'Total' => 'Total bookings',
    'Pending' => adminStatusLabel('Pending'),
    'Confirmed' => adminStatusLabel('Confirmed'),
    'Rejected' => adminStatusLabel('Rejected'),
];
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-lg-flex align-items-lg-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xl-5 py-4 py-md-5">
        <header class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3">
            <h1 class="admin-title">Dashboard</h1>
            <a class="btn admin-primary" href="bookings.php">Manage bookings</a>
        </header>
        <section aria-labelledby="booking-overview">
            <h2 id="booking-overview" class="admin-subtitle mb-3">Booking overview</h2>
            <?php if ($counts === null): ?>
                <p class="alert alert-danger" role="alert">Booking counts are unavailable. Reload the page to try again.</p>
            <?php else: ?>
                <ul class="list-unstyled row row-cols-2 row-cols-xl-4 g-3 mb-0">
                    <?php foreach ($summary as $status => $label): ?>
                        <li class="col">
                            <dl class="admin-panel admin-summary h-100 p-3 p-md-4 mb-0" data-summary="<?= adminEscape(strtolower($status)) ?>">
                                <dt><?= adminEscape($label) ?></dt>
                                <dd class="mb-0"><?= number_format($counts[$status]) ?></dd>
                            </dl>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
