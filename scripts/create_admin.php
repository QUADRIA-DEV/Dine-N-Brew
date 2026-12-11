<?php
require_once __DIR__ . '/../src/auth.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$username = normalizeAdminUsername($argv[1] ?? null);
if ($argc !== 2 || $username === '') {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <username>\nUse 3–64 letters, numbers, periods, hyphens, or underscores, starting with a letter or number.\n");
    exit(1);
}

$interactive = stream_isatty(STDIN);
if ($interactive) {
    exec('stty -echo', $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, "Could not hide the password prompt. Use a terminal or pipe the password through standard input.\n");
        exit(1);
    }
}
try {
    if ($interactive) fwrite(STDERR, 'Password: ');
    $password = rtrim((string) fgets(STDIN, 1024), "\r\n");
    if ($interactive) {
        fwrite(STDERR, "\nRepeat password: ");
        $confirmation = rtrim((string) fgets(STDIN, 1024), "\r\n");
    }
} finally {
    if ($interactive) {
        exec('stty echo');
        fwrite(STDERR, "\n");
    }
}
if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Choose a password of 12–72 bytes.\n");
    exit(1);
}
if ($interactive && !hash_equals($password, $confirmation)) {
    fwrite(STDERR, "The passwords do not match.\n");
    exit(1);
}

try {
    $db = database();
    $insert = $db->prepare('INSERT INTO administrators (username, password_hash) VALUES (?, ?)');
    $insert->execute([$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])]);
    echo "Administrator account created. Sign in at /admin/login.php.\n";
} catch (PDOException $exception) {
    $message = $exception->getCode() === '23000' || $exception->getCode() === '23505'
        ? 'That username is already in use.'
        : 'Could not create the administrator. Check the database configuration and run scripts/init_database.php.';
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}
