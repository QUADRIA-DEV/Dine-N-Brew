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
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xxl-5 py-3 py-md-4">
        <header class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="admin-title">Dashboard</h1>
                <p class="admin-page-description">Welcome, <?= adminEscape($administrator['username']) ?>.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn admin-secondary" href="packages.php">Manage packages</a>
                <a class="btn admin-primary" href="bookings.php">Manage bookings</a>
            </div>
        </header>
        <section aria-labelledby="booking-overview">
            <h2 id="booking-overview" class="admin-subtitle mb-3">Booking overview</h2>
            <?php if ($counts === null): ?>
                <p class="alert alert-danger" role="alert">Booking counts are unavailable. Reload the page to try again.</p>
            <?php else: ?>
                <ul class="list-unstyled row row-cols-2 row-cols-md-4 g-3 mb-0">
                    <?php foreach ($summary as $status => $label): ?>
                        <li class="col">
                            <a class="admin-panel admin-summary d-block h-100" href="bookings.php<?= $status === 'Total' ? '' : '?status=' . adminEscape($status) ?>">
                                <dl class="mb-0" data-summary="<?= adminEscape(strtolower($status)) ?>">
                                    <dt><?= adminEscape($label) ?></dt>
                                    <dd class="mb-0"><?= number_format($counts[$status]) ?></dd>
                                </dl>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <div class="row g-3 g-xl-4 mt-1">
            <section class="col-12 col-lg-7 col-xl-8" aria-labelledby="admin-recent-title">
                <div class="admin-panel h-100">
                    <header class="admin-section-heading">
                        <h2 class="admin-subtitle" id="admin-recent-title">Recent booking activity</h2>
                        <p class="admin-muted">Latest requests · Philippine time</p>
                    </header>
                    <p class="admin-muted admin-dashboard-message" role="status" id="admin-recent-status">Open Booking Management to review recent requests.</p>
                    <ul class="list-unstyled mb-0 admin-recent-list" id="admin-recent-bookings" hidden></ul>
                </div>
            </section>
            <section class="col-12 col-lg-5 col-xl-4" aria-labelledby="admin-dashboard-calendar-title">
                <div class="admin-panel">
                    <header class="admin-section-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="admin-subtitle" id="admin-dashboard-calendar-title">Booking calendar</h2>
                            <p class="admin-muted" id="admin-dashboard-calendar-month"></p>
                        </div>
                        <a class="btn btn-sm admin-secondary" href="bookings.php?view=calendar">Open calendar</a>
                    </header>
                    <div class="p-3" id="admin-dashboard-calendar-preview" hidden>
                        <div class="admin-calendar-mini-days admin-muted" aria-hidden="true">
                            <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                        </div>
                        <div class="admin-calendar-mini-days" id="admin-dashboard-calendar-days"></div>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../../src/includes/admin_booking_drawer.php'; ?>
<script src="../assets/js/admin-dashboard.js" type="module"></script>
</body>
</html>
