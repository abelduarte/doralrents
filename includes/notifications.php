<?php
// SQLite triggers enqueue in the same transaction as the public submission.
function notification_queue(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT NOT NULL, payload TEXT NOT NULL,
        attempts INTEGER NOT NULL DEFAULT 0, due INTEGER NOT NULL DEFAULT 0
    );
    CREATE TRIGGER IF NOT EXISTS notify_rental AFTER INSERT ON rentals WHEN NEW.published IS NOT NULL
    BEGIN
        INSERT INTO notifications(kind,payload) VALUES ('rental',json_object(
            'address',json_extract(NEW.payload,'$.address'),'rent',json_extract(NEW.payload,'$.price'),
            'phone',json_extract(NEW.payload,'$.ownerPhone'),'expires',NEW.expires));
    END");
}

function lead_notifications(PDO $db): void
{
    $db->exec("CREATE TRIGGER IF NOT EXISTS notify_lead AFTER INSERT ON leads
    BEGIN
        INSERT INTO notifications(kind,payload) VALUES ('lead',json_object(
            'name',NEW.name,'phone',NEW.phone,'email',NEW.email,'address',NEW.address,
            'message',NEW.message,'path',NEW.path));
    END");
}

function notification_message(string $kind, array $data): array
{
    $site = 'https://doralrents.com';
    $address = $data['address'];
    if ($kind === 'lead') {
        $subject = 'New ' . ($data['path'] ? 'tour request' : 'shortlist request');
        $lines = [$address, '', $data['name'], $data['phone'], $data['email'], '', $data['message'],
            '', $data['path'] ? $site . $data['path'] : '', 'Open lead inbox', $site . '/admin'];
    } else {
        $subject = 'New for rent by owner listing';
        $lines = [$address, '$' . number_format($data['rent']) . ' per month', 'Owner phone ' . $data['phone'],
            'Expires ' . date('M j, Y', $data['expires']), '', 'Manage owner listings', $site . '/admin/listings'];
    }
    return ['subject'=>'Doral Rents | ' . $subject, 'body'=>implode("\n", $lines)];
}

function send_notifications(PDO $db, callable $deliver): void
{
    $queue = $db->query('SELECT * FROM notifications WHERE due <= unixepoch() ORDER BY id LIMIT 30')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($queue as $row) {
        try {
            $message = notification_message($row['kind'], json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR));
            $deliver($message);
        } catch (Throwable $e) {
            $delay = 60 * (2 ** min(6, $row['attempts']));
            $db->prepare('UPDATE notifications SET attempts=attempts+1, due=? WHERE id=?')->execute([time()+$delay,$row['id']]);
            error_log('Doral Rents alert ' . $row['id'] . ' deferred: ' . $e->getMessage());
            continue;
        }
        $db->prepare('DELETE FROM notifications WHERE id=?')->execute([$row['id']]);
    }
}
