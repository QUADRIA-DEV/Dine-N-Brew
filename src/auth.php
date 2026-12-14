<?php
require_once __DIR__ . '/../config/database.php';

function startAdminSession(): void
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    session_name('dnbAdmin');
    session_start([
        'cache_limiter' => '',
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'use_trans_sid' => 0,
        'cookie_lifetime' => 0,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $now = time();
    if (isset($_SESSION['administrator']) && ($now - $_SESSION['last_active'] >= 1800 || $now - $_SESSION['signed_in'] >= 28800)) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['administrator'])) $_SESSION['last_active'] = $now;
    $_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
}

function requireAdministrator(): array
{
    startAdminSession();
    if (!isset($_SESSION['administrator'])) {
        header('Location: ../admin/login.php', true, 303);
        exit;
    }
    return $_SESSION['administrator'];
}

function validAdminCsrf(mixed $token): bool
{
    return is_string($token) && hash_equals($_SESSION['admin_csrf'], $token);
}

function normalizeAdminUsername(mixed $value): string
{
    if (!is_string($value)) return '';
    $username = strtolower(trim($value));
    return preg_match('/\A[a-z0-9][a-z0-9._-]{2,63}\z/', $username) ? $username : '';
}

function authenticateAdministrator(PDO $db, string $username, string $password, bool $establishSession = true): bool
{
    $query = $db->prepare('SELECT admin_id, username, password_hash, failed_attempts, failure_window_until FROM admins WHERE username = ? AND is_active = TRUE');
    $query->execute([$username]);
    $account = $query->fetch();
    $now = time();
    $locked = $account && $account['failure_window_until'] > $now && $account['failed_attempts'] >= 8;
    // A fixed hash makes password verification do comparable work for unknown accounts.
    $fallbackHash = '$2y$12$u.aJ7aNchEsapits4ErPW.slgrIpruB4EkgciY5IxBGLRMYgs/rVe';
    $validPassword = password_verify($password, $account && !$locked ? $account['password_hash'] : $fallbackHash);
    if (!$account || $locked) return false;
    if (!$validPassword) {
        $failure = $db->prepare('UPDATE admins SET
            failed_attempts = CASE WHEN failure_window_until <= ? THEN 1 ELSE failed_attempts + 1 END,
            failure_window_until = CASE WHEN failure_window_until <= ? THEN ? ELSE failure_window_until END
            WHERE admin_id = ?');
        $failure->execute([$now, $now, $now + 900, $account['admin_id']]);
        return false;
    }
    $reset = $db->prepare('UPDATE admins SET failed_attempts = 0, failure_window_until = 0 WHERE admin_id = ?');
    $reset->execute([$account['admin_id']]);
    if (!$establishSession) return true;
    if (!session_regenerate_id(true)) throw new RuntimeException('Could not rotate the administrator session.');
    $_SESSION = [
        'administrator' => ['id' => (int) $account['admin_id'], 'username' => $account['username']],
        'signed_in' => $now,
        'last_active' => $now,
        'admin_csrf' => bin2hex(random_bytes(32)),
    ];
    return true;
}

function endAdminSession(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
}

function verifyAdministratorPassword(PDO $db, int $adminId, string $password): bool
{
    $query = $db->prepare('SELECT username FROM admins WHERE admin_id = ? AND is_active = TRUE');
    $query->execute([$adminId]);
    $username = $query->fetchColumn();
    return is_string($username) && authenticateAdministrator($db, $username, $password, false);
}
