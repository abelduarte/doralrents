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
    $keys = ['first'=>'townhomes-0', 'next'=>'townhomes-24'];
    $error = new RuntimeException('Simulated API failure');
    $partial = broker_cached_batch($keys, 60, fn() => ['first'=>$a, 'next'=>$error]);
    if ($partial['first'] !== $a || $partial['next'] !== $error) throw new Exception('Partial batch failed');
    $retry = broker_cached_batch($keys, 60, function ($ids) use ($detail) {
        if ($ids !== ['next']) throw new Exception('Should retry only failed requests');
        return ['next'=>$detail];
    });
    if ($retry['first'] !== $a || $retry['next'] !== $detail) throw new Exception('Mixed hit and miss');

    // Two different keys that share one physical slot must never lock each other.
    for ($i = 0; $i < 257; ++$i) {
        $slot = substr(hash('sha256', "key-$i"), 0, 2);
        if (isset($seen[$slot])) break;
        $seen[$slot] = "key-$i";
    }
    $overlap = [$seen[$slot], "key-$i"];
    broker_cached_batch($overlap, 60, fn() => [$a, $detail]);
    $second = broker_cached_batch($overlap, 60, fn($ids) => array_intersect_key([$a, $detail], array_flip($ids)));
    if ($second[0] !== $a || $second[1] !== $detail) throw new Exception('Cache slot collision');
    putenv("DORAL_CACHE_DIR=$dir/missing");
    if (broker_cached('detail', 60, $fetch) === $detail) throw new Exception('Unavailable cache');
} finally {
    foreach (glob("$dir/*.cache") as $file) unlink($file);
    rmdir($dir);
}
echo "Broker cache hits, isolation, expiry and fallback passed.\n";
