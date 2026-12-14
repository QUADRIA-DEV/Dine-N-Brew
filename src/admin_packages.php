<?php
require_once __DIR__ . '/party_package_catalog.php';

function adminPartyPackages(PDO $db): array
{
    return $db->query("SELECT id, name, description, base_price, details_json, is_active
        FROM packages WHERE details_json->>'category' = 'party' ORDER BY id")->fetchAll();
}

function validatePartyPackage(array $input, array $upload, bool $needsImage): array
{
    $values = [];
    foreach (['name', 'base_price', 'description', 'inclusions', 'is_active'] as $field) {
        $values[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
    }
    $errors = [];
    foreach (['name' => 160, 'description' => 2000, 'inclusions' => 3000] as $field => $limit) {
        if ($values[$field] === '' || preg_match('//u', $values[$field]) !== 1 ||
            preg_match_all('/./us', $values[$field]) > $limit || str_contains($values[$field], "\0")) {
            $errors[$field] = "Enter up to {$limit} characters.";
        }
    }
    if (!preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $values['base_price'])) {
        $errors['base_price'] = 'Enter a price from 0 to 9999999999.99 with up to two decimal places.';
    }
    if (!in_array($values['is_active'], ['0', '1'], true)) {
        $errors['is_active'] = 'Choose Active or Inactive.';
    }

    $image = null;
    $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        if ($needsImage) {
            $errors['image'] = 'Choose a package image.';
        }
    } elseif ($uploadError === UPLOAD_ERR_OK && is_string($upload['tmp_name'] ?? null) &&
        is_uploaded_file($upload['tmp_name']) && ($upload['size'] ?? 0) <= 2 * 1024 * 1024) {
        $bytes = file_get_contents($upload['tmp_name'], false, null, 0, 2 * 1024 * 1024 + 1);
        $info = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
        if ($info && strlen($bytes) <= 2 * 1024 * 1024 && in_array($info['mime'], PACKAGE_IMAGE_TYPES, true)) {
            $image = ['mime' => $info['mime'], 'data' => base64_encode($bytes)];
        }
    }
    if ($uploadError !== UPLOAD_ERR_NO_FILE && $image === null) {
        $errors['image'] = 'Upload a JPG, PNG, or WebP image up to 2 MB.';
    }
    return [$values, $errors, $image];
}

function savePartyPackage(PDO $db, ?int $id, array $values, ?array $image): bool
{
    $active = $values['is_active'] === '1' ? 'true' : 'false';
    $details = [
        'inclusions' => array_values(array_filter(array_map('trim', preg_split('/\R/u', $values['inclusions'])), 'strlen')),
        'base_price' => (float) $values['base_price'],
    ];
    if ($image !== null) {
        $details['image_type'] = $image['mime'];
    }
    if ($id === null) {
        $details['category'] = 'party';
        $statement = $db->prepare("INSERT INTO packages
            (name, description, base_price, details_json, image_data, is_active, is_bookable, booking_purpose)
            VALUES (?, ?, ?, CAST(? AS jsonb), decode(?, 'base64'), ?, ?, ?)");
        return $statement->execute([
            $values['name'], $values['description'], $values['base_price'], json_encode($details, JSON_THROW_ON_ERROR),
            $image['data'] ?? null, $active, $active, 'Party package booking',
        ]);
    }
    $statement = $db->prepare("UPDATE packages SET name = ?, description = ?, base_price = ?,
        details_json = details_json || CAST(? AS jsonb),
        image_data = COALESCE(decode(?, 'base64'), image_data)
        WHERE id = ? AND details_json->>'category' = 'party'");
    $statement->execute([
        $values['name'], $values['description'], $values['base_price'], json_encode($details, JSON_THROW_ON_ERROR),
        $image['data'] ?? null, $id,
    ]);
    return $statement->rowCount() === 1;
}

function setPartyPackageStatus(PDO $db, int $id, bool $active): bool
{
    $status = $active ? 'true' : 'false';
    $statement = $db->prepare("UPDATE packages SET is_active = ?, is_bookable = ?
        WHERE id = ? AND details_json->>'category' = 'party'");
    $statement->execute([$status, $status, $id]);
    return $statement->rowCount() === 1;
}
