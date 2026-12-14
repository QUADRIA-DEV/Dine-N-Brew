<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= adminEscape($pageTitle) ?> · Dine N’ Brew</title>
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/img/home/dnb-navbar-favicon-16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/home/dnb-navbar-favicon-32.png">
    <link rel="stylesheet" href="../assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/calendar.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/calendar.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/admin.css') ?>">
    <script src="../assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/admin.js') ?>" defer></script>
    <script type="module" src="../assets/js/admin-date-picker.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/admin-date-picker.js') ?>"></script>
</head>
<body class="admin-body<?= ($activePage ?? '') === 'dashboard' ? ' admin-dashboard' : '' ?>">
<a class="visually-hidden-focusable admin-skip" href="#main">Skip to content</a>
