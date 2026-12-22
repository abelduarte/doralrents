<?php
function rental_route(string $path): ?array
{
    if (!preg_match('~^/rentals/[a-z0-9-]+/(owner|mls|number|id)-([a-zA-Z0-9_.-]{1,128})$~D', $path, $m)) return null;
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
    $routes = [
        '/admin'=>'admin', '/admin/listings'=>'admin', '/inquire'=>'inquire',
        '/list-your-rental'=>'owners', '/contact-event'=>'contact-event',
    ];
    $handler = $routes[$path] ?? null;
    if ($ids = rental_route($path)) {
        $_GET = $ids;
        $handler = 'listing';
    } elseif (str_starts_with($path, '/inquire/') && ($inquiryIds = rental_route(substr($path, 8))) && !isset($inquiryIds['owner'])) {
        $_GET = $inquiryIds;
        $handler = 'inquire';
    } elseif (preg_match('~^/report/([0-9a-f]{32})$~D', $path, $m)) {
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
