<?php
// Pipe the PHP error log into this CLI command to get daily counts by landing page.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$totals = [];
while (($line = fgets(STDIN)) !== false) {
    if (!preg_match('/doral_contact_tap (\{[^}]+\})/', $line, $match)) {
        continue;
    }
    $event = json_decode($match[1], true);
    if (!isset($event['date'], $event['landing'], $event['method'], $event['source'])) {
        continue;
    }
    $key = implode("\t", [$event['date'], $event['landing'], $event['source'], $event['method'], $event['viewport'] ?? 'unknown']);
    $totals[$key] = ($totals[$key] ?? 0) + 1;
}
ksort($totals);
echo "UTC date\tLanding page\tSource\tMethod\tViewport\tEvents\n";
foreach ($totals as $key => $count) {
    echo "$key\t$count\n";
}
