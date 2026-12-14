<?php
require_once __DIR__ . '/../src/party_package_catalog.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$preview = ($_GET['preview'] ?? null) === '1';
header('Cache-Control: no-store');

if ($preview) {
    require_once __DIR__ . '/../src/auth.php';
    startAdminSession();
    if (!isset($_SESSION['administrator'])) {
        http_response_code(404);
        exit;
    }
}
if ($id === false) {
    http_response_code(404);
    exit;
}

try {
    $db = $preview ? adminDatabase() : database();
    $availability = $preview ? '' : ' AND is_active = TRUE';
    $statement = $db->prepare("SELECT encode(image_data, 'base64') AS image, details_json->>'image_type' AS mime
        FROM packages WHERE id = ? AND details_json->>'category' = 'party'" . $availability);
    $statement->execute([$id]);
    $package = $statement->fetch();
} catch (Throwable $exception) {
    http_response_code(503);
    exit;
}
if (!$package || !in_array($package['mime'], PACKAGE_IMAGE_TYPES, true) || $package['image'] === null) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $package['mime']);
header('X-Content-Type-Options: nosniff');
echo base64_decode($package['image']);
