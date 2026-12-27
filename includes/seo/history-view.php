<?php
$months = monthly_rents($history);
$monthly = count($months) >= 2;
$observations = $monthly ? $months : array_slice(array_filter($history, fn($r) => $r['sample_size'] >= 3), 0, 7);
if (!$observations) return;
$latest = reset($observations);
$peak = max(array_column($observations, 'median'));
?>
<details class="rent-table rent-history" <?= !empty($pageData['report']) || !$reliable || !$listings ? 'open' : '' ?>>
  <summary>
    <?= $es ? 'Historial de rentas anunciadas' : 'Asking rent history' ?>
    · <?= money($latest['median']) ?> <?= $es ? 'el' : 'on' ?>
    <time datetime="<?= h($latest['day']) ?>"><?= h($latest['day']) ?></time>
  </summary>
  <p><?= $es
      ? 'Mediana mensual de los anuncios de esta búsqueda en cada fecha. La selección puede cambiar. No representa contratos firmados ni todas las viviendas de la zona.'
      : 'Median monthly asking rent for this search on each date. The mix of listings can change. These samples cover neither signed leases nor every home in the area.' ?></p>
  <table>
    <caption><?= $monthly
        ? ($es ? 'Última muestra de cada mes con al menos 3 anuncios' : 'Last sample each month with at least 3 listings')
        : ($es ? 'Muestras recientes con al menos 3 anuncios' : 'Recent samples with at least 3 listings') ?></caption>
    <thead><tr>
      <th scope="col"><?= $es ? 'Fecha' : 'Date' ?></th>
      <th scope="col"><?= $es ? 'Anuncios' : 'Listings' ?></th>
      <th scope="col"><?= h(tr('Median')) ?></th>
      <th scope="col"><?= $es ? 'Rango' : 'Range' ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($observations as $point): ?>
        <tr>
          <th scope="row"><time datetime="<?= h($point['day']) ?>"><?= h($point['day']) ?></time></th>
          <td><?= (int)$point['sample_size'] ?></td>
          <td><meter aria-hidden="true" min="0" max="<?= h($peak) ?>" value="<?= h($point['median']) ?>"></meter> <?= money($point['median']) ?></td>
          <td><?= money($point['minimum']) ?>–<wbr><?= money($point['maximum']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</details>
