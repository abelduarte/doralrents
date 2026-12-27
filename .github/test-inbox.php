<?php
require __DIR__ . '/../includes/inbox.php';
require __DIR__ . '/../includes/bridge.php';
require_once __DIR__ . '/../includes/routes.php';

function verify($test) {
    if (!$test) throw new RuntimeException('Inbox test failed');
}

$_SESSION = [];
verify(!staff_signed_in());
$_SESSION['review'] = time() - 1;
verify(!staff_signed_in());
$_SESSION['review'] = time() + 3600;
verify(staff_signed_in());
unset($_SESSION['review']);

$dir = sys_get_temp_dir() . '/rentals-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
putenv('DORAL_OWNER_DIR=' . $dir);
register_shutdown_function(function () use ($dir) {
    unlink($dir . '/owners.sqlite');
    rmdir($dir);
});
$db = inbox();
$id = bin2hex(random_bytes(16));
$now = time();
verify(OWNER_LIFETIME === 2592000);
$db->prepare('INSERT INTO rentals (id, created, published, expires, payload) VALUES (?,?,?,?,?)')
    ->execute([$id, $now, $now, $now + OWNER_LIFETIME, '{"address":"111 NW St # 3","ownerPhone":"+13055550101","price":2000}']);
$home = owner_rows()[0];
verify(rental_route(listing_url($home)) === ['owner'=>$id]);
$mls = ['address'=>'111 NW St # 3','query'=>['listingId'=>'A1234']];
verify(listing_url($mls) === '/rentals/111-nw-st-3/mls-A1234');
verify(rental_route(listing_url($mls)) === $mls['query']);
verify(listing_url($mls, true) === '/es/alquiler/111-nw-st-3/mls-A1234');
verify(inquiry_url(true, $mls) === '/es/consulta/alquiler/111-nw-st-3/mls-A1234');
foreach ([true, false] as $es) {
    foreach ([$mls, $home, ['query'=>['idnum'=>'42']], ['query'=>['id'=>'unit-3']]] as $fixture) {
        $_SERVER['REQUEST_URI'] = listing_url($fixture, $es);
        verify(spanish_request() === $es);
        verify(basename(dispatch_site_route()) === 'listing.php' && $_GET === $fixture['query']);
        $_SERVER['REQUEST_URI'] = inquiry_url($es, $fixture);
        if (isset($fixture['query']['owner'])) {
            verify(dispatch_site_route() === null);
        } else {
            verify(basename(dispatch_site_route()) === 'inquire.php' && $_GET === $fixture['query']);
        }
    }
    $_SERVER['REQUEST_URI'] = report_prefix($es).'/'.$id;
    verify(basename(dispatch_site_route()) === 'inquire.php' && $_GET === ['owner'=>$id]);
    $_SERVER['REQUEST_URI'] = inquiry_url($es).'?community=Landmark';
    verify(basename(dispatch_site_route()) === 'inquire.php');
}
foreach (['/es/admin', '/es/consulta/rentals/home/mls-123', '/inquire/alquiler/home/mls-123'] as $invalid) {
    $_SERVER['REQUEST_URI'] = $invalid;
    verify(dispatch_site_route() === null);
}
unset($_SERVER['REQUEST_URI']);
$_GET = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_POST = ['id'=>$id, 'message'=>'Check this rental'];
verify(!$home['reviewed'] && !owner_search_ready($home));
try { staff_action('allow_search'); verify(false); } catch (InvalidArgumentException $expected) {}
$db->prepare('UPDATE rentals SET payload=?')->execute([json_encode(['photoCount'=>2, 'remarks'=>str_repeat('word ', 25)] + $home)]);
staff_action('allow_search');
verify(owner_rows()[0]['reviewed']);
staff_action('block_search');
verify(!owner_rows()[0]['reviewed']);
staff_action('allow_search');
save_inquiry($home, true);
verify(!owner_rows()[0]['reviewed']);
try { staff_action('allow_search'); verify(false); } catch (InvalidArgumentException $expected) {}
verify($db->query('SELECT count(*) FROM reports')->fetchColumn() === 1);
staff_action('resolve');
staff_action('allow_search');
staff_action('hide');
verify(!owner_rows() && count(owner_rows(null,true)) === 1);
staff_action('restore');
verify(!owner_rows()[0]['reviewed']);
verify(owner_rows()[0]['expires'] === $now + OWNER_LIFETIME);
$db->exec('UPDATE rentals SET expires = unixepoch()');
verify(!owner_rows() && !owner_rows($id,true));
$_POST = ['name'=>'Test', 'email'=>'test@example.com'];
save_inquiry($mls, false);
verify($db->query('SELECT path FROM leads')->fetchColumn() === listing_url($mls));
$_POST = ['id'=>'1', 'stage'=>'Contacted', 'notes'=>'Call back'];
staff_action('save');
verify($db->query('SELECT notes FROM leads')->fetchColumn() === 'Call back');
staff_action('erase');
verify(!$db->query('SELECT count(*) FROM leads')->fetchColumn());
echo "Clean routes, lead workflow, reports, moderation and expiry passed.\n";
verify($db->query('SELECT group_concat(kind) FROM notifications')->fetchColumn() === 'rental,lead');
send_notifications($db, function () { throw new RuntimeException('simulated outage'); });
verify($db->query('SELECT COUNT(*) FROM notifications WHERE attempts=1 AND due>unixepoch()')->fetchColumn() === 2);
$db->exec('UPDATE notifications SET due=0');
$sent = [];
send_notifications($db, function ($message) use (&$sent) { $sent[] = $message; });
verify(count($sent) === 2 && str_contains($sent[1]['body'], 'test@example.com'));
verify(!$db->query('SELECT COUNT(*) FROM notifications')->fetchColumn());
echo "Alert queue and retries passed.\n";
verify($home['photos'] === [$home['photo']]);
$payload = ['address'=>'Test gallery','price'=>2600,'ownerPhone'=>'+13055550101'];
$images = ['first','cover','last'];
$code = save_owner_gallery($db, $payload, $images, 1, 'local', time());
$gallery = owner_rows()[0];
verify($gallery['photos'] === [$gallery['photo'].'/0', $gallery['photo'], $gallery['photo'].'/2']);
verify($db->query('SELECT photo FROM rentals WHERE expires>unixepoch()')->fetchColumn() === 'cover');
verify($db->query('SELECT jpeg FROM rental_photos ORDER BY position')->fetchAll(PDO::FETCH_COLUMN) === ['first','last']);
verify($db->query('SELECT COUNT(*) FROM notifications')->fetchColumn() === 1);
foreach ([[[],0],[$images,3],[array_fill(0,13,'oversized'),0]] as [$files,$cover]) {
    try {
        save_owner_gallery($db, $payload, $files, $cover, 'local', time());
        throw new RuntimeException('Invalid gallery accepted');
    } catch (InvalidArgumentException $e) {}
}
$db->prepare('DELETE FROM rentals WHERE removal=?')->execute([hash('sha256',$code)]);
verify(!$db->query('SELECT COUNT(*) FROM rental_photos')->fetchColumn());
echo "Legacy photos, gallery order, cover, limits and deletion passed.\n";
