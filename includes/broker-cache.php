<?php

function broker_cached(string $key, int $ttl, callable $fetch): array
{
    $result = broker_cached_batch([$key], $ttl, fn() => [$fetch()]);
    return $result[0];
}

// The loader receives only the missing IDs. Errors are returned per ID so a
// failed request cannot suppress another area's results or poison its cache.
function broker_cached_batch(array $keys, int $ttl, callable $load): array
{
    $dir = getenv('DORAL_CACHE_DIR') ?: '/var/cache/doralrents';
    $hashes = array_map(fn($key) => hash('sha256', $key), $keys);
    $slots = [];
    foreach ($hashes as $id => $hash) {
        $slots[substr($hash, 0, 2)][] = $id;
    }
    // Lock each file once, always in the same order across overlapping searches.
    ksort($slots, SORT_STRING);
    $files = $results = [];
    try {
        foreach ($slots as $slot => $ids) {
            $file = @fopen("$dir/$slot.cache", 'c+b');
            if (!$file || !flock($file, LOCK_EX)) continue;
            $line = fgets($file, 100);
            if ($line !== false && (int) substr($line, 65) > time()) {
                foreach ($ids as $id) {
                    if (!str_starts_with($line, $hashes[$id] . ' ')) continue;
                    $data = json_decode(stream_get_contents($file), true);
                    if (is_array($data)) {
                        $results[$id] = $data;
                        if (!headers_sent()) header('Server-Timing: broker;desc="hit"', false);
                    }
                    break;
                }
            }
            if (!array_diff($ids, array_keys($results))) fclose($file);
            else $files[$slot] = $file;
        }
        $missing = array_keys(array_diff_key($keys, $results));
        if (!$missing) return $results;
        $fresh = $load($missing);
        foreach ($missing as $id) {
            $data = $fresh[$id];
            $results[$id] = $data;
            $file = $files[substr($hashes[$id], 0, 2)] ?? null;
            if (!$file || !is_array($data) || isset($data['error'])
                || !is_array($data['listings'] ?? $data['listing'] ?? null)) continue;
            $json = json_encode($data, JSON_UNESCAPED_SLASHES);
            if ($json !== false && strlen($json) <= 524288 && @ftruncate($file, 0)) {
                rewind($file);
                @fwrite($file, $hashes[$id] . ' ' . (time() + $ttl) . "\n" . $json);
                @fflush($file);
            }
        }
        return $results;
    } finally {
        foreach ($files as $file) fclose($file);
    }
}
