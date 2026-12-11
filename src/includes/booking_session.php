<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
$_SESSION['booking_csrf'] ??= bin2hex(random_bytes(32));

function validBookingToken(array $input): bool
{
    return is_string($input['csrf_token'] ?? null)
        && hash_equals($_SESSION['booking_csrf'], $input['csrf_token'])
        && is_string($input['submission_key'] ?? null)
        && in_array($input['submission_key'], $_SESSION['booking_keys'] ?? [], true);
}
