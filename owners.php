<?php
require_once __DIR__ . '/includes/owners.php';
require_once __DIR__ . '/includes/communities.php';
owner_session();
require_once __DIR__ . '/includes/view.php';
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/owners.php') {
    $legacyAdmin = isset($_GET['review']);
    if ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'HEAD') {
        header('Location: ' . ($legacyAdmin ? '/admin/listings' : '/list-your-rental'), true, 301);
        exit;
    }
    if ($legacyAdmin) {
        header('Location: /admin/listings', true, 303);
        exit;
    }
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'submit') {
            $code = submit_owner(owner_payload($_POST, $doralCommunities), $_FILES['photo'] ?? [], (int) ($_POST['cover'] ?? 0));
            $_SESSION['notice'] = 'Your rental is live for 30 days. Save this private removal code now. You can use it below at any time.';
            $_SESSION['code'] = $code;
        } elseif ($action === 'remove') {
            $stmt = owner_db()->prepare('DELETE FROM rentals WHERE removal = ?');
            $stmt->execute([hash('sha256', trim((string) ($_POST['code'] ?? '')))]);
            if (!$stmt->rowCount()) throw new InvalidArgumentException('Check your removal code. The home may already be removed.');
            $_SESSION['notice'] = 'Your listing has been removed.';
        } else {
            throw new InvalidArgumentException('Reload the page and sign in if needed.');
        }
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        header('Location: /list-your-rental', true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Owner action failed: ' . $e->getMessage());
        http_response_code(503);
        $error = 'Service unavailable. Please try again later.';
    }
}
$remove = isset($_GET['remove']) || ($_POST['action'] ?? '') === 'remove';
$title = $remove ? 'Remove a rental' : 'List your rental';
$features = ['pets'=>'Pets allowed','garage'=>'Garage','furnished'=>'Fully furnished','pool'=>'Pool','parking'=>'Assigned parking'];
$previous = fn($key,$default='') => h(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
  <?php if (!$remove && !$error && !isset($_SESSION['notice'])) require __DIR__ . '/includes/analytics.php'; ?>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,follow">
<title><?= $title ?> | Doral Rents</title>
<?php design_system(); ?>
<link rel="stylesheet" href="<?= h(asset_url('/assets/owner-form.css')) ?>">
<link rel="stylesheet" href="<?= h(asset_url('/assets/select.css')) ?>">
<script src="<?= h(asset_url('/assets/owner-form.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/includes/icons.php'; ?>
<?php site_header('/'); ?>
  <a href="<?= $remove ? '/list-your-rental' : '/list-your-rental?remove' ?>"><?= $remove ? 'List your rental' : 'Remove a rental' ?></a>
</header>
<?php if (isset($_SESSION['notice'])): ?>
  <main class="single" role="status">
    <h1><?= isset($_SESSION['code']) ? 'Your rental is live' : 'Listing removed' ?></h1>
    <p class="notice"><?= h($_SESSION['notice']) ?></p>
    <?php if (isset($_SESSION['code'])): ?>
      <code><?= h($_SESSION['code']) ?></code>
      <button class="button primary" type="button" id="copy" hidden>Copy removal code</button>
    <?php endif; ?>
    <p><a href="/for-rent-by-owner-doral">Browse rentals by owner →</a></p>
  </main>
<?php unset($_SESSION['notice'], $_SESSION['code']); elseif ($remove): ?>
  <main class="single"><h1>Remove a rental</h1>
    <p>Enter the private code you received when you published your home.</p>
    <?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
    <form method="post"><?php csrf(); ?><label>Removal code<input name="code" required autocomplete="off"></label>
    <button class="button danger" name="action" value="remove">Remove my listing</button></form>
  </main>
<?php else: ?>
<main class="workspace">
  <aside>
    <h1>List your rental</h1>
    <nav aria-label="Listing progress" hidden>
      <?php foreach (['Property','Details','Photos & description','Review'] as $i=>$label): ?>
        <button type="button" disabled><span><?= $i+1 ?></span><strong><?= $label ?></strong></button>
      <?php endforeach; ?>
    </nav>
    <div class="note"><svg viewBox="0 0 32 36" aria-hidden="true"><path d="M16 2 30 7v8q0 12-14 19Q2 27 2 15V7Z M10 17l4 4 8-9"/></svg>Renters contact you directly. Your listing stays live for 30 days.</div>
  </aside>
  <form id="rental" method="post" enctype="multipart/form-data">
    <?php csrf(); ?>
    <?php if ($error): ?><p role="alert"><?= h($error) ?> Please reselect your photos before publishing.</p><?php endif; ?>
    <section>
      <h2 tabindex="-1">Tell us about your property</h2>
      <p>Start with the address and type of home.</p>
      <div class="street">
        <label>Street address
          <span class="pin"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10q0 5-8 13Q4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
          <input name="address" autocomplete="address-line1" required maxlength="140" placeholder="Enter street address" value="<?= $previous('address') ?>"></span>
        </label>
        <label>Unit (optional)<input name="unit" autocomplete="address-line2" maxlength="24" placeholder="Apt, Suite, etc." value="<?= $previous('unit') ?>"></label>
      </div>
      <div class="pair">
        <label>City<input value="Doral, FL" readonly></label>
        <label>Community<select name="community">
          <option value="">Select a community</option>
          <?php foreach ($doralCommunities as $c): ?><option <?= ($_POST['community'] ?? '') === $c['name'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
          <option value="">Other / none</option>
        </select></label>
      </div>
      <fieldset><legend>Property type</legend>
        <div class="types">
        <?php foreach (['apartment'=>'Apartment','condo'=>'Condo','townhome'=>'Townhouse','home'=>'House'] as $key=>$label): ?>
          <label><input type="radio" required name="type" value="<?= $key ?>" <?= ($_POST['type'] ?? '')===$key ? 'checked' : '' ?>>
            <svg viewBox="0 0 120 86" aria-hidden="true"><use href="/assets/homes.svg#<?= $key ?>"/></svg><?= $label ?>
          </label>
        <?php endforeach; ?>
        </div>
      </fieldset>
    </section>
    <section>
      <h2 tabindex="-1">Add the rental details</h2>
      <p>Enter your asking rent and the number renters can call or text.</p>
      <div class="pair">
        <?php foreach (['rent'=>['Monthly rent ($)',1,999999], 'size'=>['Sq ft (optional)',1,99999], 'beds'=>['Bedrooms (0 for studio)',0,20], 'baths'=>['Full baths',1,20], 'half'=>['Half baths',0,10]] as $key=>[$label,$min,$max]): ?>
          <label><?= $label ?><input type="number" name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" inputmode="numeric" <?= $key==='size' ? '' : 'required' ?> value="<?= $previous($key,$key==='half' ? '0':'') ?>"></label>
        <?php endforeach; ?>
        <label>Public US phone<input name="phone" type="tel" required maxlength="25" autocomplete="tel" placeholder="(305) 555-0100" value="<?= $previous('phone') ?>"></label>
      </div>
      <fieldset><legend>Features (optional)</legend><div class="checks">
        <?php foreach ($features as $key=>$label): ?><label><input type="checkbox" name="<?= $key ?>" <?= isset($_POST[$key]) ? 'checked' : '' ?>><?= $label ?></label><?php endforeach; ?>
      </div></fieldset>
    </section>
    <section>
      <h2 tabindex="-1">Photos &amp; description</h2>
      <p>Add up to <?= OWNER_PHOTOS ?> photos. Choose a cover for search results and arrange the gallery in the order you want.</p>
      <label class="upload">Add photos
        <small>JPG, PNG or WebP. We resize your photos before uploading.</small>
        <input name="photo[]" type="file" multiple accept="image/jpeg,image/png,image/webp" required>
      </label>
      <input type="hidden" name="cover" value="0">
      <p id="photo-status" role="status"></p>
      <div id="photo-list" class="photo-list"></div>
      <noscript>Choose one batch under 7 MB total and 2 MB per photo. The first photo will be the cover.</noscript>
      <label>Description<textarea name="description" rows="5" required maxlength="2000" placeholder="Include availability, lease length, deposits, fees and what makes the home special."><?= $previous('description') ?></textarea></label>
    </section>
    <section>
      <h2 tabindex="-1">Review your listing</h2>
      <p>Your home will be published immediately for 30 days. Renters will see your phone number.</p>
      <div id="preview" hidden>
        <img alt="Rental cover">
        <div class="preview-strip"></div>
        <strong></strong><h3></h3>
        <?php render_facts(['bed'=>'', 'bath'=>'', 'area'=>'']); ?>
        <p></p>
      </div>
      <label class="consent"><input type="checkbox" name="consent" value="yes" required>I own this rental, have permission to use these photos and agree to publish my address, phone number and listing details.</label>
    </section>
    <footer>
      <button class="button secondary" type="button" id="back" hidden>← Back</button>
      <button class="button primary" type="button" id="next" hidden>Continue <span aria-hidden="true">→</span></button>
      <button class="button primary" name="action" value="submit">Publish rental</button>
    </footer>
  </form>
</main>
<?php endif; ?>
</body></html>
