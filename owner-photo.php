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
$args = [$_GET['id'] ?? '', time()];
$sql = 'SELECT photo FROM rentals WHERE id = ? AND expires > ?';
if (isset($_GET['position'])) {
    $sql = 'SELECT jpeg FROM rental_photos JOIN rentals ON rental = rentals.id WHERE id = ? AND expires > ? AND position = ?';
    $args[] = $_GET['position'];
}
$stmt = owner_db()->prepare($sql . ($review ? '' : ' AND published IS NOT NULL'));
$stmt->execute($args);
$photo = $stmt->fetchColumn();
if (!$photo) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
echo $photo;
