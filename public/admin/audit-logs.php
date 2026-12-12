<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$pageTitle = 'Audit Logs';
$activePage = 'audit-logs';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-lg-flex align-items-lg-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main admin-audit container-fluid px-3 px-md-4 px-xl-5 py-4 py-md-5">
        <header class="admin-page-heading">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h1 class="admin-title mb-0">Audit Logs</h1>
                <span class="badge text-bg-warning">DEMO DATA</span>
            </div>
            <p class="admin-muted mt-2 mb-0">Review sample administrative actions on booking records.</p>
        </header>

        <form class="admin-panel p-3 p-md-4 mb-4" id="audit-filters" aria-labelledby="audit-filters-title">
            <h2 class="admin-subtitle mb-3" id="audit-filters-title">Filter logs</h2>
            <fieldset disabled>
                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-xl-4">
                        <label class="form-label" for="audit-reference">Booking reference</label>
                        <input class="form-control" type="search" id="audit-reference" placeholder="Search by reference">
                    </div>
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label class="form-label" for="audit-action">Action</label>
                        <select class="form-select" id="audit-action">
                            <option value="">All actions</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <label class="form-label" for="audit-from">From date</label>
                        <input class="form-control" type="date" id="audit-from">
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <label class="form-label" for="audit-to">To date</label>
                        <input class="form-control" type="date" id="audit-to">
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn admin-primary" type="submit">Apply filters</button>
                    <button class="btn admin-secondary" id="audit-reset" type="button">Reset filters</button>
                </div>
            </fieldset>
        </form>

        <section aria-labelledby="audit-results-title">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                <h2 class="admin-subtitle mb-0" id="audit-results-title">Booking activity</h2>
                <p class="admin-muted mb-0">Philippine time</p>
            </div>
            <p class="admin-panel py-4 px-3 p-md-4 mb-3" id="audit-status" role="status" aria-atomic="true">Loading audit logs…</p>
            <div id="audit-results" hidden>
                <div class="admin-panel d-none d-xl-block">
                    <table class="table admin-table admin-audit-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Log ID</th>
                                <th scope="col">Booking Reference</th>
                                <th scope="col">Admin ID</th>
                                <th scope="col">Action</th>
                                <th scope="col">Previous Values</th>
                                <th scope="col">Updated Values</th>
                                <th scope="col">Date &amp; Time</th>
                                <th scope="col">Details</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="row g-3 d-xl-none" id="audit-cards"></div>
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
                        <div class="mt-auto pt-3 admin-list-card-actions"></div>
                    </article>
                </div>
            </template>
        </section>

        <dialog class="admin-panel admin-confirm admin-audit-dialog p-3 p-md-4" id="audit-details" aria-labelledby="audit-details-title">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                <h2 class="admin-subtitle mb-0" id="audit-details-title">Audit log details</h2>
                <form method="dialog">
                    <button class="btn admin-secondary" type="submit" autofocus>Close</button>
                </form>
            </div>
            <section aria-labelledby="audit-activity-title">
                <h3 class="admin-subtitle mb-3" id="audit-activity-title">Activity Information</h3>
                <dl class="admin-fields admin-detail-fields mb-4">
                    <dt>Log ID</dt><dd data-audit-field="audit_id"></dd>
                    <dt>Booking Reference</dt><dd data-audit-field="booking_reference"></dd>
                    <dt>Admin ID</dt><dd data-audit-field="admin_id"></dd>
                    <dt>Action Performed</dt><dd data-audit-field="action"></dd>
                    <dt>Date &amp; Time</dt><dd data-audit-field="action_at"></dd>
                </dl>
            </section>
            <section class="admin-audit-changes pt-3" aria-labelledby="audit-changes-title">
                <h3 class="admin-subtitle mb-3" id="audit-changes-title">Change Details</h3>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <h4 class="admin-table-note fw-bold" id="audit-previous-title">Previous Values</h4>
                        <div data-audit-field="old_values"></div>
                    </div>
                    <div class="col-12 col-md-6">
                        <h4 class="admin-table-note fw-bold" id="audit-updated-title">Updated Values</h4>
                        <div data-audit-field="new_values"></div>
                    </div>
                </div>
            </section>
        </dialog>
    </main>
</div>
<script type="module" src="../assets/js/admin-audit-logs.js"></script>
</body>
</html>
