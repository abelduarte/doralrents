<?php
$root = dirname(__DIR__);
require $root . '/includes/view.php';

$urls = [];
foreach (array_merge(glob("$root/*.php"), glob("$root/includes/*.php")) as $template) {
    $source = file_get_contents($template);
    if (preg_match('~(?:href|src)\s*=\s*["\']/?[^"\'<>]+\.(css|js)(?:\?|["\'])~i', $source, $match)) {
        throw new RuntimeException("Use asset_url() in $template for " . $match[0]);
    }
    preg_match_all("~asset_url\\(['\"](/[^'\"]+)['\"]\\)~", $source, $matches);
    foreach ($matches[1] as $path) {
        if (!is_file($root . $path)) throw new RuntimeException("Missing $path");
        $expected = $path . '?v=' . substr(hash('sha256', file_get_contents($root . $path)), 0, 16);
        if (asset_url($path) !== $expected) throw new RuntimeException("Wrong version for $path");
        $urls[$path] = $expected;
    }
}
if (!$urls) throw new RuntimeException('No versioned assets found');
echo count($urls) . " versioned assets checked.\n";
