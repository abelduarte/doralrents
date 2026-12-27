<?php
// Group only the cards the visitor can inspect on this page.
$groups = [];
foreach ($listings as $row) {
    if (empty($row['price'])) {
        continue;
    }
    $bed = isset($row['bedrooms']) ? $row['bedrooms'] . ' ' . tr('bd') : tr('Beds unspecified');
    $type = tr($row['propertySubType'] ?: 'Rental');
    $communityName = trim(explode(',', $row['community'] ?? '')[0]);
    $group = !empty($pageData['report']) ? $type : ($communityName ?: $type);
    $groups[$group . ' · ' . $bed][] = (float) $row['price'];
}
ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
?>
<?php if ($groups): ?>
<details class="rent-table" <?= !empty($pageData['report']) ? 'open' : '' ?>>
  <summary><?= h(tr('Compare monthly rents ·')) ?> <?= h($pageData['community']['name'] ?? 'Doral') ?></summary>
  <table>
    <thead><tr><th scope="col"><?= !empty($pageData['report']) ? tr('Type') : tr('Community') ?> <?= h(tr('& beds')) ?></th><th scope="col"><?= h(tr('Homes')) ?></th><th scope="col"><?= h(tr('Asking rent')) ?></th></tr></thead>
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
  <p><?= $ownerOnly ? tr('This sample covers owner listings.') : tr('This sample includes matching owner listings and up to ') . $sampleLimit . tr(' rentals from Duarte Realty Group.') ?> <?= h(tr('Ranges use advertised monthly rent before fees and concessions. They do not represent signed leases or a citywide average.')) ?></p>
  <?php if (empty($pageData['report'])): ?><a class="text-link" href="<?= h($localPages['doral-rent-report']['path']) ?>"><?= h(tr('Compare Doral rents by property type')) ?></a><?php endif; ?>
  <?php if (!empty($pageData['report'])): ?>
    <p><?= h(tr('Cite')) ?> <a class="text-link" href="<?= h($canonicalUrl) ?>"><?= h(tr('Doral Rents, Doral Rent Report')) ?></a><?= h(tr(', accessed')) ?> <?= $checked->format($es ? 'd/m/Y' : 'F j, Y') ?><?= h(tr('. Include the sample size (')) ?><?= count($listings) ?> <?= h(tr('listings) and date because availability changes.')) ?></p>
  <?php endif; ?>
</details>
<?php endif; ?>
