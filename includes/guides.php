<?php

$guides = [
    'luxury-condos-doral' => ['What does $3,500 include?', 'Compare two condos at the same rent by asking for the assigned parking space, storage rights, elevator booking fees and recurring building charges. A $150 monthly parking fee adds $1,800 to a one-year lease.'],
    'luxury-townhomes-doral' => ['Compare the usable floor area', 'Ask for the air-conditioned living area separately from the garage and terrace. Check whether the ground-floor room has a full bath and whether the lease includes patio maintenance.'],
    'pet-friendly-apartments-doral' => ['Before touring with a pet', 'Ask the leasing office and the owner to confirm your pet’s size, breed and the number of animals permitted. Get the monthly pet rent, refundable deposit and one-time fees in writing.'],
    'furnished-apartments-doral' => ['What stays after the showing?', 'Request a room-by-room inventory with photos. Verify mattresses, kitchen equipment, linens and internet service, then ask about the minimum lease length and furniture deposit.'],
    'condos-for-rent/the-greens-at-doral' => ['Parking at The Greens', 'Ask for the assigned space number and walk from that space to your unit. If you need a second space, request the parking policy and price before submitting an application.'],
    'condos-for-rent/the-courts-at-doral-isles' => ['Planning a move to The Courts', 'Ask which association processes the application for your unit. Work backward from your move date to allow for approval, key pickup and vehicle registration. Compare Leeward for another Islands-area option.'],
    'condos-for-rent/adagio-at-central-park' => ['Comparing Adagio and Apex', 'Check the floor level, stair access and distance from assigned parking at each address. Compare the total monthly cost with any extra parking and amenity charges included.'],
    'townhomes-for-rent-in-landmark-doral' => ['Touring Landmark floor plans', 'Ask for a floor plan showing the entry level, stairs and bedrooms. Measure garage clearance and check whether the driveway can accommodate a second car under the community rules.'],
    'condos-for-rent/the-gates-at-doral-isles' => ['Before moving into The Gates', 'Confirm which entrance your movers can use and whether each vehicle needs registration. Ask for the unit’s assigned parking details and a written list of move-in charges.'],
    'condos-for-rent/palm-gardens-at-doral' => ['Choosing a Palm Gardens unit', 'Compare the walk from parking, floor level and laundry setup at each address. Ask whether water and any recurring community charges are included in the listed rent.'],
    'condos-for-rent/st-moritz-at-doral' => ['Comparing St Moritz layouts', 'Request the floor plan for the exact unit. Compare usable bedroom dimensions, stairs and storage with a similarly priced home at St Maarten.'],
    'condos-for-rent/st-maarten-at-grand-bay' => ['Checking Grand Bay access', 'Ask which Grand Bay facilities the St Maarten lease covers, how to register and whether a separate deposit applies. Compare those costs with St Moritz.'],
    'condos-for-rent/costa-del-sol' => ['Comparing Costa del Sol leases', 'Check who maintains any outdoor space and which recreational facilities the lease covers. Compare recurring charges with Costa Linda before choosing by base rent.'],
    'condos-for-rent/doral-court' => ['Confirming the right Doral Court address', 'Check the full street address and association name before requesting an application. Doral Court and The Courts at Doral Isles have separate rental searches.'],
];
foreach ($guides as $key => [$heading, $body]) {
    $landingPages[$key]['content_blocks'][] = compact('heading', 'body');
}

$comparisons = [
    'doral-condos-for-rent' => ['the-greens-at-doral', 'the-courts-at-doral-isles', 'adagio-at-central-park', 'doral-court'],
    'doral-apartments-for-rent' => ['palm-gardens-at-doral', 'st-moritz-at-doral', 'st-maarten-at-grand-bay'],
    'doral-townhomes-for-rent' => ['the-gates-at-doral-isles', 'costa-del-sol', 'landmark-at-doral'],
    'luxury-condos-doral' => ['5252-paseo', '5300-paseo', 'midtown-doral'],
    'luxury-townhomes-doral' => ['landmark-at-doral', 'contempo-townhomes'],
    'doral-rental-communities' => ['beacon-at-doral', 'windsor-at-doral', 'costa-del-sol', 'the-gates-at-doral-isles'],
    'condos-for-rent/the-courts-at-doral-isles' => ['leeward-at-islands-at-doral', 'the-gates-at-doral-isles'],
    'condos-for-rent/adagio-at-central-park' => ['apex-at-park-central'],
    'condos-for-rent/st-moritz-at-doral' => ['st-maarten-at-grand-bay'],
    'condos-for-rent/st-maarten-at-grand-bay' => ['st-moritz-at-doral'],
    'condos-for-rent/costa-del-sol' => ['costa-linda'],
    'condos-for-rent/doral-court' => ['the-courts-at-doral-isles'],
];
foreach ($comparisons as $key => $slugs) {
    foreach ($slugs as $slug) {
        $target = $communityLandingPages['condos-for-rent/' . $slug];
        $landingPages[$key]['related_links'][] = ['path' => $target['path'], 'label' => $target['h1']];
    }
}

// Keep an alternative available even when a community has no active cards.
$tips = [
    'beacon-at-doral' => 'If you commute at peak hours, compare the drive from Beacon, Doral Court and Palm Gardens at your actual departure time.',
    'costa-dorada' => 'Costa Dorada, Costa Linda and Costa del Sol are separate searches. Confirm the street address and which association handles the application.',
    'doral-cove' => 'If you need two parking spaces at Doral Cove, ask whether both vehicles can stay overnight and compare the same requirement at Doral Cay.',
    'doral-sands' => 'For a move to Doral Sands on a fixed date, ask when applications are reviewed and leave time for approval before your current lease ends.',
    'ibis-villas-at-doral' => 'If you need a ground-floor bedroom at Ibis Villas, ask for the floor plan. Compare layouts at Landmark and Contempo before booking tours.',
    'veranda-at-doral' => 'For Veranda, Adagio and Apex, ask which recreation facilities the lease includes and whether access cards cost extra.',
    'valencia-at-doral' => 'Comparing Valencia with other condos? Request an itemized move-in quote that separates owner deposits, association deposits and application charges.',
    'windsor-at-doral' => 'If you are bringing a pet to Windsor, check both the owner’s terms and the association’s size limits before paying an application fee.',
];
foreach ($tips as $slug => $tip) $landingPages['condos-for-rent/' . $slug]['search_tip'] = $tip;
$alternatives = [
    'valencia-at-doral' => ['costa-linda', 'the-greens-at-doral'],
    'beacon-at-doral' => ['doral-court', 'palm-gardens-at-doral'],
    'costa-dorada' => ['costa-linda', 'costa-del-sol'],
    'doral-cove' => ['doral-chase', 'doral-cay'],
    'doral-sands' => ['the-greens-at-doral', 'doral-chase'],
    'ibis-villas-at-doral' => ['landmark-at-doral', 'contempo-townhomes'],
    'veranda-at-doral' => ['adagio-at-central-park', 'apex-at-park-central'],
    'windsor-at-doral' => ['palm-gardens-at-doral', 'st-moritz-at-doral'],
];
foreach ($alternatives as $slug => $options) {
    foreach ($options as $option) {
        $target = $communityLandingPages['condos-for-rent/' . $option];
        $landingPages['condos-for-rent/' . $slug]['alternatives'][] = [
            'path' => $target['path'], 'label' => $target['h1'],
        ];
    }
}
