<header class="site-header page-gutter">
    <nav class="primary-nav navbar navbar-expand-lg p-0 justify-content-between align-items-center" aria-label="Primary navigation">
        <a class="brand" href="<?= $homePrefix ?>#top" aria-label="Dine N’ Brew home">
            <?php $brandAssetPath = 'assets/img/home'; require __DIR__ . '/brand_badge.php'; ?>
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
