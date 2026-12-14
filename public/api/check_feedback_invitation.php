<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/feedback.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['message' => 'Check feedback invitations using POST.']);
    exit;
}

try {
    $payload = json_decode(file_get_contents('php://input') ?: '', true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($payload)) {
        throw new JsonException('Invalid invitation payload.');
    }
    $token = $payload['token'] ?? null;
    $type = $payload['feedback_type'] ?? null;
    if (!is_string($token) || !is_string($type)) {
        throw new JsonException('Invalid invitation payload.');
    }

    $result = checkFeedbackInvitation(database(), $token, $type);
    $eligible = $result['eligible'] === true || $result['eligible'] === 't' || $result['eligible'] === 1;
    $submitted = $result['submitted'] === true || $result['submitted'] === 't' || $result['submitted'] === 1;
    $code = (string) $result['result_code'];
    $status = $result['booking_status'];
    http_response_code($eligible ? 200 : ($code === 'already_submitted' ? 409 : 403));
    echo json_encode([
        'eligible' => $eligible,
        'status' => $status,
        'submitted' => $submitted,
        'code' => $code,
    ]);
} catch (JsonException) {
    http_response_code(400);
    echo json_encode(['code' => 'invalid_invitation']);
} catch (Throwable $exception) {
    error_log('Feedback invitation check failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['message' => 'Feedback invitations are temporarily unavailable.']);
}
