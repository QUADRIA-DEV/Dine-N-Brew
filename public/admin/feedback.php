<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_feedback.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$archived = ($_GET['view'] ?? '') === 'archived';
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$error = !in_array($type, array_keys(FEEDBACK_TYPES), true) && $type !== '' ? 'Choose a valid feedback category.' : '';
try {
    $feedbackRows = $error === '' ? findAdminFeedback(adminDatabase(), $archived, $type) : [];
} catch (Throwable $exception) {
    http_response_code(503);
    error_log('Administrator could not read feedback.');
    $feedbackRows = [];
    $error = 'Feedback is temporarily unavailable. Reload the page to try again.';
}
$notice = $_SESSION['feedback_notice'] ?? null;
unset($_SESSION['feedback_notice']);
$pageTitle = $archived ? 'Archived Feedback' : 'Feedback Management';
$activePage = 'feedback';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xl-5 py-4 py-md-5">
        <header class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div><h1 class="admin-title mb-1"><?= adminEscape($pageTitle) ?></h1><p class="admin-muted mb-0"><?= $archived ? 'Archived records remain available for review.' : 'Review and archive customer feedback.' ?></p></div>
            <a class="btn admin-secondary" href="feedback.php?<?= adminEscape(http_build_query($archived ? ['type' => $type] : ['view' => 'archived', 'type' => $type])) ?>"><?= $archived ? 'Active feedback' : 'Archived feedback' ?></a>
        </header>
        <?php if ($notice): ?><p class="alert <?= $notice['success'] ? 'alert-success' : 'alert-danger' ?>" role="status"><?= adminEscape($notice['message']) ?></p><?php endif; ?>
        <form class="admin-panel p-3 p-md-4 mb-4" method="get"><input type="hidden" name="view" value="<?= $archived ? 'archived' : '' ?>"><label class="form-label" for="feedback-type">Feedback category</label><div class="d-flex flex-wrap gap-2"><select class="form-select" id="feedback-type" name="type" style="max-width: 20rem"><option value="">All categories</option><?php foreach (FEEDBACK_TYPES as $value => $label): ?><option value="<?= adminEscape($value) ?>"<?= $type === $value ? ' selected' : '' ?>><?= adminEscape($label) ?></option><?php endforeach; ?></select><button class="btn admin-primary" type="submit">Apply filter</button></div></form>
        <?php if ($error !== ''): ?><p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p>
        <?php elseif (!$feedbackRows): ?><section class="admin-panel p-4 text-center"><h2 class="admin-subtitle">No <?= $archived ? 'archived' : 'active' ?> feedback</h2><p class="admin-muted mb-0"><?= $archived ? 'Archived feedback will appear here.' : 'New customer feedback will appear here.' ?></p></section>
        <?php else: ?>
            <div class="admin-panel d-none d-xl-block"><table class="table admin-table mb-0"><thead><tr><th>Customer</th><th>Category</th><th>Package</th><th>Rating</th><th>Feedback</th><th>Submitted</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($feedbackRows as $feedback): ?><tr><td><?= adminEscape($feedback['customer_name']) ?></td><td><?= adminEscape(FEEDBACK_TYPES[$feedback['feedback_type']]) ?></td><td><?= adminEscape($feedback['package_name'] ?: '—') ?></td><td><?= (int) $feedback['rating'] ?>/5</td><td><?= adminEscape(feedbackPreview($feedback['message'])) ?></td><td><?= adminDateTime($feedback['submitted_at'], 'M j, Y g:i A', true) ?></td><td><a class="btn btn-sm admin-secondary" href="feedback-detail.php?id=<?= (int) $feedback['feedback_id'] ?>">View details</a></td></tr><?php endforeach; ?>
            </tbody></table></div>
            <div class="row g-3 d-xl-none"><?php foreach ($feedbackRows as $feedback): ?><div class="col-12 col-md-6"><article class="admin-panel p-3 h-100 d-flex flex-column"><h2 class="admin-subtitle"><?= adminEscape($feedback['customer_name']) ?> · <?= (int) $feedback['rating'] ?>/5</h2><p class="admin-table-note mb-2"><?= adminEscape(FEEDBACK_TYPES[$feedback['feedback_type']]) ?><?= $feedback['package_name'] ? ' · ' . adminEscape($feedback['package_name']) : '' ?></p><p><?= adminEscape(feedbackPreview($feedback['message'])) ?></p><p class="admin-table-note">Submitted <?= adminDateTime($feedback['submitted_at'], 'M j, Y g:i A', true) ?></p><div class="mt-auto pt-3 admin-list-card-actions"><a class="btn btn-sm admin-secondary" href="feedback-detail.php?id=<?= (int) $feedback['feedback_id'] ?>">View details</a></div></article></div><?php endforeach; ?></div>
        <?php endif; ?>
    </main>
</div>
</body></html>
