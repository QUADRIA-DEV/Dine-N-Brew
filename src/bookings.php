<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/booking_location.php';
require_once __DIR__ . '/booking_mail.php';

function bookablePackages(PDO $db): array
{
    return $db->query(
        'SELECT id, name, description, booking_purpose, details_json
         FROM packages
         WHERE is_active = TRUE
           AND is_bookable = TRUE
         ORDER BY name'
    )->fetchAll();
}

function submitPackageBooking(PDO $db, array $input, string $submissionKey): array
{
    [$values, $errors] = validateBooking($input);
    [$values['event_location'], $locationErrors] = formatBookingLocation($input);
    $errors = array_merge($errors, $locationErrors);

    if ($errors) {
        return [
            'code' => 422,
            'errors' => $errors,
            'message' => 'Please check the highlighted fields.'
        ];
    }

    $hash = hash(
        'sha256',
        json_encode($values, JSON_THROW_ON_ERROR)
    );

    $package = $db->prepare(
        'SELECT name, details_json
         FROM packages
         WHERE id = ?
           AND is_active = TRUE
           AND is_bookable = TRUE'
    );

    $package->execute([$values['package_id']]);
    $selected = $package->fetch();

    if (!$selected) {
        return [
            'code' => 422,
            'errors' => [
                'package_id' => 'This package is no longer available for advance booking. Please choose another.'
            ],
            'message' => 'Please check your selected package.'
        ];
    }

    $details = json_decode($selected['details_json'] ?? '{}', true);
    $hours = $details['service_hours'] ?? null;
    if (!is_numeric($hours) || $hours <= 0 || $hours >= 24) {
        return ['code' => 422, 'errors' => ['package_id' => 'Service duration is unavailable for this package.'], 'message' => 'Please choose another package.'];
    }
    $start = new DateTimeImmutable($values['preferred_date'] . ' ' . $values['preferred_time'], new DateTimeZone('Asia/Manila'));
    $end = $start->modify('+' . (int) round($hours * 60) . ' minutes');
    $values['event_end_time'] = $end->format('H:i');

    $statement = $db->prepare(
        'CALL public.sp_create_booking(
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )'
    );

    try {
        $statement->execute([
            $values['package_id'],
            $values['full_name'],
            $values['contact_number'],
            $values['email'],
            $values['booking_purpose'],
            $values['preferred_date'],
            $values['preferred_time'],
            $values['event_end_time'] ?? null,
            $values['event_location'] ?? null,
            $values['guest_count'],
            $values['special_requests'],
            $submissionKey,
            $hash,
            null
        ]);
    } catch (PDOException $exception) {
        if ((string) $exception->getCode() !== 'P2701') throw $exception;
        return ['code' => 422, 'errors' => ['preferred_date' => 'This date is unavailable. Please choose another date.'],
            'message' => 'Please choose a different event date.'];
    }

    $result = $statement->fetch(PDO::FETCH_ASSOC);
    $statement->closeCursor();

    if (!$result || !isset($result['p_booking_id'])) {
        throw new RuntimeException(
            'Unable to retrieve the booking reference.'
        );
    }

    $booking = [
        'full_name' => $values['full_name'],
        'email' => $values['email'],
        'booking_reference' => 'DNB-' . (int) $result['p_booking_id'],
        'package_name' => $selected['name'],
        'preferred_date' => $values['preferred_date'],
    ];
    attemptBookingAcknowledgement($booking, $submissionKey);

    return [
        'code' => 201,
        'id' => (int) $result['p_booking_id'],
        'status' => 'Pending',
        // submission_key is an unguessable 256-bit value already persisted
        // with this booking. It is used only as a feedback invitation token.
        'feedback_token' => $submissionKey,
    ];
}

function listBookings(PDO $db, string $status = 'Pending'): array
{
    $query = $db->prepare(
        'SELECT b.*, p.name AS package_name
         FROM bookings b
         JOIN packages p ON p.id = b.package_id
         WHERE b.status = ?
         ORDER BY b.created_at DESC, b.id DESC'
    );

    $query->execute([$status]);

    return $query->fetchAll();
}
