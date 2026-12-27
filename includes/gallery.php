<?php
$photos = array_values(array_unique(array_filter($listing['photos'] ?? [], 'is_string')));
if ($photo && !in_array($photo, $photos, true)) array_unshift($photos, $photo);
$count = count($photos);
$cover = array_search($photo, $photos, true) ?: 0;
$tiles = array_slice(array_merge([$cover], array_diff(array_keys($photos), [$cover])), 0, 5);
?>
<?php if (!$count): ?>
  <div class="detail-photo"><?= h(tr('Photos unavailable')) ?></div>
<?php else: ?>
  <div class="gallery" aria-label="<?= h(tr('Rental photos')) ?>" role="group">
    <div class="mosaic">
      <?php foreach ($tiles as $i=>$position): ?>
      <a href="<?= h($photos[$position]) ?>" data-photo="<?= $position ?>" aria-label="<?= h(sprintf(tr('Open photo %d of %d'), $position+1, $count)) ?>">
        <img src="<?= h($photos[$position]) ?>" alt="<?= h($address) ?> · <?= h(tr('photo')) ?> <?= $position+1 ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
      </a>
      <?php endforeach; ?>
    </div>
    <?php if ($count > 1): ?><button class="view-all" type="button" hidden><?= h(sprintf(tr('View all %d'), $count)) ?></button><?php endif; ?>
    <dialog aria-label="<?= h(tr('Rental photo gallery')) ?>" data-photos="<?= h(json_encode($photos, JSON_THROW_ON_ERROR)) ?>">
      <div class="viewer">
        <div class="viewer-top"><span aria-live="polite"></span><button type="button" aria-label="<?= h(tr('Close gallery')) ?>" autofocus>×</button></div>
        <div class="stage">
          <img alt="">
          <p hidden><?= h(tr('Photo unavailable')) ?></p>
          <?php if ($count > 1): ?>
            <button type="button" aria-label="<?= h(tr('Previous photo')) ?>" data-step="-1">‹</button>
            <button type="button" aria-label="<?= h(tr('Next photo')) ?>" data-step="1">›</button>
          <?php endif; ?>
        </div>
        <div class="filmstrip" aria-label="<?= h(tr('Select a photo')) ?>"></div>
      </div>
    </dialog>
  </div>
<?php endif; ?>
