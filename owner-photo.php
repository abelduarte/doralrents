<?php
require_once __DIR__ . '/includes/owners.php';
if (str_starts_with($_SERVER['REQUEST_URI'], '/owner-photo.php') && preg_match('/^[a-f0-9]{32}$/D', $_GET['id'] ?? '')) {
    header('Location: /rental-photos/' . $_GET['id'] . (isset($_GET['review']) ? '?review' : ''), true, 301);
    exit;
}
$review = false;
if (isset($_GET['review'])) {
    owner_session();
    $review = ($_SESSION['review'] ?? 0) > time();
}
header('Cache-Control: private, no-store');
$stmt = owner_db()->prepare('SELECT photo FROM rentals WHERE id = ? AND expires > ?' . ($review ? '' : ' AND published IS NOT NULL'));
$stmt->execute([$_GET['id'] ?? '', time()]);
$photo = $stmt->fetchColumn();
if (!$photo) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
echo $photo;
