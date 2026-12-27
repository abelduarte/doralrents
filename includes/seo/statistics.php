<?php
declare(strict_types=1);

require_once __DIR__ . '/../bridge.php';
require_once __DIR__ . '/../inventory.php';
require_once __DIR__ . '/../owners.php';

// Use the same sample definition for public cards and the daily capture job.
function search_limit(array $page): int
{
    if (!empty($page['focused']) || !empty($page['owner_guide'])) return 48;
    return !empty($page['report']) ? 24 : 12;
}

function search_inventory(array $page, array $pages, array $filters, array $owners, bool $ownerOnly, ?callable $load = null): array
{
    $limit = search_limit($page);
    $areas = $page['areas'] ?? [];
    $criteria = array_map(fn($key) => rental_filters($pages[$key], []), $areas);
    $fetch = rental_fetcher($criteria, $limit, $load);
    $failed = false;
    $sample = static function ($query) use ($fetch, $limit, $owners, $ownerOnly, &$failed) {
        return unique_rentals(combined_sample($query, $fetch, $limit, $owners, $ownerOnly, $failed));
    };
    $groups = [];
    $rows = [];
    if ($areas) {
        $groups = area_samples($pages, $areas, $fetch, $limit, $sample);
        foreach ($groups as $area => $units) {
            foreach ($units as $unit) $rows[] = ['areaLabel'=>$area] + $unit;
        }
    } elseif (empty($page['efficiency_url'])) {
        $rows = $sample($filters);
    }
    if ($groups) {
        // Attribute a unit appearing in both searches to its first matching area,
        // so the comparison table and the filterable cards always agree.
        $rows = unique_rentals($rows);
        $groups = array_fill_keys(array_keys($groups), []);
        foreach ($rows as $row) $groups[$row['areaLabel']][] = $row;
    }
    return ['rows'=>$rows, 'areas'=>$groups, 'failed'=>$failed];
}

// Deduplicate by source ID or exact normalized unit address. Never merge units
// on street address alone when the unit number is unknown.
function unique_rentals(array $rows): array
{
    $seen = $units = $result = [];
    foreach ($rows as $row) {
        $id = listing_token($row);
        $address = strtoupper(trim((string) ($row['address'] ?? '')));
        $unit = preg_match('/(?:#|\bAPT\.? |\bUNIT )\s*[A-Z0-9-]+\b/', $address)
            ? preg_replace('/\s+/', ' ', preg_replace('/\s*(?:#|\bAPT\.? |\bUNIT )\s*/', '#', $address))
            : '';
        if (($id !== '' && isset($seen[$id])) || ($unit !== '' && isset($units[$unit]))) continue;
        $seen[$id] = $units[$unit] = true;
        $result[] = $row;
    }
    return $result;
}

function asking_statistics(array $rows): array
{
    $garages = $pools = $prices = $sizes = $byBed = $types = [];
    $features = array_fill_keys(['garage','pool','parking','pets','furnished'], 0);
    foreach ($rows as $row) {
        $price = $row['price'] ?? null;
        $priced = is_numeric($price) && is_finite((float)$price) && (float)$price > 0;
        if ($priced) {
            $prices[] = (float)$price;
            $area = $row['livingArea'] ?? null;
            if (is_numeric($area) && $area > 0) $sizes[] = $price / $area;
        }
        $beds = filter_var($row['bedrooms'] ?? null, FILTER_VALIDATE_INT);
        $listed = listing_features($row);
        $pool = in_array('Pool', $row['amenities'] ?? [], true);
        if ($priced && $beds !== false && $beds >= 0) {
            $byBed[$beds] ??= [];
            $byBed[$beds][] = (float)$price;
            $garages[$beds] = ($garages[$beds] ?? 0) + (int)isset($listed['garage']);
            $pools[$beds] = ($pools[$beds] ?? 0) + (int)$pool;
        }
        $kind = match (strtolower(trim($row['propertySubType'] ?? ''))) {
            'apartment'=>'apartment', 'condominium','condo'=>'condo',
            'townhouse','townhome'=>'townhome', 'single family','single family residence'=>'house',
            default=>'other'
        };
        $types[$kind] = ($types[$kind] ?? 0) + 1;
        foreach ($listed as $feature => $_) ++$features[$feature];
        if ($pool) ++$features['pool'];
        if (in_array('Assigned', $row['parkingFeatures'] ?? [], true)) ++$features['parking'];
    }
    ksort($byBed, SORT_NUMERIC);
    $bedrooms = [];
    foreach ($byBed as $beds=>$values) {
        $bedrooms[$beds] = ['count'=>count($values), 'median'=>number_median($values), 'garage'=>$garages[$beds], 'pool'=>$pools[$beds]];
    }
    return [
        'count'=>count($rows), 'priced'=>count($prices),
        'price_min'=>$prices ? min($prices) : null, 'price_max'=>$prices ? max($prices) : null,
        'median'=>number_median($prices), 'per_sqft'=>$sizes ? round(number_median($sizes), 2) : null,
        'sized'=>count($sizes), 'bedrooms'=>$bedrooms, 'types'=>$types, 'features'=>$features,
    ];
}
