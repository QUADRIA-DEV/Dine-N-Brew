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
    if ($name === 'booking_purpose') {
        $labelNote = ' <span id="purpose-required" aria-hidden="true" hidden>*</span><span id="purpose-label-note">(if not included in package)</span>';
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
                    <a href="<?= $cafePhoneUrl ?>">Questions? Call <?= $cafePhone ?></a>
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
                    <p class="required-note">An asterisk (*) marks a required field.</p>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Your details</legend>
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
                        <legend>Choose your package</legend>
                        <label class="form-label" for="package_id">Package or offer <span aria-hidden="true">*</span></label>
                        <select class="form-select <?= isset($errors['package_id']) ? 'is-invalid' : '' ?>" id="package_id" name="package_id" required aria-describedby="package_id-error package-description" <?= isset($errors['package_id']) ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Select a package or offer</option>
                            <?php foreach ($packages as $package): ?>
                                <option value="<?= (int) $package['id'] ?>" data-purpose="<?= bookingEscape($package['booking_purpose']) ?>" data-description="<?= bookingEscape($package['description']) ?>" <?= $selectedId === (string) $package['id'] ? 'selected' : '' ?>><?= bookingEscape($package['name']) ?></option>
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
                                <?php if (isset($details['image_type'])): ?>
                                    <img class="img-thumbnail d-block mb-2" src="package-image.php?id=<?= (int) $package['id'] ?>" width="160" alt="" loading="lazy">
                                <?php endif; ?>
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
                            <div class="col-12 col-md-8"><?php bookingField('booking_purpose', 'Purpose of gathering', 'text', false, 'maxlength="160" placeholder="e.g., Birthday celebration"'); ?><p class="form-text" id="purpose-note">Required when the package does not specify a purpose.</p></div>
                            <div class="col-12 col-md-4"><?php bookingField('guest_count', 'Number of guests', 'number', true, 'min="1" max="2147483647" step="1" inputmode="numeric" placeholder="e.g., 30"'); ?></div>
                        </div>
                    </fieldset>
                    <fieldset class="booking-schedule" <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Preferred schedule</legend>
                        <p class="schedule-note">Select your preferred date and time. Our team will confirm availability after reviewing your request.</p>
                        <div class="schedule-layout">
                            <div class="booking-calendar" id="booking-calendar" hidden>
                                <p class="form-label" id="schedule-date-label">Preferred date <span aria-hidden="true">*</span></p>
                                <div class="calendar-toolbar">
                                    <button class="calendar-nav" type="button" id="calendar-previous" aria-label="Previous month"><?= homepageIcon('arrow-up') ?></button>
                                    <h3 id="calendar-month" aria-live="polite"></h3>
                                    <button class="calendar-nav" type="button" id="calendar-next" aria-label="Next month"><?= homepageIcon('arrow-up') ?></button>
                                </div>
                                <div class="calendar-weekdays" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
                                <div class="calendar-days" id="calendar-days" role="group" aria-labelledby="schedule-date-label calendar-month" aria-describedby="preferred_date-error" tabindex="-1"></div>
                                <p class="calendar-note">Past dates are crossed out.</p>
                            </div>
                            <div class="schedule-details">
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
                                                    <?php for ($minute = 0; $minute < 60; $minute++): ?>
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
                                    <input class="form-control<?= isset($errors['preferred_time']) ? ' is-invalid' : '' ?>" id="preferred_time" name="preferred_time" type="time" value="<?= bookingEscape($_POST['preferred_time'] ?? '') ?>" required aria-describedby="preferred_time-error" <?= isset($errors['preferred_time']) ? 'aria-invalid="true"' : '' ?>>
                                    <div class="invalid-feedback" id="preferred_time-error"><?= bookingEscape($errors['preferred_time'] ?? '') ?></div>
                                </div>
                                <p class="schedule-timezone">All dates and times use Philippine time.</p>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset <?= !$packages ? 'disabled' : '' ?>>
                        <legend>Additional information</legend>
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
