<section class="finder">
  <h1><?= h($pageData['h1']) ?></h1>
  <form method="get" action="/#listings" aria-label="Search Doral rentals">
    <select aria-label="Community" name="community">
      <option value="">Community</option>
      <?php foreach ($doralCommunities as $community): ?>
        <option value="<?= h($community['terms']) ?>" <?= $filters['community'] === $community['terms'] ? 'selected' : '' ?>><?= h($community['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input name="max_price" aria-label="Maximum monthly rent" placeholder="$ Max rent" inputmode="numeric" value="<?= h($filters['max_price']) ?>">
    <select name="beds" aria-label="Minimum bedrooms">
      <option value="">Bedrooms</option>
      <?php foreach (range(1, 4) as $beds): ?>
        <option value="<?= $beds ?>" <?= (int)$filters['beds'] === $beds ? 'selected' : '' ?>><?= $beds ?>+ beds</option>
      <?php endforeach; ?>
    </select>
    <button type="button" aria-controls="extra" aria-expanded="<?= $ownerOnly || $filters['kind'] || $filters['min_price'] ? 'true' : 'false' ?>" hidden><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 7h5m4 0h11M2 17h11m4 0h5"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg>More filters</button>
    <div id="extra">
        <select name="kind" aria-label="Rental type">
          <option value="">Any rental type</option>
          <option value="apartment" <?= in_array($filters['kind'], ['apartment','condo'], true) ? 'selected' : '' ?>>Apartment / condo</option>
          <option value="townhome" <?= $filters['kind'] === 'townhome' ? 'selected' : '' ?>>Townhome</option>
          <option value="home" <?= $filters['kind'] === 'home' ? 'selected' : '' ?>>House</option>
        </select>
        <input name="min_price" inputmode="numeric" value="<?= h($filters['min_price']) ?>" placeholder="$ Min rent" aria-label="Minimum monthly rent">
        <label><input type="checkbox" name="source" value="owner" <?= $ownerOnly ? 'checked' : '' ?>> By owner only</label>
    </div>
    <button type="submit"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>Search rentals</button>
  </form>
  <nav aria-label="Popular searches">
    <a href="/doral-rentals-under-3000">Under $3,000</a>
    <a href="/pet-friendly-apartments-doral">Pet-friendly</a>
    <a href="/furnished-apartments-doral">Furnished</a>
    <a href="/for-rent-by-owner-doral">By owner</a>
  </nav>
</section>
