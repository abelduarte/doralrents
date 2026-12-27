<?php

require_once __DIR__ . '/communities.php';

$landingRedirects = [
    'townhomes-for-rent-in-doral' => '/doral-townhomes-for-rent',
    'townhouse-for-rent-in-doral' => '/doral-townhomes-for-rent',
    '3-bedroom-townhomes-for-rent-in-doral' => '/3-bedroom-townhomes-doral',
    '4-bedroom-townhomes-for-rent-in-doral' => '/4-bedroom-townhomes-doral',
];

$landingPages = [
    '' => [
        'path' => '/',
        'search_form' => true,
        'title' => 'Doral Rentals | Apartments, Condos & Townhomes for Rent',
        'h1' => 'Find your next home in Doral.',
        'description' => 'See Doral apartments, condos, townhomes, and luxury rentals with local guidance before you tour.',
        'query' => ['q' => 'doral'],
        'intro' => 'See strong Doral rental options and get local guidance before you schedule a tour.',
    ],
    'doral-apartments-for-rent' => [
        'path' => '/doral-apartments-for-rent',
        'title' => 'Doral Apartments for Rent | Find Your Next Place',
        'h1' => 'Doral apartments for rent',
        'description' => 'Compare Doral apartments for rent and get help choosing which ones are worth seeing first.',
        'query' => ['q' => 'doral', 'kind' => 'apartment'],
        'intro' => 'Compare apartment-style rentals in Doral with help narrowing the best options for your move.',
    ],
    'efficiencies-in-doral' => [
        'path' => '/efficiencies-in-doral',
        'title' => 'Efficiencies for Rent in Doral, FL | Doral Rents',
        'h1' => 'Efficiencies for rent in Doral',
        'description' => 'Browse Doral efficiencies on Efficiency Miami and compare private entrances, kitchen access, parking and utilities before you tour.',
        'intro' => 'See photos and monthly rents on Efficiency Miami with Doral already selected.',
        'query' => [],
        'efficiency_url' => 'https://efficiency-miami.com/efficiency-for-rent-doral',
    ],
    'doral-condos-for-rent' => [
        'path' => '/doral-condos-for-rent',
        'title' => 'Doral Condos for Rent | Condo Rentals in Doral',
        'h1' => 'Doral condos for rent',
        'description' => 'Find Doral condo rentals with pricing, photos, and local help before you schedule a tour.',
        'query' => ['q' => 'doral', 'kind' => 'condo'],
        'intro' => 'Explore condo rentals in Doral and get help choosing the buildings that fit your lifestyle.',
    ],
    'doral-townhomes-for-rent' => [
        'path' => '/doral-townhomes-for-rent',
        'title' => 'Doral Townhomes for Rent | Updated Listings & Local Help',
        'h1' => 'Doral townhomes for rent',
        'description' => 'Browse Doral townhomes for rent with updated listings, rent ranges, community guidance, and local help before you apply.',
        'query' => ['q' => 'doral', 'kind' => 'townhome'],
        'intro' => 'Find townhome rentals in Doral when you want more space, privacy, parking, and a neighborhood feel without wasting time on weak-fit listings.',
        'content_blocks' => [
            [
                'heading' => 'How to compare Doral townhome rentals',
                'body' => 'Townhomes in Doral can vary a lot by community rules, parking, bedroom layout, association approval time, and outdoor space. Start by comparing total monthly cost, move-in timing, garage or driveway access, and whether the floor plan works for guests, remote work, or family routines.',
            ],
            [
                'heading' => 'Where renters often focus',
                'body' => 'Many renters start near Islands at Doral, Landmark, Downtown Doral, Doral Isles, and Park Central because those areas can offer a mix of townhomes, newer construction, and practical access to schools, parks, shopping, and major roads.',
            ],
            [
                'heading' => 'What makes one listing stronger than another',
                'body' => 'A lower rent is not always the better value. Confirm parking, association timeline, included appliances, outdoor space, application fees, deposits, and whether the landlord can meet your move date before you spend time touring.',
            ],
        ],
        'related_links' => [
            ['path' => '/3-bedroom-townhomes-doral', 'label' => '3 bedroom townhomes'],
            ['path' => '/4-bedroom-townhomes-doral', 'label' => '4 bedroom townhomes'],
            ['path' => '/townhomes-for-rent-in-downtown-doral', 'label' => 'Downtown Doral townhomes'],
            ['path' => '/townhomes-for-rent-in-islands-at-doral', 'label' => 'Islands at Doral townhomes'],
            ['path' => '/townhomes-for-rent-in-landmark-doral', 'label' => 'Landmark at Doral townhomes'],
            ['path' => '/doral-townhomes-with-garage', 'label' => 'Townhomes with garage'],
        ],
        'faqs' => [
            [
                'question' => 'Are Doral townhomes usually harder to rent than apartments?',
                'answer' => 'They can move quickly because there are fewer townhome rentals than apartment-style options. Association approval, pet rules, and move-in deposits should be checked before you apply.',
            ],
            [
                'question' => 'What should I confirm before touring a Doral townhouse?',
                'answer' => 'Confirm parking, association approval timing, pet restrictions, included utilities, yard or patio responsibility, and whether the advertised rent matches the required move-in costs.',
            ],
            [
                'question' => 'How much do townhomes for rent in Doral cost?',
                'answer' => 'Use the displayed rent range above as a starting point for the listings on this page. Compare homes with similar bedroom counts, then ask what is due at signing and whether parking, utilities, or pet fees are extra.',
            ],
            [
                'question' => 'How soon can I move into a Doral townhome?',
                'answer' => 'Ask for the earliest available move-in date and the association review timeline before paying an application fee. Keep a backup listing with a workable move date in case your first choice is taken.',
            ],
        ],
    ],
    'doral-houses-for-rent' => [
        'path' => '/doral-houses-for-rent',
        'title' => 'Houses for Rent in Doral | Single Family Rentals',
        'h1' => 'Houses for rent in Doral',
        'description' => 'Browse Doral houses for rent and get help comparing single family rental options.',
        'query' => ['q' => 'doral', 'kind' => 'home'],
        'intro' => 'Find single family rentals in Doral with more privacy, yard space, and room to settle in.',
    ],
    'luxury-apartments-doral' => [
        'path' => '/luxury-apartments-doral',
        'title' => 'Luxury Apartments for Rent in Doral, FL | Doral Rents',
        'h1' => 'Luxury apartments for rent in Doral',
        'description' => 'Compare current Doral apartment listings from $3,000 per month, with tips on parking, amenities, lease costs, and choosing a community.',
        'query' => ['q' => 'doral', 'kind' => 'apartment', 'min_price' => 3000],
        'intro' => 'Browse Doral apartments asking $3,000 per month and up. Compare the rent and bedroom mix in the current listings, then verify which amenities and parking spaces come with the specific unit.',
        'content_blocks' => [
            [
                'heading' => 'Where to focus your apartment search',
                'body' => 'Start with Downtown Doral if walking to restaurants and shops matters. Compare Midtown Doral if you prefer to check how your daily drive works from NW 107th Avenue. Tour at the time you normally commute, and ask where guest and second-car parking are available.',
            ],
            [
                'heading' => 'Compare the monthly cost and the amount due upfront',
                'body' => 'Ask for an itemized quote that separates base rent, recurring parking and amenity charges, and one-time application or move-in fees. If a listing advertises a concession, compare the total cost over the lease and ask what base rent the renewal would be calculated from.',
            ],
            [
                'heading' => 'Confirm what comes with the exact unit',
                'body' => 'Check the floor plan, view, in-unit laundry, parking assignment, and amenity access for the actual unit rather than the model. Verify the move-in date and ask whether building approval or an elevator reservation is required.',
            ],
        ],
        'related_links' => [
            ['path' => '/condos-for-rent/downtown-doral', 'label' => 'Downtown Doral rentals'],
            ['path' => '/condos-for-rent/midtown-doral', 'label' => 'Midtown Doral rentals'],
            ['path' => '/luxury-condos-doral', 'label' => 'Luxury Doral condos'],
            ['path' => '/doral-apartments-for-rent', 'label' => 'All Doral apartments'],
        ],
    ],
    'luxury-condos-doral' => [
        'path' => '/luxury-condos-doral',
        'title' => 'Luxury Condos in Doral | Upscale Condo Rentals',
        'h1' => 'Luxury condos in Doral',
        'description' => 'Compare upscale Doral condo rentals with strong amenities, locations, and finishes.',
        'query' => ['q' => 'doral', 'kind' => 'condo', 'min_price' => 3500],
        'intro' => 'This search includes condominiums asking $3,500 a month or more. Compare parking assignments, building services and move-in costs before touring.',
    ],
    'luxury-townhomes-doral' => [
        'path' => '/luxury-townhomes-doral',
        'title' => 'Luxury Townhomes in Doral | Premium Townhouse Rentals',
        'h1' => 'Luxury townhomes in Doral',
        'description' => 'Find premium Doral townhomes for rent with more space, privacy, and upgraded finishes.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'min_price' => 3500],
        'intro' => 'Compare townhomes asking $3,500 a month or more. Check the living area, garage access and outdoor space included with each lease.',
        'content_blocks' => [
            [
                'heading' => 'What makes a Doral townhome feel luxury',
                'body' => 'Higher-end townhomes often compete on newer construction, garage parking, larger bedroom suites, outdoor areas, gated access, and proximity to Downtown Doral, parks, and commuter routes. The best fit depends on whether you value finishes, privacy, school access, or shorter drive times most.',
            ],
        ],
    ],
    'pet-friendly-apartments-doral' => [
        'path' => '/pet-friendly-apartments-doral',
        'title' => 'Pet-Friendly Apartments in Doral | Rentals That Fit Your Pet',
        'h1' => 'Pet-friendly apartments in Doral',
        'description' => 'Find Doral rentals that may work for you and your pet, then confirm the rules before you apply.',
        'query' => ['feature' => 'pets', 'q' => 'doral', 'kind' => 'apartment'],
        'intro' => 'Start with Doral apartment options and get help confirming pet rules before you apply.',
    ],
    'furnished-apartments-doral' => [
        'path' => '/furnished-apartments-doral',
        'title' => 'Furnished Apartments in Doral | Move-In Ready Rentals',
        'h1' => 'Furnished apartments in Doral',
        'description' => 'Find Doral rentals and ask about furnished or move-in ready options.',
        'query' => ['feature' => 'furnished', 'q' => 'doral', 'kind' => 'apartment'],
        'intro' => 'Shortlist Doral rentals that may fit a faster, easier move.',
    ],
    '1-bedroom-apartments-doral' => [
        'path' => '/1-bedroom-apartments-doral',
        'title' => '1 Bedroom Apartments in Doral | One Bedroom Rentals',
        'h1' => '1 bedroom apartments in Doral',
        'description' => 'Browse one bedroom Doral rentals and find options that match your move date.',
        'query' => ['q' => 'doral', 'kind' => 'apartment', 'beds' => 1],
        'intro' => 'Find one bedroom Doral rentals that make daily life easier.',
    ],
    '2-bedroom-apartments-doral' => [
        'path' => '/2-bedroom-apartments-doral',
        'title' => '2 Bedroom Apartments in Doral | Two Bedroom Rentals',
        'h1' => '2 bedroom apartments in Doral',
        'description' => 'Search two bedroom apartments and condos for rent in Doral.',
        'query' => ['q' => 'doral', 'kind' => 'apartment', 'beds' => 2],
        'intro' => 'Compare two bedroom Doral rentals for more space, guests, or a home office.',
    ],
    '3-bedroom-apartments-doral' => [
        'path' => '/3-bedroom-apartments-doral',
        'title' => '3 Bedroom Apartments in Doral | Larger Apartment Rentals',
        'h1' => '3 bedroom apartments in Doral',
        'description' => 'Browse three bedroom apartments and condo-style rentals in Doral.',
        'query' => ['q' => 'doral', 'kind' => 'apartment', 'beds' => 3],
        'intro' => 'Find larger Doral apartment rentals with room for family, guests, or a dedicated office.',
    ],
    '2-bedroom-condos-doral' => [
        'path' => '/2-bedroom-condos-doral',
        'title' => '2 Bedroom Condos in Doral | Condo Rentals',
        'h1' => '2 bedroom condos in Doral',
        'description' => 'Search two bedroom condo rentals in Doral with photos, pricing, and local guidance.',
        'query' => ['q' => 'doral', 'kind' => 'condo', 'beds' => 2],
        'intro' => 'Compare two bedroom condo rentals in Doral buildings and communities worth touring first.',
    ],
    '3-bedroom-townhomes-doral' => [
        'path' => '/3-bedroom-townhomes-doral',
        'title' => '3 Bedroom Townhomes for Rent in Doral, FL | Doral Rents',
        'h1' => '3 bedroom townhomes for rent in Doral',
        'description' => 'Compare three-bedroom Doral townhouses by rent and full bathrooms. Check parking for a second car and estimate your first month’s costs.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'beds' => 3],
        'intro' => 'Focus on Doral townhomes with three or more bedrooms when you need room for family, guests, storage, or a dedicated office.',
        'content_blocks' => [
            [
                'heading' => 'What to check in a 3 bedroom layout',
                'body' => 'Look at whether all bedrooms are upstairs, whether one room works as an office, how much closet space is available, and whether the parking setup fits multiple drivers. These details matter more than the bedroom count alone.',
            ],
            [
                'heading' => 'Good-fit Doral areas to compare',
                'body' => 'Compare Islands at Doral and Landmark for layouts and parking, and check Downtown Doral if walking to shops and restaurants is a priority. Verify whether the third bedroom is on a separate floor and whether the garage can fit a vehicle as well as storage.',
            ],
        ],
        'related_links' => [
            ['path' => '/doral-townhomes-for-rent', 'label' => 'All Doral townhomes'],
            ['path' => '/4-bedroom-townhomes-doral', 'label' => '4 bedroom townhomes'],
            ['path' => '/doral-townhomes-under-3500', 'label' => 'Townhomes under $3,500'],
            ['path' => '/townhomes-for-rent-in-islands-at-doral', 'label' => 'Islands at Doral townhomes'],
            ['path' => '/townhomes-for-rent-in-landmark-doral', 'label' => 'Landmark at Doral townhomes'],
        ],
        'faqs' => [
            [
                'question' => 'Are 3 bedroom townhomes common in Doral?',
                'answer' => 'They are one of the more common townhome searches, but strong listings can still move quickly when pricing, parking, and association timing line up.',
            ],
            [
                'question' => 'What costs should I compare besides rent?',
                'answer' => 'Compare deposits, association application fees, pet fees, parking costs, move-in fees, and any required renter insurance before choosing a listing.',
            ],
        ],
    ],
    '4-bedroom-townhomes-doral' => [
        'path' => '/4-bedroom-townhomes-doral',
        'title' => '4 Bedroom Townhomes for Rent in Doral | Prices & Layouts',
        'h1' => '4 bedroom townhomes for rent in Doral',
        'description' => 'Compare four-bedroom Doral townhouses by rent, full bathrooms and garage space. Check which floor the fourth bedroom is on before touring.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'beds' => 4],
        'intro' => 'Compare larger Doral townhomes when you need extra bedrooms, better storage, guest space, or a more flexible family layout.',
        'content_blocks' => [
            [
                'heading' => 'Large townhomes need a closer review',
                'body' => 'Four bedroom townhomes can vary widely in usable space. Compare the bedroom sizes, parking, stairs, outdoor area, storage, and whether the community rules work for your household before you commit.',
            ],
            [
                'heading' => 'Move quickly on the right fit',
                'body' => 'Inventory for larger Doral rentals is usually narrower than apartment inventory. Have documents ready, confirm association timing early, and keep similar nearby options ready in case the first choice is taken.',
            ],
        ],
        'related_links' => [
            ['path' => '/doral-townhomes-for-rent', 'label' => 'All Doral townhomes'],
            ['path' => '/3-bedroom-townhomes-doral', 'label' => '3 bedroom townhomes'],
            ['path' => '/townhomes-for-rent-in-landmark-doral', 'label' => 'Landmark townhomes'],
        ],
    ],
    '4-bedroom-homes-doral' => [
        'path' => '/4-bedroom-homes-doral',
        'title' => '4 Bedroom Homes for Rent in Doral | Family Rentals',
        'h1' => '4 bedroom homes for rent in Doral',
        'description' => 'Browse four bedroom houses for rent in Doral and get help moving quickly on the right fit.',
        'query' => ['q' => 'doral', 'kind' => 'home', 'beds' => 4],
        'intro' => 'Find larger Doral homes for rent with more room for family, work, and everyday life.',
    ],
    'doral-rentals-under-2500' => [
        'path' => '/doral-rentals-under-2500',
        'title' => 'Doral Rentals Under $2,500 | Apartments & Condos',
        'h1' => 'Doral rentals under $2,500',
        'description' => 'Find Doral rentals under $2,500 and get help checking availability before they move.',
        'query' => ['q' => 'doral', 'max_price' => 2500],
        'intro' => 'Start with lower-priced Doral rentals and move quickly when a strong option appears.',
    ],
    'doral-rentals-under-3000' => [
        'path' => '/doral-rentals-under-3000',
        'title' => 'Doral Rentals Under $3,000 | Apartments, Condos & Townhomes',
        'h1' => 'Doral rentals under $3,000',
        'description' => 'Search Doral rentals under $3,000 with current listings and local showing guidance.',
        'query' => ['q' => 'doral', 'max_price' => 3000],
        'intro' => 'Compare Doral rentals under $3,000 and get help separating good values from weak fits.',
    ],
    'apartments-under-2500-doral' => [
        'path' => '/apartments-under-2500-doral',
        'title' => 'Apartments Under $2,500 in Doral | Budget-Friendly Rentals',
        'h1' => 'Apartments under $2,500 in Doral',
        'description' => 'Browse apartment-style rentals under $2,500 in Doral and ask which ones are worth touring.',
        'query' => ['q' => 'doral', 'kind' => 'apartment', 'max_price' => 2500],
        'intro' => 'Compare apartments priced below $2,500 a month and check which fees are included.',
    ],
    'doral-townhomes-under-3500' => [
        'path' => '/doral-townhomes-under-3500',
        'title' => 'Doral Townhomes Under $3,500 | Townhouse Rentals',
        'h1' => 'Doral townhomes under $3,500',
        'description' => 'Browse Doral townhomes asking less than $3,500 a month. Filter by bedrooms and compare move-in costs with rentals under $4,000.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'max_price' => 3500],
        'intro' => 'Look for Doral townhomes under $3,500 when you want more space without overspending.',
        'content_blocks' => [
            [
                'heading' => 'How to shop under $3,500',
                'body' => 'Townhomes under $3,500 can be competitive when inventory is tight. Compare total move-in cost, association fees, pet deposits, and commute tradeoffs instead of judging by rent alone.',
            ],
        ],
    ],
    'doral-rental-communities' => [
        'path' => '/doral-rental-communities',
        'title' => 'Doral Rental Communities | Apartments, Condos & Townhomes',
        'h1' => 'Doral rental communities',
        'description' => 'Compare Doral rental communities and get help choosing where to focus your apartment, condo, or townhome search.',
        'query' => ['q' => 'doral'],
        'intro' => 'Use Doral rental communities to narrow your search by lifestyle, commute, building style, and move-in timing.',
        'related_links' => [
            ['path' => '/luxury-apartments-doral', 'label' => 'Luxury apartments in Doral'],
            ['path' => '/3-bedroom-townhomes-doral', 'label' => '3 bedroom townhomes'],
            ['path' => '/4-bedroom-townhomes-doral', 'label' => '4 bedroom townhomes'],
        ],
        'content_blocks' => [
            [
                'heading' => 'Choosing the right Doral rental community',
                'body' => 'Doral communities differ by building age, amenities, association rules, parking, access to parks, and proximity to Downtown Doral, schools, shopping, and major roads. A community-first search helps you avoid touring homes that are technically available but not practical for your routine.',
            ],
            [
                'heading' => 'Community rules matter before you apply',
                'body' => 'Many condo and townhome communities have association applications, pet limits, move-in rules, deposits, and approval timelines. Confirm those details early so a good listing does not turn into a delayed or expensive move.',
            ],
        ],
        'faqs' => [
            [
                'question' => 'Which Doral rental community is best?',
                'answer' => 'The best community depends on your budget, commute, preferred property type, parking needs, pet rules, and move-in date. Shortlisting by those details is usually faster than starting with every available rental.',
            ],
            [
                'question' => 'Do Doral rental communities require association approval?',
                'answer' => 'Many condo and townhome communities do require approval. Before applying, confirm the documents, fees, deposits, and expected approval timeline.',
            ],
        ],
    ],
    'doral-townhomes-with-garage' => [
        'path' => '/doral-townhomes-with-garage',
        'title' => 'Doral Townhomes for Rent With a Garage',
        'h1' => 'Doral townhomes with garage',
        'description' => 'Search Doral townhomes with garage parking and get help confirming parking, HOA rules, and availability.',
        'query' => ['feature' => 'garage', 'q' => 'doral', 'kind' => 'townhome'],
        'intro' => 'Find Doral townhomes where parking, garage access, and storage matter as much as bedroom count.',
        'content_blocks' => [
            [
                'heading' => 'Garage details are worth verifying',
                'body' => 'Listing photos do not always make parking rules clear. Confirm whether a garage is private, attached, shared, assigned, or only shown as driveway parking before you schedule a tour.',
            ],
            [
                'heading' => 'Parking affects daily life',
                'body' => 'For many Doral renters, garage or driveway access matters for commuting, guests, storage, school routines, and storm season. Compare parking rules before choosing between similar townhomes.',
            ],
        ],
        'related_links' => [
            ['path' => '/doral-townhomes-for-rent', 'label' => 'All Doral townhomes'],
            ['path' => '/3-bedroom-townhomes-doral', 'label' => '3 bedroom townhomes'],
            ['path' => '/4-bedroom-townhomes-doral', 'label' => '4 bedroom townhomes'],
        ],
    ],
    'townhomes-for-rent-in-downtown-doral' => [
        'path' => '/townhomes-for-rent-in-downtown-doral',
        'title' => 'Downtown Doral Townhomes for Rent | Parking & Walkability',
        'h1' => 'Townhomes for rent in Downtown Doral',
        'description' => 'Search townhomes for rent in Downtown Doral and compare walkability, parking, newer construction, and approval timelines.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'community' => 'DOWNTOWN DORAL|URBANA|CANARIAS'],
        'intro' => 'Focus on Downtown Doral townhomes when you want newer surroundings, convenient restaurants, shopping, parks, and shorter everyday drives.',
        'content_blocks' => [
            [
                'heading' => 'Why renters look at Downtown Doral',
                'body' => 'Downtown Doral can work well for renters who want a more connected daily routine near restaurants, shopping, schools, and main roads. Compare parking and association rules carefully because convenience can come with tighter community requirements.',
            ],
            [
                'heading' => 'Compare nearby backups',
                'body' => 'If Downtown Doral inventory is thin, compare Midtown Doral, Landmark, and Park Central options. Nearby communities may offer a better layout or move-in timeline at a similar budget.',
            ],
        ],
        'related_links' => [
            ['path' => '/doral-townhomes-for-rent', 'label' => 'All Doral townhomes'],
            ['path' => '/condos-for-rent/downtown-doral', 'label' => 'Downtown Doral rentals'],
            ['path' => '/townhomes-for-rent-in-landmark-doral', 'label' => 'Landmark townhomes'],
        ],
    ],
    'townhomes-for-rent-in-islands-at-doral' => [
        'path' => '/townhomes-for-rent-in-islands-at-doral',
        'title' => 'Islands at Doral Townhomes for Rent | Layouts & Prices',
        'h1' => 'Townhomes for rent in Islands at Doral',
        'description' => 'Find townhomes for rent in Islands at Doral and compare layouts, parking, community rules, and nearby alternatives.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'community' => 'ISLANDS AT DORAL|ISLAND AT DORAL'],
        'intro' => 'Compare Islands at Doral townhomes when community feel, bedroom count, parking, and practical daily access matter most.',
        'content_blocks' => [
            [
                'heading' => 'What to compare in Islands at Doral',
                'body' => 'Look at bedroom placement, garage or driveway setup, patio space, association timing, pet rules, and how the location fits school, work, and airport-area commutes.',
            ],
            [
                'heading' => 'Keep similar communities ready',
                'body' => 'If the right Islands at Doral rental is not available, nearby Doral communities may offer similar townhome layouts with different pricing, approval rules, or move-in dates.',
            ],
        ],
        'related_links' => [
            ['path' => '/doral-townhomes-for-rent', 'label' => 'All Doral townhomes'],
            ['path' => '/condos-for-rent/islands-at-doral', 'label' => 'Islands at Doral rentals'],
            ['path' => '/townhomes-for-rent-in-downtown-doral', 'label' => 'Downtown Doral townhomes'],
        ],
    ],
    'townhomes-for-rent-in-landmark-doral' => [
        'path' => '/townhomes-for-rent-in-landmark-doral',
        'title' => 'Landmark at Doral Townhomes for Rent | Garages & Layouts',
        'h1' => 'Townhomes for rent in Landmark at Doral',
        'description' => 'Search Landmark at Doral townhomes for rent and compare pricing, layout, garage parking, and move-in timing.',
        'query' => ['q' => 'doral', 'kind' => 'townhome', 'community' => 'LANDMARK AT DORAL'],
        'intro' => 'Focus on Landmark at Doral townhomes when you want a newer community feel, practical layouts, and strong access to everyday Doral routes.',
        'content_blocks' => [
            [
                'heading' => 'Why Landmark gets attention',
                'body' => 'Landmark at Doral is a frequent townhome search because renters often want newer construction, attached parking, flexible bedroom layouts, and easier access to shopping, parks, and major roads.',
            ],
            [
                'heading' => 'Check total cost before applying',
                'body' => 'Compare rent, deposits, association fees, pet rules, parking details, and approval timelines. A strong-looking Landmark listing still needs to fit your full move-in budget and date.',
            ],
        ],
        'related_links' => [
            ['path' => '/doral-townhomes-for-rent', 'label' => 'All Doral townhomes'],
            ['path' => '/condos-for-rent/landmark-at-doral', 'label' => 'Landmark rentals'],
            ['path' => '/townhomes-for-rent-in-downtown-doral', 'label' => 'Downtown Doral townhomes'],
        ],
    ],
];

$communityLandingPages = doral_community_pages($doralCommunities);
$communitySearchLinks = [
    'downtown-doral' => ['luxury-apartments-doral' => 'Luxury apartments in Doral', 'townhomes-for-rent-in-downtown-doral' => 'Downtown Doral townhomes'],
    'midtown-doral' => ['luxury-apartments-doral' => 'Luxury apartments in Doral'],
    'islands-at-doral' => ['3-bedroom-townhomes-doral' => '3 bedroom townhomes', 'townhomes-for-rent-in-islands-at-doral' => 'Islands at Doral townhomes'],
    'landmark-at-doral' => ['3-bedroom-townhomes-doral' => '3 bedroom townhomes', '4-bedroom-townhomes-doral' => '4 bedroom townhomes'],
];
foreach ($communitySearchLinks as $slug => $links) {
    $key = 'condos-for-rent/' . $slug;
    foreach ($links as $target => $label) {
        $communityLandingPages[$key]['related_links'][] = ['path' => $landingPages[$target]['path'], 'label' => $label];
    }
}

$landingPages['doral-rent-report'] = [
    'path' => '/doral-rent-report',
    'title' => 'Doral Rent Report | Asking Rents by Property Type and Bedroom',
    'h1' => 'Doral rent report',
    'description' => 'Compare asking rents in a sample of recent Doral listings by bedroom count and property type. See sample sizes and methodology.',
    'query' => ['q' => 'doral'],
    'intro' => 'See how asking rents vary across recent Doral listings. Each comparison includes the number of homes behind it.',
    'report' => true,
    'content_blocks' => [
        [
            'heading' => 'Is the asking rent competitive?',
            'body' => 'Start with the same property type and bedroom count in the table. If a row has only one home, treat it as a single example. Compare floor area, parking and furnishings on the individual listings before using that price to negotiate.',
        ],
        [
            'heading' => 'Compare the cost over a full lease',
            'body' => 'A $2,500 monthly rent with one free month over a 12-month lease averages about $2,292 per month before fees. Ask which month receives the credit. Your first payment could still be the full $2,500.',
        ],
    ],
];

$landingPages = array_merge($landingPages, $communityLandingPages);
require __DIR__ . '/guides.php';
require __DIR__ . '/rental-searches.php';
require __DIR__ . '/search-guides.php';
require_once __DIR__ . '/spanish.php';

// Use stable logical keys for navigation and area comparisons in either language.
$spanishPages = spanish_landing_pages($landingPages);
$allLandingPages = [];
foreach ($landingPages as $key => $english) {
    $paths = ['en'=>$english['path'], 'es'=>$spanishPages[$key]['path']];
    foreach ($paths as $language=>$path) {
        $route = ltrim($path, '/');
        if (isset($allLandingPages[$route])) throw new LogicException("Duplicate route: $path");
        $allLandingPages[$route] = ['key'=>$key, 'alternates'=>$paths, 'lang'=>$language]
            + ($language === 'es' ? $spanishPages[$key] : $english);
    }
}

function landing_request_path(): string
{
    return trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
}

function current_landing_page(array $landingPages): array
{
    $path = landing_request_path();
    if (!isset($landingPages[$path])) {
        http_response_code(404);
        if (str_starts_with($path, 'es/') && isset($landingPages['es'])) {
            return array_merge($landingPages['es'], [
                'title'=>'Página no encontrada | Doral Rents',
                'h1'=>'No encontramos esta página',
                'description'=>'Busca alquileres disponibles en Doral por precio, comunidad y habitaciones.',
                'not_found'=>true,
            ]);
        }
        return array_merge($landingPages[''], [
            'title' => 'Doral Rental Page Not Found | Doral Rents',
            'h1' => 'Doral rental page not found',
            'description' => 'This Doral rental page could not be found. Search current Doral rentals and get local help.',
            'intro' => 'The page you requested could not be found, but you can still search current Doral rental options here.',
            'not_found' => true,
        ]);
    }
    return $landingPages[$path];
}

function landing_page_links(array $landingPages): array
{
    return array_values(array_filter($landingPages, fn ($page) => $page['path'] !== '/' && empty($page['community'])));
}

function community_page_links(array $communityLandingPages): array
{
    return array_values($communityLandingPages);
}

function canonical_url(string $path): string
{
    global $site_domain;
    return 'https://' . $site_domain . $path;
}

function json_ld(array $data): string
{
    return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function landing_page_schema(array $pageData): array
{
    global $site_name, $site_domain, $phone_number, $contact_email;

    $url = canonical_url($pageData['path']);
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'RealEstateAgent',
                '@id' => 'https://' . $site_domain . '/#agent',
                'name' => $site_name,
                'url' => 'https://' . $site_domain . '/',
                'telephone' => $phone_number,
                'email' => $contact_email,
                'areaServed' => [
                    '@type' => 'City',
                    'name' => 'Doral',
                    'addressRegion' => 'FL',
                    'addressCountry' => 'US',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => 'https://' . $site_domain . '/#website',
                'name' => $site_name,
                'url' => 'https://' . $site_domain . '/',
            ],
            [
                '@type' => 'WebPage',
                'inLanguage' => $pageData['lang'] ?? 'en',
                '@id' => $url . '#webpage',
                'url' => $url,
                'name' => $pageData['title'],
                'description' => $pageData['description'],
                'isPartOf' => ['@id' => 'https://' . $site_domain . '/#website'],
                'about' => ['@id' => 'https://' . $site_domain . '/#agent'],
            ],
        ],
    ];

    if (!empty($pageData['community'])) {
        $schema['@graph'][] = [
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumb',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => ($pageData['lang'] ?? 'en') === 'es' ? 'Alquileres en Doral' : 'Doral rentals',
                    'item' => canonical_url(($pageData['lang'] ?? 'en') === 'es' ? '/es' : '/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $pageData['h1'],
                    'item' => $url,
                ],
            ],
        ];
    }

    if (!empty($pageData['faqs'])) {
        $schema['@graph'][] = [
            '@type' => 'FAQPage',
            '@id' => $url . '#faq',
            'mainEntity' => array_map(fn ($faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ], $pageData['faqs']),
        ];
    }

    return $schema;
}
