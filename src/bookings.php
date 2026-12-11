<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/validation.php';

function bookablePackages(PDO $db): array
{
    return $db->query('SELECT id, name, description, booking_purpose FROM packages WHERE is_active = 1 AND is_bookable = 1 ORDER BY name')->fetchAll();
}

function submitPackageBooking(PDO $db, array $input, string $submissionKey): array
{
    [$values, $errors] = validateBooking($input);
    if ($errors) return ['code' => 422, 'errors' => $errors, 'message' => 'Please check the highlighted fields.'];
    $hash = hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    $existing = $db->prepare('SELECT id, request_hash FROM bookings WHERE submission_key = ?');
    $existing->execute([$submissionKey]);
    if ($row = $existing->fetch()) {
        return hash_equals($row['request_hash'], $hash)
            ? ['code' => 200, 'id' => (int) $row['id'], 'status' => 'Pending', 'duplicate' => true]
            : ['code' => 409, 'message' => 'This form was already submitted. Reload the page to start a new request.'];
    }
    $package = $db->prepare('SELECT booking_purpose FROM packages WHERE id = ? AND is_active = 1 AND is_bookable = 1');
    $package->execute([$values['package_id']]);
    $selected = $package->fetch();
    if (!$selected) return ['code' => 422, 'errors' => ['package_id' => 'This package is no longer available for advance booking. Please choose another.'], 'message' => 'Please check your selected package.'];
    $purpose = $selected['booking_purpose'] ?: $values['booking_purpose'];
    if ($purpose === '' || strlen($purpose) > 160) return ['code' => 422, 'errors' => ['booking_purpose' => 'Tell us the purpose of your gathering (up to 160 characters).'], 'message' => 'Please check the highlighted fields.'];
    $statement = $db->prepare('INSERT INTO bookings (package_id, full_name, contact_number, email, booking_purpose, preferred_date, preferred_time, guest_count, special_requests, status, submission_key, request_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    try {
        $statement->execute([$values['package_id'], $values['full_name'], $values['contact_number'], $values['email'], $purpose, $values['preferred_date'], $values['preferred_time'], $values['guest_count'], $values['special_requests'], 'Pending', $submissionKey, $hash]);
    } catch (PDOException $exception) {
        $existing->execute([$submissionKey]);
        $row = $existing->fetch();
        if (!$row || !hash_equals($row['request_hash'], $hash)) throw $exception;
        return ['code' => 200, 'id' => (int) $row['id'], 'status' => 'Pending', 'duplicate' => true];
    }
    $existing->execute([$submissionKey]);
    return ['code' => 201, 'id' => (int) $existing->fetch()['id'], 'status' => 'Pending'];
}

function listBookings(PDO $db, string $status = 'Pending'): array
{
    $query = $db->prepare('SELECT b.*, p.name AS package_name FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.status = ? ORDER BY b.created_at DESC, b.id DESC');
    $query->execute([$status]);
    return $query->fetchAll();
}
