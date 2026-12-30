<?php
require_once __DIR__ . '/notifications.php';

const OWNER_PHOTOS = 12;
const OWNER_LIFETIME = 30 * 86400;
const OWNER_TYPES = ['apartment'=>'Apartment', 'condo'=>'Condominium', 'townhome'=>'Townhouse', 'home'=>'Single Family Residence'];

function owner_directory(): string
{
    return getenv('DORAL_OWNER_DIR') ?: '/var/lib/doralrents';
}

function owner_db(): PDO
{
    static $db;
    if (!$db) {
        $db = new PDO('sqlite:' . owner_directory() . '/owners.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5,
        ]);
        $db->exec("CREATE TABLE IF NOT EXISTS rentals (
            id TEXT PRIMARY KEY, created INTEGER, published INTEGER, expires INTEGER,
            submitter TEXT, removal TEXT UNIQUE, payload TEXT, photo BLOB
        )");
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE IF NOT EXISTS rental_photos (
            rental TEXT NOT NULL REFERENCES rentals(id) ON DELETE CASCADE,
            position INTEGER NOT NULL, jpeg BLOB NOT NULL, PRIMARY KEY(rental, position)
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS search_reviews (
            rental TEXT PRIMARY KEY REFERENCES rentals(id) ON DELETE CASCADE
        );
        CREATE TRIGGER IF NOT EXISTS revoke_hidden_review AFTER UPDATE OF published ON rentals
        WHEN NEW.published IS NULL BEGIN DELETE FROM search_reviews WHERE rental=NEW.id; END');
        notification_queue($db);
    }
    return $db;
}

function owner_rows(?string $id = null, bool $review = false): array
{
    $sql = 'SELECT id, payload, published, expires, id IN (SELECT rental FROM search_reviews) AS reviewed FROM rentals WHERE expires > ?';
    if (!$review) $sql .= ' AND published IS NOT NULL';
    if ($id !== null) $sql .= ' AND id = ?';
    $stmt = owner_db()->prepare($sql . ' ORDER BY published DESC, created DESC');
    $stmt->execute($id === null ? [time()] : [time(), $id]);
    $rows = [];
    foreach ($stmt as $record) {
        $key = $record['id'];
        $data = json_decode($record['payload'], true, 512, JSON_THROW_ON_ERROR);
        $cover = '/rental-photos/' . $key;
        $photos = [];
        for ($i = 0; $i < ($data['photoCount'] ?? 1); $i++) {
            $photos[] = ($data['cover'] ?? 0) === $i ? $cover : $cover . '/' . $i;
        }
        $rows[] = [
            'id'=>'owner-' . $key, 'query'=>['owner'=>$key],
            'photo'=>$cover, 'photos'=>$photos,
            'reviewed'=>(bool) $record['reviewed'], 'published'=>$record['published'], 'expires'=>$record['expires'],
        ] + $data;
    }
    return $rows;
}

function owner_search_ready(array $row): bool
{
    return !empty($row['published']) && $row['expires'] > time()
        && count($row['photos']) >= 2 && str_word_count(trim($row['remarks'] ?? '')) >= 25;
}

function owner_matches(array $row, array $filters): bool
{
    $kind = $filters['kind'] ?? '';
    if ($kind && $row['propertySubType'] !== (OWNER_TYPES[$kind] ?? null)
        && !($kind === 'apartment' && empty($filters['exact_kind']) && $row['propertySubType'] === 'Condominium')) {
        return false;
    }
    if ($row['bedrooms'] < (int) ($filters['beds'] ?? 0) || $row['bathrooms'] < (float) ($filters['baths'] ?? 0)
        || !rental_matches($row, $filters)) return false;
    if (empty($filters['community'])) return true;
    foreach (explode('|', $filters['community']) as $term) {
        if (trim($term) !== '' && stripos($row['community'], trim($term)) !== false) return true;
    }
    return false;
}

// Keep the broker sample intact and include all matching owner homes.
function combined_sample(array $filters, callable $fetch, int $limit, array $owners, bool $only, bool &$failed): array
{
    $matches = array_values(array_filter($owners, fn($row) => owner_matches($row, $filters)));
    if ($only) return $matches;
    try {
        $broker = rental_sample($filters, $fetch, $limit);
    } catch (Throwable $e) {
        $failed = true;
        return $matches;
    }
    $result = [];
    for ($i = 0; $i < max(count($matches), count($broker)); $i++) {
        if (isset($broker[$i])) $result[] = $broker[$i];
        if (isset($matches[$i])) $result[] = $matches[$i];
    }
    return $result;
}

function owner_payload(array $input, array $communities): array
{
    $field = static function ($key, $max) use ($input) {
        $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        if ($value === '' || strlen($value) > $max || !preg_match('//u', $value)) {
            throw new InvalidArgumentException("Check the $key field (up to $max bytes).");
        }
        return $value;
    };
    $number = static function ($key, $min, $max) use ($field) {
        $n = filter_var($field($key, 8), FILTER_VALIDATE_INT, ['options'=>['min_range'=>$min,'max_range'=>$max]]);
        if ($n === false) throw new InvalidArgumentException("Check $key ($min to $max).");
        return $n;
    };
    $phone = preg_replace('/[ ().-]/', '', $field('phone', 25));
    if (!preg_match('/^(?:\+?1)?([2-9]\d{2}[2-9]\d{6})$/D', $phone, $m)) {
        throw new InvalidArgumentException('Enter a 10-digit US phone number.');
    }
    $type = OWNER_TYPES[$field('type', 12)] ?? null;
    $community = $input['community'] ?? '';
    if (!$type || ($community !== '' && !in_array($community, array_column($communities, 'name'), true))
        || ($input['consent'] ?? '') !== 'yes') throw new InvalidArgumentException('Check property type, community and permission to publish.');
    $full = $number('baths', 1, 20);
    $half = $number('half', 0, 10);
    return [
        'address'=>$field('address', 140) . (empty(trim((string)($input['unit'] ?? ''))) ? '' : ' #' . ltrim($field('unit', 24), '#')) . ', Doral, FL', 'community'=>$community,
        'ownerPhone'=>'+1' . $m[1], 'propertySubType'=>$type, 'price'=>$number('rent', 1, 999999),
        'bedrooms'=>$number('beds', 0, 20), 'fullBaths'=>$full, 'halfBaths'=>$half,
        'bathrooms'=>$full + $half / 2, 'livingArea'=>empty($input['size']) ? null : $number('size', 1, 99999),
        'remarks'=>$field('description', 2000), 'petsAllowed'=>isset($input['pets']) ? ['Yes'] : [],
        'furnished'=>isset($input['furnished']) ? 'Furnished' : '', 'garageYN'=>isset($input['garage']),
        'amenities'=>isset($input['pool']) ? ['Pool'] : [], 'parkingFeatures'=>isset($input['parking']) ? ['Assigned'] : [],
    ];
}

function owner_jpeg(array $file): string
{
    $path = $file['tmp_name'] ?? '';
    if (($file['error'] ?? 1) || !is_uploaded_file($path) || filesize($path) > 2097152 ||
        !($info = @getimagesize($path)) || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || $info[0] * $info[1] > 16000000 || !($image = @imagecreatefromstring(file_get_contents($path)))) {
        throw new InvalidArgumentException('Choose a JPG, PNG or WebP photo under 2 MB and 16 megapixels.');
    }
    $scale = min(1, 1440 / max($info[0], $info[1]));
    $small = imagescale($image, max(1, (int) ($info[0]*$scale)), max(1, (int) ($info[1]*$scale)));
    ob_start();
    imagejpeg($small, null, 82);
    $jpeg = ob_get_clean();
    if (!$jpeg) throw new InvalidArgumentException('Please try another photo.');
    return $jpeg;
}

function owner_images(array $upload): array
{
    if (!is_array($upload['tmp_name'] ?? null)) return [owner_jpeg($upload)];
    $count = count($upload['tmp_name']);
    if (!$count || $count > OWNER_PHOTOS) throw new InvalidArgumentException('Choose 1 to 12 photos.');
    $images = [];
    for ($i = 0; $i < $count; $i++) {
        $images[] = owner_jpeg(['tmp_name'=>$upload['tmp_name'][$i], 'error'=>$upload['error'][$i] ?? 1]);
    }
    return $images;
}

function save_owner_gallery(PDO $db, array $payload, array $images, int $cover, string $ip, int $now): string
{
    if (!$images || count($images) > OWNER_PHOTOS || !isset($images[$cover])) {
        throw new InvalidArgumentException('Choose a cover from your uploaded photos.');
    }
    $payload['photoCount'] = count($images);
    $payload['cover'] = $cover;
    $id = bin2hex(random_bytes(16));
    $code = bin2hex(random_bytes(16));
    // Keep the existing cover endpoint and store only the other photos by position.
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO rentals (id, created, published, expires, submitter, removal, payload, photo) VALUES (?,?,?,?,?,?,?,?)');
        foreach ([$id, $now, $now, $now + OWNER_LIFETIME, $ip, hash('sha256', $code), json_encode($payload, JSON_THROW_ON_ERROR)] as $i=>$value) {
            $stmt->bindValue($i+1, $value);
        }
        $stmt->bindValue(8, $images[$cover], PDO::PARAM_LOB);
        $stmt->execute();
        $insert = $db->prepare('INSERT INTO rental_photos (rental,position,jpeg) VALUES (?,?,?)');
        foreach ($images as $position=>$jpeg) {
            if ($position === $cover) continue;
            $insert->bindValue(1, $id);
            $insert->bindValue(2, $position, PDO::PARAM_INT);
            $insert->bindValue(3, $jpeg, PDO::PARAM_LOB);
            $insert->execute();
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    return $code;
}

function submit_owner(array $payload, array $file, int $cover = 0): string
{
    $db = owner_db();
    $now = time();
    $db->prepare('DELETE FROM rentals WHERE expires <= ?')->execute([$now]);
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR']);
    $check = $db->prepare('SELECT COUNT(*) FROM rentals WHERE created > ? AND submitter = ?');
    $check->execute([$now - 3600, $ip]);
    if ($check->fetchColumn() >= 5 || $db->query('SELECT COUNT(*) FROM rentals WHERE created > unixepoch() - 3600')->fetchColumn() >= 250) {
        throw new InvalidArgumentException('Submission limit reached. Please try again later.');
    }
    return save_owner_gallery($db, $payload, owner_images($file), $cover, $ip, $now);
}

function csrf(): void
{
    echo '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function staff_signed_in(): bool
{
    return ($_SESSION['review'] ?? 0) > time();
}

function form_security_policy(?string $analyticsNonce = null): void
{
    $policy = "frame-ancestors 'none'; form-action 'self'; default-src 'self'; img-src 'self' blob:";
    if ($analyticsNonce !== null) {
        $policy .= " https://*.google-analytics.com https://www.googletagmanager.com"
            . "; script-src 'self' 'nonce-$analyticsNonce'"
            . "; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com";
    }
    header('Content-Security-Policy: ' . $policy);
}

function owner_session(string $expired = 'Session expired or upload too large. Reload the form and use a photo under 2 MB.'): void
{
    header('Cache-Control: private, no-store');
    form_security_policy();
    session_name('doralowners');
    session_start(['use_strict_mode'=>1, 'cookie_secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_httponly'=>true, 'cookie_samesite'=>'Lax']);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit($expired);
    }
}
