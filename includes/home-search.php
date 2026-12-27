<section class="finder">
  <h1><?= h($pageData['h1']) ?></h1>
  <form method="get" action="<?= h($localPages['']['path']) ?>#listings" aria-label="<?= h(tr('Search Doral rentals')) ?>">
    <select aria-label="<?= h(tr('Community')) ?>" name="community">
      <option value=""><?= h(tr('Community')) ?></option>
      <?php foreach ($doralCommunities as $community): ?>
        <option value="<?= h($community['terms']) ?>" <?= $filters['community'] === $community['terms'] ? 'selected' : '' ?>><?= h($community['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input name="max_price" aria-label="<?= h(tr('Maximum monthly rent')) ?>" placeholder="<?= h(tr('$ Max rent')) ?>" inputmode="numeric" value="<?= h($filters['max_price']) ?>">
    <select name="beds" aria-label="<?= h(tr('Minimum bedrooms')) ?>">
      <option value=""><?= h(tr('Bedrooms')) ?></option>
      <?php foreach (range(1, 4) as $beds): ?>
        <option value="<?= $beds ?>" <?= (int)$filters['beds'] === $beds ? 'selected' : '' ?>><?= $beds ?><?= h(tr('+ beds')) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="button" aria-controls="extra" aria-expanded="<?= $ownerOnly || $filters['kind'] || $filters['min_price'] ? 'true' : 'false' ?>" hidden><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 7h5m4 0h11M2 17h11m4 0h5"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg><?= h(tr('More filters')) ?></button>
    <div id="extra">
        <select name="kind" aria-label="<?= h(tr('Rental type')) ?>">
          <option value=""><?= h(tr('Any rental type')) ?></option>
          <option value="apartment" <?= in_array($filters['kind'], ['apartment','condo'], true) ? 'selected' : '' ?>><?= h(tr('Apartment / condo')) ?></option>
          <option value="townhome" <?= $filters['kind'] === 'townhome' ? 'selected' : '' ?>><?= h(tr('Townhome')) ?></option>
          <option value="home" <?= $filters['kind'] === 'home' ? 'selected' : '' ?>><?= h(tr('House')) ?></option>
        </select>
        <input name="min_price" inputmode="numeric" value="<?= h($filters['min_price']) ?>" placeholder="<?= h(tr('$ Min rent')) ?>" aria-label="<?= h(tr('Minimum monthly rent')) ?>">
        <label><input type="checkbox" name="source" value="owner" <?= $ownerOnly ? 'checked' : '' ?>> <?= h(tr('By owner only')) ?></label>
    </div>
    <button class="button primary" type="submit"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg><?= h(tr('Search rentals')) ?></button>
  </form>
  <nav aria-label="<?= h(tr('Popular searches')) ?>">
    <a href="<?= h($localPages['doral-rentals-under-3000']['path']) ?>"><?= h(tr('Under $3,000')) ?></a>
    <a href="<?= h($localPages['pet-friendly-apartments-doral']['path']) ?>"><?= h(tr('Pet-friendly')) ?></a>
    <a href="<?= h($localPages['furnished-apartments-doral']['path']) ?>"><?= h(tr('Furnished')) ?></a>
    <a href="<?= h($localPages['for-rent-by-owner-doral']['path']) ?>"><?= h(tr('By owner')) ?></a>
  </nav>
</section>
