<?php
$byBeds = [];
foreach ($listings as $unit) {
    if (!empty($unit['price'])) $byBeds[$unit['bedrooms'] ?? '—'][] = $unit;
}
ksort($byBeds, SORT_NATURAL);
?>
<div class="rent-table">
  <h3><?= h(tr('Monthly asking rents by bedroom count')) ?></h3>
  <table>
    <thead><tr><th scope="col"><?= h(tr('Beds')) ?></th><th scope="col"><?= h(tr('Homes')) ?></th><th scope="col"><?= h(tr('Median')) ?></th><th scope="col"><?= h(tr('Garage')) ?></th><th scope="col"><?= h(tr('Pool')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($byBeds as $beds => $homes): ?>
      <tr>
        <th scope="row"><?= h($beds) ?></th><td><?= count($homes) ?></td><td><?= money(rent_median($homes)) ?></td>
        <td><?= count(array_filter($homes, fn($r) => isset(listing_features($r)['garage']))) ?></td>
        <td><?= count(array_filter($homes, fn($r) => in_array('Pool', $r['amenities'] ?? [], true))) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p><?= h(tr('Based on the full sample below before filters. Garage and pool counts include only homes that mention those features. Confirm access and fees with each listing.')) ?></p>
</div>
