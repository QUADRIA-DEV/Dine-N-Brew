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
            if (authenticateAdministrator(database(), $identifier, $password)) {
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
<main id="main" class="admin-login container d-flex align-items-center justify-content-center py-4 py-md-5">
    <div class="admin-panel admin-login-panel p-4 p-md-5">
        <a class="admin-brand d-inline-block mb-3" href="../index.php">Dine N’ Brew</a>
        <h1 class="admin-title mb-4">Administrator login</h1>
        <?php if (isset($_GET['logged_out'])): ?>
            <p class="alert alert-success" role="status">You’ve been logged out.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p>
        <?php endif; ?>
        <form action="login.php" method="post" class="d-grid gap-3">
            <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
            <div>
                <label for="username" class="form-label">Username</label>
                <input id="username" name="username" class="form-control" autocomplete="username" maxlength="64" value="<?= adminEscape($username) ?>" required>
            </div>
            <div>
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" class="form-control" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn admin-primary" type="submit">Log in</button>
        </form>
    </div>
</main>
</body>
</html>
