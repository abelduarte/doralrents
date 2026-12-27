<?php
declare(strict_types=1);

require_once __DIR__ . '/statistics.php';

function history_directory(): string
{
    return getenv('DORAL_HISTORY_DIR') ?: '/var/lib/doralrents/market';
}

function market_clock(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('America/New_York'));
}

// A changed query or sample limit starts a new series. Translation and copy edits do not.
function history_series(string $key, array $page, array $pages): string
{
    $areas = array_map(fn($area) => $pages[$area]['query'], $page['areas'] ?? []);
    $definition = [$page['query'], search_limit($page), !empty($page['owner_guide']), $areas];
    return ($key ?: 'home') . ':' . hash('sha256', json_encode($definition, JSON_THROW_ON_ERROR));
}

function market_writer(string $dir): PDO
{
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create market data directory');
    }
    $db = new PDO('sqlite:' . $dir . '/history.sqlite', null, null, [PDO::ATTR_TIMEOUT=>3]);
    $db->exec('CREATE TABLE IF NOT EXISTS daily_rents (
        series TEXT NOT NULL, day TEXT NOT NULL, captured INTEGER NOT NULL,
        sample_size INTEGER NOT NULL, median REAL, minimum REAL, maximum REAL,
        per_sqft REAL, sized INTEGER NOT NULL, bedrooms TEXT NOT NULL, features TEXT NOT NULL, types TEXT NOT NULL,
        PRIMARY KEY(series, day)
    ) WITHOUT ROWID');
    return $db;
}

// Only aggregate fields cross the storage boundary. No raw listings or user inputs.
function store_daily_rents(PDO $db, string $series, DateTimeImmutable $time, array $summary): void
{
    if ($summary['count'] !== $summary['priced']) throw new RuntimeException('Incomplete prices');
    $statement = $db->prepare('INSERT INTO daily_rents
        (series, day, captured, sample_size, median, minimum, maximum, per_sqft, sized, bedrooms, features, types)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON CONFLICT(series,day) DO NOTHING');
    $statement->execute([$series, $time->format('Y-m-d'), $time->getTimestamp(), $summary['count'],
        $summary['median'], $summary['price_min'], $summary['price_max'], $summary['per_sqft'], $summary['sized'],
        json_encode($summary['bedrooms'], JSON_THROW_ON_ERROR), json_encode($summary['features'], JSON_THROW_ON_ERROR),
        json_encode($summary['types'], JSON_THROW_ON_ERROR)]);
}

function capture_daily_rents(PDO $db, array $pages, array $owners, DateTimeImmutable $now, ?callable $load = null): array
{
    $date = $now->format('Y-m-d');
    $db->prepare('DELETE FROM daily_rents WHERE day < ?')->execute([$now->modify('-365 days')->format('Y-m-d')]);
    $exists = $db->prepare('SELECT series FROM daily_rents WHERE day = ?');
    $exists->execute([$date]);
    $done = array_fill_keys($exists->fetchAll(PDO::FETCH_COLUMN), true);
    $result = ['saved'=>0, 'skipped'=>0, 'failed'=>[]];
    $consecutiveFailures = 0;
    foreach ($pages as $key=>$page) {
        if (!empty($page['efficiency_url']) || !empty($page['not_found']) || ($page['lang'] ?? 'en') !== 'en') continue;
        $series = history_series($key, $page, $pages);
        if (isset($done[$series])) {
            ++$result['skipped'];
            continue;
        }
        try {
            $sample = search_inventory($page, $pages, rental_filters($page, []), $owners, !empty($page['owner_guide']), $load);
            if ($sample['failed']) throw new RuntimeException('Incomplete broker feed');
            $stats = asking_statistics($sample['rows']);
            // A successful empty search records zero matches, never a zero-dollar rent.
            store_daily_rents($db, $series, $now, $stats);
            $consecutiveFailures = 0;
            ++$result['saved'];
        } catch (Throwable $e) {
            $result['failed'][] = $page['path'];
            if ($e instanceof PDOException || $e instanceof Error) throw $e;
            if (++$consecutiveFailures >= 5) {
                $result['aborted'] = true;
                break;
            }
        }
    }
    return $result;
}

// Web reads never create a database or block rendering on an unavailable history store.
function rent_history(string $series, DateTimeImmutable $now): array
{
    $file = history_directory() . '/history.sqlite';
    if (!is_file($file)) return [];
    try {
        $flags = class_exists(PDO\SQLite::class)
            ? [PDO\SQLite::ATTR_OPEN_FLAGS=>PDO\SQLite::OPEN_READONLY]
            : [PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY];
        $db = new PDO('sqlite:' . $file, null, null, $flags + [PDO::ATTR_TIMEOUT=>0]);
        $stmt = $db->prepare('SELECT day, captured, sample_size, median, minimum, maximum FROM daily_rents
            WHERE series = ? AND day BETWEEN ? AND ? ORDER BY day DESC');
        $stmt->execute([$series, $now->modify('-365 days')->format('Y-m-d'), $now->format('Y-m-d')]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Doral rent history unavailable');
        return [];
    }
}

// One comparable observation per month. Use the latest eligible sample, not
// an average of daily medians or invented values for missing months.
function monthly_rents(array $history): array
{
    $months = [];
    foreach ($history as $row) {
        if ($row['sample_size'] < 3 || $row['median'] === null) continue;
        $months[substr($row['day'], 0, 7)] ??= $row;
        if (count($months) === 12) break;
    }
    return array_values($months);
}
