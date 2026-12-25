<?php if (!$idxError && $searchSnapshot['count'] > 0): ?>
  <?php if (!$toolsEnabled): ?>
  <div class="market-snapshot" aria-label="Current rental search snapshot">
    <div>
      <span class="snapshot-label">Current search snapshot</span>
      <strong><?php echo h($searchSnapshot['count']); ?> rentals shown</strong>
    </div>
    <?php if ($searchSnapshot['price_min'] && $searchSnapshot['price_max']): ?>
      <div>
        <span class="snapshot-label">Displayed rent range</span>
        <strong><?php echo h(money($searchSnapshot['price_min'])); ?>-<?php echo h(money($searchSnapshot['price_max'])); ?>/mo</strong>
      </div>
    <?php endif; ?>
    <div>
      <span class="snapshot-label">Bedroom mix</span>
      <strong><?php echo h(bed_summary($searchSnapshot['beds'])); ?></strong>
    </div>
    <?php if (!empty($searchSnapshot['communities'])): ?>
      <div>
        <span class="snapshot-label">Communities appearing here</span>
        <strong><?php echo h(implode(', ', $searchSnapshot['communities'])); ?></strong>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if (!empty($pageData['compare_beds'])) require __DIR__ . '/bed-summary.php'; ?>
  <?php if ($samples): ?>
    <?php require __DIR__ . '/area-table.php'; ?>
  <?php else: ?>
    <?php require __DIR__ . '/comparison.php'; ?>
  <?php endif; ?>
<?php endif; ?>
