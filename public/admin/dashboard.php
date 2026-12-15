<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_dashboard.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$dashboard = null;
try {
    $dashboard = findAdminDashboard(adminDatabase(), $now);
} catch (Throwable $exception) {
    error_log('Administrator dashboard could not retrieve booking data.');
    http_response_code(503);
}
$summary = ['Total' => 'Total Bookings', 'Pending' => 'Pending', 'Confirmed' => 'Confirmed', 'Cancelled' => 'Cancelled'];
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <div class="admin-dashboard-workspace flex-xl-fill">
        <header class="admin-dashboard-topbar d-flex align-items-center justify-content-between gap-3 px-3 px-md-4 px-xxl-5" aria-label="Dashboard tools">
            <form class="admin-dashboard-search flex-grow-1" action="bookings.php" method="get" role="search">
                <label class="visually-hidden" for="dashboard-booking-search">Search bookings by customer, phone number, or booking ID</label>
                <div class="input-group">
                    <input class="form-control" id="dashboard-booking-search" name="q" type="search" placeholder="Customer, phone, or booking ID" maxlength="160">
                    <button class="btn admin-primary" type="submit">Search</button>
                </div>
            </form>
            <div class="d-none d-md-block text-end">
                <span class="admin-muted small d-block">Administrator</span>
                <span class="fw-semibold"><?= adminEscape($administrator['username']) ?></span>
            </div>
        </header>
        <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xxl-5 py-4">
            <header class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h1 class="admin-title">Dashboard</h1>
                    <time class="admin-muted small d-block mt-1" datetime="<?= $now->format('Y-m-d') ?>"><?= $now->format('D, M j, Y') ?> · Philippine time</time>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn admin-secondary" href="packages.php">Manage packages</a>
                    <a class="btn admin-primary" href="bookings.php">Manage bookings</a>
                </div>
            </header>
            <?php if ($dashboard === null): ?>
                <div class="alert alert-danger" role="alert">Dashboard data is temporarily unavailable. <a class="alert-link" href="dashboard.php">Reload dashboard</a> to try again.</div>
            <?php else: ?>
                <section class="mb-4" aria-labelledby="booking-overview">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                        <h2 id="booking-overview" class="admin-subtitle">Booking overview</h2>
                        <span class="admin-muted small">All actual bookings, including archived</span>
                    </div>
                    <ul class="list-unstyled row row-cols-2 row-cols-md-4 g-3 mb-0">
                        <?php foreach ($summary as $status => $label): ?>
                            <li class="col">
                                <a class="admin-panel admin-summary d-block h-100" href="bookings.php<?= $status === 'Total' ? '' : '?status=' . adminEscape($status) ?>">
                                    <dl class="mb-0" data-summary="<?= adminEscape(strtolower($status)) ?>">
                                        <dt><?= adminEscape($label) ?></dt>
                                        <dd class="mb-0"><?= number_format($dashboard['counts'][$status]) ?></dd>
                                    </dl>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="d-flex flex-wrap gap-3 mt-3 small admin-muted">
                        <?php foreach (['Rejected', 'Completed'] as $status): ?>
                            <a class="admin-text-link" href="bookings.php?status=<?= $status ?>"><?= $status ?> <strong><?= number_format($dashboard['counts'][$status]) ?></strong></a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <div class="row g-4">
                    <div class="col-12 col-lg-8">
                        <section class="admin-dashboard-section" aria-labelledby="booking-activity-title">
                            <?php $activityTotal = array_sum(array_column($dashboard['activity'], 'count')); ?>
                            <header class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
                                <div>
                                    <h2 class="admin-subtitle" id="booking-activity-title">Booking activity</h2>
                                    <p class="admin-muted small mt-1">Requests submitted over the last 7 days · Philippine time</p>
                                </div>
                                <span class="admin-activity-total"><strong><?= number_format($activityTotal) ?></strong> requests</span>
                            </header>
                            <?php if (!$activityTotal): ?>
                                <p class="admin-muted small mb-3" role="status">No booking requests were submitted in the last seven days.</p>
                            <?php endif; ?>
                            <?php $chartMax = max(1, ...array_column($dashboard['activity'], 'count')); ?>
                            <div class="admin-activity-chart" role="list" aria-label="Daily booking requests">
                                <?php foreach ($dashboard['activity'] as $day): ?>
                                    <div class="admin-activity-day" role="listitem" aria-label="<?= adminEscape($day['label']) ?>: <?= $day['count'] ?> requests">
                                        <span class="admin-activity-count"><?= number_format($day['count']) ?></span>
                                        <div class="admin-activity-track" aria-hidden="true">
                                            <div class="admin-activity-bar<?= $day['date'] === $now->format('Y-m-d') ? ' is-today' : '' ?>" style="height: <?= round($day['count'] / $chartMax * 100, 2) ?>%"></div>
                                        </div>
                                        <time datetime="<?= $day['date'] ?>"><?= adminEscape($day['label']) ?></time>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <section class="admin-dashboard-section mt-4" aria-labelledby="admin-recent-title">
                            <header class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h2 class="admin-subtitle" id="admin-recent-title">Recent bookings</h2>
                                <a class="admin-text-link small" href="bookings.php">View all bookings</a>
                            </header>
                            <?php if (!$dashboard['recent']): ?>
                                <p class="admin-muted py-3" role="status">No active booking requests yet. New requests will appear here.</p>
                            <?php else: ?>
                                <table class="table admin-table d-none d-xl-table mb-0" id="admin-recent-bookings">
                                    <caption class="visually-hidden">The five latest non-archived booking requests, ordered by submission time</caption>
                                    <colgroup><col class="admin-dashboard-reference-col"><col><col class="admin-dashboard-package-col"><col><col></colgroup>
                                    <thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Package</th><th scope="col">Event date</th><th scope="col">Status</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($dashboard['recent'] as $booking): ?>
                                            <tr>
                                                <td><a class="admin-text-link" href="booking.php?id=<?= (int) $booking['id'] ?>&amp;return=bookings" data-calendar-booking-link><?= adminEscape($booking['booking_reference']) ?></a></td>
                                                <td><?= adminEscape($booking['full_name']) ?></td>
                                                <td><?= adminEscape($booking['package_name'] ?? 'Package unavailable') ?></td>
                                                <td><?= adminEscape(adminDateTime($booking['preferred_date'], 'M j, Y')) ?></td>
                                                <td><?php adminStatusBadge($booking['status'], $booking['status'] === 'Declined' ? 'Rejected' : $booking['status']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <ul class="list-unstyled d-xl-none mb-0 admin-dashboard-mobile-bookings">
                                    <?php foreach ($dashboard['recent'] as $booking): ?>
                                        <li class="py-3">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <a class="admin-text-link" href="booking.php?id=<?= (int) $booking['id'] ?>&amp;return=bookings" data-calendar-booking-link><?= adminEscape($booking['booking_reference']) ?></a>
                                                <?php adminStatusBadge($booking['status'], $booking['status'] === 'Declined' ? 'Rejected' : $booking['status']); ?>
                                            </div>
                                            <p class="fw-semibold mt-2"><?= adminEscape($booking['full_name']) ?></p>
                                            <p class="admin-muted small mt-1"><?= adminEscape($booking['package_name'] ?? 'Package unavailable') ?> · <?= adminEscape(adminDateTime($booking['preferred_date'], 'M j, Y')) ?></p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>
                    </div>
                    <div class="col-12 col-lg-4">
                        <section class="admin-dashboard-section" aria-labelledby="upcoming-events-title">
                            <header class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h2 class="admin-subtitle" id="upcoming-events-title">Upcoming events</h2>
                                <span class="admin-muted small">Confirmed</span>
                            </header>
                            <?php if (!$dashboard['upcoming']): ?>
                                <p class="admin-muted py-3" role="status">No upcoming confirmed events. Confirmed bookings will appear here as their event dates approach.</p>
                            <?php else: ?>
                                <ul class="list-unstyled mb-0 admin-upcoming-list">
                                    <?php foreach ($dashboard['upcoming'] as $booking): ?>
                                        <li class="py-3">
                                            <time class="admin-event-date" datetime="<?= adminEscape($booking['preferred_date']) ?>"><?= adminEscape(adminDateTime($booking['preferred_date'], 'D, M j, Y')) ?></time>
                                            <a class="d-block fw-semibold mt-2 admin-text-link" href="booking.php?id=<?= (int) $booking['id'] ?>&amp;return=bookings" data-calendar-booking-link><?= adminEscape($booking['full_name']) ?></a>
                                            <p class="admin-muted small mt-1"><?= adminEscape($booking['package_name'] ?? 'Package unavailable') ?></p>
                                            <p class="admin-muted small mt-2"><?= adminEscape(adminDateTime($booking['preferred_time'], 'g:i A')) ?> PHT <span aria-hidden="true">·</span> <?= number_format((int) $booking['guest_count']) ?> guests</p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>
                        <section class="admin-dashboard-section mt-4" aria-labelledby="admin-dashboard-calendar-title">
                            <header class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h2 class="admin-subtitle" id="admin-dashboard-calendar-title">Booking calendar</h2>
                                    <p class="admin-muted small mt-1" id="admin-dashboard-calendar-month"></p>
                                </div>
                                <a class="admin-text-link small" href="bookings.php?view=calendar">Open calendar</a>
                            </header>
                            <div id="admin-dashboard-calendar-preview" hidden>
                                <div class="admin-calendar-mini-days admin-muted" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
                                <div class="admin-calendar-mini-days" id="admin-dashboard-calendar-days"></div>
                                <ul class="admin-mini-calendar-legend list-unstyled d-flex flex-wrap gap-2 gap-md-3 mb-0 mt-3" aria-label="Calendar date legend">
                                    <li><span class="admin-date-key admin-date-unavailable" aria-hidden="true"></span>Unavailable</li>
                                    <li><span class="admin-date-key admin-date-confirmed" aria-hidden="true"></span>Confirmed</li>
                                    <li><span class="admin-date-key admin-date-holiday" aria-hidden="true"></span>Holiday</li>
                                </ul>
                            </div>
                            <noscript><p class="admin-muted small">Open the calendar to review event dates.</p></noscript>
                        </section>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../../src/includes/admin_booking_drawer.php'; ?>
<script src="../assets/js/admin-dashboard.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-dashboard.js') ?>" type="module"></script>
</body>
</html>
