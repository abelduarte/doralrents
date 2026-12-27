<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/bridge.php';

require_once __DIR__ . '/includes/view.php';
require_once __DIR__ . '/includes/inventory.php';

require_once __DIR__ . '/includes/owners.php';
$es = spanish_request();
$homeUrl = $es ? '/es' : '/';
$owner = array_key_exists('owner', $_GET);
header($owner ? 'Cache-Control: private, no-store' : 'Cache-Control: no-cache');
if (!$owner) require __DIR__ . '/includes/compress.php';
$error = null;
$listing = null;
try {
    $listing = $owner ? (owner_rows((string) $_GET['owner'])[0] ?? null) : fetch_listing_detail($bridge_dataset, $bridge_server_token, $_GET);
    if (!$listing) {
        $error = tr('This home may no longer be available.');
    }
} catch (Throwable $e) {
    $error = tr('This home may no longer be available.');
}

if (!$listing) {
    http_response_code(404);
} elseif (explode('?', $_SERVER['REQUEST_URI'], 2)[0] !== listing_url($listing, $es)) {
    header('Location: ' . listing_url($listing, $es), true, 301);
    exit;
}
if ($owner && $listing) {
    $phone_href = 'tel:' . $listing['ownerPhone'];
    $sms_href = 'sms:' . $listing['ownerPhone'];
}
$address = $listing['address'] ?? tr('Doral rental');
$photo = $listing ? listing_photo($listing, $bridge_browser_token) : null;
$indexable = $owner && !empty($listing['reviewed']) && owner_search_ready($listing);
$title = $address . ($es
    ? ($indexable ? ' | Alquiler por dueño en Doral' : ' | Alquiler en Doral')
    : ($indexable ? ' | For Rent by Owner' : ' | Doral Rental'));
$description = tr('See this Doral rental and call for help scheduling a tour.');
if ($indexable) {
    $url = 'https://' . $site_domain . listing_url($listing, $es);
    $description = sprintf($es
        ? '%s en %s por %s al mes. Habitaciones: %d. Baños: %s. Mira las fotos y contacta al dueño directamente.'
        : '%s at %s for %s per month. %d beds, %s baths. See photos and contact the owner directly.',
        tr($listing['propertySubType']), $address, money($listing['price']), $listing['bedrooms'], $listing['bathrooms']);
}
?>
<!doctype html>
<html lang="<?= $es ? 'es' : 'en' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($title); ?></title>
  <meta name="description" content="<?= h($description) ?>">
  <?php if ($indexable): ?>
  <link rel="canonical" href="<?= h($url) ?>">
  <?php foreach (['en'=>false, 'es'=>true, 'x-default'=>false] as $lang=>$spanish): ?>
  <link rel="alternate" hreflang="<?= $lang ?>" href="<?= h('https://' . $site_domain . listing_url($listing, $spanish)) ?>">
  <?php endforeach; ?>
  <script type="application/ld+json"><?= json_encode([
      '@context'=>'https://schema.org', '@type'=>'RealEstateListing', 'url'=>$url, 'inLanguage'=>$es ? 'es' : 'en',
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
    <a class="brand" href="<?= $homeUrl ?>" aria-label="<?= h(tr('Doral Rents home')) ?>">
      <img class="brand-logo" src="/assets/images/doralrents-logo.webp" alt="DoralRents.com">
    </a>
    <?php if ($listing): ?>
    <a class="locale-switch" lang="<?= $es ? 'en' : 'es' ?>" href="<?= h(listing_url($listing, !$es)) ?>"><?= $es ? 'English' : 'Español' ?></a>
    <?php endif; ?>
    <?php if (!$owner || $listing): ?><a class="header-call" href="<?php echo h($phone_href); ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= $owner ? tr('Call owner') : tr('Call now') ?></a><?php endif; ?>
  </header>
  <main class="detail-page">
    <a class="back-link" href="<?= $homeUrl ?>"><?= h(tr('Back to Doral rentals')) ?></a>
    <?php if ($error): ?>
      <div class="alert"><?php echo h($error); ?></div>
    <?php else: ?>
      <section class="detail-hero">
        <?php require __DIR__ . '/includes/gallery.php'; ?>
        <aside class="detail-summary">
          <?php if ($owner): ?><strong class="area-label"><?= h(tr('For rent by owner')) ?></strong><p><?= h(tr($listing['propertySubType'])) ?> · <?= h(($listing['community'] ?? '') ?: 'Doral') ?></p><?php endif; ?>
          <h1><?php echo h($address); ?></h1>
          <div class="detail-price"><?php echo h(money($listing['price'] ?? null)); ?><?= h(tr('/mo')) ?></div>
          <div class="listing-meta">
            <span><svg aria-hidden="true"><use href="#bed"/></svg><?php echo h($listing['bedrooms'] ?? '-'); ?> <?= h(tr('bd')) ?></span>
            <span><svg aria-hidden="true"><use href="#bath"/></svg><?php echo h($listing['bathrooms'] ?? '-'); ?> <?= h(tr('ba')) ?></span>
            <?php if (!empty($listing['livingArea'])): ?><span><svg aria-hidden="true"><use href="#area"/></svg><?php echo number_format((float) $listing['livingArea']); ?> <?= h(tr('sqft')) ?></span><?php endif; ?>
          </div>
          <?php if ($es && !$owner): ?>
            <p><?= h(tr($listing['propertySubType'] ?? 'Rental')) ?> · <?= h(($listing['community'] ?? '') ?: 'Doral') ?></p>
          <?php endif; ?>
          <?php if ($es): ?>
            <?php
              $features = array_map('tr', listing_features($listing));
              if (in_array('Pool', $listing['amenities'] ?? [], true)) $features[] = tr('Pool');
              if (in_array('Assigned', $listing['parkingFeatures'] ?? [], true)) $features[] = 'Estacionamiento asignado';
            ?>
            <?php if ($features): ?><p><?= h(implode(' · ', $features)) ?></p><?php endif; ?>
            <?php if (!empty($listing['remarks'])): ?>
              <details class="original-remarks"><summary>Descripción original del anunciante</summary><p dir="auto"><?= h($listing['remarks']) ?></p></details>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (!$es && !empty($listing['remarks'])): ?>
            <p><?= h($listing['remarks']) ?></p>
          <?php else: ?>
            <p><?= h(tr('Ask about availability, showing times, application steps, and similar Doral rentals.')) ?></p>
          <?php endif; ?>
          <a class="button primary wide" href="<?php echo h($phone_href); ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= $owner ? tr('Call owner') : tr('Call now') ?></a>
          <a class="button secondary wide" href="<?php echo h($sms_href); ?>"><svg aria-hidden="true"><use href="#message"/></svg><?= $owner ? tr('Text owner') : tr('Text your questions') ?></a>
          <?php if (!$owner): ?>
            <a class="button secondary wide" href="<?= h(inquiry_url($es, $listing)) ?>"><?= h(tr('Request a tour')) ?></a>
          <?php else: ?>
            <p><a class="text-link" href="<?= $es ? '/es/alquileres-por-dueno-en-doral' : '/for-rent-by-owner-doral' ?>#owner-checks"><?= h(tr('Safety tips for renters ↗')) ?></a></p>
            <a class="text-link" href="<?= report_prefix($es) ?>/<?= h($listing['query']['owner']) ?>"><?= h(tr('Report this rental')) ?></a>
          <?php endif; ?>
        </aside>
      </section>
    <?php endif; ?>
  </main>
  <?php if (!$owner || $listing): ?><div class="mobile-cta">
    <a href="<?php echo h($phone_href); ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= $owner ? tr('Call owner') : tr('Call now') ?></a>
    <a href="<?php echo h($sms_href); ?>"><svg aria-hidden="true"><use href="#message"/></svg><?= $owner ? tr('Text owner') : tr('Text') ?></a>
  </div><?php endif; ?>
</body>
</html>
