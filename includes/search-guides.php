<?php
// Keep broad searches useful for comparison and link to narrower inventory.
$guides = [
    'doral-townhomes-for-rent' => [
        'Doral Townhomes for Rent | Prices by Bedroom & Area',
        'Compare Doral townhouses by monthly rent, bedroom count and garage access. Browse Downtown Doral, Landmark and Islands at Doral or filter by budget.',
        'Start with the monthly rent for your bedroom count. Compare garage space and parking rules before choosing between Downtown Doral, Islands at Doral and Landmark.',
    ],
    'luxury-apartments-doral' => [
        'Luxury Apartments in Doral | Rentals From $3,000',
        'Compare Doral apartments from $3,000 by bedroom count, asking rent, pool access and assigned parking. Estimate what you’ll pay at move-in.',
        'This search starts at $3,000 a month. Ask for the monthly parking and amenity charges, then compare a full year of rent after any introductory credit.',
    ],
    'luxury-condos-doral' => [
        'Luxury Condos for Rent in Doral | From $3,500',
        'Compare Doral condos from $3,500 by size and rent. Check parking, amenities and association costs before scheduling a tour.',
        'Compare condos asking $3,500 or more. Two units in the same building can have different parking assignments and deposits. Ask which spaces transfer with the lease and when the association can approve your move.',
    ],
    'luxury-townhomes-doral' => [
        'Luxury Townhomes for Rent in Doral | From $3,500',
        'Browse Doral townhouses from $3,500. Compare bedroom counts, garage availability and asking rents, then calculate move-in costs.',
        'For townhomes starting at $3,500, check how much space you can use. Ask for garage dimensions, where a second vehicle can park overnight and who maintains the patio.',
    ],
];
foreach ($guides as $slug => [$title, $description, $intro]) {
    $landingPages[$slug]['title'] = $title;
    $landingPages[$slug]['description'] = $description;
    $landingPages[$slug]['intro'] = $intro;
    $landingPages[$slug]['compare_beds'] = true;
}
$hubs = [
    'apartment'=>'doral-apartments-for-rent', 'condo'=>'doral-condos-for-rent',
    'townhome'=>'doral-townhomes-for-rent', 'home'=>'doral-houses-for-rent',
];
$primary = [...array_values($hubs), 'efficiencies-in-doral', 'doral-rental-communities', 'for-rent-by-owner-doral',
    'doral-rent-report', 'doral-rentals-under-2500', 'doral-rentals-under-3000',
    'downtown-doral-vs-midtown-doral-rentals'];
foreach ($landingPages as $slug => $page) {
    $kind = $page['query']['kind'] ?? '';
    $targets = $slug === '' ? $primary : ['doral-rental-communities', 'doral-rent-report'];
    if (isset($hubs[$kind])) {
        $targets[] = $hubs[$kind];
        if ($slug === $hubs[$kind]) {
            foreach ($landingPages as $child => $candidate) {
                if (($candidate['query']['kind'] ?? '') === $kind && empty($candidate['community'])) $targets[] = $child;
            }
        }
    } elseif (!empty($page['community'])) {
        $targets[] = $hubs['condo'];
    } elseif ($slug !== '') {
        $targets = array_merge($targets, array_values($hubs), ['for-rent-by-owner-doral']);
    }
    if ($kind === 'townhome') $landingPages[$slug]['focused'] = true;
    if (isset($guides[$slug])) $landingPages[$slug]['focused'] = true;
    $links = array_column($page['related_links'] ?? [], null, 'path');
    foreach ($targets as $target) {
        $path = '/' . $target;
        $links[$path] ??= ['path'=>$path, 'label'=>$landingPages[$target]['h1']];
    }
    unset($links[$page['path']]);
    $landingPages[$slug]['related_links'] = array_values($links);
}
