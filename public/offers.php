<?php
require __DIR__ . '/../src/includes/homepage.php';
require __DIR__ . '/../src/packages.php';
$offersPage = true;
$pageTitle = 'Offers & Party Packages · Dine N’ Brew';
$catalog = ['party' => [], 'cafe' => []];
$catalogError = false;
try {
    $catalog = publishedPackages(database());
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
            <div class="catalog-notice" role="status"><p>Package information is temporarily unavailable. Please try again later or <a href="tel:+639560187724">call 0956 018 7724</a>.</p></div>
        <?php elseif (!$catalog['party']): ?>
            <div class="catalog-notice" role="status"><p>No party packages are currently published. <a href="tel:+639560187724">Contact the café</a> about your event.</p></div>
        <?php else: ?>
            <div class="row g-4 align-items-stretch">
                <?php foreach ($catalog['party'] as $package): $details = $package['details']; ?>
                    <div class="col-12 col-lg-4">
                        <article class="party-card party-card-<?= packageEscape(strtolower($details['code'])) ?>">
                            <header class="party-card-heading">
                                <p>PARTY PACKAGE <?= packageEscape($details['code']) ?></p>
                                <h3><?= packageEscape($details['drink_category']) ?></h3>
                            </header>
                            <div class="party-card-content">
                                <div class="package-price"><span>Base price</span><strong>PHP <?= number_format((float) $details['base_price']) ?></strong></div>
                                <p class="package-servings"><?= (int) $details['servings'] ?> cups</p>
                                <p class="package-cup"><?= packageEscape($details['cup_size']) ?></p>
                                <ul class="package-highlights">
                                    <?php foreach ($details['flavor_options'] as $inclusion): ?><li><?= packageEscape($inclusion) ?></li><?php endforeach; ?>
                                    <li><?= (int) $details['service_hours'] ?> Hours of Service</li>
                                    <li><?= (int) $details['baristas'] ?> Baristas On-site</li>
                                </ul>
                                <details class="package-details">
                                    <summary>Preparation &amp; full details</summary>
                                    <div>
                                        <h4>Beverage setup</h4>
                                        <ul><li><?= (int) $details['on_site_percent'] ?>% On-site Preparation</li><li><?= (int) $details['pre_made_percent'] ?>% Pre-made</li></ul>
                                        <h4>Cup size</h4>
                                        <p><?= packageEscape($details['cup_size']) ?></p>
                                        <h4>Package inclusions</h4>
                                        <ul>
                                            <?php foreach ($details['flavor_options'] as $inclusion): ?><li><?= packageEscape($inclusion) ?></li><?php endforeach; ?>
                                            <li><?= (int) $details['service_hours'] ?> Hours of Service</li>
                                            <li><?= (int) $details['baristas'] ?> Baristas On-site</li>
                                        </ul>
                                        <a href="#service-information">Service &amp; additional hours</a>
                                    </div>
                                </details>
                                <?php if ((int) $package['is_bookable'] === 1): ?>
                                    <a class="btn button package-booking" href="booking.php?package_id=<?= (int) $package['id'] ?>" aria-label="Book Party Package <?= packageEscape($details['code']) ?>">Book This Package <?= homepageIcon('arrow-up-right') ?></a>
                                <?php else: ?>
                                    <a class="package-inquiry" href="tel:+639560187724">Call about this package</a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="package-confirmation-note">Booking requests are subject to our team’s review and confirmation. See service and payment terms below.</p>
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
                        <span><strong>Payment terms</strong><small>Deposit, remaining balance, and payment methods</small></span>
                        <span class="policy-toggle" aria-hidden="true"></span>
                    </summary>
                    <ul>
                        <li>A 50% down payment of the total estimated cost is required upon completion and submission of the order form.</li>
                        <li>The remaining balance must be paid upon arrival at the venue and before the start of service.</li>
                        <li>Accepted payment methods: Cash, GCash, or bank transfer.</li>
                        <li>Payment details will be provided upon request.</li>
                        <li>A receipt for the down payment will be issued upon receipt of payment.</li>
                        <li>The final invoice will be provided after service completion.</li>
                    </ul>
                </details>
                <details class="policy-details">
                    <summary>
                        <span><strong>Cancellation and rescheduling</strong><small>Notice period and down payment policy</small></span>
                        <span class="policy-toggle" aria-hidden="true"></span>
                    </summary>
                    <ul>
                        <li>Cancellation or rescheduling requests must be submitted at least 48 hours before the event date to avoid penalties.</li>
                        <li>For cancellations made less than 48 hours before the event, the down payment will be forfeited due to the exclusive reservation of the setup and lost schedule opportunity.</li>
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
