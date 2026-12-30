<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/bridge.php';
require_once __DIR__ . '/includes/inbox.php';
require_once __DIR__ . '/includes/view.php';

$es = spanish_request();
$homeUrl = $es ? '/es' : '/';
owner_session(tr('Session expired. Reload the form and try again.'));
$path = rtrim(explode('?', $_SERVER['REQUEST_URI'])[0], '/');
if ($path === '/inquire.php') {
    header('Location: /inquire', true, 301);
    exit;
}
$report = str_starts_with($path, report_prefix($es) . '/');
$listing = null;
$prefill = '';
$error = '';
$unavailable = false;
$switchUrl = inquiry_url(!$es);
if ($path !== inquiry_url($es)) {
    try {
        $listing = $report ? (owner_rows($_GET['owner'])[0] ?? null) : fetch_listing_detail($bridge_dataset, $bridge_server_token, $_GET);
        if (!$listing) {
            http_response_code(404);
            $error = tr('Rental unavailable.');
        } else {
            $switchUrl = $report ? report_prefix(!$es) . '/' . $listing['query']['owner'] : inquiry_url(!$es, $listing);
        }
    } catch (Throwable $e) {
        http_response_code(503);
        $error = tr('Please try again later.');
    }
    $unavailable = !$listing;
} elseif (isset($_GET['community'])) {
    require_once __DIR__ . '/includes/communities.php';
    if (in_array($_GET['community'], array_column($doralCommunities, 'name'), true)) {
        $switchUrl .= '?community=' . rawurlencode($_GET['community']);
        $prefill = sprintf($es
            ? 'Quisiera saber qué hay disponible en %s. Mi presupuesto y fecha de mudanza son '
            : 'Please check availability at %s. My budget and move date are ', $_GET['community']);
    }
}
$title = $report ? tr('Report this rental') : ($path === inquiry_url($es) ? tr('Request a rental shortlist') : tr('Request a tour'));
if (!$unavailable && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        save_inquiry($listing, $report);
        $_SESSION['sent'] = $path;
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        header('Location: ' . $path, true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = tr($e->getMessage());
    } catch (Throwable $e) {
        http_response_code(503);
        $error = tr('Unable to send. Please try again.');
    }
}
$sent = ($_SESSION['sent'] ?? '') === $path;
if ($sent) unset($_SESSION['sent']);
if (!$report && !$unavailable && !$error) {
    $analyticsNonce = base64_encode(random_bytes(18));
    form_security_policy($analyticsNonce);
}
?>
<!doctype html>
<html lang="<?= $es ? 'es' : 'en' ?>">
<head>
  <meta charset="utf-8">
  <?php if (isset($analyticsNonce)) require __DIR__ . '/includes/analytics.php'; ?>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,follow">
  <title><?= h($title) ?> | Doral Rents</title>
  <?php design_system(); ?>
  <link rel="stylesheet" href="<?= h(asset_url('/styles.css')) ?>">
  <?php if (!$report): ?><script src="<?= h(asset_url('/assets/contact.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
  <?php site_header($homeUrl); ?>
    <?php if (!$unavailable && !$sent): ?>
      <a class="locale-switch" lang="<?= $es ? 'en' : 'es' ?>" href="<?= h($switchUrl) ?>"><?= $es ? 'English' : 'Español' ?></a>
    <?php endif; ?>
  </header>
<main class="owner-form">
  <h1><?= h($title) ?></h1>
  <?php if ($listing): ?><a class="text-link" href="<?= h(listing_url($listing, $es)) ?>"><?= h($listing['address']) ?></a><?php endif; ?>
  <?php if ($error): ?><p role="alert" class="alert"><?= h($error) ?></p><?php endif; ?>
  <?php if ($sent): ?>
    <p role="status" <?= !$report ? 'data-lead-saved' : '' ?>><?= h($report ? tr('Thank you. Our team received the report.') : tr('Your request is in our inbox. A Doral Rents agent will follow up.')) ?></p>
  <?php elseif (!$unavailable): ?>
    <form class="search-panel" method="post">
      <?php csrf(); ?><input type="text" name="website" hidden autocomplete="off">
      <?php if (!$report): ?>
        <label><?= h(tr('Your name')) ?><input name="name" autocomplete="name" required maxlength="100" value="<?= h($_POST['name'] ?? '') ?>"></label>
        <span><?= h(tr('Enter a phone number or email for a reply from Doral Rents.')) ?></span>
        <div class="owner-fields">
          <label><?= h(tr('Phone')) ?><input type="tel" name="phone" autocomplete="tel" maxlength="25" value="<?= h($_POST['phone'] ?? '') ?>"></label>
          <label><?= h(tr('Email')) ?><input type="email" name="email" autocomplete="email" maxlength="254" value="<?= h($_POST['email'] ?? '') ?>"></label>
        </div>
      <?php endif; ?>
      <label><?= h($report ? tr('What should we investigate?') : ($listing ? tr('Preferred tour times and questions') : tr('Budget, bedrooms and move-in date'))) ?>
        <textarea rows="5" maxlength="2000" name="message" <?= $report ? 'required' : '' ?>><?= h($_POST['message'] ?? $prefill) ?></textarea>
      </label>
      <button class="button primary"><?= h($report ? tr('Send report') : tr('Send request')) ?></button>
    </form>
  <?php endif; ?>
  <a href="<?= $homeUrl ?>" class="text-link"><?= h(tr('Back to Doral rentals')) ?></a>
</main>
</body>
</html>
