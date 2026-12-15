<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_bookings.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$listFeedback = $_SESSION['booking_list_feedback'] ?? null;
unset($_SESSION['booking_list_feedback']);
$filters = adminBookingFilters([]);
$result = null;
$error = '';
try {
    $filters = adminBookingFilters($_GET);
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $result = findAdminBookings(adminDatabase(), $filters, $page ?: 1);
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
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main admin-workspace container-fluid px-3 px-md-4 px-xxl-5 py-3 py-md-4">
    <section class="admin-calendar" aria-labelledby="admin-calendar-title" hidden>
        <header class="admin-page-heading">
            <h1 class="admin-title" id="admin-calendar-title">Booking Calendar</h1>
            <p class="admin-page-description">Preferred booking dates and times are shown in Philippine time.</p>
        </header>
        <div class="admin-panel admin-calendar-toolbar mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2 gap-lg-3">
                <h2 class="admin-subtitle admin-calendar-month" id="admin-calendar-month" aria-live="polite" aria-atomic="true"></h2>
                <div class="btn-group" role="group" aria-label="Navigate months">
                    <button class="btn admin-secondary" type="button" data-calendar-step="-1" aria-label="Previous month">Previous</button>
                    <button class="btn admin-secondary" type="button" data-calendar-today>Today</button>
                    <button class="btn admin-secondary" type="button" data-calendar-step="1" aria-label="Next month">Next</button>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-end gap-3">
                <div class="btn-group admin-calendar-views" role="group" aria-label="Calendar view">
                    <button class="btn admin-secondary" type="button" data-calendar-view="month" aria-pressed="true">Month</button>
                    <button class="btn admin-secondary" type="button" data-calendar-view="week" aria-pressed="false">Week</button>
                    <button class="btn admin-secondary" type="button" data-calendar-view="day" aria-pressed="false">Day</button>
                    <button class="btn admin-secondary" type="button" data-calendar-view="agenda" aria-pressed="false">Agenda</button>
                </div>
                <div>
                    <label class="form-label" for="admin-calendar-filter">Booking status</label>
                    <select class="form-select" id="admin-calendar-filter">
                        <option value="">All statuses</option>
                        <?php foreach (BOOKING_STATUSES as $status): ?>
                            <option value="<?= adminEscape($status) ?>"><?= adminEscape(adminStatusLabel($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="admin-calendar-feedback mb-3" id="admin-calendar-feedback" hidden>
            <p id="admin-calendar-message" role="status"></p>
            <button class="btn admin-secondary mt-2" type="button" data-calendar-retry hidden>Try again</button>
            <a class="btn admin-primary mt-2" href="login.php" data-calendar-signin hidden>Sign in</a>
        </div>
        <div id="admin-calendar-results" aria-busy="false">
            <div class="row g-3" aria-labelledby="admin-calendar-month">
                <div class="col-12 col-xl-9">
                    <div class="admin-panel admin-calendar-grid-panel" id="admin-calendar-monthly">
                        <div class="admin-calendar-weekdays" aria-hidden="true">
                            <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                        </div>
                        <div class="admin-calendar-grid" id="admin-calendar-grid"></div>
                    </div>
                    <div class="admin-panel admin-calendar-range mb-3" id="admin-calendar-range" hidden>
                        <h3 class="admin-subtitle mb-0" id="admin-calendar-range-title" aria-live="polite"></h3>
                        <div class="btn-group" role="group" aria-label="Navigate the selected range">
                            <button class="btn admin-secondary btn-sm" type="button" data-calendar-range-step="-1">Previous</button>
                            <button class="btn admin-secondary btn-sm" type="button" data-calendar-range-step="1">Next</button>
                        </div>
                    </div>
                    <div class="d-grid gap-3" id="admin-calendar-agenda" aria-labelledby="admin-calendar-month" hidden></div>
                </div>
                <aside class="col-12 col-xl-3" aria-label="Calendar date details">
                    <section class="admin-panel admin-calendar-date-panel p-3 mb-3 d-none d-xl-block" aria-labelledby="admin-calendar-mini-title">
                        <h3 class="admin-subtitle mb-2" id="admin-calendar-mini-title">Jump to date</h3>
                        <div class="admin-calendar-mini-days admin-muted" aria-hidden="true">
                            <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                        </div>
                        <div class="admin-calendar-mini-days" id="admin-calendar-mini"></div>
                    </section>
                    <section class="admin-panel p-3 mb-3" id="admin-availability-panel" aria-labelledby="availability-title">
                        <h3 class="admin-subtitle" id="availability-title">Date availability</h3>
                        <p class="fw-semibold mt-2" data-availability-date>Select a date</p>
                        <p class="admin-muted small my-2" data-availability-details></p>
                        <form>
                            <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                            <input type="hidden" name="date">
                            <input type="hidden" name="action" value="block">
                            <div class="mb-2">
                                <label class="form-label" for="availability-reason">Reason (optional)</label>
                                <select class="form-select" id="availability-reason" name="reason">
                                    <option value="">No reason</option>
                                    <?php foreach (['Holiday', 'Day Off', 'Private Event', 'Maintenance', 'Other'] as $reason): ?>
                                        <option><?= $reason ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2" hidden>
                                <label class="form-label" for="availability-description">Description (optional)</label>
                                <input class="form-control" name="description" id="availability-description" maxlength="240">
                            </div>
                            <button class="btn admin-primary w-100" type="submit" disabled>Mark as Unavailable</button>
                        </form>
                        <p class="admin-muted small mt-2" role="status" data-availability-status></p>
                    </section>
                    <div id="admin-calendar-selected-day"></div>
                </aside>
            </div>
        </div>
        <details class="admin-panel admin-calendar-legend px-3 py-2 mt-3">
            <summary>Calendar legend</summary>
            <ul class="list-unstyled d-flex flex-wrap gap-3 pt-2 mb-2 small">
                <li>Open: available for requests</li>
                <li><span class="admin-date-key admin-date-unavailable" aria-hidden="true"></span> Administrator unavailable</li>
                <li><span class="admin-date-key admin-date-confirmed" aria-hidden="true"></span> Confirmed booking</li>
                <li><span class="admin-date-key admin-date-holiday" aria-hidden="true"></span> Recurring holiday closure</li>
                <li><span class="admin-date-key admin-date-past" aria-hidden="true"></span> Past date</li>
            </ul>
            <ul class="list-unstyled d-flex flex-wrap gap-3 pt-2 mb-0">
                <li><?php adminStatusBadge('Pending'); ?> Awaiting review</li>
                <li><?php adminStatusBadge('Confirmed'); ?> Approved by staff</li>
                <li><?php adminStatusBadge('Rejected'); ?> Declined by staff</li>
                <li><?php adminStatusBadge('Cancelled'); ?> Cancelled booking</li>
                <li><?php adminStatusBadge('Completed'); ?> Completed booking</li>
            </ul>
        </details>
    </section>
    <div data-admin-bookings-list>
    <header class="admin-page-heading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div><h1 class="admin-title mb-1">Booking Management</h1><p class="admin-page-description mb-0">Review booking requests and manage their status.</p></div>
            <a class="btn admin-secondary" href="archived-bookings.php">Archived bookings</a>
        </div>
    </header>
    <?php if ($listFeedback): ?><p class="alert <?= $listFeedback['success'] ? 'alert-success' : 'alert-danger' ?>" role="<?= $listFeedback['success'] ? 'status' : 'alert' ?>"><?= adminEscape($listFeedback['message']) ?></p><?php endif; ?>
    <form class="admin-panel admin-filter-panel admin-workspace-filters mb-3" action="bookings.php" method="get" aria-labelledby="booking-filters-title">
        <h2 id="booking-filters-title" class="visually-hidden">Filter bookings</h2>
        <div class="row g-2 g-lg-3 align-items-end">
            <div class="col-12 col-md-6 col-xl-3">
                <label class="form-label" for="q">Search bookings</label>
                <input class="form-control" type="search" id="q" name="q" maxlength="160" placeholder="Name, phone, or reference" value="<?= adminEscape($filters['q']) ?>">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <option value="<?= adminEscape($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= adminEscape(adminStatusLabel($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                <label class="form-label" for="preferred_date">Preferred date</label>
                <input class="form-control" type="date" id="preferred_date" name="preferred_date" value="<?= adminEscape($filters['preferred_date']) ?>">
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                <label class="form-label" for="submitted_date">Submission date</label>
                <input class="form-control" type="date" id="submitted_date" name="submitted_date" value="<?= adminEscape($filters['submitted_date']) ?>">
            </div>
            <div class="col-12 col-md-6 col-xl-3 d-flex flex-wrap gap-2">
                <button class="btn admin-primary admin-filter-apply" type="submit">Apply filters</button>
                <a class="btn admin-secondary" href="bookings.php">Reset filters</a>
            </div>
        </div>
    </form>

    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p>
    <?php elseif (!$result['rows']): ?>
        <p class="admin-panel p-4" role="status"><?= array_filter($filters) ? 'No bookings match these filters.' : 'Booking requests will appear here after customers submit them.' ?></p>
    <?php else: ?>
        <header class="admin-panel admin-records-heading">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                <h2 class="admin-subtitle">Booking requests</h2>
                <p class="admin-muted admin-results-count">Showing <?= $result['offset'] + 1 ?>–<?= $result['offset'] + count($result['rows']) ?> of <?= number_format($result['total']) ?> · Philippine time</p>
            </div>
            <div class="admin-booking-status-strip" data-booking-status-strip hidden></div>
        </header>
        <div class="admin-panel admin-records-table d-none d-xl-block">
            <table class="table admin-table mb-0">
                <caption class="visually-hidden">Booking requests, newest first</caption>
                <colgroup>
                    <col class="admin-col-reference">
                    <col class="admin-col-customer">
                    <col class="admin-col-package">
                    <col class="admin-col-schedule">
                    <col class="admin-col-guests">
                    <col class="admin-col-status">
                    <col class="admin-col-submitted">
                    <col class="admin-col-actions">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Reference</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Package</th>
                        <th scope="col">Preferred schedule</th>
                        <th scope="col" class="admin-table-guests">Guests</th>
                        <th scope="col">Status</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['rows'] as $booking): ?>
                        <tr data-calendar-booking data-calendar-status="<?= adminEscape($booking['status']) ?>" data-calendar-date="<?= adminEscape($booking['preferred_date']) ?>">
                            <th scope="row" class="admin-reference"><?= adminEscape($booking['booking_reference']) ?></th>
                            <td>
                                <strong data-calendar-name><?= adminEscape($booking['full_name']) ?></strong><br>
                                <span class="admin-muted"><?= adminEscape($booking['contact_number']) ?></span>
                            </td>
                            <td>
                                <?= adminEscape($booking['package_name']) ?><br>
                                <span class="admin-table-note"><?= adminEscape($booking['booking_purpose']) ?></span>
                            </td>
                            <td class="admin-table-date"><?= adminDateTime($booking['preferred_date'], 'M j, Y') ?><br><time class="admin-table-note" datetime="<?= adminDateTime($booking['preferred_time'], 'H:i') ?>" data-calendar-time><?= adminDateTime($booking['preferred_time'], 'g:i A') ?></time></td>
                            <td class="admin-table-guests"><?= number_format((int) $booking['guest_count']) ?></td>
                            <td><?php adminStatusBadge($booking['status']); ?></td>
                            <td class="admin-table-date">
                                <time datetime="<?= adminDateTime($booking['created_at'], DATE_ATOM, true) ?>" data-booking-submitted><?= adminDateTime($booking['created_at'], 'M j, Y', true) ?><span class="admin-table-note d-block"><?= adminDateTime($booking['created_at'], 'g:i A', true) ?></span></time>
                            </td>
                            <td><?php adminBookingRowActions($booking); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="row g-3 d-xl-none mt-0">
            <?php foreach ($result['rows'] as $booking): ?>
                <div class="col-12 col-md-6">
                    <article class="admin-panel p-3 h-100 d-flex flex-column">
                        <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start mb-1">
                            <h3 class="admin-subtitle">#<?= (int) $booking['id'] ?> · <?= adminEscape($booking['full_name']) ?></h3>
                            <?php adminStatusBadge($booking['status']); ?>
                        </div>
                        <p class="admin-muted mb-3"><?= adminEscape($booking['contact_number']) ?></p>
                        <dl class="admin-fields admin-detail-fields mb-3">
                            <dt>Package</dt><dd><?= adminEscape($booking['package_name']) ?></dd>
                            <dt>Preferred schedule</dt><dd><?= adminDateTime($booking['preferred_date'], 'M j, Y') ?> · <?= adminDateTime($booking['preferred_time'], 'g:i A') ?></dd>
                            <dt>Guests</dt><dd><?= number_format((int) $booking['guest_count']) ?></dd>
                            <dt>Purpose</dt><dd><?= adminEscape($booking['booking_purpose']) ?></dd>
                            <dt>Submitted</dt><dd><?= adminDateTime($booking['created_at'], 'M j, Y · g:i A', true) ?></dd>
                        </dl>
                        <div class="mt-auto pt-2 admin-list-card-actions">
                            <?php adminBookingRowActions($booking); ?>
                        </div>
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
                    <a class="btn admin-secondary" rel="next" href="bookings.php?<?= adminEscape(http_build_query($filters + ['page' => $result['page'] + 1])) ?>">Next</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    </div>
    </main>
</div>
<?php require __DIR__ . '/../../src/includes/admin_booking_drawer.php'; ?>
<script src="../assets/js/admin-calendar.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-calendar.js') ?>" type="module"></script>
</body>
</html>
