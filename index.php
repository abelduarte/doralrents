<?php
require_once __DIR__ . '/includes/routes.php';
if ($handler = dispatch_site_route()) {
    require $handler;
    exit;
}
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/bridge.php';

$redirectPath = $landingRedirects[landing_request_path()] ?? null;
if ($redirectPath !== null) {
    $query = http_build_query($_GET, '', '&', PHP_QUERY_RFC3986);
    header('Location: ' . canonical_url($redirectPath) . ($query === '' ? '' : '?' . $query), true, 301);
    exit;
}

header('Cache-Control: no-cache');
$pageData = current_landing_page($landingPages);
$home = $pageData['path'] === '/';
$canonicalUrl = canonical_url($pageData['path']);
require_once __DIR__ . '/includes/inventory.php';
require_once __DIR__ . '/includes/owners.php';
$efficiencyUrl = $pageData['efficiency_url'] ?? null;
$filters = rental_filters($pageData, $_GET);
$focused = !empty($pageData['focused']);
$ownerGuide = !empty($pageData['owner_guide']);
$ownerOnly = $ownerGuide || ($pageData['path'] === '/' && ($_GET['source'] ?? '') === 'owner');
$focused = $focused || $ownerGuide;
$sampleLimit = $focused ? 48 : (!empty($pageData['report']) ? 24 : 12);
$idxError = false;
$listings = [];
$samples = [];
$fetch = fn ($criteria, $size, $offset) => fetch_bridge_listings($bridge_dataset, $bridge_server_token, $criteria, $size, $offset);
$ownerError = false;
try {
    $owners = $efficiencyUrl ? [] : owner_rows();
} catch (Throwable $e) {
    $owners = [];
    $ownerError = true;
    error_log('Owner feed unavailable: ' . $e->getMessage());
}
$sample = function ($criteria) use ($fetch, $sampleLimit, $owners, $ownerOnly, &$idxError) {
    return combined_sample($criteria, $fetch, $sampleLimit, $owners, $ownerOnly, $idxError);
};
try {
    if (!empty($pageData['areas'])) {
        $samples = area_samples($landingPages, $pageData['areas'], $fetch, $sampleLimit, $sample);
        foreach ($samples as $area => $rows) {
            foreach ($rows as $row) {
                $listings[] = ['areaLabel' => $area] + $row;
            }
        }
    } elseif (!$efficiencyUrl) {
        $listings = $sample($filters);
    }
    $checked = new DateTimeImmutable('now', new DateTimeZone('America/New_York'));
} catch (Throwable $e) {
    $idxError = true;
}
$median = rent_median($listings);
$toolsEnabled = $focused || $ownerGuide || !empty($pageData['report']);

require_once __DIR__ . '/includes/view.php';
function listing_search_snapshot(array $listings): array
{
    $prices = [];
    $beds = [];
    $communities = [];

    foreach ($listings as $listing) {
        if (!empty($listing['price'])) {
            $prices[] = (float) $listing['price'];
        }
        if (!empty($listing['bedrooms'])) {
            $beds[] = (int) $listing['bedrooms'];
        }
        if (!empty($listing['community'])) {
            $community = ucwords(strtolower(trim((string) $listing['community'])));
            if ($community !== '') {
                $communities[$community] = ($communities[$community] ?? 0) + 1;
            }
        }
    }

    arsort($communities);
    $bedValues = array_values(array_unique($beds));
    sort($bedValues);

    return [
        'count' => count($listings),
        'price_min' => empty($prices) ? null : min($prices),
        'price_max' => empty($prices) ? null : max($prices),
        'beds' => $bedValues,
        'communities' => array_slice(array_keys($communities), 0, 3),
    ];
}

function bed_summary(array $beds): string
{
    if (empty($beds)) {
        return 'Mixed bedroom counts';
    }
    return implode(', ', array_map(fn ($bed) => $bed . ' bd', $beds));
}

$searchSnapshot = listing_search_snapshot($listings);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($pageData['title']); ?></title>
  <meta name="description" content="<?php echo h($pageData['description']); ?>">
  <?php if (!empty($pageData['not_found'])): ?>
  <meta name="robots" content="noindex,follow">
  <?php else: ?>
  <link rel="canonical" href="<?php echo h($canonicalUrl); ?>">
  <?php endif; ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?php echo h($site_name); ?>">
  <meta property="og:title" content="<?php echo h($pageData['title']); ?>">
  <meta property="og:description" content="<?php echo h($pageData['description']); ?>">
  <meta property="og:url" content="<?php echo h($canonicalUrl); ?>">
  <meta property="og:image" content="<?php echo h(canonical_url('/assets/images/doralrents-logo.png')); ?>">
  <meta name="twitter:card" content="summary_large_image">
  <?php if (empty($pageData['not_found'])): ?>
  <script type="application/ld+json"><?php echo json_ld(landing_page_schema($pageData)); ?></script>
  <?php endif; ?>
  <link rel="icon" href="/favicon.ico?v=2" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png?v=2">
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png?v=2">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
  <link rel="stylesheet" href="<?= h(asset_url('/styles.css')) ?>">
  <script src="<?= h(asset_url('/assets/contact.js')) ?>" defer></script>
  <?php if ($toolsEnabled): ?><script src="<?= h(asset_url('/assets/rental-tools.js')) ?>" defer></script><?php endif; ?>
  <link rel="stylesheet" href="<?= h(asset_url('/assets/rentals.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('/assets/select.css')) ?>">
  <script src="<?= h(asset_url('/assets/rentals.js')) ?>" defer></script>
</head>
<body class="<?= $home ? 'home' : 'landing' ?>">
  <header class="site-header">
    <a class="brand" href="/" aria-label="Doral Rents home">
      <img class="brand-logo" src="/assets/images/doralrents-logo.png" alt="DoralRents.com">
    </a>
    <nav id="navigation" class="nav-links" aria-label="Main navigation">
      <a href="/doral-apartments-for-rent">Apartments</a>
      <a href="/efficiencies-in-doral">Efficiencies</a>
      <a href="/doral-condos-for-rent">Condos</a>
      <a href="/doral-townhomes-for-rent">Townhomes</a>
      <a href="/doral-rental-communities">Communities</a>
      <a href="/for-rent-by-owner-doral">By owner</a>
      <a class="menu-owner" href="/list-your-rental">List your rental</a>
    </nav>
    <button class="saved-button" type="button" hidden><svg aria-hidden="true" viewBox="0 0 24 24"><path id="heart" d="M12 21 3 12C-3 4 7 -1 12 6C17 -1 27 4 21 12Z"/></svg>Saved<span></span></button>
    <button class="menu-button" type="button" aria-label="Menu" aria-controls="navigation" aria-expanded="false" hidden>☰</button>
    <a class="header-call" href="<?php echo h($phone_href); ?>">Call now</a>
  </header>

  <dialog id="saved" aria-labelledby="saved-title">
    <form method="dialog"><button aria-label="Close saved rentals">×</button></form>
    <h2 id="saved-title">Saved rentals</h2>
    <p></p><ul></ul>
  </dialog>
  <main>
    <?php if ($home): require __DIR__ . '/includes/home-search.php'; else: ?>
    <section class="hero<?= $toolsEnabled ? ' resource-hero' : '' ?>">
      <div class="hero-copy">
        <h1><?php echo h($pageData['h1']); ?></h1>
        <p><?php echo h($pageData['intro']); ?></p>
        <div class="hero-actions">
          <?php if ($efficiencyUrl): ?>
            <a class="button primary" href="<?= h($efficiencyUrl) ?>">Browse Doral efficiencies ↗</a>
          <?php elseif ($ownerGuide): ?>
            <a class="button primary" href="#listings">Browse owner listings</a>
            <a class="button secondary" href="/list-your-rental">List your rental</a>
          <?php elseif ($toolsEnabled): ?>
            <a class="button primary" href="#listings">Compare rentals</a>
            <a class="button secondary" href="#move-in">Estimate move-in costs</a>
          <?php else: ?>
          <a class="button primary" href="<?php echo h($phone_href); ?>">Call now</a>
          <a class="button secondary" href="/inquire">Request a shortlist</a>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($efficiencyUrl): ?>
        <aside class="search-panel overview">
          <h2>Before you tour</h2>
          <p>Ask which spaces are private. Does the unit have its own entrance, bathroom and kitchenette? Can you cook there?</p>
          <p>Check whether rent covers electricity, water, internet and a parking space. Ask about any monthly utility caps.</p>
          <a class="text-link" href="/1-bedroom-apartments-doral">Compare one-bedroom apartments in Doral</a>
        </aside>
      <?php elseif ($toolsEnabled): ?>
        <aside class="search-panel overview">
          <?php if ($ownerGuide): ?>
            <strong>Renting directly?</strong>
            <a class="text-link" href="#owner-checks">Check a private rental</a>
            <p>Compare it with current asking rents for similar Doral homes.</p>
            <a class="text-link" href="/doral-rent-report">Open the Doral rent report</a>
          <?php elseif ($median): ?>
            <span class="snapshot-label">Median monthly asking rent</span>
            <strong><?= money($median) ?></strong>
            <span><?= count($listings) ?> listings · <?= $checked->format('M j, Y') ?></span>
            <p><?= money($searchSnapshot['price_min']) ?> to <?= money($searchSnapshot['price_max']) ?> before fees. Based on the full sample below.</p>
          <?php else: ?>
            <strong><?= $idxError ? 'Feed temporarily unavailable' : 'No current matches' ?></strong>
          <?php endif; ?>
          <?php if (!$ownerGuide && ($focused || !empty($pageData['report']))): ?>
            <a class="text-link" href="#tour-guide"><?= $samples ? 'Compare walking routes and commutes' : 'Read the renter’s guide' ?></a>
          <?php endif; ?>
          <?php if (!$ownerGuide): ?><a class="text-link" href="<?= h($sms_href) ?>">Text us for new matches</a><?php endif; ?>
        </aside>
      <?php else: ?>
      <form class="search-panel rental-search" aria-label="Search Doral rentals" method="get" action="/">
        <input type="hidden" name="q" value="doral">
        <label class="rental-choice">
          <span>Community</span>
          <svg aria-hidden="true" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
          <select name="community">
            <option value="">All Doral communities</option>
            <?php foreach ($doralCommunities as $community): ?>
              <option value="<?php echo h($community['terms']); ?>" <?php echo $filters['community'] === $community['terms'] ? 'selected' : ''; ?>>
                <?php echo h($community['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="rental-choice">
          <span>Rental type</span>
          <svg aria-hidden="true" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m3 10 9-8 9 8v10a1 1 0 0 1-1 1h-5v-8H9v8H4a1 1 0 0 1-1-1Z"/></svg>
          <select name="kind">
            <option value="">Any rental</option>
            <option value="apartment" <?php echo in_array($filters['kind'], ['apartment', 'condo'], true) ? 'selected' : ''; ?>>Apartment / condo</option>
            <option value="townhome" <?php echo $filters['kind'] === 'townhome' ? 'selected' : ''; ?>>Townhome</option>
            <option value="home" <?php echo $filters['kind'] === 'home' ? 'selected' : ''; ?>>House</option>
          </select>
        </label>
        <div class="rent-range">
          <label>
            <span>Min rent</span>
            <input name="min_price" inputmode="numeric" value="<?= h($filters['min_price']) ?>" placeholder="No min">
          </label>
          <label>
            <span>Max rent</span>
            <input name="max_price" inputmode="numeric" value="<?= h($filters['max_price']) ?>" placeholder="No max">
          </label>
        </div>
        <fieldset>
          <legend>Minimum bedrooms</legend>
          <div class="bed-options">
            <?php foreach (['', '1', '2', '3', '4'] as $beds): ?>
              <label>
                <input type="radio" name="beds" value="<?= $beds ?>" <?= (string) $filters['beds'] === $beds ? 'checked' : '' ?>>
                <span><?= $beds === '' ? 'Any' : $beds . '+' ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label class="owner-toggle">
          For rent by owner only
          <input type="checkbox" role="switch" name="source" value="owner" <?= $ownerOnly ? 'checked' : '' ?>>
        </label>
        <button type="submit">
          <svg aria-hidden="true" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/></svg>
          Search rentals
        </button>
        <div class="owner-invite">Own a Doral home? <a href="/list-your-rental">List your rental</a></div>
      </form>
      <?php endif; ?>
    </section>

    <?php endif; ?>
    <?php if (!$efficiencyUrl): ?>
    <section class="results-section" id="listings">
      <div class="section-heading">
        <div>
          <h2><?= $ownerOnly ? 'Rentals by owner' : (!empty($pageData['report']) ? 'Doral asking rents by property type' : ($home ? 'Doral rentals' : 'Current rental listings')) ?></h2>
          <?php if ($home): ?><span class="result-count"><?= count($listings) ?> shown</span><?php endif; ?>
          <p><?php if (!$idxError): ?>Feed checked <time datetime="<?= $checked->format(DATE_ATOM) ?>"><?= $checked->format('M j, Y · g:i a T') ?></time>. Confirm availability before touring.<?php endif; ?></p>
        </div>
        <?php if ($home && $listings): ?>
          <select id="sort" aria-label="Sort displayed rentals" hidden>
            <option value="0">Sort by</option>
            <option value="1">Price ↑</option>
            <option value="-1">Price ↓</option>
          </select>
        <?php elseif ($ownerOnly): ?><a class="text-link" href="/list-your-rental">List your rental</a>
        <?php else: ?><a class="text-link" href="/inquire">Get a shortlist</a><?php endif; ?>
      </div>

      <?php if ($ownerError): ?><div class="alert">Owner listings are temporarily unavailable.</div><?php endif; ?>
      <?php if ($idxError): ?>
        <div class="alert">Broker listings are temporarily unavailable.</div>
      <?php elseif (!$listings && $ownerOnly && !$ownerError): ?>
        <div class="rent-table"><h3>No matching owner rentals right now</h3>
          <p>Check the owner’s authority to lease before paying a deposit. Compare the asking price with <a class="text-link" href="/doral-rent-report">current Doral rents</a> and ask for a written list of fees.</p>
          <p>Have a home available? <a class="text-link" href="/list-your-rental">List it free for 30 days</a> and receive calls directly.</p><a class="text-link" href="/">Browse all Doral rentals</a></div>
      <?php elseif (!$listings && !$ownerOnly): ?>
        <div class="rent-table">
          <h3><?= !empty($filters['feature']) ? 'No verified matches in the latest listings' : 'No matching homes in the latest listings' ?></h3>
          <?php if (!empty($filters['feature'])): ?>
            <p>We only show homes here when the listing confirms the requested feature. Ask the agent to check other units.</p>
          <?php endif; ?>
          <?php if (!empty($pageData['community'])): ?>
            <p><?= h($pageData['search_tip'] ?? 'Share your target rent and move date so an agent can check availability and association approval timing.') ?></p>
            <a class="text-link" href="/inquire?community=<?= rawurlencode($pageData['community']['name']) ?>">Ask about <?= h($pageData['community']['name']) ?> availability</a>
          <?php endif; ?>
          <p>Explore other Doral rentals</p>
          <div class="related-links">
            <?php foreach ($pageData['alternatives'] ?? [
                ['path' => '/doral-condos-for-rent', 'label' => 'Doral condos'],
                ['path' => '/doral-townhomes-for-rent', 'label' => 'Doral townhomes'],
                ['path' => '/doral-apartments-for-rent', 'label' => 'Doral apartments'],
            ] as $alternative): ?>
              <?php if ($alternative['path'] !== $pageData['path']): ?>
                <a href="<?= h($alternative['path']) ?>"><?= h($alternative['label']) ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
            <a href="/doral-rental-communities">All communities</a>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$home) require __DIR__ . '/includes/market.php'; ?>
      <?php if ($toolsEnabled && !$ownerGuide): require __DIR__ . '/includes/costs.php'; endif; ?>
      <?php if ($listings): ?>
        <?php if ($focused): ?>
          <div class="refine" hidden>
            <label>Property type<select data-filter="type"><option value="">All types</option></select></label>
            <label>Bedrooms<select data-filter="beds"><option value="">All sizes</option></select></label>
            <label>Full bathrooms<select data-filter="baths"><option value="">Any</option></select></label>
            <label>Max rent ($)<input type="number" min="0" inputmode="numeric" data-filter="price"></label>
            <button type="button">Reset filters</button>
            <output aria-live="polite"></output>
          </div>
        <?php endif; ?>

        <div class="listing-grid">
          <?php foreach ($listings as $listing): ?>
            <?php
              $photo = listing_photo($listing, $bridge_browser_token);
              $address = preg_replace('/\s*#\s*0(?=,|$)/', '', $listing['address'] ?? 'Doral rental');
              $communityName = rental_community_label($listing['community'] ?? '', $doralCommunities);
            ?>
            <article class="listing-card"<?php if ($focused): ?>
              data-price="<?= (int) $listing['price'] ?>" data-type="<?= h($listing['propertySubType']) ?>"
              data-beds="<?= h($listing['bedrooms'] ?? '') ?>" data-baths="<?= h($listing['fullBaths'] ?? '') ?>"
              data-area="<?= h($listing['areaLabel'] ?? '') ?>" data-garage="<?= (int) isset(listing_features($listing)['garage']) ?>"
              data-pool="<?= (int) in_array('Pool', $listing['amenities'] ?? [], true) ?>"
              data-parking="<?= (int) in_array('Assigned', $listing['parkingFeatures'] ?? [], true) ?>"<?php endif; ?>>
              <?php require __DIR__ . '/includes/card-photos.php'; ?>
              <div class="listing-body">
                <?php if (isset($listing['areaLabel'])): ?><strong class="area-label"><?= h($listing['areaLabel']) ?></strong><?php endif; ?>
                <?php if (isset($listing['ownerPhone'])): ?><strong class="area-label">For rent by owner</strong><?php endif; ?>
                <div class="listing-topline">
                  <strong><?= h(money($listing['price'] ?? null)) ?><?= !empty($listing['price']) ? '/mo' : '' ?></strong>
                  <span><?php echo h($listing['propertySubType'] ?? 'Rental'); ?></span>
                </div>
                <a class="listing-title" href="<?php echo h(listing_url($listing)); ?>"><?php echo h($address ?: 'Doral rental'); ?></a>
                <?php if (!empty($listing['community'])): ?>
                  <div class="listing-community"><?php echo h($communityName); ?></div>
                <?php endif; ?>
                <div class="listing-meta">
                  <?php if (is_numeric($listing['bedrooms'] ?? null)): ?><span><?= h($listing['bedrooms']) ?> bd</span><?php endif; ?>
                  <?php if ($focused && isset($listing['fullBaths'], $listing['halfBaths'])): ?>
                    <span><?= (int) $listing['fullBaths'] ?> full ba<?= $listing['halfBaths'] ? ' + ' . (int) $listing['halfBaths'] . ' half' : '' ?></span>
                  <?php elseif (is_numeric($listing['bathrooms'] ?? null)): ?>
                    <span><?= h($listing['bathrooms']) ?> ba</span>
                  <?php endif; ?>
                  <?php if (!empty($listing['livingArea'])): ?><span><?php echo number_format((float) $listing['livingArea']); ?> sqft</span><?php endif; ?>
                </div>
                <?php foreach (listing_features($listing) as $feature): ?>
                  <span class="amenity"><?= h($feature) ?></span>
                <?php endforeach; ?>
                <?php if ($focused): ?>
                  <?php foreach (['parkingFeatures' => 'Parking', 'amenities' => 'Amenities'] as $field => $label): ?>
                    <?php if (!empty($listing[$field])): ?><p class="features"><b><?= $label ?></b> · <?= h(implode(', ', $listing[$field])) ?></p><?php endif; ?>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
              <div class="card-actions">
                  <a href="<?php echo h(listing_url($listing)); ?>">See details</a>
                  <?php if (isset($listing['ownerPhone'])): ?>
                    <a href="tel:<?= h($listing['ownerPhone']) ?>" data-owner>Call owner</a>
                  <?php else: ?><a href="/inquire<?= h(listing_url($listing)) ?>">Request a tour</a><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($home): ?>
        <div class="rental-links"><a href="/inquire">Request a shortlist</a><a href="/list-your-rental">List your rental</a></div>
      <?php endif; ?>
      <?php if ($home) require __DIR__ . '/includes/market.php'; ?>
    </section>

    <?php endif; ?>

    <?php if ($ownerGuide): ?>
      <?php require __DIR__ . '/includes/owner-guide.php'; ?>
      <div class="cost-wrap"><?php require __DIR__ . '/includes/costs.php'; ?></div>
    <?php endif; ?>
    <?php if (!empty($pageData['related_links']) || !empty($pageData['content_blocks']) || !empty($pageData['faqs'])): ?>
      <section class="guide-section" id="tour-guide">
        <?php if (!empty($pageData['content_blocks'])): ?>
          <div class="guide-grid">
            <?php foreach ($pageData['content_blocks'] as $block): ?>
              <article>
                <h2><?php echo h($block['heading']); ?></h2>
                <p><?php echo h($block['body']); ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($pageData['related_links'])): ?>
          <div class="related-guide">
            <div>
              <h2><?= $ownerGuide ? 'More rentals and market data' : 'Compare other Doral rentals' ?></h2>
              <p><?= $ownerGuide ? 'Compare asking rents across owner and broker listings.' : 'Narrow your search by bedroom count, monthly budget or community.' ?></p>
            </div>
            <div class="related-links">
              <?php foreach ($pageData['related_links'] as $link): ?>
                <a href="<?php echo h($link['path']); ?>"><?php echo h($link['label']); ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($pageData['faqs'])): ?>
          <div class="faq-list">
            <h2>Questions renters ask</h2>
            <?php foreach ($pageData['faqs'] as $faq): ?>
              <details>
                <summary><?php echo h($faq['question']); ?></summary>
                <p><?php echo h($faq['answer']); ?></p>
              </details>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($pageData['path'] === '/doral-rental-communities'): ?>
    <section class="community-section">
      <div class="section-heading">
        <div>
          <h2>Doral condo communities</h2>
          <p>Start with a community you already like, or use the list to discover areas that match your commute, budget, and lifestyle.</p>
        </div>
        <a class="text-link" href="<?php echo h($phone_href); ?>">Ask where to focus</a>
      </div>
      <div class="community-links">
        <?php foreach (community_page_links($communityLandingPages) as $landing): ?>
          <a href="<?php echo h($landing['path']); ?>"><?php echo h($landing['community']['name']); ?></a>
        <?php endforeach; ?>
      </div>
    </section>

    <?php endif; ?>

    <?php if (!$ownerOnly): ?>
    <section class="agent-section">
      <img src="/assets/images/abel.jpg" alt="Local Doral rental agent">
      <div>
        <h2>Move faster with a local Doral agent</h2>
        <p>The best rentals can go quickly. Tap once to call or text and get help with availability, pet rules, application steps, and better nearby alternatives.</p>
        <div class="hero-actions">
          <a class="button primary" href="<?php echo h($phone_href); ?>">Call now</a>
          <a class="button secondary" href="<?php echo h($sms_href); ?>">Text questions</a>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </main>

  <footer>
    <?php if ($home): ?><small><a href="https://commons.wikimedia.org/wiki/File:Downtown_Doral,_Florida.jpg">Downtown Doral by Ven-Lib</a> · resized and cropped · <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a></small><?php endif; ?>
    <span>Doral Rents | Local rental guidance</span>
    <a href="<?php echo h($phone_href); ?>">Call now</a>
  </footer>

  <?php if ($ownerOnly): ?>
  <div class="mobile-cta"><a href="#listings">By owner</a><a href="/list-your-rental">List a home</a></div>
  <?php else: ?>
  <div class="mobile-cta">
    <a href="<?php echo h($phone_href); ?>">Call now</a>
    <a href="<?php echo h($sms_href); ?>">Text</a>
  </div>
  <?php endif; ?>
</body>
</html>
