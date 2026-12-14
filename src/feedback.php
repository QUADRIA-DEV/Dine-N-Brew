<?php

declare(strict_types=1);

/** Validate legacy feedback values; comments are optional. */
function validateFeedback(array $input): array
{
    $fields = ['customer_name', 'customer_email', 'feedback_type', 'rating', 'message', 'booking_id', 'package_id'];
    $values = [];
    foreach ($fields as $field) {
        $values[$field] = isset($input[$field]) && is_scalar($input[$field]) ? trim((string) $input[$field]) : '';
    }

    $errors = [];
    if (strlen($values['customer_name']) < 2 || strlen($values['customer_name']) > 160) {
        $errors['customer_name'] = 'Enter your name using 2 to 160 characters.';
    }
    if ($values['customer_email'] !== '' && (!filter_var($values['customer_email'], FILTER_VALIDATE_EMAIL) || strlen($values['customer_email']) > 254)) {
        $errors['customer_email'] = 'Enter a valid email address or leave this blank.';
    }
    if (!in_array($values['feedback_type'], ['user_experience', 'party_package_experience'], true)) {
        $errors['feedback_type'] = 'Choose a valid feedback type.';
    }
    if (!ctype_digit($values['rating']) || (int) $values['rating'] < 1 || (int) $values['rating'] > 5) {
        $errors['rating'] = 'Choose a rating from 1 to 5.';
    }
    if (strlen($values['message']) > 3000) {
        $errors['message'] = 'Keep your comment within 3,000 characters.';
    }
    if ($values['booking_id'] !== '' && (!ctype_digit($values['booking_id']) || (int) $values['booking_id'] < 1)) {
        $errors['booking_id'] = 'The related booking is invalid.';
    }
    if ($values['package_id'] !== '' && (!ctype_digit($values['package_id']) || (int) $values['package_id'] < 1)) {
        $errors['package_id'] = 'The related package is invalid.';
    }
    if ($values['feedback_type'] === 'party_package_experience' && $values['package_id'] === '') {
        $errors['package_id'] = 'Choose the party package you experienced.';
    }
    if ($values['feedback_type'] === 'user_experience' && $values['package_id'] !== '') {
        $errors['package_id'] = 'A package applies only to party package experience feedback.';
    }

    return [$values, $errors];
}

/** Submit validated feedback through the database routine. */
function submitFeedback(PDO $db, array $values): int
{
    $statement = $db->prepare(
        'CALL public.sp_submit_feedback(
            CAST(? AS VARCHAR), CAST(? AS VARCHAR), CAST(? AS VARCHAR),
            CAST(? AS SMALLINT), CAST(? AS TEXT), CAST(? AS BIGINT),
            CAST(? AS INTEGER), CAST(? AS BIGINT)
        )'
    );
    $statement->bindValue(1, $values['customer_name']);
    $statement->bindValue(2, $values['customer_email'] === '' ? null : $values['customer_email'], $values['customer_email'] === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $statement->bindValue(3, $values['feedback_type']);
    $statement->bindValue(4, (int) $values['rating'], PDO::PARAM_INT);
    $statement->bindValue(5, $values['message']);
    $statement->bindValue(6, $values['booking_id'] === '' ? null : (int) $values['booking_id'], $values['booking_id'] === '' ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $statement->bindValue(7, $values['package_id'] === '' ? null : (int) $values['package_id'], $values['package_id'] === '' ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $statement->bindValue(8, 0, PDO::PARAM_INT);
    $statement->execute();
    return (int) $statement->fetchColumn();
}

function validateFeedbackInvitationSubmission(array $input): array
{
    $token = $input['token'] ?? null;
    $type = $input['feedback_type'] ?? null;
    $rating = $input['rating'] ?? null;
    $message = $input['message'] ?? null;
    $errors = [];

    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $errors['token'] = 'invalid_invitation';
    }
    if (!is_string($type) || !in_array($type, ['user_experience', 'party_package_experience'], true)) {
        $errors['feedback_type'] = 'invalid_invitation';
    }
    if (!is_int($rating) || $rating < 1 || $rating > 5) {
        $errors['rating'] = 'Choose a rating from 1 to 5.';
    }
    if (!is_string($message) || strlen(trim($message)) > 3000) {
        $errors['message'] = 'Keep your comment within 3,000 characters.';
    }

    return [[
        'token' => $token,
        'feedback_type' => $type,
        'rating' => $rating,
        'message' => is_string($message) ? trim($message) : '',
    ], $errors];
}

function checkFeedbackInvitation(PDO $db, string $token, string $type): array
{
    $statement = $db->prepare(
        'SELECT eligible, booking_status, submitted, result_code
         FROM public.fn_check_feedback_invitation(CAST(? AS VARCHAR), CAST(? AS VARCHAR))'
    );
    $statement->execute([$token, $type]);
    $result = $statement->fetch();

    return $result ?: [
        'eligible' => false,
        'booking_status' => null,
        'submitted' => false,
        'result_code' => 'invalid_invitation',
    ];
}

function submitFeedbackInvitation(PDO $db, array $values): int
{
    $statement = $db->prepare(
        'CALL public.sp_submit_feedback_from_invitation(
            CAST(? AS VARCHAR), CAST(? AS VARCHAR), CAST(? AS SMALLINT),
            CAST(? AS TEXT), CAST(? AS BIGINT)
        )'
    );
    $statement->execute([
        $values['token'],
        $values['feedback_type'],
        $values['rating'],
        $values['message'],
        null,
    ]);
    $result = $statement->fetch(PDO::FETCH_ASSOC);
    $statement->closeCursor();

    if (!$result || !isset($result['p_feedback_id'])) {
        throw new RuntimeException('Feedback submission did not return an identifier.');
    }

    return (int) $result['p_feedback_id'];
}
