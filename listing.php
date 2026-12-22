<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/bridge.php';

require_once __DIR__ . '/includes/view.php';

require_once __DIR__ . '/includes/owners.php';
$owner = array_key_exists('owner', $_GET);
if ($owner) header('Cache-Control: private, no-store');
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
$title = $address . ' | Doral Rental';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($title); ?></title>
  <meta name="description" content="See this Doral rental and call for help scheduling a tour.">
  <meta name="robots" content="noindex,follow">
  <link rel="stylesheet" href="/styles.css">
  <link rel="icon" href="/favicon.ico?v=2" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png?v=2">
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png?v=2">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
  <?php if (!$owner): ?><script src="/assets/contact.js?v=2" defer></script><?php endif; ?>
</head>
<body>
  <header class="site-header">
    <a class="brand" href="/" aria-label="Doral Rents home">
      <img class="brand-logo" src="/assets/images/doralrents-logo.png" alt="DoralRents.com">
    </a>
    <?php if (!$owner || $listing): ?><a class="header-call" href="<?php echo h($phone_href); ?>"><?= $owner ? 'Call owner' : 'Call now' ?></a><?php endif; ?>
  </header>
  <main class="detail-page">
    <a class="back-link" href="/">Back to Doral rentals</a>
    <?php if ($error): ?>
      <div class="alert"><?php echo h($error); ?></div>
    <?php else: ?>
      <section class="detail-hero">
        <div class="detail-photo">
          <?php if ($photo): ?><img src="<?php echo h($photo); ?>" alt="<?php echo h($address); ?>" onerror="this.parentElement.classList.add('is-empty'); this.remove()"><?php endif; ?>
        </div>
        <aside class="detail-summary">
          <?php if ($owner): ?><strong class="area-label">For rent by owner</strong><p><?= h($listing['propertySubType']) ?> · <?= h($listing['community'] ?: 'Doral') ?></p><?php endif; ?>
          <h1><?php echo h($address); ?></h1>
          <div class="detail-price"><?php echo h(money($listing['price'] ?? null)); ?>/mo</div>
          <div class="listing-meta">
            <span><?php echo h($listing['bedrooms'] ?? '-'); ?> bd</span>
            <span><?php echo h($listing['bathrooms'] ?? '-'); ?> ba</span>
            <?php if (!empty($listing['livingArea'])): ?><span><?php echo number_format((float) $listing['livingArea']); ?> sqft</span><?php endif; ?>
          </div>
          <p><?php echo h($listing['remarks'] ?? 'Ask about availability, showing times, application steps, and similar Doral rentals.'); ?></p>
          <a class="button primary wide" href="<?php echo h($phone_href); ?>"><?= $owner ? 'Call owner' : 'Call now' ?></a>
          <a class="button secondary wide" href="<?php echo h($sms_href); ?>"><?= $owner ? 'Text owner' : 'Text your questions' ?></a>
          <?php if (!$owner): ?>
            <a class="button secondary wide" href="/inquire<?= h(listing_url($listing)) ?>">Request a tour</a>
          <?php else: ?>
            <p>Posted directly by the owner. <a class="text-link" href="/for-rent-by-owner-doral#owner-checks">Check the rental before paying</a></p>
            <a class="text-link" href="/report/<?= h($listing['query']['owner']) ?>">Report this rental</a>
          <?php endif; ?>
        </aside>
      </section>
    <?php endif; ?>
  </main>
  <?php if (!$owner || $listing): ?><div class="mobile-cta">
    <a href="<?php echo h($phone_href); ?>"><?= $owner ? 'Call owner' : 'Call now' ?></a>
    <a href="<?php echo h($sms_href); ?>"><?= $owner ? 'Text owner' : 'Text' ?></a>
  </div><?php endif; ?>
</body>
</html>
