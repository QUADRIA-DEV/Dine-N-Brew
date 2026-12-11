<?php
function homepageIcon(string $name, int $size = 16): string
{
    $paths = [
        'arrow-up-right' => '<path d="M4 12 12 4M4 4h8v8"/>',
        'arrow-up' => '<path d="M8 13V3M3 8l5-5 5 5"/>',
        'menu' => '<path d="M2 4h12M2 8h12M2 12h12"/>',
    ];

    return '<svg class="icon" width="' . $size . '" height="' . $size
        . '" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

$bookingUrl = 'booking.php';
$homePrefix = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') === 'index.php' ? '' : 'index.php';
$offersUrl = 'offers.php';
$directionsUrl = 'https://www.google.com/maps/search/?api=1&query=Dine+N+Brew+6+Governor+Malvar+Street+Poblacion+2+Santo+Tomas+Batangas';
$instagramUrl = 'https://www.instagram.com/dine_n_brew.stotomas/';

$menuCategories = ['Coffee', 'Milk tea', 'Rice meals', 'Bites'];

$galleryPhotos = [
    ['drink-served-at-counter.jpg', 'Coffee served at the café counter'],
    ['friends-around-table.jpg', 'Friends gathered around a table'],
    ['friends-collecting-drinks.jpg', 'Drinks shared at the counter'],
    ['friends-in-dining-room.jpg', 'The Dine N’ Brew dining room'],
    ['food-and-drinks-menu.jpg', 'The café’s food and drinks menu'],
    ['cafe-gathering.jpg', 'A room full of familiar faces'],
    ['friends-by-green-wall.jpg', 'A catch-up beside the café’s green wall'],
    ['yellow-storefront.jpg', 'The original yellow Dine N’ Brew storefront'],
];
