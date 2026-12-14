<footer class="site-footer page-gutter">
    <div class="footer-columns row justify-content-between">
        <div class="footer-brand col-12 col-lg-4">
            <a href="<?= $homePrefix ?>#top">DINE N’ BREW</a>
            <p>Your neighborhood stop for coffee, milk tea, and a meal with friends in Santo Tomas, Batangas.</p>
            <div class="social-links">
                <a href="<?= $facebookUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="Dine N’ Brew on Facebook"><img src="assets/img/home/facebook.svg" width="19" height="19" alt=""></a>
                <a href="<?= $instagramUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="Dine N’ Brew on Instagram"><img src="assets/img/home/instagram.svg" width="19" height="19" alt=""></a>
                <a href="<?= $threadsUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="Dine N’ Brew on Threads"><span class="social-icon-threads" aria-hidden="true"></span></a>
            </div>
        </div>
        <nav class="footer-links col-6 col-lg-2" aria-label="Footer menu navigation">
            <h2>At the Café</h2>
            <a href="<?= $homePrefix ?>#menu">View menu</a>
            <a href="<?= $bookingUrl ?>">Book a package</a>
            <a href="<?= $offersUrl ?>">Party packages</a>
        </nav>
        <nav class="footer-links col-6 col-lg-2" aria-label="Footer café navigation">
            <h2>Our Café</h2>
            <a href="<?= $homePrefix ?>#our-cafe">Explore</a>
            <a href="<?= $homePrefix ?>#moments">Café moments</a>
            <a href="<?= $homePrefix ?>#location">Find us</a>
        </nav>
        <div class="footer-contact col-12 col-lg-3">
            <h2>Come on over</h2>
            <p><?= $cafeAddress ?></p>
            <a href="<?= $cafePhoneUrl ?>"><?= $cafePhone ?></a>
            <a class="text-break" href="mailto:<?= $cafeEmail ?>"><?= $cafeEmail ?></a>
            <a href="<?= $directionsUrl ?>" target="_blank" rel="noopener noreferrer">Get directions <?= homepageIcon('arrow-up-right') ?></a>
            <a href="<?= $cafePhoneUrl ?>">Call for today’s hours</a>
        </div>
    </div>
    <div class="footer-credits">
        <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3">
            <p>&copy; <?= date('Y') ?> Dine N’ Brew. All rights reserved.</p>
            <a class="footer-developer-team" href="mailto:hello.quadria@gmail.com" aria-label="Email Quadria Dev, website developer">
                <span class="footer-developer-logo">
                    <img src="assets/img/home/quadria-full-logo.png" width="6250" height="6250" alt="Quadria Dev" loading="lazy">
                </span>
            </a>
        </div>
        <a href="#top">Back to top <?= homepageIcon('arrow-up') ?></a>
    </div>
</footer>
</body>
</html>
