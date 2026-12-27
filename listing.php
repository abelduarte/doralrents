<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/bridge.php';

require_once __DIR__ . '/includes/view.php';

require_once __DIR__ . '/includes/owners.php';
$owner = array_key_exists('owner', $_GET);
header($owner ? 'Cache-Control: private, no-store' : 'Cache-Control: no-cache');
if (!$owner) require __DIR__ . '/includes/compress.php';
$error = null;
$listing = null;
try {
    $listing = $owner ? (owner_rows((string) $_GET['owner'])[0] ?? null) : fetch_listing_detail($bridge_dataset, $bridge_server_token, $_GET);
    if (!$listing) {
        $error = 'This home may no longer be available.';
    }
} catch (Throwable $e) {
    $error = 'This home may no longer be available.';
}

if (!$listing) {
    http_response_code(404);
} elseif (explode('?', $_SERVER['REQUEST_URI'], 2)[0] !== listing_url($listing)) {
    header('Location: ' . listing_url($listing), true, 301);
    exit;
}
if ($owner && $listing) {
    $phone_href = 'tel:' . $listing['ownerPhone'];
    $sms_href = 'sms:' . $listing['ownerPhone'];
}
$address = $listing ? ($listing['address'] ?? 'Doral rental') : 'Doral rental';
$photo = $listing ? listing_photo($listing, $bridge_browser_token) : null;
$indexable = $owner && !empty($listing['reviewed']) && owner_search_ready($listing);
$title = $address . ($indexable ? ' | For Rent by Owner' : ' | Doral Rental');
$description = 'See this Doral rental and call for help scheduling a tour.';
if ($indexable) {
    $url = 'https://' . $site_domain . listing_url($listing);
    $description = sprintf('%s at %s for %s per month. %d beds, %s baths. See photos and contact the owner directly.',
        $listing['propertySubType'], $address, money($listing['price']), $listing['bedrooms'], $listing['bathrooms']);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($title); ?></title>
  <meta name="description" content="<?= h($description) ?>">
  <?php if ($indexable): ?>
  <link rel="canonical" href="<?= h($url) ?>">
  <script type="application/ld+json"><?= json_encode([
      '@context'=>'https://schema.org', '@type'=>'RealEstateListing', 'url'=>$url,
      'name'=>$title, 'description'=>$description, 'image'=>'https://' . $site_domain . $photo,
      'offers'=>['@type'=>'Offer', 'price'=>$listing['price'], 'priceCurrency'=>'USD',
          'validThrough'=>gmdate('c', $listing['expires']), 'businessFunction'=>'http://purl.org/goodrelations/v1#LeaseOut'],
  ], JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
  <?php else: ?>
  <meta name="robots" content="noindex,follow">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= h(asset_url('/styles.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('/assets/gallery.css')) ?>">
  <script src="<?= h(asset_url('/assets/gallery.js')) ?>" defer></script>
  <link rel="icon" href="/favicon.ico?v=2" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png?v=2">
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png?v=2">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
  <?php if (!$owner): ?><script src="<?= h(asset_url('/assets/contact.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
  <svg width="0" height="0" aria-hidden="true" class="icon-defs">
    <symbol id="call" viewBox="0 0 24 24"><path d="M4 3h4l2 5-3 2q2 5 7 7l2-3 5 2v4q0 2-3 2C10 21 3 14 2 6Q2 3 4 3Z"/></symbol>
    <symbol id="message" viewBox="0 0 24 24"><path d="M3 21V5q0-2 2-2h14q2 0 2 2v11q0 2-2 2H7ZM8 8h8M8 12h5"/></symbol>
    <symbol id="bed" viewBox="0 0 24 24"><path d="M2 20v-7q0-2 2-2h16q2 0 2 2v7M2 17h20M4 11V5h16v6M7 11V8h4v3M13 11V8h4v3"/></symbol>
    <symbol id="bath" viewBox="0 0 24 24"><path d="M2 11h20M4 11q0 8 5 8h6q5 0 5-8M6 11V6a3 3 0 0 1 6 0M10 6h4M8 19l-1 2M16 19l1 2"/></symbol>
    <symbol id="area" viewBox="0 0 24 24"><path d="M10 3H3v18h18v-7M14 3h3M20 3h1v2M21 8v3M8 3v5H3"/></symbol>
  </svg>
  <header class="site-header">
    <a class="brand" href="/" aria-label="Doral Rents home">
      <img class="brand-logo" src="/assets/images/doralrents-logo.webp" alt="DoralRents.com">
    </a>
    <?php if (!$owner || $listing): ?><a class="header-call" href="<?php echo h($phone_href); ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= $owner ? 'Call owner' : 'Call now' ?></a><?php endif; ?>
  </header>
  <main class="detail-page">
    <a class="back-link" href="/">Back to Doral rentals</a>
    <?php if ($error): ?>
      <div class="alert"><?php echo h($error); ?></div>
    <?php else: ?>
      <section class="detail-hero">
        <?php require __DIR__ . '/includes/gallery.php'; ?>
        <aside class="detail-summary">
          <?php if ($owner): ?><strong class="area-label">For rent by owner</strong><p><?= h($listing['propertySubType']) ?> · <?= h($listing['community'] ?: 'Doral') ?></p><?php endif; ?>
          <h1><?php echo h($address); ?></h1>
          <div class="detail-price"><?php echo h(money($listing['price'] ?? null)); ?>/mo</div>
          <div class="listing-meta">
            <span><svg aria-hidden="true"><use href="#bed"/></svg><?php echo h($listing['bedrooms'] ?? '-'); ?> bd</span>
            <span><svg aria-hidden="true"><use href="#bath"/></svg><?php echo h($listing['bathrooms'] ?? '-'); ?> ba</span>
            <?php if (!empty($listing['livingArea'])): ?><span><svg aria-hidden="true"><use href="#area"/></svg><?php echo number_format((float) $listing['livingArea']); ?> sqft</span><?php endif; ?>
          </div>
          <p><?php echo h($listing['remarks'] ?? 'Ask about availability, showing times, application steps, and similar Doral rentals.'); ?></p>
          <a class="button primary wide" href="<?php echo h($phone_href); ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= $owner ? 'Call owner' : 'Call now' ?></a>
          <a class="button secondary wide" href="<?php echo h($sms_href); ?>"><svg aria-hidden="true"><use href="#message"/></svg><?= $owner ? 'Text owner' : 'Text your questions' ?></a>
          <?php if (!$owner): ?>
            <a class="button secondary wide" href="/inquire<?= h(listing_url($listing)) ?>">Request a tour</a>
          <?php else: ?>
            <p><a class="text-link" href="/for-rent-by-owner-doral#owner-checks">Safety tips for renters ↗</a></p>
            <a class="text-link" href="/report/<?= h($listing['query']['owner']) ?>">Report this rental</a>
          <?php endif; ?>
        </aside>
      </section>
    <?php endif; ?>
  </main>
  <?php if (!$owner || $listing): ?><div class="mobile-cta">
    <a href="<?php echo h($phone_href); ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= $owner ? 'Call owner' : 'Call now' ?></a>
    <a href="<?php echo h($sms_href); ?>"><svg aria-hidden="true"><use href="#message"/></svg><?= $owner ? 'Text owner' : 'Text' ?></a>
  </div><?php endif; ?>
</body>
</html>
