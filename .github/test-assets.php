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

// Keep every HTML entry point on the shared foundation.
foreach (glob("$root/*.php") as $file) {
    $template = file_get_contents($file);
    if (stripos($template, '<!doctype html>') !== false && !str_contains($template, 'design_system();')) {
        throw new RuntimeException("Missing design system in $file");
    }
}

foreach (['/', '/es'] as $path) {
    $_SERVER['REQUEST_URI'] = $path;
    if (rental_price([]) !== h(tr('Price on request')) || rental_price(['price'=>2850]) !== '$2,850' . tr('/mo')) {
        throw new RuntimeException("Rental price mismatch on $path");
    }
    ob_start();
    property_facts(['bedrooms'=>0, 'fullBaths'=>2, 'halfBaths'=>1, 'livingArea'=>1450], true);
    $facts = ob_get_clean();
    foreach (['0 ' . tr('bd'), '2 ' . tr('full ba') . ' + 1', '1,450 ' . tr('sqft')] as $label) {
        if (!str_contains($facts, $label)) throw new RuntimeException("Missing property fact $label on $path");
    }
}
$_SERVER['REQUEST_URI'] = '/design-system';
if (dispatch_site_route() !== "$root/design-system.php") throw new RuntimeException('Missing component preview route');
echo "Design system entry points, prices and property facts passed.\n";
