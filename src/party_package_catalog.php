<?php
require_once __DIR__ . '/packages.php';

const PACKAGE_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function publicPackageCatalog(PDO $db): array
{
    $catalog = publishedPackages($db);
    $addedPackages = $db->query("SELECT id, name, description, is_bookable, details_json
        FROM packages
        WHERE is_active = TRUE AND details_json->>'category' = 'party'
          AND details_json->>'code' IS NULL AND jsonb_typeof(details_json->'inclusions') = 'array'
        ORDER BY id");
    foreach ($addedPackages as $package) {
        $package['details'] = json_decode($package['details_json'], true);
        $catalog['party'][] = $package;
    }
    return $catalog;
}

function bookingPartyPackageDetails(PDO $db): array
{
    return $db->query("SELECT id, details_json
        FROM packages
        WHERE is_active = TRUE AND is_bookable = TRUE AND details_json->>'category' = 'party'")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
}

function packageInclusions(array $details): array
{
    if (is_array($details['inclusions'] ?? null)) {
        return array_filter($details['inclusions'], 'is_string');
    }
    $items = array_filter((array) ($details['flavor_options'] ?? []), 'is_string');
    if (isset($details['service_hours'])) {
        $items[] = $details['service_hours'] . ' Hours of Service';
    }
    if (isset($details['baristas'])) {
        $items[] = $details['baristas'] . ' Baristas On-site';
    }
    return $items;
}
