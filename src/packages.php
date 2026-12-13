<?php
require_once __DIR__ . '/../config/database.php';

function publishedPackages(PDO $db): array
{
    $rows = $db->query('SELECT id, name, description, is_bookable, details_json FROM packages WHERE is_active = TRUE ORDER BY id')->fetchAll();
    $catalog = ['party' => [], 'cafe' => []];
    foreach ($rows as $row) {
        $details = json_decode($row['details_json'], true);
        if (!is_array($details)) continue;
        $category = $details['category'] ?? '';
        if (!array_key_exists($category, $catalog)) continue;
        if ($category === 'party' && !isset($details['code'], $details['drink_category'], $details['base_price'], $details['servings'], $details['cup_size'], $details['on_site_percent'], $details['pre_made_percent'], $details['flavor_options'], $details['service_hours'], $details['baristas'])) continue;
        $row['details'] = $details;
        $catalog[$category][] = $row;
    }
    usort($catalog['party'], fn (array $a, array $b): int => strcmp($a['details']['code'], $b['details']['code']));
    return $catalog;
}

function packageEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
