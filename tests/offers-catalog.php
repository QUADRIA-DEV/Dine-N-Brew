<?php
require __DIR__ . '/database.php';
require __DIR__ . '/../src/packages.php';
require __DIR__ . '/../src/bookings.php';

$db = isolatedTestDatabase();
try {
    $published = publishedPackages($db);
    $expected = json_decode(file_get_contents(__DIR__ . '/../database/party-packages.json'), true, 512, JSON_THROW_ON_ERROR);
    if (count($published['party']) !== count($expected)) throw new RuntimeException('Published catalog does not match the confirmed package count.');
    $confirmed = array_column($expected, null, 'name');
    $bookable = array_column(bookablePackages($db), 'id');
    foreach ($published['party'] as $package) {
        if (!isset($confirmed[$package['name']])) throw new RuntimeException('Unexpected published party package.');
        foreach ($confirmed[$package['name']]['details'] as $key => $value) {
            if (($package['details'][$key] ?? null) !== $value) throw new RuntimeException('Package specification mismatch: ' . $key);
        }
        if (!in_array($package['id'], $bookable, true)) throw new RuntimeException('Published party package is missing from booking options.');
        $hours = $package['details']['service_hours'] ?? null;
        if (!is_numeric($hours) || $hours <= 0 || $hours >= 24) throw new RuntimeException('Invalid service duration.');
    }
    echo "PASS: read-only catalog and booking compatibility. Imports and persistence were not tested.\n";
} finally {
    $db->rollBack();
}
