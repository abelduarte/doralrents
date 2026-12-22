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
            $code = submit_owner(owner_payload($_POST, $doralCommunities), $_FILES['photo'] ?? []);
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
$title = 'List your Doral rental';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,follow">
<title><?= $title ?> | Doral Rents</title>
<link rel="stylesheet" href="/styles.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="/"><img class="brand-logo" src="/assets/images/doralrents-logo.png" alt="Doral Rents"></a>
  <a class="text-link" href="/for-rent-by-owner-doral">By owner rentals</a>
</header>
<main class="owner-form">
<h1><?= $title ?></h1>
<?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if (isset($_SESSION['notice'])): ?>
  <section class="search-panel" role="status"><strong><?= h($_SESSION['notice']) ?></strong>
    <?php if (isset($_SESSION['code'])): ?><code><?= h($_SESSION['code']) ?></code><?php endif; ?>
  </section>
<?php unset($_SESSION['notice'], $_SESSION['code']); endif; ?>
  <p>Renters call or text you directly. Your listing goes live immediately and expires after 30 days. Save the removal code to take it down sooner.</p>
  <details id="remove"><summary class="text-link">Remove a rental</summary>
    <form class="search-panel" method="post"><?php csrf(); ?><label>Private removal code<input name="code" required></label><button name="action" value="remove">Remove my listing</button></form>
  </details>
  <form class="search-panel" method="post" enctype="multipart/form-data">
    <?php csrf(); ?>
    <label>Street address and unit in Doral, FL<input required name="address" maxlength="140" placeholder="Street and unit only"></label>
    <div class="owner-fields">
      <label>Community<select name="community"><option value="">Other / none</option><?php foreach ($doralCommunities as $c): ?><option><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
      <label>Property type<select name="type" required><option value="">Choose type</option><?php foreach (OWNER_TYPES as $key=>$type): ?><option value="<?= $key ?>"><?= $type ?></option><?php endforeach; ?></select></label>
      <?php foreach (['rent'=>['Monthly rent ($)',1,999999], 'size'=>['Sq ft (optional)',1,99999], 'beds'=>['Bedrooms (0 for studio)',0,20], 'baths'=>['Full baths',1,20], 'half'=>['Half baths',0,10]] as $key=>[$label,$min,$max]): ?>
        <label><?= $label ?><input type="number" name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" <?= $key==='size' ? '' : 'required' ?> <?= $key==='half' ? 'value="0"' : '' ?>></label>
      <?php endforeach; ?>
      <label>Public US phone for calls and texts<input name="phone" type="tel" required maxlength="25" autocomplete="tel"></label>
    </div>
    <div class="owner-fields">
      <?php foreach (['pets'=>'Pets allowed','garage'=>'Garage','furnished'=>'Fully furnished','pool'=>'Pool','parking'=>'Assigned parking'] as $key=>$label): ?>
        <label class="tick"><input type="checkbox" name="<?= $key ?>"><?= $label ?></label>
      <?php endforeach; ?>
    </div>
    <label>Description<textarea name="description" rows="5" required maxlength="2000" placeholder="Include availability, lease length, deposits and fees. Describe the home and its features."></textarea></label>
    <label>Cover photo (JPG, PNG or WebP under 2 MB, up to 16 MP)<input name="photo" type="file" accept="image/jpeg,image/png,image/webp" required></label>
    <label class="tick"><input type="checkbox" name="consent" value="yes" required>I own this rental, have permission to use this photo and agree to publish my address, phone number and listing details.</label>
    <button name="action" value="submit">Publish rental</button>
  </form>
</main>
</body></html>
