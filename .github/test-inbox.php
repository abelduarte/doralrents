<?php
require __DIR__ . '/../includes/inbox.php';
require __DIR__ . '/../includes/bridge.php';
require __DIR__ . '/../includes/routes.php';

function verify($test) {
    if (!$test) throw new RuntimeException('Inbox test failed');
}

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
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_POST = ['id'=>$id, 'message'=>'Check this rental'];
save_inquiry($home, true);
verify($db->query('SELECT count(*) FROM reports')->fetchColumn() === 1);
staff_action('hide');
verify(!owner_rows() && count(owner_rows(null,true)) === 1);
staff_action('restore');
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
