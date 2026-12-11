<header class="site-header page-gutter">
    <nav class="primary-nav navbar navbar-expand-lg p-0 justify-content-between align-items-center" aria-label="Primary navigation">
        <a class="brand" href="<?= $homePrefix ?>#top" aria-label="Dine N’ Brew home">
            <span class="brand-badge" aria-hidden="true">
                <img src="assets/img/home/steam-ring.svg" alt="" width="36" height="36">
                <img class="badge-center" src="assets/img/home/espresso-badge.svg" alt="" width="34" height="34">
                <span class="brand-emblem">
                    <img src="assets/img/home/dnb-logo.png" alt="" width="34" height="44">
                </span>
            </span>
            <span>DINE N’ BREW</span>
        </a>
        <button class="nav-toggle navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#page-links" aria-expanded="false" aria-controls="page-links" aria-label="Toggle navigation">
            Menu <?= homepageIcon('menu') ?>
        </button>
        <div class="collapse navbar-collapse flex-grow-0 ms-lg-auto order-4 order-lg-0" id="page-links">
            <div class="page-links d-flex flex-column flex-lg-row py-3 py-lg-0">
                <a href="<?= $homePrefix ?>#menu">Menu</a>
                <a href="<?= $homePrefix ?>#location">Visit Us</a>
                <a href="<?= $homePrefix ?>#moments">Our Café</a>
                <a href="<?= $offersUrl ?>">Offers</a>
            </div>
        </div>
        <a class="btn button button-brown nav-booking align-self-center" href="<?= $bookingUrl ?>">Book a Package <?= homepageIcon('arrow-up-right') ?></a>
    </nav>
</header>
