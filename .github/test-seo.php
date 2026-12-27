<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/seo.php';
require __DIR__ . '/../includes/bridge.php';
require __DIR__ . '/../includes/inventory.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$xml = simplexml_load_file(__DIR__ . '/../sitemap.xml');
$urls = [];
foreach ($xml->url as $url) {
    $urls[] = (string) $url->loc;
    check(!isset($url->lastmod), 'Unverified modification date');
}
check(count($urls) === count($allLandingPages), 'Sitemap size');
check(count($urls) === 2 * count($landingPages), 'Every English page needs a Spanish counterpart');
$translations = require __DIR__ . '/../includes/es.php';
foreach (array_merge([__DIR__.'/../index.php', __DIR__.'/../listing.php', __DIR__.'/../inquire.php'], glob(__DIR__.'/../includes/*.php')) as $template) {
    preg_match_all("~\\btr\\('([^']+)'\\)~", file_get_contents($template), $matches);
    foreach ($matches[1] as $message) {
        check(!empty($translations[$message]), "Missing Spanish translation: $message");
    }
}
foreach (require __DIR__.'/../includes/spanish-guides.php' as $key => $guide) {
    check(isset($spanishPages[$key]['content_blocks']), "Orphan Spanish guide: $key");
}
check(isset($spanishPages['doral-apartments-for-rent']['faqs'][1]), 'Spanish application guidance');
check(!empty($spanishPages['for-rent-by-owner-doral']['owner_guide']), 'Spanish owner-only results');
check(!empty($spanishPages['efficiencies-in-doral']['efficiency_url']), 'Spanish efficiency destination');
foreach (['title', 'description', 'path'] as $field) {
    check(count(array_unique(array_column($allLandingPages, $field))) === count($urls), "Duplicate $field");
}
foreach ($allLandingPages as $page) {
    $schema = landing_page_schema($page)['@graph'][2];
    check($schema['inLanguage'] === $page['lang'] && $schema['url'] === canonical_url($page['path']), 'Schema mismatch');
    foreach (['en', 'es'] as $lang) {
        $other = $allLandingPages[ltrim($page['alternates'][$lang], '/')];
        check($other['lang'] === $lang && $other['alternates'] === $page['alternates'], 'Nonreciprocal alternates');
        check(rental_filters($other, ['beds'=>'2', 'max_price'=>'2500']) === rental_filters($page, ['beds'=>'2', 'max_price'=>'2500']), 'Filter mismatch');
    }
    check(in_array(canonical_url($page['path']), $urls, true), $page['path']);
    foreach (array_merge($page['related_links'] ?? [], $page['alternatives'] ?? []) as $link) {
        check(in_array(canonical_url($link['path']), $urls, true), $link['path']);
        check($allLandingPages[ltrim($link['path'], '/')]['lang'] === $page['lang'], 'Cross-language navigation');
    }
    $filters = rental_filters($page, ['beds' => '9', 'kind' => 'home']);
    if (isset($page['query']['beds'])) {
        check($filters['exact_beds'] && $filters['beds'] === $page['query']['beds'], 'Page bedroom override');
    }
}
$form = rental_filters($landingPages[''], ['beds' => '2', 'max_price' => '$3,500']);
check(empty($form['exact_beds']) && $form['max_price'] === '3500', 'Form minimums');
$one = rental_filters($landingPages['1-bedroom-apartments-doral'], []);
$unit = ['propertySubType' => 'Apartment', 'bedrooms' => 1, 'price' => 2499];
check(rental_matches($unit, $one), 'One bed apartment');
check(!rental_matches(['bedrooms' => 2] + $unit, $one), 'Too many beds');
check(!rental_matches(['propertySubType' => 'Condominium'] + $unit, $one), 'Wrong type');
check(!rental_matches(['price' => 2500] + $unit, rental_filters($landingPages['apartments-under-2500-doral'], [])), 'Exclusive ceiling');
check(!rental_matches(['price' => 4000] + $unit, rental_filters($landingPages['luxury-condos-doral'], [])), 'Luxury condo');
foreach ([
    ['pet-friendly-apartments-doral', 'petsAllowed', ['Yes','Size Limit'], ['No','Yes']],
    ['furnished-apartments-doral', 'furnished', 'Furnished', 'Unfurnished'],
    ['doral-townhomes-with-garage', 'garageSpaces', 1, 0],
] as [$slug, $field, $yes, $no]) {
    $criteria = rental_filters($landingPages[$slug], []);
    $row = ['propertySubType' => $field === 'garageSpaces' ? 'Townhouse' : 'Apartment'];
    check(rental_matches([$field => $yes] + $row, $criteria), $slug);
    check(!rental_matches([$field => $no] + $row, $criteria), "Negative $slug");
    check(!rental_matches($row, $criteria), "Unknown $slug");
}
$results = rental_sample($one, function ($filters, $size, $offset) use ($unit) {
    $batch = [];
    for ($i = 0; $i < $size; $i++) {
        $id = $offset + $i - ($offset ? 1 : 0);
        $batch[] = ['id' => "unit-$id", 'bedrooms' => $id < 22 ? 2 : 1] + $unit;
    }
    return $batch;
});
check(count($results) === 12 && $results[11]['id'] === 'unit-33', 'Deduplication and post-filter limit');
echo count($urls) . " canonical pages, related links and inventory checks passed.\n";

$house = ['bedrooms' => 3, 'propertySubType' => 'Single Family Residence', 'bathrooms' => 2, 'fullBaths' => 2, 'halfBaths' => 0];
$layout = rental_filters($landingPages['3-bedroom-2-bath-houses-doral'], ['baths' => 1]);
check(rental_matches($house, $layout), '3/2 home');
foreach ([['halfBaths' => 1], ['fullBaths' => 1], ['halfBaths' => null], ['bathrooms' => 3], ['bedrooms' => 4], ['propertySubType' => 'Townhouse']] as $change) {
    check(!rental_matches($change + $house, $layout), 'Reject incomplete or mismatched 3/2 layout');
}
$condo = ['bedrooms' => 2, 'propertySubType' => 'Condominium', 'price' => 2499];
$budget = rental_filters($landingPages['2-bedroom-condos-under-2500-doral'], ['max_price' => 3000]);
check(rental_matches($condo, $budget) && !rental_matches(['price' => 2500] + $condo, $budget), 'Two-bedroom budget');
$furnished = rental_filters($landingPages['furnished-condos-doral'], []);
check(rental_matches(['furnished' => 'Furnished'] + $condo, $furnished), 'Furnished condo');
check(!rental_matches(['furnished' => 'Partially Furnished'] + $condo, $furnished), 'Partial furnishing');
check(rent_median([]) === null && rent_median([['price' => 3], ['price' => 1]]) === 2.0, 'Median');
$areas = area_samples($landingPages, $landingPages[$comparisonSlug]['areas'], fn () => [
    ['id' => 'a', 'community' => 'Urbana'], ['id' => 'b', 'community' => 'Midtown at Doral'],
    ['id' => 'c', 'community' => 'Another area'],
], 48);
check(array_column($areas['Downtown Doral'], 'id') === ['a'] && array_column($areas['Midtown Doral'], 'id') === ['b'], 'Neighborhood separation');
echo "Rental guide and comparison checks passed.\n";

$reached = [''=>true, 'es'=>true];
for ($depth=0; $depth<2; $depth++) {
    foreach (array_keys($reached) as $key) {
        foreach ($allLandingPages[$key]['related_links'] ?? [] as $link) {
            $reached[ltrim($link['path'], '/')] = true;
        }
        if ($allLandingPages[$key]['key'] === 'doral-rental-communities') {
            $catalog = $allLandingPages[$key]['lang'] === 'es' ? $spanishPages : $landingPages;
            foreach (array_intersect_key($catalog, $communityLandingPages) as $community) {
                $reached[ltrim($community['path'], '/')] = true;
            }
        }
    }
}
check(!array_diff_key($allLandingPages, $reached), 'Every landing page must be within two clicks of home');

$batches = [];
$loader = function ($path, $requests) use (&$batches) {
    $batches[] = array_column($requests, 'offset');
    return array_reverse(array_map(function ($request) {
        $start = $request['offset'];
        return ['listings'=>array_map(fn($n)=>['id'=>$n, 'community'=>$request['community']], range($start+1, $start+24))];
    }, $requests), true);
};
$rows = rental_sample([], rental_fetcher([], 48, $loader), 48);
check($batches === [[0,24]] && array_column($rows,'id') === range(1,48), 'Reordered parallel results');
$batches = [];
rental_sample([], rental_fetcher([], 12, $loader), 12);
check($batches === [[0]], 'Small search overfetch');
$batches = [];
$areas = [['community'=>'Downtown'], ['community'=>'Midtown']];
$read = rental_fetcher($areas, 48, $loader);
foreach ($areas as $area) {
    check($read($area,24,0)[0]['community'] === $area['community'], 'Area mismatch');
}
check($batches === [[0,0]], 'Independent areas must share one batch');
echo "Parallel pagination, areas and single-page searches passed.\n";
