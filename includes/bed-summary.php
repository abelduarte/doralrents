<?php
$byBeds = [];
foreach ($listings as $home) {
    if (!empty($home['price'])) $byBeds[$home['bedrooms'] ?? '—'][] = $home;
}
ksort($byBeds, SORT_NATURAL);
?>
<div class="rent-table">
  <h3>Monthly asking rents by bedroom count</h3>
  <table>
    <thead><tr><th scope="col">Beds</th><th scope="col">Homes</th><th scope="col">Median</th><th scope="col">Garage</th><th scope="col">Pool</th></tr></thead>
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
  <p>Based on the full sample below before filters. Garage and pool counts include only homes that mention those features. Confirm access and fees with each listing.</p>
</div>
