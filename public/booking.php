<?php
require __DIR__ . '/../src/includes/booking_session.php';
require __DIR__ . '/../src/bookings.php';
require __DIR__ . '/../src/includes/homepage.php';
header('Cache-Control: no-store');
$bookingPage = true;
$pageTitle = 'Book a Package · Dine N’ Brew';
$packages = [];
$errors = [];
$message = '';
$result = null;
try {
    $packages = bookablePackages(database());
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
    $message = 'Package information is temporarily unavailable. Please try again later or call 0956 018 7724.';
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
    echo '<label class="form-label" for="' . $name . '">' . $label . ($required ? ' <span aria-hidden="true">*</span>' : ($name === 'booking_purpose' ? ' (if not included in package)' : ' (optional)')) . '</label>';
    echo '<input class="form-control' . $invalid . '" id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . $value . '" ' . $requiredAttribute . ' ' . $attributes . ' aria-describedby="' . $name . '-error">';
    echo '<div class="invalid-feedback" id="' . $name . '-error">' . $error . '</div>';
}
require __DIR__ . '/../src/includes/header.php';
require __DIR__ . '/../src/includes/navbar.php';
?>
<main id="main">
    <section class="booking-intro page-gutter">
        <div class="row align-items-center g-4">
            <div class="col-12 col-lg-8">
                <h1>LET’S PLAN<br>SOMETHING GOOD!</h1>
                <p>Planning a celebration or gathering? Explore our available packages and send us your booking request. We’ll get in touch to confirm the details.</p>
            </div>
            <div class="col-12 col-lg-4 booking-intro-note">
                <strong>Just stopping by the café?</strong>
                <p>Regular café visits are walk-in friendly. This form is for package and gathering requests.</p>
            </div>
        </div>
    </section>
    <section class="booking-workspace page-gutter" aria-label="Package booking request">
        <div class="row g-4 g-lg-5">
            <div class="col-12 col-lg-4">
                <aside class="booking-guide">
                    <img src="assets/img/cafe/cafe-seating-and-green-wall.jpg" alt="Friends sharing a table at Dine N’ Brew" width="1800" height="1350">
                    <h2>Your gathering,<br>at our café.</h2>
                    <p>Choose a package and share your preferred schedule. Every new request starts as <strong>Pending</strong>.</p>
                    <p>A preferred date and time do not reserve a slot. Our team will review your request and contact you for confirmation.</p>
                    <a href="tel:+639560187724">Questions? Call 0956 018 7724</a>
                </aside>
            </div>
            <div class="col-12 col-lg-8">
                <div id="booking-feedback" class="<?= $success ? 'alert alert-success' : ($message ? 'alert alert-danger' : '') ?>" role="status" aria-live="polite" tabindex="-1">
                    <?php if ($success): ?>
                        <h2>Request submitted</h2>
                        <p>Your booking request has been submitted! Our team will review your details and contact you for confirmation.</p>
                        <p>Status: <strong>Pending</strong> · Request #<?= (int) $result['id'] ?></p>
                    <?php else: ?>
                        <?= bookingEscape($message) ?>
                    <?php endif; ?>
                </div>
                <?php if ($invalidPreselection): ?>
                    <p class="alert alert-warning">The linked package is not currently available for advance booking. Please choose from the available packages below.</p>
                <?php endif; ?>
                <?php if (!$packages): ?>
                    <div class="booking-empty" role="status">
                        <h2>Let’s talk about your plans.</h2>
                        <p>No packages are currently configured for advance booking. Please call the café about available offers and gatherings.</p>
                        <a class="btn button" href="tel:+639560187724">Call the Café</a>
                    </div>
                <?php endif; ?>
                <form id="booking-form" method="post" action="booking.php" data-today="<?= $today ?>" <?= $success ? 'hidden' : '' ?>>
                    <input type="hidden" name="csrf_token" value="<?= bookingEscape($_SESSION['booking_csrf']) ?>">
                    <input type="hidden" name="submission_key" value="<?= bookingEscape($submissionKey) ?>">
                    <p class="required-note">Fields marked * are required.</p>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Your details</legend>
                        <div class="row g-3">
                            <div class="col-12 col-md-6"><?php bookingField('full_name', 'Full name', 'text', true, 'autocomplete="name" minlength="2" maxlength="160"'); ?></div>
                            <div class="col-12 col-md-6"><?php bookingField('contact_number', 'Contact number', 'tel', true, 'autocomplete="tel" maxlength="30" placeholder="0917 123 4567"'); ?></div>
                            <div class="col-12"><?php bookingField('email', 'Email address', 'email', false, 'autocomplete="email" maxlength="254"'); ?></div>
                        </div>
                    </fieldset>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Choose your package</legend>
                        <label class="form-label" for="package_id">Package or offer *</label>
                        <select class="form-select <?= isset($errors['package_id']) ? 'is-invalid' : '' ?>" id="package_id" name="package_id" required aria-describedby="package_id-error package-description">
                            <option value="">Choose an available package</option>
                            <?php foreach ($packages as $package): ?>
                                <option value="<?= (int) $package['id'] ?>" data-purpose="<?= bookingEscape($package['booking_purpose']) ?>" data-description="<?= bookingEscape($package['description']) ?>" <?= $selectedId === (string) $package['id'] ? 'selected' : '' ?>><?= bookingEscape($package['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="package_id-error"><?= bookingEscape($errors['package_id'] ?? '') ?></div>
                        <p class="form-text" id="package-description"></p>
                        <div class="row g-3 mt-1">
                            <div class="col-12 col-md-7"><?php bookingField('booking_purpose', 'Purpose of gathering', 'text', false, 'maxlength="160"'); ?><p class="form-text" id="purpose-note">Required when the package does not specify a purpose.</p></div>
                            <div class="col-12 col-md-5"><?php bookingField('guest_count', 'Number of guests', 'number', true, 'min="1" max="2147483647" step="1" inputmode="numeric"'); ?></div>
                        </div>
                    </fieldset>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Preferred schedule</legend>
                        <p class="schedule-note">Select your preferred date and time. These are subject to our team’s confirmation.</p>
                        <div class="row g-4">
                            <div class="col-12 col-md-7">
                                <div class="booking-calendar" id="booking-calendar" hidden>
                                    <div class="calendar-toolbar">
                                        <button class="calendar-nav" type="button" id="calendar-previous" aria-label="Previous month"><?= homepageIcon('arrow-up-right') ?></button>
                                        <h3 id="calendar-month" aria-live="polite"></h3>
                                        <button class="calendar-nav" type="button" id="calendar-next" aria-label="Next month"><?= homepageIcon('arrow-up-right') ?></button>
                                    </div>
                                    <div class="calendar-weekdays" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
                                    <div class="calendar-days" id="calendar-days" role="group" aria-labelledby="calendar-month"></div>
                                    <p id="calendar-selection" class="form-text" aria-live="polite">Choose a preferred date.</p>
                                </div>
                            </div>
                            <div class="col-12 col-md-5">
                                <?php bookingField('preferred_date', 'Preferred date', 'date', true, 'min="' . $today . '" max="9999-12-31"'); ?>
                                <div class="mt-3"><?php bookingField('preferred_time', 'Preferred time', 'time'); ?></div>
                                <p class="form-text mt-3">All dates and times use Philippine time. Past dates cannot be selected.</p>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Additional information</legend>
                        <label class="form-label" for="special_requests">Special requests or instructions (optional)</label>
                        <textarea class="form-control <?= isset($errors['special_requests']) ? 'is-invalid' : '' ?>" id="special_requests" name="special_requests" rows="4" maxlength="3000" aria-describedby="special_requests-error requests-help"><?= bookingEscape($_POST['special_requests'] ?? '') ?></textarea>
                        <div class="invalid-feedback" id="special_requests-error"><?= bookingEscape($errors['special_requests'] ?? '') ?></div>
                        <p class="form-text" id="requests-help">Share relevant details about your gathering or any requests you’d like us to consider.</p>
                    </fieldset>
                    <div class="booking-submit-row">
                        <button class="btn button" id="booking-submit" type="submit" <?= !$packages ? 'disabled' : '' ?>>SUBMIT BOOKING REQUEST</button>
                        <p>Submitting a request does not confirm a booking.</p>
                    </div>
                </form>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
