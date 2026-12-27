<?php

// Fixed slots bound disk usage even for arbitrary search parameters. A collision
// can evict an entry but can never serve another search's results.
function broker_cached(string $key, int $ttl, callable $fetch): array
{
    $dir = getenv('DORAL_CACHE_DIR') ?: '/var/cache/doralrents';
    $hash = hash('sha256', $key);
    $file = @fopen($dir . '/' . substr($hash, 0, 2) . '.cache', 'c+b');
    if (!$file || !flock($file, LOCK_EX)) {
        return $fetch();
    }
    try {
        // Serialize refreshes of this slot, not unrelated network requests.
        $line = fgets($file, 100);
        if ($line !== false && str_starts_with($line, $hash . ' ')) {
            $expires = (int) substr($line, 65);
            if ($expires > time()) {
                $data = json_decode(stream_get_contents($file), true);
                if (is_array($data)) {
                    if (!headers_sent()) header('Server-Timing: broker;desc="hit"', false);
                    return $data;
                }
            }
        }
        $start = hrtime(true);
        $data = $fetch();
        if (!headers_sent()) {
            header(sprintf('Server-Timing: broker;desc="miss";dur=%.1f', (hrtime(true) - $start) / 1e6), false);
        }
        // Never cache upstream errors, missing details or malformed responses.
        if (is_array($data['listings'] ?? $data['listing'] ?? null) && !isset($data['error'])) {
            $json = json_encode($data, JSON_UNESCAPED_SLASHES);
            if ($json !== false && strlen($json) <= 524288 && @ftruncate($file, 0)) {
                rewind($file);
                @fwrite($file, $hash . ' ' . (time() + $ttl) . "\n" . $json);
                @fflush($file);
            }
        }
        return $data;
    } finally {
        fclose($file);
    }
}
