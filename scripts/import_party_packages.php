<?php
require __DIR__ . '/../config/database.php';
$db = database();
try {
    $db->query('SELECT details_json FROM packages WHERE 1 = 0');
} catch (PDOException $exception) {
    $db->exec("ALTER TABLE packages ADD COLUMN details_json TEXT NOT NULL DEFAULT '{}'");
}
$catalog = json_decode(file_get_contents(__DIR__ . '/../database/party-packages.json'), true, 512, JSON_THROW_ON_ERROR);
$db->beginTransaction();
try {
    $find = $db->prepare('SELECT id FROM packages WHERE name = ?');
    $update = $db->prepare('UPDATE packages SET description = ?, booking_purpose = ?, details_json = ?, is_active = TRUE, is_bookable = TRUE WHERE id = ?');
    $insert = $db->prepare('INSERT INTO packages (name, description, booking_purpose, details_json, is_active, is_bookable) VALUES (?, ?, ?, ?, 1, 1)');
    foreach ($catalog as $package) {
        $find->execute([$package['name']]);
        $ids = $find->fetchAll(PDO::FETCH_COLUMN);
        if (count($ids) > 1) throw new RuntimeException('Duplicate package names require review before importing.');
        $details = json_encode($package['details'], JSON_THROW_ON_ERROR);
        if ($ids) {
            $update->execute([$package['description'], $package['booking_purpose'], $details, $ids[0]]);
        } else {
            $insert->execute([$package['name'], $package['description'], $package['booking_purpose'], $details]);
        }
    }
    $db->commit();
    echo "Imported three confirmed party packages. Existing booking records were preserved.\n";
} catch (Throwable $exception) {
    $db->rollBack();
    throw $exception;
}
