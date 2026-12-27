<?php
require __DIR__ . '/../includes/broker-cache.php';
$dir = sys_get_temp_dir() . '/dr-cache-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
putenv("DORAL_CACHE_DIR=$dir");
try {
    $calls = 0;
    $fetch = function () use (&$calls) { return ['listings' => [['id' => ++$calls]]]; };
    $a = broker_cached('beds=2', 120, $fetch);
    if (broker_cached('beds=2', 120, $fetch) !== $a || $calls !== 1) throw new Exception('Missed hit');
    if (broker_cached('beds=3', 120, $fetch) === $a) throw new Exception('Mixed filters');
    $expired = broker_cached('expired', 0, $fetch);
    if (broker_cached('expired', 60, $fetch) === $expired) throw new Exception('Expired hit');
    foreach ([['error'=>'offline'], ['listing'=>null], []] as $bad) {
        $key = json_encode($bad);
        broker_cached($key, 60, fn() => $bad);
        if (broker_cached($key, 60, $fetch) === $bad) throw new Exception('Cached invalid response');
    }
    $detail = ['listing'=>['id'=>42]];
    broker_cached('detail', 60, fn() => $detail);
    if (broker_cached('detail', 60, $fetch) !== $detail) throw new Exception('Missing detail');
    putenv("DORAL_CACHE_DIR=$dir/missing");
    if (broker_cached('detail', 60, $fetch) === $detail) throw new Exception('Unavailable cache');
} finally {
    foreach (glob("$dir/*.cache") as $file) unlink($file);
    rmdir($dir);
}
echo "Broker cache hits, isolation, expiry and fallback passed.\n";
