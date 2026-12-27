# Doral asking-rent history

The web request uses the existing broker cache (120 seconds) plus published owner listings.
The history job uses the same search criteria and availability rules. Broker samples are
capped at 12 listings for standard searches, 24 for the report, or 48 for focused searches
per area, plus matching owners. The owner guide uses owners alone. Results describe displayed
asking rents before fees. They cannot establish citywide vacancy or signed lease prices.

## Operations

Deployment installs /etc/cron.d/doral-market for www-data at 10:17, 12:17 and 14:17
server time. The first successful capture per search and New York calendar day wins.
Later attempts skip completed searches. Empty successful searches record zero matches.
Incomplete prices and failed feeds leave a gap for retry. Five consecutive failures
stop a run. Check the JSON counts, failed paths and aborted flag with
`journalctl -t doral-market`. A normal fresh run currently records 96 searches.
The external efficiency page has no local inventory. English and Spanish share each series.

To retry manually from the deployed root, run
`sudo -u www-data /usr/bin/php scripts/capture-rental-history.php`.
A nonblocking file lock prevents overlapping captures. Exit code 1 indicates a failure.
The web tier reads history through a read-only SQLite connection and can render without it.

## Storage and rollback

Keep DORAL_HISTORY_DIR (default /var/lib/doralrents/market) private, outside the deployment
root and consistent between PHP and cron. The single-host setup requires PDO SQLite.
Back up history.sqlite with SQLite's online backup command before changing the schema.
Remove /etc/cron.d/doral-market to pause writes or before reverting to an older deployment.
Leave the database in place so it can be reused. Changes to query definitions or sample
limits start separate series. Bump the series definition in history_series when changing
the measurement method. Captures prune records older than 365 days.

The chart requires at least three priced listings per observation. It shows up to seven
recent qualifying observations until a second month qualifies, then the last qualifying
observation from each of up to 12 months. Missing periods remain absent. There is no backfill.
Run `php .github/test-market.php` for an isolated fixture test with temporary storage.
