<?php
require_once __DIR__ . '/includes/inbox.php';
require_once __DIR__ . '/includes/bridge.php';
require_once __DIR__ . '/includes/view.php';
function stamp($time) { return date('M j, Y · g:i a', $time); }
date_default_timezone_set('America/New_York');
owner_session();
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('Referrer-Policy: no-referrer');
$path = rtrim(explode('?', $_SERVER['REQUEST_URI'])[0], '/');
if ($path === '/admin.php') {
    header('Location: /admin', true, 301);
    exit;
}
$listings = $path === '/admin/listings';
$staff = staff_signed_in();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = field('action', 16, true);
        if ($action === 'login') {
            $key = trim((string) @file_get_contents(owner_directory() . '/review.key'));
            if (!$key || !hash_equals($key, field('key', 100))) {
                http_response_code(403);
                throw new InvalidArgumentException('Check your staff key.');
            }
            session_regenerate_id(true);
            $_SESSION['review'] = time() + 3600;
        } elseif ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            $path = '/admin';
        } elseif ($staff) {
            $_SESSION['staff_notice'] = staff_action($action);
        } else {
            throw new InvalidArgumentException('Please sign in again.');
        }
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        header('Location: ' . $path, true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
if ($staff) {
    $db = inbox();
    $reports = [];
    foreach ($db->query('SELECT * FROM reports WHERE rental IN (SELECT id FROM rentals WHERE expires > unixepoch()) ORDER BY created DESC') as $r) {
        $reports[$r['rental']][] = $r;
    }
    $homes = owner_rows(null, true);
    $live = count(array_filter(array_column($homes, 'published')));
    $new = (int)$db->query("SELECT COUNT(*) FROM leads WHERE stage='New'")->fetchColumn();
    $filters = $listings ? ['Live','Reported','Hidden'] : LEAD_STAGES;
    $filter = in_array($_GET['filter'] ?? '', $filters, true) ? $_GET['filter'] : '';
    $q = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q'] ?? ''),0,100) : '';
    $items = $listings ? $homes : $db->query('SELECT * FROM leads ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    $items = array_values(array_filter($items, function($row) use ($q,$filter,$listings,$reports) {
        $stage = $listings ? ($row['published'] ? 'Live' : 'Hidden') : $row['stage'];
        if ($filter === 'Reported' ? empty($reports[$row['query']['owner']]) : ($filter && $filter !== $stage)) return false;
        $keys = $listings ? ['address','community','ownerPhone'] : ['name','phone','email','address','message','notes'];
        return !$q || stripos(implode(' ',array_intersect_key($row,array_flip($keys))),$q) !== false;
    }));
    $pages = max(1, (int)ceil(count($items)/20));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff | Doral Rents</title><meta name="robots" content="noindex,nofollow">
<?php design_system(); ?>
<link rel="stylesheet" href="<?= h(asset_url('/assets/admin.css')) ?>">
<link rel="stylesheet" href="<?= h(asset_url('/assets/select.css')) ?>"></head><body class="staff">
<?php require __DIR__ . '/includes/icons.php'; ?>
<?php site_header('/'); ?>
<?php if ($staff): ?><form method="post"><?php csrf(); ?><button class="button secondary" name="action" value="logout">Sign out</button></form><?php endif; ?>
</header>
<main>
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if (!$staff): ?>
<form class="login" method="post"><?php csrf(); ?><h1>Staff sign in</h1>
<p>Manage rental inquiries and owner listings.</p>
<label>Staff key<input type="password" name="key" autocomplete="current-password" required></label>
<button class="button" name="action" value="login">Sign in</button></form>
<?php else: ?>
<nav><a <?= !$listings ? 'aria-current="page"' : '' ?> href="/admin">Leads <b><?= $new ?> new</b></a>
<a <?= $listings ? 'aria-current="page"' : '' ?> href="/admin/listings">Owner listings <b><?= count($reports) ?> reported</b></a>
<a href="/design-system">Design system</a></nav>
<?php if (isset($_SESSION['staff_notice'])): ?><p role="status"><?= h($_SESSION['staff_notice']) ?></p><?php unset($_SESSION['staff_notice']); endif; ?>
<h1><?= $listings ? 'Owner listings' : 'Lead inbox' ?></h1>
<p><?= $listings ? "$live live · " . (count($homes)-$live) . ' hidden · Listings expire 30 days after posting.' : 'Shortlist and tour requests from Doral Rents. Times shown in Miami time.' ?></p>
<form class="tools" method="get"><input name="q" aria-label="Search" placeholder="<?= $listings ? 'Address, community or phone' : 'Name, phone, email or property' ?>" value="<?= h($q) ?>">
<select name="filter" aria-label="Status"><option value="">All statuses</option>
<?php foreach ($filters as $v): ?><option <?= $filter === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<button class="button">Search</button><a href="<?= h($path) ?>">Reset</a></form>
<?php if (!$items): ?><article><h2><?= $q || $filter ? 'No matches' : ($listings ? 'No current owner listings' : 'No inquiries yet') ?></h2>
<p><?= $q || $filter ? 'Try another search or clear the filters.' : ($listings ? 'New owner rentals will appear here as soon as they publish.' : 'New requests will appear here with contact information and the property requested.') ?></p></article><?php endif; ?>
<?php foreach (array_slice($items, ($page-1)*20, 20) as $row): ?>
<article>
<?php if ($listings): $id=$row['query']['owner']; ?>
<div class="home">
<div><img loading="lazy" src="<?= h($row['photo']) ?>?review" alt="Rental cover">
<?php if (count($row['photos']) > 1): ?>
<details><summary>Review <?= count($row['photos']) ?> photos</summary>
<?php foreach ($row['photos'] as $i=>$src): ?>
<a href="<?= h($src) ?>?review" target="_blank" rel="noopener"><img loading="lazy" src="<?= h($src) ?>?review" alt="Photo <?= $i+1 ?>"></a>
<?php endforeach; ?></details>
<?php endif; ?></div>
<div>
<span class="tag"><?= $row['published'] ? 'Live' : 'Hidden' ?></span> Expires <?= stamp($row['expires']) ?>
<h2><?= h($row['address']) ?></h2>
<strong><?= rental_price($row) ?></strong> · <?= h($row['propertySubType']) ?>
<?php property_facts($row); ?>
<p><?= h($row['remarks']) ?></p>
<div class="links"><a href="tel:<?= h($row['ownerPhone']) ?>"><?= h($row['ownerPhone']) ?></a>
<?php if ($row['published']): ?><a href="<?= h(listing_url($row)) ?>">View listing ↗</a><?php endif; ?></div>
</div></div>
<form method="post"><?php csrf(); ?><input type="hidden" name="id" value="<?= $id ?>">
<?php foreach ($reports[$id] ?? [] as $report): ?><p class="flag">Reported <?= stamp($report['created']) ?> · <?= h($report['message']) ?></p><?php endforeach; ?>
<div class="actions">
<?php if ($row['reviewed']): ?>
<button class="button" name="action" value="block_search">Disable search indexing</button>
<?php elseif (owner_search_ready($row) && !isset($reports[$id])): ?>
<p>Confirm permission to publish, original photos, accurate details and a unique description before allowing indexing.</p>
<button class="button" name="action" value="allow_search">Allow search indexing</button>
<?php else: ?>
<p>Indexing off. Review requires an active listing, no open reports, two photos and a description of at least 25 words.</p>
<?php endif; ?>
<button class="button" name="action" value="<?= $row['published'] ? 'hide' : 'restore' ?>"><?= $row['published'] ? 'Hide listing' : 'Restore listing' ?></button>
<?php if (isset($reports[$id])): ?><button class="button secondary" name="action" value="resolve">Clear reports</button><?php endif; ?>
<details><summary>Remove</summary><button class="button danger" name="action" value="delete">Permanently delete listing</button></details>
</div></form>
<?php else: ?>
<span class="tag"><?= h($row['stage']) ?></span> <?= stamp($row['created']) ?>
<h2><?= h($row['name']) ?></h2>
<div class="links">
<?php if ($row['phone']): ?><a href="tel:<?= h($row['phone']) ?>"><?= h($row['phone']) ?></a><a href="sms:<?= h($row['phone']) ?>">Text</a><?php endif; ?>
<?php if ($row['email']): ?><a href="mailto:<?= h($row['email']) ?>"><?= h($row['email']) ?></a><?php endif; ?>
</div>
<p><strong><?= $row['path'] ? '<a href="'.h($row['path']).'">'.h($row['address']).' ↗</a>' : 'Rental shortlist' ?></strong></p>
<p><?= h($row['message']) ?></p>
<form method="post"><?php csrf(); ?><input type="hidden" name="id" value="<?= $row['id'] ?>">
<div class="actions">
<label>Status<select name="stage"><?php foreach (LEAD_STAGES as $v): ?><option <?= $row['stage']===$v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
<label class="notes">Private notes<textarea rows="2" name="notes" maxlength="4000"><?= h($row['notes']) ?></textarea></label>
<button class="button" name="action" value="save">Save</button>
<details><summary>Delete</summary><button class="button danger" name="action" value="erase">Permanently delete lead</button></details>
</div></form>
<?php endif; ?></article>
<?php endforeach; ?>
<?php if ($pages>1): ?><div class="links"><?php foreach ([$page-1=>'Previous',$page+1=>'Next'] as $n=>$label): if ($n<1 || $n>$pages) continue; ?>
<a href="?<?= h(http_build_query(['page'=>$n,'q'=>$q,'filter'=>$filter])) ?>"><?= $label ?></a><?php endforeach; ?>Page <?= $page ?> of <?= $pages ?></div><?php endif; ?>
<?php endif; ?>
</main></body></html>
