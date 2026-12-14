<?php

function formatBookingLocation(array $input): array
{
    $parts = [];
    $errors = [];
    foreach (['venue', 'region', 'province', 'city', 'barangay', 'street'] as $part) {
        $value = $input['location_' . $part] ?? '';
        if (!is_scalar($value) || !preg_match('//u', (string) $value)) {
            $errors['location_' . $part] = 'Enter a valid location.';
            $value = '';
        }
        $parts[$part] = trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    $data = json_decode(file_get_contents(__DIR__ . '/../public/assets/data/psgc.json'), true, flags: JSON_THROW_ON_ERROR);
    $regions = array_column($data['regions'], null, 'code');
    $region = $regions[$parts['region']] ?? null;
    $province = null;
    $cities = [];
    if (!$region) {
        $errors['location_region'] = 'Select a region.';
    } elseif ($parts['province'] === 'independent' || !$region['provinces']) {
        $cities = $region['independent'];
        if ($parts['province'] !== 'independent' && $parts['province'] !== '') {
            $errors['location_province'] = 'Select a province that belongs to your region.';
        }
    } else {
        $province = array_column($region['provinces'], null, 'code')[$parts['province']] ?? null;
        if (!$province) $errors['location_province'] = 'Select a province or an independent city area.';
        $cities = $data['areas'][$province['code'] ?? '']['cities'] ?? [];
    }

    $city = array_column($cities, null, 'code')[$parts['city']] ?? null;
    if (!$city) $errors['location_city'] = 'Select a city or municipality for this area.';
    $areaCode = $province['code'] ?? $city['code'] ?? '';
    $cityDetail = array_column($data['areas'][$areaCode]['cities'] ?? [], null, 'code')[$parts['city']] ?? null;
    $barangay = array_column($cityDetail['barangays'] ?? [], null, 0)[$parts['barangay']] ?? null;
    if (!$barangay) $errors['location_barangay'] = 'Select a barangay that belongs to your city or municipality.';
    foreach (['venue' => 120, 'street' => 160] as $part => $limit) {
        if (!preg_match('/^.{0,' . $limit . '}$/us', $parts[$part]) || preg_match('/[\x00-\x1f\x7f]/u', $parts[$part])) {
            $errors['location_' . $part] = 'Use up to ' . $limit . ' characters for this address detail.';
        }
    }
    if ($parts['street'] === '') {
        $errors['location_street'] = 'Enter street, building, or landmark details for your event.';
    }
    $segments = [];
    foreach ([
        $parts['venue'], $parts['street'], $barangay[1] ?? '', $barangay[2] ?? '', $city['name'] ?? '',
        $province['name'] ?? '', $region['name'] ?? '', 'Philippines',
    ] as $segment) {
        if ($segment !== '' && !preg_grep('/\A' . preg_quote($segment, '/') . '\z/iu', $segments)) {
            $segments[] = $segment;
        }
    }
    $formatted = implode(', ', $segments);
    if (!preg_match('/^.{1,255}$/us', $formatted)) {
        $errors['event_location'] = 'Shorten the venue or street details so the complete address is within 255 characters.';
    }
    return [$errors ? '' : $formatted, $errors];
}
