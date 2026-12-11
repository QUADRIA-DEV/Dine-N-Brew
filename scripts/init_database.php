<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/booking_schema.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

initializeBookingSchema(database());
echo "Booking and administrator schema initialized. Existing records were preserved.\n";
