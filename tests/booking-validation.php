<?php
require __DIR__ . '/../src/admin_bookings.php';

function checkValidation(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$input = [
    'full_name' => 'José D. Santos', 'contact_number' => '+63 917 123 4567',
    'email' => 'jose@example.com', 'package_id' => '1', 'booking_purpose' => 'Family reunion',
    'preferred_date' => '2090-06-20', 'preferred_time' => '23:30', 'event_end_time' => '02:30',
    'guest_count' => '10', 'special_requests' => '', 'event_location' => 'Existing venue',
];
[, $errors] = validateBooking($input);
checkValidation(!$errors, 'Valid public input must pass.');
foreach (['12-24', '12-25', '12-31', '01-01'] as $holiday) {
    $case = array_replace($input, ['preferred_date' => '2090-' . $holiday]);
    [, $public] = validateBooking($case);
    [, $admin] = adminEditableBookingValues($case);
    checkValidation(isset($public['preferred_date']) && !$admin, 'Holiday public/admin policy must differ.');
}
foreach (['preferred_date' => '2090-02-30', 'preferred_time' => '24:00', 'contact_number' => 'abc',
    'guest_count' => '1.5', 'full_name' => '12345', 'booking_purpose' => ''] as $field => $value) {
    [, $errors] = adminEditableBookingValues(array_replace($input, [$field => $value]));
    checkValidation(isset($errors[$field]), 'Admin must reject malformed field: ' . $field);
}
foreach (['guest_count' => '4', 'preferred_time' => '13:15', 'email' => ''] as $field => $value) {
    $case = array_replace($input, [$field => $value]);
    [, $public] = validateBooking($case);
    [, $admin] = adminEditableBookingValues($case);
    checkValidation(isset($public[$field]) && !$admin, 'Controlled admin exception: ' . $field);
}
foreach (['Dr. José Santos', "Anne-Marie O’Neil", '李 明', 'Juan Santos Jr.'] as $name) {
    [, $errors] = validateBooking(array_replace($input, ['full_name' => $name]));
    checkValidation(!isset($errors['full_name']), 'Valid name must pass: ' . $name);
}
foreach (['Juan.. Santos', 'Juan . Santos', str_repeat('A', 161)] as $name) {
    [, $errors] = validateBooking(array_replace($input, ['full_name' => $name]));
    checkValidation(isset($errors['full_name']), 'Invalid name must fail.');
}
$existing = array_replace($input, ['preferred_date' => '2020-12-25', 'preferred_time' => '23:17:42', 'event_end_time' => '02:17:42', 'guest_count' => '6000']);
[$values, $errors] = adminEditableBookingValues(['special_requests' => 'Corrected detail'], $existing);
checkValidation(!$errors, 'Existing holiday booking must remain editable.');
foreach (['preferred_date', 'preferred_time', 'event_end_time', 'guest_count', 'booking_purpose'] as $field) {
    checkValidation($values[$field] === $existing[$field], 'Unrelated edit must retain: ' . $field);
}
foreach (['event_location', 'event_end_time'] as $field) {
    [, $errors] = adminEditableBookingValues([$field => ''], $existing);
    checkValidation(isset($errors[$field]), 'Existing details must not be accidentally cleared.');
}
foreach ([['2090-06-20', '10:00', '13:00', '2090-06-20 13:00'],
    ['2090-12-31', '23:00', '02:00', '2091-01-01 02:00']] as [$date, $start, $end, $expected]) {
    checkValidation(bookingEndDateTime($date, $start, $end)->format('Y-m-d H:i') === $expected, 'End-date rollover must agree.');
}
[, $errors] = adminEditableBookingValues(array_replace($input, ['event_end_time' => '23:30:00']));
checkValidation(isset($errors['event_end_time']), 'Equal start/end times must fail.');
[, $errors] = validateBooking(array_replace($input, ['preferred_date' => "2090-06-20\0"]));
checkValidation(isset($errors['preferred_date']), 'Malformed date must fail without throwing.');
[, $errors] = adminEditableBookingValues(array_replace($input, ['event_end_time' => ['02:30']]));
checkValidation(isset($errors['event_end_time']), 'Malformed optional end time must fail.');
echo "PASS: public/admin validation, holiday policy, legacy preservation, overnight schedules, names, and malformed inputs; no database connection.\n";

class BookingValidationStatement extends PDOStatement
{
    public array $parameters = [];
    public function __construct(private bool $package = false) {}
    public function execute(?array $params = null): bool { $this->parameters = $params ?? []; return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return $this->package ? ['name' => 'Integration test fixture', 'details_json' => '{"service_hours":3}'] : ['p_booking_id' => 1];
    }
    public function closeCursor(): bool { return true; }
}

class BookingValidationDatabase extends PDO
{
    public BookingValidationStatement $lastStatement;
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return $this->lastStatement = new BookingValidationStatement(str_starts_with($query, 'SELECT'));
    }
}

$db = new BookingValidationDatabase();
$case = array_replace($existing, ['email' => '']);
[$values, $errors] = adminEditableBookingValues(['special_requests' => 'Updated'], $case);
checkValidation(!$errors, 'Legacy blank email must pass.');
updateAdminBooking($db, 1, 1, $values);
checkValidation($db->lastStatement->parameters[4] === null, 'Blank admin email must bind NULL to the existing SQL contract.');
checkValidation($db->lastStatement->parameters[8] === $existing['preferred_time']
    && $db->lastStatement->parameters[9] === $existing['event_end_time'], 'Admin update must retain schedule seconds.');
$data = json_decode(file_get_contents(__DIR__ . '/../public/assets/data/psgc.json'), true);
foreach ($data['regions'] as $region) {
    if (!$region['provinces']) continue;
    $province = $region['provinces'][0];
    $city = $data['areas'][$province['code']]['cities'][0];
    $barangay = $city['barangays'][0];
    break;
}
$public = $input + ['location_region' => $region['code'], 'location_province' => $province['code'],
    'location_city' => $city['code'], 'location_barangay' => $barangay[0], 'location_venue' => 'Test venue', 'location_street' => '12 Test Street'];
$result = submitPackageBooking($db, $public, str_repeat('a', 64));
checkValidation($result['code'] === 201 && $db->lastStatement->parameters[4] === $input['booking_purpose'], 'Submission must use the customer purpose independently of package defaults.');
checkValidation($db->lastStatement->parameters[7] === '02:30', 'Public submission must calculate overnight end time.');
echo "PASS: SQL parameter contracts, retained schedule seconds, independent purpose and calculated end time using an in-memory PDO double; no database writes.\n";

foreach (['', '   ', "\t\n", "\u{00a0}\u{3000}"] as $street) {
    [$address, $errors] = formatBookingLocation(array_replace($public, ['location_street' => $street]));
    checkValidation($address === '' && isset($errors['location_street']), 'Missing or whitespace-only street details must fail, even with a venue.');
    $result = submitPackageBooking($db, array_replace($public, ['location_street' => $street]), str_repeat('b', 64));
    checkValidation($result['code'] === 422 && isset($result['errors']['location_street']), 'Submission must reject empty street details.');
}
[$address, $errors] = formatBookingLocation(array_replace($public, ['location_venue' => '', 'location_street' => '  12   Main Street  ']));
checkValidation(!$errors && str_starts_with($address, '12 Main Street, '), 'Street details must be normalized and work without a venue.');
[$address, $errors] = formatBookingLocation(array_replace($public, ['location_venue' => 'Main Street', 'location_street' => 'main street']));
checkValidation(!$errors && substr_count(strtolower($address), 'main street') === 1, 'Duplicate address segments must appear once.');
foreach ($data['regions'] as $caseRegion) {
    if (!$caseRegion['independent']) continue;
    $caseCity = $caseRegion['independent'][0];
    $caseBarangay = $data['areas'][$caseCity['code']]['cities'][0]['barangays'][0];
    $case = array_replace($public, ['location_region' => $caseRegion['code'], 'location_province' => 'independent',
        'location_city' => $caseCity['code'], 'location_barangay' => $caseBarangay[0], 'location_venue' => '']);
    [$address, $errors] = formatBookingLocation($case);
    checkValidation(!$errors && str_contains($address, $caseCity['name']) && str_contains($address, $caseRegion['name']), 'Independent locations must not require a province.');
    if (!$caseRegion['provinces']) {
        [$address, $errors] = formatBookingLocation(array_replace($case, ['location_province' => '']));
        checkValidation(!$errors, 'Regions without provinces must also accept an omitted province.');
    }
}
$boundary = array_replace($public, ['location_venue' => 'V', 'location_street' => 'S']);
[$address, $errors] = formatBookingLocation($boundary);
$padding = 255 - preg_match_all('/./us', $address);
$venuePadding = min(119, $padding);
$boundary['location_venue'] .= str_repeat('V', $venuePadding);
$boundary['location_street'] .= str_repeat('S', $padding - $venuePadding);
[$address, $errors] = formatBookingLocation($boundary);
checkValidation(!$errors && preg_match_all('/./us', $address) === 255, 'Exactly 255 address characters must pass.');
$boundary['location_street'] .= 'S';
[$address, $errors] = formatBookingLocation($boundary);
checkValidation($address === '' && isset($errors['event_location']), 'An address over 255 characters must fail without truncation.');
$result = submitPackageBooking($db, array_replace($public, ['location_venue' => '', 'location_street' => '  12   Main Street  ']), str_repeat('c', 64));
checkValidation($result['code'] === 201 && str_starts_with($db->lastStatement->parameters[8], '12 Main Street, '), 'A valid street with no venue must preserve the successful submission contract and normalized stored address.');
echo "PASS: required street details, whitespace rejection, optional venue, segment deduplication, independent/province-free locations, and 255-character boundary; no database writes.\n";
