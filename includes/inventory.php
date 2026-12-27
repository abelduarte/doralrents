<?php

function rental_filters(array $page, array $input): array
{
    $settings = $page['query'];
    $filters = $settings + array_fill_keys(['kind', 'beds', 'baths', 'community', 'min_price', 'max_price'], '');
    if (!empty($page['search_form'])) {
        foreach (array_keys($filters) as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $filters[$key] = trim($input[$key]);
            }
        }
    } else {
        $filters['exact_beds'] = !empty($settings['beds']);
        $filters['exact_baths'] = !empty($settings['baths']);
        $filters['exact_kind'] = !empty($settings['kind']);
        // Public "under" pages have an exclusive ceiling. The form uses inclusive maximums.
        if (!empty($settings['max_price'])) {
            --$filters['max_price'];
        }
    }
    foreach (['min_price', 'max_price'] as $field) {
        $amount = str_replace(['$', ',', ' '], '', (string) $filters[$field]);
        $filters[$field] = is_numeric($amount) && (int) $amount > 0 ? (string) (int) $amount : '';
    }
    return $filters;
}

function listing_features(array $row): array
{
    $labels = [];
    $pets = array_map(fn ($v) => strtolower(trim((string) $v)), (array) ($row['petsAllowed'] ?? []));
    if ($pets && !array_diff($pets, ['yes', 'cats ok', 'dogs ok', 'size limit', 'number limit', 'breed restrictions'])
        && array_intersect($pets, ['yes', 'cats ok', 'dogs ok'])) {
        $labels['pets'] = 'Pets allowed · confirm restrictions';
    }
    if (in_array(strtolower(trim((string) ($row['furnished'] ?? ''))), ['furnished', 'fully furnished'], true)) {
        $labels['furnished'] = 'Furnished';
    }
    $spaces = $row['garageSpaces'] ?? null;
    if (!in_array($row['garageYN'] ?? null, [false, 0, '0', 'No'], true)
        && ((is_numeric($spaces) && $spaces > 0) || ($spaces === null && ($row['garageYN'] ?? null) === true))) {
        $labels['garage'] = 'Garage';
    }
    return $labels;
}

function rental_matches(array $row, array $filters): bool
{
    if (!empty($filters['exact_beds']) && (int) ($row['bedrooms'] ?? 0) !== (int) $filters['beds']) {
        return false;
    }
    if (!empty($filters['exact_baths']) && (
        !isset($row['fullBaths'], $row['halfBaths'], $row['bathrooms'])
        || $row['fullBaths'] != $filters['baths'] || $row['halfBaths'] != 0
        || $row['bathrooms'] != $filters['baths']
    )) {
        return false;
    }
    if (!empty($filters['exact_kind'])) {
        $types = [
            'apartment' => ['apartment'],
            'condo' => ['condominium', 'condo'],
            'townhome' => ['townhouse', 'townhome'],
            'home' => ['single family residence', 'single family'],
        ];
        if (!in_array(strtolower(trim($row['propertySubType'] ?? '')), $types[$filters['kind']] ?? [], true)) {
            return false;
        }
    }
    if ((!empty($filters['min_price']) && ($row['price'] ?? 0) < (int) $filters['min_price'])
        || (!empty($filters['max_price']) && ($row['price'] ?? INF) > (int) $filters['max_price'])) {
        return false;
    }
    return empty($filters['feature']) || isset(listing_features($row)[$filters['feature']]);
}

// The API caps responses at 24. Bound the search and deduplicate overlapping photo-filtered batches.
function rental_sample(array $filters, callable $fetch, int $limit = 12): array
{
    $matches = [];
    $fields = ['pets' => 'petsAllowed', 'furnished' => 'furnished', 'garage' => 'garageSpaces'];
    for ($offset = 0; $offset < 72; $offset += 24) {
        $batch = $fetch($filters, 24, $offset);
        foreach ($batch as $row) {
            if (rental_matches($row, $filters)) {
                $matches[listing_token($row) ?: listing_url($row)] = $row;
                if (count($matches) >= $limit) {
                    return array_values($matches);
                }
            }
        }
        if (count($batch) < 24) {
            break;
        }
        if (!empty($filters['feature']) && !array_key_exists($fields[$filters['feature']], $batch[0])) {
            break;
        }
    }
    return array_values($matches);
}

function rent_median(array $rows): ?float
{
    return number_median(array_values(array_filter(array_column($rows, 'price'),
        fn($v) => is_numeric($v) && is_finite((float)$v) && $v > 0)));
}

function number_median(array $values): ?float
{
    if (!$values) return null;
    sort($values, SORT_NUMERIC);
    $n = count($values);
    return ($values[intdiv($n - 1, 2)] + $values[intdiv($n, 2)]) / 2;
}

function area_samples(array $pages, array $keys, callable $fetch, int $limit, ?callable $sample = null): array
{
    $samples = [];
    foreach ($keys as $key) {
        $page = $pages[$key];
        $terms = explode('|', $page['query']['community']);
        $filters = rental_filters($page, []);
        $samples[$page['community']['name']] = array_values(array_filter(
            $sample ? $sample($filters) : rental_sample($filters, $fetch, $limit),
            static function ($row) use ($terms) {
                foreach ($terms as $term) {
                    if (stripos($row['community'] ?? '', $term) !== false) {
                        return true;
                    }
                }
                return false;
            }
        ));
    }
    return $samples;
}
