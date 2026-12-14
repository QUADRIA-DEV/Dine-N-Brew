<?php
require_once __DIR__ . '/../src/booking_availability.php';
foreach (['2026-02-30', '0000-01-01', '2026-1-01', "2026-12-15\0", [], null] as $date) {
    try { availabilityDate($date); throw new RuntimeException('Malformed date accepted.'); }
    catch (InvalidArgumentException) {}
}
foreach (['2026-13', '0000-01', [], null] as $month) {
    try { availabilityMonth($month); throw new RuntimeException('Malformed month accepted.'); }
    catch (InvalidArgumentException) {}
}
if (availabilityDate('2028-02-29') !== '2028-02-29'
    || availabilityMonth('2026-12') !== ['2026-12-01', '2027-01-01']
    || availabilityMonth('9999-12') !== ['9999-12-01', '10000-01-01']) {
    throw new RuntimeException('Valid leap date or year boundary failed.');
}
echo "PASS: availability date/month validation, leap dates and year rollover.\n";
