<details class="rent-table" <?= !empty($pageData['compare_beds']) ? 'open' : '' ?>>
  <summary><?= h(tr('Monthly asking rents by bedroom count')) ?></summary>
  <table>
    <thead><tr><th scope="col"><?= h(tr('Beds')) ?></th><th scope="col"><?= h(tr('Homes')) ?></th><th scope="col"><?= h(tr('Median')) ?></th><th scope="col"><?= h(tr('Garage')) ?></th><th scope="col"><?= h(tr('Pool')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($searchSnapshot['bedrooms'] as $beds => $group): ?>
      <tr>
        <th scope="row"><?= h($beds) ?></th><td><?= $group['count'] ?></td><td><?= money($group['median']) ?></td>
        <td><?= $group['garage'] ?></td><td><?= $group['pool'] ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p><?= h(tr('Based on the full sample below before filters. Garage and pool counts include only homes that mention those features. Confirm access and fees with each listing.')) ?></p>
</details>
