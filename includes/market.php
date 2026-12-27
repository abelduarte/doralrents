<?php if ($reliable && $searchSnapshot['priced'] > 0): ?>
  <?php if (!$toolsEnabled): ?>
    <div class="market-snapshot" aria-label="<?= h(tr('Current rental search snapshot')) ?>">
      <?php if (!isset($pageData['market_summary'])): ?>
        <div><span class="snapshot-label"><?= h(tr('Displayed rent range')) ?></span>
          <strong><?= money($searchSnapshot['price_min']) ?>–<?= money($searchSnapshot['price_max']) ?></strong></div>
      <?php endif; ?>
      <?php if ($searchSnapshot['priced'] < 3): ?>
        <div><span class="snapshot-label"><?= $es ? 'Renta mensual desde' : 'Monthly asking rent from' ?></span>
          <strong><?= money($searchSnapshot['price_min']) ?></strong></div>
      <?php else: ?>
        <div><span class="snapshot-label"><?= h(tr('Median monthly asking rent')) ?></span>
          <strong><?= money($searchSnapshot['median']) ?></strong></div>
      <?php endif; ?>
      <?php if ($searchSnapshot['sized'] >= 3): ?>
        <div><span class="snapshot-label"><?= $es ? 'Mediana mensual por pie²' : 'Median monthly rent per sq ft' ?></span>
          <strong>$<?= number_format($searchSnapshot['per_sqft'], 2) ?></strong>
          <small><?= $searchSnapshot['sized'] ?> <?= $es ? 'con superficie indicada' : 'with area reported' ?></small></div>
      <?php endif; ?>
      <?php if ($searchSnapshot['bedrooms']): ?>
        <div><span class="snapshot-label"><?= h(tr('Bedroom mix')) ?></span>
          <strong><?= h(implode(', ', array_keys($searchSnapshot['bedrooms']))) ?> <?= h(tr('bd')) ?></strong></div>
      <?php endif; ?>
      <?php if (empty($pageData['community'])): ?>
        <?php
        $names = [];
        foreach ($listings as $row) {
            $name = rental_community_label($row['community'] ?? '', $doralCommunities);
            if ($name !== '') $names[$name] = ($names[$name] ?? 0) + 1;
        }
        arsort($names);
        ?>
        <?php if ($names): ?>
          <div><span class="snapshot-label"><?= h(tr('Communities appearing here')) ?></span>
            <strong><?= h(implode(', ', array_slice(array_keys($names), 0, 3))) ?></strong></div>
        <?php endif; ?>
      <?php elseif ($searchSnapshot['features']['parking']): ?>
        <div><span class="snapshot-label"><?= h(tr('Assigned parking listed')) ?></span>
          <strong><?= $searchSnapshot['features']['parking'] ?> / <?= $searchSnapshot['count'] ?></strong></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if (!$samples && (!empty($pageData['compare_beds']) || count($searchSnapshot['bedrooms']) > 1)): ?>
    <?php require __DIR__ . '/bed-summary.php'; ?>
  <?php endif; ?>
  <?php if ($samples): ?>
    <?php require __DIR__ . '/area-table.php'; ?>
  <?php else: ?>
    <?php require __DIR__ . '/comparison.php'; ?>
  <?php endif; ?>
<?php endif; ?>
