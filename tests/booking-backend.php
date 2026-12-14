<?php
require __DIR__ . '/database.php';
require __DIR__ . '/../src/bookings.php';

$db = isolatedTestDatabase();
try {
    foreach (['sp_create_booking' => 14, 'sp_update_booking' => 13] as $name => $arguments) {
        $query = $db->prepare("SELECT COUNT(*) FROM pg_proc WHERE pronamespace = 'public'::regnamespace AND proname = ? AND pronargs = ? AND prokind = 'p'");
        $query->execute([$name, $arguments]);
        if ((int) $query->fetchColumn() !== 1) throw new RuntimeException('Missing or ambiguous booking procedure: ' . $name);
    }
    bookablePackages($db);
    listBookings($db);
    echo "PASS: read-only booking retrieval and procedure signatures. Persistence and retries were not tested.\n";
} finally {
    $db->rollBack();
}
