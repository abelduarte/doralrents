<?php
require_once __DIR__ . '/broker-cache.php';

function listing_token(array $listing): string
{
    foreach (['id', 'ListingKey', 'ListingId', 'ListingKeyNumeric'] as $key) {
        if (!empty($listing[$key])) {
            return (string) $listing[$key];
        }
    }
    return '';
}

function listing_url(array $listing): string
{
    $params = $listing['query'] ?? [];
    $address = strtolower($listing['address'] ?? '');
    $slug = trim(substr(preg_replace('/[^a-z0-9]+/', '-', $address), 0, 110), '-') ?: 'doral';
    if (isset($params['owner'])) {
        $token = 'owner-' . $params['owner'];
    } elseif (!empty($params['listingId'])) {
        $token = 'mls-' . $params['listingId'];
    } elseif (!empty($params['idnum'])) {
        $token = 'number-' . $params['idnum'];
    } else {
        $token = 'id-' . ($params['key'] ?? $params['id'] ?? listing_token($listing));
    }
    return '/rentals/' . $slug . '/' . rawurlencode($token);
}

function listing_photo(array $listing, string $browserToken): ?string
{
    if (!empty($listing['photo'])) {
        return $listing['photo'];
    }
    if (!empty($listing['photos'][0])) {
        return $listing['photos'][0];
    }
    return null;
}

// One connection pool per batch. Retain request IDs regardless of completion order.
function drg_requests(array $urls, string $token): array
{
    $multi = curl_multi_init();
    curl_multi_setopt($multi, CURLMOPT_MAX_TOTAL_CONNECTIONS, 2);
    $handles = $responses = [];
    $headers = ['Accept: application/json'];
    if ($token !== '') $headers[] = 'X-DRG-API-Key: ' . $token;
    $start = hrtime(true);
    try {
        foreach ($urls as $id => $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_ENCODING => '',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => $headers,
            ]);
            $handles[$id] = $ch;
            if (curl_multi_add_handle($multi, $ch) !== CURLM_OK) {
                throw new RuntimeException('Could not queue broker request.');
            }
        }
        do {
            $status = curl_multi_exec($multi, $running);
            if ($status !== CURLM_OK) throw new RuntimeException(curl_multi_strerror($status));
            if ($running && curl_multi_select($multi, 0.5) === -1) usleep(1000);
        } while ($running);

        foreach ($handles as $id => $ch) {
            $ms = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
            if (!headers_sent()) header(sprintf('Server-Timing: broker;desc="miss";dur=%.1f', $ms), false);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $decoded = json_decode(curl_multi_getcontent($ch) ?? '', true);
            if (curl_errno($ch) || $code < 200 || $code >= 300 || !is_array($decoded) || isset($decoded['error'])) {
                $responses[$id] = new RuntimeException("Broker request failed (HTTP $code).");
            } else {
                $responses[$id] = $decoded;
            }
        }
        if (count($urls) > 1 && !headers_sent()) {
            header(sprintf('Server-Timing: broker_batch;dur=%.1f', (hrtime(true) - $start) / 1e6), false);
        }
        return $responses;
    } finally {
        foreach ($handles as $handle) curl_multi_remove_handle($multi, $handle);
    }
}

function drg_batch(string $path, array $queries): array
{
    global $drg_api_base, $drg_api_access_token;
    $endpoint = rtrim($drg_api_base, '/') . $path;
    $urls = array_map(fn($params) => $endpoint . ($params ? '?' . http_build_query($params) : ''), $queries);
    $keys = array_map(fn($url) => $drg_api_access_token . "\0" . $url, $urls);
    return broker_cached_batch($keys, $path === '/rentals.php' ? 120 : 60,
        fn($ids) => drg_requests(array_intersect_key($urls, array_flip($ids)), $drg_api_access_token));
}

function drg_api_get(string $path, array $params = []): array
{
    $response = drg_batch($path, [$params])[0];
    if ($response instanceof Throwable) throw $response;
    return $response;
}

function rental_params(array $filters, int $limit, int $offset): array
{
    return [
        'q' => $filters['q'] ?? 'doral',
        'kind' => $filters['kind'] ?? '',
        'min_price' => $filters['min_price'] ?? '',
        'max_price' => $filters['max_price'] ?? '',
        'beds' => $filters['beds'] ?? '',
        'baths' => $filters['baths'] ?? '',
        'community' => $filters['community'] ?? '',
        'exact_beds' => (int) !empty($filters['exact_beds']),
        'exact_kind' => (int) !empty($filters['exact_kind']),
        'rental_features' => 1,
        'limit' => $limit,
        'offset' => $offset,
    ];
}

function rental_rows(array|Throwable $response): array
{
    if ($response instanceof Throwable) throw $response;
    if (!is_array($response['listings'] ?? null)) {
        throw new RuntimeException('Missing rental results.');
    }
    return $response['listings'];
}

function fetch_listing_detail(string $dataset, string $serverToken, array $ids): ?array
{
    $response = drg_api_get('/listing.php', array_intersect_key($ids, array_flip(['id', 'key', 'listingId', 'idnum'])));
    return $response['listing'] ?? null;
}

// Let rental_sample consume pages in its original order. Only searches targeting
// 48 results look ahead one page. Comparisons start one page per area instead.
function rental_fetcher(array $areas, int $limit, ?callable $load = null): Closure
{
    $load ??= "drg_batch";
    $pending = [];
    return function (array $criteria, int $size, int $offset) use (&$pending, $areas, $limit, $load): array {
        $params = rental_params($criteria, $size, $offset);
        $id = http_build_query($params);
        if (!isset($pending[$id])) {
            $queries = [$id => $params];
            if ($offset === 0 && $areas) {
                foreach ($areas as $area) {
                    $first = rental_params($area, $size, 0);
                    $queries[http_build_query($first)] = $first;
                }
            } elseif ($offset === 0 && $limit > $size) {
                $next = rental_params($criteria, $size, $size);
                $queries[http_build_query($next)] = $next;
            }
            $pending += $load('/rentals.php', $queries);
        }
        return rental_rows($pending[$id]);
    };
}
