<?php
require __DIR__ . '/../src/includes/homepage.php';
require __DIR__ . '/../src/party_package_catalog.php';
$offersPage = true;
$pageTitle = 'Offers & Party Packages · Dine N’ Brew';
$catalog = ['party' => [], 'cafe' => []];
$catalogError = false;
try {
    $catalog = publicPackageCatalog(database());
} catch (Throwable $exception) {
    error_log('Package catalog unavailable: ' . $exception->getMessage());
    $catalogError = true;
}
require __DIR__ . '/../src/includes/header.php';
require __DIR__ . '/../src/includes/navbar.php';
?>
<main id="main">
    <section class="offers-hero page-gutter" aria-labelledby="offers-page-title">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-12 col-lg-7">
                <h1 id="offers-page-title">GOOD DRINKS.<br><span>GREAT GATHERINGS.</span></h1>
                <p>Make your celebrations extra special with Dine N’ Brew’s coffee and non-coffee catering packages. Find the perfect drink selection for your next gathering.</p>
                <a class="btn button" href="#party-packages">Explore Our Packages <?= homepageIcon('arrow-up-right') ?></a>
            </div>
            <div class="col-12 col-lg-5">
                <figure class="offers-hero-photo">
                    <img src="assets/img/cafe/drink-served-at-counter.jpg" width="1800" height="1350" alt="A drink served across the Dine N’ Brew café counter" fetchpriority="high">
                    <figcaption>From our café to your celebration.</figcaption>
                </figure>
            </div>
        </div>
    </section>
    <section class="party-catalog page-gutter" id="party-packages" aria-labelledby="party-packages-title">
        <div class="catalog-heading">
            <p class="section-kicker">Mobile coffee &amp; beverage catering</p>
            <h2 id="party-packages-title">FIND YOUR PERFECT<br>PARTY PACKAGE</h2>
            <p>Whether you’re serving coffee lovers, non-coffee drinkers, or a mix of both, we’ve got a package for your celebration.</p>
        </div>
        <?php if ($catalogError): ?>
            <div class="catalog-notice" role="status"><p>Package information is temporarily unavailable. Please try again later or <a href="<?= $cafePhoneUrl ?>">call <?= $cafePhone ?></a>.</p></div>
        <?php elseif (!$catalog['party']): ?>
            <div class="catalog-notice" role="status"><p>No party packages are currently published. <a href="<?= $cafePhoneUrl ?>">Contact the café</a> about your event.</p></div>
        <?php else: ?>
            <div class="row g-4 align-items-stretch">
                <?php foreach ($catalog['party'] as $package):
                    $details = $package['details'];
                    $code = $details['code'] ?? '';
                    $name = isset($details['inclusions']) ? $package['name'] : ($details['drink_category'] ?? $package['name']);
                ?>
                    <div class="col-12 col-lg-4">
                        <article class="party-card<?= $code !== '' ? ' party-card-' . packageEscape(strtolower($code)) : '' ?>">
                            <header class="party-card-heading">
                                <?php if ($code !== ''): ?><p>PARTY PACKAGE <?= packageEscape($code) ?></p><?php endif; ?>
                                <h3 class="text-break"><?= packageEscape($name) ?></h3>
                            </header>
                            <?php if (isset($details['image_type'])): ?>
                                <img class="party-card-image" src="package-image.php?id=<?= (int) $package['id'] ?>" alt="" loading="lazy">
                            <?php endif; ?>
                            <div class="party-card-content">
                                <?php if (is_numeric($details['base_price'] ?? null)): ?>
                                    <div class="package-price"><span>Base price</span><strong>PHP <?= number_format((float) $details['base_price'], fmod((float) $details['base_price'], 1) === 0.0 ? 0 : 2) ?></strong></div>
                                <?php endif; ?>
                                <?php if (isset($details['servings'])): ?><p class="package-servings"><?= (int) $details['servings'] ?> cups</p><?php endif; ?>
                                <?php if (isset($details['cup_size'])): ?><p class="package-cup"><?= packageEscape($details['cup_size']) ?></p><?php endif; ?>
                                <p class="text-break"><?= packageEscape($package['description']) ?></p>
                                <?php if ($inclusions = packageInclusions($details)): ?>
                                    <ul class="package-highlights text-break">
                                        <?php foreach ($inclusions as $inclusion): ?><li><?= packageEscape($inclusion) ?></li><?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <?php if (isset($details['on_site_percent'], $details['pre_made_percent'])): ?>
                                    <details class="package-details">
                                        <summary>Preparation &amp; full details</summary>
                                        <div>
                                            <h4>Beverage setup</h4>
                                            <ul><li><?= (int) $details['on_site_percent'] ?>% On-site Preparation</li><li><?= (int) $details['pre_made_percent'] ?>% Pre-made</li></ul>
                                            <a href="#service-information">Service &amp; additional hours</a>
                                        </div>
                                    </details>
                                <?php endif; ?>
                                <?php if ((int) $package['is_bookable'] === 1): ?>
                                    <a class="btn button package-booking" href="booking.php?package_id=<?= (int) $package['id'] ?>" aria-label="Book <?= packageEscape($package['name']) ?>">Book This Package <?= homepageIcon('arrow-up-right') ?></a>
                                <?php else: ?>
                                    <a class="package-inquiry" href="<?= $cafePhoneUrl ?>">Call about this package</a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="package-confirmation-note">Booking requests are subject to our team’s review and confirmation. See the service information and booking confirmation process below.</p>
    </section>
    <section class="cafe-promos page-gutter" id="cafe-promos" aria-labelledby="cafe-promos-title">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-12 col-lg-5 cafe-visit-copy">
                <h2 id="cafe-promos-title">COFFEE, BITES<br>&amp; CATCH-UPS.</h2>
                <p>Drop by for coffee, milk tea, rice meals, and bites. Walk-ins are welcome for everyday café visits.</p>
                <a class="btn button button-brown" href="index.php#menu">See the café menu <?= homepageIcon('arrow-up-right') ?></a>
            </div>
            <div class="col-12 col-lg-7">
                <?php if ($catalog['cafe']): ?>
                    <?php foreach ($catalog['cafe'] as $offer): ?>
                        <article class="cafe-offer"><h3><?= packageEscape($offer['name']) ?></h3><p><?= packageEscape($offer['description']) ?></p>
                            <?php if ((int) $offer['is_bookable'] === 1): ?><a class="text-link" href="booking.php?package_id=<?= (int) $offer['id'] ?>">Book This Package <?= homepageIcon('arrow-up-right') ?></a><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <img class="cafe-visit-photo" src="assets/img/cafe/milk-tea-at-window-table.jpg" alt="Friends enjoying drinks by the café window" width="1800" height="1350" loading="lazy" decoding="async">
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="service-section page-gutter" id="service-information" aria-labelledby="service-title">
        <div class="row g-4 g-lg-5">
            <div class="col-12 col-lg-6">
                <h2 id="service-title">WE’LL BRING<br>THE GOOD DRINKS.</h2>
                <h3>Service duration</h3>
                <p>Each package includes three hours of service.</p>
                <h3>Service arrival</h3>
                <p>Dine N’ Brew agrees to arrive and commence service at the time specified by the event organizer.</p>
            </div>
            <div class="col-12 col-lg-6">
                <div class="additional-hours">
                    <h3>Additional service hours</h3>
                    <p>These charges apply beyond the included three-hour service.</p>
                    <dl><div><dt>First additional hour</dt><dd>PHP 1,000</dd></div><div><dt>Each subsequent additional hour</dt><dd>PHP 500 per hour</dd></div></dl>
                </div>
            </div>
        </div>
    </section>
    <section class="policy-section page-gutter" aria-labelledby="policy-title">
        <div class="row g-4 g-lg-5">
            <div class="col-12 col-lg-4"><h2 id="policy-title">A FEW DETAILS<br>BEFORE WE PLAN.</h2></div>
            <div class="col-12 col-lg-8">
                <details class="policy-details" open>
                    <summary>
                        <span><strong>Booking Confirmation</strong><small>Contract and confirmation process</small></span>
                        <span class="policy-toggle" aria-hidden="true"></span>
                    </summary>
                    <ul>
                        <li>All booking requests are subject to review and confirmation by our team.</li>
                        <li>Once confirmed, a contract will be sent to your provided email address.</li>
                        <li>The contract will contain the payment details, cancellation policy, and other terms and conditions.</li>
                        <li>Customers are expected to review and sign the contract to proceed with their booking.</li>
                    </ul>
                </details>
            </div>
        </div>
    </section>
    <section class="offers-final-cta page-gutter">
        <div class="row g-4 align-items-center">
            <div class="col-12 col-lg-8"><h2>LET’S MAKE YOUR EVENT<br>A LITTLE MORE SPECIAL.</h2><p>Found the package that fits your celebration? Send us your booking request and let our team help you plan the details.</p></div>
            <div class="col-12 col-lg-4 d-flex justify-content-lg-end"><a class="btn button button-brown" href="booking.php">BOOK YOUR PACKAGE <?= homepageIcon('arrow-up-right') ?></a></div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
