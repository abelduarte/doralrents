<?php
$photos = array_values(array_unique(array_filter(array_merge([$photo], $listing['photos'] ?? []),
    static fn($url) => is_string($url) && $url !== '')));
?>
<div class="card-media" data-photos="<?= h(json_encode($photos, JSON_UNESCAPED_SLASHES)) ?>" data-rent="<?= (int) ($listing['price'] ?? 0) ?>">
  <a class="photo-wrap" href="<?= h($detailUrl) ?>" aria-label="<?= h($address) ?>">
    <span <?= $photos ? 'hidden' : '' ?>><?= h(tr('Photos unavailable')) ?></span>
    <?php if ($photos && !$cardIndex): ?>
      <img src="<?= h($photos[0]) ?>" alt="<?= h($address) ?>" fetchpriority="high">
    <?php elseif ($photos): ?>
      <noscript><img src="<?= h($photos[0]) ?>" alt="<?= h($address) ?>" loading="lazy"></noscript>
    <?php endif; ?>
  </a>
  <?php if (isset($listing['areaLabel']) || isset($listing['ownerPhone'])): ?>
  <div class="photo-labels">
    <?php if (isset($listing['areaLabel'])): ?><strong class="area-label"><?= h($listing['areaLabel']) ?></strong><?php endif; ?>
    <?php if (isset($listing['ownerPhone'])): ?><strong class="area-label"><?= h(tr('For rent by owner')) ?></strong><?php endif; ?>
  </div>
  <?php endif; ?>
  <button type="button" class="save" aria-label="<?= h(tr('Save')) ?> <?= h($address) ?>" aria-pressed="false" hidden><svg aria-hidden="true" viewBox="0 0 24 24"><use href="#heart"/></svg></button>
  <?php if (count($photos) > 1): ?>
    <button type="button" data-direction="-1" aria-label="<?= h(tr('Previous photo')) ?>" hidden>‹</button>
    <button type="button" data-direction="1" aria-label="<?= h(tr('Next photo')) ?>" hidden>›</button>
    <span class="position" aria-live="polite" hidden></span>
  <?php endif; ?>
</div>
