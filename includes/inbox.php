<?php
require_once __DIR__ . '/owners.php';

const LEAD_STAGES = ['New', 'Contacted', 'Closed'];

function inbox(): PDO
{
    $db = owner_db();
    $db->exec("CREATE TABLE IF NOT EXISTS leads (
        id INTEGER PRIMARY KEY, created INTEGER, origin TEXT, name TEXT, email TEXT, phone TEXT,
        message TEXT, address TEXT, path TEXT, stage TEXT DEFAULT 'New', notes TEXT DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS reports (
        id INTEGER PRIMARY KEY, created INTEGER, origin TEXT, rental TEXT, message TEXT
    )");
    $db->exec('CREATE TRIGGER IF NOT EXISTS revoke_reported_review AFTER INSERT ON reports
        BEGIN DELETE FROM search_reviews WHERE rental=NEW.rental; END');
    lead_notifications($db);
    return $db;
}

function field(string $key, int $max, bool $required = false): string
{
    $value = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    if (($required && !$value) || strlen($value) > $max || !preg_match('//u', $value)) {
        throw new InvalidArgumentException("Please check the $key field.");
    }
    return $value;
}

function save_inquiry(?array $listing, bool $report): void
{
    $db = inbox();
    $origin = hash('sha256', $_SERVER['REMOTE_ADDR']);
    $limit = $db->prepare('SELECT (SELECT count(*) FROM leads WHERE origin = ? AND created > ?) +
        (SELECT count(*) FROM reports WHERE origin = ? AND created > ?)');
    $limit->execute([$origin, time()-3600, $origin, time()-3600]);
    if ($limit->fetchColumn() >= 10 || !empty($_POST['website'])) throw new InvalidArgumentException('Please try again later.');
    $message = field('message', 2000, $report);
    if ($report) {
        $db->prepare('INSERT INTO reports (created,origin,rental,message) VALUES (?,?,?,?)')
            ->execute([time(), $origin, $listing['query']['owner'], $message]);
        return;
    }
    $name = field('name', 100, true);
    $email = field('email', 254);
    $phone = preg_replace('/[ ().-]/', '', field('phone', 25));
    if ((!$email && !$phone) || ($email && !filter_var($email, FILTER_VALIDATE_EMAIL))
        || ($phone && !preg_match('/^\+?[0-9]{10,15}$/D', $phone))) {
        throw new InvalidArgumentException('Provide a valid phone number or email so we can reply.');
    }
    $db->prepare('INSERT INTO leads (created,origin,name,email,phone,message,address,path) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([time(), $origin, $name, $email, $phone, $message, $listing['address'] ?? 'Rental shortlist', $listing ? listing_url($listing) : '']);
}

function staff_action(string $action): string
{
    $db = inbox();
    $id = field('id', 32, true);
    if ($action === 'save') {
        $stage = field('stage', 16);
        if (!in_array($stage, LEAD_STAGES, true)) throw new InvalidArgumentException('Invalid stage.');
        $db->prepare('UPDATE leads SET stage=?, notes=? WHERE id=?')->execute([$stage, field('notes', 4000), $id]);
        return 'Lead updated.';
    }
    if ($action === 'allow_search' && !owner_search_ready(owner_rows($id)[0] ?? [])) {
        throw new InvalidArgumentException('Check publication, photos and description.');
    }
    $actions = [
        'allow_search'=>'INSERT OR IGNORE INTO search_reviews (rental) SELECT id FROM rentals
            WHERE id=? AND published IS NOT NULL AND expires > unixepoch()
            AND NOT EXISTS (SELECT 1 FROM reports WHERE rental=rentals.id)',
        'block_search'=>'DELETE FROM search_reviews WHERE rental=?',
        'erase'=>'DELETE FROM leads WHERE id=?',
        'hide'=>'UPDATE rentals SET published=NULL WHERE id=? AND expires > unixepoch()',
        'restore'=>'UPDATE rentals SET published=created WHERE id=? AND expires > unixepoch()',
        'delete'=>'DELETE FROM rentals WHERE id=?',
        'resolve'=>'DELETE FROM reports WHERE rental=?',
    ];
    if (!isset($actions[$action])) throw new InvalidArgumentException('Invalid action.');
    $stmt = $db->prepare($actions[$action]);
    $stmt->execute([$id]);
    if (!$stmt->rowCount()) throw new InvalidArgumentException('No changes made. Refresh the page.');
    return ['allow_search'=>'Indexing allowed.', 'block_search'=>'Indexing disabled.', 'erase'=>'Lead deleted.', 'hide'=>'Listing hidden.', 'restore'=>'Listing restored.',
        'delete'=>'Listing removed.', 'resolve'=>'Reports cleared.'][$action];
}
