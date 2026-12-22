<?php
$photos = array_values(array_unique(array_filter($listing['photos'] ?? [], 'is_string')));
if ($photo && !in_array($photo, $photos, true)) array_unshift($photos, $photo);
$count = count($photos);
$cover = array_search($photo, $photos, true) ?: 0;
$tiles = array_slice(array_merge([$cover], array_diff(array_keys($photos), [$cover])), 0, 5);
?>
<?php if (!$count): ?>
  <div class="detail-photo">Photos unavailable</div>
<?php else: ?>
  <div class="gallery" aria-label="Rental photos" role="group">
    <div class="mosaic">
      <?php foreach ($tiles as $i=>$position): ?>
      <a href="<?= h($photos[$position]) ?>" data-photo="<?= $position ?>" aria-label="Open photo <?= $position+1 ?> of <?= $count ?>">
        <img src="<?= h($photos[$position]) ?>" alt="<?= h($address) ?> · photo <?= $position+1 ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
      </a>
      <?php endforeach; ?>
    </div>
    <?php if ($count > 1): ?><button class="view-all" type="button" hidden>View all <?= $count ?></button><?php endif; ?>
    <dialog aria-label="Rental photo gallery" data-photos="<?= h(json_encode($photos, JSON_THROW_ON_ERROR)) ?>">
      <div class="viewer">
        <div class="viewer-top"><span aria-live="polite"></span><button type="button" aria-label="Close gallery" autofocus>×</button></div>
        <div class="stage">
          <img alt="">
          <p hidden>Photo unavailable</p>
          <?php if ($count > 1): ?>
            <button type="button" aria-label="Previous photo" data-step="-1">‹</button>
            <button type="button" aria-label="Next photo" data-step="1">›</button>
          <?php endif; ?>
        </div>
        <div class="filmstrip" aria-label="Select a photo"></div>
      </div>
    </dialog>
  </div>
<?php endif; ?>
