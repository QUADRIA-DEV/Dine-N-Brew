<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/reports.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
[$filters, $errors] = validateBookingReportFilters($_GET);
$report = null;
$error = '';
if ($errors) {
    http_response_code(400);
    $error = 'Check the highlighted filters and try again.';
} else {
    try {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $report = findBookingReport(adminDatabase(), $filters, $page ?: 1);
    } catch (Throwable $exception) {
        http_response_code(503);
        error_log('Administrator could not retrieve booking reports.');
        $error = 'Booking reports are temporarily unavailable. Apply your filters again to retry.';
    }
}
$records = [];
foreach ($report['rows'] ?? [] as $booking) {
    $records[] = [
        'Booking Reference' => $booking['booking_reference'],
        'Customer Name' => $booking['full_name'],
        'Package' => $booking['package_name'] ?? 'Package unavailable',
        'Event Date' => adminDateTime($booking['preferred_date'], 'M j, Y'),
        'Event Time' => adminDateTime($booking['preferred_time'], 'g:i A') . ' PHT',
        'Number of Guests' => number_format((int) $booking['guest_count']),
        'Package Price' => bookingReportPeso($booking['package_price']),
        'Booking Status' => $booking['status'],
    ];
}
$pageTitle = 'Booking Reports';
$activePage = 'reports';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main admin-workspace container-fluid px-3 px-md-4 px-xxl-5 py-3 py-md-4">
        <header class="admin-page-heading">
            <h1 class="admin-title">Booking Reports</h1>
            <p class="admin-page-description">Review booking counts and package values by event date and status.</p>
            <p class="admin-muted mb-0">Includes archived bookings. Demonstration records are excluded.</p>
        </header>

        <form method="get" action="reports.php" class="admin-panel admin-filter-panel mb-4" aria-labelledby="report-filters-title">
            <h2 id="report-filters-title" class="visually-hidden">Report filters</h2>
            <div class="row g-3 align-items-end">
                <?php foreach (['start_date' => 'Start Date', 'end_date' => 'End Date'] as $field => $label): ?>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                        <input class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" type="date" id="<?= $field ?>" name="<?= $field ?>" min="0001-01-01" max="9999-12-31" value="<?= adminEscape($filters[$field]) ?>" aria-describedby="<?= $field ?>-error"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>>
                        <div class="invalid-feedback" id="<?= $field ?>-error"><?= adminEscape($errors[$field] ?? '') ?></div>
                    </div>
                <?php endforeach; ?>
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="form-label" for="status">Booking Status</label>
                    <select class="form-select<?= isset($errors['status']) ? ' is-invalid' : '' ?>" id="status" name="status" aria-describedby="status-error"<?= isset($errors['status']) ? ' aria-invalid="true"' : '' ?>>
                        <option value="">All statuses</option>
                        <?php foreach (BOOKING_STATUSES as $status): ?>
                            <option value="<?= adminEscape($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= adminEscape($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback" id="status-error"><?= adminEscape($errors['status'] ?? '') ?></div>
                </div>
                <div class="col-12 col-md-6 col-xl-3 d-flex flex-wrap gap-2">
                    <button class="btn admin-primary" type="submit">Apply Filters</button>
                    <a class="btn admin-secondary" href="reports.php">Reset</a>
                </div>
            </div>
            <p class="form-text mb-0 mt-3">Both event dates are inclusive. Leave dates blank to include all event dates. All summaries and records follow the selected filters.</p>
        </form>

        <?php if ($error !== ''): ?>
            <p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p>
        <?php elseif ($report !== null): $summary = $report['summary']; ?>
            <section class="mb-4" aria-labelledby="booking-summary-title">
                <h2 class="admin-subtitle mb-3" id="booking-summary-title">Booking summary</h2>
                <div class="row row-cols-2 row-cols-lg-4 g-3">
                    <?php foreach (['total' => 'Total Bookings', 'pending' => 'Pending Bookings', 'confirmed' => 'Confirmed Bookings', 'cancelled' => 'Cancelled Bookings'] as $key => $label): ?>
                        <div class="col">
                            <dl class="admin-panel admin-summary h-100 mb-0 text-break">
                                <dt><?= $label ?></dt>
                                <dd class="mb-0"><?= number_format($summary[$key]) ?></dd>
                            </dl>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="mb-4" aria-labelledby="financial-summary-title">
                <h2 class="admin-subtitle mb-2" id="financial-summary-title">Financial summary</h2>
                <p class="admin-muted mb-3">Values use each package's current base price once per booking. Historical agreed prices and payments are not stored; these values are not collected revenue.</p>
                <div class="row row-cols-1 row-cols-md-3 g-3">
                    <?php foreach (['total' => 'Total Booking Value', 'confirmed' => 'Confirmed Booking Value', 'pending' => 'Pending Booking Value'] as $key => $label):
                        $missing = $summary[$key === 'total' ? 'unpriced' : $key . '_unpriced'];
                    ?>
                        <div class="col">
                            <dl class="admin-panel admin-summary h-100 mb-0 text-break">
                                <dt><?= $label ?></dt>
                                <dd class="mb-0"><?= bookingReportPeso($summary[$key . '_value'], $summary[$key]) ?></dd>
                                <?php if ($missing): ?><dd class="admin-muted fs-6 fw-normal mb-0"><?= number_format($missing) ?> booking(s) without a recorded price excluded.</dd><?php endif; ?>
                            </dl>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-panel p-3 p-md-4 mb-4" aria-labelledby="status-breakdown-title">
                <h2 class="admin-subtitle mb-2" id="status-breakdown-title">Booking status breakdown</h2>
                <p class="admin-muted mb-3">Each bar shows its share of all matching bookings.</p>
                <?php foreach (['confirmed' => ['Confirmed', 'bg-success'], 'pending' => ['Pending', 'bg-warning'], 'cancelled' => ['Cancelled', 'bg-secondary']] as $key => [$label, $color]):
                    $percentage = $summary['total'] ? round($summary[$key] * 100 / $summary['total'], 2) : 0;
                ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <span id="report-status-<?= $key ?>"><?= $label ?></span>
                            <span><?= number_format($summary[$key]) ?> <span class="admin-muted">(<?= $percentage ?>%)</span></span>
                        </div>
                        <div class="progress" role="progressbar" aria-labelledby="report-status-<?= $key ?>" aria-valuenow="<?= $summary[$key] ?>" aria-valuemin="0" aria-valuemax="<?= max(1, $summary['total']) ?>">
                            <div class="progress-bar <?= $color ?>" style="width: <?= $percentage ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$summary['confirmed'] && !$summary['pending'] && !$summary['cancelled']): ?>
                    <p class="admin-muted mb-0">No Confirmed, Pending, or Cancelled bookings match these filters.</p>
                <?php endif; ?>
                <?php if ($summary['completed'] || $summary['rejected']): ?>
                    <p class="admin-muted mb-0">Totals also include <?= number_format($summary['completed']) ?> Completed and <?= number_format($summary['rejected']) ?> Rejected bookings.</p>
                <?php endif; ?>
            </section>

            <section aria-labelledby="booking-records-title">
                <header class="admin-panel admin-records-heading">
                    <h2 class="admin-subtitle mb-1" id="booking-records-title">Booking records</h2>
                    <?php if ($records): ?><p class="admin-muted mb-0">Showing <?= $report['offset'] + 1 ?>–<?= $report['offset'] + count($records) ?> of <?= number_format($summary['total']) ?> bookings · Philippine time</p><?php endif; ?>
                </header>
                <?php if (!$records): ?>
                    <div class="admin-panel p-4" role="status"><h3 class="admin-subtitle">No matching bookings</h3><p class="admin-muted mb-0">Adjust the event dates or status, or reset the filters to see all actual bookings.</p></div>
                <?php else: ?>
                    <div class="admin-panel d-none d-xl-block">
                        <table class="table admin-table mb-0">
                            <caption class="visually-hidden">Filtered booking records with current package prices</caption>
                            <thead><tr><?php foreach (array_keys($records[0]) as $label): ?><th scope="col"><?= $label ?></th><?php endforeach; ?></tr></thead>
                            <tbody>
                                <?php foreach ($records as $record): ?>
                                    <tr>
                                        <?php foreach ($record as $label => $value): ?>
                                            <td class="text-break"><?php if ($label === 'Booking Status'): ?><span class="admin-badge admin-badge-<?= adminEscape(strtolower(adminStatusLabel($value))) ?>"><?= adminEscape($value) ?></span><?php else: ?><?= adminEscape($value) ?><?php endif; ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="row g-3 d-xl-none">
                        <?php foreach ($records as $record): ?>
                            <div class="col-12 col-md-6">
                                <article class="admin-panel p-3 h-100">
                                    <h3 class="admin-subtitle text-break"><?= adminEscape($record['Booking Reference']) ?></h3>
                                    <p class="text-break mb-3"><?= adminEscape($record['Customer Name']) ?></p>
                                    <dl class="admin-fields admin-detail-fields mb-0">
                                        <?php foreach (array_slice($record, 2, null, true) as $label => $value): ?>
                                            <dt><?= $label ?></dt><dd class="text-break"><?php if ($label === 'Booking Status'): ?><span class="admin-badge admin-badge-<?= adminEscape(strtolower(adminStatusLabel($value))) ?>"><?= adminEscape($value) ?></span><?php else: ?><?= adminEscape($value) ?><?php endif; ?></dd>
                                        <?php endforeach; ?>
                                    </dl>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($report['pages'] > 1): ?>
                        <nav class="d-flex flex-wrap align-items-center gap-3 mt-4" aria-label="Report pagination">
                            <?php if ($report['page'] > 1): ?><a class="btn admin-secondary" href="reports.php?<?= adminEscape(http_build_query($filters + ['page' => $report['page'] - 1])) ?>">Previous</a><?php endif; ?>
                            <span>Page <?= $report['page'] ?> of <?= $report['pages'] ?></span>
                            <?php if ($report['page'] < $report['pages']): ?><a class="btn admin-secondary" rel="next" href="reports.php?<?= adminEscape(http_build_query($filters + ['page' => $report['page'] + 1])) ?>">Next</a><?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
