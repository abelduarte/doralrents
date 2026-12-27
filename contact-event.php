<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://' . $site_domain) {
    http_response_code(403);
    exit;
}

$paths = array_column($allLandingPages, 'path');
$paths[] = '/listing.php';
require_once __DIR__ . '/includes/routes.php';
foreach ([false, true] as $es) {
    $paths[] = rental_prefix($es);
    $paths[] = inquiry_url($es);
}
$event = ['date' => gmdate('Y-m-d')];
foreach (['method' => ['call', 'text', 'inquiry_open', 'lead'], 'source' => ['google_referral', 'other'], 'landing' => $paths, 'page' => $paths] as $key => $allowed) {
    if (!in_array($_POST[$key] ?? null, $allowed, true)) {
        http_response_code(400);
        exit;
    }
    $event[$key] = $_POST[$key];
}
$event['viewport'] = in_array($_POST['viewport'] ?? '', ['mobile','wide'], true) ? $_POST['viewport'] : 'unknown';
error_log('doral_contact_tap ' . json_encode($event, JSON_UNESCAPED_SLASHES));
http_response_code(204);
