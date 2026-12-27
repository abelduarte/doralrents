<?php
declare(strict_types=1);
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/seo.php';
require __DIR__ . '/../includes/view.php';
require __DIR__ . '/../includes/seo/history.php';
require __DIR__ . '/../includes/seo/metadata.php';

function verify_market(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

function market_fixture(string $path, array $queries): array
{
    return array_map(static function ($q) {
        $rows = [];
        foreach ([2100, 2200, 2300, 2400] as $i=>$rent) {
            $rows[] = [
                'id'=>'fixture-' . $q['community'] . $i, 'address'=>"100 Example St #$i",
                'price'=>max((int)$q['min_price'], $rent), 'livingArea'=>1000,
                'bedrooms'=>$q['beds'] ?: $i, 'propertySubType'=>OWNER_TYPES[$q['kind']] ?? 'Apartment',
                'fullBaths'=>2, 'halfBaths'=>0, 'bathrooms'=>2,
                'garageSpaces'=>1, 'amenities'=>['Pool'], 'parkingFeatures'=>['Assigned'],
                'petsAllowed'=>['Yes'], 'furnished'=>'Furnished', 'community'=>$q['community'] ?: 'Downtown Doral',
            ];
        }
        return ['listings'=>$rows];
    }, $queries);
}

$homePage = $allLandingPages[''] ?? reset($allLandingPages);
$rows = search_inventory($homePage, $landingPages, rental_filters($homePage, []), [], false, 'market_fixture')['rows'];
$stats = asking_statistics($rows);
verify_market($stats['median'] === 2250.0 && $stats['per_sqft'] === 2.25 && $stats['bedrooms'][0]['pool'] === 1, 'Median, area, studios');
verify_market($stats['features']['pets'] === 4 && $stats['features']['garage'] === 4, 'Feature counts');
verify_market(count(unique_rentals([...$rows, $rows[1], ['address'=>'100 example st Unit 1'], ['address'=>'100 Example St'], ['address'=>'100 Example St']])) === 6, 'Unit matching');
verify_market(asking_statistics([['price'=>-1], ['price'=>0], ['price'=>null]])['median'] === null, 'Missing price');
foreach ([$stats, asking_statistics([]), asking_statistics([...$rows, []])] as $sample) {
    verify_market(market_metadata($homePage, $sample, $sample !== $stats, $landingPages) === $homePage, 'Unsafe metadata');
}
verify_market(market_metadata($homePage, asking_statistics([$rows[0]]), true, $landingPages)['title'] === $homePage['title'], 'Small sample');
$titles = [];
foreach ($allLandingPages as $page) {
    $key = $page['key'];
    $es = $page['lang'] === 'es';
    $pages = $es ? $spanishPages : $landingPages;
    verify_market(history_series($key, $page, $pages) === history_series($key, $landingPages[$key], $landingPages), 'Translation drift ' . $key);
    $data = market_metadata($page, $stats, true, $pages);
    if (!empty($page['efficiency_url'])) {
        verify_market($data === $page, 'External search');
        continue;
    }
    verify_market(!isset($titles[$data['title']]), 'Duplicate title ' . $data['title']);
    if (isset($page['community'])) {
        verify_market(stripos($data['title'], 'Doral') !== false && stripos($data['description'], 'Doral') !== false, 'Missing city');
    }
    $titles[$data['title']] = true;
    $graph = landing_page_schema($data)['@graph'];
    verify_market($graph[2]['name'] === $data['title'] && $graph[2]['description'] === $data['description'], 'Schema divergence');
    verify_market(str_contains($data['description'], $es ? '4 anuncios' : '4 listings') && str_contains($data['description'], '$2,250'), 'Localized stats');
    verify_market(end($graph)['@type'] === 'FAQPage', 'Missing FAQ');
    foreach ($data['related_links'] ?? [] as $link) {
        verify_market($link['path'] !== $page['path'] && $es === str_starts_with($link['path'], '/es'), 'Invalid related link');
    }
}

$dir = sys_get_temp_dir() . '/doral-market-' . bin2hex(random_bytes(8));
putenv('DORAL_HISTORY_DIR=' . $dir);
$now = market_clock();
$series = history_series('', $homePage, $landingPages);
try {
    verify_market(!rent_history($series, $now) && !file_exists($dir), 'Read created database');
    $db = market_writer($dir);
    $failed = fn($path, $queries) => array_fill_keys(array_keys($queries), ['error'=>'offline', 'listings'=>[]]);
    $outage = capture_daily_rents($db, $landingPages, [], $now, $failed);
    verify_market(!empty($outage['aborted']) && !$outage['saved'], 'Feed outage');
    $run = capture_daily_rents($db, $landingPages, [], $now, 'market_fixture');
    verify_market($run['saved'] === count($landingPages)-1 && !$run['failed'], 'Canonical captures');
    $retry = capture_daily_rents($db, $landingPages, [], $now, $failed);
    verify_market($retry['skipped'] === $run['saved'] && !$retry['failed'], 'Duplicate capture');
    $next = $now->modify('+1 day');
    capture_daily_rents($db, [''=>$homePage], [], $next, $failed);
    verify_market(count(rent_history($series, $next)) === 1, 'Outage overwrote snapshot');
    store_daily_rents($db, $series, $now->modify('-1 day'), asking_statistics([$rows[0]]));
    store_daily_rents($db, $series, $now->modify('-40 days'), $stats);
    verify_market(count(monthly_rents(rent_history($series, $now))) === 2, 'Monthly eligibility');
    verify_market(!str_contains(file_get_contents($dir . '/history.sqlite'), 'Example St'), 'Address persisted');
    capture_daily_rents($db, [], [], $now->modify('+367 days'));
    verify_market(!$db->query('SELECT COUNT(*) FROM daily_rents')->fetchColumn(), 'Retention');
    echo count($allLandingPages) . " page checks and {$run['saved']} daily capture checks passed.\n";
} finally {
    unset($db);
    foreach (glob("$dir/*") as $file) unlink($file);
    if (is_dir($dir)) rmdir($dir);
}
