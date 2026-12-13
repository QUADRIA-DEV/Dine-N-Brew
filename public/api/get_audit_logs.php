<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/auth.php';

$administrator = requireAdministrator();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $statement = adminDatabase()->query("SELECT audit_id, booking_reference, admin_id, actor_type, action, old_values, new_values,
        to_char(action_at AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS.MS\"Z\"') AS action_at
        FROM public.audit_logs ORDER BY action_at DESC, audit_id DESC");
    echo json_encode($statement->fetchAll(), JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('Administrator could not read audit logs.');
    http_response_code(503);
    echo json_encode(['message' => 'Audit log data is temporarily unavailable.']);
}
