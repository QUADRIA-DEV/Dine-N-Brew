<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Dine N’ Brew is a family-owned café serving meals, snacks, coffee, and non-coffee drinks in Santo Tomas, Batangas.">
    <meta name="theme-color" content="#ffde59">
    <title><?= htmlspecialchars($pageTitle ?? "Dine N’ Brew · Santo Tomas, Batangas", ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" sizes="16x16" href="assets/img/home/dnb-navbar-favicon-16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/home/dnb-navbar-favicon-32.png">
    <link rel="preload" href="assets/fonts/barlow-condensed-800.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="assets/fonts/source-sans-3-400.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <?php if (!empty($bookingPage)): ?>
        <link rel="stylesheet" href="assets/css/calendar.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/calendar.css') ?>">
        <link rel="stylesheet" href="assets/css/booking.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/booking.css') ?>">
        <script type="module" src="assets/js/booking.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/booking.js') ?>"></script>
    <?php endif; ?>
    <?php if (!empty($bookingPage) || !empty($feedbackPage)): ?>
        <link rel="stylesheet" href="assets/css/experience-feedback.css">
        <?php if (!empty($feedbackPage)): ?>
            <script type="module" src="assets/js/experience-feedback.js?v=feedback"></script>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($offersPage)): ?>
        <link rel="stylesheet" href="assets/css/offers.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/offers.css') ?>">
    <?php endif; ?>
    <?php if (!empty($showHomepageSplash)): ?>
        <link rel="stylesheet" href="assets/css/splash.css">
    <?php endif; ?>
    <script src="assets/vendor/bootstrap/bootstrap.min.js" defer></script>
    <script src="assets/js/main.js" defer></script>
</head>
<body id="top" class="<?= (!empty($bookingPage) || !empty($feedbackPage)) ? 'booking-page' : (!empty($offersPage) ? 'offers-page' : 'homepage') ?>">
<a class="skip-link" href="#main">Skip to content</a>
