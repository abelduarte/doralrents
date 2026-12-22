<?php

// Each entry defines a distinct renter need and the existing pages that should link to it.
$searches = [
    '2-bedroom-condos-under-2500-doral' => [
        '2 Bedroom Condos for Rent in Doral Under $2,500',
        'Compare two-bedroom condos with asking rents below $2,500. Check the two-bath options and see which listings report assigned parking.',
        ['kind' => 'condo', 'beds' => 2, 'max_price' => 2500],
        ['2-bedroom-condos-doral', 'doral-rentals-under-2500', 'apartments-under-2500-doral'],
        'Will the monthly total stay under $2,500?',
        'A $2,425 condo leaves $75 for recurring extras. A $90 parking charge would bring it to $2,515. Ask for the monthly parking, water and building charges separately from one-time application costs.',
        'Sharing a two-bedroom condo',
        'Check whether the second bathroom opens into a hallway or a bedroom. Ask for the assigned space numbers and the cost of registering a second car before you split the rent.',
    ],
    'doral-townhomes-under-4000' => [
        'Doral Townhomes for Rent Under $4,000',
        'See townhouses asking less than $4,000 per month. Compare bedroom counts, garage access and what the extra $500 above a $3,500 budget buys.',
        ['kind' => 'townhome', 'max_price' => 4000],
        ['doral-townhomes-for-rent', 'doral-townhomes-under-3500', 'doral-townhomes-with-garage'],
        'When is a higher rent worthwhile?',
        'A $3,850 townhome costs $4,800 more over a year than one at $3,450. Check whether that difference buys a usable extra room, a garage you can park in or a shorter trip to work.',
        'Tour the garage with your car',
        'Ask whether storage or equipment reduces the usable depth. Check guest registration and driveway access separately. A garage in the listing does not guarantee two usable spaces.',
    ],
    '2-bedroom-townhomes-doral' => [
        '2 Bedroom Townhomes for Rent in Doral',
        'Find townhomes with exactly two bedrooms. Compare asking rents, bathrooms and garage details, then see how prices compare with two-bedroom condos.',
        ['kind' => 'townhome', 'beds' => 2],
        ['doral-townhomes-for-rent', '2-bedroom-condos-doral', '3-bedroom-townhomes-doral'],
        'Two bedrooms, two different layouts',
        'Ask whether both bedrooms are upstairs and whether each has access to a full bathroom. A powder room by the entrance can be convenient for guests but cannot replace a second shower.',
        'Townhome or condo?',
        'Compare the interior living area after allowing for the staircase. If parking is your main reason for choosing a townhome, compare the garage with the assigned spaces included in a similarly priced condo.',
    ],
    '3-bedroom-houses-for-rent-doral' => [
        '3 Bedroom Houses for Rent in Doral',
        'Browse single-family houses with three bedrooms. Compare monthly rents, living area and parking, or narrow the list to homes with two full bathrooms.',
        ['kind' => 'home', 'beds' => 3],
        ['doral-houses-for-rent', '3-bedroom-townhomes-doral', '4-bedroom-homes-doral'],
        'Price the upkeep before you compare',
        'Ask who pays for lawn care, irrigation and pool service. A $3,900 house with $200 of monthly upkeep costs more each month than a $4,000 lease that includes those services.',
        'Check the third bedroom on the tour',
        'Bring the dimensions of your bed or desk. Check closet depth, door clearance and the location of the nearest bath. Square footage alone rarely answers those questions.',
    ],
    '3-bedroom-2-bath-houses-doral' => [
        '3 Bedroom 2 Bath Houses for Rent in Doral',
        'See single-family homes with three bedrooms, two full bathrooms and no additional half bath. Compare asking rent and interior space side by side.',
        ['kind' => 'home', 'beds' => 3, 'baths' => 2],
        ['3-bedroom-houses-for-rent-doral', 'doral-houses-for-rent'],
        'How we check a 3/2 layout',
        'Each listing must report three bedrooms and two full baths. We exclude extra half baths and homes missing the bathroom breakdown. The broader three-bedroom search includes other layouts.',
        'Where is the second bath?',
        'Ask for the floor plan and trace the route from each bedroom to a bathroom. Confirm whether guests can use a hallway bath without passing through a bedroom and whether either bath is on the entry level.',
    ],
    'furnished-condos-doral' => [
        'Furnished Condos for Rent in Doral',
        'Compare Doral condos listed as furnished or fully furnished. Check the inventory, lease length and move-in charges for each unit.',
        ['kind' => 'condo', 'feature' => 'furnished'],
        ['doral-condos-for-rent', 'furnished-apartments-doral', 'luxury-condos-doral'],
        'What will be in the unit on move-in day?',
        'Ask for a dated inventory covering beds, desks, cookware, linens and electronics. Confirm which items in the photos belong to the current tenant and which will stay.',
        'Furnishing and lease length are separate',
        'A furnished condo may require an annual lease. Ask the owner and the association about your exact dates, approval time and elevator reservations before arranging travel.',
    ],
    '5-bedroom-houses-for-rent-doral' => [
        '5 Bedroom Houses for Rent in Doral',
        'Compare five-bedroom single-family houses in Doral by rent, interior size and parking. Check how the fifth room fits your plans before you tour.',
        ['kind' => 'home', 'beds' => 5],
        ['doral-houses-for-rent', '4-bedroom-homes-doral'],
        'What does the fifth bedroom add?',
        'Ask which bedrooms share a wall, whether a full bathroom is on the main floor and how far the fifth bedroom is from the living room. Compare the layout with a four-bedroom house that has a separate den.',
        'Compare costs beyond the asking rent',
        'Request recent utility averages and a written breakdown of pool, landscaping and pest service. A $300 monthly difference in operating costs adds $3,600 over a year.',
    ],
];

foreach ($searches as $slug => [$heading, $intro, $query, $parents, $first, $body, $second, $more]) {
    $landingPages[$slug] = [
        'path' => '/' . $slug, 'title' => $heading . ' | Doral Rents', 'h1' => $heading,
        'intro' => $intro, 'description' => $intro, 'query' => ['q' => 'doral'] + $query,
        'focused' => true,
        'content_blocks' => [['heading' => $first, 'body' => $body], ['heading' => $second, 'body' => $more]],
    ];
}

$comparisonSlug = 'downtown-doral-vs-midtown-doral-rentals';
$landingPages[$comparisonSlug] = [
    'path' => '/' . $comparisonSlug,
    'title' => 'Downtown Doral vs. Midtown Doral Rentals | Rent & Parking',
    'h1' => 'Downtown Doral vs. Midtown Doral rentals',
    'description' => 'Compare Downtown Doral and Midtown Doral asking rents by bedroom, parking, amenities and walking routes with listings from both neighborhoods.',
    'intro' => 'Compare similar homes in both neighborhoods. Start with rent by bedroom, then check the walk to shops, your commute and the parking included with each unit.',
    'query' => ['q' => 'doral'], 'focused' => true,
    'areas' => ['condos-for-rent/downtown-doral', 'condos-for-rent/midtown-doral'],
    'content_blocks' => [
        ['heading' => 'Downtown Doral on foot', 'body' => 'Use Downtown Doral Park and the shops on Main Street as two stops on your tour. Walk from the actual front door, including the elevator ride or the walk through Urbana or Canarias. Check the crossings, shade and lighting on the route you would take home.'],
        ['heading' => 'Midtown along NW 107th Avenue', 'body' => 'Start at the lobby of the building you would live in. Walk to the shops you expect to use, then try the drive out of the garage onto NW 107th Avenue. Check whether a visitor can park near your entrance and whether a second vehicle costs extra.'],
        ['heading' => 'Compare the same commute', 'body' => 'Choose one destination and test both trips at your usual departure time. Include the walk to your car or trolley stop, the wait and the last block at the other end. Check the return trip separately.'],
        ['heading' => 'Look past the overall median', 'body' => 'A neighborhood with more large houses can look expensive even when its two-bedroom condos cost less. Select the same property type and bedroom count on both sides, then compare the sample sizes before drawing a conclusion.'],
    ],
];

$ownerSlug = 'for-rent-by-owner-doral';
$landingPages[$ownerSlug] = [
    'path' => '/' . $ownerSlug, 'query' => ['q' => 'doral'], 'owner_guide' => true,
    'title' => 'For Rent by Owner in Doral | How to Verify a Private Rental',
    'h1' => 'Renting directly from an owner in Doral',
    'description' => 'Looking for Doral homes for rent by owner? Check the address, verify who handles the lease and compare the asking rent before you pay.',
    'intro' => 'Doral Rents is a broker-operated service. We have no verified owner-direct listings to display here. Use this checklist to evaluate a private rental you found elsewhere.',
];
$parentsByPage = array_map(fn ($entry) => $entry[3], $searches);
$parentsByPage[$comparisonSlug] = array_merge($landingPages[$comparisonSlug]['areas'], ['doral-rental-communities', 'doral-rent-report']);
$parentsByPage[$ownerSlug] = ['doral-rent-report', 'doral-houses-for-rent', 'doral-condos-for-rent'];
foreach ($parentsByPage as $slug => $parents) {
    foreach ($parents as $parent) {
        foreach ([[$slug, $parent], [$parent, $slug]] as [$from, $to]) {
            $landingPages[$from]['related_links'][] = ['path' => '/' . $to, 'label' => $landingPages[$to]['h1']];
        }
    }
}
