<header class="site-header page-gutter sticky-top py-2 py-lg-4">
    <nav class="primary-nav navbar navbar-expand-lg flex-nowrap p-0 justify-content-between align-items-center" aria-label="Primary navigation">
        <a class="brand" href="<?= $homePrefix ?>#top" aria-label="Dine N’ Brew home">
            <?php $brandAssetPath = 'assets/img/home'; require __DIR__ . '/brand_badge.php'; ?>
            <span>DINE N’ BREW</span>
        </a>
        <button class="nav-icon-button nav-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#page-links" aria-expanded="false" aria-controls="page-links" aria-label="Open navigation" aria-haspopup="dialog">
            <span class="nav-menu-icon"><?= homepageIcon('menu', 20) ?></span>
            <span class="nav-close-icon"><?= homepageIcon('close', 20) ?></span>
        </button>
        <div class="offcanvas-lg offcanvas-end site-navigation" id="page-links" tabindex="-1" aria-labelledby="site-navigation-title">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title" id="site-navigation-title">Navigation</h2>
                <button class="nav-icon-button" type="button" data-bs-dismiss="offcanvas" data-bs-target="#page-links" aria-label="Close navigation">
                    <?= homepageIcon('close', 20) ?>
                </button>
            </div>
            <div class="offcanvas-body">
                <div class="page-links d-flex flex-column flex-lg-row align-items-lg-center gap-1 gap-lg-4">
                    <a href="<?= $homePrefix ?>#menu">Menu</a>
                    <a href="<?= $homePrefix ?>#location">Visit Us</a>
                    <a href="<?= $homePrefix ?>#moments">Our Café</a>
                    <a href="<?= $offersUrl ?>">Offers</a>
                    <a class="btn button button-brown nav-booking mt-3 mt-lg-0 ms-lg-2" href="<?= $bookingUrl ?>">Book a Package <?= homepageIcon('arrow-up-right') ?></a>
                </div>
            </div>
        </div>
    </nav>
</header>
