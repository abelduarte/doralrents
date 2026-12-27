<article class="listing-card"<?php if ($focused): ?>
  data-price="<?= (int) $listing['price'] ?>" data-type="<?= h(tr($listing['propertySubType'] ?? 'Rental')) ?>"
  data-beds="<?= h($listing['bedrooms'] ?? '') ?>" data-baths="<?= h($listing['fullBaths'] ?? '') ?>"
  data-area="<?= h($listing['areaLabel'] ?? '') ?>" data-garage="<?= (int) isset(listing_features($listing)['garage']) ?>"
  data-pool="<?= (int) in_array('Pool', $listing['amenities'] ?? [], true) ?>"
  data-parking="<?= (int) in_array('Assigned', $listing['parkingFeatures'] ?? [], true) ?>"<?php endif; ?>>
  <?php require __DIR__ . '/card-photos.php'; ?>
  <div class="listing-body">
    <div class="listing-topline">
      <strong><?= rental_price($listing) ?></strong>
      <span><?php echo h(tr($listing['propertySubType'] ?? 'Rental')); ?></span>
    </div>
    <a class="listing-title" href="<?= h($detailUrl) ?>"><?php echo h($address ?: 'Doral rental'); ?></a>
    <?php if (!empty($listing['community'])): ?>
      <div class="listing-community"><?php echo h($communityName); ?></div>
    <?php endif; ?>
    <?php property_facts($listing, $focused); ?>
    <?php foreach (listing_features($listing) as $feature): ?>
      <span class="amenity"><?= h(tr($feature)) ?></span>
    <?php endforeach; ?>
    <?php if ($focused): ?>
      <?php foreach (['parkingFeatures' => 'Parking', 'amenities' => 'Amenities'] as $field => $label): ?>
        <?php if (!empty($listing[$field])): ?><p class="features"><b><?= h(tr($label)) ?></b> · <?= h(implode(', ', array_map('tr', $listing[$field]))) ?></p><?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="card-actions">
      <a class="button secondary" href="<?= h($detailUrl) ?>"><?= h(tr('See details')) ?></a>
      <?php if (isset($listing['ownerPhone'])): ?>
        <a class="button" href="tel:<?= h($listing['ownerPhone']) ?>" data-owner><?= h(tr('Call owner')) ?></a>
      <?php else: ?><a class="button" href="<?= h($tourUrl) ?>"><?= h(tr('Request a tour')) ?></a><?php endif; ?>
  </div>
</article>
