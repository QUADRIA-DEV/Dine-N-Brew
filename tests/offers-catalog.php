<?php
$path = tempnam(sys_get_temp_dir(), 'dnb-catalog-');
putenv('DB_DSN=sqlite:' . $path);
require __DIR__ . '/../src/packages.php';
require __DIR__ . '/../src/bookings.php';
function checkCatalog(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
try {
    $legacy = new PDO('sqlite:' . $path);
    $legacy->exec("CREATE TABLE packages (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', booking_purpose TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 0, is_bookable INTEGER NOT NULL DEFAULT 0)");
    $legacy->exec("INSERT INTO packages (name, booking_purpose) VALUES ('Existing inactive record', 'Preserve me')");
    $run = fn () => passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../scripts/import_party_packages.php'), $exitCode);
    $run();
    $db = database();
    $firstIds = array_column(publishedPackages($db)['party'], 'id');
    $run();
    $packages = publishedPackages($db)['party'];
    checkCatalog(count($packages) === 3, 'Exactly three confirmed party packages should be published.');
    checkCatalog(array_column($packages, 'id') === $firstIds, 'Reimporting must preserve IDs.');
    checkCatalog((int) $db->query('SELECT COUNT(*) FROM packages')->fetchColumn() === 4, 'Existing rows must be preserved without duplicates.');
    foreach ($packages as $index => $package) {
        $details = $package['details'];
        checkCatalog($details['base_price'] === [15000, 12500, 13500][$index], 'Confirmed base price must match.');
        checkCatalog($details['servings'] === 100, 'Each package serves 100 cups.');
        checkCatalog($details['on_site_percent'] === [50, 70, 60][$index] && $details['pre_made_percent'] === [50, 30, 40][$index], 'Preparation percentages must match quotation.');
        checkCatalog($details['service_hours'] === 3 && $details['baristas'] === 2, 'Included staffing and duration must match.');
        checkCatalog($details['cup_size'] === '500ml, transferable to 22oz cup (iced)', 'Cup specification must match.');
        checkCatalog($details['flavor_options'] === [['3 Flavor Options'], ['5 Flavor Options'], ['3 Flavor Options for Coffee Drinks', '3 Flavor Options for Non-Coffee Drinks']][$index], 'Flavor inclusions must match.');
    }
    checkCatalog(count(bookablePackages($db)) === 3 && publishedPackages($db)['cafe'] === [], 'Booking must share the confirmed catalog; no café promos should be invented.');
    echo "PASS: legacy migration, repeat imports, preserved records and IDs, three exact quotations, shared booking catalog, no fabricated café promos.\n";
} finally {
    unset($legacy, $db);
    unlink($path);
}
