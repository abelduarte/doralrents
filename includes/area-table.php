<?php
$metrics = [];
foreach ($samples as $area => $rows) {
    $summary = asking_statistics($rows);
    $metrics[$area] = [
        'count'=>$summary['count'],
        'median'=>$summary['priced'] ? money($summary['median']) : '—',
        'min'=>$summary['priced'] ? money($summary['price_min']) : '—',
        'max'=>$summary['priced'] ? money($summary['price_max']) : '—',
    ] + $summary['features'];
}
?>
<div class="rent-table area-compare">
  <h2><?= h(tr('Downtown and Midtown at a glance')) ?></h2>
  <p><?= h(tr('Each column covers up to')) ?> <?= $sampleLimit ?> <?= h(tr('recently updated listings with photos. Downtown includes Urbana and Canarias. We use the community names supplied by the listing agents. The filters below update the figures and the cards together.')) ?></p>
  <table>
    <thead><tr><th scope="col"><?= h(tr('Current sample')) ?></th>
      <?php foreach ($pageData['areas'] as $areaKey): ?>
        <th scope="col"><a class="text-link" href="<?= h($localPages[$areaKey]['path']) ?>"><?= h($localPages[$areaKey]['community']['name']) ?></a></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach (['count' => 'Homes', 'median' => 'Median rent', 'min' => 'Lowest rent', 'max' => 'Highest rent', 'garage' => 'Garage listed', 'pool' => 'Pool listed', 'parking' => 'Assigned parking listed'] as $stat => $label): ?>
        <tr><th scope="row"><?= h(tr($label)) ?></th>
          <?php foreach ($metrics as $area => $figures): ?>
            <td data-area="<?= h($area) ?>" data-stat="<?= $stat ?>"><?= $figures[$stat] ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p><?= h(tr('Monthly asking rents exclude fees. Feature counts include only explicit mentions. Confirm access and fees with the building.')) ?></p>
  <p><?= h(tr('Plan a test trip with the')) ?> <a href="https://www.cityofdoral.com/Departments/Public-Works-Department/Doral-Trolley"><?= h(tr('city trolley tracker')) ?></a><?= h(tr('. Compare')) ?> <a href="https://downtowndoral.com/directory/shopping/"><?= h(tr('Downtown shops')) ?></a> <?= h(tr('with the location of the')) ?> <a href="https://www.midtowndoral.org/"><?= h(tr('Midtown condo buildings')) ?></a>.</p>
</div>
