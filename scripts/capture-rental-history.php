<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/seo.php';
require_once __DIR__ . '/../includes/seo/history.php';

umask(0077);
try {
    $dir = history_directory();
    $db = market_writer($dir);
    $lock = fopen($dir . '/capture.lock', 'c');
    if (!$lock) throw new RuntimeException('Missing lock');
    if (!flock($lock, LOCK_EX | LOCK_NB)) exit(0);
    $result = capture_daily_rents($db, $landingPages, owner_rows(), market_clock());
    echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
    exit($result['failed'] ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Daily rent capture failed (' . get_class($e) . ')' . PHP_EOL);
    exit(1);
}
