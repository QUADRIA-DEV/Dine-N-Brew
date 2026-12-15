<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$pageTitle = 'Audit Logs';
$activePage = 'audit-logs';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main admin-workspace admin-audit container-fluid px-3 px-md-4 px-xxl-5 py-3 py-md-4">
        <header class="admin-page-heading">
            <h1 class="admin-title mb-0">Audit Logs</h1>
            <p class="admin-page-description">Review administrative activity on booking records.</p>
        </header>

        <form class="admin-panel admin-filter-panel admin-workspace-filters mb-3" id="audit-filters" aria-labelledby="audit-filters-title">
            <h2 class="visually-hidden" id="audit-filters-title">Filter logs</h2>
            <fieldset disabled>
                <div class="row g-2 g-lg-3 align-items-end">
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="form-label" for="audit-reference">Booking reference</label>
                        <input class="form-control" type="search" id="audit-reference" placeholder="Search by reference">
                    </div>
                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="audit-action">Action</label>
                        <select class="form-select" id="audit-action">
                            <option value="">All actions</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                        <label class="form-label" for="audit-from">From date</label>
                        <input class="form-control" type="date" id="audit-from">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                        <label class="form-label" for="audit-to">To date</label>
                        <input class="form-control" type="date" id="audit-to">
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 d-flex flex-wrap gap-2">
                        <button class="btn admin-primary admin-filter-apply" type="submit">Apply filters</button>
                        <button class="btn admin-secondary" id="audit-reset" type="button">Reset filters</button>
                    </div>
                </div>
            </fieldset>
        </form>

        <section aria-labelledby="audit-results-title">
            <div class="admin-panel admin-records-heading d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                <h2 class="admin-subtitle mb-0" id="audit-results-title">Booking activity</h2>
                <p class="admin-muted admin-results-count mb-0" id="audit-results-count">Philippine time</p>
            </div>
            <p class="admin-panel py-4 px-3 p-md-4 mb-3" id="audit-status" role="status" aria-atomic="true">Audit log data is currently unavailable.</p>
            <div id="audit-results" hidden>
                <div class="admin-panel admin-records-table d-none d-xl-block">
                    <table class="table admin-table admin-audit-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="admin-audit-id">Log ID</th>
                                <th scope="col">Booking Reference</th>
                                <th scope="col" class="admin-audit-id">Admin ID</th>
                                <th scope="col">Action</th>
                                <th scope="col">Previous Values</th>
                                <th scope="col">Updated Values</th>
                                <th scope="col" class="admin-audit-date">Date &amp; Time</th>
                                <th scope="col">Details</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="row g-3 d-xl-none mt-0" id="audit-cards"></div>
            </div>
            <template id="audit-card-template">
                <div class="col-12 col-md-6">
                    <article class="admin-panel p-3 h-100 d-flex flex-column">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <h3 class="admin-subtitle mb-0" data-audit-field="booking_reference"></h3>
                            <span data-audit-field="action"></span>
                        </div>
                        <dl class="admin-fields admin-detail-fields mb-3">
                            <dt>Log ID</dt><dd data-audit-field="audit_id"></dd>
                            <dt>Admin ID</dt><dd data-audit-field="admin_id"></dd>
                            <dt>Date &amp; Time</dt><dd data-audit-field="action_at"></dd>
                            <dt>Previous Values</dt><dd data-audit-field="old_values"></dd>
                            <dt>Updated Values</dt><dd data-audit-field="new_values"></dd>
                        </dl>
                        <div class="mt-auto pt-2 admin-list-card-actions"></div>
                    </article>
                </div>
            </template>
        </section>
    </main>
</div>
<aside class="offcanvas offcanvas-end admin-detail-drawer admin-audit-drawer" tabindex="-1" id="audit-details" aria-labelledby="audit-details-title">
    <header class="offcanvas-header">
        <h2 class="admin-subtitle mb-0" id="audit-details-title" data-admin-drawer-title tabindex="-1">Audit log details</h2>
        <button class="btn admin-secondary" type="button" data-bs-dismiss="offcanvas">Close</button>
    </header>
    <div class="offcanvas-body">
        <section aria-labelledby="audit-activity-title">
            <h3 class="admin-subtitle mb-3" id="audit-activity-title">Activity information</h3>
            <dl class="admin-fields admin-audit-activity mb-0">
                <div class="admin-audit-activity-key">
                    <dt>Booking reference</dt>
                    <dd data-audit-field="booking_reference"></dd>
                </div>
                <div class="admin-audit-activity-key">
                    <dt>Action performed</dt>
                    <dd data-audit-field="action"></dd>
                </div>
                <div>
                    <dt>Log ID</dt>
                    <dd data-audit-field="audit_id"></dd>
                </div>
                <div>
                    <dt>Admin ID</dt>
                    <dd data-audit-field="admin_id"></dd>
                </div>
                <div class="admin-audit-activity-date">
                    <dt>Date &amp; time</dt>
                    <dd data-audit-field="action_at"></dd>
                </div>
            </dl>
        </section>
        <section class="admin-audit-changes" aria-labelledby="audit-changes-title">
            <h3 class="admin-subtitle mb-0" id="audit-changes-title">Change details</h3>
            <div id="audit-change-comparison"></div>
        </section>
    </div>
</aside>
<script type="module" src="../assets/js/admin-audit-logs.js"></script>
</body>
</html>
