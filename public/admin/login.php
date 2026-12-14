<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

startAdminSession();
if (isset($_SESSION['administrator'])) {
    header('Location: dashboard.php', true, 303);
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawUsername = $_POST['username'] ?? '';
    $username = is_string($rawUsername) ? substr(trim($rawUsername), 0, 64) : '';
    $password = $_POST['password'] ?? '';
    $identifier = normalizeAdminUsername($rawUsername);
    if (!validAdminCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'Your session expired. Please try signing in again.';
    } elseif ($username === '' || $password === '') {
        http_response_code(422);
        $error = 'Enter your username and password.';
    } elseif ($identifier === '' || !is_string($password) || strlen($password) > 72 || str_contains($password, "\0")) {
        http_response_code(401);
        $error = 'Unable to sign in with those credentials.';
    } else {
        try {
            if (authenticateAdministrator(adminDatabase(), $identifier, $password)) {
                header('Location: dashboard.php', true, 303);
                exit;
            }
            http_response_code(401);
            $error = 'Unable to sign in with those credentials. If you’ve tried several times, wait 15 minutes before trying again.';
        } catch (Throwable $exception) {
            error_log('Administrator login failed due to a server error.');
            http_response_code(503);
            $error = 'Sign-in is temporarily unavailable. Please try again later.';
        }
    }
}
$pageTitle = 'Administrator login';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<main id="main" class="admin-login d-flex align-items-center justify-content-center">
    <div class="admin-login-panel w-100">
        <a class="admin-login-brand d-inline-flex align-items-center" href="../index.php" aria-label="Dine N’ Brew home">
            <?php $brandAssetPath = '../assets/img/home'; require __DIR__ . '/../../src/includes/brand_badge.php'; ?>
            <span>DINE N’ BREW</span>
        </a>
        <header class="admin-login-heading">
            <h1 class="admin-title">Administrator login</h1>
            <p>Welcome back! Let’s get ready for the next gathering.</p>
        </header>
        <?php if (isset($_GET['logged_out'])): ?>
            <p class="alert alert-success" role="status">You’ve been logged out.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p>
        <?php endif; ?>
        <form action="login.php" method="post" class="d-grid gap-3" data-admin-login>
            <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
            <div>
                <label for="username" class="form-label">Username</label>
                <input id="username" name="username" class="form-control" autocomplete="username" maxlength="64" value="<?= adminEscape($username) ?>" aria-describedby="username-error" required>
                <div class="invalid-feedback" id="username-error">Enter your username.</div>
            </div>
            <div>
                <label for="password" class="form-label">Password</label>
                <div class="input-group has-validation">
                    <input id="password" name="password" class="form-control" type="password" autocomplete="current-password" aria-describedby="password-error" required>
                    <button type="button" class="btn admin-secondary" aria-controls="password" aria-label="Show password" data-admin-password-toggle hidden>Show</button>
                    <div class="invalid-feedback" id="password-error">Enter your password.</div>
                </div>
            </div>
            <button class="btn admin-primary" type="submit">Log in</button>
        </form>
        <p class="visually-hidden" role="status" id="admin-login-progress"></p>
        <a class="admin-login-back d-inline-block" href="../index.php">Back to the website</a>
    </div>
</main>
</body>
</html>
