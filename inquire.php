<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/bridge.php';
require_once __DIR__ . '/includes/inbox.php';
require_once __DIR__ . '/includes/view.php';
owner_session();
$path = rtrim(explode('?', $_SERVER['REQUEST_URI'])[0], '/');
if ($path === '/inquire.php') {
    header('Location: /inquire', true, 301);
    exit;
}
$report = str_starts_with($path, '/report/');
$listing = null;
if ($path !== '/inquire') {
    try {
        $listing = $report ? (owner_rows($_GET['owner'])[0] ?? null) : fetch_listing_detail($bridge_dataset, $bridge_server_token, $_GET);
    } catch (Throwable $e) {
        http_response_code(503);
        exit('Please try again later.');
    }
    if (!$listing) {
        http_response_code(404);
        exit('Rental unavailable.');
    }
}
$prefill = '';
if ($path === '/inquire' && isset($_GET['community'])) {
    require_once __DIR__ . '/includes/communities.php';
    if (in_array($_GET['community'], array_column($doralCommunities, 'name'), true)) {
        $prefill = 'Please check availability at ' . $_GET['community'] . '. My budget and move date are ';
    }
}
$title = $report ? 'Report this rental' : ($listing ? 'Request a tour' : 'Request a rental shortlist');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        save_inquiry($listing, $report);
        $_SESSION['sent'] = $path;
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        header('Location: ' . $path, true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        http_response_code(503);
        $error = 'Unable to send. Please try again.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,follow"><title><?= $title ?> | Doral Rents</title>
<link rel="stylesheet" href="<?= h(asset_url('/styles.css')) ?>">
<?php if (!$report): ?><script src="<?= h(asset_url('/assets/contact.js')) ?>" defer></script><?php endif; ?>
</head>
<body><main class="owner-form">
<a href="/"><img class="brand-logo" src="/assets/images/doralrents-logo.webp" alt="Doral Rents"></a>
<h1><?= $title ?></h1>
<?php if ($listing): ?><a class="text-link" href="<?= h(listing_url($listing)) ?>"><?= h($listing['address']) ?></a><?php endif; ?>
<?php if (($_SESSION['sent'] ?? '') === $path): unset($_SESSION['sent']); ?>
<p role="status" <?= !$report ? 'data-lead-saved' : '' ?>><?= $report ? 'Thank you. Our team received the report.' : 'Your request is in our inbox. A Doral Rents agent will follow up.' ?></p>
<?php else: ?>
<?php if ($error): ?><p class="alert"><?= h($error) ?></p><?php endif; ?>
<form class="search-panel" method="post">
<?php csrf(); ?><input type="text" name="website" hidden autocomplete="off">
<?php if (!$report): ?>
<label>Your name<input name="name" autocomplete="name" required maxlength="100" value="<?= h($_POST['name'] ?? '') ?>"></label>
<span>Enter a phone number or email for a reply from Doral Rents.</span>
<div class="owner-fields">
<label>Phone<input type="tel" name="phone" autocomplete="tel" maxlength="25" value="<?= h($_POST['phone'] ?? '') ?>"></label>
<label>Email<input type="email" name="email" autocomplete="email" maxlength="254" value="<?= h($_POST['email'] ?? '') ?>"></label>
</div>
<?php endif; ?>
<label><?= $report ? 'What should we investigate?' : ($listing ? 'Preferred tour times and questions' : 'Budget, bedrooms and move-in date') ?>
<textarea rows="5" maxlength="2000" name="message" <?= $report ? 'required' : '' ?>><?= h($_POST['message'] ?? $prefill) ?></textarea></label>
<button><?= $report ? 'Send report' : 'Send request' ?></button>
</form>
<?php endif; ?>
<a href="/" class="text-link">Back to Doral rentals</a></main></body></html>
