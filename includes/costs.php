<details class="rent-table costs" id="move-in">
  <summary><?= h(tr('Estimate prorated rent and move-in costs')) ?></summary>
  <p><?= h(tr('Enter the amounts from your quote. This estimate counts the move-in day through the last day of the month, using actual calendar days. Check your lease for a different formula or any advance rent due.')) ?></p>
  <div class="cost-fields">
    <label><?= h(tr('Monthly rent ($)')) ?><input type="number" min="0" step="0.01" name="rent" value="<?= h($median ?? '') ?>"></label>
    <label><?= h(tr('Move-in date')) ?><input type="date" name="start" value="<?= (new DateTimeImmutable('now', new DateTimeZone('America/New_York')))->format('Y-m-d') ?>"></label>
    <label><?= h(tr('Deposit ($)')) ?><input type="number" min="0" step="0.01" name="deposit" value="0"></label>
    <label><?= h(tr('Fees and advance rent ($)')) ?><input type="number" min="0" step="0.01" name="fees" value="0"></label>
  </div>
  <output aria-live="polite"></output>
  <noscript><?= h(tr('Multiply rent by the number of days remaining including move-in day, divide by days in the month, then add the deposit and other charges.')) ?></noscript>
</details>
