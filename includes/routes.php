<?php
// Public routes share one listing identifier and one set of handlers in both languages.
function spanish_request(): bool
{
    $path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
    return $path === '/es' || str_starts_with($path, '/es/');
}

function rental_prefix(bool $es): string
{
    return $es ? '/es/alquiler' : '/rentals';
}

function listing_token(array $listing): string
{
    foreach (['id', 'ListingKey', 'ListingId', 'ListingKeyNumeric'] as $key) {
        if (!empty($listing[$key])) {
            return (string) $listing[$key];
        }
    }
    return '';
}

function listing_suffix(array $listing): string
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
    return '/' . $slug . '/' . rawurlencode($token);
}

function listing_url(array $listing, bool $es = false): string
{
    return rental_prefix($es) . listing_suffix($listing);
}

function tour_prefix(bool $es): string
{
    return $es ? '/es/consulta/alquiler' : '/inquire/rentals';
}

function inquiry_url(bool $es, ?array $listing = null): string
{
    if ($listing !== null) return tour_prefix($es) . listing_suffix($listing);
    return $es ? '/es/consulta' : '/inquire';
}

function report_prefix(bool $es): string
{
    return $es ? '/es/reportar' : '/report';
}

function rental_route(string $path, bool $tour = false): ?array
{
    $es = str_starts_with($path, '/es/');
    $prefix = $tour ? tour_prefix($es) : rental_prefix($es);
    if (!preg_match('~^' . $prefix . '/[a-z0-9-]+/(owner|mls|number|id)-([a-zA-Z0-9_.-]{1,128})$~D', $path, $m)) return null;
    $field = ['owner'=>'owner','mls'=>'listingId','number'=>'idnum','id'=>'id'][$m[1]];
    return [$field=>$m[2]];
}

function dispatch_site_route(): ?string
{
    $path = rtrim(explode('?', $_SERVER['REQUEST_URI'], 2)[0], '/');
    if ($path === '/index.php') {
        $query = http_build_query($_GET);
        header('Location: /' . ($query ? '?' . $query : ''), true, 301);
        exit;
    }
    $es = spanish_request();
    $inquiry = inquiry_url($es);
    $routes = [
        '/design-system'=>'design-system', '/admin'=>'admin', '/admin/listings'=>'admin', $inquiry=>'inquire',
        '/list-your-rental'=>'owners', '/contact-event'=>'contact-event',
    ];
    $handler = $routes[$path] ?? null;
    if ($ids = rental_route($path)) {
        $_GET = $ids;
        $handler = 'listing';
    } elseif (($inquiryIds = rental_route($path, true)) && !isset($inquiryIds['owner'])) {
        $_GET = $inquiryIds;
        $handler = 'inquire';
    } elseif (preg_match('~^' . report_prefix($es) . '/([0-9a-f]{32})$~D', $path, $m)) {
        $_GET = ['owner'=>$m[1]];
        $handler = 'inquire';
    } elseif (preg_match('~^/rental-photos/([0-9a-f]{32})(?:/([0-9]{1,2}))?$~D', $path, $m)) {
        $_GET['id'] = $m[1];
        $photoPosition = $m[2] ?? null;
        $_GET['position'] = $photoPosition;
        $handler = 'owner-photo';
    }
    return $handler ? dirname(__DIR__) . '/' . $handler . '.php' : null;
}
