<?php
function homepageIcon(string $name, int $size = 16): string
{
    $paths = [
        'arrow-up-right' => '<path d="M4 12 12 4M4 4h8v8"/>',
        'arrow-up' => '<path d="M8 13V3M3 8l5-5 5 5"/>',
        'menu' => '<path d="M2 4h12M2 8h12M2 12h12"/>',
        'close' => '<path d="m3 3 10 10M13 3 3 13"/>',
    ];

    return '<svg class="icon" width="' . $size . '" height="' . $size
        . '" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

$bookingUrl = 'booking.php';
$homePrefix = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') === 'index.php' ? '' : 'index.php';
$offersUrl = 'offers.php';
$cafeAddress = '#6 Governor Malvar St., Pob. 2, Santo Tomas, Batangas';
$cafePhone = '(Globe) 09560187724';
$cafePhoneUrl = 'tel:+639560187724';
$cafeEmail = 'dinenbrewbatangas@gmail.com';
$cafeMapQuery = rawurlencode('Dine N’ Brew ' . $cafeAddress);
$directionsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $cafeMapQuery;
$instagramUrl = 'https://www.instagram.com/dine_n_brew.stotomas/';
$threadsUrl = 'https://www.threads.com/@dine_n_brew.stotomas';
$facebookUrl = 'https://www.facebook.com/search/top?q=' . rawurlencode('Dine N’ Brew Santo Tomas Batangas');

$menuPages = [
    'coffee-menu' => 'Coffee',
    'milktea-menu' => 'Milk Tea',
    'ricemeal-menu' => 'Rice Meals & Snacks',
];
