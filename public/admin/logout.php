<?php
require_once __DIR__ . '/../../src/auth.php';

requireAdministrator();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the Log out button to end your session.');
}
if (!validAdminCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Your session token is invalid. Reload the dashboard and try again.');
}
endAdminSession();
header('Location: login.php?logged_out=1', true, 303);
