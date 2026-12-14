<?php require __DIR__ . '/../src/includes/homepage.php'; ?>
<?php $showHomepageSplash = true; ?>
<?php require __DIR__ . '/../src/includes/header.php'; ?>
<dialog class="homepage-splash" id="homepage-splash" aria-label="Opening the café"></dialog>
<script src="assets/js/splash.js"></script>
<?php require __DIR__ . '/../src/includes/navbar.php'; ?>
<main id="main">
    <section class="hero page-gutter" aria-labelledby="hero-title">
        <img class="hero-backdrop" src="assets/img/cafe/friends-sharing-drinks.jpg" alt="Friends sharing coffee and milk tea at Dine N’ Brew" width="1800" height="1350" fetchpriority="high">
        <div class="row hero-row align-items-center w-100 m-0">
            <div class="col-12 col-lg-7 px-0 hero-copy">
                <h1 id="hero-title">DINE NA, <span class="d-block">BRO!</span></h1>
                <p class="hero-subheading">Your neighborhood spot for good food, good coffee, and good company.</p>
                <div class="hero-actions d-flex flex-wrap gap-3">
                    <a class="btn button" href="<?= $bookingUrl ?>">Book a Package</a>
                    <a class="btn button button-outline" href="#offers">Explore Our Packages</a>
                </div>
            </div>
        </div>
    </section>
    <section class="menu-section page-gutter" id="menu" aria-labelledby="menu-title">
        <h2 id="menu-title"><span class="d-inline-block">GOOD FOOD.</span> <span class="d-inline-block">GOOD BREWS.</span></h2>
        <p>Explore our coffee, milk tea, rice meals, and snacks.</p>
        <button class="btn button menu-open mt-3" type="button" data-bs-toggle="modal" data-bs-target="#cafe-menu" aria-haspopup="dialog">View Our Menu <?= homepageIcon('arrow-up-right') ?></button>
    </section>
    <section class="explore-section page-gutter" id="our-cafe" aria-labelledby="explore-title">
        <div class="section-heading text-center">
            <p class="section-kicker">Explore</p>
            <h2 id="explore-title">A little more Dine N’ Brew</h2>
            <p class="mt-3">A family-owned café built on shared dreams, passion, and the joy of bringing people together.</p>
            <a class="cafe-story-link d-inline-flex align-items-center gap-1 mt-2" href="#cafe-about" data-bs-toggle="modal" aria-haspopup="dialog">Learn More About Us <?= homepageIcon('arrow-up-right') ?></a>
        </div>
        <div class="row g-4">
            <div class="col-12 col-md-4">
                <a class="feature-panel menu-panel" href="#cafe-menu" data-bs-toggle="modal" role="button">
                    <div class="feature-copy">
                        <h3>CHECK<br>THE MENU</h3>
                        <p>Coffee, milk tea, rice meals, and bites.</p>
                        <span class="feature-arrow"><?= homepageIcon('arrow-up-right', 24) ?></span>
                    </div>
                    <img src="assets/img/cafe/milk-tea-at-window-table.jpg" alt="Milk tea and coffee shared at a table" width="4032" height="3024" loading="lazy">
                </a>
            </div>
            <div class="col-12 col-md-4">
                <a class="feature-panel reserve-panel" href="<?= $bookingUrl ?>">
                    <img src="assets/img/cafe/friends-in-dining-room.jpg" alt="" width="5550" height="4163" loading="lazy">
                    <div class="feature-copy">
                        <h3>PLAN YOUR<br>GATHERING</h3>
                        <p>Walk in for everyday café visits. Book ahead for eligible packages and gatherings.</p>
                        <span class="feature-arrow"><?= homepageIcon('arrow-up-right', 24) ?></span>
                    </div>
                </a>
            </div>
            <div class="col-12 col-md-4">
                <a class="feature-panel package-panel" href="#offers">
                    <div class="feature-copy">
                        <h3>PARTY<br>PACKAGES</h3>
                        <p>Make room for your next get-together.</p>
                    </div>
                    <img src="assets/img/offers/raw/event-raw-02.JPG" alt="Dine N’ Brew party package drinks and coffee station at an event" width="1600" height="1600" loading="lazy">
                </a>
            </div>
        </div>
    </section>
    <section class="offers-section page-gutter" id="offers" aria-labelledby="offers-title">
            <div class="row align-items-center gy-4 position-relative">
            <div class="col-12 col-lg-7 offers-copy">
                <p class="section-label">Offers &amp; party packages</p>
                <h2 id="offers-title">Good times. Better together.</h2>
                <p>Planning a birthday, a catch-up, or a reason to celebrate? Ask us about café promotions and party packages.</p>
                <a class="btn button button-brown" href="<?= $offersUrl ?>">Explore Packages <?= homepageIcon('arrow-up-right') ?></a>
            </div>
            <div class="col-12 col-lg-5">
                <div class="party-photos mt-4 mt-lg-0">
                    <img src="assets/img/offers/edited/event-02.jpg" alt="Dine N’ Brew coffee and snack service at a client event" width="3375" height="6000" loading="lazy">
                    <img src="assets/img/offers/edited/event-01.jpg" alt="Customers and Dine N’ Brew staff enjoying a client event" width="3375" height="6000" loading="lazy">
                </div>
            </div>
        </div>
    </section>
    <section class="moments-section page-gutter" id="moments" aria-labelledby="moments-title">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 moments-heading">
            <h2 id="moments-title">Our Dine N’ Brew <span>Moments</span></h2>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn button social-button" href="<?= $instagramUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="View Dine N’ Brew on Instagram">
                    <img src="assets/img/home/instagram.svg" width="19" height="19" alt=""> Instagram
                </a>
                <a class="btn button button-outline social-button" href="<?= $facebookUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="View Dine N’ Brew on Facebook">
                    <span class="social-icon-facebook" aria-hidden="true"></span> Facebook
                </a>
                <a class="btn button button-outline social-button" href="<?= $threadsUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="View Dine N’ Brew on Threads">
                    <span class="social-icon-threads" aria-hidden="true"></span> Threads
                </a>
            </div>
        </div>
        <div class="moments-gallery">
            <figure class="moments-photo moments-photo-lead">
                <img src="assets/img/cafe/friends-by-green-wall.jpg" alt="Friends sharing drinks beneath the Dine N’ Brew sign" width="1800" height="1350" loading="lazy" decoding="async">
            </figure>
            <figure class="moments-photo moments-photo-barista">
                <img src="assets/img/cafe/coffee-maker-gallery.jpg" alt="A barista preparing coffee at the Dine N’ Brew counter" width="1200" height="1600" loading="lazy" decoding="async">
            </figure>
            <figure class="moments-photo moments-photo-storefront">
                <img src="assets/img/cafe/yellow-storefront.jpg" alt="The yellow Dine N’ Brew storefront in Santo Tomas" width="1800" height="1350" loading="lazy" decoding="async">
            </figure>
            <figure class="moments-photo moments-photo-counter">
                <img src="assets/img/cafe/drink-served-at-counter.jpg" alt="A customer receiving drinks at the Dine N’ Brew counter" width="1800" height="1350" loading="lazy" decoding="async">
            </figure>
            <figure class="moments-photo moments-photo-dining">
                <img src="assets/img/cafe/dining-room-window-seating.jpg" alt="Customers gathered at tables inside the Dine N’ Brew café" width="1800" height="1350" loading="lazy" decoding="async">
            </figure>
        </div>
    </section>
    <section class="location-section page-gutter" id="location" aria-labelledby="location-title">
        <div class="section-heading text-center">
            <p class="section-kicker">Visit us</p>
            <h2 id="location-title">Your table in Santo Tomas</h2>
            <p>Find us on Governor Malvar St., Pob. 2, Santo Tomas, Batangas.</p>
        </div>
        <div class="row g-4 g-lg-5 align-items-stretch">
            <div class="col-12 col-lg-6">
                <div class="location-details d-flex flex-column gap-3">
                    <div class="location-card location-card-active">
                        <h3>Dine N’ Brew</h3>
                        <p><?= $cafeAddress ?></p>
                    </div>
                    <a class="location-card" href="<?= $cafePhoneUrl ?>">
                        <h3>Let’s talk, brew!</h3>
                        <p><?= $cafePhone ?></p>
                        <span>Call for package and gathering inquiries <?= homepageIcon('arrow-up-right') ?></span>
                    </a>
                    <a class="location-card" href="<?= $cafePhoneUrl ?>">
                        <h3>Planning a visit?</h3>
                        <p>Call for today’s hours.</p>
                    </a>
                    <a class="btn button button-outline w-100" href="<?= $directionsUrl ?>" target="_blank" rel="noopener noreferrer">Get directions <?= homepageIcon('arrow-up-right') ?></a>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="location-map">
                    <iframe title="Map to Dine N’ Brew in Santo Tomas, Batangas" src="https://maps.google.com/maps?q=<?= $cafeMapQuery ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <a class="map-label" href="<?= $directionsUrl ?>" target="_blank" rel="noopener noreferrer"><strong>Dine N’ Brew</strong><span>Santo Tomas, Batangas <?= homepageIcon('arrow-up-right') ?></span></a>
                </div>
            </div>
        </div>
    </section>
</main>
<div class="modal fade about-modal" id="cafe-about" tabindex="-1" aria-labelledby="cafe-about-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="cafe-about-title">About Us</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close About Us"></button>
            </div>
            <div class="modal-body p-3 p-sm-4">
                <p class="mb-3">Welcome to Dine N’ Brew, a family-owned cafe built on a shared dream, passion, and the joy of bringing together. Our name represents what we offer: Dine for delicious meals and snacks, and Brew for coffee and non-coffee drinks. But there’s a little more to our name!</p>
                <p class="mb-3">Inspired by the familiar Batangueño expression 'Dine na, Brew!'—a playful take on inviting someone to stay, eat, and enjoy—we want to create a welcoming space where everyone feels comfortable, valued, and treated like family.</p>
                <p>We believe great taste and quality should be accessible to everyone. That’s why we serve delicious, satisfying food and great-tasting drinks at affordable prices, especially for students, working professionals, and our local community in the province of Batangas.</p>
            </div>
        </div>
    </div>
</div>
<div class="modal fade menu-modal" id="cafe-menu" tabindex="-1" aria-labelledby="cafe-menu-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="cafe-menu-title">Our Menu</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close menu"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div data-menu-gallery>
                    <div class="row row-cols-1 row-cols-md-3 g-3 g-lg-4">
                        <?php foreach ($menuPages as $menuFile => $menuName): ?>
                            <div class="col">
                                <a class="menu-photo" href="assets/img/menu/<?= $menuFile ?>.jpg" aria-label="Enlarge <?= htmlspecialchars($menuName) ?> menu">
                                    <img class="menu-gallery-image" src="assets/img/menu/<?= $menuFile ?>-preview.webp" alt="<?= htmlspecialchars($menuName) ?> menu" width="900" height="1600" loading="lazy">
                                    <span><?= htmlspecialchars($menuName) ?></span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div data-menu-enlarged hidden>
                    <button class="btn button button-outline mb-3" type="button" data-menu-back>Back to menu</button>
                    <img class="menu-gallery-image menu-image-enlarged" alt="" width="3375" height="6000">
                </div>
            </div>
        </div>
    </div>
</div>
<script src="assets/js/menu-gallery.js" defer></script>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
