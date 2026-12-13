<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_feedback.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$feedback = null; $error = '';
try { $feedback = $id === false ? null : findAdminFeedbackById(adminDatabase(), $id); } catch (Throwable $exception) { http_response_code(503); error_log('Administrator could not read feedback detail.'); $error = 'Feedback details are temporarily unavailable.'; }
if ($feedback === null && $error === '') { http_response_code(404); $error = 'This feedback record could not be found.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $feedback && !$feedback['is_archived']) {
    if (!validAdminCsrf($_POST['csrf_token'] ?? null)) { http_response_code(403); $error = 'Your session token is invalid. Reload and try again.'; }
    else { try { archiveFeedback(adminDatabase(), (int) $feedback['feedback_id'], (int) $administrator['admin_id']); $_SESSION['feedback_notice'] = ['success' => true, 'message' => 'Feedback was archived.']; header('Location: feedback.php', true, 303); exit; } catch (Throwable $exception) { error_log('Administrator could not archive feedback.'); $error = 'Feedback could not be archived. It may already be archived.'; } }
}
$confirmArchive = $feedback && !$feedback['is_archived'] && ($_GET['action'] ?? '') === 'archive';
$pageTitle = $feedback ? 'Feedback details' : 'Feedback'; $activePage = 'feedback';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-lg-flex align-items-lg-start"><?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?><main id="main" class="admin-main container-fluid px-3 px-md-4 px-xl-5 py-4 py-md-5">
<header class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3"><div><a class="admin-text-link d-inline-block mb-2" href="feedback.php<?= $feedback && $feedback['is_archived'] ? '?view=archived' : '' ?>">Back to feedback</a><h1 class="admin-title">Feedback details</h1></div><?php if ($feedback && !$feedback['is_archived']): ?><a class="btn admin-danger" href="feedback-detail.php?id=<?= (int) $feedback['feedback_id'] ?>&amp;action=archive">Archive</a><?php endif; ?></header>
<?php if ($error !== ''): ?><p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p><?php elseif ($confirmArchive): ?><dialog open id="feedback-archive-confirmation" class="admin-panel admin-confirm p-3 p-md-4"><h2 class="admin-subtitle">Archive this feedback?</h2><p>It will be removed from the active feedback list but preserved for review.</p><form method="post" class="d-flex flex-wrap gap-2"><input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>"><button class="btn admin-danger" type="submit">Archive feedback</button><a class="btn admin-secondary" href="feedback-detail.php?id=<?= (int) $feedback['feedback_id'] ?>" autofocus>Cancel</a></form></dialog><?php endif; ?>
<?php if ($feedback): ?><div class="row g-3"><section class="col-12 col-md-6"><div class="admin-panel h-100 p-3 p-md-4"><h2 class="admin-subtitle mb-3">Customer information</h2><dl class="admin-fields admin-detail-fields mb-0"><dt>Name</dt><dd><?= adminEscape($feedback['customer_name']) ?></dd><dt>Email</dt><dd><?= $feedback['customer_email'] ? adminEscape($feedback['customer_email']) : 'Not provided' ?></dd><dt>Category</dt><dd><?= adminEscape(FEEDBACK_TYPES[$feedback['feedback_type']]) ?></dd><dt>Package</dt><dd><?= $feedback['package_name'] ? adminEscape($feedback['package_name']) : 'Not applicable' ?></dd><dt>Rating</dt><dd><?= (int) $feedback['rating'] ?> / 5</dd><dt>Booking</dt><dd><?= $feedback['booking_id'] ? '#' . (int) $feedback['booking_id'] : 'Not linked' ?></dd><dt>Submitted</dt><dd><?= adminDateTime($feedback['submitted_at'], 'M j, Y g:i A', true) ?> PHT</dd><?php if ($feedback['is_archived']): ?><dt>Archived</dt><dd><?= adminDateTime($feedback['archived_at'], 'M j, Y g:i A', true) ?> PHT<?= $feedback['archived_by_name'] ? ' by ' . adminEscape($feedback['archived_by_name']) : '' ?></dd><?php endif; ?></dl></div></section><section class="col-12 col-md-6"><div class="admin-panel h-100 p-3 p-md-4"><h2 class="admin-subtitle mb-3">Feedback message</h2><p class="admin-preserve-lines mb-0"><?= adminEscape($feedback['message']) ?></p></div></section></div><?php endif; ?>
</main></div></body></html>
