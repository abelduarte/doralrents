<?php
// Group only the cards the visitor can inspect on this page.
$groups = [];
foreach ($listings as $row) {
    if (empty($row['price'])) {
        continue;
    }
    $bed = isset($row['bedrooms']) ? $row['bedrooms'] . ' bd' : 'Beds unspecified';
    $type = $row['propertySubType'] ?: 'Rental';
    $communityName = trim(explode(',', $row['community'] ?? '')[0]);
    $group = !empty($pageData['report']) ? $type : ($communityName ?: $type);
    $groups[$group . ' · ' . $bed][] = (float) $row['price'];
}
ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
?>
<?php if ($groups): ?>
<details class="rent-table" <?= !empty($pageData['report']) ? 'open' : '' ?>>
  <summary>Compare monthly rents · <?= h($pageData['community']['name'] ?? 'Doral') ?></summary>
  <table>
    <thead><tr><th scope="col"><?= !empty($pageData['report']) ? 'Type' : 'Community' ?> &amp; beds</th><th scope="col">Homes</th><th scope="col">Asking rent</th></tr></thead>
    <tbody>
      <?php foreach ($groups as $label => $prices): ?>
        <tr>
          <th scope="row"><?= h($label) ?></th>
          <td><?= count($prices) ?></td>
          <td><?= money(min($prices)) ?><?= min($prices) !== max($prices) ? ' – ' . money(max($prices)) : '' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p><?= $ownerOnly ? 'This sample covers owner listings.' : 'This sample includes matching owner listings and up to ' . $sampleLimit . ' rentals from Duarte Realty Group.' ?> Ranges use advertised monthly rent before fees and concessions. They do not represent signed leases or a citywide average.</p>
  <?php if (empty($pageData['report'])): ?><a class="text-link" href="/doral-rent-report">Compare Doral rents by property type</a><?php endif; ?>
  <?php if (!empty($pageData['report'])): ?>
    <p>Cite <a class="text-link" href="<?= h($canonicalUrl) ?>">Doral Rents, Doral Rent Report</a>, accessed <?= $checked->format('F j, Y') ?>. Include the sample size (<?= count($listings) ?> listings) and date because availability changes.</p>
  <?php endif; ?>
</details>
<?php endif; ?>
