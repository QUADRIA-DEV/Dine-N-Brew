<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/feedback.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['message' => 'Submit feedback using POST.']);
    exit;
}

try {
    $payload = json_decode(
        file_get_contents('php://input') ?: '',
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    if (!is_array($payload)) {
        throw new JsonException('Feedback payload must be an object.');
    }
    [$values, $errors] = validateFeedbackInvitationSubmission($payload);
    if ($errors) {
        $invalidInvitation = isset($errors['token']) || isset($errors['feedback_type']);
        http_response_code($invalidInvitation ? 403 : 422);
        echo json_encode([
            'code' => $invalidInvitation ? 'invalid_invitation' : 'invalid_feedback',
            'errors' => $errors,
        ]);
        exit;
    }

    $feedbackId = submitFeedbackInvitation(database(), $values);
    echo json_encode(['success' => true, 'feedback_id' => $feedbackId]);
} catch (JsonException) {
    http_response_code(400);
    echo json_encode(['message' => 'Feedback data is invalid.']);
} catch (PDOException $exception) {
    $detail = $exception->getMessage();
    if (str_contains($detail, 'feedback_already_submitted')) {
        http_response_code(409);
        echo json_encode(['code' => 'already_submitted']);
    } elseif (str_contains($detail, 'event_not_completed')) {
        http_response_code(403);
        echo json_encode(['code' => 'event_not_completed']);
    } elseif (str_contains($detail, 'invalid_invitation')) {
        http_response_code(403);
        echo json_encode(['code' => 'invalid_invitation']);
    } else {
        error_log('Feedback submission database failure: ' . $detail);
        http_response_code(503);
        echo json_encode(['message' => 'Feedback is temporarily unavailable.']);
    }
} catch (Throwable $exception) {
    error_log('Feedback submission failure: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['message' => 'Feedback is temporarily unavailable.']);
}
