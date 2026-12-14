<?php
require_once __DIR__ . '/party_package_catalog.php';

function adminPartyPackages(PDO $db): array
{
    return $db->query("SELECT id, name, description, base_price, details_json, is_active
        FROM packages WHERE details_json->>'category' = 'party' ORDER BY id")->fetchAll();
}

function validatePartyPackage(array $input): array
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
    return [$values, $errors];
}

function savePartyPackage(PDO $db, ?int $id, array $values): bool
{
    $active = $values['is_active'] === '1' ? 'true' : 'false';
    $details = [
        'inclusions' => array_values(array_filter(array_map('trim', preg_split('/\R/u', $values['inclusions'])), 'strlen')),
        'base_price' => (float) $values['base_price'],
    ];
    if ($id === null) {
        $details['category'] = 'party';
        $statement = $db->prepare("INSERT INTO packages
            (name, description, base_price, details_json, is_active, is_bookable, booking_purpose)
            VALUES (?, ?, ?, CAST(? AS jsonb), ?, ?, ?)");
        return $statement->execute([
            $values['name'], $values['description'], $values['base_price'], json_encode($details, JSON_THROW_ON_ERROR),
            $active, $active, 'Party package booking',
        ]);
    }
    $statement = $db->prepare("UPDATE packages SET name = ?, description = ?, base_price = ?,
        details_json = details_json || CAST(? AS jsonb)
        WHERE id = ? AND details_json->>'category' = 'party'");
    $statement->execute([
        $values['name'], $values['description'], $values['base_price'], json_encode($details, JSON_THROW_ON_ERROR),
        $id,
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
