<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function attemptBookingAcknowledgement(array $booking, string $submissionKey): void
{
    if (($booking['email'] ?? '') === '' || getenv('SMTP_ENABLED') !== 'true') {
        return;
    }

    $_SESSION['booking_acknowledgements'] ??= [];
    if (isset($_SESSION['booking_acknowledgements'][$submissionKey])) {
        return;
    }

    try {
        sendBookingAcknowledgement($booking);
        $_SESSION['booking_acknowledgements'][$submissionKey] = true;
        $_SESSION['booking_acknowledgements'] = array_slice(
            $_SESSION['booking_acknowledgements'],
            -20,
            null,
            true
        );
    } catch (Throwable $exception) {
        // The booking has already been committed. Mail is best-effort and must
        // never turn a successful booking into an API failure or a retry.
        error_log('Booking acknowledgment email failed: ' . $exception->getMessage());
    }
}

function sendBookingAcknowledgement(array $booking): void
{
    $mail = configuredSmtpMailer();
    $fromName = requiredSmtpSetting('SMTP_FROM_NAME');
    $mail->addAddress((string) $booking['email'], (string) $booking['full_name']);
    $mail->isHTML(true);
    $mail->Subject = 'We received your booking request ' . $booking['booking_reference'];
    $mail->Body = bookingAcknowledgementHtml($booking, $fromName);
    $mail->AltBody = bookingAcknowledgementText($booking, $fromName);
    $mail->send();
}

function attemptBookingApproval(array $booking): void
{
    if (($booking['email'] ?? '') === '' || getenv('SMTP_ENABLED') !== 'true') {
        return;
    }

    $key = (string) $booking['booking_reference'];
    $_SESSION['booking_approval_emails'] ??= [];
    if (isset($_SESSION['booking_approval_emails'][$key])) {
        return;
    }

    try {
        sendBookingApproval($booking);
        $_SESSION['booking_approval_emails'][$key] = true;
        $_SESSION['booking_approval_emails'] = array_slice(
            $_SESSION['booking_approval_emails'], -20, null, true
        );
    } catch (Throwable $exception) {
        // The confirmed status is already committed and must be preserved.
        error_log('Booking approval email failed: ' . $exception->getMessage());
    }
}

function sendBookingApproval(array $booking): void
{
    $mail = configuredSmtpMailer();
    $fromName = requiredSmtpSetting('SMTP_FROM_NAME');
    $mail->addAddress((string) $booking['email'], (string) $booking['full_name']);
    $mail->isHTML(true);
    $mail->Subject = 'Your booking is confirmed ' . $booking['booking_reference'];
    $mail->Body = bookingApprovalHtml($booking, $fromName);
    $mail->AltBody = bookingApprovalText($booking, $fromName);
    $mail->send();
}

function attemptBookingDateUnavailable(array $booking): void
{
    if (($booking['email'] ?? '') === '' || getenv('SMTP_ENABLED') !== 'true') {
        return;
    }

    $key = (string) $booking['booking_reference'];
    $_SESSION['booking_date_unavailable_emails'] ??= [];
    if (isset($_SESSION['booking_date_unavailable_emails'][$key])) {
        return;
    }

    try {
        sendBookingDateUnavailable($booking);
        $_SESSION['booking_date_unavailable_emails'][$key] = true;
        $_SESSION['booking_date_unavailable_emails'] = array_slice(
            $_SESSION['booking_date_unavailable_emails'], -20, null, true
        );
    } catch (Throwable) {
        // The automatic rejection is already committed and must be preserved.
        error_log('Booking date-unavailable email failed.');
    }
}

function sendBookingDateUnavailable(array $booking): void
{
    $mail = configuredSmtpMailer();
    $fromName = requiredSmtpSetting('SMTP_FROM_NAME');
    $mail->addAddress((string) $booking['email'], (string) $booking['full_name']);
    $mail->isHTML(true);
    $mail->Subject = 'Booking date unavailable ' . $booking['booking_reference'];
    $mail->Body = bookingDateUnavailableHtml($booking, $fromName);
    $mail->AltBody = bookingDateUnavailableText($booking, $fromName);
    $mail->send();
}

function attemptPostEventFeedbackInvitation(array $booking): void
{
    if (($booking['email'] ?? '') === '' || getenv('SMTP_ENABLED') !== 'true') {
        return;
    }

    $key = (string) $booking['booking_reference'];
    $_SESSION['post_event_feedback_invitations'] ??= [];
    if (isset($_SESSION['post_event_feedback_invitations'][$key])) {
        return;
    }

    try {
        sendPostEventFeedbackInvitation($booking);
        $_SESSION['post_event_feedback_invitations'][$key] = true;
        $_SESSION['post_event_feedback_invitations'] = array_slice(
            $_SESSION['post_event_feedback_invitations'], -20, null, true
        );
    } catch (Throwable) {
        // The Completed status is already committed. Do not expose or log the
        // invitation credential, recipient details, or SMTP configuration.
        error_log('Post-event feedback invitation email failed.');
    }
}

function sendPostEventFeedbackInvitation(array $booking): void
{
    $mail = configuredSmtpMailer();
    $fromName = requiredSmtpSetting('SMTP_FROM_NAME');
    $feedbackUrl = postEventFeedbackInvitationUrl((string) $booking['feedback_token']);
    $mail->addAddress((string) $booking['email'], (string) $booking['full_name']);
    $mail->isHTML(true);
    $mail->Subject = "How was your Dine N' Brew experience? - " . $booking['booking_reference'];
    $mail->Body = postEventFeedbackInvitationHtml($booking, $feedbackUrl, $fromName);
    $mail->AltBody = postEventFeedbackInvitationText($booking, $feedbackUrl, $fromName);
    $mail->send();
}

function configuredSmtpMailer(): PHPMailer
{
    $host = requiredSmtpSetting('SMTP_HOST');
    $fromAddress = requiredSmtpSetting('SMTP_FROM_ADDRESS');
    $fromName = requiredSmtpSetting('SMTP_FROM_NAME');
    $port = getenv('SMTP_PORT') ?: '587';
    $encryption = strtolower(getenv('SMTP_ENCRYPTION') ?: 'tls');

    if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new RuntimeException('SMTP_PORT must be a valid port number.');
    }
    if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
        throw new RuntimeException('SMTP_ENCRYPTION must be tls, ssl, or none.');
    }

    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('PHPMailer is not installed. Rebuild the web image.');
    }
    require_once $autoload;

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = (int) $port;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->SMTPAuth = (getenv('SMTP_USERNAME') ?: '') !== '';
    if ($mail->SMTPAuth) {
        $mail->Username = requiredSmtpSetting('SMTP_USERNAME');
        $mail->Password = requiredSmtpSetting('SMTP_PASSWORD');
    }
    $mail->SMTPSecure = match ($encryption) {
        'tls' => PHPMailer::ENCRYPTION_STARTTLS,
        'ssl' => PHPMailer::ENCRYPTION_SMTPS,
        default => '',
    };
    $mail->SMTPAutoTLS = $encryption === 'tls';

    $mail->setFrom($fromAddress, $fromName);
    return $mail;
}

function requiredSmtpSetting(string $name): string
{
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        throw new RuntimeException($name . ' must be configured when SMTP_ENABLED=true.');
    }
    return trim($value);
}

function postEventFeedbackInvitationUrl(string $token): string
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        throw new RuntimeException('A valid feedback invitation is required.');
    }

    $baseUrl = getenv('PUBLIC_BASE_URL');
    $parts = is_string($baseUrl) ? parse_url($baseUrl) : false;
    if (
        $baseUrl === false || trim($baseUrl) === '' || $parts === false
        || !isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        || isset($parts['user'], $parts['pass'], $parts['query'], $parts['fragment'])
    ) {
        throw new RuntimeException('PUBLIC_BASE_URL must be an absolute HTTP(S) URL without credentials, query, or fragment.');
    }

    return rtrim(trim($baseUrl), '/') . '/feedback.php#token=' . rawurlencode($token);
}

function bookingAcknowledgementHtml(array $booking, string $senderName): string
{
    $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<p>Hi ' . $escape($booking['full_name']) . ',</p>'
        . '<p>We received your booking request. Our team will review it and contact you about the next steps.</p>'
        . '<ul>'
        . '<li><strong>Booking reference:</strong> ' . $escape($booking['booking_reference']) . '</li>'
        . '<li><strong>Package:</strong> ' . $escape($booking['package_name']) . '</li>'
        . '<li><strong>Event date:</strong> ' . $escape($booking['preferred_date']) . '</li>'
        . '<li><strong>Status:</strong> Pending</li>'
        . '</ul><p>Thank you,<br>' . $escape($senderName) . '</p>';
}

function bookingAcknowledgementText(array $booking, string $senderName): string
{
    return "Hi {$booking['full_name']},\n\n"
        . "We received your booking request. Our team will review it and contact you about the next steps.\n\n"
        . "Booking reference: {$booking['booking_reference']}\n"
        . "Package: {$booking['package_name']}\n"
        . "Event date: {$booking['preferred_date']}\n"
        . "Status: Pending\n\n"
        . "Thank you,\n{$senderName}";
}

function bookingApprovalHtml(array $booking, string $senderName): string
{
    $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<p>Hi ' . $escape($booking['full_name']) . ',</p>'
        . '<p>Good news - your booking request has been confirmed.</p>'
        . '<ul>'
        . '<li><strong>Booking reference:</strong> ' . $escape($booking['booking_reference']) . '</li>'
        . '<li><strong>Package:</strong> ' . $escape($booking['package_name']) . '</li>'
        . '<li><strong>Event date:</strong> ' . $escape($booking['preferred_date']) . '</li>'
        . '<li><strong>Status:</strong> Confirmed</li>'
        . '</ul><p>Thank you,<br>' . $escape($senderName) . '</p>';
}

function bookingApprovalText(array $booking, string $senderName): string
{
    return "Hi {$booking['full_name']},\n\n"
        . "Good news - your booking request has been confirmed.\n\n"
        . "Booking reference: {$booking['booking_reference']}\n"
        . "Package: {$booking['package_name']}\n"
        . "Event date: {$booking['preferred_date']}\n"
        . "Status: Confirmed\n\n"
        . "Thank you,\n{$senderName}";
}

function bookingDateUnavailableHtml(array $booking, string $senderName): string
{
    $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<p>Hi ' . $escape($booking['full_name']) . ',</p>'
        . '<p>Thank you for your booking request. Unfortunately, your requested event date is no longer available.</p>'
        . '<ul>'
        . '<li><strong>Booking reference:</strong> ' . $escape($booking['booking_reference']) . '</li>'
        . '<li><strong>Event date:</strong> ' . $escape($booking['preferred_date']) . '</li>'
        . '<li><strong>Package:</strong> ' . $escape($booking['package_name']) . '</li>'
        . '<li><strong>Status:</strong> Rejected</li>'
        . '</ul><p>We would be happy to welcome you on another available date. Please submit a new booking request when you are ready.</p>'
        . '<p>Thank you,<br>' . $escape($senderName) . '</p>';
}

function bookingDateUnavailableText(array $booking, string $senderName): string
{
    return "Hi {$booking['full_name']},\n\n"
        . "Thank you for your booking request. Unfortunately, your requested event date is no longer available.\n\n"
        . "Booking reference: {$booking['booking_reference']}\n"
        . "Event date: {$booking['preferred_date']}\n"
        . "Package: {$booking['package_name']}\n"
        . "Status: Rejected\n\n"
        . "We would be happy to welcome you on another available date. Please submit a new booking request when you are ready.\n\n"
        . "Thank you,\n{$senderName}";
}

function postEventFeedbackInvitationHtml(array $booking, string $feedbackUrl, string $senderName): string
{
    $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<p>Hi ' . $escape($booking['full_name']) . ',</p>'
        . '<p>Thank you for celebrating with Dine N Brew! We would love to hear about your party package experience.</p>'
        . '<p><strong>Booking reference:</strong> ' . $escape($booking['booking_reference']) . '<br>'
        . '<strong>Party package:</strong> ' . $escape($booking['package_name']) . '</p>'
        . '<p>Please rate your experience and share your feedback:</p>'
        . '<p><a href="' . $escape($feedbackUrl) . '">Rate your party package experience</a></p>'
        . '<p>Thank you,<br>' . $escape($senderName) . '</p>';
}

function postEventFeedbackInvitationText(array $booking, string $feedbackUrl, string $senderName): string
{
    return "Hi {$booking['full_name']},\n\n"
        . "Thank you for celebrating with Dine N Brew! We would love to hear about your party package experience.\n\n"
        . "Booking reference: {$booking['booking_reference']}\n"
        . "Party package: {$booking['package_name']}\n\n"
        . "Please rate your experience and share your feedback:\n{$feedbackUrl}\n\n"
        . "Thank you,\n{$senderName}";
}
