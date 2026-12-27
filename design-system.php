<?php
require_once __DIR__ . '/includes/view.php';
require_once __DIR__ . '/includes/inventory.php';
header('X-Robots-Tag: noindex, nofollow');
$listing = [
    'price'=>2850, 'propertySubType'=>'Condominium', 'bedrooms'=>3, 'bathrooms'=>2,
    'livingArea'=>1450, 'community'=>'Downtown Doral', 'furnished'=>'Furnished',
];
$address = 'Sample rental in Doral';
$communityName = $listing['community'];
$photo = '/assets/images/doral-park.webp';
$cardIndex = 0;
$focused = false;
$detailUrl = '#details';
$tourUrl = '#fields';
$median = $listing['price'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Design system | Doral Rents</title>
  <?php design_system(); ?>
  <link rel="stylesheet" href="<?= h(asset_url('/styles.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('/assets/rentals.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('/assets/select.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('/assets/preview.css')) ?>">
  <script defer src="<?= h(asset_url('/assets/rental-tools.js')) ?>"></script>
</head>
<body>
<?php require __DIR__ . '/includes/icons.php'; ?>
<?php site_header('/'); ?>
  <a class="text-link" href="/">Back to rentals</a>
</header>
<main class="catalog">
  <h1>Design system</h1>
  <nav aria-label="Components">
    <a href="#foundations">Foundations</a><a href="#rentals">Rentals</a>
    <a href="#fields">Forms &amp; actions</a><a href="#feedback">Feedback</a><a href="#move-in">Calculator</a>
  </nav>
  <section id="foundations">
    <h2>Foundations</h2>
    <div class="swatches">
      <?php foreach (['green','coral','ink','muted','line','soft','mint','danger'] as $color): ?>
        <div><span style="background:var(--<?= $color ?>)"></span><code>--<?= $color ?></code></div>
      <?php endforeach; ?>
    </div>
    <div class="scale" aria-label="Spacing scale">
      <?php foreach ([1,2,3,4,6,8,12,16] as $step): ?>
        <div><span style="width:var(--space-<?= $step ?>)"></span><?= $step * 4 ?>px</div>
      <?php endforeach; ?>
    </div>
    <div class="type-samples">
      <strong>Rentals in Doral</strong>
      <h3>Current rental listings</h3>
      <p>Confirm availability before touring.</p>
      <small>Updated rental information</small>
    </div>
  </section>
  <section id="rentals">
    <h2>Rental components</h2>
    <p>Sample listing and comparison data for layout review.</p>
    <div class="samples">
      <?php require __DIR__ . '/includes/property-card.php'; ?>
      <div id="details">
        <span class="badge">For rent by owner</span>
        <h3><?= h($address) ?></h3>
        <div class="detail-price"><?= rental_price($listing) ?></div>
        <?php property_facts($listing); ?>
        <p>This example uses sample data. No inquiry will be sent.</p>
        <a class="button primary" href="#fields"><svg aria-hidden="true"><use href="#message"/></svg>Request a tour</a>
        <?php
          $listings = [$listing, ['price'=>2400,'bedrooms'=>2,'community'=>'Doral Park'] + $listing];
          $ownerOnly = false;
          $sampleLimit = count($listings);
          $localPages['doral-rent-report']['path'] = '/doral-rent-report';
          require __DIR__ . '/includes/comparison.php';
        ?>
      </div>
    </div>
  </section>
  <section id="fields">
    <h2>Forms &amp; actions</h2>
    <form id="sample" class="search-panel">
      <div class="owner-fields">
        <label>Your name<input required placeholder="Full name"></label>
        <label>Bedrooms<select><option>Any</option><option>1 bedroom</option><option>2 bedrooms</option></select></label>
      </div>
      <label>Message<textarea rows="3" placeholder="Preferred tour times"></textarea></label>
      <div class="choices"><label><input type="checkbox"> By owner only</label><label><input type="radio" name="kind" checked> Condo</label><label><input type="radio" name="kind"> House</label></div>
      <div class="actions"><button class="button primary">Preview request</button><button type="reset" class="button secondary">Reset</button></div>
      <output class="notice" hidden>Preview complete. Nothing was sent.</output>
    </form>
    <div class="actions">
      <a class="button" href="#move-in">Estimate costs</a>
      <button class="button danger" type="reset" form="sample">Clear example</button>
      <button class="button" disabled>Disabled</button>
      <a class="text-link" href="#rentals">Back to rentals</a>
    </div>
  </section>
  <section id="feedback">
    <h2>Feedback</h2>
    <p class="notice">Your request is in our inbox.</p>
    <p class="alert">Enter a phone number or email for a reply.</p>
    <div class="rent-table"><h3>No matching homes in the latest listings</h3><a class="text-link" href="/">Browse all Doral rentals</a></div>
  </section>
  <?php require __DIR__ . '/includes/costs.php'; ?>
</main>
<script>
  const form = document.querySelector('#sample');
  const result = form.querySelector('output');
  form.addEventListener('submit', event => {
    event.preventDefault();
    result.hidden = false;
  });
  form.addEventListener('reset', () => { result.hidden = true; });
</script>
</body>
</html>
