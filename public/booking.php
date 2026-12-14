<?php
require __DIR__ . '/../src/includes/booking_session.php';
require __DIR__ . '/../src/bookings.php';
require __DIR__ . '/../src/party_package_catalog.php';
require __DIR__ . '/../src/includes/homepage.php';
header('Cache-Control: no-store');
$bookingPage = true;
$pageTitle = 'Book a Package · Dine N’ Brew';
$packages = [];
$packageDetails = [];
$errors = [];
$message = '';
$result = null;
try {
    $db = database();
    $packages = bookablePackages($db);
    $packageDetails = bookingPartyPackageDetails($db);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validBookingToken($_POST)) {
            $message = 'Your form session has expired. Please review your details and submit again.';
        } else {
            $result = submitPackageBooking(database(), $_POST, $_POST['submission_key']);
            $errors = $result['errors'] ?? [];
            $message = $result['message'] ?? '';
        }
    }
} catch (Throwable $exception) {
    error_log('Booking page database failure: ' . $exception->getMessage());
    $message = 'Package information is temporarily unavailable. Please try again later or call ' . $cafePhone . '.';
}
$success = isset($result['id']);
$submissionKey = validBookingToken($_POST) ? $_POST['submission_key'] : bin2hex(random_bytes(32));
$_SESSION['booking_keys'] ??= [];
if (!in_array($submissionKey, $_SESSION['booking_keys'], true)) $_SESSION['booking_keys'][] = $submissionKey;
$_SESSION['booking_keys'] = array_slice($_SESSION['booking_keys'], -20);
$selectedId = $_POST['package_id'] ?? $_GET['package_id'] ?? '';
$selectedId = is_scalar($selectedId) ? (string) $selectedId : '';
$validIds = array_map('strval', array_column($packages, 'id'));
$invalidPreselection = $selectedId !== '' && !in_array($selectedId, $validIds, true);
if ($invalidPreselection) $selectedId = '';
$today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
function bookingEscape(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
}
function bookingField(string $name, string $label, string $type = 'text', bool $required = true, string $attributes = ''): void
{
    global $errors;
    $value = bookingEscape($_POST[$name] ?? '');
    $error = bookingEscape($errors[$name] ?? '');
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    $requiredAttribute = $required ? 'required' : '';
    $labelNote = $required ? ' <span aria-hidden="true">*</span>' : ' (optional)';
    $description = $name . '-error';
    if ($name === 'location_street') {
        $description .= ' location-street-help';
    }
    if ($name === 'booking_purpose') {
        $description .= ' purpose-note';
    }
    echo '<label class="form-label" for="' . $name . '">' . $label . $labelNote . '</label>';
    echo '<input class="form-control' . $invalid . '" id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . $value . '" ' . $requiredAttribute . ' ' . $attributes . ' aria-describedby="' . $description . '"' . ($invalid ? ' aria-invalid="true"' : '') . '>';
    echo '<div class="invalid-feedback" id="' . $name . '-error">' . $error . '</div>';
}
require __DIR__ . '/../src/includes/header.php';
require __DIR__ . '/../src/includes/navbar.php';
?>
<main id="main">
    <section class="booking-intro page-gutter" aria-labelledby="booking-heading">
        <img class="booking-hero-photo" src="assets/img/offers/raw/event-raw-02.JPG" alt="Dine N’ Brew beverage catering setup with a coffee machine, bottled drinks, and a barista" fetchpriority="high">
        <div class="row align-items-center position-relative">
            <div class="col-12 col-md-9 col-lg-7 booking-hero-copy">
                <h1 id="booking-heading">LET’S PLAN<br>SOMETHING <span>GOOD!</span></h1>
                <p>Planning a celebration or gathering? Explore our available packages and send us your booking request. We’ll get in touch to confirm the details.</p>
                <a class="btn button booking-hero-cta" href="#booking-request">Plan your gathering <?= homepageIcon('arrow-up') ?></a>
            </div>
        </div>
    </section>
    <section id="booking-request" class="booking-workspace page-gutter" aria-label="Package booking request" tabindex="-1">
        <div class="row g-4 g-lg-5">
            <div class="col-12 col-lg-4">
                <aside class="booking-guide sticky-lg-top">
                    <h2>Your gathering,<br>at our café.</h2>
                    <p>Choose a package and share your preferred schedule. Every new request starts as <strong class="booking-pending">Pending</strong>.</p>
                    <p>A preferred date and time do not reserve a slot. Our team will review your request and contact you for confirmation.</p>
                    <a href="<?= $cafePhoneUrl ?>">Questions? Call <?= $cafePhone ?></a>
                    <div class="booking-intro-note">
                        <strong>Just stopping by the café?</strong>
                        <p>Regular café visits are walk-in friendly. This form is for package and gathering requests.</p>
                    </div>
                </aside>
            </div>
            <div class="col-12 col-lg-8">
                <div id="booking-feedback" class="<?= $success ? 'alert alert-success' : ($message ? 'alert alert-danger' : '') ?>" role="status" aria-live="polite" tabindex="-1">
                    <?php if ($success): ?>
                        <h2>Request submitted</h2>
                        <p>Our team will review your preferred schedule and contact you.</p>
                        <p>Status: Pending · Request #<?= (int) $result['id'] ?></p>
                    <?php else: ?>
                        <?= bookingEscape($message) ?>
                    <?php endif; ?>
                </div>
                <p id="booking-progress" class="visually-hidden" role="status"></p>
                <?php if ($invalidPreselection): ?>
                    <p class="alert alert-warning">The linked package is not currently available for advance booking. Please choose from the available packages below.</p>
                <?php endif; ?>
                <?php if (!$packages): ?>
                    <div class="booking-empty" role="status">
                        <h2>Let’s talk about your plans.</h2>
                        <p>No packages are currently configured for advance booking. Please call the café about available offers and gatherings.</p>
                        <a class="btn button" href="<?= $cafePhoneUrl ?>">Call the Café</a>
                    </div>
                <?php endif; ?>
                <form id="booking-form" method="post" action="booking.php" <?= $success ? 'hidden' : '' ?>>
                    <input type="hidden" name="csrf_token" value="<?= bookingEscape($_SESSION['booking_csrf']) ?>">
                    <input type="hidden" name="submission_key" value="<?= bookingEscape($submissionKey) ?>">
                    <p class="required-note">Fields marked with * are required.</p>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Your Details</legend>
                        <div class="row g-3">
                            <div class="col-12 col-xl-7"><?php bookingField('full_name', 'Full name', 'text', true, 'autocomplete="name" minlength="2" maxlength="160" placeholder="e.g., Juan D. Santos" pattern="(?=.*\p{L})[\p{L}\p{M} .’&#39;\x2d]+" title="Use letters, spaces, hyphens, apostrophes, and periods."'); ?></div>
                            <div class="col-12 col-xl-5">
                                <label class="form-label" for="contact_number">Phone Number <span aria-hidden="true">*</span></label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text booking-phone-prefix d-none" id="booking-phone-prefix">+63</span>
                                    <input class="form-control<?= isset($errors['contact_number']) ? ' is-invalid' : '' ?>" id="contact_number" name="contact_number" type="tel"
                                        value="<?= bookingEscape($_POST['contact_number'] ?? '') ?>" required inputmode="numeric" autocomplete="tel" maxlength="30" placeholder="09XX XXX XXXX"
                                        aria-describedby="booking-phone-help contact_number-error" <?= isset($errors['contact_number']) ? 'aria-invalid="true"' : '' ?>>
                                    <div class="invalid-feedback" id="contact_number-error"><?= bookingEscape($errors['contact_number'] ?? '') ?></div>
                                </div>
                                <p class="form-text" id="booking-phone-help">Enter an 11-digit Philippine mobile number starting with 09.</p>
                            </div>
                            <div class="col-12"><?php bookingField('email', 'Email Address', 'email', true, 'autocomplete="email" maxlength="254" placeholder="e.g., juan.santos@example.com" pattern="[^@\s]+@[^@\s]+\.[^@\s]+"'); ?></div>
                        </div>
                    </fieldset>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Choose Your Package</legend>
                        <label class="form-label" for="package_id">Package or offer <span aria-hidden="true">*</span></label>
                        <select class="form-select <?= isset($errors['package_id']) ? 'is-invalid' : '' ?>" id="package_id" name="package_id" required aria-describedby="package_id-error package-description" <?= isset($errors['package_id']) ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Select a package or offer</option>
                            <?php foreach ($packages as $package): ?>
                                <option value="<?= (int) $package['id'] ?>" data-service-hours="<?= bookingEscape((json_decode($package['details_json'] ?? '{}', true))['service_hours'] ?? '') ?>" data-description="<?= bookingEscape($package['description']) ?>" <?= $selectedId === (string) $package['id'] ? 'selected' : '' ?>><?= bookingEscape($package['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="package_id-error"><?= bookingEscape($errors['package_id'] ?? '') ?></div>
                        <p class="form-text" id="package-description"></p>
                        <?php foreach ($packages as $package):
                            $details = json_decode($packageDetails[$package['id']] ?? 'null', true);
                            if (($details['category'] ?? null) !== 'party') continue;
                            $inclusions = packageInclusions($details);
                        ?>
                            <div class="mb-3" data-package-preview="<?= (int) $package['id'] ?>"<?= $selectedId === (string) $package['id'] ? '' : ' hidden' ?>>
                                <?php if (is_numeric($details['base_price'] ?? null)): ?>
                                    <p class="mb-1"><strong>Base price</strong> PHP <?= number_format((float) $details['base_price'], 2) ?></p>
                                <?php endif; ?>
                                <?php if ($inclusions): ?>
                                    <ul class="mb-2 text-break">
                                        <?php foreach ($inclusions as $inclusion): ?><li><?= bookingEscape($inclusion) ?></li><?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="row g-3 mt-1">
                            <div class="col-12 col-md-8"><?php bookingField('booking_purpose', 'Purpose of gathering', 'text', true, 'maxlength="160" placeholder="e.g., Birthday celebration"'); ?><p class="form-text" id="purpose-note">Tell us what you're celebrating or organizing (e.g., birthday, corporate event, wedding, or private gathering).</p></div>
                            <div class="col-12 col-md-4"><?php bookingField('guest_count', 'Number of guests', 'number', true, sprintf('min="%d" max="%d" step="1" inputmode="numeric" placeholder="e.g., 30"', BOOKING_GUEST_MIN, BOOKING_GUEST_MAX)); ?></div>
                        </div>
                    </fieldset>
                    <fieldset id="booking-location" <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Event Location <span aria-hidden="true">*</span></legend>
                        <div class="row g-3">
                            <div class="col-12"><?php bookingField('location_venue', 'Event Venue / Establishment Name', 'text', false, 'maxlength="120" autocomplete="organization" placeholder="e.g. Function Hall, Café, or Establishment"'); ?></div>
                            <?php foreach (['region' => 'Region', 'province' => 'Province (where applicable)', 'city' => 'City / Municipality', 'barangay' => 'Barangay'] as $part => $label): ?>
                                <?php $locationField = 'location_' . $part; ?>
                                <div class="col-12 col-md-6">
                                    <label class="form-label" for="<?= $locationField ?>"><?= $label ?><?= $part !== 'province' ? ' <span aria-hidden="true">*</span>' : '' ?></label>
                                    <select class="form-select<?= isset($errors[$locationField]) ? ' is-invalid' : '' ?>" id="<?= $locationField ?>" name="<?= $locationField ?>"
                                        data-saved="<?= bookingEscape($_POST[$locationField] ?? '') ?>" <?= $part !== 'province' ? 'required' : '' ?> disabled
                                        aria-describedby="<?= $locationField ?>-error" <?= isset($errors[$locationField]) ? 'aria-invalid="true"' : '' ?>>
                                        <option value="">Select <?= strtolower($label) ?></option>
                                    </select>
                                    <div class="invalid-feedback" id="<?= $locationField ?>-error"><?= bookingEscape($errors[$locationField] ?? '') ?></div>
                                </div>
                            <?php endforeach; ?>
                            <div class="col-12">
                                <?php bookingField('location_street', 'Street, Building, or Landmark', 'text', true, 'maxlength="160" autocomplete="street-address" placeholder="House/lot number, street, building, subdivision, or nearby landmark"'); ?>
                                <p class="form-text mb-0" id="location-street-help">Provide specific details to help our team locate your event venue.</p>
                            </div>
                            <div class="col-12">
                                <?php bookingField('event_location', 'Complete Event Address', 'text', true, 'readonly placeholder="Your complete address will appear here"'); ?>
                                <p class="form-text mb-0" id="location-length-note">Complete address must fit within 255 characters.</p>
                            </div>
                        </div>
                        <p class="form-text mb-0" id="location-load-status" role="status">Loading Philippine location options…</p>
                        <button class="btn button button-outline mt-2" id="location-retry" type="button" hidden>Retry loading locations</button>
                        <noscript><p class="form-text">Enable JavaScript to choose the event location.</p></noscript>
                    </fieldset>
                    <fieldset class="booking-schedule" <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Preferred Schedule</legend>
                        <p class="schedule-note">Select your preferred date and time. Our team will confirm availability after reviewing your request.</p>
                        <div class="schedule-layout row g-3">
                            <div class="booking-calendar col-12 col-xl-6" id="booking-calendar" hidden>
                                <p class="form-label" id="schedule-date-label">Preferred date <span aria-hidden="true">*</span></p>
                                <div class="calendar-toolbar">
                                    <button class="calendar-nav" type="button" id="calendar-previous" aria-label="Previous month"><?= homepageIcon('arrow-up') ?></button>
                                    <h3 id="calendar-month" aria-live="polite"></h3>
                                    <button class="calendar-nav" type="button" id="calendar-next" aria-label="Next month"><?= homepageIcon('arrow-up') ?></button>
                                </div>
                                <div class="calendar-weekdays" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
                                <div class="calendar-days" id="calendar-days" role="group" aria-labelledby="schedule-date-label calendar-month" aria-describedby="preferred_date-error" tabindex="-1"></div>
                                <ul class="calendar-legend list-unstyled d-flex flex-wrap gap-2 mt-3 mb-0" aria-label="Date availability legend">
                                    <li><span class="calendar-legend-key" aria-hidden="true"></span><span><strong>Open for requests</strong> – Submit a preferred date for staff review.</span></li>
                                    <li><span class="calendar-legend-key is-selected" aria-hidden="true"></span><span><strong>Selected</strong> – Date currently selected by you.</span></li>
                                    <li><span class="calendar-legend-key is-unavailable" aria-hidden="true"></span><span><strong>Closed</strong> – Holidays, administrator closures, or confirmed events unavailable for new requests.</span></li>
                                    <li><span class="calendar-legend-key is-past" aria-hidden="true"></span><span><strong>Past Date</strong> – Dates that have already passed.</span></li>
                                </ul>
                                <p class="form-text mb-0">Final availability is confirmed by our team when reviewing your request.</p>
                            </div>
                            <div class="schedule-details col-12 col-xl-6">
                                <div class="schedule-field">
                                    <div class="schedule-date" id="schedule-date" hidden>
                                        <span class="form-label">Selected date</span>
                                        <p class="schedule-date-value" id="calendar-selection" aria-live="polite">Select your preferred date.</p>
                                    </div>
                                    <label class="form-label" for="preferred_date">Preferred date <span aria-hidden="true">*</span></label>
                                    <input class="form-control<?= isset($errors['preferred_date']) ? ' is-invalid' : '' ?>" id="preferred_date" name="preferred_date" type="date" value="<?= bookingEscape($_POST['preferred_date'] ?? '') ?>" min="<?= $today ?>" max="9999-12-31" required aria-describedby="preferred_date-error" <?= isset($errors['preferred_date']) ? 'aria-invalid="true"' : '' ?>>
                                    <div class="invalid-feedback" id="preferred_date-error"><?= bookingEscape($errors['preferred_date'] ?? '') ?></div>
                                </div>
                                <div class="schedule-field">
                                    <div class="schedule-time <?= isset($errors['preferred_time']) ? 'is-invalid' : '' ?>" id="schedule-time" role="group" aria-labelledby="schedule-time-label" aria-describedby="preferred_time-error" tabindex="-1" hidden>
                                        <span class="form-label" id="schedule-time-label">Preferred time <span aria-hidden="true">*</span></span>
                                        <div class="schedule-time-controls">
                                            <div>
                                                <label class="schedule-time-label" for="schedule-hour">Hour</label>
                                                <select class="form-select schedule-time-select" id="schedule-hour" aria-describedby="preferred_time-error">
                                                    <option value="" selected disabled>—</option>
                                                    <?php for ($hour = 1; $hour <= 12; $hour++): ?>
                                                        <option><?= sprintf('%02d', $hour) ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="schedule-time-label" for="schedule-minute">Minute</label>
                                                <select class="form-select schedule-time-select" id="schedule-minute" aria-describedby="preferred_time-error">
                                                    <option value="" selected disabled>—</option>
                                                    <?php for ($minute = 0; $minute < 60; $minute += 30): ?>
                                                        <option><?= sprintf('%02d', $minute) ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="schedule-time-label" for="schedule-period">AM or PM</label>
                                                <select class="form-select schedule-time-select" id="schedule-period" aria-describedby="preferred_time-error">
                                                    <option>AM</option>
                                                    <option>PM</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <label class="form-label" for="preferred_time">Preferred time <span aria-hidden="true">*</span></label>
                                    <input class="form-control<?= isset($errors['preferred_time']) ? ' is-invalid' : '' ?>" id="preferred_time" name="preferred_time" type="time" step="1800" value="<?= bookingEscape($_POST['preferred_time'] ?? '') ?>" required aria-describedby="preferred_time-error" <?= isset($errors['preferred_time']) ? 'aria-invalid="true"' : '' ?>>
                                    <div class="invalid-feedback" id="preferred_time-error"><?= bookingEscape($errors['preferred_time'] ?? '') ?></div>
                                    <div class="mt-3" id="estimated-service" hidden>
                                        <span class="form-label d-block" id="estimated-end-label">Estimated End Time</span>
                                        <output id="estimated-end-time" aria-labelledby="estimated-end-label" aria-live="polite">Select a package, date and start time.</output>
                                        <p class="form-text mb-0" id="service-duration"></p>
                                    </div>
                                </div>
                                <p class="schedule-timezone">All dates and times use Philippine time.</p>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Additional Information</legend>
                        <label class="form-label" for="special_requests">Special requests (optional)</label>
                        <textarea class="form-control <?= isset($errors['special_requests']) ? 'is-invalid' : '' ?>" id="special_requests" name="special_requests" rows="4" maxlength="3000" aria-describedby="special_requests-error requests-help" <?= isset($errors['special_requests']) ? 'aria-invalid="true"' : '' ?>><?= bookingEscape($_POST['special_requests'] ?? '') ?></textarea>
                        <div class="invalid-feedback" id="special_requests-error"><?= bookingEscape($errors['special_requests'] ?? '') ?></div>
                        <p class="form-text" id="requests-help">Share any notes about your gathering that we should review.</p>
                    </fieldset>
                    <div class="booking-submit-row">
                        <button class="btn button" id="booking-submit" type="submit" <?= !$packages ? 'disabled' : '' ?>>SUBMIT BOOKING REQUEST</button>
                        <p>Submitting a request does not confirm a booking.</p>
                    </div>
                </form>
                <?php
                $feedbackExperience = 'user_experience';
                $feedbackTitle = 'Your website experience';
                $feedbackQuestion = 'How easy was it to submit your booking request?';
                $feedbackVisible = $success;
                $feedbackToken = $result['feedback_token'] ?? '';
                require __DIR__ . '/../src/includes/experience_feedback.php';
                ?>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
